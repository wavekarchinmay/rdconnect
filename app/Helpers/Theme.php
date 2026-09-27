<?php
// app/Helpers/Theme.php

namespace App\Helpers;

class Theme {
    public const DEFAULT_PACK = 'classic';
    public const DEFAULT_MODE = 'dark';
    private const MODE_COOKIE = 'rdc_color_mode';
    private const USER_MODE_KEY = 'user_color_mode_';

    public static function packs(): array {
        return [
            'classic' => [
                'name' => 'Classic',
                'looks_like' => 'Current RDConnect panel',
                'engine' => 'classic',
                'engine_label' => 'Default',
            ],
            'tw-vercel' => [
                'name' => 'Northstar',
                'looks_like' => 'Vercel dashboard',
                'engine' => 'tailwind',
                'engine_label' => 'Tailwind',
            ],
            'tw-linear' => [
                'name' => 'Orbit',
                'looks_like' => 'Linear',
                'engine' => 'tailwind',
                'engine_label' => 'Tailwind',
            ],
            'tw-stripe' => [
                'name' => 'Ledger',
                'looks_like' => 'Stripe Dashboard',
                'engine' => 'tailwind',
                'engine_label' => 'Tailwind',
            ],
            'tw-github' => [
                'name' => 'Primer',
                'looks_like' => 'GitHub',
                'engine' => 'tailwind',
                'engine_label' => 'Tailwind',
            ],
            'tw-cloudflare' => [
                'name' => 'Edge',
                'looks_like' => 'Cloudflare',
                'engine' => 'tailwind',
                'engine_label' => 'Tailwind',
            ],
            'md-google' => [
                'name' => 'Cloud Console',
                'looks_like' => 'Google Cloud Console',
                'engine' => 'material',
                'engine_label' => 'Material',
            ],
            'md-workspace' => [
                'name' => 'Workspace',
                'looks_like' => 'Google Admin',
                'engine' => 'material',
                'engine_label' => 'Material',
            ],
            'md-firebase' => [
                'name' => 'Forge',
                'looks_like' => 'Firebase Console',
                'engine' => 'material',
                'engine_label' => 'Material',
            ],
            'md-play' => [
                'name' => 'Play',
                'looks_like' => 'Play Console',
                'engine' => 'material',
                'engine_label' => 'Material',
            ],
            'md-you' => [
                'name' => 'You',
                'looks_like' => 'Material You',
                'engine' => 'material',
                'engine_label' => 'Material',
            ],
            'ios-settings' => [
                'name' => 'Settings',
                'looks_like' => 'iOS Settings',
                'engine' => 'ios',
                'engine_label' => 'iOS',
            ],
            'ios-app' => [
                'name' => 'App Kit',
                'looks_like' => 'iOS app chrome',
                'engine' => 'ios',
                'engine_label' => 'iOS',
            ],
            'ios-glass' => [
                'name' => 'Liquid Glass',
                'looks_like' => 'Latest iOS glass',
                'engine' => 'ios',
                'engine_label' => 'iOS',
            ],
            'ios-vision' => [
                'name' => 'Spatial',
                'looks_like' => 'visionOS glass',
                'engine' => 'ios',
                'engine_label' => 'iOS',
            ],
            'ms-rd' => [
                'name' => 'Remote Desktop',
                'looks_like' => 'Microsoft RD Android app',
                'engine' => 'fluent',
                'engine_label' => 'RD Client',
            ],
        ];
    }

    public static function isValid(string $id): bool {
        return isset(self::packs()[$id]);
    }

    public static function id(): string {
        $pack = Branding::setting('ui_pack', self::DEFAULT_PACK);
        return self::isValid($pack) ? $pack : self::DEFAULT_PACK;
    }

    public static function meta(?string $id = null): array {
        $id = $id ?? self::id();
        $packs = self::packs();
        return $packs[$id] ?? $packs[self::DEFAULT_PACK];
    }

    public static function mode(): string {
        Session::start();
        $default = self::defaultMode();
        $userId = Session::get('user_id');
        if (is_string($userId) && $userId !== '') {
            return self::userMode($userId) ?? $default;
        }

        // A browser that has made a choice keeps it on the anonymous login page.
        $browserMode = $_COOKIE[self::MODE_COOKIE] ?? null;
        return self::validMode($browserMode) ? $browserMode : $default;
    }

    private static function validMode($mode): bool {
        return $mode === 'light' || $mode === 'dark';
    }

    private static function defaultMode(): string {
        return Branding::setting('default_color_mode', self::DEFAULT_MODE) === 'light' ? 'light' : 'dark';
    }

    public static function userMode(string $userId): ?string {
        if ($userId === '') {
            return null;
        }
        $mode = Branding::setting(self::USER_MODE_KEY . $userId);
        return self::validMode($mode) ? $mode : null;
    }

    public static function saveUserMode(string $userId, string $mode): void {
        if ($userId === '' || !self::validMode($mode)) {
            throw new \InvalidArgumentException('Invalid user or color mode.');
        }
        Branding::setSetting(self::USER_MODE_KEY . $userId, $mode);
        self::rememberBrowserMode($mode);
    }

    public static function syncBrowserMode(string $userId): void {
        $mode = self::userMode($userId);
        self::rememberBrowserMode($mode);
    }

    private static function rememberBrowserMode(?string $mode): void {
        Session::setPersistentCookie(self::MODE_COOKIE, $mode ?? '', $mode === null ? -3600 : 365 * 24 * 60 * 60);
        if ($mode === null) {
            unset($_COOKIE[self::MODE_COOKIE]);
        } else {
            $_COOKIE[self::MODE_COOKIE] = $mode;
        }
    }

    public static function accent(): string {
        $style = Session::get('theme_style', 'indigo');
        return in_array($style, ['indigo', 'emerald', 'amber'], true) ? $style : 'indigo';
    }

    public static function htmlAttrs(): string {
        $pack = self::id();
        $mode = self::mode();
        $style = self::accent();
        $bits = [
            'data-ui-pack="' . htmlspecialchars($pack, ENT_QUOTES, 'UTF-8') . '"',
            'data-bs-theme="' . htmlspecialchars($mode, ENT_QUOTES, 'UTF-8') . '"',
            'data-theme-style="' . htmlspecialchars($style, ENT_QUOTES, 'UTF-8') . '"',
        ];
        return implode(' ', $bits);
    }

    public static function stylesheets(): array {
        $pack = self::id();
        $files = [
            'assets/css/themes/pack-light.css',
        ];
        if ($pack === self::DEFAULT_PACK) {
            return $files;
        }
        $meta = self::meta($pack);
        $files = [
            'assets/css/themes/motion.css',
            'assets/css/themes/pack-base.css',
        ];
        if ($meta['engine'] === 'tailwind') {
            $files[] = 'assets/css/vendor/tailwind-tokens.css';
        }
        if ($meta['engine'] === 'material') {
            $files[] = 'assets/css/vendor/material-tokens.css';
        }
        $files[] = 'assets/css/themes/' . $pack . '.css';
        $files[] = 'assets/css/themes/pack-light.css';
        return $files;
    }

    public static function savePack(string $id): void {
        if (!self::isValid($id)) {
            throw new \Exception('Unknown theme pack.');
        }
        Branding::setSetting('ui_pack', $id);
    }

    public static function saveDefaultMode(string $mode): void {
        Branding::setSetting('default_color_mode', $mode === 'light' ? 'light' : 'dark');
    }
}
