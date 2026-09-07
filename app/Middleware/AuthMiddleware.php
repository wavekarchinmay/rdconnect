<?php
// app/middleware/AuthMiddleware.php

namespace App\Middleware;

use App\Helpers\Session;
use App\Models\UserSession;

class AuthMiddleware {
    public static function handle() {
        Session::start();
        
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $sessionLifetime = $config['session_lifetime'] ?? 7200;

        // Cleanup expired database sessions
        UserSession::cleanupExpired($sessionLifetime);

        if (!Session::has('user_id')) {
            \App\Helpers\Http::redirect(\App\Helpers\ReturnUrl::loginUrl($config));
            exit;
        }

        $userId = Session::get('user_id');
        $currentSessionId = session_id();

        // Verify if session exists in the database
        if (!UserSession::isValid($currentSessionId, $userId)) {
            $loginUrl = \App\Helpers\ReturnUrl::loginUrl($config);
            Session::destroy();
            Session::start();
            Session::flash('error', 'Your session was terminated remotely or has expired. Please log in again.');
            \App\Helpers\Http::redirect($loginUrl);
            exit;
        }

        // Check for session activity timeout
        $lastActivity = Session::get('last_activity');
        if ($lastActivity && (time() - $lastActivity > $sessionLifetime)) {
            $loginUrl = \App\Helpers\ReturnUrl::loginUrl($config);
            $manager = new \App\Services\RDConnectPanelManager();
            $manager->logout($userId, \App\Helpers\Session::getClientIp());
            
            Session::start();
            Session::flash('error', 'Your session has expired due to inactivity. Please log in again.');
            \App\Helpers\Http::redirect($loginUrl);
            exit;
        }

        $userRow = \App\Models\User::findByUid($userId);
        if (!$userRow || ($userRow['status'] ?? '') !== 'active') {
            $loginUrl = \App\Helpers\ReturnUrl::loginUrl($config);
            Session::destroy();
            Session::start();
            Session::flash('error', 'Your account is no longer active. Please log in again.');
            \App\Helpers\Http::redirect($loginUrl);
            exit;
        }
        Session::set('user_role', $userRow['role']);
        Session::set('user_name', $userRow['username']);

        if (!empty($userRow['must_change_password'])) {
            Session::set('must_change_password', 1);
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $allowed = (bool)preg_match('#/(profile/password|logout|auth/status)/?$#', $uri);
            if (!$allowed) {
                \App\Helpers\Http::redirect(rtrim($config['url'], '/') . '/profile/password');
                exit;
            }
        } else {
            Session::remove('must_change_password');
        }

        // Update last activity in both database and local session
        UserSession::updateActivity($currentSessionId);
        Session::set('last_activity', time());
    }
}
