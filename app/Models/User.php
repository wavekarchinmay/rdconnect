<?php
// app/models/User.php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class User {
    private static function unserializePermissions($user) {
        if (!$user) {
            return null;
        }
        
        $perms = [];
        if (!empty($user['permissions'])) {
            $decoded = json_decode($user['permissions'], true);
            $perms = is_array($decoded) ? $decoded : [];
        }
        
        $privColumns = [
            'priv_sync_connection', 'priv_edit_connection', 'priv_delete_connection',
            'priv_add_connection', 'priv_manage_groups', 'priv_view_session_history',
            'priv_disconnect_session', 'priv_view_activity_logs', 'priv_export_logs'
        ];
        
        foreach ($privColumns as $col) {
            $user[$col] = isset($perms[$col]) ? (int)$perms[$col] : 0;
        }
        
        return $user;
    }

    public static function hasPermission($uid, $permission): bool {
        if (empty($uid) || empty($permission)) {
            return false;
        }

        if (strpos($permission, 'priv_') !== 0) {
            return false;
        }

        $user = self::findByUid((string)$uid);
        if (!$user) {
            return false;
        }

        if (($user['status'] ?? '') !== 'active') {
            return false;
        }

        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        if (($user['role'] ?? '') !== 'admin') {
            return false;
        }

        if (($user['username'] ?? '') === $superuser) {
            return true;
        }

        return !empty($user[$permission]);
    }

    public static function findByUid(string $uid) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT uid, secure_id, username, email, password_hash, role, status, permissions, remember_token, max_simultaneous_connections, allow_file_transfer, must_change_password, created_at, updated_at FROM users WHERE uid = :uid LIMIT 1");
        $stmt->execute(['uid' => $uid]);
        return self::unserializePermissions($stmt->fetch() ?: null);
    }

    public static function findBySecureId(string $secureId) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT uid, secure_id, username, email, password_hash, role, status, permissions, remember_token, max_simultaneous_connections, allow_file_transfer, must_change_password, created_at, updated_at FROM users WHERE secure_id = :secure_id LIMIT 1");
        $stmt->execute(['secure_id' => $secureId]);
        return self::unserializePermissions($stmt->fetch() ?: null);
    }

    public static function findByUsername(string $username) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT uid, secure_id, username, email, password_hash, role, status, permissions, remember_token, max_simultaneous_connections, allow_file_transfer, must_change_password, created_at, updated_at FROM users WHERE username = :username LIMIT 1");
        $stmt->execute(['username' => $username]);
        return self::unserializePermissions($stmt->fetch() ?: null);
    }

    public static function findByEmail(string $email) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT uid, secure_id, username, email, password_hash, role, status, permissions, remember_token, max_simultaneous_connections, allow_file_transfer, must_change_password, created_at, updated_at FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        return self::unserializePermissions($stmt->fetch() ?: null);
    }

    public static function findByRememberToken(string $token) {
        $db = Database::connect();
        $hash = hash('sha256', $token);
        $stmt = $db->prepare("SELECT uid, secure_id, username, email, password_hash, role, status, permissions, remember_token, max_simultaneous_connections, allow_file_transfer, must_change_password, created_at, updated_at FROM users WHERE remember_token = :token LIMIT 1");
        $stmt->execute(['token' => $hash]);
        $user = self::unserializePermissions($stmt->fetch() ?: null);
        if ($user) {
            return $user;
        }
        // Legacy plaintext remember tokens
        $stmt->execute(['token' => $token]);
        $user = self::unserializePermissions($stmt->fetch() ?: null);
        if ($user) {
            $upgrade = $db->prepare("UPDATE users SET remember_token = :token WHERE uid = :uid");
            $upgrade->execute(['token' => $hash, 'uid' => $user['uid']]);
        }
        return $user;
    }

    public static function all(): array {
        $db = Database::connect();
        $stmt = $db->query("SELECT uid, secure_id, username, email, role, status, created_at FROM users ORDER BY username ASC");
        return $stmt->fetchAll();
    }

    public static function paginate(int $offset, int $limit): array {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT uid, secure_id, username, email, role, status, created_at FROM users ORDER BY username ASC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function create(string $username, string $email, string $password, string $role = 'client', string $status = 'active', array $privileges = [], $maxSimultaneousConnections = 1, $allowFileTransfer = 1): string {
        $db = Database::connect();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $secureId = bin2hex(random_bytes(16));
        $uid = Database::generateUniqueId('users', 'uid');
        
        $perms = [];
        foreach ($privileges as $k => $v) {
            if (strpos($k, 'priv_') === 0) {
                $perms[$k] = (int)$v;
            }
        }
        $serializedPerms = json_encode($perms);

        $stmt = $db->prepare("
            INSERT INTO users (uid, secure_id, username, email, password_hash, role, status, permissions, max_simultaneous_connections, allow_file_transfer) 
            VALUES (:uid, :secure_id, :username, :email, :password_hash, :role, :status, :permissions, :max_simultaneous_connections, :allow_file_transfer)
        ");
        
        $stmt->execute([
            'uid' => $uid,
            'secure_id' => $secureId,
            'username' => $username,
            'email' => $email,
            'password_hash' => $hash,
            'role' => $role,
            'status' => $status,
            'permissions' => $serializedPerms,
            'max_simultaneous_connections' => (int)$maxSimultaneousConnections,
            'allow_file_transfer' => (int)$allowFileTransfer
        ]);
        
        return $uid;
    }

    public static function update(string $uid, array $data): bool {
        $db = Database::connect();
        
        $fields = [];
        $params = ['uid' => $uid];
        
        if (isset($data['username'])) {
            $fields[] = "username = :username";
            $params['username'] = $data['username'];
        }
        if (isset($data['email'])) {
            $fields[] = "email = :email";
            $params['email'] = $data['email'];
        }
        if (!empty($data['password'])) {
            $fields[] = "password_hash = :password_hash";
            $params['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        if (isset($data['role'])) {
            $fields[] = "role = :role";
            $params['role'] = $data['role'];
        }
        if (isset($data['status'])) {
            $fields[] = "status = :status";
            $params['status'] = $data['status'];
        }

        $hasPrivUpdates = false;
        foreach ($data as $k => $v) {
            if (strpos($k, 'priv_') === 0) {
                $hasPrivUpdates = true;
                break;
            }
        }

        if ($hasPrivUpdates) {
            $existing = self::findByUid($uid);
            $existingPerms = [];
            if ($existing && !empty($existing['permissions'])) {
                $decoded = json_decode($existing['permissions'], true);
                $existingPerms = is_array($decoded) ? $decoded : [];
            }
            
            foreach ($data as $k => $v) {
                if (strpos($k, 'priv_') === 0) {
                    $existingPerms[$k] = (int)$v;
                }
            }
            
            $fields[] = "permissions = :permissions";
            $params['permissions'] = json_encode($existingPerms);
        }

        if (isset($data['max_simultaneous_connections'])) {
            $fields[] = "max_simultaneous_connections = :max_simultaneous_connections";
            $params['max_simultaneous_connections'] = (int)$data['max_simultaneous_connections'];
        }
        if (isset($data['allow_file_transfer'])) {
            $fields[] = "allow_file_transfer = :allow_file_transfer";
            $params['allow_file_transfer'] = (int)$data['allow_file_transfer'];
        }
        if (array_key_exists('remember_token', $data)) {
            $fields[] = "remember_token = :remember_token";
            $params['remember_token'] = $data['remember_token'] === null || $data['remember_token'] === ''
                ? null
                : hash('sha256', $data['remember_token']);
        }
        if (array_key_exists('must_change_password', $data)) {
            $fields[] = "must_change_password = :must_change_password";
            $params['must_change_password'] = !empty($data['must_change_password']) ? 1 : 0;
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE uid = :uid";
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    public static function delete(string $uid): bool {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM users WHERE uid = :uid");
        $deleted = $stmt->execute(['uid' => $uid]);
        if ($deleted) {
            Setting::delete('user_color_mode_' . $uid);
        }
        return $deleted;
    }

    public static function count(): int {
        $db = Database::connect();
        return (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    }
}
