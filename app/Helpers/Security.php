<?php
// app/Helpers/Security.php

namespace App\Helpers;

class Security {
    public const PROTOCOLS = ['rdp', 'vnc', 'ssh'];

    public static function sendHeaders(): void {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: no-referrer');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('X-XSS-Protection: 0');
        header_remove('X-Powered-By');
        if (!Branding::crawlersAllowed()) {
            header('X-Robots-Tag: noindex, nofollow, noarchive');
        }

        $origin = self::requestOrigin();
        // Blob iframes inherit this CSP. In Firefox 'self' inside a blob: document
        // does not match https:// same-origin URLs, so the origin must be listed
        // on script/connect as well as frame-src. Guacamole's AngularJS client
        // also needs 'unsafe-eval'. Cloudflare Web Analytics injects beacon.min.js.
        $originPart = $origin !== '' ? ' ' . $origin : '';
        $frameSrc = "'self' blob:" . $originPart;
        $ws = self::isHttps() ? 'wss:' : 'ws: wss:';
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'{$originPart} https://static.cloudflareinsights.com",
            "style-src 'self' 'unsafe-inline'{$originPart}",
            "font-src 'self' data:{$originPart}",
            "img-src 'self' data: blob:{$originPart}",
            "connect-src 'self' {$ws}{$originPart} https://static.cloudflareinsights.com https://cloudflareinsights.com",
            "frame-src {$frameSrc}",
            "child-src {$frameSrc}",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'self' blob:{$originPart}",
        ]);
        header('Content-Security-Policy: ' . $csp);
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function requestOrigin(): string {
        $host = self::sanitizeHost($_SERVER['HTTP_HOST'] ?? 'localhost');
        $scheme = self::isHttps() ? 'https' : 'http';
        return $scheme . '://' . $host;
    }

    public static function isHttps(): bool {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        if (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
            return true;
        }

        $forwardedHttps = false;
        $proto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        if ($proto === 'https' || strpos($proto, 'https,') === 0) {
            $forwardedHttps = true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
            $forwardedHttps = true;
        }
        $cfVisitor = (string)($_SERVER['HTTP_CF_VISITOR'] ?? '');
        if ($cfVisitor !== '' && stripos($cfVisitor, '"scheme":"https"') !== false) {
            $forwardedHttps = true;
        }
        return $forwardedHttps;
    }

    public static function sanitizeHost(?string $host): string {
        $host = trim((string)$host);
        if ($host === '' || !preg_match('/^[A-Za-z0-9.:\\[\\]-]+$/', $host)) {
            $host = 'localhost';
        }
        $bare = $host;
        if (strpos($bare, ':') !== false && !preg_match('/^\[[0-9a-fA-F:]+\]/', $bare)) {
            $bare = explode(':', $bare, 2)[0];
        }
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $allowed = [];
        foreach (($config['allowed_hosts'] ?? []) as $extra) {
            $extra = strtolower(trim((string)$extra));
            if ($extra !== '' && !filter_var($extra, FILTER_VALIDATE_IP) && !in_array($extra, ['localhost', '::1'], true)) {
                $allowed[] = $extra;
            }
        }
        if (!$allowed) {
            return $host;
        }
        if (!in_array(strtolower($bare), $allowed, true)) {
            return $allowed[0];
        }
        return $host;
    }

    public static function isTrustedProxy(string $ip): bool {
        if ($ip === '') {
            return false;
        }
        foreach (self::trustedProxies() as $proxy) {
            $proxy = trim((string)$proxy);
            if ($proxy === '') {
                continue;
            }
            if (strpos($proxy, '/') !== false) {
                if (self::ipInCidr($ip, $proxy)) {
                    return true;
                }
                continue;
            }
            if ($ip === $proxy) {
                return true;
            }
        }
        return false;
    }

    private static function ipInCidr(string $ip, string $cidr): bool {
        $parts = explode('/', $cidr, 2);
        if (count($parts) !== 2) {
            return false;
        }
        $subnet = $parts[0];
        $bits = (int)$parts[1];
        $ipBin = @inet_pton($ip);
        $subnetBin = @inet_pton($subnet);
        if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
            return false;
        }
        $len = strlen($ipBin);
        $maxBits = $len * 8;
        if ($bits < 0 || $bits > $maxBits) {
            return false;
        }
        $mask = str_repeat("\xff", intdiv($bits, 8));
        $remain = $bits % 8;
        if ($remain > 0) {
            $mask .= chr((0xff << (8 - $remain)) & 0xff);
        }
        $mask = str_pad($mask, $len, "\x00");
        return ($ipBin & $mask) === ($subnetBin & $mask);
    }

    public static function protocol(?string $protocol): string {
        $protocol = strtolower(trim((string)$protocol));
        return in_array($protocol, self::PROTOCOLS, true) ? $protocol : '';
    }

    public static function protocolClass(?string $protocol): string {
        $protocol = self::protocol($protocol);
        return $protocol !== '' ? $protocol : 'unknown';
    }

    public static function validatePassword(string $password): ?string {
        if (strlen($password) < 12) {
            return 'Password must be at least 12 characters long.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return 'Password must contain at least one letter and one number.';
        }
        return null;
    }

    public static function validateDrivePath(string $path): bool {
        if ($path === '') {
            return false;
        }
        if (strlen($path) > 180) {
            return false;
        }
        return (bool)preg_match('#^/var/lib/guacamole/drives(/[A-Za-z0-9._-]+)*$#', $path);
    }

    public static function validateHostname(string $host): bool {
        $host = trim($host);
        if ($host === '' || strlen($host) > 253) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }
        return (bool)preg_match('/^(?=.{1,253}$)([A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)(\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)*$/', $host);
    }

    public static function safeIdent(string $name): bool {
        return (bool)preg_match('/^[A-Za-z0-9_]+$/', $name);
    }

    public static function trustedProxies(): array {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $proxies = $config['trusted_proxies'] ?? ['127.0.0.1', '::1'];
        if (!is_array($proxies)) {
            return ['127.0.0.1', '::1'];
        }
        return $proxies;
    }
}
