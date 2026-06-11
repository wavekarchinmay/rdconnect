# RDConnect - Core PHP Remote Desktop Panel

A modern, production-ready Core PHP remote desktop management panel that integrates with Apache Guacamole's REST API. It allows administrators to manage remote access profiles (RDP, VNC, SSH) and assign permissions, while enabling clients to securely connect to these remote terminals directly inside their web browser via an embedded iframe.

The core logic is decoupled into a standalone integration manager class (`RDConnectPanelManager.php`), enabling you to drop this functionality into other PHP websites without rewriting code.

---

## Folder Structure

```
public/
  index.php               # Front controller & routing table
  assets/
    css/style.css         # Core CSS design system with Dark/Light variables
config/
  database.php            # Local MySQL/MariaDB database credentials
  rdconnect.php           # REST API settings & connection presets
  app.php                 # Global app variables, rate limiting & paths
app/
  controllers/            # MVC routing controller classes
  models/                 # Active Record / PDO models (prepared statements)
  services/
    RDConnectService.php  # REST API Wrapper for remote desktop connection endpoints
    RDConnectPanelManager.php # Standalone reusable SDK manager class
  helpers/                # Session, CSRF tokens, & file-based RateLimiter
  middleware/             # Auth checks & admin privilege verifiers
  views/                  # Bootstrap 5 dark/light view templates
database/
  schema.sql              # Database structure and admin seed
scripts/
  setup-guacamole.sh      # Linux script to install & start dockerized Guacamole
  upload-script.ps1       # PowerShell script to deploy Guacamole to your Linux server
test-api.php              # Full pipeline diagnostics & testing script
```

---

## Requirements

- **PHP 8.3** or higher (with `curl` and `openssl` extensions enabled).
- **MySQL 5.7+ / MariaDB 10.3+**
- A local webserver like **Laragon** (recommended) or **XAMPP** on Windows.
- A target Linux server (Ubuntu/Debian) or WSL2/Docker Desktop environment to run the Apache Guacamole backend (guacd and client).

---

## Installation & Setup Guide

### 1. Configure the PHP Application in Laragon/XAMPP

1. Place the project folder in your webroot:
   - **XAMPP**: `C:\xampp\htdocs\rdclient`
   - **Laragon**: `C:\laragon\www\rdclient`
2. Open your database manager (phpMyAdmin, HeidiSQL, etc.) and create a database named `rdclient`.
3. Import the database schema from [database/schema.sql](file:///c:/xampp/htdocs/rdclient/database/schema.sql).
4. Verify your local DB credentials in [config/database.php](file:///c:/xampp/htdocs/rdclient/config/database.php). By default, it is configured for user `root` with no password.
5. In Laragon/XAMPP, make sure the `openssl` and `curl` extensions are enabled in your `php.ini`.

### 2. Deploy Apache Guacamole Server on Linux

We have provided automated scripts to set up a dockerized Apache Guacamole stack on a remote Ubuntu/Debian server.

1. Open PowerShell on Windows.
2. Navigate to the project directory:
   ```powershell
   cd c:\xampp\htdocs\rdclient
   ```
3. Run the PowerShell deployment script:
   ```powershell
   powershell -File scripts/upload-script.ps1 -IP "192.168.2.111" -User "root"
   ```
   *Replace `192.168.2.111` and `root` with your Linux server's IP address and SSH username.*
4. The script will upload [scripts/setup-guacamole.sh](file:///c:/xampp/htdocs/rdclient/scripts/setup-guacamole.sh) and launch docker-compose on the target server.
5. Once complete, Guacamole will be running on your Linux server at: `http://<linux_ip>:8080/guacamole/`

### 3. Link PHP Application to Guacamole API

1. Edit [config/rdconnect.php](file:///c:/xampp/htdocs/rdclient/config/rdconnect.php).
2. Set the `api_base_url` value to your Guacamole server, e.g.:
   ```php
   'api_base_url' => 'http://192.168.2.111:8080/guacamole',
   ```
3. By default, Guacamole admin credentials are `guacadmin` / `guacadmin`. Ensure these match in the config.

### 4. Verify the Configuration
1. Open a browser and load the diagnostics page:
   `http://localhost/rdclient/test-api.php`
2. Ensure all connection, database, and Guacamole REST API checks pass.
3. Access the main login screen at:
   `http://localhost/rdclient/public/index.php`
4. Log in using the default admin credentials:
   - **Username**: `admin`
   - **Password**: `admin123`

---

## Standalone Integration Guide (For Different Sites)

If you want to integrate this remote desktop capability into a different website, you can do so by copying the helper classes and model files, importing the standalone `RDConnectPanelManager` class, and calling the methods directly.

### 1. Files to Copy
Copy the following files into your target project:
- `app/services/RDConnectPanelManager.php`
- `app/services/RDConnectService.php`
- `app/helpers/Database.php`
- `app/helpers/Session.php`
- `app/models/` (contains User, Connection, SessionLog, ActivityLog models)
- Make sure to copy the config files under `config/` (database, app, rdconnect).

### 2. Sample Code Integration

```php
<?php
// Include your autoloader or require files manually
require_once 'app/helpers/Session.php';
require_once 'app/helpers/Database.php';
require_once 'app/models/User.php';
require_once 'app/models/Connection.php';
require_once 'app/services/RDConnectService.php';
require_once 'app/services/RDConnectPanelManager.php';

use App\Services\RDConnectPanelManager;
use App\Helpers\Session;

// Initialize Session
Session::start();

// 1. Instantiate the RDConnect manager
$manager = new RDConnectPanelManager();

// 2. Perform authentication logic (optional if you already have custom user session)
$loggedIn = $manager->login("my_user", "my_password", false, $_SERVER['REMOTE_ADDR']);

if ($loggedIn) {
    $userId = (int)Session::get('user_id');
    $connectionId = 5; // The ID of the connection profile in remote_connections table
    
    try {
        // 3. Generate the iframe remote desktop launch URL
        // This dynamically verifies permissions, sets up temporary Guacamole tokens
        // and logs session activity.
        $iframeUrl = $manager->launchConnection($userId, $connectionId, $_SERVER['REMOTE_ADDR']);
        
        // 4. Render in your custom site template
        echo "<iframe src='$iframeUrl' style='width:100%; height:600px; border:none;' allow='clipboard-read; clipboard-write; fullscreen'></iframe>";
        
    } catch (Exception $e) {
        echo "Error launching session: " . $e->getMessage();
    }
}
```

---

## Security Features Built-in

- **SQL Injection Prevention**: All queries use strict PDO prepared statements.
- **Credential Protection**: Remote connection passwords are automatically encrypted/decrypted in the MySQL database using **AES-256-CBC** utilizing your custom security key.
- **CSRF Protection**: All POST operations require unique, cryptographically secure tokens.
- **Brute-Force Login Prevention**: Login operations are restricted using an IP/Username rate-limiter, blocking abusers for 15 minutes.
- **Isolated Session Tokens**: Every client iframe launched gets an ephemeral, custom Guacamole token restricted to that specific connection ID only.

---

## Troubleshooting & Tips

- **Clipboard Synchronization**: Web browsers require **HTTPS** enabled to grant the clipboard read/write API privileges. Ensure your local virtual host is configured with SSL in production.
- **IFrame Blocking**: If the iframe displays a blank page or a connection refusal error, verify that the Apache Guacamole instance does not block embedding. Ensure there is no `X-Frame-Options: DENY` header in the Guacamole reverse proxy (Nginx or Apache configuration).
