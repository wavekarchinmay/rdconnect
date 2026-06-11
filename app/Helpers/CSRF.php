<?php
// app/helpers/CSRF.php

namespace App\Helpers;

class CSRF {
    public static function generate(): string {
        Session::start();
        if (!Session::has('csrf_token')) {
            $token = bin2hex(random_bytes(32));
            Session::set('csrf_token', $token);
        }
        return Session::get('csrf_token');
    }

    public static function verify($token): bool {
        Session::start();
        $storedToken = Session::get('csrf_token');
        if (!$storedToken || !$token) {
            return false;
        }
        return hash_equals($storedToken, $token);
    }

    public static function input(): string {
        $token = self::generate();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verifyRequest() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!self::verify($token)) {
                // Return 403 Forbidden
                http_response_code(403);
                echo json_encode(['error' => 'Invalid or missing CSRF token.']);
                exit;
            }
        }
    }
}
