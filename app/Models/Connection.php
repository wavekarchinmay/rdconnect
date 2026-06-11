<?php
// app/models/Connection.php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class Connection {
    /**
     * Encrypt a password before saving to the DB.
     */
    public static function encryptPassword(string $password): string {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $key = hash('sha256', $config['app_key']);
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt($password, 'aes-256-cbc', $key, 0, $iv);
        return base64_encode($encrypted . '::' . $iv);
    }

    /**
     * Decrypt a password from the DB.
     */
    public static function decryptPassword(?string $encryptedString): string {
        if (!$encryptedString) return '';
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $key = hash('sha256', $config['app_key']);
        $data = base64_decode($encryptedString);
        if (strpos($data, '::') === false) return '';
        list($encrypted_data, $iv) = explode('::', $data, 2);
        return openssl_decrypt($encrypted_data, 'aes-256-cbc', $key, 0, $iv) ?: '';
    }

    public static function findByRid(string $rid) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT rid, secure_id, group_gid, name, protocol, host, port, username, password, rdc_connection_id, allow_sharing, enabled, sftp_enable, sftp_host, sftp_port, sftp_username, sftp_password, sftp_directory, created_at, updated_at FROM remote_connections WHERE rid = :rid LIMIT 1");
        $stmt->execute(['rid' => $rid]);
        $connection = $stmt->fetch() ?: null;
        
        if ($connection && !empty($connection['password'])) {
            $connection['password_decrypted'] = self::decryptPassword($connection['password']);
        } else if ($connection) {
            $connection['password_decrypted'] = '';
        }

        if ($connection && !empty($connection['sftp_password'])) {
            $connection['sftp_password_decrypted'] = self::decryptPassword($connection['sftp_password']);
        } else if ($connection) {
            $connection['sftp_password_decrypted'] = '';
        }
        
        return $connection;
    }

    public static function findBySecureId(string $secureId) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT rid, secure_id, group_gid, name, protocol, host, port, username, password, rdc_connection_id, allow_sharing, enabled, sftp_enable, sftp_host, sftp_port, sftp_username, sftp_password, sftp_directory, created_at, updated_at FROM remote_connections WHERE secure_id = :secure_id LIMIT 1");
        $stmt->execute(['secure_id' => $secureId]);
        $connection = $stmt->fetch() ?: null;
        
        if ($connection && !empty($connection['password'])) {
            $connection['password_decrypted'] = self::decryptPassword($connection['password']);
        } else if ($connection) {
            $connection['password_decrypted'] = '';
        }

        if ($connection && !empty($connection['sftp_password'])) {
            $connection['sftp_password_decrypted'] = self::decryptPassword($connection['sftp_password']);
        } else if ($connection) {
            $connection['sftp_password_decrypted'] = '';
        }
        
        return $connection;
    }

    public static function findByRdcConnectionId(string $rdcConnectionId) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT rid, secure_id, group_gid, name, protocol, host, port, username, password, rdc_connection_id, allow_sharing, enabled, sftp_enable, sftp_host, sftp_port, sftp_username, sftp_password, sftp_directory, created_at, updated_at FROM remote_connections WHERE rdc_connection_id = :rdc_connection_id LIMIT 1");
        $stmt->execute(['rdc_connection_id' => $rdcConnectionId]);
        $connection = $stmt->fetch() ?: null;
        
        if ($connection && !empty($connection['password'])) {
            $connection['password_decrypted'] = self::decryptPassword($connection['password']);
        } else if ($connection) {
            $connection['password_decrypted'] = '';
        }

        if ($connection && !empty($connection['sftp_password'])) {
            $connection['sftp_password_decrypted'] = self::decryptPassword($connection['sftp_password']);
        } else if ($connection) {
            $connection['sftp_password_decrypted'] = '';
        }
        
        return $connection;
    }

    public static function all(): array {
        $db = Database::connect();
        $stmt = $db->query("
            SELECT c.rid, c.secure_id, c.group_gid, c.name, c.protocol, c.host, c.port, c.username, c.password, c.rdc_connection_id, c.allow_sharing, c.enabled, c.sftp_enable, c.sftp_host, c.sftp_port, c.sftp_username, c.sftp_password, c.sftp_directory, c.created_at, c.updated_at, g.name as group_name 
            FROM remote_connections c
            LEFT JOIN connection_groups g ON c.group_gid = g.gid
            ORDER BY c.name ASC
        ");
        return $stmt->fetchAll();
    }

    public static function paginate(int $offset, int $limit): array {
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT c.rid, c.secure_id, c.group_gid, c.name, c.protocol, c.host, c.port, c.username, c.password, c.rdc_connection_id, c.allow_sharing, c.enabled, c.sftp_enable, c.sftp_host, c.sftp_port, c.sftp_username, c.sftp_password, c.sftp_directory, c.created_at, c.updated_at, g.name as group_name 
            FROM remote_connections c
            LEFT JOIN connection_groups g ON c.group_gid = g.gid
            ORDER BY c.name ASC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get connections authorized for a specific user.
     * If user is admin, they get all. Otherwise, they only get permitted ones.
     */
    public static function getForUser(string $userUid, string $role): array {
        $db = Database::connect();
        if ($role === 'admin') {
            return self::all();
        }

        $stmt = $db->prepare("
            SELECT c.rid, c.secure_id, c.group_gid, c.name, c.protocol, c.host, c.port, c.username, c.password, c.rdc_connection_id, c.allow_sharing, c.enabled, c.sftp_enable, c.sftp_host, c.sftp_port, c.sftp_username, c.sftp_password, c.sftp_directory, c.created_at, c.updated_at, g.name as group_name 
            FROM remote_connections c
            INNER JOIN user_permissions p ON c.rid = p.connection_rid
            LEFT JOIN connection_groups g ON c.group_gid = g.gid
            WHERE p.user_uid = :user_uid AND p.can_connect = 1
            ORDER BY c.name ASC
        ");
        $stmt->execute(['user_uid' => $userUid]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): string {
        $db = Database::connect();
        
        $passwordEncrypted = !empty($data['password']) ? self::encryptPassword($data['password']) : null;
        $sftpPasswordEncrypted = !empty($data['sftp_password']) ? self::encryptPassword($data['sftp_password']) : null;
        $secureId = bin2hex(random_bytes(16));
        $rid = Database::generateUniqueId('remote_connections', 'rid');
        
        $stmt = $db->prepare("
            INSERT INTO remote_connections (rid, secure_id, group_gid, name, protocol, host, port, username, password, rdc_connection_id, allow_sharing, enabled, sftp_enable, sftp_host, sftp_port, sftp_username, sftp_password, sftp_directory) 
            VALUES (:rid, :secure_id, :group_gid, :name, :protocol, :host, :port, :username, :password, :rdc_connection_id, :allow_sharing, :enabled, :sftp_enable, :sftp_host, :sftp_port, :sftp_username, :sftp_password, :sftp_directory)
        ");
        
        $stmt->execute([
            'rid' => $rid,
            'secure_id' => $secureId,
            'group_gid' => !empty($data['group_gid']) ? $data['group_gid'] : null,
            'name' => $data['name'],
            'protocol' => $data['protocol'],
            'host' => $data['host'],
            'port' => (int)$data['port'],
            'username' => !empty($data['username']) ? $data['username'] : null,
            'password' => $passwordEncrypted,
            'rdc_connection_id' => $data['rdc_connection_id'] ?? null,
            'allow_sharing' => (int)($data['allow_sharing'] ?? 0),
            'enabled' => isset($data['enabled']) ? (int)$data['enabled'] : 1,
            'sftp_enable' => (int)($data['sftp_enable'] ?? 0),
            'sftp_host' => !empty($data['sftp_host']) ? $data['sftp_host'] : null,
            'sftp_port' => isset($data['sftp_port']) ? (int)$data['sftp_port'] : 22,
            'sftp_username' => !empty($data['sftp_username']) ? $data['sftp_username'] : null,
            'sftp_password' => $sftpPasswordEncrypted,
            'sftp_directory' => !empty($data['sftp_directory']) ? $data['sftp_directory'] : null
        ]);
        
        return $rid;
    }

    public static function update(string $rid, array $data): bool {
        $db = Database::connect();
        
        $fields = [];
        $params = ['rid' => $rid];
        
        $updatable = ['group_gid', 'name', 'protocol', 'host', 'port', 'username', 'rdc_connection_id', 'allow_sharing', 'enabled', 'sftp_enable', 'sftp_host', 'sftp_port', 'sftp_username', 'sftp_directory'];
        foreach ($updatable as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field] === '' ? null : $data[$field];
            }
        }

        if (array_key_exists('password', $data)) {
            $fields[] = "password = :password";
            $params['password'] = !empty($data['password']) ? self::encryptPassword($data['password']) : null;
        }

        if (array_key_exists('sftp_password', $data)) {
            $fields[] = "sftp_password = :sftp_password";
            $params['sftp_password'] = !empty($data['sftp_password']) ? self::encryptPassword($data['sftp_password']) : null;
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE remote_connections SET " . implode(', ', $fields) . " WHERE rid = :rid";
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    public static function delete(string $rid): bool {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM remote_connections WHERE rid = :rid");
        return $stmt->execute(['rid' => $rid]);
    }

    public static function count(): int {
        $db = Database::connect();
        return (int)$db->query("SELECT COUNT(*) FROM remote_connections")->fetchColumn();
    }

    /* ---------------------------------
     * User Permissions CRUD
     * ---------------------------------
     */

    public static function getPermissions(string $connectionRid): array {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT user_uid FROM user_permissions WHERE connection_rid = :connection_rid");
        $stmt->execute(['connection_rid' => $connectionRid]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function syncPermissions(string $connectionRid, array $userUids) {
        $db = Database::connect();
        $db->beginTransaction();
        
        try {
            // Delete old permissions
            $stmt = $db->prepare("DELETE FROM user_permissions WHERE connection_rid = :connection_rid");
            $stmt->execute(['connection_rid' => $connectionRid]);
            
            // Insert new permissions
            if (!empty($userUids)) {
                $stmt = $db->prepare("INSERT INTO user_permissions (pid, user_uid, connection_rid) VALUES (:pid, :user_uid, :connection_rid)");
                foreach ($userUids as $userUid) {
                    $pid = Database::generateUniqueId('user_permissions', 'pid');
                    $stmt->execute([
                        'pid' => $pid,
                        'user_uid' => $userUid,
                        'connection_rid' => $connectionRid
                    ]);
                }
            }
            
            $db->commit();
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function hasAccess(string $userUid, string $connectionRid): bool {
        $user = User::findByUid($userUid);
        if ($user && $user['role'] === 'admin') {
            return true;
        }
        
        $db = Database::connect();
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM user_permissions 
            WHERE user_uid = :user_uid AND connection_rid = :connection_rid AND can_connect = 1
        ");
        $stmt->execute([
            'user_uid' => $userUid,
            'connection_rid' => $connectionRid
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
