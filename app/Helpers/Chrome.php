<?php
// app/Helpers/Chrome.php

namespace App\Helpers;

class Chrome {
    const SETTING_KEY = 'ui_chrome';

    private static $cache = null;

    public static function surfaces(): array {
        return [
            'sidebar' => [
                'label' => 'Sidebar',
                'help' => 'Background, nav, active item, badge, glass, and shadow for the left rail.',
                'fields' => [
                    'bg' => ['type' => 'color', 'label' => 'Background'],
                    'text' => ['type' => 'color', 'label' => 'Text / brand'],
                    'muted' => ['type' => 'color', 'label' => 'Muted text'],
                    'active_bg' => ['type' => 'color', 'label' => 'Active background'],
                    'active_text' => ['type' => 'color', 'label' => 'Active text'],
                    'hover_bg' => ['type' => 'color', 'label' => 'Hover background'],
                    'badge_bg' => ['type' => 'color', 'label' => 'Profile badge'],
                    'border' => ['type' => 'color', 'label' => 'Border'],
                    'opacity' => ['type' => 'range', 'label' => 'Transparency', 'min' => 0, 'max' => 100, 'suffix' => '%', 'hint' => '100 is solid. Lower values let wallpaper show through.'],
                    'blur' => ['type' => 'range', 'label' => 'Blur', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                    'shadow' => ['type' => 'range', 'label' => 'Shadow', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                ],
            ],
            'topbar' => [
                'label' => 'Top bar',
                'help' => 'Page title bar across the top of the panel.',
                'fields' => [
                    'bg' => ['type' => 'color', 'label' => 'Background'],
                    'text' => ['type' => 'color', 'label' => 'Text'],
                    'border' => ['type' => 'color', 'label' => 'Border'],
                    'opacity' => ['type' => 'range', 'label' => 'Transparency', 'min' => 0, 'max' => 100, 'suffix' => '%'],
                    'blur' => ['type' => 'range', 'label' => 'Blur', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                    'shadow' => ['type' => 'range', 'label' => 'Shadow', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                ],
            ],
            'card' => [
                'label' => 'Cards',
                'help' => 'Glass cards used on dashboard, settings, and most panels.',
                'fields' => [
                    'bg' => ['type' => 'color', 'label' => 'Background'],
                    'text' => ['type' => 'color', 'label' => 'Text'],
                    'border' => ['type' => 'color', 'label' => 'Border'],
                    'opacity' => ['type' => 'range', 'label' => 'Transparency', 'min' => 0, 'max' => 100, 'suffix' => '%'],
                    'blur' => ['type' => 'range', 'label' => 'Blur', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                    'shadow' => ['type' => 'range', 'label' => 'Shadow', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                ],
            ],
            'table' => [
                'label' => 'Lists',
                'help' => 'Data lists inside cards (users, connections, sessions, logs).',
                'fields' => [
                    'bg' => ['type' => 'color', 'label' => 'Background'],
                    'text' => ['type' => 'color', 'label' => 'Text'],
                    'header_text' => ['type' => 'color', 'label' => 'Header text'],
                    'border' => ['type' => 'color', 'label' => 'Border'],
                    'opacity' => ['type' => 'range', 'label' => 'Transparency', 'min' => 0, 'max' => 100, 'suffix' => '%'],
                    'blur' => ['type' => 'range', 'label' => 'Blur', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                    'shadow' => ['type' => 'range', 'label' => 'Shadow', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                ],
            ],
            'button' => [
                'label' => 'Panel buttons',
                'help' => 'Primary actions in the logged-in panel (save, add, connect). Transparency and blur work like cards.',
                'fields' => [
                    'bg' => ['type' => 'color', 'label' => 'Background'],
                    'text' => ['type' => 'color', 'label' => 'Text'],
                    'border' => ['type' => 'color', 'label' => 'Border'],
                    'hover_bg' => ['type' => 'color', 'label' => 'Hover background'],
                    'opacity' => ['type' => 'range', 'label' => 'Transparency', 'min' => 0, 'max' => 100, 'suffix' => '%', 'hint' => '100 is solid. Lower values let wallpaper or the card show through.'],
                    'blur' => ['type' => 'range', 'label' => 'Blur', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                    'shadow' => ['type' => 'range', 'label' => 'Shadow', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                ],
            ],
            'tab' => [
                'label' => 'Tabs',
                'help' => 'Page tabs (Security) and the Dark/Light switch on this page. Blur, transparency, and shadow apply to the active tab.',
                'fields' => [
                    'bg' => ['type' => 'color', 'label' => 'Background'],
                    'text' => ['type' => 'color', 'label' => 'Text'],
                    'border' => ['type' => 'color', 'label' => 'Border'],
                    'hover_bg' => ['type' => 'color', 'label' => 'Hover background'],
                    'active_bg' => ['type' => 'color', 'label' => 'Active background'],
                    'active_text' => ['type' => 'color', 'label' => 'Active text'],
                    'opacity' => ['type' => 'range', 'label' => 'Transparency', 'min' => 0, 'max' => 100, 'suffix' => '%', 'hint' => '100 is solid. Lower values let wallpaper or the page show through the active tab.'],
                    'blur' => ['type' => 'range', 'label' => 'Blur', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                    'shadow' => ['type' => 'range', 'label' => 'Shadow', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                ],
            ],
            'login' => [
                'label' => 'Login card',
                'help' => 'Sign-in and setup cards. These colors also serve as the base for 2FA verification.',
                'fields' => [
                    'bg' => ['type' => 'color', 'label' => 'Background'],
                    'text' => ['type' => 'color', 'label' => 'Text'],
                    'border' => ['type' => 'color', 'label' => 'Border'],
                    'opacity' => ['type' => 'range', 'label' => 'Transparency', 'min' => 0, 'max' => 100, 'suffix' => '%'],
                    'blur' => ['type' => 'range', 'label' => 'Blur', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                    'shadow' => ['type' => 'range', 'label' => 'Shadow', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                ],
            ],
            'login_button' => [
                'label' => 'Login buttons',
                'help' => 'Public sign-in and setup buttons. The 2FA verification button can be customized below.',
                'fields' => [
                    'bg' => ['type' => 'color', 'label' => 'Background'],
                    'text' => ['type' => 'color', 'label' => 'Text'],
                    'border' => ['type' => 'color', 'label' => 'Border'],
                    'hover_bg' => ['type' => 'color', 'label' => 'Hover background'],
                    'opacity' => ['type' => 'range', 'label' => 'Transparency', 'min' => 0, 'max' => 100, 'suffix' => '%', 'hint' => '100 is solid. Lower values let the wallpaper show through.'],
                    'blur' => ['type' => 'range', 'label' => 'Blur', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                    'shadow' => ['type' => 'range', 'label' => 'Shadow', 'min' => 0, 'max' => 40, 'suffix' => 'px'],
                ],
            ],
            'twofactor' => [
                'label' => '2FA verification',
                'help' => 'The code verification screen shown after password sign-in. Overrides shared login colors when set.',
                'fields' => [
                    'page_bg' => ['type' => 'color', 'label' => 'Page background'],
                    'bg' => ['type' => 'color', 'label' => 'Card background'],
                    'text' => ['type' => 'color', 'label' => 'Main text'],
                    'heading' => ['type' => 'color', 'label' => 'Heading / icon'],
                    'muted' => ['type' => 'color', 'label' => 'Supporting text / links'],
                    'border' => ['type' => 'color', 'label' => 'Card border'],
                    'input_bg' => ['type' => 'color', 'label' => 'Code field background'],
                    'input_text' => ['type' => 'color', 'label' => 'Code field text'],
                    'input_border' => ['type' => 'color', 'label' => 'Code field border'],
                    'button_bg' => ['type' => 'color', 'label' => 'Verify button background'],
                    'button_text' => ['type' => 'color', 'label' => 'Verify button text'],
                    'button_hover_bg' => ['type' => 'color', 'label' => 'Verify button hover'],
                ],
            ],
        ];
    }

    public static function empty(): array {
        $modes = [];
        foreach (['dark', 'light'] as $mode) {
            $row = ['primary' => '', 'secondary' => ''];
            foreach (self::surfaces() as $id => $meta) {
                $row[$id] = [];
                foreach ($meta['fields'] as $field => $_) {
                    $row[$id][$field] = '';
                }
            }
            $modes[$mode] = $row;
        }
        return $modes;
    }

    public static function get(): array {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $raw = Branding::setting(self::SETTING_KEY, '');
        $decoded = [];
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                $decoded = [];
            }
        }
        self::$cache = self::sanitize($decoded);
        return self::$cache;
    }

    public static function forgetCache(): void {
        self::$cache = null;
    }

    public static function save($input): array {
        $clean = self::sanitize($input);
        Branding::setSetting(self::SETTING_KEY, json_encode($clean));
        self::$cache = $clean;
        return $clean;
    }

    public static function sanitize($input): array {
        $out = self::empty();
        if (!is_array($input)) {
            return $out;
        }
        $surfaces = self::surfaces();
        foreach (['dark', 'light'] as $mode) {
            if (!isset($input[$mode]) || !is_array($input[$mode])) {
                continue;
            }
            $out[$mode]['primary'] = self::sanitizeColor($input[$mode]['primary'] ?? '');
            $out[$mode]['secondary'] = self::sanitizeColor($input[$mode]['secondary'] ?? '');
            foreach ($surfaces as $sid => $meta) {
                $src = isset($input[$mode][$sid]) && is_array($input[$mode][$sid]) ? $input[$mode][$sid] : [];
                foreach ($meta['fields'] as $field => $spec) {
                    $val = isset($src[$field]) ? $src[$field] : '';
                    if ($spec['type'] === 'color') {
                        $out[$mode][$sid][$field] = self::sanitizeColor($val);
                    } else {
                        $out[$mode][$sid][$field] = self::sanitizeRange($val, (int)$spec['min'], (int)$spec['max']);
                    }
                }
            }
        }
        return $out;
    }

    public static function sanitizeColor($value): string {
        $value = strtolower(trim((string)$value));
        if ($value === '' || $value === 'inherit' || $value === 'default') {
            return '';
        }
        if ($value[0] !== '#') {
            $value = '#' . $value;
        }
        if (preg_match('/^#[0-9a-f]{3}$/', $value)) {
            return '#' . $value[1] . $value[1] . $value[2] . $value[2] . $value[3] . $value[3];
        }
        if (preg_match('/^#[0-9a-f]{6}$/', $value)) {
            return $value;
        }
        return '';
    }

    public static function sanitizeRange($value, int $min, int $max): string {
        $value = trim((string)$value);
        if ($value === '' || strtolower($value) === 'default' || strtolower($value) === 'inherit') {
            return '';
        }
        if (!is_numeric($value)) {
            return '';
        }
        $n = (int)$value;
        if ($n < $min) {
            $n = $min;
        }
        if ($n > $max) {
            $n = $max;
        }
        return (string)$n;
    }

    public static function hexToRgb(string $hex): ?array {
        $hex = self::sanitizeColor($hex);
        if ($hex === '') {
            return null;
        }
        return [
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        ];
    }

    public static function colorWithOpacity(string $hex, $opacity): ?string {
        $rgb = self::hexToRgb($hex);
        if ($rgb === null) {
            return null;
        }
        $alpha = 1.0;
        if ($opacity !== '' && $opacity !== null && is_numeric($opacity)) {
            $alpha = max(0, min(100, (int)$opacity)) / 100;
        }
        return sprintf('rgba(%d,%d,%d,%.3f)', $rgb[0], $rgb[1], $rgb[2], $alpha);
    }

    public static function css(?array $data = null): string {
        $data = $data !== null ? self::sanitize($data) : self::get();
        $chunks = [];
        foreach (['dark', 'light'] as $mode) {
            $css = self::modeCss($mode, $data[$mode]);
            if ($css !== '') {
                $chunks[] = $css;
            }
        }
        return implode("\n", $chunks);
    }

    private static function roots(string $mode): array {
        return [
            'html[data-bs-theme="' . $mode . '"]',
            'html[data-ui-pack][data-bs-theme="' . $mode . '"]',
            'html[data-ui-pack][data-theme-style][data-bs-theme="' . $mode . '"]',
            'html[data-ui-pack]:not([data-ui-pack="classic"])[data-bs-theme="' . $mode . '"]',
            'html[data-ui-pack]:not([data-ui-pack="classic"])[data-theme-style][data-bs-theme="' . $mode . '"]',
            'html.has-wallpaper[data-ui-pack][data-bs-theme="' . $mode . '"]',
            'html.has-wallpaper[data-ui-pack][data-theme-style][data-bs-theme="' . $mode . '"]',
        ];
    }

    private static function sel(string $mode, array $parts): string {
        $out = [];
        foreach (self::roots($mode) as $root) {
            foreach ($parts as $part) {
                $out[] = $root . ' ' . $part;
            }
        }
        return implode(', ', $out);
    }

    private static function fillColor(array $fields, string $mode): ?string {
        $bg = $fields['bg'] ?? '';
        $opacity = $fields['opacity'] ?? '';
        $blur = $fields['blur'] ?? '';
        if ($bg === '' && $opacity === '' && $blur === '') {
            return null;
        }
        $color = $bg !== '' ? $bg : ($mode === 'light' ? '#ffffff' : '#0f172a');
        if ($opacity !== '') {
            $alpha = $opacity;
        } elseif ($blur !== '') {
            $alpha = '70';
        } else {
            $alpha = '100';
        }
        return self::colorWithOpacity($color, $alpha);
    }

    private static function modeCss(string $mode, array $row): string {
        $out = [];

        $rootBits = [];
        if ($row['primary'] !== '') {
            $rgb = self::hexToRgb($row['primary']);
            $rootBits[] = '--accent-indigo: ' . $row['primary'];
            $rootBits[] = '--chrome-primary: ' . $row['primary'];
            if ($rgb) {
                $rootBits[] = '--accent-glow-rgb: ' . $rgb[0] . ', ' . $rgb[1] . ', ' . $rgb[2];
            }
        }
        if ($row['secondary'] !== '') {
            $rootBits[] = '--accent-purple: ' . $row['secondary'];
            $rootBits[] = '--chrome-secondary: ' . $row['secondary'];
        }
        if ($rootBits) {
            $out[] = implode(', ', self::roots($mode)) . ' { ' . implode('; ', $rootBits) . '; }';
            if ($row['primary'] !== '') {
                $out[] = self::sel($mode, ['.btn-primary', '.btn-premium', '.btn-login', '.btn-tfa', '.btn-setup']) . ' { background: linear-gradient(135deg, var(--accent-indigo), var(--accent-purple, var(--accent-indigo))) !important; border-color: var(--accent-indigo) !important; color: #fff !important; }';
                $rgb = self::hexToRgb($row['primary']);
                $rgb2 = $row['secondary'] !== '' ? self::hexToRgb($row['secondary']) : $rgb;
                if ($rgb) {
                    $c1 = sprintf('rgba(%d,%d,%d,0.78)', $rgb[0], $rgb[1], $rgb[2]);
                    $c2 = $rgb2
                        ? sprintf('rgba(%d,%d,%d,0.42)', $rgb2[0], $rgb2[1], $rgb2[2])
                        : sprintf('rgba(%d,%d,%d,0.42)', $rgb[0], $rgb[1], $rgb[2]);
                    $out[] = self::sel($mode, ['.rd-pc-connect']) . ' { background: linear-gradient(135deg, ' . $c1 . ', ' . $c2 . ') !important; border-color: rgba(255,255,255,0.22) !important; color: #fff !important; -webkit-text-fill-color: #fff !important; backdrop-filter: blur(16px) saturate(180%) !important; -webkit-backdrop-filter: blur(16px) saturate(180%) !important; box-shadow: 0 8px 22px rgba(' . $rgb[0] . ',' . $rgb[1] . ',' . $rgb[2] . ',0.22) !important; }';
                }
            }
        }

        $sidebar = $row['sidebar'];
        $sb = self::surfaceBlock(self::sel($mode, ['#sidebar']), $sidebar, $mode, 'right', 'sidebar');
        if ($sb !== '') {
            $out[] = $sb;
        }
        if ($sidebar['text'] !== '') {
            $out[] = self::sel($mode, ['#sidebar']) . ' { color: ' . $sidebar['text'] . ' !important; }';
            $out[] = self::sel($mode, ['#sidebar .sidebar-brand', '#sidebar .sidebar-brand i', '#sidebar .nav-link-custom', '#sidebar .nav-link-custom i', '#sidebar #sidebar-close-btn']) . ' { color: ' . $sidebar['text'] . ' !important; -webkit-text-fill-color: ' . $sidebar['text'] . ' !important; background: none; -webkit-background-clip: unset; background-clip: unset; filter: none; }';
        }
        if ($sidebar['muted'] !== '') {
            $out[] = self::sel($mode, ['#sidebar .text-secondary', '#sidebar .nav-link-custom:not(.active)']) . ' { color: ' . $sidebar['muted'] . ' !important; -webkit-text-fill-color: ' . $sidebar['muted'] . ' !important; }';
        }
        if ($sidebar['active_bg'] !== '' || $sidebar['active_text'] !== '') {
            $bits = [];
            if ($sidebar['active_bg'] !== '') {
                $bits[] = 'background: ' . $sidebar['active_bg'] . ' !important';
            }
            $fg = $sidebar['active_text'] !== '' ? $sidebar['active_text'] : '#ffffff';
            $bits[] = 'color: ' . $fg . ' !important';
            $bits[] = '-webkit-text-fill-color: ' . $fg . ' !important';
            $out[] = self::sel($mode, ['#sidebar .nav-link-custom.active', '#sidebar .nav-link-custom.active i']) . ' { ' . implode('; ', $bits) . '; }';
        }
        if ($sidebar['hover_bg'] !== '') {
            $out[] = self::sel($mode, ['#sidebar .nav-link-custom:hover']) . ' { background: ' . $sidebar['hover_bg'] . ' !important; }';
        }
        if ($sidebar['badge_bg'] !== '') {
            $out[] = self::sel($mode, ['#sidebar .user-profile-badge']) . ' { background: ' . $sidebar['badge_bg'] . ' !important; }';
        }

        $top = $row['topbar'];
        $tb = self::surfaceBlock(self::sel($mode, ['.top-navbar']), $top, $mode, 'bottom', 'bar');
        if ($tb !== '') {
            $out[] = $tb;
        }
        if ($top['text'] !== '') {
            $out[] = self::sel($mode, ['.top-navbar', '.top-navbar h4', '.top-navbar #sidebar-toggle-btn']) . ' { color: ' . $top['text'] . ' !important; -webkit-text-fill-color: ' . $top['text'] . ' !important; }';
        }

        $card = $row['card'];
        $cardSel = self::sel($mode, [
            '.glass-card',
            '.card.glass-card',
            '.rd-pc-card',
            '.rd-pc-card .rd-pc-body',
            '.form-section-card',
            '.user-permission-card',
            '.wizard-group-card',
        ]);
        $cb = self::surfaceBlock($cardSel, $card, $mode, 'all', 'card');
        if ($cb !== '') {
            $out[] = $cb;
        }
        if ($card['text'] !== '') {
            $out[] = self::sel($mode, [
                '.glass-card',
                '.glass-card .card-title',
                '.glass-card .text-white',
                '.glass-card h5',
                '.glass-card h6',
                '.glass-card .form-label',
                '.rd-pc-name',
                '.rd-pc-host',
                '.form-section-card',
                '.user-permission-card',
                '.wizard-group-card',
            ]) . ' { color: ' . $card['text'] . ' !important; -webkit-text-fill-color: ' . $card['text'] . ' !important; }';
        }

        $table = $row['table'];
        $tblSel = self::sel($mode, ['.data-list > .data-row', '.glass-card .data-row']);
        $tbl = self::surfaceBlock($tblSel, $table, $mode, 'all', 'list');
        if ($tbl !== '') {
            $out[] = $tbl;
        }
        if ($table['text'] !== '') {
            $out[] = self::sel($mode, ['.data-row', '.data-cell', '.data-row .text-white']) . ' { color: ' . $table['text'] . ' !important; -webkit-text-fill-color: ' . $table['text'] . ' !important; }';
        }
        if ($table['header_text'] !== '') {
            $out[] = self::sel($mode, ['.data-cell::before']) . ' { color: ' . $table['header_text'] . ' !important; -webkit-text-fill-color: ' . $table['header_text'] . ' !important; }';
        }
        if ($table['border'] !== '') {
            $out[] = self::sel($mode, ['.data-list > .data-row', '.data-cell-actions']) . ' { border-color: ' . $table['border'] . ' !important; }';
        }

        $button = $row['button'] ?? [];
        foreach (self::buttonSurfaceCss($mode, $button, self::panelButtonParts(), self::outlineButtonParts()) as $rule) {
            $out[] = $rule;
        }

        foreach (self::tabSurfaceCss($mode, $row['tab'] ?? []) as $rule) {
            $out[] = $rule;
        }

        $login = $row['login'];
        $loginSel = self::sel($mode, ['body.login-pack .login-card', 'body.login-pack .tfa-card', 'body.login-pack .setup-card']);
        $lb = self::surfaceBlock($loginSel, $login, $mode, 'all', 'card');
        if ($lb !== '') {
            $out[] = $lb;
        }
        if ($login['text'] !== '') {
            $out[] = self::sel($mode, ['body.login-pack .login-card', 'body.login-pack .tfa-card', 'body.login-pack .tfa-card .text-light', 'body.login-pack .tfa-card .text-white', 'body.login-pack .tfa-card .secret-box', 'body.login-pack .setup-card', 'body.login-pack .brand-logo', 'body.login-pack .form-label', 'body.login-pack .page-lead']) . ' { color: ' . $login['text'] . ' !important; -webkit-text-fill-color: ' . $login['text'] . ' !important; }';
        }

        $loginButton = $row['login_button'] ?? [];
        foreach (self::buttonSurfaceCss($mode, $loginButton, self::loginButtonParts(), []) as $rule) {
            $out[] = $rule;
        }

        $twofactor = $row['twofactor'] ?? [];
        $tfCard = 'body.login-pack.tfa-auth-screen .tfa-card';
        if (($twofactor['page_bg'] ?? '') !== '') {
            $out[] = self::sel($mode, ['body.login-pack.tfa-auth-screen']) . ' { background: ' . $twofactor['page_bg'] . ' !important; background-color: ' . $twofactor['page_bg'] . ' !important; }';
        }
        $tfBlock = self::surfaceBlock(self::sel($mode, [$tfCard]), $twofactor, $mode, 'all', 'card');
        if ($tfBlock !== '') {
            $out[] = $tfBlock;
        }
        if (($twofactor['text'] ?? '') !== '') {
            $out[] = self::sel($mode, [$tfCard, $tfCard . ' .text-light', $tfCard . ' .text-white', $tfCard . ' .secret-box']) . ' { color: ' . $twofactor['text'] . ' !important; -webkit-text-fill-color: ' . $twofactor['text'] . ' !important; }';
        }
        if (($twofactor['heading'] ?? '') !== '') {
            $out[] = self::sel($mode, [$tfCard . ' .brand-logo', $tfCard . ' .brand-logo i']) . ' { color: ' . $twofactor['heading'] . ' !important; -webkit-text-fill-color: ' . $twofactor['heading'] . ' !important; }';
        }
        if (($twofactor['muted'] ?? '') !== '') {
            $out[] = self::sel($mode, [$tfCard . ' .page-lead', $tfCard . ' .form-label', $tfCard . ' a.text-secondary']) . ' { color: ' . $twofactor['muted'] . ' !important; -webkit-text-fill-color: ' . $twofactor['muted'] . ' !important; }';
        }
        $tfInput = self::sel($mode, [$tfCard . ' #code', $tfCard . ' #code:focus']);
        if (($twofactor['input_bg'] ?? '') !== '') {
            $out[] = $tfInput . ' { background: ' . $twofactor['input_bg'] . ' !important; background-color: ' . $twofactor['input_bg'] . ' !important; }';
        }
        if (($twofactor['input_text'] ?? '') !== '') {
            $out[] = $tfInput . ' { color: ' . $twofactor['input_text'] . ' !important; -webkit-text-fill-color: ' . $twofactor['input_text'] . ' !important; }';
        }
        if (($twofactor['input_border'] ?? '') !== '') {
            $out[] = $tfInput . ' { border-color: ' . $twofactor['input_border'] . ' !important; }';
        }
        $tfButton = self::sel($mode, [$tfCard . ' .btn-tfa']);
        if (($twofactor['button_bg'] ?? '') !== '') {
            $out[] = $tfButton . ' { background: ' . $twofactor['button_bg'] . ' !important; background-color: ' . $twofactor['button_bg'] . ' !important; }';
        }
        if (($twofactor['button_text'] ?? '') !== '') {
            $out[] = $tfButton . ' { color: ' . $twofactor['button_text'] . ' !important; -webkit-text-fill-color: ' . $twofactor['button_text'] . ' !important; }';
        }
        if (($twofactor['button_hover_bg'] ?? '') !== '') {
            $out[] = self::sel($mode, [$tfCard . ' .btn-tfa:hover', $tfCard . ' .btn-tfa:focus']) . ' { background: ' . $twofactor['button_hover_bg'] . ' !important; background-color: ' . $twofactor['button_hover_bg'] . ' !important; }';
        }

        return implode("\n", $out);
    }

    private static function panelButtonParts(): array {
        return ['.btn-premium', '.btn-primary', '.btn-info', '.rd-pc-connect'];
    }

    private static function loginButtonParts(): array {
        return ['body.login-pack .btn-login', 'body.login-pack .btn-tfa', 'body.login-pack .btn-setup'];
    }

    private static function outlineButtonParts(): array {
        return [
            '.btn-outline-light',
            '.btn-outline-secondary',
            '.btn-outline-info',
            '.btn-outline-warning',
            '.btn-outline-danger',
            '.btn-outline-success',
            '.btn-outline-primary',
        ];
    }

    private static function buttonSurfaceCss(string $mode, array $fields, array $parts, array $outlineParts): array {
        if (!$fields || !$parts) {
            return [];
        }
        $out = [];
        $block = self::surfaceBlock(self::sel($mode, $parts), $fields, $mode, 'all', 'button');
        if ($block !== '') {
            $out[] = $block;
        }
        if (($fields['text'] ?? '') !== '') {
            $out[] = self::sel($mode, $parts) . ' { color: ' . $fields['text'] . ' !important; -webkit-text-fill-color: ' . $fields['text'] . ' !important; }';
        }
        if (($fields['hover_bg'] ?? '') !== '') {
            $hoverParts = [];
            foreach ($parts as $part) {
                $hoverParts[] = $part . ':hover';
                $hoverParts[] = $part . ':focus';
            }
            $hoverFill = self::colorWithOpacity($fields['hover_bg'], ($fields['opacity'] ?? '') !== '' ? $fields['opacity'] : '100');
            if ($hoverFill) {
                $out[] = self::sel($mode, $hoverParts) . ' { background: ' . $hoverFill . ' !important; background-color: ' . $hoverFill . ' !important; }';
            }
        }
        if ($outlineParts) {
            if (($fields['text'] ?? '') !== '') {
                $out[] = self::sel($mode, $outlineParts) . ' { color: ' . $fields['text'] . ' !important; -webkit-text-fill-color: ' . $fields['text'] . ' !important; }';
            }
            if (($fields['border'] ?? '') !== '') {
                $out[] = self::sel($mode, $outlineParts) . ' { border-color: ' . $fields['border'] . ' !important; }';
            }
        }
        return $out;
    }

    private static function tabInactiveParts(): array {
        return ['.nav-tab-custom', '.chrome-mode-switch button'];
    }

    private static function tabActiveParts(): array {
        return ['.nav-tab-custom.active', '.nav-tab-custom.active i', '.chrome-mode-switch button.is-active'];
    }

    private static function tabHoverParts(): array {
        return ['.nav-tab-custom:hover:not(.active)', '.chrome-mode-switch button:hover:not(.is-active)'];
    }

    private static function tabSurfaceCss(string $mode, array $fields): array {
        if (!$fields) {
            return [];
        }
        $out = [];
        $bg = $fields['bg'] ?? '';
        $text = $fields['text'] ?? '';
        $border = $fields['border'] ?? '';
        $hoverBg = $fields['hover_bg'] ?? '';
        $activeBg = $fields['active_bg'] ?? '';
        $activeText = $fields['active_text'] ?? '';
        $opacity = $fields['opacity'] ?? '';
        $blur = $fields['blur'] ?? '';
        $shadow = $fields['shadow'] ?? '';

        $inactiveFields = [
            'bg' => $bg,
            'opacity' => $bg !== '' ? $opacity : '',
            'blur' => '',
            'shadow' => '',
            'border' => $border,
        ];
        $inactive = self::surfaceBlock(self::sel($mode, self::tabInactiveParts()), $inactiveFields, $mode, 'all', 'tab');
        if ($inactive !== '') {
            $out[] = $inactive;
        }
        if ($text !== '') {
            $out[] = self::sel($mode, self::tabInactiveParts()) . ' { color: ' . $text . ' !important; -webkit-text-fill-color: ' . $text . ' !important; }';
        }
        if ($hoverBg !== '') {
            $hoverFill = self::colorWithOpacity($hoverBg, $opacity !== '' ? $opacity : '100');
            if ($hoverFill) {
                $out[] = self::sel($mode, self::tabHoverParts()) . ' { background: ' . $hoverFill . ' !important; background-color: ' . $hoverFill . ' !important; background-image: none !important; }';
            }
        }

        $paintActive = ($activeBg !== '' || $bg !== '' || $opacity !== '' || $blur !== '' || $shadow !== '' || $activeText !== '');
        if ($paintActive) {
            $activeFields = [
                'bg' => $activeBg !== '' ? $activeBg : $bg,
                'opacity' => $opacity,
                'blur' => $blur,
                'shadow' => $shadow,
                'border' => $border,
            ];
            $active = self::surfaceBlock(self::sel($mode, self::tabActiveParts()), $activeFields, $mode, 'all', 'tab');
            if ($active !== '') {
                $out[] = $active;
            }
            if ($activeText !== '') {
                $out[] = self::sel($mode, self::tabActiveParts()) . ' { color: ' . $activeText . ' !important; -webkit-text-fill-color: ' . $activeText . ' !important; }';
            }
        }
        return $out;
    }

    private static function surfaceBlock(string $selector, array $fields, string $mode, string $borderEdge, string $kind): string {
        $bits = [];
        $fill = self::fillColor($fields, $mode);
        $blur = $fields['blur'] ?? '';
        $shadow = $fields['shadow'] ?? '';
        $border = $fields['border'] ?? '';

        if ($fill !== null) {
            $bits[] = 'background: ' . $fill . ' !important';
            $bits[] = 'background-color: ' . $fill . ' !important';
            $bits[] = '--panel-bg: ' . $fill . ' !important';
            if ($kind === 'card' || $kind === 'table') {
                $bits[] = '--bs-card-bg: ' . $fill . ' !important';
                $bits[] = '--bs-card-cap-bg: transparent !important';
            }
            if ($kind === 'list') {
                $bits[] = 'overflow: visible !important';
            }
            if ($kind === 'tab') {
                $bits[] = 'background-image: none !important';
            }
        }
        if ($blur !== '') {
            $bits[] = 'backdrop-filter: blur(' . (int)$blur . 'px) saturate(180%) !important';
            $bits[] = '-webkit-backdrop-filter: blur(' . (int)$blur . 'px) saturate(180%) !important';
        }
        if ($shadow !== '') {
            $n = (int)$shadow;
            $alpha = min(0.55, max(0.05, $n / 50));
            $bits[] = 'box-shadow: 0 ' . max(4, (int)round($n * 0.4)) . 'px ' . max(8, $n) . 'px rgba(0,0,0,' . sprintf('%.3f', $alpha) . ') !important';
        }
        if ($border !== '') {
            if ($borderEdge === 'right') {
                $bits[] = 'border-right-color: ' . $border . ' !important';
            } elseif ($borderEdge === 'bottom') {
                $bits[] = 'border-bottom-color: ' . $border . ' !important';
            } else {
                $bits[] = 'border-color: ' . $border . ' !important';
            }
        }
        if (!$bits) {
            return '';
        }
        return $selector . ' { ' . implode('; ', $bits) . '; }';
    }
}
