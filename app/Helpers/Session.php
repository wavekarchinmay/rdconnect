<?php
// app/helpers/Session.php

namespace App\Helpers;

class Session {
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            $config = require dirname(__DIR__, 2) . '/config/app.php';
            
            // Isolate CLI sessions to prevent permission conflicts with web server (Apache)
            if (PHP_SAPI === 'cli') {
                session_id('cli-' . bin2hex(random_bytes(16)));
                $cliSessionDir = dirname(__DIR__, 2) . '/storage/sessions_cli';
                if (!is_dir($cliSessionDir)) {
                    @mkdir($cliSessionDir, 0700, true);
                }
                if (is_dir($cliSessionDir) && is_writable($cliSessionDir)) {
                    session_save_path($cliSessionDir);
                }
            } else {
                @ini_set('session.use_strict_mode', '1');
                @ini_set('session.use_only_cookies', '1');
                @ini_set('session.cookie_httponly', '1');
                self::session_secure_cookie_params($config);
            }
            
            session_start();
        }
    }

    public static function setPersistentCookie(string $name, string $value, int $ttlSeconds): void {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $secure = !empty($config['https_required']) || Security::isHttps();
        $options = [
            'expires' => time() + $ttlSeconds,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Strict',
        ];
        if (PHP_VERSION_ID >= 70300) {
            setcookie($name, $value, $options);
            return;
        }
        setcookie($name, $value, $options['expires'], '/; samesite=Strict', '', $secure, true);
    }

    private static function session_secure_cookie_params(array $config) {
        $lifetime = $config['session_lifetime'] ?? 7200;
        $path = '/';
        $domain = '';
        $secure = !empty($config['https_required']) || Security::isHttps();
        $httponly = true;
        $samesite = 'Strict';

        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params([
                'lifetime' => $lifetime,
                'path' => $path,
                'domain' => $domain,
                'secure' => $secure,
                'httponly' => $httponly,
                'samesite' => $samesite
            ]);
        } else {
            session_set_cookie_params($lifetime, $path . '; samesite=' . $samesite, $domain, $secure, $httponly);
        }
    }

    public static function set(string $key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, $default = null) {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool {
        self::start();
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key) {
        self::start();
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }

    public static function destroy() {
        if (session_status() !== PHP_SESSION_NONE) {
            $_SESSION = [];
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(), 
                    '', 
                    time() - 42000,
                    $params["path"], 
                    $params["domain"],
                    $params["secure"], 
                    $params["httponly"]
                );
            }
            session_destroy();
        }
    }

    public static function regenerate(bool $deleteOldSession = true) {
        self::start();
        session_regenerate_id($deleteOldSession);
    }

    /**
     * Get or set flash messages
     */
    public static function flash(string $key, $message = null) {
        self::start();
        if ($message !== null) {
            $_SESSION['flash'][$key] = $message;
            return null;
        }
        
        if (isset($_SESSION['flash'][$key])) {
            $msg = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $msg;
        }
        
        return null;
    }

    /**
     * Resolve the client IP. Forwarded headers are trusted only from configured proxies.
     */
    public static function getClientIp(): string {
        $remote = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if (!Security::isTrustedProxy($remote)) {
            return $remote;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
        if (!empty($_SERVER['HTTP_X_REAL_IP']) && filter_var($_SERVER['HTTP_X_REAL_IP'], FILTER_VALIDATE_IP)) {
            return $_SERVER['HTTP_X_REAL_IP'];
        }
        return $remote;
    }
}
