<?php
// app/models/SessionLog.php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class SessionLog {
    public static function start(string $userUid, string $connectionRid, string $sessionId, string $ipAddress): string {
        // Automatically end any previous active sessions for the same user and connection to prevent duplicates
        self::endByConnection($userUid, $connectionRid);

        $db = Database::connect();
        $lid = Database::generateUniqueId('session_logs', 'lid');
        
        $stmt = $db->prepare("
            INSERT INTO session_logs (lid, user_uid, connection_rid, session_id, ip_address, started_at) 
            VALUES (:lid, :user_uid, :connection_rid, :session_id, :ip_address, NOW())
        ");
        $stmt->execute([
            'lid' => $lid,
            'user_uid' => $userUid,
            'connection_rid' => $connectionRid,
            'session_id' => $sessionId,
            'ip_address' => $ipAddress
        ]);
        return $lid;
    }

    public static function end(string $sessionId): bool {
        $db = Database::connect();
        $stmt = $db->prepare("UPDATE session_logs SET ended_at = NOW() WHERE session_id = :session_id AND ended_at IS NULL");
        return $stmt->execute(['session_id' => $sessionId]);
    }

    public static function endByConnection(string $userUid, string $connectionRid): bool {
        $db = Database::connect();
        $stmt = $db->prepare("
            UPDATE session_logs 
            SET ended_at = NOW() 
            WHERE user_uid = :user_uid 
            AND connection_rid = :connection_rid 
            AND ended_at IS NULL
        ");
        return $stmt->execute([
            'user_uid' => $userUid,
            'connection_rid' => $connectionRid
        ]);
    }

    public static function all(int $limit = 100): array {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT s.lid, s.user_uid, s.connection_rid, s.session_id, s.ip_address, s.started_at, s.ended_at, u.username, c.name as connection_name, c.protocol
            FROM session_logs s
            INNER JOIN users u ON s.user_uid = u.uid
            INNER JOIN remote_connections c ON s.connection_rid = c.rid
            ORDER BY s.started_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(): int {
        $db = Database::connect();
        return (int)$db->query("SELECT COUNT(*) FROM session_logs")->fetchColumn();
    }

    public static function paginate(int $offset, int $limit): array {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT s.lid, s.user_uid, s.connection_rid, s.session_id, s.ip_address, s.started_at, s.ended_at, u.username, c.name as connection_name, c.protocol
            FROM session_logs s
            INNER JOIN users u ON s.user_uid = u.uid
            INNER JOIN remote_connections c ON s.connection_rid = c.rid
            ORDER BY s.started_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getActiveSessions(): array {
        $db = Database::connect();
        $stmt = $db->query("
            SELECT s.lid, s.user_uid, s.connection_rid, s.session_id, s.ip_address, s.started_at, s.ended_at, u.username, c.name as connection_name, c.protocol
            FROM session_logs s
            INNER JOIN users u ON s.user_uid = u.uid
            INNER JOIN remote_connections c ON s.connection_rid = c.rid
            WHERE s.ended_at IS NULL
            ORDER BY s.started_at DESC
        ");
        return $stmt->fetchAll();
    }

    public static function getActiveSessionsCount(): int {
        $db = Database::connect();
        return (int)$db->query("SELECT COUNT(*) FROM session_logs WHERE ended_at IS NULL")->fetchColumn();
    }

    public static function getActiveSessionsCountForUser(string $userUid): int {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT COUNT(*) FROM session_logs WHERE user_uid = :user_uid AND ended_at IS NULL");
        $stmt->execute(['user_uid' => $userUid]);
        return (int)$stmt->fetchColumn();
    }

    public static function syncLiveSessions() {
        try {
            $rdcService = new \App\Services\RDConnectService();
            $activeConns = $rdcService->getActiveConnections();
            
            $livePairs = [];
            foreach ($activeConns as $activeId => $connInfo) {
                $gUsername = $connInfo['username'] ?? '';
                if (preg_match('/^appuser_([a-zA-Z0-9]+)_([a-zA-Z0-9]+)$/', $gUsername, $matches)) {
                    $userId = $matches[1];
                    $connectionId = $matches[2];
                    $livePairs[] = $userId . '_' . $connectionId;
                }
            }
            
            $db = Database::connect();
            $stmt = $db->query("SELECT lid, user_uid, connection_rid FROM session_logs WHERE ended_at IS NULL");
            $localActive = $stmt->fetchAll();
            
            foreach ($localActive as $session) {
                $pairKey = $session['user_uid'] . '_' . $session['connection_rid'];
                if (!in_array($pairKey, $livePairs)) {
                    $updateStmt = $db->prepare("UPDATE session_logs SET ended_at = NOW() WHERE lid = :lid");
                    $updateStmt->execute(['lid' => $session['lid']]);
                }
            }
        } catch (\Exception $e) {
            error_log("Failed to sync live sessions: " . $e->getMessage());
        }
    }

    public static function cleanupExpiredSessions() {
        // Sync with actual active connection list from Guacamole API first
        self::syncLiveSessions();

        $db = Database::connect();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $lifetime = $config['session_lifetime'] ?? 7200;
        
        $stmt = $db->prepare("
            UPDATE session_logs 
            SET ended_at = DATE_ADD(started_at, INTERVAL :lifetime SECOND) 
            WHERE ended_at IS NULL 
            AND started_at < DATE_SUB(NOW(), INTERVAL :lifetime2 SECOND)
        ");
        $stmt->bindValue(':lifetime', $lifetime, PDO::PARAM_INT);
        $stmt->bindValue(':lifetime2', $lifetime, PDO::PARAM_INT);
        $stmt->execute();
    }
}
