<?php
// app/helpers/CSRF.php

namespace App\Helpers;

class CSRF {
    public static function generate(): string {
        Session::start();
        if (!Session::has('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }

    public static function rotate(): string {
        Session::start();
        $token = bin2hex(random_bytes(32));
        Session::set('csrf_token', $token);
        return $token;
    }

    public static function verify($token): bool {
        Session::start();
        $storedToken = Session::get('csrf_token');
        if (!is_string($storedToken) || !is_string($token) || $storedToken === '' || $token === '') {
            return false;
        }
        return hash_equals($storedToken, $token);
    }

    public static function input(): string {
        $token = self::generate();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verifyRequest() {
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!self::verify($token)) {
                Http::json([
                    'status' => 'error',
                    'message' => 'Invalid or expired security token. Please refresh the page and try again.',
                    'redirect' => null,
                ], 403);
            }
        }
    }
}
