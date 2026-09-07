<?php
// app/middleware/AdminMiddleware.php

namespace App\Middleware;

use App\Helpers\Session;

class AdminMiddleware {
    public static function handle() {
        // Enforce that user is authenticated first
        AuthMiddleware::handle();

        $role = Session::get('user_role');
        if ($role !== 'admin') {
            $config = require dirname(__DIR__, 2) . '/config/app.php';
            Session::flash('error', 'You do not have administrative privileges to access that section.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }
    }
}
