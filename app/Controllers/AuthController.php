<?php
// app/controllers/AuthController.php

namespace App\Controllers;

use App\Helpers\Session;
use App\Services\RDConnectPanelManager;
use App\Middleware\AuthMiddleware;

class AuthController {
    private $manager;

    public function __construct() {
        $this->manager = new RDConnectPanelManager();
    }

    private function view(string $name, array $data = []) {
        extract($data);
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        require dirname(__DIR__, 2) . "/app/Views/{$name}.php";
    }

    private function redirectAfterLogin(array $config) {
        $uid = Session::get('user_id');
        if ($uid) {
            \App\Helpers\Theme::syncBrowserMode((string)$uid);
            $u = \App\Models\User::findByUid($uid);
            if ($u && !empty($u['must_change_password'])) {
                Session::set('must_change_password', 1);
                \App\Helpers\Http::redirect(rtrim($config['url'], '/') . '/profile/password');
                exit;
            }
        }
        Session::remove('must_change_password');
        \App\Helpers\Http::redirect(\App\Helpers\ReturnUrl::targetUrl($config));
        exit;
    }

    private function redirectToLogin(array $config) {
        \App\Helpers\Http::redirect(\App\Helpers\ReturnUrl::loginUrl($config, \App\Helpers\ReturnUrl::fromInput()));
        exit;
    }

    public function showLogin() {
        Session::start();
        if (Session::has('user_id') || $this->manager->autoLogin()) {
            $config = require dirname(__DIR__, 2) . '/config/app.php';
            $this->redirectAfterLogin($config);
        }

        $this->view('login', [
            'pageTitle' => 'Login'
        ]);
    }

    public function login() {
        Session::start();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        if (Session::has('user_id')) {
            $this->redirectAfterLogin($config);
        }

        $ip = \App\Helpers\Session::getClientIp();
        
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (empty($username) || empty($password)) {
            Session::flash('error', 'Username and Password are required.');
            $this->redirectToLogin($config);
        }

        // 1. IP Blacklist check
        if (\App\Models\BruteForce::isBlacklisted($ip)) {
            \App\Models\ActivityLog::log(null, 'ip_blocked', "Login attempt blocked from blacklisted IP: {$ip}", $ip);
            Session::flash('error', "Access from this IP address is blocked.");
            $this->redirectToLogin($config);
        }

        // 2. IP Whitelist check and brute force bypass state
        $isWhitelisted = \App\Models\BruteForce::isWhitelisted($ip);
        $bfEnabled = \App\Models\Setting::get('bruteforce_enabled', '1') === '1';

        if ($bfEnabled && !$isWhitelisted) {
            $bfAttempts = (int)\App\Models\Setting::get('bruteforce_max_attempts', '5');
            $bfDuration = (int)\App\Models\Setting::get('bruteforce_lockout_duration', '15');
            $failedCount = max(
                \App\Models\BruteForce::getFailedAttemptsCount($ip, $username, $bfDuration),
                \App\Models\BruteForce::getFailedAttemptsForIp($ip, $bfDuration)
            );
            if ($failedCount >= $bfAttempts) {
                Session::flash('error', "Too many failed login attempts. Please try again in {$bfDuration} minutes.");
                \App\Helpers\Http::redirect($config['url'] . '/login');
                exit;
            }
        }

        // Query user and check status/password locally to intercept 2FA
        $user = \App\Models\User::findByUsername($username);
        
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $failedUid = is_array($user) ? ($user['uid'] ?? null) : null;
            \App\Models\ActivityLog::log($failedUid, 'login_failed', "Failed login attempt for username: $username", $ip);
            $this->recordLoginFailure($config, $ip, $username, $bfEnabled, $isWhitelisted, is_array($user) ? $user : null);
        }

        if ($user['status'] !== 'active') {
            \App\Models\ActivityLog::log($user['uid'], 'login_suspended', "Attempted login for suspended user: $username", $ip);
            Session::flash('error', "Invalid username or password.");
            $this->redirectToLogin($config);
        }

        // Success: clear brute force attempts and lockouts
        \App\Models\BruteForce::clearAttempts($ip, $username);
        \App\Models\BruteForce::clearLockouts($username);

        $bypass2Fa = \App\Models\Setting::get('bypass_2fa_whitelisted_ip', '0') === '1';
        $superuser = $config['superuser'] ?? 'admin';
        $must2fa = \App\Models\UserTwoFactor::isRequiredForUser($user, $config);

        // The explicit whitelist bypass applies even when 2FA is already configured or enforced.
        if ($isWhitelisted && $bypass2Fa) {
            $must2fa = false;
        }

        if ($must2fa) {
            if ($user['username'] === $superuser && !empty($config['disable_admin_2fa'])) {
                // Bypass
            } else {
                Session::set('tfa_user_id', $user['uid']);
                Session::set('tfa_remember', $remember);
                \App\Helpers\Http::redirect(\App\Helpers\ReturnUrl::append($config['url'] . '/login/twofactor'));
                exit;
            }
        }

        if ($this->manager->login($username, $password, $remember, $ip)) {
            $this->redirectAfterLogin($config);
        }

        Session::flash('error', 'Invalid username or password.');
        $this->redirectToLogin($config);
    }

    /**
     * @param array<string,mixed> $config
     * @param array<string,mixed>|null $user
     */
    private function recordLoginFailure(array $config, string $ip, string $username, bool $bfEnabled, bool $isWhitelisted, ?array $user): void {
        $generic = 'Invalid username or password.';
        if (!$bfEnabled || $isWhitelisted) {
            Session::flash('error', $generic);
            $this->redirectToLogin($config);
        }

        $bfAttempts = (int)\App\Models\Setting::get('bruteforce_max_attempts', '5');
        $bfDuration = (int)\App\Models\Setting::get('bruteforce_lockout_duration', '15');
        $bfMaxLockouts = (int)\App\Models\Setting::get('bruteforce_max_lockouts', '3');
        $superuser = $config['superuser'] ?? 'admin';

        $pairBefore = \App\Models\BruteForce::getFailedAttemptsCount($ip, $username, $bfDuration);
        $ipBefore = \App\Models\BruteForce::getFailedAttemptsForIp($ip, $bfDuration);
        \App\Models\BruteForce::recordFailedAttempt($ip, $username);

        if ($pairBefore + 1 >= $bfAttempts || $ipBefore + 1 >= $bfAttempts) {
            \App\Models\BruteForce::recordLockout($username, $ip);
            $lockoutsCount = \App\Models\BruteForce::getLockoutCount($username, $ip);
            if (
                $user
                && ($user['username'] ?? '') !== $superuser
                && $lockoutsCount >= $bfMaxLockouts
            ) {
                \App\Models\User::update($user['uid'], ['status' => 'suspended']);
                \App\Models\ActivityLog::log($user['uid'], 'account_disabled', "Account suspended after exceeding max lockout limit of {$bfMaxLockouts}.", $ip);
            } else {
                \App\Models\ActivityLog::log($user['uid'] ?? null, 'user_locked_out', "Temporary lockout for {$username} from {$ip}.", $ip);
            }
            Session::flash('error', "Too many failed login attempts. Please try again in {$bfDuration} minutes.");
        } else {
            Session::flash('error', $generic);
        }
        $this->redirectToLogin($config);
    }

    public function logout() {
        Session::start();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $userId = Session::get('user_id', '');
        $ip = \App\Helpers\Session::getClientIp();
        $loginUrl = \App\Helpers\ReturnUrl::loginUrl($config, \App\Helpers\ReturnUrl::fromInput());

        if ($userId !== '') {
            \App\Helpers\Theme::syncBrowserMode((string)$userId);
        }
        $this->manager->logout($userId, $ip);

        Session::start(); // Restart session to flash message
        Session::flash('success', 'You have been logged out successfully.');
        \App\Helpers\Http::redirect($loginUrl);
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
            $this->redirectAfterLogin($config);
        }

        $userId = Session::get('tfa_user_id');
        if (!$userId) {
            $this->redirectToLogin($config);
        }

        $user = \App\Models\User::findByUid($userId);
        if (!$user) {
            $this->redirectToLogin($config);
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
            $qrCodeUrl = $ga->getOtpAuthUri($qrName, $secret, \App\Helpers\Branding::name());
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
            $this->redirectAfterLogin($config);
        }

        $ip = \App\Helpers\Session::getClientIp();
        $userId = Session::get('tfa_user_id');
        if (!$userId) {
            $this->redirectToLogin($config);
        }

        $user = \App\Models\User::findByUid($userId);
        if (!$user) {
            $this->redirectToLogin($config);
        }

        $code = trim($_POST['code'] ?? '');
        if (empty($code)) {
            Session::flash('error', 'Authentication code is required.');
            \App\Helpers\Http::redirect(\App\Helpers\ReturnUrl::append($config['url'] . '/login/twofactor'));
            exit;
        }

        $tfaUsername = '2fa:' . $user['username'];
        $bfEnabled = \App\Models\Setting::get('bruteforce_enabled', '1') === '1';
        $isWhitelisted = \App\Models\BruteForce::isWhitelisted($ip);
        if ($bfEnabled && !$isWhitelisted) {
            $bfAttempts = (int)\App\Models\Setting::get('bruteforce_max_attempts', '5');
            $bfDuration = (int)\App\Models\Setting::get('bruteforce_lockout_duration', '15');
            $failedCount = \App\Models\BruteForce::getFailedAttemptsCount($ip, $tfaUsername, $bfDuration);
            if ($failedCount >= $bfAttempts) {
                Session::flash('error', "Too many failed 2FA attempts. Please try again in {$bfDuration} minutes.");
                \App\Helpers\Http::redirect(\App\Helpers\ReturnUrl::append($config['url'] . '/login/twofactor'));
                exit;
            }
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
            $this->redirectToLogin($config);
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
            \App\Models\BruteForce::clearAttempts($ip, $tfaUsername);

            // Establish full user session
            Session::regenerate(true);
            \App\Helpers\CSRF::rotate();
            Session::set('user_id', $user['uid']);
            Session::set('user_name', $user['username']);
            Session::set('user_role', $user['role']);
            Session::set('last_activity', time());

            \App\Models\UserSession::create($user['uid'], session_id(), $ip, $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');

            if ($remember) {
                $token = bin2hex(random_bytes(32));
                \App\Models\User::update($user['uid'], ['remember_token' => $token]);
                Session::setPersistentCookie('remember_token', $token, 30 * 24 * 60 * 60);
            }

            \App\Models\ActivityLog::log($user['uid'], 'login_success', "Logged in successfully (2FA verified)", $ip);

            Session::flash('success', 'Logged in successfully.');
            $this->redirectAfterLogin($config);
        } else {
            if ($bfEnabled && !$isWhitelisted) {
                \App\Models\BruteForce::recordFailedAttempt($ip, $tfaUsername);
            }
            Session::flash('error', 'Invalid verification code. Please try again.');
            \App\Helpers\Http::redirect(\App\Helpers\ReturnUrl::append($config['url'] . '/login/twofactor'));
            exit;
        }
    }

    public function showProfileTwoFactor() {
        AuthMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $userId = Session::get('user_id');

        $user = \App\Models\User::findByUid($userId);
        if (!$user) {
            $this->redirectToLogin($config);
        }

        $twoFactor = \App\Models\UserTwoFactor::findByUserUid($userId);
        $hasSecret = ($twoFactor && !empty($twoFactor['secret']));

        // Check if 2FA is globally enabled
        $global2FA = \App\Models\Setting::get('twofactor_global', '0') === '1';

        // Check if 2FA is enforced for this user
        $superuser = $config['superuser'] ?? 'admin';
        $enforced = !empty($twoFactor['enforced'])
            || ($user['username'] === $superuser && !empty($config['admin_2fa_enforced']))
            || ($user['username'] !== $superuser && $global2FA);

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
            $qrCodeUrl = $ga->getOtpAuthUri($qrName, $secret, \App\Helpers\Branding::name());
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
            \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
            exit;
        }

        $code = trim($_POST['code'] ?? '');
        if (empty($code)) {
            Session::flash('error', 'Verification code is required.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
            exit;
        }

        $secret = Session::get('profile_tfa_secret');
        if (empty($secret)) {
            Session::flash('error', 'Setup session expired. Please try again.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
            exit;
        }

        $ga = new \App\Helpers\GoogleAuthenticator();
        if ($ga->verifyCode($secret, $code, 2)) {
            \App\Models\UserTwoFactor::setSecret($userId, $secret);
            Session::remove('profile_tfa_secret');

            \App\Models\ActivityLog::log($userId, 'twofactor_setup', 'User configured their own 2FA security key.', \App\Helpers\Session::getClientIp());

            Session::flash('success', 'Two-Factor Authentication has been configured successfully.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
            exit;
        } else {
            Session::flash('error', 'Invalid verification code. Please scan the QR code and try again.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
            exit;
        }
    }

    public function disableProfileTwoFactor() {
        AuthMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $userId = Session::get('user_id');

        if (!\App\Helpers\CSRF::verify($_POST['csrf_token'] ?? null)) {
            Session::flash('error', 'Invalid or expired CSRF token.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
            exit;
        }

        $user = \App\Models\User::findByUid($userId);
        if (!$user) {
            $this->redirectToLogin($config);
        }

        $superuser = $config['superuser'] ?? 'admin';
        $global2FA = \App\Models\Setting::get('twofactor_global', '0') === '1';
        $enforced = \App\Models\UserTwoFactor::isEnforced($userId)
            || ($user['username'] === $superuser && !empty($config['admin_2fa_enforced']))
            || ($user['username'] !== $superuser && $global2FA);

        if ($enforced) {
            Session::flash('error', 'Two-Factor Authentication is enforced for your account. You cannot disable it.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
            exit;
        }

        if (!password_verify((string)($_POST['current_password'] ?? ''), $user['password_hash'])) {
            Session::flash('error', 'Current password is required to change 2FA settings.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
            exit;
        }

        \App\Models\UserTwoFactor::clearSecret($userId);

        \App\Models\ActivityLog::log($userId, 'twofactor_disabled', 'User disabled their own 2FA security.', \App\Helpers\Session::getClientIp());

        Session::flash('success', 'Two-Factor Authentication has been disabled.');
        \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
        exit;
    }

    public function resetProfileTwoFactor() {
        AuthMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $userId = Session::get('user_id');

        if (!\App\Helpers\CSRF::verify($_POST['csrf_token'] ?? null)) {
            Session::flash('error', 'Invalid or expired CSRF token.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
            exit;
        }

        $user = \App\Models\User::findByUid($userId);
        if (!$user || !password_verify((string)($_POST['current_password'] ?? ''), $user['password_hash'])) {
            Session::flash('error', 'Current password is required to change 2FA settings.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
            exit;
        }

        \App\Models\UserTwoFactor::resetSecret($userId);
        Session::remove('profile_tfa_secret');

        \App\Models\ActivityLog::log($userId, 'twofactor_reset', 'User reset their own 2FA credentials.', \App\Helpers\Session::getClientIp());

        Session::flash('success', 'Two-Factor Authentication credentials have been reset. Please set up your new device.');
        \App\Helpers\Http::redirect($config['url'] . '/profile/twofactor');
        exit;
    }

    public function showChangePassword() {
        AuthMiddleware::handle();
        $this->view('profile/password', [
            'pageTitle' => 'Change Password',
            'forced' => (bool)Session::get('must_change_password')
        ]);
    }

    public function saveChangePassword() {
        AuthMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $userId = Session::get('user_id');
        $user = \App\Models\User::findByUid($userId);
        if (!$user) {
            $this->redirectToLogin($config);
        }

        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['new_password_confirm'] ?? '';

        if ($current === '' || $new === '' || $confirm === '') {
            Session::flash('error', 'All password fields are required.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/password');
            exit;
        }
        if (!password_verify($current, $user['password_hash'])) {
            Session::flash('error', 'Current password is incorrect.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/password');
            exit;
        }
        if (!hash_equals($new, $confirm)) {
            Session::flash('error', 'New password and confirmation do not match.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/password');
            exit;
        }
        if (password_verify($new, $user['password_hash'])) {
            Session::flash('error', 'New password must be different from your current password.');
            \App\Helpers\Http::redirect($config['url'] . '/profile/password');
            exit;
        }
        $passwordError = \App\Helpers\Security::validatePassword($new);
        if ($passwordError !== null) {
            Session::flash('error', $passwordError);
            \App\Helpers\Http::redirect($config['url'] . '/profile/password');
            exit;
        }

        \App\Models\User::update($userId, [
            'password' => $new,
            'must_change_password' => 0,
            'remember_token' => null,
        ]);
        \App\Models\UserSession::terminateOthers(session_id(), $userId);
        $remoteRevokeFailed = false;
        try {
            $this->manager->revokeAllUserAccess($userId);
        } catch (\Exception $e) {
            $remoteRevokeFailed = true;
            error_log('Could not revoke all Guacamole permissions after password change: ' . $e->getMessage());
            try {
                $this->manager->terminateAllUserConnections($userId);
            } catch (\Exception $cleanupError) {
                error_log('Could not terminate remote sessions after password change: ' . $cleanupError->getMessage());
            }
        }
        Session::remove('must_change_password');
        \App\Models\ActivityLog::log($userId, 'password_changed', 'User changed their password.', \App\Helpers\Session::getClientIp());

        Session::flash($remoteRevokeFailed ? 'warning' : 'success', $remoteRevokeFailed
            ? 'Password updated, but some remote session permissions could not be revoked. Contact an administrator.'
            : 'Password updated successfully.');
        \App\Helpers\Http::redirect(\App\Helpers\ReturnUrl::targetUrl($config));
        exit;
    }
}
