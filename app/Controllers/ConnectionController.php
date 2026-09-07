<?php
// app/controllers/ConnectionController.php

namespace App\Controllers;

use App\Helpers\Session;
use App\Helpers\CSRF;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;
use App\Models\Connection;
use App\Models\ConnectionGroup;
use App\Models\User;
use App\Models\ActivityLog;
use App\Services\RDConnectPanelManager;
use Exception;
use PDO;

class ConnectionController {
    private $manager;

    public function __construct() {
        AuthMiddleware::handle();
        $this->manager = new RDConnectPanelManager();
    }

    private function view(string $name, array $data = []) {
        extract($data);
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        require dirname(__DIR__, 2) . "/app/Views/{$name}.php";
    }

    private function protocolPorts(): array {
        $rdConfigPath = dirname(__DIR__, 2) . '/config/rdconnect.php';
        $rd = file_exists($rdConfigPath) ? require $rdConfigPath : [];
        return [
            'rdp' => (int)($rd['defaults']['rdp']['port'] ?? 3389),
            'vnc' => (int)($rd['defaults']['vnc']['port'] ?? 5900),
            'ssh' => (int)($rd['defaults']['ssh']['port'] ?? 22),
        ];
    }

    public function index() {
        AdminMiddleware::handle();
        $pag = \App\Helpers\Pagination::getLimitAndOffset('connections', 15);
        $total = Connection::count();
        $connections = Connection::paginate($pag['offset'], $pag['limit']);

        $this->view('connections/index', [
            'pageTitle' => 'Manage Connections',
            'connections' => $connections,
            'total' => $total,
            'limit' => $pag['limit'],
            'page' => $pag['page']
        ]);
    }

    public function create() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_add_connection'])) {
            Session::flash('error', 'You are not authorized to add connections.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $groups = ConnectionGroup::all();
        $users = User::all();
        $this->view('connections/create', [
            'pageTitle' => 'Add Connection',
            'groups' => $groups,
            'users' => $users,
            'protocolPorts' => $this->protocolPorts()
        ]);
    }

    public function store() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_add_connection'])) {
            Session::flash('error', 'You are not authorized to add connections.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $data = [
            'group_gid' => $_POST['group_gid'] ?? null,
            'name' => trim($_POST['name'] ?? ''),
            'protocol' => \App\Helpers\Security::protocol($_POST['protocol'] ?? ''),
            'host' => trim($_POST['host'] ?? ''),
            'port' => trim($_POST['port'] ?? ''),
            'username' => trim($_POST['username'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'allow_sharing' => isset($_POST['allow_sharing']) ? 1 : 0,
            'sftp_enable' => isset($_POST['sftp_enable']) ? 1 : 0,
            'sftp_host' => trim($_POST['sftp_host'] ?? ''),
            'sftp_port' => !empty($_POST['sftp_port']) ? (int)$_POST['sftp_port'] : 22,
            'sftp_username' => trim($_POST['sftp_username'] ?? ''),
            'sftp_password' => $_POST['sftp_password'] ?? '',
            'sftp_directory' => trim($_POST['sftp_directory'] ?? '')
        ];

        if (Session::get('user_name') === $superuser) {
            $data['enabled'] = isset($_POST['enabled']) ? 1 : 0;
        } else {
            $data['enabled'] = 1;
        }

        // Basic Validation
        if (empty($data['name']) || empty($data['protocol']) || empty($data['host']) || empty($data['port'])) {
            Session::flash('error', 'All connection parameters (Name, Protocol, Host, Port) are required. Protocol must be RDP, VNC, or SSH.');
            \App\Helpers\Http::redirect($config['url'] . '/connections/add');
            exit;
        }
        if (!\App\Helpers\Security::validateHostname($data['host'])) {
            Session::flash('error', 'Host must be a valid hostname or IP address.');
            \App\Helpers\Http::redirect($config['url'] . '/connections/add');
            exit;
        }

        try {
            // Create in database
            $connectionRid = Connection::create($data);
            
            // Sync user permissions
            $permittedUsers = $_POST['users'] ?? [];
            Connection::syncPermissions($connectionRid, $permittedUsers);

            // Provision dynamically in RDConnect
            $syncSuccess = true;
            $syncError = '';
            try {
                $this->manager->syncConnection($connectionRid);
            } catch (Exception $e) {
                $syncSuccess = false;
                $syncError = $e->getMessage();
            }

            ActivityLog::log(
                Session::get('user_id'), 
                'connection_create', 
                "Created {$data['protocol']} connection: {$data['name']}", 
                \App\Helpers\Session::getClientIp()
            );

            if ($syncSuccess) {
                Session::flash('success', 'Connection created and provisioned in Guacamole.');
            } else {
                Session::flash('warning', 'Connection created locally, but remote sync failed: ' . $syncError);
            }
            \App\Helpers\Http::redirect($config['url'] . '/connections');
        } catch (Exception $e) {
            Session::flash('error', 'Error creating connection: ' . $e->getMessage());
            \App\Helpers\Http::redirect($config['url'] . '/connections/add');
        }
        exit;
    }

    public function edit() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_edit_connection'])) {
            Session::flash('error', 'You are not authorized to edit connections.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }
        
        $rid = $_GET['id'] ?? '';
        $connection = Connection::findByRid($rid);

        if (!$connection) {
            Session::flash('error', 'Connection not found.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $rid = $connection['rid'];

        $groups = ConnectionGroup::all();
        $users = User::all();
        $assignedUsers = Connection::getPermissions($rid);

        $this->view('connections/edit', [
            'pageTitle' => 'Edit Connection',
            'connection' => $connection,
            'groups' => $groups,
            'users' => $users,
            'assignedUsers' => $assignedUsers,
            'protocolPorts' => $this->protocolPorts()
        ]);
    }

    public function update() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_edit_connection'])) {
            Session::flash('error', 'You are not authorized to edit connections.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $rid = $_POST['id'] ?? $_GET['id'] ?? '';
        $connection = Connection::findByRid($rid);

        if (!$connection) {
            Session::flash('error', 'Connection not found.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $rid = $connection['rid'];
        $secureId = $connection['secure_id'];
        $protocol = \App\Helpers\Security::protocol($_POST['protocol'] ?? '');
        $host = trim($_POST['host'] ?? '');
        $data = [
            'group_gid' => $_POST['group_gid'] ?? null,
            'name' => trim($_POST['name'] ?? ''),
            'protocol' => $protocol,
            'host' => $host,
            'port' => trim($_POST['port'] ?? ''),
            'username' => trim($_POST['username'] ?? ''),
            'allow_sharing' => isset($_POST['allow_sharing']) ? 1 : 0,
            'sftp_enable' => isset($_POST['sftp_enable']) ? 1 : 0,
            'sftp_host' => trim($_POST['sftp_host'] ?? ''),
            'sftp_port' => !empty($_POST['sftp_port']) ? (int)$_POST['sftp_port'] : 22,
            'sftp_username' => trim($_POST['sftp_username'] ?? ''),
            'sftp_directory' => trim($_POST['sftp_directory'] ?? '')
        ];

        if (Session::get('user_name') === $superuser) {
            $data['enabled'] = isset($_POST['enabled']) ? 1 : 0;
        }

        // If a new password is typed, update it, or clear it if requested
        if (!empty($_POST['password'])) {
            $data['password'] = $_POST['password'];
        } elseif (isset($_POST['clear_password']) && $_POST['clear_password'] === '1') {
            $data['password'] = '';
        }

        // If a new SFTP password is typed, update it, or clear it if requested
        if (!empty($_POST['sftp_password'])) {
            $data['sftp_password'] = $_POST['sftp_password'];
        } elseif (isset($_POST['clear_sftp_password']) && $_POST['clear_sftp_password'] === '1') {
            $data['sftp_password'] = '';
        }

        if (empty($data['name']) || empty($data['protocol']) || empty($data['host']) || empty($data['port'])) {
            Session::flash('error', 'All connection parameters are required. Protocol must be RDP, VNC, or SSH.');
            \App\Helpers\Http::redirect($config['url'] . "/connections/edit/{$rid}");
            exit;
        }
        if (!\App\Helpers\Security::validateHostname($data['host'])) {
            Session::flash('error', 'Host must be a valid hostname or IP address.');
            \App\Helpers\Http::redirect($config['url'] . "/connections/edit/{$rid}");
            exit;
        }

        try {
            Connection::update($rid, $data);
            
            // Sync user permissions
            $permittedUsers = $_POST['users'] ?? [];
            Connection::syncPermissions($rid, $permittedUsers);

            // Terminate active sessions for users whose access has been revoked or connection is disabled
            try {
                $rdcService = new \App\Services\RDConnectService();
                $activeConns = $rdcService->getActiveConnections();
                
                foreach ($activeConns as $activeId => $connInfo) {
                    $gUsername = $connInfo['username'] ?? '';
                    if (preg_match('/^appuser_([a-zA-Z0-9]+)_([a-zA-Z0-9]+)$/', $gUsername, $matches)) {
                        $userUid = $matches[1];
                        $connectionRid = $matches[2];

                        // If the connection matches the one being edited
                        if ($connectionRid === $rid) {
                            $isEnabled = isset($data['enabled']) ? $data['enabled'] : (isset($connection['enabled']) ? $connection['enabled'] : 1);
                            // Check if user is still permitted and connection is enabled
                            $isPermitted = in_array($userUid, $permittedUsers) && ($isEnabled != 0);
                            
                            if (!$isPermitted) {
                                // Double check if the user is an admin (admins always have access)
                                $u = User::findByUid($userUid);
                                if ($u && $u['role'] === 'admin') {
                                    continue;
                                }

                                // Revoked! Terminate connection in Guacamole and DB logs
                                $rdcService->terminateActiveConnection($activeId);
                                \App\Models\SessionLog::endByConnection($userUid, $connectionRid);
                            }
                        }
                    }
                }
            } catch (Exception $ex) {
                error_log("Failed to terminate revoked user active sessions: " . $ex->getMessage());
            }

            // Sync modification to RDConnect REST API
            $syncSuccess = true;
            $syncError = '';
            try {
                $this->manager->syncConnection($rid);
            } catch (Exception $e) {
                $syncSuccess = false;
                $syncError = $e->getMessage();
            }

            ActivityLog::log(
                Session::get('user_id'), 
                'connection_update', 
                "Updated connection: {$data['name']}", 
                \App\Helpers\Session::getClientIp()
            );

            if ($syncSuccess) {
                Session::flash('success', 'Connection details updated and synced.');
            } else {
                Session::flash('warning', 'Connection details updated locally, but remote sync failed: ' . $syncError);
            }
            \App\Helpers\Http::redirect($config['url'] . '/connections');
        } catch (Exception $e) {
            Session::flash('error', 'Error updating connection: ' . $e->getMessage());
            \App\Helpers\Http::redirect($config['url'] . "/connections/edit/{$rid}");
        }
        exit;
    }

    public function destroy() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_delete_connection'])) {
            Session::flash('error', 'You are not authorized to delete connections.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }
        
        $rid = $_POST['id'] ?? $_GET['id'] ?? '';
        $connection = Connection::findByRid($rid);

        if (!$connection) {
            Session::flash('error', 'Connection not found.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $rid = $connection['rid'];
        
        try {
            // manager deletes connection in RDConnect and removes database connection/permissions record
            $this->manager->deleteConnection($rid);

            ActivityLog::log(
                Session::get('user_id'), 
                'connection_delete', 
                "Deleted connection RID: $rid", 
                \App\Helpers\Session::getClientIp()
            );

            Session::flash('success', 'Connection deleted successfully.');
        } catch (Exception $e) {
            Session::flash('error', 'Error deleting connection: ' . $e->getMessage());
        }
        
        \App\Helpers\Http::redirect($config['url'] . '/connections');
        exit;
    }

    /**
     * Toggles a connection's enabled/disabled status.
     */
    public function toggle() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the default admin user is authorized to toggle connection status.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }
        
        $rid = $_POST['id'] ?? $_GET['id'] ?? '';
        $connection = Connection::findByRid($rid);

        if (!$connection) {
            Session::flash('error', 'Connection not found.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $newStatus = $connection['enabled'] ? 0 : 1;
        
        try {
            Connection::update($rid, ['enabled' => $newStatus]);

            // If we disabled the connection, terminate active sessions for non-admin users
            if ($newStatus === 0) {
                try {
                    $rdcService = new \App\Services\RDConnectService();
                    $activeConns = $rdcService->getActiveConnections();
                    
                    foreach ($activeConns as $activeId => $connInfo) {
                        $gUsername = $connInfo['username'] ?? '';
                        if (preg_match('/^appuser_([a-zA-Z0-9]+)_([a-zA-Z0-9]+)$/', $gUsername, $matches)) {
                            $userUid = $matches[1];
                            $connectionRid = $matches[2];

                            if ($connectionRid === $rid) {
                                $u = User::findByUid($userUid);
                                if ($u && $u['role'] === 'admin') {
                                    continue;
                                }

                                // Revoked! Terminate connection in Guacamole and DB logs
                                $rdcService->terminateActiveConnection($activeId);
                                \App\Models\SessionLog::endByConnection($userUid, $connectionRid);
                            }
                        }
                    }
                } catch (Exception $ex) {
                    error_log("Failed to terminate disabled connection active sessions: " . $ex->getMessage());
                }
            }

            ActivityLog::log(
                Session::get('user_id'), 
                'connection_toggle', 
                "Toggled connection: {$connection['name']} to " . ($newStatus ? 'Enabled' : 'Disabled'), 
                \App\Helpers\Session::getClientIp()
            );

            Session::flash('success', 'Connection status updated.');
        } catch (Exception $e) {
            Session::flash('error', 'Error toggling connection: ' . $e->getMessage());
        }

        \App\Helpers\Http::redirect($config['url'] . '/connections');
        exit;
    }

    /**
     * Authenticates connection and generates client view URL.
     */
    public function launch() {
        $rid = $_GET['id'] ?? '';
        $connection = Connection::findByRid($rid);

        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        if (!$connection) {
            Session::flash('error', 'Connection not found.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        // Check if connection is disabled and current user is not default 'admin'
        if (isset($connection['enabled']) && $connection['enabled'] == 0) {
            if (Session::get('user_name') !== $superuser) {
                Session::flash('error', 'This connection is currently disabled.');
                \App\Helpers\Http::redirect($config['url'] . '/dashboard');
                exit;
            }
        }

        $rid = $connection['rid'];
        $userId = Session::get('user_id');
        $ip = \App\Helpers\Session::getClientIp();

        $user = User::findByUid($userId);
        $allowFileTransfer = $user ? (int)$user['allow_file_transfer'] : 1;
        if (Session::get('user_name') === $superuser) {
            $allowFileTransfer = 1;
        }

        try {
            $iframeUrl = $this->manager->launchConnection($userId, $rid, $ip);
            
            // Render the embedded HTML client page carrying this iframe URL
            $this->view('viewer', [
                'pageTitle' => 'Remote Session - ' . $connection['name'],
                'iframeUrl' => $iframeUrl,
                'connection' => $connection,
                'allowFileTransfer' => $allowFileTransfer
            ]);
        } catch (Exception $e) {
            Session::flash('error', 'Unable to launch remote session: ' . $e->getMessage());
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }
    }

    public function viewer() {
        $this->launch();
    }

    /**
     * List all connection groups.
     */
    public function groups() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_manage_groups'])) {
            Session::flash('error', 'You are not authorized to manage connection groups.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $pag = \App\Helpers\Pagination::getLimitAndOffset('groups', 15);
        $total = ConnectionGroup::count();
        $groups = ConnectionGroup::paginate($pag['offset'], $pag['limit']);
        
        // Fetch connection counts per group
        $db = \App\Helpers\Database::connect();
        $stmt = $db->query("SELECT group_gid, COUNT(*) as cnt FROM remote_connections GROUP BY group_gid");
        $counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

        $this->view('connections/groups', [
            'pageTitle' => 'Manage Groups',
            'groups' => $groups,
            'counts' => $counts,
            'total' => $total,
            'limit' => $pag['limit'],
            'page' => $pag['page']
        ]);
    }

    /**
     * Creates a new connection group.
     */
    public function storeGroup() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_manage_groups'])) {
            Session::flash('error', 'You are not authorized to manage connection groups.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($name)) {
            Session::flash('error', 'Group Name is required.');
            \App\Helpers\Http::redirect($config['url'] . '/connections/groups');
            exit;
        }

        try {
            ConnectionGroup::create($name, $description);

            ActivityLog::log(
                Session::get('user_id'), 
                'group_create', 
                "Created connection group: $name", 
                \App\Helpers\Session::getClientIp()
            );

            Session::flash('success', 'Connection group created.');
        } catch (Exception $e) {
            Session::flash('error', 'Error creating group: ' . $e->getMessage());
        }

        \App\Helpers\Http::redirect($config['url'] . '/connections/groups');
        exit;
    }

    /**
     * Updates an existing connection group.
     */
    public function updateGroup() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_manage_groups'])) {
            Session::flash('error', 'You are not authorized to manage connection groups.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $gid = $_POST['gid'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($gid) || empty($name)) {
            Session::flash('error', 'Group GID and Name are required.');
            \App\Helpers\Http::redirect($config['url'] . '/connections/groups');
            exit;
        }

        try {
            ConnectionGroup::update($gid, $name, $description);

            ActivityLog::log(
                Session::get('user_id'), 
                'group_update', 
                "Updated connection group: $name ($gid)", 
                \App\Helpers\Session::getClientIp()
            );

            Session::flash('success', 'Connection group updated.');
        } catch (Exception $e) {
            Session::flash('error', 'Error updating group: ' . $e->getMessage());
        }

        \App\Helpers\Http::redirect($config['url'] . '/connections/groups');
        exit;
    }

    /**
     * Deletes a connection group.
     */
    public function destroyGroup() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_manage_groups'])) {
            Session::flash('error', 'You are not authorized to manage connection groups.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $gid = $_POST['id'] ?? $_GET['id'] ?? '';
        $group = ConnectionGroup::findByGid($gid);

        if (!$group) {
            Session::flash('error', 'Group not found.');
            \App\Helpers\Http::redirect($config['url'] . '/connections/groups');
            exit;
        }

        try {
            ConnectionGroup::delete($gid);

            ActivityLog::log(
                Session::get('user_id'), 
                'group_delete', 
                "Deleted connection group: {$group['name']} ($gid)", 
                \App\Helpers\Session::getClientIp()
            );

            Session::flash('success', 'Connection group deleted successfully.');
        } catch (Exception $e) {
            Session::flash('error', 'Error deleting group: ' . $e->getMessage());
        }

        \App\Helpers\Http::redirect($config['url'] . '/connections/groups');
        exit;
    }

    /**
     * Synchronizes connection profiles from Guacamole/RDConnect server.
     */
    public function syncFromGuacamole() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_sync_connection'])) {
            Session::flash('error', 'You are not authorized to sync connections.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        try {
            $rdcService = new \App\Services\RDConnectService();
            $remoteConns = $rdcService->getConnections();

            // Find default admin user to grant access permissions by default
            $adminUser = User::findByUsername($superuser);
            $adminUid = $adminUser ? $adminUser['uid'] : null;

            $insertedCount = 0;
            $updatedCount = 0;

            foreach ($remoteConns as $rdcId => $conn) {
                // Check if connection already exists locally by rdc_connection_id
                $localConn = Connection::findByRdcConnectionId($rdcId);

                $protocol = $conn['protocol'] ?? 'rdp';
                $host = $conn['parameters']['hostname'] ?? '127.0.0.1';
                $port = isset($conn['parameters']['port']) ? (int)$conn['parameters']['port'] : null;
                if (!$port) {
                    $ports = ['rdp' => 3389, 'vnc' => 5900, 'ssh' => 22];
                    $port = $ports[$protocol] ?? 3389;
                }

                $connData = [
                    'group_gid' => null,
                    'name' => $conn['name'] ?? 'Guacamole Connection',
                    'protocol' => $protocol,
                    'host' => $host,
                    'port' => $port,
                    'rdc_connection_id' => $rdcId,
                    'allow_sharing' => 0
                ];

                // Sync username if present in remote parameters, otherwise keep local (if existing)
                if (!empty($conn['parameters']['username'])) {
                    $connData['username'] = $conn['parameters']['username'];
                } else if (!$localConn) {
                    $connData['username'] = null;
                }

                // Sync password if present in remote parameters, otherwise keep local (if existing)
                if (!empty($conn['parameters']['password'])) {
                    $connData['password'] = $conn['parameters']['password'];
                } else if (!$localConn) {
                    $connData['password'] = null;
                }

                if ($localConn) {
                    // Update existing connection locally
                    Connection::update($localConn['rid'], $connData);
                    $rid = $localConn['rid'];
                    $updatedCount++;
                } else {
                    // Create new connection locally
                    $rid = Connection::create($connData);
                    $insertedCount++;
                }

                // By default allow user admin
                if ($adminUid) {
                    $existingPermissions = Connection::getPermissions($rid);
                    if (!in_array($adminUid, $existingPermissions)) {
                        $existingPermissions[] = $adminUid;
                        Connection::syncPermissions($rid, $existingPermissions);
                    }
                }
            }

            ActivityLog::log(
                Session::get('user_id'), 
                'connection_sync', 
                "Synchronized remote connections. Added: $insertedCount, Updated: $updatedCount", 
                \App\Helpers\Session::getClientIp()
            );

            Session::flash('success', "Connection synchronization complete! Added $insertedCount new connections and updated $updatedCount existing ones.");

        } catch (Exception $e) {
            Session::flash('error', 'Synchronization failed: ' . $e->getMessage());
        }

        \App\Helpers\Http::redirect($config['url'] . '/connections');
        if (PHP_SAPI !== 'cli') {
            exit;
        }
    }

    /**
     * Manually syncs/provisions a single connection profile in remote Guacamole.
     */
    public function syncOne() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_sync_connection'])) {
            Session::flash('error', 'You are not authorized to sync connections.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        $rid = $_POST['id'] ?? $_GET['id'] ?? '';
        $connection = Connection::findByRid($rid);

        if (!$connection) {
            Session::flash('error', 'Connection profile not found.');
            \App\Helpers\Http::redirect($config['url'] . '/connections');
            exit;
        }

        try {
            // Provision or re-provision dynamically in RDConnect
            $this->manager->syncConnection($rid);
            
            // Re-fetch to see if we got the rdc_connection_id successfully
            $updatedConn = Connection::findByRid($rid);
            if (!empty($updatedConn['rdc_connection_id'])) {
                Session::flash('success', "Successfully synced connection: {$connection['name']} with the remote panel.");
            } else {
                throw new Exception("Local database synced, but remote Guacamole ID is empty.");
            }
        } catch (Exception $e) {
            Session::flash('error', "Synchronization failed for {$connection['name']}: " . $e->getMessage());
        }

        \App\Helpers\Http::redirect($config['url'] . '/connections');
        exit;
    }

    /**
     * Checks if the connection is currently active in Guacamole.
     */
    public function status() {
        header('Content-Type: application/json');
        
        $rid = $_GET['id'] ?? '';
        $userId = Session::get('user_id');
        
        if (empty($rid) || empty($userId)) {
            echo json_encode(['status' => 'disconnected', 'error' => 'Invalid parameters']);
            exit;
        }

        // Check if user still has permissions to access this connection
        if (!Connection::hasAccess($userId, $rid)) {
            echo json_encode(['status' => 'revoked']);
            exit;
        }

        try {
            $rdcService = new \App\Services\RDConnectService();
            $activeConns = $rdcService->getActiveConnections();
            
            $targetUsername = "appuser_{$userId}_{$rid}";
            $isActive = false;

            foreach ($activeConns as $activeId => $connInfo) {
                $gUsername = $connInfo['username'] ?? '';
                if ($gUsername === $targetUsername) {
                    $isActive = true;
                    break;
                }
            }

            if ($isActive) {
                echo json_encode(['status' => 'active']);
            } else {
                echo json_encode(['status' => 'disconnected']);
            }
        } catch (Exception $e) {
            error_log('Connection status check failed: ' . $e->getMessage());
            echo json_encode(['status' => 'unknown']);
        }
        exit;
    }
}
