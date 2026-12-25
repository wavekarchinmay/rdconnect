<?php
// app/Helpers/AppKey.php

namespace App\Helpers;

use App\Models\Connection;
use App\Models\UserTwoFactor;
use Exception;

class AppKey {
    private static $key = null;
    private const PLACEHOLDER = '32_char_random_secret_key_for_encrypting_passwords_12345';

    public static function path(): string {
        return dirname(__DIR__, 2) . '/config/app_key.php';
    }

    public static function fingerprint(?string $key = null): string {
        return substr(hash('sha256', $key ?? self::get()), 0, 16);
    }

    public static function parseInput(string $raw): string {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        if (preg_match("/return\\s+['\"]([^'\"]+)['\"]/", $raw, $m)) {
            return trim($m[1]);
        }
        return preg_replace('/\s+/', '', $raw);
    }

    public static function write(string $key): void {
        if (strlen($key) < 32) {
            throw new Exception('Encryption key must be at least 32 characters.');
        }
        if (Environment::key() !== null) {
            if (!hash_equals(Environment::key(), $key)) {
                throw new Exception('The backup key must match APP_KEY.');
            }
            self::$key = $key;
            return;
        }
        $path = self::path();
        $export = "<?php\n// config/app_key.php — do not commit or share this file\nreturn " . var_export($key, true) . ";\n";
        if (file_put_contents($path, $export, LOCK_EX) === false) {
            throw new Exception('Failed to write config/app_key.php');
        }
        @chmod($path, 0640);
        self::$key = $key;
    }

    public static function get(): string {
        if (Environment::key() !== null) {
            return Environment::key();
        }
        if (self::$key !== null) {
            return self::$key;
        }
        $path = self::path();
        if (is_file($path)) {
            $loaded = require $path;
            if (is_string($loaded) && strlen($loaded) >= 32) {
                self::$key = $loaded;
                return self::$key;
            }
        }
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $fromConfig = (string)($config['app_key'] ?? '');
        if (strlen($fromConfig) >= 32 && $fromConfig !== self::PLACEHOLDER) {
            self::$key = $fromConfig;
            return self::$key;
        }
        throw new Exception('Application encryption key is missing. Create config/app_key.php on this server.');
    }

    /**
     * Create a dedicated key file if missing and re-encrypt secrets that used the placeholder.
     */
    public static function bootstrap(): void {
        if (Environment::key() !== null) {
            return;
        }
        $path = self::path();
        if (is_file($path)) {
            self::get();
            return;
        }

        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $oldKey = (string)($config['app_key'] ?? self::PLACEHOLDER);
        $newKey = bin2hex(random_bytes(32));

        $lockPath = $path . '.lock';
        $lock = @fopen($lockPath, 'c');
        if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return;
        }

        try {
            if (is_file($path)) {
                return;
            }
            $export = "<?php\n// config/app_key.php — do not commit or share this file\nreturn " . var_export($newKey, true) . ";\n";
            if (file_put_contents($path, $export, LOCK_EX) === false) {
                error_log('Failed to write config/app_key.php');
                return;
            }
            @chmod($path, 0640);
            self::$key = $newKey;

            if ($oldKey !== $newKey) {
                self::reencryptSecrets($oldKey, $newKey);
            }
        } catch (Exception $e) {
            error_log('AppKey bootstrap failed: ' . $e->getMessage());
        } finally {
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
                @unlink($lockPath);
            }
        }
    }

    private static function reencryptSecrets(string $oldKey, string $newKey): void {
        if (!file_exists(dirname(__DIR__, 2) . '/config/database.php')) {
            return;
        }
        try {
            $connections = Connection::allSecrets();
            foreach ($connections as $conn) {
                $data = [];
                if (!empty($conn['password'])) {
                    $plain = Crypto::decryptLegacy($conn['password'], $oldKey);
                    if ($plain === '') {
                        $plain = Crypto::decrypt($conn['password'], $oldKey);
                    }
                    if ($plain !== '') {
                        $data['password'] = $plain;
                    }
                }
                if (!empty($conn['sftp_password'])) {
                    $plain = Crypto::decryptLegacy($conn['sftp_password'], $oldKey);
                    if ($plain === '') {
                        $plain = Crypto::decrypt($conn['sftp_password'], $oldKey);
                    }
                    if ($plain !== '') {
                        $data['sftp_password'] = $plain;
                    }
                }
                if (!empty($data)) {
                    // Connection::update encrypts using the current AppKey (new key).
                    Connection::update($conn['rid'], $data);
                }
            }
            UserTwoFactor::reencryptAll($oldKey, $newKey);
        } catch (Exception $e) {
            error_log('Secret re-encryption failed: ' . $e->getMessage());
        }
    }
}
