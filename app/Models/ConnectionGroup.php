<?php
// app/models/ConnectionGroup.php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class ConnectionGroup {
    public static function findByGid(string $gid) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT gid, name, description, created_at FROM connection_groups WHERE gid = :gid LIMIT 1");
        $stmt->execute(['gid' => $gid]);
        return $stmt->fetch() ?: null;
    }

    public static function all(): array {
        $db = Database::connect();
        $stmt = $db->query("SELECT gid, name, description, created_at FROM connection_groups ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    public static function paginate(int $offset, int $limit): array {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT gid, name, description, created_at FROM connection_groups ORDER BY name ASC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function create(string $name, $description = null): string {
        $db = Database::connect();
        $gid = Database::generateUniqueId('connection_groups', 'gid');
        
        $stmt = $db->prepare("INSERT INTO connection_groups (gid, name, description) VALUES (:gid, :name, :description)");
        $stmt->execute([
            'gid' => $gid,
            'name' => $name,
            'description' => $description
        ]);
        
        return $gid;
    }

    public static function update(string $gid, string $name, $description = null): bool {
        $db = Database::connect();
        $stmt = $db->prepare("UPDATE connection_groups SET name = :name, description = :description WHERE gid = :gid");
        return $stmt->execute([
            'gid' => $gid,
            'name' => $name,
            'description' => $description
        ]);
    }

    public static function delete(string $gid): bool {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM connection_groups WHERE gid = :gid");
        return $stmt->execute(['gid' => $gid]);
    }

    public static function count(): int {
        $db = Database::connect();
        return (int)$db->query("SELECT COUNT(*) FROM connection_groups")->fetchColumn();
    }
}
