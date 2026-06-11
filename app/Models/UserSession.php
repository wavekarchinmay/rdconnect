<?php
// app/models/UserSession.php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class UserSession {
    public static function create(string $userUid, string $sessionId, string $ip, string $userAgent): bool {
        $db = Database::connect();
        $usid = Database::generateUniqueId('user_sessions', 'usid');
        
        $stmt = $db->prepare("
            INSERT INTO user_sessions (usid, user_uid, session_id, ip_address, user_agent, last_activity)
            VALUES (:usid, :user_uid, :session_id, :ip_address, :user_agent, NOW())
            ON DUPLICATE KEY UPDATE ip_address = :ip_address2, user_agent = :user_agent2, last_activity = NOW()
        ");
        return $stmt->execute([
            'usid' => $usid,
            'user_uid' => $userUid,
            'session_id' => $sessionId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'ip_address2' => $ip,
            'user_agent2' => $userAgent
        ]);
    }

    public static function updateActivity(string $sessionId): bool {
        $db = Database::connect();
        $stmt = $db->prepare("
            UPDATE user_sessions 
            SET last_activity = NOW() 
            WHERE session_id = :session_id
        ");
        return $stmt->execute(['session_id' => $sessionId]);
    }

    public static function isValid(string $sessionId, string $userUid): bool {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT COUNT(*) 
            FROM user_sessions 
            WHERE session_id = :session_id AND user_uid = :user_uid
        ");
        $stmt->execute([
            'session_id' => $sessionId,
            'user_uid' => $userUid
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public static function getForUser(string $userUid): array {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT usid, user_uid, session_id, ip_address, user_agent, last_activity 
            FROM user_sessions 
            WHERE user_uid = :user_uid 
            ORDER BY last_activity DESC
        ");
        $stmt->execute(['user_uid' => $userUid]);
        return $stmt->fetchAll();
    }

    public static function terminate(string $sessionId, string $userUid): bool {
        $db = Database::connect();
        $stmt = $db->prepare("
            DELETE FROM user_sessions 
            WHERE session_id = :session_id AND user_uid = :user_uid
        ");
        return $stmt->execute([
            'session_id' => $sessionId,
            'user_uid' => $userUid
        ]);
    }

    public static function terminateOthers(string $currentSessionId, string $userUid): bool {
        $db = Database::connect();
        $stmt = $db->prepare("
            DELETE FROM user_sessions 
            WHERE session_id != :session_id AND user_uid = :user_uid
        ");
        return $stmt->execute([
            'session_id' => $currentSessionId,
            'user_uid' => $userUid
        ]);
    }

    public static function cleanupExpired(int $lifetime) {
        $db = Database::connect();
        $stmt = $db->prepare("
            DELETE FROM user_sessions 
            WHERE last_activity < DATE_SUB(NOW(), INTERVAL :lifetime SECOND)
        ");
        $stmt->bindValue(':lifetime', $lifetime, PDO::PARAM_INT);
        $stmt->execute();
    }
}
