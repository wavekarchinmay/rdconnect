<?php
// app/Helpers/DatabaseSchema.php

namespace App\Helpers;

use PDO;
use Exception;

class DatabaseSchema {
    /**
     * Create core application tables.
     */
    public static function createTables(PDO $pdo) {
        $tables = [
            'users' => "
                CREATE TABLE IF NOT EXISTS `users` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `uid` VARCHAR(8) NOT NULL UNIQUE,
                  `secure_id` VARCHAR(64) NOT NULL UNIQUE,
                  `username` VARCHAR(50) NOT NULL UNIQUE,
                  `email` VARCHAR(100) NOT NULL UNIQUE,
                  `password_hash` VARCHAR(255) NOT NULL,
                  `role` VARCHAR(20) DEFAULT 'client',
                  `status` VARCHAR(20) DEFAULT 'active',
                  `permissions` TEXT DEFAULT NULL,
                  `remember_token` VARCHAR(255) NULL,
                  `max_simultaneous_connections` INT DEFAULT 1,
                  `allow_file_transfer` TINYINT(1) DEFAULT 1,
                  `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ",
            
            'connection_groups' => "
                CREATE TABLE IF NOT EXISTS `connection_groups` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `gid` VARCHAR(8) NOT NULL UNIQUE,
                  `name` VARCHAR(100) NOT NULL,
                  `description` TEXT NULL,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ",
            
            'remote_connections' => "
                CREATE TABLE IF NOT EXISTS `remote_connections` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `rid` VARCHAR(8) NOT NULL UNIQUE,
                  `secure_id` VARCHAR(64) NOT NULL UNIQUE,
                  `group_gid` VARCHAR(8) NULL,
                  `name` VARCHAR(100) NOT NULL,
                  `protocol` VARCHAR(20) NOT NULL,
                  `host` VARCHAR(255) NOT NULL,
                  `port` INT NOT NULL,
                  `username` VARCHAR(100) NULL,
                  `password` VARCHAR(255) NULL,
                  `rdc_connection_id` VARCHAR(50) NULL,
                  `allow_sharing` TINYINT(1) DEFAULT 0,
                  `enabled` TINYINT(1) DEFAULT 1,
                  `sftp_enable` TINYINT(1) DEFAULT 0,
                  `sftp_host` VARCHAR(255) NULL,
                  `sftp_port` INT DEFAULT 22,
                  `sftp_username` VARCHAR(100) NULL,
                  `sftp_password` VARCHAR(255) NULL,
                  `sftp_directory` VARCHAR(255) NULL,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ",
            
            'user_permissions' => "
                CREATE TABLE IF NOT EXISTS `user_permissions` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `pid` VARCHAR(8) NOT NULL UNIQUE,
                  `user_uid` VARCHAR(8) NOT NULL,
                  `connection_rid` VARCHAR(8) NOT NULL,
                  `can_connect` TINYINT(1) DEFAULT 1,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  UNIQUE KEY `uid_cid_unique` (`user_uid`, `connection_rid`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ",
            
            'session_logs' => "
                CREATE TABLE IF NOT EXISTS `session_logs` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `lid` VARCHAR(8) NOT NULL UNIQUE,
                  `user_uid` VARCHAR(8) NOT NULL,
                  `connection_rid` VARCHAR(8) NOT NULL,
                  `session_id` VARCHAR(255) NOT NULL,
                  `ip_address` VARCHAR(45) NOT NULL,
                  `started_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  `ended_at` TIMESTAMP NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ",
            
            'activity_logs' => "
                CREATE TABLE IF NOT EXISTS `activity_logs` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `aid` VARCHAR(8) NOT NULL UNIQUE,
                  `user_uid` VARCHAR(8) NULL,
                  `action` VARCHAR(100) NOT NULL,
                  `details` TEXT NULL,
                  `ip_address` VARCHAR(45) NOT NULL,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ",
            
            'user_sessions' => "
                CREATE TABLE IF NOT EXISTS `user_sessions` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `usid` VARCHAR(8) NOT NULL UNIQUE,
                  `user_uid` VARCHAR(8) NOT NULL,
                  `session_id` VARCHAR(255) NOT NULL UNIQUE,
                  `ip_address` VARCHAR(45) NOT NULL,
                  `user_agent` VARCHAR(255) NOT NULL,
                  `last_activity` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ",

            'user_twofactor' => "
                CREATE TABLE IF NOT EXISTS `user_twofactor` (
                  `user_uid` VARCHAR(8) NOT NULL PRIMARY KEY,
                  `secret` VARCHAR(128) NOT NULL,
                  `enforced` TINYINT(1) DEFAULT 0,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ",

            'settings' => "
                CREATE TABLE IF NOT EXISTS `settings` (
                  `key` VARCHAR(64) NOT NULL PRIMARY KEY,
                  `value` TEXT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ",

            'bruteforce' => "
                CREATE TABLE IF NOT EXISTS `bruteforce` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `ip_address` VARCHAR(45) NULL,
                  `username` VARCHAR(50) NULL,
                  `type` VARCHAR(30) NOT NULL,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            "
        ];

        foreach ($tables as $name => $sql) {
            try {
                $pdo->exec($sql);
            } catch (Exception $e) {
                throw new Exception("Failed to create table '{$name}': " . $e->getMessage());
            }
        }
    }

    /**
     * Attempt to add foreign key constraints.
     * Silent ignore if failed (e.g. due to REFERENCES command denied).
     */
    public static function addForeignKeys(PDO $pdo) {
        $foreignKeys = [
            "ALTER TABLE `remote_connections` ADD CONSTRAINT `fk_connections_group` FOREIGN KEY (`group_gid`) REFERENCES `connection_groups` (`gid`) ON DELETE SET NULL",
            "ALTER TABLE `user_permissions` ADD CONSTRAINT `fk_permissions_user` FOREIGN KEY (`user_uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE",
            "ALTER TABLE `user_permissions` ADD CONSTRAINT `fk_permissions_connection` FOREIGN KEY (`connection_rid`) REFERENCES `remote_connections` (`rid`) ON DELETE CASCADE",
            "ALTER TABLE `session_logs` ADD CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE",
            "ALTER TABLE `session_logs` ADD CONSTRAINT `fk_sessions_connection` FOREIGN KEY (`connection_rid`) REFERENCES `remote_connections` (`rid`) ON DELETE CASCADE",
            "ALTER TABLE `activity_logs` ADD CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_uid`) REFERENCES `users` (`uid`) ON DELETE SET NULL",
            "ALTER TABLE `user_sessions` ADD CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE",
            "ALTER TABLE `user_twofactor` ADD CONSTRAINT `fk_twofactor_user` FOREIGN KEY (`user_uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE"
        ];

        foreach ($foreignKeys as $sql) {
            try {
                $pdo->exec($sql);
            } catch (Exception $e) {
                // Ignore constraint failure
            }
        }
    }

    /**
     * Merge target database schema by adding missing columns/tables
     * and migrating legacy privilege columns into the permissions field.
     */
    public static function mergeSchema(PDO $pdo) {
        $definitions = [
            'users' => [
                'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                'uid' => 'VARCHAR(8) NOT NULL UNIQUE',
                'secure_id' => 'VARCHAR(64) NOT NULL UNIQUE',
                'username' => 'VARCHAR(50) NOT NULL UNIQUE',
                'email' => 'VARCHAR(100) NOT NULL UNIQUE',
                'password_hash' => 'VARCHAR(255) NOT NULL',
                'role' => "VARCHAR(20) DEFAULT 'client'",
                'status' => "VARCHAR(20) DEFAULT 'active'",
                'permissions' => 'TEXT DEFAULT NULL',
                'remember_token' => 'VARCHAR(255) NULL',
                'max_simultaneous_connections' => 'INT DEFAULT 1',
                'allow_file_transfer' => 'TINYINT(1) DEFAULT 1',
                'must_change_password' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
            ],
            'connection_groups' => [
                'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                'gid' => 'VARCHAR(8) NOT NULL UNIQUE',
                'name' => 'VARCHAR(100) NOT NULL',
                'description' => 'TEXT NULL',
                'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
            ],
            'remote_connections' => [
                'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                'rid' => 'VARCHAR(8) NOT NULL UNIQUE',
                'secure_id' => 'VARCHAR(64) NOT NULL UNIQUE',
                'group_gid' => 'VARCHAR(8) NULL',
                'name' => 'VARCHAR(100) NOT NULL',
                'protocol' => 'VARCHAR(20) NOT NULL',
                'host' => 'VARCHAR(255) NOT NULL',
                'port' => 'INT NOT NULL',
                'username' => 'VARCHAR(100) NULL',
                'password' => 'VARCHAR(255) NULL',
                'rdc_connection_id' => 'VARCHAR(50) NULL',
                'allow_sharing' => 'TINYINT(1) DEFAULT 0',
                'enabled' => 'TINYINT(1) DEFAULT 1',
                'sftp_enable' => 'TINYINT(1) DEFAULT 0',
                'sftp_host' => 'VARCHAR(255) NULL',
                'sftp_port' => 'INT DEFAULT 22',
                'sftp_username' => 'VARCHAR(100) NULL',
                'sftp_password' => 'VARCHAR(255) NULL',
                'sftp_directory' => 'VARCHAR(255) NULL',
                'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
            ],
            'user_permissions' => [
                'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                'pid' => 'VARCHAR(8) NOT NULL UNIQUE',
                'user_uid' => 'VARCHAR(8) NOT NULL',
                'connection_rid' => 'VARCHAR(8) NOT NULL',
                'can_connect' => 'TINYINT(1) DEFAULT 1',
                'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
            ],
            'session_logs' => [
                'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                'lid' => 'VARCHAR(8) NOT NULL UNIQUE',
                'user_uid' => 'VARCHAR(8) NOT NULL',
                'connection_rid' => 'VARCHAR(8) NOT NULL',
                'session_id' => 'VARCHAR(255) NOT NULL',
                'ip_address' => 'VARCHAR(45) NOT NULL',
                'started_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
                'ended_at' => 'TIMESTAMP NULL'
            ],
            'activity_logs' => [
                'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                'aid' => 'VARCHAR(8) NOT NULL UNIQUE',
                'user_uid' => 'VARCHAR(8) NULL',
                'action' => 'VARCHAR(100) NOT NULL',
                'details' => 'TEXT NULL',
                'ip_address' => 'VARCHAR(45) NOT NULL',
                'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
            ],
            'user_sessions' => [
                'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                'usid' => 'VARCHAR(8) NOT NULL UNIQUE',
                'user_uid' => 'VARCHAR(8) NOT NULL',
                'session_id' => 'VARCHAR(255) NOT NULL UNIQUE',
                'ip_address' => 'VARCHAR(45) NOT NULL',
                'user_agent' => 'VARCHAR(255) NOT NULL',
                'last_activity' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
            ],
            'user_twofactor' => [
                'user_uid' => 'VARCHAR(8) NOT NULL PRIMARY KEY',
                'secret' => 'VARCHAR(128) NOT NULL',
                'enforced' => 'TINYINT(1) DEFAULT 0',
                'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
            ],
            'settings' => [
                'key' => 'VARCHAR(64) NOT NULL PRIMARY KEY',
                'value' => 'TEXT NULL'
            ],
            'bruteforce' => [
                'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
                'ip_address' => 'VARCHAR(45) NULL',
                'username' => 'VARCHAR(50) NULL',
                'type' => 'VARCHAR(30) NOT NULL',
                'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
            ]
        ];

        // 1. Create tables if they do not exist
        self::createTables($pdo);

        // 2. Loop through tables to check for missing or removed columns
        foreach ($definitions as $table => $cols) {
            $stmt = $pdo->query("DESCRIBE `{$table}`");
            $existing = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $existing[strtolower($row['Field'])] = $row;
            }

            // A. Add missing columns
            foreach ($cols as $colName => $colDef) {
                $lowerCol = strtolower($colName);
                if (!isset($existing[$lowerCol])) {
                    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$colName}` {$colDef}");
                    
                    // Apply safe defaults for existing data immediately after adding columns to avoid privilege escalation
                    if ($table === 'users') {
                        if ($lowerCol === 'role') {
                            $pdo->exec("UPDATE `users` SET `role` = 'client' WHERE `role` IS NULL");
                        } elseif ($lowerCol === 'status') {
                            $pdo->exec("UPDATE `users` SET `status` = 'active' WHERE `status` IS NULL");
                        } elseif ($lowerCol === 'max_simultaneous_connections') {
                            $pdo->exec("UPDATE `users` SET `max_simultaneous_connections` = 1 WHERE `max_simultaneous_connections` IS NULL");
                        } elseif ($lowerCol === 'allow_file_transfer') {
                            $pdo->exec("UPDATE `users` SET `allow_file_transfer` = 1 WHERE `allow_file_transfer` IS NULL");
                        }
                    } elseif ($table === 'remote_connections') {
                        if ($lowerCol === 'enabled') {
                            $pdo->exec("UPDATE `remote_connections` SET `enabled` = 1 WHERE `enabled` IS NULL");
                        } elseif ($lowerCol === 'sftp_enable') {
                            $pdo->exec("UPDATE `remote_connections` SET `sftp_enable` = 0 WHERE `sftp_enable` IS NULL");
                        } elseif ($lowerCol === 'sftp_port') {
                            $pdo->exec("UPDATE `remote_connections` SET `sftp_port` = 22 WHERE `sftp_port` IS NULL");
                        }
                    } elseif ($table === 'user_twofactor') {
                        if ($lowerCol === 'enforced') {
                            $pdo->exec("UPDATE `user_twofactor` SET `enforced` = 0 WHERE `enforced` IS NULL");
                        }
                    }
                }
            }

            // B. Drop columns no longer present in definitions (e.g. priv_* columns)
            $migrated = false;
            foreach ($existing as $colField => $colMeta) {
                $origName = $colMeta['Field'];
                $lowerCol = strtolower($origName);
                if (!isset($cols[$lowerCol])) {
                    // If dropping legacy privilege columns on users table, migrate them first
                    if ($table === 'users' && strpos($lowerCol, 'priv_') === 0) {
                        if (!$migrated) {
                            self::migrateLegacyPrivileges($pdo);
                            $migrated = true;
                        }
                    }
                    try {
                        $pdo->exec("ALTER TABLE `{$table}` DROP COLUMN `{$origName}`");
                    } catch (Exception $e) {
                        // Ignore drop failure (e.g. if column is part of constraint or already dropped)
                    }
                }
            }
        }

        // 3. Attempt to add foreign keys
        self::addForeignKeys($pdo);

        // 4. Seed default settings if they do not exist
        $defaults = [
            'bruteforce_enabled' => '1',
            'bruteforce_max_attempts' => '5',
            'bruteforce_lockout_duration' => '15',
            'bruteforce_max_lockouts' => '3',
            'bypass_2fa_whitelisted_ip' => '1'
        ];

        foreach ($defaults as $key => $val) {
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE `key` = :key");
                $stmt->execute(['key' => $key]);
                if ((int)$stmt->fetchColumn() === 0) {
                    $stmtIns = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (:key, :value)");
                    $stmtIns->execute(['key' => $key, 'value' => $val]);
                }
            } catch (Exception $e) {
                // Ignore settings insertion issues
            }
        }
    }

    /**
     * Helper to migrate legacy individual priv_* boolean columns to the permissions JSON field.
     */
    public static function migrateLegacyPrivileges(PDO $pdo) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'priv_sync_connection'");
            if (!$stmt->fetch()) {
                return;
            }

            $query = $pdo->query("SELECT * FROM users");
            $users = $query->fetchAll(PDO::FETCH_ASSOC);

            $privFields = [
                'priv_sync_connection', 'priv_edit_connection', 'priv_delete_connection',
                'priv_add_connection', 'priv_manage_groups', 'priv_view_session_history',
                'priv_disconnect_session', 'priv_view_activity_logs', 'priv_export_logs'
            ];

            foreach ($users as $user) {
                $perms = [];
                foreach ($privFields as $field) {
                    if (isset($user[$field])) {
                        $perms[$field] = (int)$user[$field];
                    }
                }
                $json = json_encode($perms);

                $update = $pdo->prepare("UPDATE users SET permissions = :perms WHERE id = :id");
                $update->execute(['perms' => $json, 'id' => $user['id']]);
            }
        } catch (Exception $e) {
            // Ignore migration error
        }
    }
}
