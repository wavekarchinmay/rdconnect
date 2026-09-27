<?php
// app/services/RDConnectPanelManager.php

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\GuacamoleProxy;
use App\Models\User;
use App\Models\Connection;
use App\Models\SessionLog;
use App\Models\ActivityLog;
use App\Helpers\Session;
use App\Helpers\CSRF;
use App\Models\UserSession;
use Exception;
use PDO;

class RDConnectPanelManager {
    private $rdcService;
    private $appConfig;

    public function __construct(?RDConnectService $rdcService = null) {
        $this->rdcService = $rdcService ?: new RDConnectService();
        $this->appConfig = require dirname(__DIR__, 2) . '/config/app.php';
    }

    /**
     * Authenticate user locally, manage sessions, logs, and optional remember-me cookie.
     */
    public function login(string $username, string $password, bool $rememberMe = false, string $ipAddress = ''): bool {
        $user = User::findByUsername($username);
        
        if (!$user) {
            ActivityLog::log(null, 'login_failed', "Failed login attempt for username: $username", $ipAddress);
            return false;
        }

        if ($user['status'] !== 'active') {
            ActivityLog::log($user['uid'], 'login_suspended', "Attempted login for suspended user: $username", $ipAddress);
            return false;
        }

        if (password_verify($password, $user['password_hash'])) {
            // Establish session
            Session::regenerate(true);
            Session::set('user_id', $user['uid']);
            Session::set('user_name', $user['username']);
            Session::set('user_role', $user['role']);
            Session::set('last_activity', time());
            
            // Track in database active user sessions
            UserSession::create($user['uid'], session_id(), $ipAddress, $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');

            // Handle Remember Me
            if ($rememberMe) {
                $token = bin2hex(random_bytes(32));
                User::update($user['uid'], ['remember_token' => $token]);
                Session::setPersistentCookie('remember_token', $token, 30 * 24 * 60 * 60);
            }

            CSRF::rotate();
            ActivityLog::log($user['uid'], 'login_success', "Logged in successfully", $ipAddress);
            return true;
        }

        ActivityLog::log($user['uid'], 'login_failed', "Invalid password for user: $username", $ipAddress);
        return false;
    }

    /**
     * Verify remember-me cookie for auto-login.
     */
    public function autoLogin(): bool {
        if (Session::has('user_id')) {
            return true;
        }

        if (isset($_COOKIE['remember_token'])) {
            $token = $_COOKIE['remember_token'];
            $user = User::findByRememberToken($token);
            
            if ($user && $user['status'] === 'active') {
                if (\App\Models\UserTwoFactor::isRequiredForUser($user, $this->appConfig)) {
                    return false;
                }
                Session::regenerate(true);
                Session::set('user_id', $user['uid']);
                Session::set('user_name', $user['username']);
                Session::set('user_role', $user['role']);
                Session::set('last_activity', time());
                if (!empty($user['must_change_password'])) {
                    Session::set('must_change_password', 1);
                }
                
                // Track in database active user sessions
                UserSession::create($user['uid'], session_id(), \App\Helpers\Session::getClientIp(), $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');
                
                CSRF::rotate();
                ActivityLog::log($user['uid'], 'login_autologin', "Logged in automatically via remember-me cookie", \App\Helpers\Session::getClientIp());
                return true;
            }
        }
        return false;
    }

    /**
     * Log out current user and clear remember-me cookies/tokens.
     */
    public function logout(string $userId, string $ipAddress = '') {
        if ($userId !== '') {
            User::update($userId, ['remember_token' => null]);
            ActivityLog::log($userId, 'logout', "Logged out", $ipAddress);
            
            // Remove Guacamole grants as well as active tokens. Older ended tokens
            // may still exist and the public proxy cannot check the PHP session.
            try {
                $this->revokeAllUserAccess($userId);
            } catch (Exception $e) {
                error_log("Could not revoke all Guacamole permissions on logout for user $userId: " . $e->getMessage());
                try {
                    $this->terminateAllUserConnections($userId);
                } catch (Exception $cleanupError) {
                    error_log("Could not terminate remote sessions on logout for user $userId: " . $cleanupError->getMessage());
                }
            }
        }
        
        if (isset($_COOKIE['remember_token'])) {
            Session::setPersistentCookie('remember_token', '', -3600);
        }
        
        if ($userId !== '') {
            UserSession::terminate(session_id(), $userId);
        }
        
        Session::destroy();
    }

    /**
     * Terminate all active remote connections and invalidate their Guacamole tokens for a user.
     */
    public function terminateAllUserConnections(string $userId) {
        // 1. Find all active remote session logs for this user
        $db = Database::connect();
        $stmt = $db->prepare("SELECT session_id FROM session_logs WHERE user_uid = :user_uid AND ended_at IS NULL");
        $stmt->execute(['user_uid' => $userId]);
        $activeSessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Invalidate their tokens in Guacamole and mark sessions as ended locally
        foreach ($activeSessions as $session) {
            $token = $session['session_id'];
            $this->rdcService->invalidateToken($token);
            SessionLog::end($token);
        }

        // 3. Terminate active connection tunnels in Guacamole
        try {
            $activeConns = $this->rdcService->getActiveConnections();
            foreach ($activeConns as $activeId => $connInfo) {
                $gUsername = $connInfo['username'] ?? '';
                if (preg_match('/^appuser_(' . preg_quote($userId, '/') . ')_([a-zA-Z0-9]+)$/', $gUsername)) {
                    try {
                        $this->rdcService->terminateActiveConnection($activeId);
                    } catch (Exception $e) {
                        error_log("Failed to terminate connection tunnel $activeId: " . $e->getMessage());
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Failed to fetch/terminate active tunnels on logout for user $userId: " . $e->getMessage());
        }
    }

    /** Revoke a user's remote permission and end any existing tunnel for one connection. */
    public function revokeConnectionAccess(string $userId, string $connectionId, string $rdcConnectionId): void {
        if ($rdcConnectionId !== '') {
            $this->rdcService->revokeConnectionPermission("appuser_{$userId}_{$connectionId}", $rdcConnectionId);
        }

        $db = Database::connect();
        $stmt = $db->prepare('SELECT session_id FROM session_logs WHERE user_uid = :uid AND connection_rid = :rid AND ended_at IS NULL');
        $stmt->execute(['uid' => $userId, 'rid' => $connectionId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $token) {
            $this->rdcService->invalidateToken($token);
        }

        $username = "appuser_{$userId}_{$connectionId}";
        foreach ($this->rdcService->getActiveConnections() as $activeId => $details) {
            if (($details['username'] ?? '') === $username) {
                $this->rdcService->terminateActiveConnection($activeId);
            }
        }
        SessionLog::endByConnection($userId, $connectionId);
    }

    /** Remove every generated Guacamole permission before suspending or deleting a user. */
    public function revokeAllUserAccess(string $userId): void {
        foreach (Connection::all() as $connection) {
            if (!empty($connection['rdc_connection_id'])) {
                $this->rdcService->revokeConnectionPermission(
                    "appuser_{$userId}_{$connection['rid']}",
                    (string)$connection['rdc_connection_id']
                );
            }
        }
        $this->terminateAllUserConnections($userId);
    }

    /**
     * Launch connection and return the iframe remote url.
     */
    public function launchConnection(string $userId, string $connectionId, string $ipAddress): string {
        // 1. Verify User exists and has permissions
        $user = User::findByUid($userId);
        if (!$user || $user['status'] !== 'active' || !Connection::hasAccess($userId, $connectionId)) {
            throw new Exception("Access Denied: You do not have permission to access this remote connection.");
        }

        $connection = Connection::findByRid($connectionId);
        if (!$connection) {
            throw new Exception("Remote connection configuration not found.");
        }

        // Enforce maximum simultaneous connections limit
        SessionLog::syncLiveSessions();
        $activeCount = SessionLog::getActiveSessionsCountForUser($userId);
        
        // If there's an active session for the same connection, decrement by 1 (reconnect/refresh)
        $db = Database::connect();
        $stmt = $db->prepare("SELECT COUNT(*) FROM session_logs WHERE user_uid = :user_uid AND connection_rid = :connection_rid AND ended_at IS NULL");
        $stmt->execute(['user_uid' => $userId, 'connection_rid' => $connectionId]);
        $hasSameActive = (int)$stmt->fetchColumn() > 0;
        if ($hasSameActive) {
            $activeCount = max(0, $activeCount - 1);
        }

        $limit = isset($user['max_simultaneous_connections']) ? (int)$user['max_simultaneous_connections'] : 1;
        if ($activeCount >= $limit) {
            throw new Exception("You have reached the maximum limit of {$limit} simultaneous remote connections. Please close other active sessions first.");
        }

        // 2. Ensure Guacamole has this connection, then apply current RDP defaults
        // without blocking launch if the update fails.
        $rdcConnectionId = $connection['rdc_connection_id'] ?? '';
        if (empty($rdcConnectionId)) {
            $rdcConnectionId = $this->rdcService->createConnection($connection);
            Connection::update($connectionId, ['rdc_connection_id' => $rdcConnectionId]);
        } else {
            try {
                $this->rdcService->updateConnection($rdcConnectionId, $connection);
            } catch (Exception $e) {
                error_log("Launch could not refresh Guacamole connection {$rdcConnectionId}: " . $e->getMessage());
            }
        }

        // 3. Create a unique, isolated RDConnect User dynamic account
        $rdcUsername = "appuser_" . $userId . "_" . $connectionId;
        $rdcPassword = bin2hex(random_bytes(32));

        try {
            // Sync user in RDConnect
            $this->rdcService->createOrUpdateUser($rdcUsername, $rdcPassword);

            // Grant read permission for this connection
            $this->rdcService->grantConnectionPermission($rdcUsername, $rdcConnectionId);
        } catch (Exception $e) {
            // If the permission grant fails because the connection was deleted/missing on the remote Guacamole server,
            // we auto-recover by re-creating it on the fly and retrying.
            $errText = strtolower($e->getMessage());
            if (str_contains($errText, 'not found') || str_contains($errText, 'permission') || str_contains($errText, 'failed') || str_contains($errText, 'unauthorized')) {
                try {
                    $rdcConnectionId = $this->rdcService->createConnection($connection);
                    Connection::update($connectionId, ['rdc_connection_id' => $rdcConnectionId]);
                    
                    // Regenerate password with the new connection identifier
                    $rdcPassword = bin2hex(random_bytes(32));
                    $this->rdcService->createOrUpdateUser($rdcUsername, $rdcPassword);
                    
                    // Retry granting permission
                    $this->rdcService->grantConnectionPermission($rdcUsername, $rdcConnectionId);
                } catch (Exception $innerEx) {
                    throw new Exception("Connection is out-of-sync and auto-recovery failed: " . $innerEx->getMessage(), 0, $e);
                }
            } else {
                throw $e;
            }
        }

        // 4. Generate user specific API token for RDConnect Client
        $clientToken = $this->rdcService->getClientToken($rdcUsername, $rdcPassword);

        // 5. Audit log session startup
        SessionLog::start($userId, $connectionId, $clientToken, $ipAddress);
        ActivityLog::log($userId, 'session_launch', "Launched {$connection['protocol']} connection to {$connection['name']} ({$connection['host']})", $ipAddress);

        // 6. Return final iframe endpoint
        $rdcConfig = require dirname(__DIR__, 2) . '/config/rdconnect.php';
        $dataSource = $this->rdcService->getDataSource();
        
        if (!empty($rdcConfig['use_proxy'])) {
            $appConfig = require dirname(__DIR__, 2) . '/config/app.php';
            $baseUrl = rtrim((string)($appConfig['url'] ?? ''), '/');
            $basePath = parse_url($baseUrl, PHP_URL_PATH);
            $basePath = is_string($basePath) ? rtrim($basePath, '/') : '';
            // Path-only URL keeps the viewer on the same scheme as the page (avoids mixed content behind TLS proxies).
            $rdcUrl = ($basePath === '' ? '' : $basePath) . '/rdservice';
        } else {
            $rdcUrl = rtrim($rdcConfig['api_base_url'], '/');
        }
        
        $clientId = GuacamoleProxy::encodeClientIdentifier($rdcConnectionId, $dataSource);

        return sprintf(
            "%s/#/client/%s?token=%s",
            $rdcUrl,
            $clientId,
            urlencode($clientToken)
        );
    }

    /**
     * Terminate / Record session end.
     */
    public function endSession(string $clientToken) {
        SessionLog::end($clientToken);
    }

    /**
     * Synchronize a connection CRUD from our app DB to RDConnect DB.
     */
    public function syncConnection(string $connectionId) {
        $connection = Connection::findByRid($connectionId);
        if (!$connection) return;

        try {
            if (empty($connection['rdc_connection_id'])) {
                // Create
                $rdcId = $this->rdcService->createConnection($connection);
                Connection::update($connectionId, ['rdc_connection_id' => $rdcId]);
            } else {
                try {
                    // Update
                    $this->rdcService->updateConnection($connection['rdc_connection_id'], $connection);
                } catch (Exception $e) {
                    $errMsg = strtolower($e->getMessage());
                    // If the connection is not found on Guacamole (e.g. due to server replacement or DB reset),
                    // clear the stale ID, recreate the connection, and save the new ID
                    if (str_contains($errMsg, 'not found') || str_contains($errMsg, '404') || str_contains($errMsg, 'does not exist') || str_contains($errMsg, 'unauthorized') || str_contains($errMsg, 'permission')) {
                        Connection::update($connectionId, ['rdc_connection_id' => null]);
                        $rdcId = $this->rdcService->createConnection($connection);
                        Connection::update($connectionId, ['rdc_connection_id' => $rdcId]);
                    } else {
                        // Re-throw other network or API errors
                        throw $e;
                    }
                }
            }
        } catch (Exception $e) {
            error_log("RDConnect Sync Error for Connection ID $connectionId: " . $e->getMessage());
            // Re-throw to allow the calling controllers to capture and display the error
            throw $e;
        }
    }

    /**
     * Delete a connection locally and from RDConnect.
     */
    public function deleteConnection(string $connectionId) {
        $connection = Connection::findByRid($connectionId);
        if (!$connection) return;

        if (!empty($connection['rdc_connection_id'])) {
            try {
                $this->rdcService->deleteConnection($connection['rdc_connection_id']);
            } catch (Exception $e) {
                error_log("RDConnect Deletion Sync Error for Connection ID $connectionId: " . $e->getMessage());
            }
        }

        Connection::delete($connectionId);
    }
}
