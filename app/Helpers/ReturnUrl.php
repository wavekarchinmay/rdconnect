<?php
// app/Helpers/ReturnUrl.php

namespace App\Helpers;

class ReturnUrl {
    public const QUERY = 'redirect';

    private static function blocked(): array {
        return [
            '/login',
            '/logout',
            '/setup',
            '/setup/save',
            '/login/twofactor',
            '/auth/status',
            '/theme/toggle',
            '/theme/style',
        ];
    }

    /** App-relative paths that are safe to return to after login. */
    private static function allowedPrefixes(): array {
        return [
            '/dashboard',
            '/remote-devices',
            '/connections',
            '/viewer',
            '/users',
            '/logs',
            '/profile',
            '/settings',
        ];
    }

    /**
     * App-relative path for the current request (e.g. /connections/launch/abc).
     */
    public static function routeFromRequest(): ?string {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = '/' . trim(str_replace('\\', '/', (string)$uri), '/');
        if ($uri === '//' || $uri === '/') {
            $uri = '/dashboard';
        }

        $basePath = parse_url($config['url'] ?? '', PHP_URL_PATH);
        $basePath = '/' . trim(str_replace('\\', '/', (string)$basePath), '/');
        if ($basePath !== '/' && $basePath !== '') {
            if (strpos($uri, $basePath) === 0) {
                $uri = substr($uri, strlen($basePath)) ?: '/dashboard';
                $uri = '/' . trim($uri, '/');
                if ($uri === '/') {
                    $uri = '/dashboard';
                }
            } elseif (strpos($basePath, rtrim($uri, '/') . '/') === 0) {
                // e.g. request /rdpclient while the app lives at /rdpclient/public
                return '/dashboard';
            }
        }

        return self::sanitize($uri);
    }

    public static function sanitize(?string $route): ?string {
        $route = trim((string)$route);
        if ($route === '') {
            return null;
        }
        if (strlen($route) > 180) {
            return null;
        }
        if ($route[0] !== '/' || strpos($route, '//') !== false || strpos($route, '\\') !== false) {
            return null;
        }
        if (preg_match('/[\x00-\x1f\x7f<>"\'@]/', $route)) {
            return null;
        }
        if (!preg_match('#^/[A-Za-z0-9/_.:-]*$#', $route)) {
            return null;
        }

        $normalized = '/' . strtolower(trim($route, '/'));
        foreach (self::blocked() as $blocked) {
            if ($normalized === $blocked || strpos($normalized, $blocked . '/') === 0) {
                return null;
            }
        }
        if (preg_match('#^/connections/status(/|$)#', $normalized)) {
            return null;
        }

        $allowed = false;
        foreach (self::allowedPrefixes() as $prefix) {
            if ($normalized === $prefix || strpos($normalized, $prefix . '/') === 0) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            return null;
        }

        return rtrim($route, '/') ?: '/dashboard';
    }

    public static function encode(string $route): string {
        return rtrim(strtr(base64_encode($route), '+/', '-_'), '=');
    }

    public static function decode(?string $encoded): ?string {
        $encoded = trim((string)$encoded);
        if ($encoded === '' || strlen($encoded) > 320) {
            return null;
        }
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $encoded)) {
            return null;
        }
        $padded = strtr($encoded, '-_', '+/');
        $pad = strlen($padded) % 4;
        if ($pad > 0) {
            $padded .= str_repeat('=', 4 - $pad);
        }
        $raw = base64_decode($padded, true);
        if ($raw === false) {
            return null;
        }
        return self::sanitize($raw);
    }

    public static function fromInput(): ?string {
        $encoded = $_POST[self::QUERY] ?? $_GET[self::QUERY] ?? '';
        return self::decode(is_string($encoded) ? $encoded : '');
    }

    public static function hiddenInput(): string {
        $route = self::fromInput();
        if ($route === null) {
            $route = self::routeFromRequest();
        }
        if ($route === null) {
            return '';
        }
        return '<input type="hidden" name="' . self::QUERY . '" value="' . htmlspecialchars(self::encode($route), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function append(?string $url, ?string $route = null): string {
        $url = (string)$url;
        $route = $route ?? self::fromInput();
        if ($route === null) {
            return $url;
        }
        $sep = (strpos($url, '?') === false) ? '?' : '&';
        return $url . $sep . self::QUERY . '=' . rawurlencode(self::encode($route));
    }

    public static function loginUrl(array $config, ?string $route = null): string {
        if ($route === null) {
            $route = self::fromInput() ?? self::routeFromRequest();
        }
        $url = rtrim($config['url'], '/') . '/login';
        return self::append($url, $route);
    }

    public static function targetUrl(array $config): string {
        $route = self::fromInput();
        if ($route === null) {
            $route = '/dashboard';
        }
        return rtrim($config['url'], '/') . $route;
    }
}
