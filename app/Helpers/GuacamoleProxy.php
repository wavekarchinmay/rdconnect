<?php
// app/Helpers/GuacamoleProxy.php

namespace App\Helpers;

class GuacamoleProxy {
    /**
     * Parse and strictly validate a Guacamole API base URL used for reverse-proxy rules.
     *
     * @return array{scheme:string,host:string,port:int,path:string,wsScheme:string,httpScheme:string}|null
     */
    public static function parseApiBaseUrl(string $apiBaseUrl): ?array {
        if (strpbrk($apiBaseUrl, "\r\n\t <>\"'\\") !== false) {
            return null;
        }
        $parsed = parse_url($apiBaseUrl);
        if ($parsed === false || empty($parsed['scheme']) || empty($parsed['host'])
            || isset($parsed['user']) || isset($parsed['pass'])
            || isset($parsed['query']) || isset($parsed['fragment'])) {
            return null;
        }

        $scheme = strtolower($parsed['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = $parsed['host'];
        $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
        if (!$isIp && !preg_match('/^[A-Za-z0-9.-]+$/', $host)) {
            return null;
        }

        $port = isset($parsed['port']) ? (int)$parsed['port'] : ($scheme === 'https' ? 443 : 80);
        if ($port < 1 || $port > 65535) {
            return null;
        }

        $path = isset($parsed['path']) ? trim($parsed['path'], '/') : 'guacamole';
        if ($path === '') {
            $path = 'guacamole';
        }
        if (!preg_match('#^[A-Za-z0-9/_-]+$#', $path)) {
            return null;
        }

        return [
            'scheme' => $scheme,
            'host' => $host,
            'port' => $port,
            'path' => '/' . $path,
            'wsScheme' => ($scheme === 'https') ? 'wss' : 'ws',
            'httpScheme' => $scheme,
        ];
    }

    /**
     * Rewrite rules that deny Guacamole admin/auth APIs on the public proxy.
     * Viewer sessions use a pre-issued client token and the websocket/tunnel only.
     */
    public static function proxyGuardRules(): string {
        $rules  = "    # Block opening the Guacamole UI as a top-level browser tab (iframe/websocket still allowed)\n";
        $rules .= "    RewriteCond %{HTTP:Sec-Fetch-Dest} ^document$ [NC]\n";
        $rules .= "    RewriteRule ^rdservice(/.*)?$ - [F,L]\n";
        $rules .= "    # POST /api/tokens must stay allowed: the viewer redeems the pre-issued client token.\n";
        $rules .= "    # Password logins (username=) are still possible here; admin directory APIs stay denied below.\n";
        $rules .= "    # Deny Guacamole admin directory APIs\n";
        $rules .= "    RewriteRule ^rdservice/api/session/data/[^/]+/users(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteRule ^rdservice/api/session/data/[^/]+/userGroups(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteRule ^rdservice/api/session/data/[^/]+/sharingProfiles(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteRule ^rdservice/api/session/data/[^/]+/history(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteRule ^rdservice/api/session/data/[^/]+/activeConnections(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteRule ^rdservice/api/session/data/[^/]+/connections/?$ - [F,L]\n";
        $rules .= "    RewriteRule ^rdservice/api/session/data/[^/]+/connections/[^/]+/parameters(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteCond %{REQUEST_METHOD} !^(GET|HEAD|OPTIONS)$\n";
        $rules .= "    RewriteRule ^rdservice/api/session/data/ - [F,L]\n\n";
        return $rules;
    }

    /**
     * Vhost-level equivalents (full URI prefix) so guards apply even if .htaccess is skipped.
     */
    public static function vhostGuardRules(string $urlPrefix = '(?:public/)?'): string {
        $p = $urlPrefix;
        $rules  = "    RewriteRule ^{$p}rdservice/api/session/data/[^/]+/users(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteRule ^{$p}rdservice/api/session/data/[^/]+/userGroups(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteRule ^{$p}rdservice/api/session/data/[^/]+/sharingProfiles(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteRule ^{$p}rdservice/api/session/data/[^/]+/history(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteRule ^{$p}rdservice/api/session/data/[^/]+/activeConnections(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteRule ^{$p}rdservice/api/session/data/[^/]+/connections/?$ - [F,L]\n";
        $rules .= "    RewriteRule ^{$p}rdservice/api/session/data/[^/]+/connections/[^/]+/parameters(/.*)?$ - [F,L]\n";
        $rules .= "    RewriteCond %{REQUEST_METHOD} !^(GET|HEAD|OPTIONS)$\n";
        $rules .= "    RewriteRule ^{$p}rdservice/api/session/data/ - [F,L]\n";
        return $rules;
    }

    public static function securityHeaderBlock(): string {
        $block  = "<IfModule mod_headers.c>\n";
        $block .= "    Header always set X-Content-Type-Options \"nosniff\"\n";
        $block .= "    Header always set X-Frame-Options \"SAMEORIGIN\"\n";
        $block .= "    Header always set Referrer-Policy \"no-referrer\"\n";
        $block .= "    Header always set Permissions-Policy \"camera=(), microphone=(), geolocation=()\"\n";
        $block .= "    Header always unset X-Powered-By\n";
        $block .= "    # Strip Cookie header for rdservice proxy requests to allow multiple simultaneous connections\n";
        $block .= "    SetEnvIf Request_URI \"rdservice\" IS_RDSERVICE\n";
        $block .= "    SetEnvIfNoCase Upgrade \"websocket\" IS_WEBSOCKET\n";
        $block .= "    RequestHeader unset Cookie env=IS_RDSERVICE\n";
        $block .= "    Header always set Content-Security-Policy \"default-src 'self' 'unsafe-inline' 'unsafe-eval'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://static.cloudflareinsights.com; connect-src 'self' ws: wss: https://static.cloudflareinsights.com https://cloudflareinsights.com; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; font-src 'self' data:; frame-src 'self' blob:; child-src 'self' blob:; frame-ancestors 'self'; object-src 'self' blob:; base-uri 'self'\" env=IS_RDSERVICE\n";
        $block .= "    Header always set X-Frame-Options \"SAMEORIGIN\" env=IS_RDSERVICE\n";
        $block .= "    Header always unset Content-Security-Policy env=IS_WEBSOCKET\n";
        $block .= "    Header always unset X-Frame-Options env=IS_WEBSOCKET\n";
        $block .= "</IfModule>\n\n";
        return $block;
    }

    /**
     * @return array{root:string,public:string}|null
     */
    public static function renderHtaccess(string $apiBaseUrl, bool $useProxy = true): ?array {
        $parsed = self::parseApiBaseUrl($apiBaseUrl);
        if ($parsed === null) {
            return null;
        }

        $wsScheme = $parsed['wsScheme'];
        $httpScheme = $parsed['httpScheme'];
        $host = $parsed['host'];
        $port = ':' . $parsed['port'];
        $path = $parsed['path'];
        $headers = self::securityHeaderBlock();
        $guards = self::proxyGuardRules();

        $generatedHtaccess = "# URL rewrite rules to point all requests to the public front controller.\n\n";
        $generatedHtaccess .= "Options -Indexes\n\n";
        $generatedHtaccess .= "<FilesMatch \"^\\.env(?:\\..*)?$\">\n    Require all denied\n</FilesMatch>\n\n";
        $generatedHtaccess .= $headers;
        $generatedHtaccess .= "<IfModule mod_rewrite.c>\n";
        $generatedHtaccess .= "    RewriteEngine On\n\n";
        $generatedHtaccess .= $useProxy ? $guards : "    RewriteRule ^rdservice(/.*)?$ - [F,L]\n\n";
        if ($useProxy) {
            $generatedHtaccess .= "    # Proxy WebSocket connections (requires mod_proxy_wstunnel)\n";
            $generatedHtaccess .= "    RewriteCond %{HTTP:Upgrade} websocket [NC]\n";
            $generatedHtaccess .= "    RewriteRule ^rdservice$ {$wsScheme}://{$host}{$port}{$path}/ [P,L]\n";
            $generatedHtaccess .= "    RewriteCond %{HTTP:Upgrade} websocket [NC]\n";
            $generatedHtaccess .= "    RewriteRule ^rdservice/(.*)$ {$wsScheme}://{$host}{$port}{$path}/\$1 [P,L]\n\n";
            $generatedHtaccess .= "    # Proxy HTTP connections (fallback)\n";
            $generatedHtaccess .= "    RewriteRule ^rdservice$ {$httpScheme}://{$host}{$port}{$path}/ [P,L]\n";
            $generatedHtaccess .= "    RewriteRule ^rdservice/(.*)$ {$httpScheme}://{$host}{$port}{$path}/\$1 [P,L]\n\n";
        }
        $generatedHtaccess .= "    # Direct empty root path to the front controller\n";
        $generatedHtaccess .= "    RewriteRule ^$ public/index.php [L]\n\n";
        $generatedHtaccess .= "    # Exclude existing files and folders (e.g. assets) from rewriting\n";
        $generatedHtaccess .= "    RewriteCond %{REQUEST_FILENAME} !-f\n";
        $generatedHtaccess .= "    RewriteCond %{REQUEST_FILENAME} !-d\n\n";
        $generatedHtaccess .= "    # Rewrite other requests to public/index.php?route=path\n";
        $generatedHtaccess .= "    RewriteRule ^(.*)$ public/index.php?route=\$1 [L,QSA]\n";
        $generatedHtaccess .= "</IfModule>\n";

        $generatedPublicHtaccess = "# URL rewrite rules for accessing pages via the public directory.\n\n";
        $generatedPublicHtaccess .= "Options -Indexes\n\n";
        $generatedPublicHtaccess .= $headers;
        $generatedPublicHtaccess .= "<IfModule mod_rewrite.c>\n";
        $generatedPublicHtaccess .= "    RewriteEngine On\n\n";
        $generatedPublicHtaccess .= $useProxy ? $guards : "    RewriteRule ^rdservice(/.*)?$ - [F,L]\n\n";
        if ($useProxy) {
            $generatedPublicHtaccess .= "    # Proxy WebSocket connections (requires mod_proxy_wstunnel)\n";
            $generatedPublicHtaccess .= "    RewriteCond %{HTTP:Upgrade} websocket [NC]\n";
            $generatedPublicHtaccess .= "    RewriteRule ^rdservice$ {$wsScheme}://{$host}{$port}{$path}/ [P,L]\n";
            $generatedPublicHtaccess .= "    RewriteCond %{HTTP:Upgrade} websocket [NC]\n";
            $generatedPublicHtaccess .= "    RewriteRule ^rdservice/(.*)$ {$wsScheme}://{$host}{$port}{$path}/\$1 [P,L]\n\n";
            $generatedPublicHtaccess .= "    # Proxy HTTP connections (fallback)\n";
            $generatedPublicHtaccess .= "    RewriteRule ^rdservice$ {$httpScheme}://{$host}{$port}{$path}/ [P,L]\n";
            $generatedPublicHtaccess .= "    RewriteRule ^rdservice/(.*)$ {$httpScheme}://{$host}{$port}{$path}/\$1 [P,L]\n\n";
        }
        $generatedPublicHtaccess .= "    # Exclude existing files and folders\n";
        $generatedPublicHtaccess .= "    RewriteCond %{REQUEST_FILENAME} !-f\n";
        $generatedPublicHtaccess .= "    RewriteCond %{REQUEST_FILENAME} !-d\n\n";
        $generatedPublicHtaccess .= "    # Forward everything else to index.php\n";
        $generatedPublicHtaccess .= "    RewriteRule ^(.*)$ index.php?route=\$1 [L,QSA]\n";
        $generatedPublicHtaccess .= "</IfModule>\n";

        return ['root' => $generatedHtaccess, 'public' => $generatedPublicHtaccess];
    }

    /**
     * Rewrite root and public .htaccess proxy rules to match the Guacamole API URL.
     */
    public static function writeHtaccess(string $apiBaseUrl, bool $useProxy = true): bool {
        $files = self::renderHtaccess($apiBaseUrl, $useProxy);
        if ($files === null) {
            return false;
        }

        $root = dirname(__DIR__, 2);
        $rootPath = $root . '/.htaccess';
        $publicPath = $root . '/public/.htaccess';
        $oldRoot = is_file($rootPath) ? file_get_contents($rootPath) : null;
        if (!AtomicFile::write($rootPath, $files['root'], 0644)) {
            return false;
        }
        if (!AtomicFile::write($publicPath, $files['public'], 0644)) {
            if (is_string($oldRoot)) {
                AtomicFile::write($rootPath, $oldRoot, 0644);
            }
            return false;
        }
        return true;
    }

    /**
     * Map legacy SSH color-scheme labels to Apache Guacamole values.
     */
    public static function normalizeColorScheme(string $scheme): string {
        $map = [
            'black-on-white' => 'black-white',
            'white-on-black' => 'white-black',
            'gray-on-black' => 'gray-black',
            'green-on-black' => 'green-black',
            'black-white' => 'black-white',
            'white-black' => 'white-black',
            'gray-black' => 'gray-black',
            'green-black' => 'green-black',
        ];
        return $map[$scheme] ?? 'gray-black';
    }

    /**
     * Encode a Guacamole client identifier (connection id + type + data source).
     */
    public static function encodeClientIdentifier(string $connectionId, string $dataSource): string {
        $raw = $connectionId . "\0" . 'c' . "\0" . $dataSource;
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
