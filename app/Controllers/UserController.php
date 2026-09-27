<?php
// app/controllers/UserController.php

namespace App\Controllers;

use App\Helpers\Session;
use App\Helpers\CSRF;
use App\Middleware\AdminMiddleware;
use App\Models\User;
use App\Models\ActivityLog;
use Exception;

class UserController {
    public function __construct() {
        AdminMiddleware::handle();
    }

    private function isSuperadmin(string $superuser): bool {
        return Session::get('user_role') === 'admin' && Session::get('user_name') === $superuser;
    }

    private function canManageAccount(array $target, string $superuser): bool {
        return $this->isSuperadmin($superuser)
            || (($target['role'] ?? '') === 'client' && ($target['username'] ?? '') !== $superuser);
    }

    private function view(string $name, array $data = []) {
        extract($data);
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        require dirname(__DIR__, 2) . "/app/Views/{$name}.php";
    }

    public function index() {
        $pag = \App\Helpers\Pagination::getLimitAndOffset('users', 15);
        $total = User::count();
        $users = User::paginate($pag['offset'], $pag['limit']);

        $this->view('users/index', [
            'pageTitle' => 'Manage Users',
            'users' => $users,
            'total' => $total,
            'limit' => $pag['limit'],
            'page' => $pag['page']
        ]);
    }

    public function create() {
        $this->view('users/create', [
            'pageTitle' => 'Add User'
        ]);
    }

    public function store() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'client';
        if (!in_array($role, ['admin', 'client'], true)) {
            $role = 'client';
        }
        $status = $_POST['status'] ?? 'active';
        if (!in_array($status, ['active', 'suspended'], true)) {
            $status = 'active';
        }

        $superuser = $config['superuser'] ?? 'admin';
        // Enforce that only the default admin user can create other admin accounts
        if ($role === 'admin' && !$this->isSuperadmin($superuser)) {
            Session::flash('error', 'Only the default admin user is authorized to create admin accounts.');
            \App\Helpers\Http::redirect($config['url'] . '/users/add');
            exit;
        }

        if (strcasecmp($username, $superuser) === 0) {
            Session::flash('error', 'The superadmin username is reserved.');
            \App\Helpers\Http::redirect($config['url'] . '/users/add');
            exit;
        }

        $privileges = [
            'priv_sync_connection' => isset($_POST['priv_sync_connection']) ? 1 : 0,
            'priv_edit_connection' => isset($_POST['priv_edit_connection']) ? 1 : 0,
            'priv_delete_connection' => isset($_POST['priv_delete_connection']) ? 1 : 0,
            'priv_add_connection' => isset($_POST['priv_add_connection']) ? 1 : 0,
            'priv_manage_groups' => isset($_POST['priv_manage_groups']) ? 1 : 0,
            'priv_view_session_history' => isset($_POST['priv_view_session_history']) ? 1 : 0,
            'priv_disconnect_session' => isset($_POST['priv_disconnect_session']) ? 1 : 0,
            'priv_view_activity_logs' => isset($_POST['priv_view_activity_logs']) ? 1 : 0,
            'priv_export_logs' => isset($_POST['priv_export_logs']) ? 1 : 0
        ];

        if (empty($username) || empty($email) || empty($password)) {
            Session::flash('error', 'All fields (Username, Email, Password) are required.');
            \App\Helpers\Http::redirect($config['url'] . '/users/add');
            exit;
        }

        $passwordError = \App\Helpers\Security::validatePassword($password);
        if ($passwordError !== null) {
            Session::flash('error', $passwordError);
            \App\Helpers\Http::redirect($config['url'] . '/users/add');
            exit;
        }

        // Validate uniqueness
        if (User::findByUsername($username)) {
            Session::flash('error', 'Username is already taken.');
            \App\Helpers\Http::redirect($config['url'] . '/users/add');
            exit;
        }

        if (User::findByEmail($email)) {
            Session::flash('error', 'Email address is already in use.');
            \App\Helpers\Http::redirect($config['url'] . '/users/add');
            exit;
        }

        $maxSimultaneousConnections = isset($_POST['max_simultaneous_connections']) ? (int)$_POST['max_simultaneous_connections'] : 1;
        if ($maxSimultaneousConnections < 1) {
            $maxSimultaneousConnections = 1;
        }
        $allowFileTransfer = isset($_POST['allow_file_transfer']) ? 1 : 0;

        try {
            $newUid = User::create($username, $email, $password, $role, $status, $privileges, $maxSimultaneousConnections, $allowFileTransfer);
            
            // Save 2FA enforcement if logged in user is admin
            if ($this->isSuperadmin($superuser)) {
                $twofactorEnforced = isset($_POST['twofactor_enforced']) ? 1 : 0;
                \App\Models\UserTwoFactor::setEnforced($newUid, $twofactorEnforced);
            }
            
            ActivityLog::log(
                Session::get('user_id'), 
                'user_create', 
                "Created user account: $username ($role)", 
                \App\Helpers\Session::getClientIp()
            );

            Session::flash('success', 'User account created successfully.');
            \App\Helpers\Http::redirect($config['url'] . '/users');
        } catch (Exception $e) {
            Session::flash('error', 'Error creating user: ' . $e->getMessage());
            \App\Helpers\Http::redirect($config['url'] . '/users/add');
        }
        exit;
    }

    public function edit() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $uid = $_GET['id'] ?? '';
        $user = User::findByUid($uid);
        
        if (!$user) {
            Session::flash('error', 'User not found.');
            \App\Helpers\Http::redirect($config['url'] . '/users');
            exit;
        }

        $superuser = $config['superuser'] ?? 'admin';
        if (!$this->canManageAccount($user, $superuser)) {
            Session::flash('error', 'Only the superadmin can edit administrator accounts.');
            \App\Helpers\Http::redirect($config['url'] . '/users');
            exit;
        }

        $this->view('users/edit', [
            'pageTitle' => 'Edit User',
            'user' => $user
        ]);
    }

    public function update() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $uid = $_POST['id'] ?? $_GET['id'] ?? '';
        $user = User::findByUid($uid);

        if (!$user) {
            Session::flash('error', 'User not found.');
            \App\Helpers\Http::redirect($config['url'] . '/users');
            exit;
        }

        $superuser = $config['superuser'] ?? 'admin';
        if (!$this->canManageAccount($user, $superuser)) {
            Session::flash('error', 'Only the superadmin can edit administrator accounts.');
            \App\Helpers\Http::redirect($config['url'] . '/users');
            exit;
        }

        $uid = $user['uid'];

        $maxSimultaneousConnections = isset($_POST['max_simultaneous_connections']) ? (int)$_POST['max_simultaneous_connections'] : 1;
        if ($maxSimultaneousConnections < 1) {
            $maxSimultaneousConnections = 1;
        }

        $role = $_POST['role'] ?? 'client';
        if (!in_array($role, ['admin', 'client'], true)) {
            $role = 'client';
        }
        $status = $_POST['status'] ?? 'active';
        if (!in_array($status, ['active', 'suspended'], true)) {
            $status = 'active';
        }
        $data = [
            'username' => trim($_POST['username'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'role' => $role,
            'status' => $status,
            'max_simultaneous_connections' => $maxSimultaneousConnections,
            'allow_file_transfer' => isset($_POST['allow_file_transfer']) ? 1 : 0
        ];
        if (empty($user['must_change_password'])) {
            $data['must_change_password'] = isset($_POST['must_change_password']) ? 1 : 0;
        }

        // Enforce that only the default superadmin user can modify user roles to/from admin
        if (!$this->isSuperadmin($superuser)) {
            $data['role'] = $user['role'];
        }

        // If default superadmin user is updating, they can change the privileges
        if ($this->isSuperadmin($superuser)) {
            $data['priv_sync_connection'] = isset($_POST['priv_sync_connection']) ? 1 : 0;
            $data['priv_edit_connection'] = isset($_POST['priv_edit_connection']) ? 1 : 0;
            $data['priv_delete_connection'] = isset($_POST['priv_delete_connection']) ? 1 : 0;
            $data['priv_add_connection'] = isset($_POST['priv_add_connection']) ? 1 : 0;
            $data['priv_manage_groups'] = isset($_POST['priv_manage_groups']) ? 1 : 0;
            $data['priv_view_session_history'] = isset($_POST['priv_view_session_history']) ? 1 : 0;
            $data['priv_disconnect_session'] = isset($_POST['priv_disconnect_session']) ? 1 : 0;
            $data['priv_view_activity_logs'] = isset($_POST['priv_view_activity_logs']) ? 1 : 0;
            $data['priv_export_logs'] = isset($_POST['priv_export_logs']) ? 1 : 0;
        }

        if (!empty($_POST['password'])) {
            $passwordError = \App\Helpers\Security::validatePassword($_POST['password']);
            if ($passwordError !== null) {
                Session::flash('error', $passwordError);
                \App\Helpers\Http::redirect($config['url'] . "/users/edit/{$uid}");
                exit;
            }
            $data['password'] = $_POST['password'];
            $data['remember_token'] = null;
        }

        if (empty($data['username']) || empty($data['email'])) {
            Session::flash('error', 'Username and Email are required.');
            \App\Helpers\Http::redirect($config['url'] . "/users/edit/{$uid}");
            exit;
        }

        if ($user['username'] === $superuser) {
            if ($data['username'] !== $superuser || $data['role'] !== 'admin' || $data['status'] !== 'active') {
                Session::flash('error', 'The superadmin username, role, and active status cannot be changed here.');
                \App\Helpers\Http::redirect($config['url'] . "/users/edit/{$uid}");
                exit;
            }
        } elseif (strcasecmp($data['username'], $superuser) === 0) {
            Session::flash('error', 'The superadmin username is reserved.');
            \App\Helpers\Http::redirect($config['url'] . "/users/edit/{$uid}");
            exit;
        }

        // Check unique fields excluding self
        $existingUser = User::findByUsername($data['username']);
        if ($existingUser && $existingUser['uid'] !== $uid) {
            Session::flash('error', 'Username is already taken.');
            \App\Helpers\Http::redirect($config['url'] . "/users/edit/{$uid}");
            exit;
        }

        $existingEmail = User::findByEmail($data['email']);
        if ($existingEmail && $existingEmail['uid'] !== $uid) {
            Session::flash('error', 'Email is already in use.');
            \App\Helpers\Http::redirect($config['url'] . "/users/edit/{$uid}");
            exit;
        }

        try {
            $accessReduced = isset($data['password']) || $data['status'] !== 'active'
                || ($user['role'] === 'admin' && $data['role'] !== 'admin');
            $panelManager = null;
            if ($accessReduced) {
                $panelManager = new \App\Services\RDConnectPanelManager();
                $panelManager->revokeAllUserAccess($uid);
            }

            User::update($uid, $data);

            // Save 2FA enforcement if logged in user is admin and target user is not superadmin
            if ($this->isSuperadmin($superuser) && $user['username'] !== $superuser) {
                $twofactorEnforced = isset($_POST['twofactor_enforced']) ? 1 : 0;
                \App\Models\UserTwoFactor::setEnforced($uid, $twofactorEnforced);
            }

            if (isset($data['password']) || $data['status'] !== 'active' || $data['role'] !== $user['role']) {
                // Terminate web sessions in database
                $db = \App\Helpers\Database::connect();
                $stmt = $db->prepare("DELETE FROM user_sessions WHERE user_uid = :user_uid");
                $stmt->execute(['user_uid' => $uid]);

                // Terminate active VNC/RDP sessions and invalidate tokens
                if (!$accessReduced) {
                    $panelManager = new \App\Services\RDConnectPanelManager();
                    $panelManager->terminateAllUserConnections($uid);
                }
            }

            ActivityLog::log(
                Session::get('user_id'), 
                'user_update', 
                "Updated user account: {$data['username']}", 
                \App\Helpers\Session::getClientIp()
            );

            Session::flash('success', 'User account updated successfully.');
            \App\Helpers\Http::redirect($config['url'] . '/users');
        } catch (Exception $e) {
            Session::flash('error', 'Error updating user: ' . $e->getMessage());
            \App\Helpers\Http::redirect($config['url'] . "/users/edit/{$uid}");
        }
        exit;
    }

    public function destroy() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $uid = $_POST['id'] ?? $_GET['id'] ?? '';
        $user = User::findByUid($uid);

        if (!$user) {
            Session::flash('error', 'User not found.');
            \App\Helpers\Http::redirect($config['url'] . '/users');
            exit;
        }

        $superuser = $config['superuser'] ?? 'admin';
        if (!$this->canManageAccount($user, $superuser)) {
            Session::flash('error', 'Only the superadmin can delete administrator accounts.');
            \App\Helpers\Http::redirect($config['url'] . '/users');
            exit;
        }

        $uid = $user['uid'];

        // Prevent self deletion
        if ($uid === Session::get('user_id')) {
            Session::flash('error', 'Cannot delete your own administrative account.');
            \App\Helpers\Http::redirect($config['url'] . '/users');
            exit;
        }

        try {
            $panelManager = new \App\Services\RDConnectPanelManager();
            $panelManager->revokeAllUserAccess($uid);

            // Terminate web sessions in database
            $db = \App\Helpers\Database::connect();
            $stmt = $db->prepare("DELETE FROM user_sessions WHERE user_uid = :user_uid");
            $stmt->execute(['user_uid' => $uid]);

            User::delete($uid);

            ActivityLog::log(
                Session::get('user_id'), 
                'user_delete', 
                "Deleted user account UID: $uid", 
                \App\Helpers\Session::getClientIp()
            );

            Session::flash('success', 'User deleted successfully.');
        } catch (Exception $e) {
            Session::flash('error', 'Error deleting user: ' . $e->getMessage());
        }

        \App\Helpers\Http::redirect($config['url'] . '/users');
        exit;
    }

    public function toggleGlobal2FA() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $superuser = $config['superuser'] ?? 'admin';
        
        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the main admin user can manage global 2FA settings.');
            \App\Helpers\Http::redirect($config['url'] . '/users/twofactor');
            exit;
        }

        if (!CSRF::verify($_POST['csrf_token'] ?? null)) {
            Session::flash('error', 'Invalid or expired CSRF token.');
            \App\Helpers\Http::redirect($config['url'] . '/users/twofactor');
            exit;
        }

        $current = \App\Models\Setting::get('twofactor_global', '0');
        $new = ($current === '1') ? '0' : '1';
        \App\Models\Setting::set('twofactor_global', $new);

        $statusStr = ($new === '1') ? 'enabled' : 'disabled';
        ActivityLog::log(
            Session::get('user_id'),
            'twofactor_global_toggle',
            "Global Two-Factor Authentication has been $statusStr.",
            \App\Helpers\Session::getClientIp()
        );

        Session::flash('success', "Global Two-Factor Authentication is now $statusStr.");
        \App\Helpers\Http::redirect($config['url'] . '/users/twofactor');
        exit;
    }

    public function reset2FA() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $superuser = $config['superuser'] ?? 'admin';
        
        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the main admin user can manage 2FA settings.');
            \App\Helpers\Http::redirect($config['url'] . '/users/twofactor');
            exit;
        }

        if (!CSRF::verify($_POST['csrf_token'] ?? null)) {
            Session::flash('error', 'Invalid or expired CSRF token.');
            \App\Helpers\Http::redirect($config['url'] . '/users/twofactor');
            exit;
        }

        $uid = $_POST['id'] ?? $_GET['id'] ?? '';
        $user = User::findByUid($uid);

        if (!$user) {
            Session::flash('error', 'User not found.');
            \App\Helpers\Http::redirect($config['url'] . '/users/twofactor');
            exit;
        }

        \App\Models\UserTwoFactor::resetSecret($uid);

        ActivityLog::log(
            Session::get('user_id'),
            'user_twofactor_reset',
            "Reset Two-Factor Authentication credentials for user: {$user['username']}",
            \App\Helpers\Session::getClientIp()
        );

        Session::flash('success', "Two-Factor Authentication credentials for user '{$user['username']}' have been reset.");
        \App\Helpers\Http::redirect($config['url'] . '/users/twofactor');
        exit;
    }

    public function twoFactorWizard() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';
        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the main admin user is authorized to access the 2FA Wizard.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        $pag = \App\Helpers\Pagination::getLimitAndOffset('users_2fa', 15);
        $total = User::count();
        $users = User::paginate($pag['offset'], $pag['limit']);

        $this->view('users/twofactor_wizard', [
            'pageTitle' => '2FA Security Wizard',
            'users' => $users,
            'total' => $total,
            'limit' => $pag['limit'],
            'page' => $pag['page']
        ]);
    }
}
