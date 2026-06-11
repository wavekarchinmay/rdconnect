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
            Session::flash('error', 'You must log in to access this page.');
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        $userId = Session::get('user_id');
        $currentSessionId = session_id();

        // Verify if session exists in the database
        if (!UserSession::isValid($currentSessionId, $userId)) {
            Session::destroy();
            Session::start();
            Session::flash('error', 'Your session was terminated remotely or has expired. Please log in again.');
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        // Check for session activity timeout
        $lastActivity = Session::get('last_activity');
        if ($lastActivity && (time() - $lastActivity > $sessionLifetime)) {
            // Log out cleanly, invalidating Guacamole tokens and closing connections!
            $manager = new \App\Services\RDConnectPanelManager();
            $manager->logout($userId, \App\Helpers\Session::getClientIp());
            
            Session::start();
            Session::flash('error', 'Your session has expired due to inactivity. Please log in again.');
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        // Update last activity in both database and local session
        UserSession::updateActivity($currentSessionId);
        Session::set('last_activity', time());
    }
}
