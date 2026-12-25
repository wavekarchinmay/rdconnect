<?php
// app/Helpers/Backup.php

namespace App\Helpers;

use PDO;
use Exception;

class Backup {
    public const FORMAT = 'rdconnect-backup';
    public const VERSION = 1;

    public const SECTIONS = [
        'users' => 'Users, 2FA secrets, color preferences, and connection permissions',
        'connections' => 'Connections and groups (passwords stay encrypted)',
        'guacamole' => 'Guacamole / remote terminal settings',
        'security' => 'Login security settings and IP allow/deny lists',
        'branding' => 'Application name, logo, icon, and crawler policy',
        'logs_activity' => 'Activity and login logs',
        'logs_session' => 'Remote session history',
        'logs_bruteforce' => 'Brute-force and lockout events',
    ];

    public static function export(array $sections, PDO $pdo, string $appKey): array {
        $sections = self::normalizeSections($sections);
        if (!$sections) {
            throw new Exception('Select at least one item to export.');
        }

        $data = [];
        if (in_array('users', $sections, true)) {
            $data['users'] = self::fetch($pdo, 'SELECT uid, secure_id, username, email, password_hash, role, status, permissions, max_simultaneous_connections, allow_file_transfer, must_change_password, created_at, updated_at FROM users ORDER BY id ASC');
            $data['user_twofactor'] = self::fetch($pdo, 'SELECT user_uid, secret, enforced, created_at FROM user_twofactor');
            $data['user_permissions'] = self::fetch($pdo, 'SELECT pid, user_uid, connection_rid, can_connect, created_at FROM user_permissions');
            $data['settings_users'] = self::fetchSettings($pdo, ['twofactor_global']);
            $data['user_color_modes'] = self::fetch($pdo, "SELECT s.`key`, s.`value` FROM settings s INNER JOIN users u ON s.`key` = CONCAT('user_color_mode_', u.uid) WHERE s.`value` IN ('light', 'dark')");
        }
        if (in_array('connections', $sections, true)) {
            $data['connection_groups'] = self::fetch($pdo, 'SELECT gid, name, description, created_at FROM connection_groups ORDER BY id ASC');
            $data['connections'] = self::fetch($pdo, 'SELECT rid, secure_id, group_gid, name, protocol, host, port, username, password, rdc_connection_id, allow_sharing, enabled, sftp_enable, sftp_host, sftp_port, sftp_username, sftp_password, sftp_directory, created_at, updated_at FROM remote_connections ORDER BY id ASC');
        }
        if (in_array('guacamole', $sections, true)) {
            $data['guacamole'] = self::exportGuacamole($appKey);
        }
        if (in_array('security', $sections, true)) {
            $data['settings_security'] = self::fetchSettings($pdo, [
                'bruteforce_enabled', 'bruteforce_max_attempts', 'bruteforce_lockout_duration',
                'bruteforce_max_lockouts', 'bypass_2fa_whitelisted_ip', 'app_domain',
            ]);
            $data['ip_rules'] = self::fetch($pdo, "SELECT ip_address, username, type, created_at FROM bruteforce WHERE type IN ('whitelist','blacklist')");
        }
        if (in_array('branding', $sections, true)) {
            $data['branding'] = Branding::exportAssets();
        }
        if (in_array('logs_activity', $sections, true)) {
            $data['activity_logs'] = self::fetch($pdo, 'SELECT aid, user_uid, action, details, ip_address, created_at FROM activity_logs ORDER BY id ASC');
        }
        if (in_array('logs_session', $sections, true)) {
            $data['session_logs'] = self::fetch($pdo, 'SELECT lid, user_uid, connection_rid, session_id, ip_address, started_at, ended_at FROM session_logs ORDER BY id ASC');
        }
        if (in_array('logs_bruteforce', $sections, true)) {
            $data['bruteforce_logs'] = self::fetch($pdo, "SELECT ip_address, username, type, created_at FROM bruteforce WHERE type NOT IN ('whitelist','blacklist')");
        }

        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exported_at' => gmdate('c'),
            'key_fingerprint' => AppKey::fingerprint($appKey),
            'key_check' => Crypto::encrypt('rdconnect-backup-ok', $appKey),
            'sections' => $sections,
            'data' => $data,
        ];
    }

    public static function parseFile(string $path): array {
        if ($path === '' || !is_file($path)) {
            throw new Exception('Backup file is missing.');
        }
        $raw = file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            throw new Exception('Backup file is empty.');
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || ($decoded['format'] ?? '') !== self::FORMAT) {
            throw new Exception('This file is not a valid RDConnect backup.');
        }
        if ((int)($decoded['version'] ?? 0) > self::VERSION) {
            throw new Exception('This backup was created by a newer version and cannot be imported.');
        }
        if (empty($decoded['data']) || !is_array($decoded['data'])) {
            throw new Exception('Backup file contains no data.');
        }
        return $decoded;
    }

    public static function verifyKey(array $backup, string $appKey): void {
        if (strlen($appKey) < 32) {
            throw new Exception('Encryption key is missing or too short. Paste the value from APP_KEY or config/app_key.php.');
        }
        $check = Crypto::decrypt((string)($backup['key_check'] ?? ''), $appKey);
        if ($check !== 'rdconnect-backup-ok') {
            $fp = (string)($backup['key_fingerprint'] ?? '');
            $msg = 'The encryption key does not match this backup. Use the config/app_key.php file from the server that created the export.';
            if ($fp !== '') {
                $msg .= ' Expected fingerprint: ' . $fp . '.';
            }
            throw new Exception($msg);
        }
    }

    /**
     * @return array{counts:array<string,int>, notes:string[]}
     */
    public static function import(array $backup, array $sections, PDO $pdo, string $appKey, array $options = []): array {
        self::verifyKey($backup, $appKey);
        if (Environment::key() !== null && !hash_equals(Environment::key(), $appKey)) {
            throw new Exception('The backup key must match APP_KEY before restoring.');
        }
        $sections = self::normalizeSections($sections);
        if (!$sections) {
            throw new Exception('Select at least one item to restore.');
        }

        $data = $backup['data'];
        $counts = [];
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            if (in_array('users', $sections, true)) {
                $keepSid = session_id();
                $keepUid = (string)Session::get('user_id', '');
                $pdo->exec('DELETE FROM user_sessions');
                $pdo->exec('DELETE FROM user_twofactor');
                $pdo->exec('DELETE FROM user_permissions');
                $pdo->exec("DELETE FROM settings WHERE LEFT(`key`, 16) = 'user_color_mode_'");
                $pdo->exec('DELETE FROM users');
                $counts['users'] = self::insertRows($pdo, 'users', $data['users'] ?? []);
                $counts['user_twofactor'] = self::insertRows($pdo, 'user_twofactor', $data['user_twofactor'] ?? []);
                $counts['user_permissions'] = self::insertRows($pdo, 'user_permissions', $data['user_permissions'] ?? []);
                self::upsertSettings($pdo, $data['settings_users'] ?? []);
                $validUserIds = array_fill_keys($pdo->query('SELECT uid FROM users')->fetchAll(PDO::FETCH_COLUMN), true);
                $userModes = [];
                $modeRows = $data['user_color_modes'] ?? [];
                foreach (is_array($modeRows) ? $modeRows : [] as $row) {
                    if (!is_array($row) || !isset($row['key'], $row['value'])) {
                        continue;
                    }
                    $key = (string)$row['key'];
                    if (!preg_match('/^user_color_mode_([A-Za-z0-9]{8})$/D', $key, $matches)
                        || !isset($validUserIds[$matches[1]])
                        || !in_array($row['value'], ['light', 'dark'], true)) {
                        continue;
                    }
                    $userModes[] = ['key' => $key, 'value' => $row['value']];
                }
                self::upsertSettings($pdo, $userModes);
                if ($keepSid !== '' && $keepUid !== '') {
                    $exists = $pdo->prepare('SELECT uid FROM users WHERE uid = ? LIMIT 1');
                    $exists->execute([$keepUid]);
                    if ($exists->fetchColumn()) {
                        $ins = $pdo->prepare('INSERT INTO user_sessions (usid, user_uid, session_id, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)');
                        $ins->execute([
                            substr(bin2hex(random_bytes(8)), 0, 8),
                            $keepUid,
                            $keepSid,
                            Session::getClientIp(),
                            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                        ]);
                    }
                }
            }
            if (in_array('connections', $sections, true)) {
                $pdo->exec('DELETE FROM remote_connections');
                $pdo->exec('DELETE FROM connection_groups');
                $counts['connection_groups'] = self::insertRows($pdo, 'connection_groups', $data['connection_groups'] ?? []);
                $counts['connections'] = self::insertRows($pdo, 'remote_connections', $data['connections'] ?? []);
            }
            if (in_array('security', $sections, true)) {
                self::upsertSettings($pdo, $data['settings_security'] ?? []);
                $pdo->exec("DELETE FROM bruteforce WHERE type IN ('whitelist','blacklist')");
                $counts['ip_rules'] = self::insertRows($pdo, 'bruteforce', $data['ip_rules'] ?? []);
            }
            if (in_array('logs_activity', $sections, true)) {
                $pdo->exec('DELETE FROM activity_logs');
                $counts['activity_logs'] = self::insertRows($pdo, 'activity_logs', $data['activity_logs'] ?? []);
            }
            if (in_array('logs_session', $sections, true)) {
                $pdo->exec('DELETE FROM session_logs');
                $counts['session_logs'] = self::insertRows($pdo, 'session_logs', $data['session_logs'] ?? []);
            }
            if (in_array('logs_bruteforce', $sections, true)) {
                $pdo->exec("DELETE FROM bruteforce WHERE type NOT IN ('whitelist','blacklist')");
                $counts['bruteforce_logs'] = self::insertRows($pdo, 'bruteforce', $data['bruteforce_logs'] ?? []);
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        if (in_array('guacamole', $sections, true) && !empty($data['guacamole']) && is_array($data['guacamole'])) {
            self::writeGuacamole($data['guacamole'], $appKey, $options);
            $counts['guacamole'] = 1;
        }
        if (in_array('branding', $sections, true) && !empty($data['branding']) && is_array($data['branding'])) {
            Branding::importAssets($data['branding'], $pdo);
            $counts['branding'] = 1;
        }

        AppKey::write($appKey);
        return ['counts' => $counts];
    }

    public static function firstAdminUsername(array $backup): string {
        foreach (($backup['data']['users'] ?? []) as $user) {
            if (($user['role'] ?? '') === 'admin' && !empty($user['username'])) {
                return (string)$user['username'];
            }
        }
        return '';
    }

    public static function normalizeSections(array $sections): array {
        $out = [];
        foreach ($sections as $section) {
            $section = (string)$section;
            if (isset(self::SECTIONS[$section])) {
                $out[] = $section;
            }
        }
        return array_values(array_unique($out));
    }

    private static function exportGuacamole(string $appKey): array {
        $path = dirname(__DIR__, 2) . '/config/rdconnect.php';
        $cfg = is_file($path) ? require $path : [];
        if (!is_array($cfg)) {
            $cfg = [];
        }
        unset($cfg['requires_env']);
        if (Environment::guacamole()) {
            unset($cfg['api_username'], $cfg['api_password']);
        }
        $password = (string)($cfg['api_password'] ?? '');
        unset($cfg['api_password']);
        if ($password !== '') {
            $cfg['api_password_enc'] = Crypto::encrypt($password, $appKey);
        }
        return $cfg;
    }

    public static function writeGuacamole(array $cfg, string $appKey, array $options = []): void {
        if (!empty($cfg['api_password_enc'])) {
            $cfg['api_password'] = Crypto::decrypt((string)$cfg['api_password_enc'], $appKey);
            unset($cfg['api_password_enc']);
        }
        if (!empty($options['api_base_url'])) {
            $cfg['api_base_url'] = $options['api_base_url'];
        }
        if (!empty($options['api_username'])) {
            $cfg['api_username'] = $options['api_username'];
        }
        if (isset($options['api_password']) && $options['api_password'] !== '') {
            $cfg['api_password'] = $options['api_password'];
        }
        $cfg = Environment::guacamole() + $cfg;
        if (empty($cfg['api_base_url'])) {
            $cfg['api_base_url'] = 'http://127.0.0.1:8080/guacamole';
        }
        if (!is_string($cfg['api_base_url']) || GuacamoleProxy::parseApiBaseUrl($cfg['api_base_url']) === null) {
            throw new Exception('Backup contains an invalid Guacamole API URL.');
        }
        $path = dirname(__DIR__, 2) . '/config/rdconnect.php';
        $code = "<?php\n// config/rdconnect.php\n\nreturn " . var_export(Environment::forStorage($cfg, 'rdconnect'), true) . ";\n";
        $oldCode = is_file($path) ? file_get_contents($path) : null;
        if (is_file($path) && $oldCode === false) {
            throw new Exception('Failed to read config/rdconnect.php');
        }
        if (!AtomicFile::write($path, $code, 0640)) {
            throw new Exception('Failed to write config/rdconnect.php');
        }
        if (!GuacamoleProxy::writeHtaccess($cfg['api_base_url'], !empty($cfg['use_proxy']))) {
            if (is_string($oldCode) && !AtomicFile::write($path, $oldCode, 0640)) {
                error_log('Failed to restore Guacamole configuration after proxy update failure.');
            }
            throw new Exception('Failed to update Guacamole proxy rules; previous configuration was restored if possible.');
        }
    }

    private static function fetch(PDO $pdo, string $sql): array {
        $stmt = $pdo->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    private static function fetchSettings(PDO $pdo, array $keys): array {
        if (!$keys) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $pdo->prepare("SELECT `key`, `value` FROM settings WHERE `key` IN ({$placeholders})");
        $stmt->execute(array_values($keys));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function upsertSettings(PDO $pdo, array $rows): void {
        $stmt = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
        foreach ($rows as $row) {
            if (empty($row['key'])) {
                continue;
            }
            $stmt->execute([(string)$row['key'], (string)($row['value'] ?? '')]);
        }
    }

    private static function insertRows(PDO $pdo, string $table, array $rows): int {
        if (!Security::safeIdent($table)) {
            throw new Exception('Invalid table name.');
        }
        $count = 0;
        foreach ($rows as $row) {
            if (!is_array($row) || !$row) {
                continue;
            }
            unset($row['id']);
            $cols = [];
            $placeholders = [];
            $params = [];
            foreach ($row as $col => $val) {
                if (!Security::safeIdent((string)$col)) {
                    continue;
                }
                $cols[] = '`' . $col . '`';
                $placeholders[] = '?';
                $params[] = $val;
            }
            if (!$cols) {
                continue;
            }
            $sql = 'INSERT INTO `' . $table . '` (' . implode(',', $cols) . ') VALUES (' . implode(',', $placeholders) . ')';
            $pdo->prepare($sql)->execute($params);
            $count++;
        }
        return $count;
    }
}
