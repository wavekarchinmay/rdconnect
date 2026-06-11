<?php
// app/controllers/AuthController.php

namespace App\Controllers;

use App\Helpers\Session;
use App\Helpers\RateLimiter;
use App\Services\RDConnectPanelManager;
use App\Middleware\AuthMiddleware;

class AuthController {
    private $manager;
    private $limiter;

    public function __construct() {
        $this->manager = new RDConnectPanelManager();
        $this->limiter = new RateLimiter();
    }

    private function view(string $name, array $data = []) {
        extract($data);
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        require dirname(__DIR__, 2) . "/app/Views/{$name}.php";
    }

    public function showLogin() {
        Session::start();
        if (Session::has('user_id') || $this->manager->autoLogin()) {
            $config = require dirname(__DIR__, 2) . '/config/app.php';
            header('Location: ' . $config['url'] . '/dashboard');
            exit;
        }

        $this->view('login', [
            'pageTitle' => 'Login'
        ]);
    }

    public function login() {
        Session::start();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        if (Session::has('user_id')) {
            header('Location: ' . $config['url'] . '/dashboard');
            exit;
        }

        $ip = \App\Helpers\Session::getClientIp();
        
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (empty($username) || empty($password)) {
            Session::flash('error', 'Username and Password are required.');
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        // 1. IP Blacklist check
        if (\App\Models\BruteForce::isBlacklisted($ip)) {
            \App\Models\ActivityLog::log(null, 'ip_blocked', "Login attempt blocked from blacklisted IP: {$ip}", $ip);
            Session::flash('error', "Access from this IP address is blocked.");
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        // 2. IP Whitelist check and brute force bypass state
        $isWhitelisted = \App\Models\BruteForce::isWhitelisted($ip);
        $bfEnabled = \App\Models\Setting::get('bruteforce_enabled', '1') === '1';

        if ($bfEnabled && !$isWhitelisted) {
            $bfAttempts = (int)\App\Models\Setting::get('bruteforce_max_attempts', '5');
            $bfDuration = (int)\App\Models\Setting::get('bruteforce_lockout_duration', '15');
            
            $failedCount = \App\Models\BruteForce::getFailedAttemptsCount($ip, $username, $bfDuration);
            if ($failedCount >= $bfAttempts) {
                Session::flash('error', "Too many failed login attempts. Please try again in {$bfDuration} minutes.");
                header('Location: ' . $config['url'] . '/login');
                exit;
            }
        }

        // Query user and check status/password locally to intercept 2FA
        $user = \App\Models\User::findByUsername($username);
        
        if (!$user) {
            \App\Models\ActivityLog::log(null, 'login_failed', "Failed login attempt for username: $username", $ip);
            
            if ($bfEnabled && !$isWhitelisted) {
                $bfAttempts = (int)\App\Models\Setting::get('bruteforce_max_attempts', '5');
                $bfDuration = (int)\App\Models\Setting::get('bruteforce_lockout_duration', '15');
                $bfMaxLockouts = (int)\App\Models\Setting::get('bruteforce_max_lockouts', '3');
                
                $failuresBefore = \App\Models\BruteForce::getFailedAttemptsCount($ip, $username, $bfDuration);
                \App\Models\BruteForce::recordFailedAttempt($ip, $username);
                
                if ($failuresBefore + 1 >= $bfAttempts) {
                    \App\Models\BruteForce::recordLockout($username, $ip);
                    $lockoutsCount = \App\Models\BruteForce::getLockoutCount($username);
                    if ($lockoutsCount >= $bfMaxLockouts) {
                        Session::flash('error', "Too many failed attempts. Your account has been permanently suspended.");
                    } else {
                        \App\Models\ActivityLog::log(null, 'user_locked_out', "User {$username} locked out temporarily (Lockout #{$lockoutsCount}/{$bfMaxLockouts}).", $ip);
                        Session::flash('error', "Too many failed login attempts. Please try again in {$bfDuration} minutes.");
                    }
                } else {
                    $attemptsLeft = $bfAttempts - ($failuresBefore + 1);
                    Session::flash('error', "Invalid username or password. {$attemptsLeft} attempts remaining.");
                }
            } else {
                Session::flash('error', "Invalid username or password.");
            }
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        if ($user['status'] !== 'active') {
            \App\Models\ActivityLog::log($user['uid'], 'login_suspended', "Attempted login for suspended user: $username", $ip);
            Session::flash('error', "Your account is suspended.");
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        if (password_verify($password, $user['password_hash'])) {
            // Success: clear brute force attempts and lockouts
            \App\Models\BruteForce::clearAttempts($ip, $username);
            \App\Models\BruteForce::clearLockouts($username);

            // Check if 2FA should be bypassed for whitelisted IP
            $bypass2Fa = \App\Models\Setting::get('bypass_2fa_whitelisted_ip', '1') === '1';
            
            $enforced = false;
            $hasSecret = false;
            
            $superuser = $config['superuser'] ?? 'admin';
            
            if (!($isWhitelisted && $bypass2Fa)) {
                // Check if 2FA is globally active and enforced for this user
                $global2FA = \App\Models\Setting::get('twofactor_global', '0') === '1';
                
                if ($global2FA) {
                    if ($user['username'] === $superuser) {
                        $enforced = !empty($config['admin_2fa_enforced']);
                    } else {
                        $enforced = \App\Models\UserTwoFactor::isEnforced($user['uid']);
                    }
                }

                // Check if user has already set up 2FA (has a secret key)
                $twoFactor = \App\Models\UserTwoFactor::findByUserUid($user['uid']);
                $hasSecret = ($twoFactor && !empty($twoFactor['secret']));
            }

            if ($enforced || $hasSecret) {
                // If it is the default admin user and disable_admin_2fa is true in config, bypass 2FA interception
                if ($user['username'] === $superuser && !empty($config['disable_admin_2fa'])) {
                    // Bypass
                } else {
                    // Intercept and route to 2FA verification/setup
                    Session::set('tfa_user_id', $user['uid']);
                    Session::set('tfa_remember', $remember);
                    header('Location: ' . $config['url'] . '/login/twofactor');
                    exit;
                }
            }

            // Normal login completion (using RDConnectPanelManager logic)
            if ($this->manager->login($username, $password, $remember, $ip)) {
                header('Location: ' . $config['url'] . '/dashboard');
                exit;
            }
        }

        // Failure: increment attempts and trigger lockout if reached
        if ($bfEnabled && !$isWhitelisted) {
            $bfAttempts = (int)\App\Models\Setting::get('bruteforce_max_attempts', '5');
            $bfDuration = (int)\App\Models\Setting::get('bruteforce_lockout_duration', '15');
            $bfMaxLockouts = (int)\App\Models\Setting::get('bruteforce_max_lockouts', '3');
            
            $failuresBefore = \App\Models\BruteForce::getFailedAttemptsCount($ip, $username, $bfDuration);
            \App\Models\BruteForce::recordFailedAttempt($ip, $username);
            
            if ($failuresBefore + 1 >= $bfAttempts) {
                \App\Models\BruteForce::recordLockout($username, $ip);
                $lockoutsCount = \App\Models\BruteForce::getLockoutCount($username);
                if ($lockoutsCount >= $bfMaxLockouts) {
                    \App\Models\User::update($user['uid'], ['status' => 'suspended']);
                    \App\Models\ActivityLog::log($user['uid'], 'account_disabled', "Account permanently suspended due to exceeding max lockout limit of {$bfMaxLockouts}.", $ip);
                    Session::flash('error', "Too many failed attempts. Your account has been permanently suspended.");
                } else {
                    \App\Models\ActivityLog::log($user['uid'], 'user_locked_out', "User {$username} locked out temporarily (Lockout #{$lockoutsCount}/{$bfMaxLockouts}).", $ip);
                    Session::flash('error', "Too many failed login attempts. Please try again in {$bfDuration} minutes.");
                }
            } else {
                $attemptsLeft = $bfAttempts - ($failuresBefore + 1);
                Session::flash('error', "Invalid username or password. {$attemptsLeft} attempts remaining.");
            }
        } else {
            Session::flash('error', "Invalid username or password.");
        }
        
        header('Location: ' . $config['url'] . '/login');
        exit;
    }

    public function logout() {
        Session::start();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $userId = Session::get('user_id', '');
        $ip = \App\Helpers\Session::getClientIp();

        $this->manager->logout($userId, $ip);

        Session::start(); // Restart session to flash message
        Session::flash('success', 'You have been logged out successfully.');
        header('Location: ' . $config['url'] . '/login');
        exit;
    }

    public function status() {
        header('Content-Type: application/json');
        Session::start();
        
        $userId = Session::get('user_id');
        if (!$userId) {
            echo json_encode(['authenticated' => false]);
            exit;
        }

        // Verify if session exists in the database
        if (!\App\Models\UserSession::isValid(session_id(), $userId)) {
            echo json_encode(['authenticated' => false]);
            exit;
        }

        // Check for session activity timeout
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $sessionLifetime = $config['session_lifetime'] ?? 7200;
        $lastActivity = Session::get('last_activity');
        if ($lastActivity && (time() - $lastActivity > $sessionLifetime)) {
            echo json_encode(['authenticated' => false]);
            exit;
        }

        echo json_encode(['authenticated' => true]);
        exit;
    }

    public function showTwoFactor() {
        Session::start();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        if (Session::has('user_id')) {
            header('Location: ' . $config['url'] . '/dashboard');
            exit;
        }

        $userId = Session::get('tfa_user_id');
        if (!$userId) {
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        $user = \App\Models\User::findByUid($userId);
        if (!$user) {
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        $twoFactor = \App\Models\UserTwoFactor::findByUserUid($userId);
        $hasSecret = ($twoFactor && !empty($twoFactor['secret']));

        $secret = '';
        $qrCodeUrl = '';

        if (!$hasSecret) {
            $ga = new \App\Helpers\GoogleAuthenticator();
            $secret = Session::get('tfa_secret');
            if (empty($secret)) {
                $secret = $ga->createSecret();
                Session::set('tfa_secret', $secret);
            }

            // QR Code name: username @ website_host (fallback to configured domain if local or IP)
            $hostName = $_SERVER['HTTP_HOST'] ?? '';
            if (strpos($hostName, ':') !== false) {
                $hostName = explode(':', $hostName)[0];
            }
            $isIp = filter_var($hostName, FILTER_VALIDATE_IP) !== false;
            $isLocal = in_array($hostName, ['localhost', '::1']);
            if (empty($hostName) || $isIp || $isLocal) {
                $dbDomain = \App\Models\Setting::get('app_domain');
                $hostName = !empty($dbDomain) ? $dbDomain : (!empty($config['domain']) ? $config['domain'] : 'RDConnect');
            }
            $qrName = $user['username'] . ' @ ' . $hostName;
            $qrCodeUrl = $ga->getQRCodeGoogleUrl($qrName, $secret, 'RDConnect');
        }

        $this->view('twofactor', [
            'pageTitle' => 'Two-Factor Authentication',
            'hasSecret' => $hasSecret,
            'secret' => $secret,
            'qrCodeUrl' => $qrCodeUrl,
            'user' => $user
        ]);
    }

    public function verifyTwoFactor() {
        Session::start();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        if (Session::has('user_id')) {
            header('Location: ' . $config['url'] . '/dashboard');
            exit;
        }

        $ip = \App\Helpers\Session::getClientIp();
        $userId = Session::get('tfa_user_id');
        if (!$userId) {
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        $user = \App\Models\User::findByUid($userId);
        if (!$user) {
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        $code = trim($_POST['code'] ?? '');
        if (empty($code)) {
            Session::flash('error', 'Authentication code is required.');
            header('Location: ' . $config['url'] . '/login/twofactor');
            exit;
        }

        $twoFactor = \App\Models\UserTwoFactor::findByUserUid($userId);
        $hasSecret = ($twoFactor && !empty($twoFactor['secret']));

        $secret = '';
        if ($hasSecret) {
            $secret = $twoFactor['secret'];
        } else {
            $secret = Session::get('tfa_secret');
        }

        if (empty($secret)) {
            Session::flash('error', 'Session error, please try logging in again.');
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        $ga = new \App\Helpers\GoogleAuthenticator();
        if ($ga->verifyCode($secret, $code, 2)) {
            if (!$hasSecret) {
                \App\Models\UserTwoFactor::setSecret($userId, $secret);
                Session::remove('tfa_secret');
            }

            $remember = (bool)Session::get('tfa_remember');
            Session::remove('tfa_user_id');
            Session::remove('tfa_remember');

            // Establish full user session
            Session::regenerate(true);
            Session::set('user_id', $user['uid']);
            Session::set('user_name', $user['username']);
            Session::set('user_role', $user['role']);
            Session::set('last_activity', time());

            \App\Models\UserSession::create($user['uid'], session_id(), $ip, $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');

            if ($remember) {
                $token = bin2hex(random_bytes(32));
                \App\Models\User::update($user['uid'], ['remember_token' => $token]);
                
                setcookie(
                    'remember_token', 
                    $token, 
                    time() + (30 * 24 * 60 * 60), 
                    '/', 
                    '', 
                    $config['https_required'] ?? false, 
                    true
                );
            }

            \App\Models\ActivityLog::log($user['uid'], 'login_success', "Logged in successfully (2FA verified)", $ip);

            Session::flash('success', 'Logged in successfully.');
            header('Location: ' . $config['url'] . '/dashboard');
            exit;
        } else {
            Session::flash('error', 'Invalid verification code. Please try again.');
            header('Location: ' . $config['url'] . '/login/twofactor');
            exit;
        }
    }

    public function showProfileTwoFactor() {
        AuthMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $userId = Session::get('user_id');

        $user = \App\Models\User::findByUid($userId);
        if (!$user) {
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        $twoFactor = \App\Models\UserTwoFactor::findByUserUid($userId);
        $hasSecret = ($twoFactor && !empty($twoFactor['secret']));

        // Check if 2FA is globally enabled
        $global2FA = \App\Models\Setting::get('twofactor_global', '0') === '1';

        // Check if 2FA is enforced for this user
        $enforced = false;
        $superuser = $config['superuser'] ?? 'admin';
        if ($global2FA) {
            if ($user['username'] === $superuser) {
                $enforced = !empty($config['admin_2fa_enforced']);
            } else {
                $enforced = \App\Models\UserTwoFactor::isEnforced($userId);
            }
        }

        $secret = '';
        $qrCodeUrl = '';

        if (!$hasSecret) {
            $ga = new \App\Helpers\GoogleAuthenticator();
            $secret = Session::get('profile_tfa_secret');
            if (empty($secret)) {
                $secret = $ga->createSecret();
                Session::set('profile_tfa_secret', $secret);
            }

            // QR Code name: username @ website_host (fallback to configured domain if local or IP)
            $hostName = $_SERVER['HTTP_HOST'] ?? '';
            if (strpos($hostName, ':') !== false) {
                $hostName = explode(':', $hostName)[0];
            }
            $isIp = filter_var($hostName, FILTER_VALIDATE_IP) !== false;
            $isLocal = in_array($hostName, ['localhost', '::1']);
            if (empty($hostName) || $isIp || $isLocal) {
                $dbDomain = \App\Models\Setting::get('app_domain');
                $hostName = !empty($dbDomain) ? $dbDomain : (!empty($config['domain']) ? $config['domain'] : 'RDConnect');
            }
            $qrName = $user['username'] . ' @ ' . $hostName;
            $qrCodeUrl = $ga->getQRCodeGoogleUrl($qrName, $secret, 'RDConnect');
        }

        $this->view('profile/twofactor', [
            'pageTitle' => 'My 2FA Settings',
            'hasSecret' => $hasSecret,
            'secret' => $secret,
            'qrCodeUrl' => $qrCodeUrl,
            'user' => $user,
            'enforced' => $enforced,
            'global2FA' => $global2FA
        ]);
    }

    public function setupProfileTwoFactor() {
        AuthMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $userId = Session::get('user_id');

        if (!\App\Helpers\CSRF::verify($_POST['csrf_token'] ?? null)) {
            Session::flash('error', 'Invalid or expired CSRF token.');
            header('Location: ' . $config['url'] . '/profile/twofactor');
            exit;
        }

        $code = trim($_POST['code'] ?? '');
        if (empty($code)) {
            Session::flash('error', 'Verification code is required.');
            header('Location: ' . $config['url'] . '/profile/twofactor');
            exit;
        }

        $secret = Session::get('profile_tfa_secret');
        if (empty($secret)) {
            Session::flash('error', 'Setup session expired. Please try again.');
            header('Location: ' . $config['url'] . '/profile/twofactor');
            exit;
        }

        $ga = new \App\Helpers\GoogleAuthenticator();
        if ($ga->verifyCode($secret, $code, 2)) {
            \App\Models\UserTwoFactor::setSecret($userId, $secret);
            Session::remove('profile_tfa_secret');

            \App\Models\ActivityLog::log($userId, 'twofactor_setup', 'User configured their own 2FA security key.', \App\Helpers\Session::getClientIp());

            Session::flash('success', 'Two-Factor Authentication has been configured successfully.');
            header('Location: ' . $config['url'] . '/profile/twofactor');
            exit;
        } else {
            Session::flash('error', 'Invalid verification code. Please scan the QR code and try again.');
            header('Location: ' . $config['url'] . '/profile/twofactor');
            exit;
        }
    }

    public function disableProfileTwoFactor() {
        AuthMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $userId = Session::get('user_id');

        if (!\App\Helpers\CSRF::verify($_POST['csrf_token'] ?? null)) {
            Session::flash('error', 'Invalid or expired CSRF token.');
            header('Location: ' . $config['url'] . '/profile/twofactor');
            exit;
        }

        $user = \App\Models\User::findByUid($userId);
        if (!$user) {
            header('Location: ' . $config['url'] . '/login');
            exit;
        }

        // Check if enforced
        $global2FA = \App\Models\Setting::get('twofactor_global', '0') === '1';
        $enforced = false;
        $superuser = $config['superuser'] ?? 'admin';
        if ($global2FA) {
            if ($user['username'] === $superuser) {
                $enforced = !empty($config['admin_2fa_enforced']);
            } else {
                $enforced = \App\Models\UserTwoFactor::isEnforced($userId);
            }
        }

        if ($enforced) {
            Session::flash('error', 'Two-Factor Authentication is enforced for your account. You cannot disable it.');
            header('Location: ' . $config['url'] . '/profile/twofactor');
            exit;
        }

        \App\Models\UserTwoFactor::clearSecret($userId);

        \App\Models\ActivityLog::log($userId, 'twofactor_disabled', 'User disabled their own 2FA security.', \App\Helpers\Session::getClientIp());

        Session::flash('success', 'Two-Factor Authentication has been disabled.');
        header('Location: ' . $config['url'] . '/profile/twofactor');
        exit;
    }

    public function resetProfileTwoFactor() {
        AuthMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $userId = Session::get('user_id');

        if (!\App\Helpers\CSRF::verify($_POST['csrf_token'] ?? null)) {
            Session::flash('error', 'Invalid or expired CSRF token.');
            header('Location: ' . $config['url'] . '/profile/twofactor');
            exit;
        }

        \App\Models\UserTwoFactor::resetSecret($userId);
        Session::remove('profile_tfa_secret');

        \App\Models\ActivityLog::log($userId, 'twofactor_reset', 'User reset their own 2FA credentials.', \App\Helpers\Session::getClientIp());

        Session::flash('success', 'Two-Factor Authentication credentials have been reset. Please set up your new device.');
        header('Location: ' . $config['url'] . '/profile/twofactor');
        exit;
    }
}
