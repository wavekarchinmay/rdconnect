<?php
// app/Controllers/SetupController.php

namespace App\Controllers;

use App\Helpers\Session;
use App\Helpers\Database;
use App\Helpers\DatabaseSchema;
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

    /**
     * Display the setup wizard page.
     */
    public function show() {
        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $this->view('setup', [
            'baseUrl' => $config['url'],
            'showOverwritePrompt' => false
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
        $dbAction = $_POST['db_action'] ?? '';
        $appDomain = trim($_POST['app_domain'] ?? 'rdconnect.com');

        $guacSkip = isset($_POST['guac_skip']) && $_POST['guac_skip'] === '1';
        $guacApiUrl = trim($_POST['guac_api_url'] ?? 'http://192.168.2.111:8080/guacamole');
        $guacApiUser = trim($_POST['guac_api_user'] ?? 'guacadmin');
        $guacApiPass = $_POST['guac_api_pass'] ?? 'guacadmin';

        $adminEmail = trim($_POST['admin_email'] ?? '');
        $adminPass = $_POST['admin_pass'] ?? '';
        $adminPassConfirm = $_POST['admin_pass_confirm'] ?? '';

        // 1. Basic validation
        if (empty($adminEmail) || empty($adminPass) || empty($adminPassConfirm)) {
            Session::flash('error', 'All administrator fields are required.');
            $this->view('setup', ['baseUrl' => $baseUrl]);
            return;
        }

        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Please provide a valid administrator email address.');
            $this->view('setup', ['baseUrl' => $baseUrl]);
            return;
        }

        if ($adminPass !== $adminPassConfirm) {
            Session::flash('error', 'Administrator passwords do not match.');
            $this->view('setup', ['baseUrl' => $baseUrl]);
            return;
        }

        if (strlen($adminPass) < 6) {
            Session::flash('error', 'Administrator password must be at least 6 characters long.');
            $this->view('setup', ['baseUrl' => $baseUrl]);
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
                throw new Exception("Application database connection failed: " . $e->getMessage());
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
                Session::flash('error', 'The target database already contains tables. Please select how you want to proceed.');
                $this->view('setup', [
                    'baseUrl' => $baseUrl,
                    'showOverwritePrompt' => true
                ]);
                return;
            }

            // 4. Guacamole integration verification (if not skipped)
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
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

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
            $dbConfigData = [
                'host' => $dbHost,
                'port' => $dbPort,
                'dbname' => $dbName,
                'username' => $dbUser,
                'password' => $dbPass,
                'use_public_subfolder' => $usePublicSubfolder,
                'charset' => 'utf8mb4',
                'options' => [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ],
            ];
            $generatedDatabase = "<?php\n// config/database.php\n\nreturn " . var_export($dbConfigData, true) . ";\n";

            // Build RDConnect Configuration Code
            $escGuacApiUrl = addcslashes($guacApiUrl, "'\\");
            $escGuacApiUser = addcslashes($guacApiUser, "'\\");
            $escGuacApiPass = addcslashes($guacApiPass, "'\\");
            $useProxyStr = 'true';

            $generatedRdconnect = "<?php\n// config/rdconnect.php\n\n";
            $generatedRdconnect .= "return [\n";
            $generatedRdconnect .= "    'api_base_url' => '{$escGuacApiUrl}',\n";
            $generatedRdconnect .= "    'use_proxy' => {$useProxyStr},\n";
            $generatedRdconnect .= "    'api_username' => '{$escGuacApiUser}',\n";
            $generatedRdconnect .= "    'api_password' => '{$escGuacApiPass}',\n";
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
            $generatedRdconnect .= "            'enable-drive' => 'true',\n";
            $generatedRdconnect .= "            'drive-path' => '/tmp',\n";
            $generatedRdconnect .= "            'create-drive-path' => 'true',\n";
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
            $parsed = parse_url($guacApiUrl);
            $scheme = isset($parsed['scheme']) ? strtolower($parsed['scheme']) : 'http';
            $host = $parsed['host'] ?? '127.0.0.1';
            $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
            $path = isset($parsed['path']) ? '/' . trim($parsed['path'], '/') : '/guacamole';
            $wsScheme = ($scheme === 'https') ? 'wss' : 'ws';
            $httpScheme = ($scheme === 'https') ? 'https' : 'http';

            $generatedHtaccess = "# URL rewrite rules to point all requests to the public front controller.\n\n";
            $generatedHtaccess .= "<IfModule mod_headers.c>\n";
            $generatedHtaccess .= "    # Strip Cookie header for rdservice proxy requests to allow multiple simultaneous connections\n";
            $generatedHtaccess .= "    SetEnvIf Request_URI \"rdservice\" IS_RDSERVICE\n";
            $generatedHtaccess .= "    RequestHeader unset Cookie env=IS_RDSERVICE\n";
            $generatedHtaccess .= "</IfModule>\n\n";
            $generatedHtaccess .= "<IfModule mod_rewrite.c>\n";
            $generatedHtaccess .= "    RewriteEngine On\n\n";
            $generatedHtaccess .= "    # Proxy WebSocket connections (requires mod_proxy_wstunnel)\n";
            $generatedHtaccess .= "    RewriteCond %{HTTP:Upgrade} =websocket [NC]\n";
            $generatedHtaccess .= "    RewriteRule ^rdservice$ {$wsScheme}://{$host}{$port}{$path}/ [P,L]\n";
            $generatedHtaccess .= "    RewriteCond %{HTTP:Upgrade} =websocket [NC]\n";
            $generatedHtaccess .= "    RewriteRule ^rdservice/(.*)$ {$wsScheme}://{$host}{$port}{$path}/\$1 [P,L]\n\n";
            $generatedHtaccess .= "    # Proxy HTTP connections (fallback)\n";
            $generatedHtaccess .= "    RewriteRule ^rdservice$ {$httpScheme}://{$host}{$port}{$path}/ [P,L]\n";
            $generatedHtaccess .= "    RewriteRule ^rdservice/(.*)$ {$httpScheme}://{$host}{$port}{$path}/\$1 [P,L]\n\n";
            $generatedHtaccess .= "    # Direct empty root path to the front controller\n";
            $generatedHtaccess .= "    RewriteRule ^$ public/index.php [L]\n\n";
            $generatedHtaccess .= "    # Exclude existing files and folders (e.g. assets) from rewriting\n";
            $generatedHtaccess .= "    RewriteCond %{REQUEST_FILENAME} !-f\n";
            $generatedHtaccess .= "    RewriteCond %{REQUEST_FILENAME} !-d\n\n";
            $generatedHtaccess .= "    # Rewrite other requests to public/index.php?route=path\n";
            $generatedHtaccess .= "    RewriteRule ^(.*)$ public/index.php?route=\$1 [L,QSA]\n";
            $generatedHtaccess .= "</IfModule>\n";

            $generatedPublicHtaccess = "# URL rewrite rules for accessing pages via the public directory.\n\n";
            $generatedPublicHtaccess .= "<IfModule mod_headers.c>\n";
            $generatedPublicHtaccess .= "    # Strip Cookie header for rdservice proxy requests to allow multiple simultaneous connections\n";
            $generatedPublicHtaccess .= "    SetEnvIf Request_URI \"rdservice\" IS_RDSERVICE\n";
            $generatedPublicHtaccess .= "    RequestHeader unset Cookie env=IS_RDSERVICE\n";
            $generatedPublicHtaccess .= "</IfModule>\n\n";
            $generatedPublicHtaccess .= "<IfModule mod_rewrite.c>\n";
            $generatedPublicHtaccess .= "    RewriteEngine On\n\n";
            $generatedPublicHtaccess .= "    # Proxy WebSocket connections (requires mod_proxy_wstunnel)\n";
            $generatedPublicHtaccess .= "    RewriteCond %{HTTP:Upgrade} =websocket [NC]\n";
            $generatedPublicHtaccess .= "    RewriteRule ^rdservice$ {$wsScheme}://{$host}{$port}{$path}/ [P,L]\n";
            $generatedPublicHtaccess .= "    RewriteCond %{HTTP:Upgrade} =websocket [NC]\n";
            $generatedPublicHtaccess .= "    RewriteRule ^rdservice/(.*)$ {$wsScheme}://{$host}{$port}{$path}/\$1 [P,L]\n\n";
            $generatedPublicHtaccess .= "    # Proxy HTTP connections (fallback)\n";
            $generatedPublicHtaccess .= "    RewriteRule ^rdservice$ {$httpScheme}://{$host}{$port}{$path}/ [P,L]\n";
            $generatedPublicHtaccess .= "    RewriteRule ^rdservice/(.*)$ {$httpScheme}://{$host}{$port}{$path}/\$1 [P,L]\n\n";
            $generatedPublicHtaccess .= "    # Exclude existing files and folders\n";
            $generatedPublicHtaccess .= "    RewriteCond %{REQUEST_FILENAME} !-f\n";
            $generatedPublicHtaccess .= "    RewriteCond %{REQUEST_FILENAME} !-d\n\n";
            $generatedPublicHtaccess .= "    # Forward everything else to index.php\n";
            $generatedPublicHtaccess .= "    RewriteRule ^(.*)$ index.php?route=\$1 [L,QSA]\n";
            $generatedPublicHtaccess .= "</IfModule>\n";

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
                Session::flash('error', 'The config directory or root/public .htaccess is not writable. Please perform the manual steps below.');
                $this->view('setup', [
                    'baseUrl' => $baseUrl,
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

            // 8. Seed/Upsert Superadmin User safely
            $adminUsername = $_POST['admin_username'] ?? 'admin';
            $adminUsername = preg_replace('/[^a-zA-Z0-9_-]/', '', $adminUsername);
            if (empty($adminUsername)) {
                $adminUsername = 'admin';
            }

            // Check if superadmin already exists by username or UID to prevent violating foreign key constraints on logs/etc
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
            $adminHash = password_hash($adminPass, PASSWORD_DEFAULT);

            if ($existingUid) {
                // Update existing user to be the superadmin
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
                    'email' => $adminEmail,
                    'password_hash' => $adminHash,
                    'permissions' => $adminPermissionsJson,
                    'uid' => $existingUid
                ]);
            } else {
                // Insert a brand new superadmin user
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
                    'email' => $adminEmail,
                    'password_hash' => $adminHash,
                    'permissions' => $adminPermissionsJson
                ]);
            }

            // Seed global 2FA setting
            $pdo->exec("DELETE FROM settings WHERE `key` = 'twofactor_global'");
            $pdo->exec("INSERT INTO settings (`key`, `value`) VALUES ('twofactor_global', '0')");

            // Seed app domain setting
            $pdo->exec("DELETE FROM settings WHERE `key` = 'app_domain'");
            $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES ('app_domain', :value)");
            $stmt->execute(['value' => $appDomain]);

            // Seed default brute force settings
            $bruteforceDefaults = [
                'bruteforce_enabled' => '1',
                'bruteforce_max_attempts' => '5',
                'bruteforce_lockout_duration' => '15',
                'bruteforce_max_lockouts' => '3',
                'bypass_2fa_whitelisted_ip' => '1'
            ];
            foreach ($bruteforceDefaults as $key => $val) {
                $pdo->exec("DELETE FROM settings WHERE `key` = '{$key}'");
                $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (:key, :value)");
                $stmt->execute(['key' => $key, 'value' => $val]);
            }

            // 9. Write the files
            if (file_put_contents($databasePath, $generatedDatabase) === false) {
                throw new Exception("Failed to write config/database.php");
            }
            if (file_put_contents($rdconnectPath, $generatedRdconnect) === false) {
                throw new Exception("Failed to write config/rdconnect.php");
            }
            
            // Generate app.php from template _app.php
            $appTemplatePath = $configDir . '/_app.php';
            if (file_exists($appTemplatePath)) {
                $appTemplate = file_get_contents($appTemplatePath);
                $generatedApp = str_replace('{{SUPERUSER}}', addcslashes($adminUsername, "'\\"), $appTemplate);
                if (file_put_contents($appPath, $generatedApp) === false) {
                    throw new Exception("Failed to write config/app.php");
                }
            }

            if (file_put_contents($htaccessPath, $generatedHtaccess) === false) {
                throw new Exception("Failed to write root .htaccess");
            }
            if (file_put_contents($publicHtaccessPath, $generatedPublicHtaccess) === false) {
                throw new Exception("Failed to write public/.htaccess");
            }

            // 10. Success! Render setup complete view
            Session::flash('success', 'Setup completed successfully! Please login with your superadmin credentials.');
            $this->view('setup', [
                'baseUrl' => $baseUrl,
                'setupCompleted' => true
            ]);
            return;

        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
            $this->view('setup', [
                'baseUrl' => $baseUrl,
                'showOverwritePrompt' => (isset($hasTables) && $hasTables)
            ]);
            return;
        }
    }
}
