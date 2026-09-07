<?php
// app/Helpers/Http.php

namespace App\Helpers;

class Http {
    public static function wantsJson(): bool {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method !== 'POST') {
            return false;
        }
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        if (strtolower($xhr) === 'xmlhttprequest') {
            return true;
        }
        if (!empty($_POST['_ajax']) && $_POST['_ajax'] === '1') {
            return true;
        }
        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        if ($accept !== '' && strpos($accept, 'application/json') !== false && strpos($accept, 'text/html') === false) {
            return true;
        }
        return false;
    }

    public static function json(array $payload, int $code = 200): void {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }

    /**
     * Redirect, or for AJAX return JSON including any flash message.
     */
    public static function redirect(string $url): void {
        Session::start();
        $status = 'success';
        $message = '';
        if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
            foreach (['error', 'warning', 'success'] as $key) {
                if (!empty($_SESSION['flash'][$key])) {
                    $message = (string)$_SESSION['flash'][$key];
                    unset($_SESSION['flash'][$key]);
                    $status = $key;
                    break;
                }
            }
        }

        if (self::wantsJson()) {
            self::json([
                'status' => $status,
                'message' => $message,
                'redirect' => $url,
            ]);
        }

        if ($message !== '') {
            Session::flash($status, $message);
        }
        header('Location: ' . $url);
        exit;
    }
}
