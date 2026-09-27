<?php
// app/Controllers/BrandingController.php

namespace App\Controllers;

use App\Helpers\Session;
use App\Helpers\Branding;
use App\Helpers\Http;
use App\Middleware\AuthMiddleware;
use App\Models\ActivityLog;
use Exception;

class BrandingController {
    public function __construct() {
        AuthMiddleware::handle();
        $this->requireSuperadmin();
    }

    private function requireSuperadmin(): void {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';
        if (Session::get('user_role') !== 'admin' || Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the superadmin is authorized to change appearance settings.');
            Http::redirect($config['url'] . '/dashboard');
        }
    }

    private function view(string $name, array $data = []): void {
        extract($data);
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        require dirname(__DIR__, 2) . "/app/Views/{$name}.php";
    }

    public function show(): void {
        $this->view('settings/branding', [
            'pageTitle' => 'Appearance',
            'brand' => Branding::current(),
            'themePacks' => \App\Helpers\Theme::packs(),
            'currentPack' => \App\Helpers\Theme::id(),
            'defaultMode' => \App\Helpers\Branding::setting('default_color_mode', 'dark'),
            'chrome' => \App\Helpers\Chrome::get(),
            'chromeSurfaces' => \App\Helpers\Chrome::surfaces(),
        ]);
    }

    public function save(): void {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        try {
            Branding::saveName((string)($_POST['brand_name'] ?? ''));
            Branding::saveCrawlers(isset($_POST['crawlers_allowed']) && $_POST['crawlers_allowed'] === '1');
            \App\Helpers\Theme::savePack((string)($_POST['ui_pack'] ?? 'classic'));
            \App\Helpers\Theme::saveDefaultMode((string)($_POST['default_color_mode'] ?? 'dark'));
            Branding::saveWallpaperOpacity('login', $_POST['wallpaper_login_opacity'] ?? 32);
            Branding::saveWallpaperOpacity('panel', $_POST['wallpaper_panel_opacity'] ?? 32);
            Branding::saveWallpaperBlur('login', $_POST['wallpaper_login_blur'] ?? 14);
            Branding::saveWallpaperBlur('panel', $_POST['wallpaper_panel_blur'] ?? 14);
            $chromePayload = null;
            if (isset($_POST['ui_chrome_json'])) {
                $decoded = json_decode((string)$_POST['ui_chrome_json'], true);
                if (is_array($decoded)) {
                    $chromePayload = $decoded;
                }
            } elseif (isset($_POST['ui_chrome']) && is_array($_POST['ui_chrome'])) {
                $chromePayload = $_POST['ui_chrome'];
            }
            if (!empty($_POST['reset_ui_chrome'])) {
                \App\Helpers\Chrome::save([]);
            } elseif ($chromePayload !== null) {
                \App\Helpers\Chrome::save($chromePayload);
            }
            $newMode = \App\Helpers\Branding::setting('default_color_mode', 'dark');
            if (!Session::get('theme')) {
                Session::set('theme', $newMode);
            }

            if (!empty($_FILES['logo']['tmp_name']) && (int)($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                Branding::saveUpload('logo', $_FILES['logo']);
            } elseif (!empty($_POST['remove_logo'])) {
                Branding::deleteKind('logo');
            }

            if (!empty($_FILES['icon']['tmp_name']) && (int)($_FILES['icon']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                Branding::saveUpload('icon', $_FILES['icon']);
            } elseif (!empty($_POST['remove_icon'])) {
                Branding::deleteKind('icon');
            }

            if (!empty($_FILES['wallpaper_login']['tmp_name']) && (int)($_FILES['wallpaper_login']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                Branding::saveUpload('wallpaper_login', $_FILES['wallpaper_login']);
            } elseif (!empty($_POST['remove_wallpaper_login'])) {
                Branding::deleteKind('wallpaper_login');
            }

            if (!empty($_FILES['wallpaper_panel']['tmp_name']) && (int)($_FILES['wallpaper_panel']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                Branding::saveUpload('wallpaper_panel', $_FILES['wallpaper_panel']);
            } elseif (!empty($_POST['remove_wallpaper_panel'])) {
                Branding::deleteKind('wallpaper_panel');
            }

            ActivityLog::log(Session::get('user_id'), 'branding_updated', 'Appearance and crawler settings updated.', Session::getClientIp());
            Session::flash('success', 'Appearance settings saved.');
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
        }
        Http::redirect($config['url'] . '/settings/branding');
    }

    public static function robots(): void {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        echo Branding::robotsTxt();
        exit;
    }
}
