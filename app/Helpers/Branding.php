<?php
// app/Helpers/Branding.php

namespace App\Helpers;

use App\Models\Setting;
use Exception;

class Branding {
    private static $cache = null;

    public static function directory(): string {
        return dirname(__DIR__, 2) . '/public/assets/branding';
    }

    public static function current(): array {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $config = [];
        try {
            $config = require dirname(__DIR__, 2) . '/config/app.php';
        } catch (Exception $e) {
            $config = [];
        }

        $name = self::setting('brand_name');
        if ($name === '') {
            $name = (string)($config['name'] ?? 'RDConnect');
        }

        $baseUrl = rtrim((string)($config['url'] ?? ''), '/');
        $logoFile = self::setting('brand_logo');
        $iconFile = self::setting('brand_icon');
        $wallLogin = self::setting('wallpaper_login');
        $wallPanel = self::setting('wallpaper_panel');
        $crawlers = self::setting('crawlers_allowed', '0') === '1';
        $asset = function (string $file) use ($baseUrl): string {
            return ($file !== '' && $baseUrl !== '') ? $baseUrl . '/assets/branding/' . rawurlencode($file) : '';
        };

        self::$cache = [
            'name' => $name,
            'logo_file' => $logoFile,
            'icon_file' => $iconFile,
            'logo_url' => $asset($logoFile),
            'icon_url' => $asset($iconFile),
            'wallpaper_login_url' => $asset($wallLogin),
            'wallpaper_panel_url' => $asset($wallPanel),
            'wallpaper_login_opacity' => self::clampOpacity(self::setting('wallpaper_login_opacity', '32')),
            'wallpaper_panel_opacity' => self::clampOpacity(self::setting('wallpaper_panel_opacity', '32')),
            'wallpaper_login_blur' => self::clampBlur(self::setting('wallpaper_login_blur', '14')),
            'wallpaper_panel_blur' => self::clampBlur(self::setting('wallpaper_panel_blur', '14')),
            'crawlers_allowed' => $crawlers,
        ];
        return self::$cache;
    }

    public static function name(): string {
        return self::current()['name'];
    }

    public static function crawlersAllowed(): bool {
        return !empty(self::current()['crawlers_allowed']);
    }

    public static function forgetCache(): void {
        self::$cache = null;
    }

    public static function setting(string $key, string $default = ''): string {
        if (!file_exists(dirname(__DIR__, 2) . '/config/database.php')) {
            return $default;
        }
        try {
            $value = Setting::get($key, $default);
            return $value === null ? $default : (string)$value;
        } catch (Exception $e) {
            return $default;
        }
    }

    public static function setSetting(string $key, string $value): void {
        Setting::set($key, $value);
        self::forgetCache();
    }

    public static function saveName(string $name): void {
        $name = trim($name);
        if ($name === '') {
            $name = 'RDConnect';
        }
        if (strlen($name) > 80) {
            throw new Exception('Application name must be 80 characters or fewer.');
        }
        self::setSetting('brand_name', $name);
    }

    public static function saveCrawlers(bool $allowed): void {
        self::setSetting('crawlers_allowed', $allowed ? '1' : '0');
    }

    public static function clampOpacity($value): int {
        $n = (int)$value;
        if ($n < 0) {
            return 0;
        }
        if ($n > 100) {
            return 100;
        }
        return $n;
    }

    public static function saveWallpaperOpacity(string $surface, $value): void {
        $key = $surface === 'login' ? 'wallpaper_login_opacity' : 'wallpaper_panel_opacity';
        self::setSetting($key, (string)self::clampOpacity($value));
    }

    public static function clampBlur($value): int {
        $n = (int)$value;
        if ($n < 0) {
            return 0;
        }
        if ($n > 40) {
            return 40;
        }
        return $n;
    }

    public static function saveWallpaperBlur(string $surface, $value): void {
        $key = $surface === 'login' ? 'wallpaper_login_blur' : 'wallpaper_panel_blur';
        self::setSetting($key, (string)self::clampBlur($value));
    }

    private static function kindConfig(string $kind): array {
        $kinds = [
            'logo' => ['setting' => 'brand_logo', 'max' => 2 * 1024 * 1024, 'ext' => ['png', 'jpg', 'jpeg', 'webp', 'gif']],
            'icon' => ['setting' => 'brand_icon', 'max' => 512 * 1024, 'ext' => ['png', 'jpg', 'jpeg', 'webp', 'gif', 'ico']],
            'wallpaper_login' => ['setting' => 'wallpaper_login', 'max' => 8 * 1024 * 1024, 'ext' => ['png', 'jpg', 'jpeg', 'webp']],
            'wallpaper_panel' => ['setting' => 'wallpaper_panel', 'max' => 8 * 1024 * 1024, 'ext' => ['png', 'jpg', 'jpeg', 'webp']],
        ];
        if (!isset($kinds[$kind])) {
            throw new Exception('Invalid branding asset type.');
        }
        return $kinds[$kind];
    }

    public static function saveUpload(string $kind, array $file): string {
        $cfg = self::kindConfig($kind);
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new Exception('File upload failed.');
        }

        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new Exception('Uploaded file was not found.');
        }

        $size = (int)($file['size'] ?? 0);
        if ($size < 1 || $size > $cfg['max']) {
            $mb = (int)round($cfg['max'] / 1048576);
            throw new Exception('File must be ' . $mb . ' MB or smaller.');
        }

        $ext = self::detectExtension($tmp, (string)($file['name'] ?? ''));
        if (!in_array($ext, $cfg['ext'], true)) {
            throw new Exception('Unsupported file type.');
        }

        $dir = self::directory();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new Exception('Could not create branding directory.');
        }

        self::deleteKind($kind);
        $filename = $kind . '.' . $ext;
        $dest = $dir . '/' . $filename;
        if (!@move_uploaded_file($tmp, $dest)) {
            throw new Exception('Could not save uploaded file.');
        }
        @chmod($dest, 0644);
        self::setSetting($cfg['setting'], $filename);
        return $filename;
    }

    public static function deleteKind(string $kind): void {
        $cfg = self::kindConfig($kind);
        $dir = self::directory();
        foreach (['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ico'] as $ext) {
            $path = $dir . '/' . $kind . '.' . $ext;
            if (is_file($path)) {
                @unlink($path);
            }
        }
        self::setSetting($cfg['setting'], '');
    }

    public static function exportAssets(): array {
        $out = [
            'name' => self::name(),
            'crawlers_allowed' => self::crawlersAllowed() ? '1' : '0',
            'ui_pack' => Theme::id(),
            'default_color_mode' => self::setting('default_color_mode', 'dark'),
            'wallpaper_login_opacity' => self::clampOpacity(self::setting('wallpaper_login_opacity', '32')),
            'wallpaper_panel_opacity' => self::clampOpacity(self::setting('wallpaper_panel_opacity', '32')),
            'ui_chrome' => Chrome::get(),
            'logo' => null,
            'icon' => null,
            'wallpaper_login' => null,
            'wallpaper_panel' => null,
        ];
        foreach ([
            'logo' => self::setting('brand_logo'),
            'icon' => self::setting('brand_icon'),
            'wallpaper_login' => self::setting('wallpaper_login'),
            'wallpaper_panel' => self::setting('wallpaper_panel'),
        ] as $kind => $filename) {
            if ($filename === '') {
                continue;
            }
            $path = self::directory() . '/' . basename($filename);
            if (!is_file($path)) {
                continue;
            }
            $out[$kind] = [
                'filename' => basename($filename),
                'data' => base64_encode((string)file_get_contents($path)),
            ];
        }
        return $out;
    }

    public static function persistSetting(string $key, string $value, ?\PDO $pdo = null): void {
        if ($pdo) {
            $stmt = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
            $stmt->execute([$key, $value]);
            self::forgetCache();
            return;
        }
        self::setSetting($key, $value);
    }

    public static function importAssets(array $data, ?\PDO $pdo = null): void {
        if (isset($data['name'])) {
            $name = trim((string)$data['name']);
            if ($name === '') {
                $name = 'RDConnect';
            }
            self::persistSetting('brand_name', $name, $pdo);
        }
        if (array_key_exists('crawlers_allowed', $data)) {
            self::persistSetting('crawlers_allowed', ((string)$data['crawlers_allowed'] === '1') ? '1' : '0', $pdo);
        }
        if (!empty($data['ui_pack']) && Theme::isValid((string)$data['ui_pack'])) {
            self::persistSetting('ui_pack', (string)$data['ui_pack'], $pdo);
        }
        if (!empty($data['default_color_mode'])) {
            self::persistSetting('default_color_mode', $data['default_color_mode'] === 'light' ? 'light' : 'dark', $pdo);
        }
        if (isset($data['wallpaper_login_opacity'])) {
            self::persistSetting('wallpaper_login_opacity', (string)self::clampOpacity($data['wallpaper_login_opacity']), $pdo);
        }
        if (isset($data['wallpaper_panel_opacity'])) {
            self::persistSetting('wallpaper_panel_opacity', (string)self::clampOpacity($data['wallpaper_panel_opacity']), $pdo);
        }
        if (isset($data['wallpaper_login_blur'])) {
            self::persistSetting('wallpaper_login_blur', (string)self::clampBlur($data['wallpaper_login_blur']), $pdo);
        }
        if (isset($data['wallpaper_panel_blur'])) {
            self::persistSetting('wallpaper_panel_blur', (string)self::clampBlur($data['wallpaper_panel_blur']), $pdo);
        }
        if (isset($data['ui_chrome'])) {
            $chrome = Chrome::sanitize($data['ui_chrome']);
            self::persistSetting(Chrome::SETTING_KEY, json_encode($chrome), $pdo);
            Chrome::forgetCache();
        }
        foreach (['logo', 'icon', 'wallpaper_login', 'wallpaper_panel'] as $kind) {
            if (empty($data[$kind]) || !is_array($data[$kind]) || empty($data[$kind]['data'])) {
                continue;
            }
            $raw = base64_decode((string)$data[$kind]['data'], true);
            if ($raw === false || $raw === '') {
                continue;
            }
            $filename = basename((string)($data[$kind]['filename'] ?? ($kind . '.png')));
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'ico'];
            if (!in_array($ext, $allowed, true)) {
                $ext = 'png';
            }
            $dir = self::directory();
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new Exception('Could not create branding directory.');
            }
            self::deleteKind($kind);
            $stored = $kind . '.' . $ext;
            if (file_put_contents($dir . '/' . $stored, $raw) === false) {
                throw new Exception('Could not write branding file.');
            }
            @chmod($dir . '/' . $stored, 0644);
            self::persistSetting(self::kindConfig($kind)['setting'], $stored, $pdo);
        }
    }

    public static function robotsTxt(): string {
        if (!self::crawlersAllowed()) {
            return "User-agent: *\nDisallow: /\n";
        }
        return "User-agent: *\nAllow: /\nDisallow: /rdservice\nDisallow: /rdservice/\nDisallow: /login\nDisallow: /login/\n";
    }

    private static function detectExtension(string $tmp, string $originalName): string {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmp);
        $map = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/x-icon' => 'ico',
            'image/vnd.microsoft.icon' => 'ico',
        ];
        if (isset($map[$mime])) {
            $ext = $map[$mime];
        }
        if ($ext === 'svg' || $mime === 'image/svg+xml') {
            throw new Exception('SVG uploads are not allowed.');
        }
        return $ext;
    }
}
