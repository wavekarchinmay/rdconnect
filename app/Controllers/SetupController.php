<?php
// app/Controllers/SetupController.php

namespace App\Controllers;

use App\Helpers\Session;
use App\Helpers\Database;
use App\Helpers\DatabaseSchema;
use App\Helpers\GuacamoleProxy;
use App\Helpers\Backup;
use App\Helpers\AppKey;
use PDO;
use Exception;

class SetupController {

    /**
     * Render the views using the app's base configuration.
     *
     * @param string $name
     * @param array $data
     */
    private function view($name, $data = []) {
        extract($data);
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        require dirname(__DIR__, 2) . "/app/Views/{$name}.php";
    }

    private function failSetup(string $baseUrl, string $message, array $viewData = []): void {
        Session::flash('error', $message);
        if (!empty($viewData['showOverwritePrompt'])) {
            Session::set('setup_show_overwrite', 1);
        }
        if (\App\Helpers\Http::wantsJson() && empty($viewData['showCodeManual'])) {
            $payload = [
                'status' => 'error',
                'message' => $message,
                'redirect' => null,
            ];
            if (!empty($viewData['showOverwritePrompt'])) {
                $payload['reload'] = true;
                $payload['redirect'] = rtrim($baseUrl, '/') . '/setup';
            }
            \App\Helpers\Http::json($payload, 422);
        }
        $this->view('setup', array_merge(['baseUrl' => $baseUrl], $viewData));
    }

    private function requestHost(): string {
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (strpos($host, ':') !== false) {
            $host = explode(':', $host, 2)[0];
        }
        return $host !== '' ? $host : 'localhost';
    }

    private function updateAppSuperuser(string $username): void {
        $path = dirname(__DIR__, 2) . '/config/app.php';
        if (!is_file($path) || !is_writable($path)) {
            return;
        }
        $src = file_get_contents($path);
        if ($src === false) {
            return;
        }
        $repl = "'superuser' => '" . addcslashes($username, "'\\") . "'";
        $new = preg_replace("/'superuser'\\s*=>\\s*'[^']*'/", $repl, $src, 1);
        if (is_string($new) && $new !== $src) {
            file_put_contents($path, $new);
        }
    }

    /**
     * Display the setup wizard page.
     */
    public function show() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $showOverwrite = (bool)Session::get('setup_show_overwrite', false);
        if ($showOverwrite) {
            Session::remove('setup_show_overwrite');
        }
        $this->view('setup', [
            'baseUrl' => $config['url'],
            'showOverwritePrompt' => $showOverwrite
        ]);
    }

    /**
     * Handle the setup form submission.
     */
    public function save() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $baseUrl = $config['url'];

        // Retrieve post parameters
        $dbHost = trim($_POST['db_host'] ?? '127.0.0.1');
        $dbPort = trim($_POST['db_port'] ?? '3306');
        $dbName = trim($_POST['db_name'] ?? 'rdclient');
        $dbUser = trim($_POST['db_user'] ?? 'root');
        $dbPass = $_POST['db_pass'] ?? '';
        $database = \App\Helpers\Environment::database();
        if ($database) {
            $dbHost = $database['host'];
            $dbPort = $database['port'];
            $dbName = $database['dbname'];
            $dbUser = $database['username'];
            $dbPass = $database['password'];
        }
        $dbAction = $_POST['db_action'] ?? '';
        $appDomain = trim($_POST['app_domain'] ?? '');
        if ($appDomain === '') {
            $appDomain = $this->requestHost();
        }

        $guacSkip = isset($_POST['guac_skip']) && $_POST['guac_skip'] === '1';
        $guacamole = \App\Helpers\Environment::guacamole();
        $guacApiUrl = $guacamole['api_base_url'] ?? trim($_POST['guac_api_url'] ?? '');
        $guacApiUser = $guacamole['api_username'] ?? trim($_POST['guac_api_user'] ?? '');
        $guacApiPass = $guacamole['api_password'] ?? $_POST['guac_api_pass'] ?? '';
        if ($guacApiUrl === '') {
            $guacApiUrl = 'http://127.0.0.1:8080/guacamole';
        }

        $adminEmail = trim($_POST['admin_email'] ?? '');
        $adminPass = $_POST['admin_pass'] ?? '';
        $adminPassConfirm = $_POST['admin_pass_confirm'] ?? '';
        $defaultColorMode = $_POST['default_color_mode'] ?? 'dark';

        $hasBackup = isset($_POST['restore_backup']) && $_POST['restore_backup'] === '1';
        $backup = null;
        $backupKey = '';
        $backupSections = [];
        if ($hasBackup) {
            $backupFile = $_FILES['backup_file'] ?? [];
            if (($backupFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $this->failSetup($baseUrl, 'Please upload a backup file to restore.');
                return;
            }
            try {
                $backupKey = AppKey::parseInput((string)($_POST['backup_app_key'] ?? ''));
                $backup = Backup::parseFile((string)$backupFile['tmp_name']);
                Backup::verifyKey($backup, $backupKey);
                $envKey = \App\Helpers\Environment::key();
                if ($envKey !== null && !hash_equals($envKey, $backupKey)) {
                    throw new Exception('The backup key must match APP_KEY before restoring.');
                }
                $backupSections = Backup::normalizeSections($_POST['backup_sections'] ?? []);
                if (!$backupSections) {
                    throw new Exception('Select at least one backup section to restore.');
                }
            } catch (Exception $e) {
                $this->failSetup($baseUrl, $e->getMessage());
                return;
            }
        }
        $restoreUsers = $hasBackup && in_array('users', $backupSections, true);
        $restoreGuac = $hasBackup && in_array('guacamole', $backupSections, true);
        $restoreSecurity = $hasBackup && in_array('security', $backupSections, true);

        // 1. Basic validation
        if (!$restoreUsers) {
            if (empty($adminEmail) || empty($adminPass) || empty($adminPassConfirm)) {
                $this->failSetup($baseUrl, 'All administrator fields are required.');
                return;
            }
        }
        if ($adminEmail !== '' && !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $this->failSetup($baseUrl, 'Please provide a valid administrator email address.');
            return;
        }
        if ($adminPass !== '' || $adminPassConfirm !== '') {
            if ($adminPass !== $adminPassConfirm) {
                $this->failSetup($baseUrl, 'Administrator passwords do not match.');
                return;
            }
            $passwordError = \App\Helpers\Security::validatePassword($adminPass);
            if ($passwordError !== null) {
                $this->failSetup($baseUrl, $passwordError);
                return;
            }
        }
        if (!in_array($defaultColorMode, ['light', 'dark'], true)) {
            $this->failSetup($baseUrl, 'Choose a valid default color mode.');
            return;
        }

        $pdo = null;
        try {
            // 2. Database connection test (connect without DB name first)
            $dsnWithoutDb = "mysql:host={$dbHost};port={$dbPort};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            
            try {
                $pdo = new PDO($dsnWithoutDb, $dbUser, $dbPass, $options);
            } catch (Exception $e) {
                throw new Exception('Database connection failed. Check the database settings and permissions.');
            }

            // Check if target database exists
            $dbExists = false;
            $stmt = $pdo->query("SHOW DATABASES");
            while ($row = $stmt->fetchColumn()) {
                if (strtolower($row) === strtolower($dbName)) {
                    $dbExists = true;
                    break;
                }
            }

            $hasTables = false;
            if ($dbExists) {
                $pdo->exec("USE `" . str_replace("`", "``", $dbName) . "`");
                $stmt = $pdo->query("SHOW TABLES");
                $tables = $stmt->fetchAll();
                $hasTables = count($tables) > 0;
            }

            // 3. Handle Table Existence & Overwrite Warning
            if ($hasTables && !in_array($dbAction, ['use_existing', 'overwrite', 'merge'])) {
                $this->failSetup($baseUrl, 'The target database already contains tables. Please select how you want to proceed.', [
                    'showOverwritePrompt' => true
                ]);
                return;
            }

            // 4. Guacamole integration verification (if not skipped)
            if (!$guacSkip && GuacamoleProxy::parseApiBaseUrl($guacApiUrl) === null) {
                throw new Exception('Guacamole API URL is invalid.');
            }
            if (!$guacSkip) {
                // Verify Guacamole REST API via cURL
                $apiUrl = rtrim($guacApiUrl, '/') . '/api/tokens';
                $ch = curl_init();
                $postData = http_build_query([
                    'username' => $guacApiUser,
                    'password' => $guacApiPass
                ]);
                curl_setopt($ch, CURLOPT_URL, $apiUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/x-www-form-urlencoded'
                ]);
                curl_setopt($ch, CURLOPT_TIMEOUT, 8);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                if ($response === false) {
                    throw new Exception("Remote Terminal API verification failed: " . $curlError);
                }

                $decoded = json_decode($response, true);
                if ($httpCode !== 200 || !isset($decoded['authToken'])) {
                    $msg = $decoded['message'] ?? 'Invalid integration credentials or endpoint.';
                    throw new Exception("Remote Terminal API Authentication Failed: " . $msg);
                }
            }

            // 5. Generate Configuration Files & .htaccess contents
            $usePublicSubfolder = isset($_POST['use_public_subfolder']) ? (int)$_POST['use_public_subfolder'] : 1;

            // Build Database Configuration Code
            $canonicalHost = '';
            $allowedHosts = [];
            $appDomainHost = strtolower($appDomain);
            if (strpos($appDomainHost, ':') !== false) {
                $appDomainHost = explode(':', $appDomainHost, 2)[0];
            }
            if ($appDomainHost !== '' && preg_match('/^[A-Za-z0-9.-]+$/', $appDomainHost) && !filter_var($appDomainHost, FILTER_VALIDATE_IP)) {
                $canonicalHost = $appDomainHost;
                $allowedHosts[] = $appDomainHost;
            }

            $dbConfigData = [
                'host' => $dbHost,
                'port' => $dbPort,
                'dbname' => $dbName,
                'username' => $dbUser,
                'password' => $dbPass,
                'use_public_subfolder' => $usePublicSubfolder,
                'canonical_host' => $canonicalHost,
                'allowed_hosts' => $allowedHosts,
                'trusted_proxies' => [],
                'charset' => 'utf8mb4',
                'options' => [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ],
            ];
            $dbConfigData = \App\Helpers\Environment::forStorage($dbConfigData, 'database');
            $dbConfigData['requires_env_key'] = \App\Helpers\Environment::key() !== null;
            $generatedDatabase = "<?php\n// config/database.php\n\nreturn " . var_export($dbConfigData, true) . ";\n";

            // Build RDConnect Configuration Code
            $escGuacApiUrl = addcslashes($guacApiUrl, "'\\");
            $escGuacApiUser = addcslashes($guacApiUser, "'\\");
            $escGuacApiPass = addcslashes($guacApiPass, "'\\");
            $useProxyStr = $guacSkip ? 'false' : 'true';

            $generatedRdconnect = "<?php\n// config/rdconnect.php\n\n";
            $generatedRdconnect .= "return [\n";
            $generatedRdconnect .= "    'api_base_url' => '{$escGuacApiUrl}',\n";
            $generatedRdconnect .= "    'use_proxy' => {$useProxyStr},\n";
            if ($guacamole) {
                $generatedRdconnect .= "    'requires_env' => true,\n";
            } else {
                $generatedRdconnect .= "    'api_username' => '{$escGuacApiUser}',\n";
                $generatedRdconnect .= "    'api_password' => '{$escGuacApiPass}',\n";
            }
            $generatedRdconnect .= "    'defaults' => [\n";
            $generatedRdconnect .= "        'rdp' => [\n";
            $generatedRdconnect .= "            'port' => 3389,\n";
            $generatedRdconnect .= "            'ignore-cert' => 'true',\n";
            $generatedRdconnect .= "            'security' => 'any',\n";
            $generatedRdconnect .= "            'resize-method' => 'reconnect',\n";
            $generatedRdconnect .= "            'enable-wallpaper' => 'false',\n";
            $generatedRdconnect .= "            'enable-theming' => 'true',\n";
            $generatedRdconnect .= "            'enable-font-smoothing' => 'true',\n";
            $generatedRdconnect .= "            'enable-full-window-drag' => 'true',\n";
            $generatedRdconnect .= "            'enable-desktop-composition' => 'true',\n";
            $generatedRdconnect .= "            'enable-menu-animations' => 'true',\n";
            $generatedRdconnect .= "            'enable-drive' => 'false',\n";
            $generatedRdconnect .= "        ],\n";
            $generatedRdconnect .= "        'vnc' => [\n";
            $generatedRdconnect .= "            'port' => 5900,\n";
            $generatedRdconnect .= "        ],\n";
            $generatedRdconnect .= "        'ssh' => [\n";
            $generatedRdconnect .= "            'port' => 22,\n";
            $generatedRdconnect .= "        ]\n";
            $generatedRdconnect .= "    ]\n";
            $generatedRdconnect .= "];\n";

            // Build .htaccess Content
            $renderedHtaccess = GuacamoleProxy::renderHtaccess($guacApiUrl, !$guacSkip);
            $generatedHtaccess = $renderedHtaccess['root'] ?? '';
            $generatedPublicHtaccess = $renderedHtaccess['public'] ?? '';

            // 6. Check directory writability
            $configDir = dirname(__DIR__, 2) . '/config';
            $htaccessPath = dirname(__DIR__, 2) . '/.htaccess';
            $publicHtaccessPath = dirname(__DIR__, 2) . '/public/.htaccess';
            $databasePath = $configDir . '/database.php';
            $rdconnectPath = $configDir . '/rdconnect.php';
            $appPath = $configDir . '/app.php';

            $publicHtaccessWritable = is_writable($publicHtaccessPath) || !file_exists($publicHtaccessPath) || is_writable(dirname($publicHtaccessPath));
            $configWritable = is_writable($configDir) && (!file_exists($databasePath) || is_writable($databasePath)) && (!file_exists($rdconnectPath) || is_writable($rdconnectPath)) && (!file_exists($appPath) || is_writable($appPath));
            $htaccessWritable = (is_writable($htaccessPath) || !file_exists($htaccessPath) || is_writable(dirname($htaccessPath))) && $publicHtaccessWritable;

            if (!$configWritable || !$htaccessWritable) {
                $this->failSetup($baseUrl, 'The config directory or root/public .htaccess is not writable. Please perform the manual steps below.', [
                    'showOverwritePrompt' => ($dbAction !== ''),
                    'showCodeManual' => true,
                    'generatedDatabase' => $generatedDatabase,
                    'generatedRdconnect' => $generatedRdconnect,
                    'generatedHtaccess' => $generatedHtaccess,
                    'generatedPublicHtaccess' => $generatedPublicHtaccess
                ]);
                return;
            }

            // 7. Execute Database Migration (or skip if use_existing, or run merge)
            if ($hasTables && $dbAction === 'use_existing') {
                // Verify the 'users' table exists to make sure we can seed/update the admin
                $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
                $usersTableExists = count($stmt->fetchAll()) > 0;
                if (!$usersTableExists) {
                    throw new Exception("The 'users' table does not exist in the database. Please perform a fresh import or merge.");
                }
            } elseif ($hasTables && $dbAction === 'merge') {
                // Merge target database schema and run dynamic migrations
                DatabaseSchema::mergeSchema($pdo);
            } else {
                // Drop database if exists and overwrite is checked
                if ($dbExists && $dbAction === 'overwrite') {
                    try {
                        $pdo->exec("DROP DATABASE IF EXISTS `" . str_replace("`", "``", $dbName) . "`");
                        $dbExists = false;
                    } catch (\Exception $e) {
                        // Fallback: If DROP DATABASE privilege is denied, drop all tables inside the database instead
                        $pdo->exec("USE `" . str_replace("`", "``", $dbName) . "`");
                        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
                        
                        $stmt = $pdo->query("SHOW TABLES");
                        $tables = $stmt->fetchAll(\PDO::FETCH_COLUMN);
                        foreach ($tables as $table) {
                            $pdo->exec("DROP TABLE IF EXISTS `" . str_replace("`", "``", $table) . "`");
                        }
                        
                        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
                    }
                }

                // Create database if not exists
                if (!$dbExists) {
                    $pdo->exec("CREATE DATABASE `" . str_replace("`", "``", $dbName) . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                }

                // Switch to it
                $pdo->exec("USE `" . str_replace("`", "``", $dbName) . "`");

                // Run schema queries using PHP-based class
                DatabaseSchema::createTables($pdo);
                DatabaseSchema::addForeignKeys($pdo);
            }

            if ($hasBackup && $backup) {
                $importSections = $backupSections;
                Backup::import($backup, $importSections, $pdo, $backupKey, [
                    'api_base_url' => (!$guacSkip && trim((string)($_POST['guac_api_url'] ?? '')) !== '') ? $guacApiUrl : '',
                    'api_username' => $guacApiUser,
                    'api_password' => $guacApiPass,
                ]);
                if ($restoreUsers) {
                    $userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
                    if ($userCount === 0) {
                        throw new Exception('The backup did not contain user accounts. Provide superadmin credentials or include users in the backup.');
                    }
                }
            }

            // Fresh installs get an explicit default. Existing databases and restored
            // appearance settings keep their previously saved choice.
            $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES ('default_color_mode', :mode) ON DUPLICATE KEY UPDATE `key` = `key`");
            $stmt->execute(['mode' => $defaultColorMode]);

            // 8. Seed/Upsert Superadmin User safely
            $adminUsername = $_POST['admin_username'] ?? 'admin';
            $adminUsername = preg_replace('/[^a-zA-Z0-9_-]/', '', $adminUsername);
            if (empty($adminUsername)) {
                $adminUsername = 'admin';
            }
            if ($restoreUsers) {
                $fromBackup = Backup::firstAdminUsername($backup);
                if ($fromBackup !== '') {
                    $adminUsername = $fromBackup;
                }
            }

            $perms = [
                'priv_sync_connection' => 1,
                'priv_edit_connection' => 1,
                'priv_delete_connection' => 1,
                'priv_add_connection' => 1,
                'priv_manage_groups' => 1,
                'priv_view_session_history' => 1,
                'priv_disconnect_session' => 1,
                'priv_view_activity_logs' => 1,
                'priv_export_logs' => 1
            ];
            $adminPermissionsJson = json_encode($perms);

            if (!$restoreUsers || $adminPass !== '') {
                $checkStmt = $pdo->prepare("SELECT uid FROM users WHERE username = :username");
                $checkStmt->execute(['username' => $adminUsername]);
                $existingUid = $checkStmt->fetchColumn();

                if (!$existingUid) {
                    $checkStmt2 = $pdo->prepare("SELECT uid FROM users WHERE uid = 'adminusr'");
                    $checkStmt2->execute();
                    if ($checkStmt2->fetch()) {
                        $existingUid = 'adminusr';
                    }
                }

                if ($adminPass === '') {
                    throw new Exception('Administrator password is required.');
                }
                $adminHash = password_hash($adminPass, PASSWORD_DEFAULT);

                if ($existingUid) {
                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET username = :username,
                            email = :email,
                            password_hash = :password_hash,
                            role = 'admin',
                            status = 'active',
                            permissions = :permissions,
                            max_simultaneous_connections = 100,
                            allow_file_transfer = 1
                        WHERE uid = :uid
                    ");
                    $stmt->execute([
                        'username' => $adminUsername,
                        'email' => $adminEmail !== '' ? $adminEmail : 'admin@localhost',
                        'password_hash' => $adminHash,
                        'permissions' => $adminPermissionsJson,
                        'uid' => $existingUid
                    ]);
                } else {
                    $adminUid = 'adminusr';
                    $adminSecureId = bin2hex(random_bytes(16));
                    $stmt = $pdo->prepare("
                        INSERT INTO users (uid, secure_id, username, email, password_hash, role, status,
                            permissions, max_simultaneous_connections, allow_file_transfer)
                        VALUES (:uid, :secure_id, :username, :email, :password_hash, 'admin', 'active',
                            :permissions, 100, 1)
                    ");
                    $stmt->execute([
                        'uid' => $adminUid,
                        'secure_id' => $adminSecureId,
                        'username' => $adminUsername,
                        'email' => $adminEmail !== '' ? $adminEmail : 'admin@localhost',
                        'password_hash' => $adminHash,
                        'permissions' => $adminPermissionsJson
                    ]);
                }
            }

            if (!$restoreUsers && !$restoreSecurity) {
                $pdo->exec("DELETE FROM settings WHERE `key` = 'twofactor_global'");
                $pdo->exec("INSERT INTO settings (`key`, `value`) VALUES ('twofactor_global', '0')");
            }

            $pdo->exec("DELETE FROM settings WHERE `key` = 'app_domain'");
            $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES ('app_domain', :value)");
            $stmt->execute(['value' => $appDomain]);

            if (!$restoreSecurity) {
                $bruteforceDefaults = [
                    'bruteforce_enabled' => '1',
                    'bruteforce_max_attempts' => '5',
                    'bruteforce_lockout_duration' => '15',
                    'bruteforce_max_lockouts' => '3',
                    'bypass_2fa_whitelisted_ip' => '0'
                ];
                foreach ($bruteforceDefaults as $key => $val) {
                    $pdo->exec("DELETE FROM settings WHERE `key` = '{$key}'");
                    $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (:key, :value)");
                    $stmt->execute(['key' => $key, 'value' => $val]);
                }
            }

            // 9. Write the files
            if (file_put_contents($databasePath, $generatedDatabase) === false) {
                throw new Exception("Failed to write config/database.php");
            }
            @chmod($databasePath, 0640);
            if (!$restoreGuac) {
                if (file_put_contents($rdconnectPath, $generatedRdconnect) === false) {
                    throw new Exception("Failed to write config/rdconnect.php");
                }
                @chmod($rdconnectPath, 0640);
            }

            $this->updateAppSuperuser($adminUsername);

            $htaccessUrl = $guacApiUrl;
            $htaccessUseProxy = !$guacSkip;
            if ($restoreGuac && is_file($rdconnectPath)) {
                $writtenGuac = require $rdconnectPath;
                if (!empty($writtenGuac['api_base_url'])) {
                    $htaccessUrl = $writtenGuac['api_base_url'];
                }
                $htaccessUseProxy = !empty($writtenGuac['use_proxy']);
            }
            if (!GuacamoleProxy::writeHtaccess($htaccessUrl, $htaccessUseProxy)) {
                throw new Exception("Failed to write root or public .htaccess");
            }

            // 10. Success! Render setup complete view
            Session::flash('success', 'Setup completed successfully! Please login with your superadmin credentials.');
            if (\App\Helpers\Http::wantsJson()) {
                \App\Helpers\Http::redirect(rtrim($baseUrl, '/') . '/login');
            }
            $this->view('setup', [
                'baseUrl' => $baseUrl,
                'setupCompleted' => true
            ]);
            return;

        } catch (Exception $e) {
            $this->failSetup($baseUrl, $e->getMessage(), [
                'showOverwritePrompt' => (isset($hasTables) && $hasTables)
            ]);
            return;
        }
    }
}
