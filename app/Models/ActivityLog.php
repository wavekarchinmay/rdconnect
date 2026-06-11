<?php
// app/models/ActivityLog.php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class ActivityLog {
    public static function log($userUid, string $action, string $details, string $ipAddress): string {
        $db = Database::connect();
        $aid = Database::generateUniqueId('activity_logs', 'aid');
        
        $stmt = $db->prepare("
            INSERT INTO activity_logs (aid, user_uid, action, details, ip_address, created_at) 
            VALUES (:aid, :user_uid, :action, :details, :ip_address, NOW())
        ");
        $stmt->execute([
            'aid' => $aid,
            'user_uid' => $userUid,
            'action' => $action,
            'details' => $details,
            'ip_address' => $ipAddress
        ]);
        return $aid;
    }

    public static function all(int $limit = 200): array {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT a.aid, a.user_uid, a.action, a.details, a.ip_address, a.created_at, u.username 
            FROM activity_logs a
            LEFT JOIN users u ON a.user_uid = u.uid
            ORDER BY a.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function count(): int {
        $db = Database::connect();
        return (int)$db->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();
    }

    public static function paginate(int $offset, int $limit): array {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT a.aid, a.user_uid, a.action, a.details, a.ip_address, a.created_at, u.username 
            FROM activity_logs a
            LEFT JOIN users u ON a.user_uid = u.uid
            ORDER BY a.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
