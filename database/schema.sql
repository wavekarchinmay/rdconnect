CREATE DATABASE IF NOT EXISTS `rdclient` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `rdclient`;

-- 1. Users Table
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
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Connection Groups Table
CREATE TABLE IF NOT EXISTS `connection_groups` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `gid` VARCHAR(8) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Remote Connections Table
CREATE TABLE IF NOT EXISTS `remote_connections` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `rid` VARCHAR(8) NOT NULL UNIQUE,
  `secure_id` VARCHAR(64) NOT NULL UNIQUE,
  `group_gid` VARCHAR(8) NULL,
  `name` VARCHAR(100) NOT NULL,
  `protocol` ENUM('rdp', 'vnc', 'ssh') NOT NULL,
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
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_connections_group` FOREIGN KEY (`group_gid`) REFERENCES `connection_groups` (`gid`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. User Permissions Table
CREATE TABLE IF NOT EXISTS `user_permissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pid` VARCHAR(8) NOT NULL UNIQUE,
  `user_uid` VARCHAR(8) NOT NULL,
  `connection_rid` VARCHAR(8) NOT NULL,
  `can_connect` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uid_cid_unique` (`user_uid`, `connection_rid`),
  CONSTRAINT `fk_permissions_user` FOREIGN KEY (`user_uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE,
  CONSTRAINT `fk_permissions_connection` FOREIGN KEY (`connection_rid`) REFERENCES `remote_connections` (`rid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Session Logs Table
CREATE TABLE IF NOT EXISTS `session_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `lid` VARCHAR(8) NOT NULL UNIQUE,
  `user_uid` VARCHAR(8) NOT NULL,
  `connection_rid` VARCHAR(8) NOT NULL,
  `session_id` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `started_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `ended_at` TIMESTAMP NULL,
  CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE,
  CONSTRAINT `fk_sessions_connection` FOREIGN KEY (`connection_rid`) REFERENCES `remote_connections` (`rid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Activity Logs Table
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `aid` VARCHAR(8) NOT NULL UNIQUE,
  `user_uid` VARCHAR(8) NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_uid`) REFERENCES `users` (`uid`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. User Sessions Table (Active Web Login Sessions)
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usid` VARCHAR(8) NOT NULL UNIQUE,
  `user_uid` VARCHAR(8) NOT NULL,
  `session_id` VARCHAR(255) NOT NULL UNIQUE,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NOT NULL,
  `last_activity` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Default Admin User: admin / admin123
INSERT INTO `users` (`uid`, `secure_id`, `username`, `email`, `password_hash`, `role`, `status`, `permissions`, `allow_file_transfer`)
VALUES ('adminusr', 'admin_secure_key_placeholder_value_here', 'admin', 'admin@example.com', '$2y$10$ws2xP3UY6oAiI3c22EMQwuvT6H06/BCll8MECrcRtT6dVxQTX9oEq', 'admin', 'active', '{"priv_sync_connection":1,"priv_edit_connection":1,"priv_delete_connection":1,"priv_add_connection":1,"priv_manage_groups":1,"priv_view_session_history":1,"priv_disconnect_session":1,"priv_view_activity_logs":1,"priv_export_logs":1}', 1)
ON DUPLICATE KEY UPDATE `username`=`username`;

-- 8. User Two-Factor Table
CREATE TABLE IF NOT EXISTS `user_twofactor` (
  `user_uid` VARCHAR(8) NOT NULL PRIMARY KEY,
  `secret` VARCHAR(128) NOT NULL,
  `enforced` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_twofactor_user` FOREIGN KEY (`user_uid`) REFERENCES `users` (`uid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
  `key` VARCHAR(64) NOT NULL PRIMARY KEY,
  `value` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default global 2FA setting
INSERT INTO `settings` (`key`, `value`) VALUES ('twofactor_global', '0')
ON DUPLICATE KEY UPDATE `value` = `value`;

-- 10. Brute Force Table (IP Rules, Login Attempts, Lockouts)
CREATE TABLE IF NOT EXISTS `bruteforce` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(45) NULL,
  `username` VARCHAR(50) NULL,
  `type` VARCHAR(30) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default brute force settings
INSERT INTO `settings` (`key`, `value`) VALUES 
('bruteforce_enabled', '1'),
('bruteforce_max_attempts', '5'),
('bruteforce_lockout_duration', '15'),
('bruteforce_max_lockouts', '3'),
('bypass_2fa_whitelisted_ip', '1')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

