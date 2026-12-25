<?php
// app/controllers/DashboardController.php

namespace App\Controllers;

use App\Helpers\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;
use App\Models\Connection;
use App\Models\ConnectionGroup;
use App\Models\User;
use App\Models\SessionLog;
use App\Models\ActivityLog;
use App\Models\UserSession;
use App\Helpers\GuacamoleProxy;
use App\Helpers\AtomicFile;
use App\Services\RDConnectService;
use App\Services\RDConnectPanelManager;

class DashboardController {
    public function __construct() {
        AuthMiddleware::handle();
    }

    private function view(string $name, array $data = []) {
        extract($data);
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        require dirname(__DIR__, 2) . "/app/Views/{$name}.php";
    }

    public function index() {
        $userId = Session::get('user_id');
        $role = Session::get('user_role');

        $connections = Connection::getForUser($userId, $role);
        $groups = ConnectionGroup::all();

        // Clean up orphaned session logs
        SessionLog::cleanupExpiredSessions();

        // Statistics
        $stats = [
            'total_connections' => Connection::count(),
            'total_users' => User::count(),
            'active_sessions' => SessionLog::getActiveSessionsCount(),
            'user_connections_count' => count($connections),
            'user_active_sessions' => SessionLog::getActiveSessionsCountForUser($userId),
            'user_login_sessions_count' => count(UserSession::getForUser($userId))
        ];

        $this->view('dashboard', [
            'pageTitle' => 'Dashboard',
            'stats' => $stats,
            'connections' => $connections,
            'groups' => $groups,
            'role' => $role
        ]);
    }

    public function remoteDevices() {
        $userId = Session::get('user_id');
        $role = Session::get('user_role');

        // Clean up orphaned session logs & sync with live Guacamole sessions
        SessionLog::cleanupExpiredSessions();

        $connections = Connection::getForUser($userId, $role);
        $groups = ConnectionGroup::all();

        $this->view('remote-devices', [
            'pageTitle' => 'Remote Devices',
            'connections' => $connections,
            'groups' => $groups,
            'role' => $role
        ]);
    }

    public function activityLogs() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_view_activity_logs'])) {
            Session::flash('error', 'You are not authorized to view activity logs.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }
        
        $pag = \App\Helpers\Pagination::getLimitAndOffset('activity', 15);
        $total = ActivityLog::count();
        $logs = ActivityLog::paginate($pag['offset'], $pag['limit']);

        $this->view('logs/activity', [
            'pageTitle' => 'Audit Activity Logs',
            'logs' => $logs,
            'total' => $total,
            'limit' => $pag['limit'],
            'page' => $pag['page']
        ]);
    }

    public function sessionLogs() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_view_session_history'])) {
            Session::flash('error', 'You are not authorized to view Remote Desktop Session History.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        // Clean up orphaned session logs
        SessionLog::cleanupExpiredSessions();

        $pag = \App\Helpers\Pagination::getLimitAndOffset('sessions', 15);
        $total = SessionLog::count();
        $logs = SessionLog::paginate($pag['offset'], $pag['limit']);
        
        // Fetch live active sessions from RDConnect
        $liveSessions = [];
        try {
            $rdcService = new \App\Services\RDConnectService();
            $activeConns = $rdcService->getActiveConnections();
            
            foreach ($activeConns as $activeId => $connInfo) {
                $gUsername = $connInfo['username'] ?? '';
                if (preg_match('/^appuser_([a-zA-Z0-9]+)_([a-zA-Z0-9]+)$/', $gUsername, $matches)) {
                    $userId = $matches[1];
                    $connectionId = $matches[2];
                    
                    $user = \App\Models\User::findByUid($userId);
                    $conn = \App\Models\Connection::findByRid($connectionId);
                    
                    if ($user && $conn) {
                        $localIp = null;
                        try {
                            $db = \App\Helpers\Database::connect();
                            $stmt = $db->prepare("SELECT ip_address FROM session_logs WHERE user_uid = :user_uid AND connection_rid = :connection_rid AND ended_at IS NULL ORDER BY started_at DESC LIMIT 1");
                            $stmt->execute(['user_uid' => $userId, 'connection_rid' => $connectionId]);
                            $localIp = $stmt->fetchColumn();
                        } catch (\Exception $ex) {
                            // ignore
                        }

                        $liveSessions[] = [
                            'active_connection_id' => $activeId,
                            'username' => $user['username'],
                            'connection_name' => $conn['name'],
                            'protocol' => $conn['protocol'],
                            'session_id' => $activeId,
                            'started_at' => date('Y-m-d H:i:s', $connInfo['startDate'] / 1000),
                            'ip_address' => $localIp ?: ($connInfo['remoteHost'] ?? 'Unknown')
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            error_log("Failed to fetch live active connections: " . $e->getMessage());
            // Fallback to local DB active sessions
            $liveSessions = SessionLog::getActiveSessions();
        }
        
        $this->view('logs/sessions', [
            'pageTitle' => 'Remote Desktop Session History',
            'logs' => $logs,
            'activeSessions' => $liveSessions,
            'total' => $total,
            'limit' => $pag['limit'],
            'page' => $pag['page']
        ]);
    }

    public function toggleTheme() {
        $currentTheme = \App\Helpers\Theme::mode();
        $newTheme = ($currentTheme === 'dark') ? 'light' : 'dark';
        \App\Helpers\Theme::saveUserMode((string)Session::get('user_id'), $newTheme);

        // Respond with success JSON
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'theme' => $newTheme]);
        exit;
    }

    public function setThemeStyle() {
        $style = $_POST['style'] ?? 'indigo';
        if (in_array($style, ['indigo', 'emerald', 'amber'])) {
            Session::set('theme_style', $style);
        }

        // Respond with success JSON
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'style' => $style]);
        exit;
    }

    public function activeLoginSessions() {
        $userId = Session::get('user_id');
        $sessions = UserSession::getForUser($userId);
        
        $this->view('profile/sessions', [
            'pageTitle' => 'Active Login Sessions',
            'sessions' => $sessions,
            'currentSessionId' => session_id()
        ]);
    }

    public function terminateLoginSession() {
        $userId = Session::get('user_id');
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        
        $targetSessionId = $_POST['session_id'] ?? '';
        $action = $_POST['action'] ?? 'single';

        if ($action === 'others') {
            UserSession::terminateOthers(session_id(), $userId);
            Session::flash('success', 'All other login sessions have been terminated.');
        } elseif (!empty($targetSessionId)) {
            UserSession::terminate($targetSessionId, $userId);
            
            // If they terminated their own current session, log them out
            if ($targetSessionId === session_id()) {
                Session::destroy();
                \App\Helpers\Http::redirect($config['url'] . '/login');
                exit;
            }
            
            Session::flash('success', 'The specified login session was terminated.');
        }

        \App\Helpers\Http::redirect($config['url'] . '/profile/sessions');
        exit;
    }

    public function disconnectSession() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_disconnect_session'])) {
            Session::flash('error', 'You are not authorized to disconnect remote sessions.');
            \App\Helpers\Http::redirect($config['url'] . '/logs/session');
            exit;
        }
        
        $activeId = $_POST['active_connection_id'] ?? '';
        $csrfToken = $_POST['csrf_token'] ?? '';
        
        if (!\App\Helpers\CSRF::verify($csrfToken)) {
            Session::flash('error', 'CSRF verification failed.');
            \App\Helpers\Http::redirect($config['url'] . '/logs/session');
            exit;
        }

        if (empty($activeId)) {
            Session::flash('error', 'Invalid session identifier.');
            \App\Helpers\Http::redirect($config['url'] . '/logs/session');
            exit;
        }

        try {
            $rdcService = new \App\Services\RDConnectService();
            $activeConns = $rdcService->getActiveConnections();
            
            if (isset($activeConns[$activeId])) {
                $gUsername = $activeConns[$activeId]['username'] ?? '';
                if (preg_match('/^appuser_([a-zA-Z0-9]+)_([a-zA-Z0-9]+)$/', $gUsername, $matches)) {
                    $userId = $matches[1];
                    $connectionId = $matches[2];
                    
                    // Terminate in RDConnect API
                    $rdcService->terminateActiveConnection($activeId);
                    
                    // Terminate in local DB logs
                    SessionLog::endByConnection($userId, $connectionId);
                }
            } else {
                $rdcService->terminateActiveConnection($activeId);
            }

            Session::flash('success', 'Remote connection has been disconnected.');
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to disconnect session: ' . $e->getMessage());
        }

        \App\Helpers\Http::redirect($config['url'] . '/logs/session');
        exit;
    }

    public function disconnectAllSessions() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        if (Session::get('user_name') !== $superuser && (!$user || !$user['priv_disconnect_session'])) {
            Session::flash('error', 'You are not authorized to disconnect remote sessions.');
            \App\Helpers\Http::redirect($config['url'] . '/logs/session');
            exit;
        }
        
        $csrfToken = $_POST['csrf_token'] ?? '';
        
        if (!\App\Helpers\CSRF::verify($csrfToken)) {
            Session::flash('error', 'CSRF verification failed.');
            \App\Helpers\Http::redirect($config['url'] . '/logs/session');
            exit;
        }

        try {
            $rdcService = new \App\Services\RDConnectService();
            $activeConns = $rdcService->getActiveConnections();
            
            $count = 0;
            foreach ($activeConns as $activeId => $connInfo) {
                $rdcService->terminateActiveConnection($activeId);
                
                $gUsername = $connInfo['username'] ?? '';
                if (preg_match('/^appuser_([a-zA-Z0-9]+)_([a-zA-Z0-9]+)$/', $gUsername, $matches)) {
                    $userId = $matches[1];
                    $connectionId = $matches[2];
                    SessionLog::endByConnection($userId, $connectionId);
                }
                $count++;
            }

            Session::flash('success', "Disconnected $count active remote session(s).");
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to disconnect all sessions: ' . $e->getMessage());
        }

        \App\Helpers\Http::redirect($config['url'] . '/logs/session');
        exit;
    }

    public function exportLogsWizard() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        $isDefaultAdmin = (Session::get('user_name') === $superuser);
        $hasExportAccess = $isDefaultAdmin || !empty($user['priv_export_logs']);

        if (!$hasExportAccess) {
            Session::flash('error', 'You are not authorized to export logs.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        $hasActivityAccess = $isDefaultAdmin || !empty($user['priv_view_activity_logs']) || $hasExportAccess;
        $hasSessionsAccess = $isDefaultAdmin || !empty($user['priv_view_session_history']) || $hasExportAccess;

        $this->view('logs/export', [
            'pageTitle' => 'Export Logs',
            'hasActivityAccess' => $hasActivityAccess,
            'hasSessionsAccess' => $hasSessionsAccess,
            'role' => Session::get('user_role')
        ]);
    }

    public function exportLogsDownload() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';

        $user = User::findByUid(Session::get('user_id'));
        $isDefaultAdmin = (Session::get('user_name') === $superuser);
        $hasExportAccess = $isDefaultAdmin || !empty($user['priv_export_logs']);

        if (!$hasExportAccess) {
            Session::flash('error', 'You are not authorized to export logs.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        $hasActivityAccess = $isDefaultAdmin || !empty($user['priv_view_activity_logs']) || $hasExportAccess;
        $hasSessionsAccess = $isDefaultAdmin || !empty($user['priv_view_session_history']) || $hasExportAccess;

        // Validate CSRF
        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!\App\Helpers\CSRF::verify($csrfToken)) {
            Session::flash('error', 'CSRF verification failed.');
            \App\Helpers\Http::redirect($config['url'] . '/logs/export');
            exit;
        }

        $logType = $_POST['log_type'] ?? '';
        $format = $_POST['format'] ?? 'csv';
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';

        // Check format
        if ($format !== 'csv' && $format !== 'pdf') {
            Session::flash('error', 'Invalid export format.');
            \App\Helpers\Http::redirect($config['url'] . '/logs/export');
            exit;
        }

        // Restrict choices based on permissions
        if ($logType === 'login' || $logType === 'activity') {
            if (!$hasActivityAccess) {
                Session::flash('error', 'You are not authorized to export activity/login logs.');
                \App\Helpers\Http::redirect($config['url'] . '/logs/export');
                exit;
            }
        } elseif ($logType === 'session') {
            if (!$hasSessionsAccess) {
                Session::flash('error', 'You are not authorized to export session history.');
                \App\Helpers\Http::redirect($config['url'] . '/logs/export');
                exit;
            }
        } elseif ($logType === 'bruteforce') {
            // Checked globally via $hasExportAccess
        } elseif ($logType === 'all') {
            if (!$hasActivityAccess || !$hasSessionsAccess) {
                Session::flash('error', 'You must have both activity and session privileges to export all logs.');
                \App\Helpers\Http::redirect($config['url'] . '/logs/export');
                exit;
            }
        } else {
            Session::flash('error', 'Invalid log type selected.');
            \App\Helpers\Http::redirect($config['url'] . '/logs/export');
            exit;
        }

        $db = \App\Helpers\Database::connect();

        // Columns definition
        $loginCols = [
            'created_at' => ['label' => 'Timestamp', 'width' => 20],
            'username' => ['label' => 'User', 'width' => 15],
            'ip_address' => ['label' => 'IP Address', 'width' => 16],
            'action' => ['label' => 'Action', 'width' => 20],
            'details' => ['label' => 'Details', 'width' => 29]
        ];

        $sessionCols = [
            'started_at' => ['label' => 'Started At', 'width' => 20],
            'ended_at' => ['label' => 'Ended At', 'width' => 20],
            'username' => ['label' => 'User', 'width' => 15],
            'connection_name' => ['label' => 'Connection Name', 'width' => 20],
            'protocol' => ['label' => 'Protocol', 'width' => 10],
            'ip_address' => ['label' => 'IP Address', 'width' => 15]
        ];

        $activityCols = [
            'created_at' => ['label' => 'Timestamp', 'width' => 20],
            'username' => ['label' => 'User', 'width' => 15],
            'ip_address' => ['label' => 'IP Address', 'width' => 16],
            'action' => ['label' => 'Action', 'width' => 20],
            'details' => ['label' => 'Details', 'width' => 29]
        ];

        $bruteforceCols = [
            'created_at' => ['label' => 'Timestamp', 'width' => 25],
            'ip_address' => ['label' => 'IP Address', 'width' => 25],
            'username' => ['label' => 'Username Attempted', 'width' => 25],
            'type' => ['label' => 'Log / Rule Type', 'width' => 25]
        ];

        // Fetch logs data as requested
        $loginLogs = [];
        $sessionLogs = [];
        $activityLogs = [];

        if ($logType === 'login' || $logType === 'all') {
            $query = "SELECT a.created_at, u.username, a.ip_address, a.action, a.details 
                      FROM activity_logs a 
                      LEFT JOIN users u ON a.user_uid = u.uid 
                      WHERE (a.action LIKE 'login_%' OR a.action = 'logout')";
            $params = [];
            if (!empty($startDate)) {
                $query .= " AND a.created_at >= :start_date";
                $params['start_date'] = $startDate . ' 00:00:00';
            }
            if (!empty($endDate)) {
                $query .= " AND a.created_at <= :end_date";
                $params['end_date'] = $endDate . ' 23:59:59';
            }
            $query .= " ORDER BY a.created_at ASC";
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $loginLogs = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($loginLogs as &$row) {
                if (empty($row['username'])) {
                    $row['username'] = 'System / Anonymous';
                }
            }
        }

        if ($logType === 'session' || $logType === 'all') {
            $query = "SELECT s.started_at, s.ended_at, u.username, c.name AS connection_name, c.protocol, s.ip_address 
                      FROM session_logs s 
                      INNER JOIN users u ON s.user_uid = u.uid 
                      INNER JOIN remote_connections c ON s.connection_rid = c.rid 
                      WHERE 1=1";
            $params = [];
            if (!empty($startDate)) {
                $query .= " AND s.started_at >= :start_date";
                $params['start_date'] = $startDate . ' 00:00:00';
            }
            if (!empty($endDate)) {
                $query .= " AND s.started_at <= :end_date";
                $params['end_date'] = $endDate . ' 23:59:59';
            }
            $query .= " ORDER BY s.started_at ASC";
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $sessionLogs = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        if ($logType === 'activity' || $logType === 'all') {
            $query = "SELECT a.created_at, u.username, a.ip_address, a.action, a.details 
                      FROM activity_logs a 
                      LEFT JOIN users u ON a.user_uid = u.uid 
                      WHERE 1=1";
            $params = [];
            if (!empty($startDate)) {
                $query .= " AND a.created_at >= :start_date";
                $params['start_date'] = $startDate . ' 00:00:00';
            }
            if (!empty($endDate)) {
                $query .= " AND a.created_at <= :end_date";
                $params['end_date'] = $endDate . ' 23:59:59';
            }
            $query .= " ORDER BY a.created_at ASC";
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $activityLogs = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($activityLogs as &$row) {
                if (empty($row['username'])) {
                    $row['username'] = 'System / Anonymous';
                }
            }
        }

        $bruteforceLogs = [];
        if ($logType === 'bruteforce' || $logType === 'all') {
            $query = "SELECT created_at, ip_address, username, type FROM bruteforce WHERE 1=1";
            $params = [];
            if (!empty($startDate)) {
                $query .= " AND created_at >= :start_date";
                $params['start_date'] = $startDate . ' 00:00:00';
            }
            if (!empty($endDate)) {
                $query .= " AND created_at <= :end_date";
                $params['end_date'] = $endDate . ' 23:59:59';
            }
            $query .= " ORDER BY created_at ASC";
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $bruteforceLogs = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($bruteforceLogs as &$row) {
                if (empty($row['username'])) {
                    $row['username'] = 'N/A';
                }
                if (empty($row['ip_address'])) {
                    $row['ip_address'] = 'N/A';
                }
                $row['type'] = ucwords(str_replace('_', ' ', $row['type']));
            }
        }

        if ($logType === 'all') {
            $zipFilename = 'logs_export_' . date('Ymd_His') . '.zip';
            $zipFilePath = dirname(__DIR__, 2) . '/storage/logs/' . $zipFilename;

            $zip = new \ZipArchive();
            if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                Session::flash('error', 'Failed to create ZIP file.');
                \App\Helpers\Http::redirect($config['url'] . '/logs/export');
                exit;
            }

            $tempFiles = [];

            // Add Login Logs
            $loginFile = dirname(__DIR__, 2) . '/storage/logs/login_logs_' . date('Ymd_His');
            if ($format === 'csv') {
                $loginFile .= '.csv';
                $this->writeCsvFile($loginFile, $loginCols, $loginLogs);
                $zip->addFile($loginFile, 'login_logs.csv');
            } else {
                $loginFile .= '.pdf';
                $this->writePdfFile($loginFile, 'Login Logs Report', $loginCols, $loginLogs);
                $zip->addFile($loginFile, 'login_logs.pdf');
            }
            $tempFiles[] = $loginFile;

            // Add Session Logs
            $sessionFile = dirname(__DIR__, 2) . '/storage/logs/session_logs_' . date('Ymd_His');
            if ($format === 'csv') {
                $sessionFile .= '.csv';
                $this->writeCsvFile($sessionFile, $sessionCols, $sessionLogs);
                $zip->addFile($sessionFile, 'session_logs.csv');
            } else {
                $sessionFile .= '.pdf';
                $this->writePdfFile($sessionFile, 'Session History Logs Report', $sessionCols, $sessionLogs);
                $zip->addFile($sessionFile, 'session_logs.pdf');
            }
            $tempFiles[] = $sessionFile;

            // Add Activity Logs
            $activityFile = dirname(__DIR__, 2) . '/storage/logs/activity_logs_' . date('Ymd_His');
            if ($format === 'csv') {
                $activityFile .= '.csv';
                $this->writeCsvFile($activityFile, $activityCols, $activityLogs);
                $zip->addFile($activityFile, 'activity_logs.csv');
            } else {
                $activityFile .= '.pdf';
                $this->writePdfFile($activityFile, 'System Activity Logs Report', $activityCols, $activityLogs);
                $zip->addFile($activityFile, 'activity_logs.pdf');
            }
            $tempFiles[] = $activityFile;

            // Add Brute Force Logs
            $bruteforceFile = dirname(__DIR__, 2) . '/storage/logs/bruteforce_logs_' . date('Ymd_His');
            if ($format === 'csv') {
                $bruteforceFile .= '.csv';
                $this->writeCsvFile($bruteforceFile, $bruteforceCols, $bruteforceLogs);
                $zip->addFile($bruteforceFile, 'bruteforce_logs.csv');
            } else {
                $bruteforceFile .= '.pdf';
                $this->writePdfFile($bruteforceFile, 'Brute Force & IP Rules Report', $bruteforceCols, $bruteforceLogs);
                $zip->addFile($bruteforceFile, 'bruteforce_logs.pdf');
            }
            $tempFiles[] = $bruteforceFile;

            $zip->close();

            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
            header('Content-Length: ' . filesize($zipFilePath));
            header('Pragma: no-cache');
            header('Expires: 0');
            readfile($zipFilePath);

            // Cleanup temp files
            foreach ($tempFiles as $f) {
                @unlink($f);
            }
            @unlink($zipFilePath);
            exit;
        }

        // Single file export
        $exportName = $logType . '_logs_' . date('Ymd_His');
        if ($logType === 'login') {
            $cols = $loginCols;
            $data = $loginLogs;
            $title = 'Login Logs Report';
        } elseif ($logType === 'session') {
            $cols = $sessionCols;
            $data = $sessionLogs;
            $title = 'Session History Logs Report';
        } elseif ($logType === 'bruteforce') {
            $cols = $bruteforceCols;
            $data = $bruteforceLogs;
            $title = 'Brute Force & Security Logs Report';
        } else {
            $cols = $activityCols;
            $data = $activityLogs;
            $title = 'System Activity Logs Report';
        }

        if ($format === 'csv') {
            $this->streamCsvDownload($exportName . '.csv', $cols, $data);
        } else {
            $this->streamPdfDownload($exportName . '.pdf', $title, $cols, $data);
        }
    }

    private function writeCsvFile(string $filePath, array $columns, array $rows) {
        $output = fopen($filePath, 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        $headers = [];
        foreach ($columns as $meta) {
            $headers[] = $meta['label'];
        }
        fputcsv($output, $headers);
        
        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $field => $meta) {
                $line[] = $row[$field] ?? '';
            }
            fputcsv($output, $line);
        }
        fclose($output);
    }

    private function writePdfFile(string $filePath, string $title, array $columns, array $rows) {
        $pdf = new \App\Helpers\SimplePDF();
        $pdfContent = $pdf->generate($title, $columns, $rows);
        file_put_contents($filePath, $pdfContent);
    }

    private function streamCsvDownload(string $filename, array $columns, array $rows) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        $headers = [];
        foreach ($columns as $meta) {
            $headers[] = $meta['label'];
        }
        fputcsv($output, $headers);
        
        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $field => $meta) {
                $line[] = $row[$field] ?? '';
            }
            fputcsv($output, $line);
        }
        
        fclose($output);
        exit;
    }

    private function streamPdfDownload(string $filename, string $title, array $columns, array $rows) {
        $pdf = new \App\Helpers\SimplePDF();
        $pdfContent = $pdf->generate($title, $columns, $rows);
        
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdfContent));
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo $pdfContent;
        exit;
    }
    public function showSecuritySettings() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';
        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the superadmin is authorized to manage security settings.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        // Get current brute force settings
        $settings = [
            'enabled' => \App\Models\Setting::get('bruteforce_enabled', '1'),
            'max_attempts' => \App\Models\Setting::get('bruteforce_max_attempts', '5'),
            'lockout_duration' => \App\Models\Setting::get('bruteforce_lockout_duration', '15'),
            'max_lockouts' => \App\Models\Setting::get('bruteforce_max_lockouts', '3'),
            'bypass_2fa' => \App\Models\Setting::get('bypass_2fa_whitelisted_ip', '0')
        ];
        $currentIp = \App\Helpers\Session::getClientIp();
        $currentIpWhitelisted = \App\Models\BruteForce::isWhitelisted($currentIp);

        // Fetch IP rules (whitelists and blacklists) with pagination
        $pag = \App\Helpers\Pagination::getLimitAndOffset('iprules', 10);
        $search = trim($_GET['search'] ?? '');
        
        $totalRules = \App\Models\BruteForce::getRulesCount($search);
        $rules = \App\Models\BruteForce::getRulesPaginated($pag['offset'], $pag['limit'], $search);

        // Fetch active failed attempts list
        $activeAttempts = \App\Models\BruteForce::getActiveAttempts(
            (int)$settings['lockout_duration']
        );

        // Count how many are actually locked out (failed_count >= max_attempts)
        $lockoutCount = 0;
        foreach ($activeAttempts as $attempt) {
            if ($attempt['failed_count'] >= (int)$settings['max_attempts']) {
                $lockoutCount++;
            }
        }

        $this->view('settings/security', [
            'pageTitle' => 'Login Security',
            'settings' => $settings,
            'currentIp' => $currentIp,
            'currentIpWhitelisted' => $currentIpWhitelisted,
            'rules' => $rules,
            'totalRules' => $totalRules,
            'limit' => $pag['limit'],
            'page' => $pag['page'],
            'search' => $search,
            'activeAttempts' => $activeAttempts,
            'lockoutCount' => $lockoutCount
        ]);
    }

    public function saveSecuritySettings() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';
        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the superadmin is authorized to manage security settings.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        $enabled = isset($_POST['enabled']) ? '1' : '0';
        $maxAttempts = isset($_POST['max_attempts']) ? (int)$_POST['max_attempts'] : 5;
        $lockoutDuration = isset($_POST['lockout_duration']) ? (int)$_POST['lockout_duration'] : 15;
        $maxLockouts = isset($_POST['max_lockouts']) ? (int)$_POST['max_lockouts'] : 3;
        $bypass2Fa = isset($_POST['bypass_2fa']) ? '1' : '0';

        if ($maxAttempts < 1 || $lockoutDuration < 1 || $maxLockouts < 1) {
            Session::flash('error', 'All settings values must be positive integers.');
            \App\Helpers\Http::redirect($config['url'] . '/settings/security');
            exit;
        }

        \App\Models\Setting::set('bruteforce_enabled', $enabled);
        \App\Models\Setting::set('bruteforce_max_attempts', (string)$maxAttempts);
        \App\Models\Setting::set('bruteforce_lockout_duration', (string)$lockoutDuration);
        \App\Models\Setting::set('bruteforce_max_lockouts', (string)$maxLockouts);
        \App\Models\Setting::set('bypass_2fa_whitelisted_ip', $bypass2Fa);

        \App\Models\ActivityLog::log(
            Session::get('user_id'),
            'security_settings_updated',
            "Login security configuration updated.",
            \App\Helpers\Session::getClientIp()
        );

        Session::flash('success', 'Security settings saved successfully.');
        \App\Helpers\Http::redirect($config['url'] . '/settings/security');
        exit;
    }

    public function addIpRule() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';
        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the superadmin is authorized to manage security settings.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        $ip = trim($_POST['ip_address'] ?? '');
        $type = $_POST['type'] ?? 'whitelist';

        if (empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
            Session::flash('error', 'Please provide a valid IP address.');
            \App\Helpers\Http::redirect($config['url'] . '/settings/security');
            exit;
        }

        if (!in_array($type, ['whitelist', 'blacklist'])) {
            $type = 'whitelist';
        }

        if ($type === 'whitelist') {
            \App\Models\BruteForce::addWhitelist($ip);
        } else {
            \App\Models\BruteForce::addBlacklist($ip);
        }

        \App\Models\ActivityLog::log(
            Session::get('user_id'),
            'ip_rule_added',
            "Added IP address {$ip} to {$type}.",
            \App\Helpers\Session::getClientIp()
        );

        Session::flash('success', "IP address {$ip} successfully added to {$type}.");
        \App\Helpers\Http::redirect($config['url'] . '/settings/security');
        exit;
    }

    public function deleteIpRule() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';
        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the superadmin is authorized to manage security settings.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $ip = trim($_POST['ip_address'] ?? '');
        $type = $_POST['type'] ?? 'whitelist';

        if ($id > 0) {
            \App\Models\BruteForce::deleteRuleById($id);
            
            \App\Models\ActivityLog::log(
                Session::get('user_id'),
                'ip_rule_deleted',
                "Removed IP rule for {$ip} from {$type}.",
                \App\Helpers\Session::getClientIp()
            );

            Session::flash('success', "IP rule for {$ip} removed successfully.");
        } else {
            Session::flash('error', 'Invalid rule identification.');
        }

        \App\Helpers\Http::redirect($config['url'] . '/settings/security');
        exit;
    }

    public function clearLockout() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';
        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the superadmin is authorized to manage security settings.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        $ip = trim($_POST['ip_address'] ?? '');
        $username = trim($_POST['username'] ?? '');

        if (empty($ip) && empty($username)) {
            Session::flash('error', 'Must specify IP address or Username to unlock.');
            \App\Helpers\Http::redirect($config['url'] . '/settings/security');
            exit;
        }

        \App\Models\BruteForce::clearLockoutByKeys($ip, $username);
        if ($username !== '') {
            \App\Models\BruteForce::clearLockouts($username);
        }

        $target = $username !== '' ? "user {$username}" : "IP {$ip}";
        \App\Models\ActivityLog::log(
            Session::get('user_id'),
            'lockout_cleared',
            "Unlocked login access for {$target}.",
            \App\Helpers\Session::getClientIp()
        );

        Session::flash('success', "Successfully unlocked access for {$target}.");
        \App\Helpers\Http::redirect($config['url'] . '/settings/security');
        exit;
    }

    public function showGuacamoleSettings() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';
        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the superadmin is authorized to manage Guacamole settings.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        $guacConfig = \App\Helpers\Environment::load('rdconnect');
        unset($guacConfig['api_username'], $guacConfig['api_password']);

        $this->view('settings/guacamole', [
            'pageTitle' => 'Guacamole Settings',
            'guacConfig' => $guacConfig
        ]);
    }

    public function saveGuacamoleSettings() {
        AdminMiddleware::handle();
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $superuser = $config['superuser'] ?? 'admin';
        if (Session::get('user_name') !== $superuser) {
            Session::flash('error', 'Only the superadmin is authorized to manage Guacamole settings.');
            \App\Helpers\Http::redirect($config['url'] . '/dashboard');
            exit;
        }

        $rdConfigPath = dirname(__DIR__, 2) . '/config/rdconnect.php';
        $existingConfig = \App\Helpers\Environment::load('rdconnect');

        // Preserve username and password (sensitive settings)
        $apiUsername = $existingConfig['api_username'] ?? '';
        $apiPassword = $existingConfig['api_password'] ?? '';
        if (!is_string($apiUsername) || $apiUsername === '' || !is_string($apiPassword) || $apiPassword === '') {
            Session::flash('error', 'Guacamole admin credentials are missing from .env or config/rdconnect.php. Restore them before saving settings.');
            \App\Helpers\Http::redirect($config['url'] . '/settings/guacamole');
            exit;
        }

        // Extract settings from POST
        $apiBaseUrl = \App\Helpers\Environment::guacamole()['api_base_url'] ?? trim($_POST['api_base_url'] ?? 'http://127.0.0.1:8080/guacamole');
        if (GuacamoleProxy::parseApiBaseUrl($apiBaseUrl) === null) {
            Session::flash('error', 'Guacamole API URL is invalid. Use http(s)://host[:port]/path with no credentials or special characters.');
            \App\Helpers\Http::redirect($config['url'] . '/settings/guacamole');
            exit;
        }
        $useProxy = isset($_POST['use_proxy']) && $_POST['use_proxy'] === '1';

        // RDP Settings
        $rdpPort = isset($_POST['rdp_port']) ? (int)$_POST['rdp_port'] : 3389;
        if ($rdpPort < 1 || $rdpPort > 65535) {
            $rdpPort = 3389;
        }
        $rdpIgnoreCert = isset($_POST['rdp_ignore_cert']) && $_POST['rdp_ignore_cert'] === '1' ? 'true' : 'false';
        $rdpSecurity = trim($_POST['rdp_security'] ?? 'any');
        if (!in_array($rdpSecurity, ['any', 'nla', 'nla-ext', 'tls', 'vmconnect', 'rdp'], true)) {
            $rdpSecurity = 'any';
        }
        $rdpResizeMethod = trim($_POST['rdp_resize_method'] ?? 'reconnect');
        if (!in_array($rdpResizeMethod, ['reconnect', 'display-update', ''], true)) {
            $rdpResizeMethod = 'reconnect';
        }
        $rdpEnableWallpaper = isset($_POST['rdp_enable_wallpaper']) && $_POST['rdp_enable_wallpaper'] === '1' ? 'true' : 'false';
        $rdpEnableTheming = isset($_POST['rdp_enable_theming']) && $_POST['rdp_enable_theming'] === '1' ? 'true' : 'false';
        $rdpEnableFontSmoothing = isset($_POST['rdp_enable_font_smoothing']) && $_POST['rdp_enable_font_smoothing'] === '1' ? 'true' : 'false';
        $rdpEnableFullWindowDrag = isset($_POST['rdp_enable_full_window_drag']) && $_POST['rdp_enable_full_window_drag'] === '1' ? 'true' : 'false';
        $rdpEnableDesktopComposition = isset($_POST['rdp_enable_desktop_composition']) && $_POST['rdp_enable_desktop_composition'] === '1' ? 'true' : 'false';
        $rdpEnableMenuAnimations = isset($_POST['rdp_enable_menu_animations']) && $_POST['rdp_enable_menu_animations'] === '1' ? 'true' : 'false';
        $rdpEnableDrive = isset($_POST['rdp_enable_drive']) && $_POST['rdp_enable_drive'] === '1' ? 'true' : 'false';
        $rdpDrivePath = trim($_POST['rdp_drive_path'] ?? '');
        $rdpCreateDrivePath = isset($_POST['rdp_create_drive_path']) && $_POST['rdp_create_drive_path'] === '1' ? 'true' : 'false';
        if ($rdpEnableDrive === 'true' && !\App\Helpers\Security::validateDrivePath($rdpDrivePath)) {
            Session::flash('error', 'Drive path must be under /var/lib/guacamole/drives when RDP drive redirection is enabled.');
            \App\Helpers\Http::redirect($config['url'] . '/settings/guacamole');
            exit;
        }

        $rdpColorDepth = isset($_POST['rdp_color_depth']) ? (int)$_POST['rdp_color_depth'] : 16;
        if (!in_array($rdpColorDepth, [8, 16, 24, 32], true)) {
            $rdpColorDepth = 16;
        }
        $rdpForceLossless = isset($_POST['rdp_force_lossless']) && $_POST['rdp_force_lossless'] === '1' ? 'true' : 'false';
        $rdpDisableBitmapCaching = isset($_POST['rdp_disable_bitmap_caching']) && $_POST['rdp_disable_bitmap_caching'] === '1' ? 'true' : 'false';
        $rdpDisableOffscreenCaching = isset($_POST['rdp_disable_offscreen_caching']) && $_POST['rdp_disable_offscreen_caching'] === '1' ? 'true' : 'false';
        $rdpDisableGlyphCaching = isset($_POST['rdp_disable_glyph_caching']) && $_POST['rdp_disable_glyph_caching'] === '1' ? 'true' : 'false';

        // VNC Settings
        $vncPort = isset($_POST['vnc_port']) ? (int)$_POST['vnc_port'] : 5900;
        if ($vncPort < 1 || $vncPort > 65535) {
            $vncPort = 5900;
        }
        $vncReadOnly = isset($_POST['vnc_read_only']) && $_POST['vnc_read_only'] === '1' ? 'true' : 'false';
        $vncColorDepth = isset($_POST['vnc_color_depth']) ? (int)$_POST['vnc_color_depth'] : 16;
        if (!in_array($vncColorDepth, [8, 16, 24, 32], true)) {
            $vncColorDepth = 16;
        }

        // SSH Settings
        $sshPort = isset($_POST['ssh_port']) ? (int)$_POST['ssh_port'] : 22;
        if ($sshPort < 1 || $sshPort > 65535) {
            $sshPort = 22;
        }
        $sshColorScheme = GuacamoleProxy::normalizeColorScheme(trim($_POST['ssh_color_scheme'] ?? 'gray-black'));
        $sshFontName = trim($_POST['ssh_font_name'] ?? 'monospace');
        if ($sshFontName === '') {
            $sshFontName = 'monospace';
        }
        $sshFontSize = isset($_POST['ssh_font_size']) ? (int)$_POST['ssh_font_size'] : 12;
        if ($sshFontSize < 6 || $sshFontSize > 72) {
            $sshFontSize = 12;
        }
        $sshBackspace = isset($_POST['ssh_backspace']) ? (int)$_POST['ssh_backspace'] : 127;
        if (!in_array($sshBackspace, [8, 127], true)) {
            $sshBackspace = 127;
        }
        $sshTerminalType = trim($_POST['ssh_terminal_type'] ?? 'xterm');
        if ($sshTerminalType === '') {
            $sshTerminalType = 'xterm';
        }

        $rdpDefaults = [
            'port' => (string)$rdpPort,
            'ignore-cert' => $rdpIgnoreCert,
            'security' => $rdpSecurity,
            'enable-wallpaper' => $rdpEnableWallpaper,
            'enable-theming' => $rdpEnableTheming,
            'enable-font-smoothing' => $rdpEnableFontSmoothing,
            'enable-full-window-drag' => $rdpEnableFullWindowDrag,
            'enable-desktop-composition' => $rdpEnableDesktopComposition,
            'enable-menu-animations' => $rdpEnableMenuAnimations,
            'enable-drive' => $rdpEnableDrive,
            'color-depth' => (string)$rdpColorDepth,
            'force-lossless' => $rdpForceLossless,
            'disable-bitmap-caching' => $rdpDisableBitmapCaching,
            'disable-offscreen-caching' => $rdpDisableOffscreenCaching,
            'disable-glyph-caching' => $rdpDisableGlyphCaching,
        ];
        if ($rdpResizeMethod !== '') {
            $rdpDefaults['resize-method'] = $rdpResizeMethod;
        }
        if ($rdpEnableDrive === 'true') {
            $rdpDefaults['drive-path'] = $rdpDrivePath;
            $rdpDefaults['create-drive-path'] = $rdpCreateDrivePath;
        }

        $newConfig = [
            'api_base_url' => $apiBaseUrl,
            'use_proxy' => $useProxy,
            'api_username' => $apiUsername,
            'api_password' => $apiPassword,
            'ssl_verify' => array_key_exists('ssl_verify', $existingConfig) ? (bool)$existingConfig['ssl_verify'] : true,
            'defaults' => [
                'rdp' => $rdpDefaults,
                'vnc' => [
                    'port' => (string)$vncPort,
                    'read-only' => $vncReadOnly,
                    'color-depth' => (string)$vncColorDepth,
                ],
                'ssh' => [
                    'port' => (string)$sshPort,
                    'color-scheme' => $sshColorScheme,
                    'font-name' => $sshFontName,
                    'font-size' => (string)$sshFontSize,
                    'backspace' => (string)$sshBackspace,
                    'terminal-type' => $sshTerminalType,
                ]
            ]
        ];

        $generatedCode = "<?php\n// config/rdconnect.php\n\nreturn " . var_export(\App\Helpers\Environment::forStorage($newConfig, 'rdconnect'), true) . ";\n";

        $oldConfigCode = is_file($rdConfigPath) ? file_get_contents($rdConfigPath) : null;
        if (is_file($rdConfigPath) && $oldConfigCode === false) {
            Session::flash('error', 'Failed to read the existing Guacamole configuration.');
            \App\Helpers\Http::redirect($config['url'] . '/settings/guacamole');
            exit;
        }
        if (!AtomicFile::write($rdConfigPath, $generatedCode, 0640)) {
            Session::flash('error', 'Failed to save settings. Please check directory write permissions for config/rdconnect.php.');
            \App\Helpers\Http::redirect($config['url'] . '/settings/guacamole');
            exit;
        }

        if (!GuacamoleProxy::writeHtaccess($apiBaseUrl, $useProxy)) {
            $restored = is_string($oldConfigCode) && AtomicFile::write($rdConfigPath, $oldConfigCode, 0640);
            error_log('Failed to update Guacamole proxy rules.' . ($restored ? ' Previous settings restored.' : ' Config restoration failed.'));
            Session::flash('error', 'Proxy rules could not be updated. ' . ($restored ? 'Previous settings were restored.' : 'Check config/rdconnect.php and both .htaccess files before continuing.'));
            \App\Helpers\Http::redirect($config['url'] . '/settings/guacamole');
            exit;
        }

        $apiTestError = '';
        try {
            $rdcService = new RDConnectService($newConfig);
            $rdcService->loginAdmin();
        } catch (\Exception $testEx) {
            $apiTestError = $testEx->getMessage();
        }

        \App\Models\ActivityLog::log(
            Session::get('user_id'),
            'guacamole_settings_updated',
            "Guacamole connection default settings updated.",
            \App\Helpers\Session::getClientIp()
        );

        $syncFailed = [];
        if ($apiTestError === '') {
            try {
                $connections = \App\Models\Connection::all();
                $manager = new RDConnectPanelManager(new RDConnectService($newConfig));
                foreach ($connections as $conn) {
                    try {
                        $manager->syncConnection($conn['rid']);
                    } catch (\Exception $syncEx) {
                        $syncFailed[] = ($conn['name'] ?? $conn['rid']) . ': ' . $syncEx->getMessage();
                        error_log("Failed to sync connection {$conn['rid']} during settings update: " . $syncEx->getMessage());
                    }
                }
            } catch (\Exception $e) {
                error_log("Failed to bulk sync connections after settings update: " . $e->getMessage());
                $syncFailed[] = $e->getMessage();
            }
        }

        $messages = ['Guacamole settings saved.'];
        if ($apiTestError !== '') {
            $messages[] = 'Guacamole API test failed: ' . $apiTestError;
            $messages[] = 'Existing connections were not synced.';
        } else {
            $messages[] = 'Guacamole API login succeeded.';
        }
        if (!empty($syncFailed)) {
            $messages[] = 'Guacamole did not update these connections (RDP will keep old settings until this succeeds): ' . implode('; ', array_slice($syncFailed, 0, 5));
        } elseif ($apiTestError === '') {
            $messages[] = 'Defaults were applied to all connections.';
        }
        if ($apiTestError !== '' || !empty($syncFailed)) {
            Session::flash('error', implode(' ', $messages));
        } else {
            Session::flash('success', implode(' ', $messages));
        }
        \App\Helpers\Http::redirect($config['url'] . '/settings/guacamole');
        exit;
    }
}
