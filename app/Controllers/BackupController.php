<?php
// app/Controllers/BackupController.php

namespace App\Controllers;

use App\Helpers\Session;
use App\Helpers\Backup;
use App\Helpers\AppKey;
use App\Helpers\Database;
use App\Helpers\Http;
use App\Helpers\CSRF;
use App\Middleware\AuthMiddleware;
use App\Models\ActivityLog;
use Exception;

class BackupController {
    public function __construct() {
        AuthMiddleware::handle();
        $this->requireSuperadmin();
    }

    private function requireSuperadmin(): void {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';
        if (Session::get('user_role') !== 'admin' || Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the superadmin is authorized to manage backups.');
            Http::redirect($config['url'] . '/dashboard');
        }
    }

    private function view(string $name, array $data = []): void {
        extract($data);
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        require dirname(__DIR__, 2) . "/app/Views/{$name}.php";
    }

    public function show(): void {
        $this->view('settings/backup', [
            'pageTitle' => 'Backup & Restore',
            'sections' => Backup::SECTIONS,
            'keyFingerprint' => AppKey::fingerprint(),
        ]);
    }

    public function export(): void {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $sections = Backup::normalizeSections($_POST['sections'] ?? []);
        if (!$sections) {
            Session::flash('error', 'Select at least one item to export.');
            Http::redirect($config['url'] . '/settings/backup');
        }

        try {
            $backup = Backup::export($sections, Database::connect(), AppKey::get());
            $json = json_encode($backup, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($json === false) {
                throw new Exception('Failed to encode backup file.');
            }
            ActivityLog::log(Session::get('user_id'), 'backup_export', 'Exported configuration backup: ' . implode(', ', $sections), Session::getClientIp());
            $filename = 'rdconnect-backup-' . gmdate('Ymd-His') . '.json';
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-store');
            echo $json;
            exit;
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
            Http::redirect($config['url'] . '/settings/backup');
        }
    }

    public function import(): void {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        if (!CSRF::verify($_POST['csrf_token'] ?? '')) {
            Session::flash('error', 'Invalid or expired CSRF token.');
            Http::redirect($config['url'] . '/settings/backup');
        }

        $key = AppKey::parseInput((string)($_POST['app_key'] ?? ''));
        $sections = Backup::normalizeSections($_POST['sections'] ?? []);
        $file = $_FILES['backup_file'] ?? [];

        try {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new Exception('Please choose a backup file to import.');
            }
            $backup = Backup::parseFile((string)$file['tmp_name']);
            $result = Backup::import($backup, $sections, Database::connect(), $key);
            $summary = [];
            foreach ($result['counts'] as $name => $count) {
                $summary[] = $name . ': ' . $count;
            }
            ActivityLog::log(Session::get('user_id'), 'backup_import', 'Imported configuration backup (' . implode(', ', $summary) . ')', Session::getClientIp());
            Session::flash('success', 'Backup restored. ' . implode(', ', $summary));
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
        }
        Http::redirect($config['url'] . '/settings/backup');
    }
}
