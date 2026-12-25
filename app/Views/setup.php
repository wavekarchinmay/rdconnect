<!DOCTYPE html>
<html lang="en" class="surface-login<?php echo !empty(\App\Helpers\Branding::current()['wallpaper_login_url']) ? ' has-wallpaper' : ''; ?>" <?php echo \App\Helpers\Theme::htmlAttrs(); ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?php echo htmlspecialchars(\App\Helpers\Branding::name()); ?> Setup Wizard</title>
    <?php require __DIR__ . '/partials/head-assets.php'; ?>
    <style>
        body {
            background: radial-gradient(circle at center, #1e293b, #0f172a);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Outfit', 'Inter', sans-serif;
            padding: 2rem 1rem;
            color: #f8fafc;
        }
        .setup-card {
            background: rgba(30, 41, 59, 0.65);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            width: 100%;
            max-width: 650px;
            padding: 2.5rem;
            transition: all 0.3s ease;
        }
        .brand-logo {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--accent-indigo, #6366f1), var(--accent-purple, #a855f7));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .section-card {
            background: rgba(15, 23, 42, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .section-title {
            font-family: 'Outfit', sans-serif;
            font-weight: 600;
            color: #f1f5f9;
            font-size: 1.15rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding-bottom: 0.5rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .form-control-custom {
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border-radius: 8px;
            padding: 0.6rem 0.85rem;
            font-size: 0.9rem;
        }
        .form-control-custom:focus {
            background: rgba(0, 0, 0, 0.3);
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
            color: #ffffff;
        }
        .form-check-input {
            background-color: rgba(0, 0, 0, 0.2);
            border-color: rgba(255, 255, 255, 0.2);
        }
        .form-check-input:checked {
            background-color: #6366f1;
            border-color: #6366f1;
        }
        .btn-setup {
            background: linear-gradient(135deg, var(--accent-indigo, #6366f1), var(--accent-purple, #a855f7));
            border: none;
            color: white;
            padding: 0.75rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-setup:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.4);
        }
        .writable-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            font-weight: 600;
        }
    </style>
    <?php require __DIR__ . '/partials/theme-assets.php'; ?>
</head>
<body class="login-pack">
<?php $wallpaperSurface = 'login'; $brand = \App\Helpers\Branding::current(); require __DIR__ . '/partials/wallpaper.php'; ?>

<div class="setup-card">
    <div class="text-center mb-4">
        <h1 class="brand-logo mb-1"><i class="bi bi-gear-wide-connected me-2"></i><?php echo htmlspecialchars(\App\Helpers\Branding::name()); ?></h1>
        <p class="text-secondary mb-0" style="font-size: 0.95rem;">System Configuration Wizard</p>
    </div>

    <!-- Check folder permissions -->
    <?php 
        $configDir = dirname(__DIR__, 2) . '/config';
        $htaccessFile = dirname(__DIR__, 2) . '/.htaccess';
        $configWritable = is_writable($configDir);
        $htaccessWritable = is_writable($htaccessFile) || !file_exists($htaccessFile) || is_writable(dirname($htaccessFile));
    ?>

    <?php if (!$configWritable || !$htaccessWritable): ?>
        <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-warning rounded-3 p-3 mb-4" role="alert">
            <h6 class="fw-bold mb-1"><i class="bi bi-shield-exclamation me-2"></i>Directory Write Warning</h6>
            <div class="small mb-2">
                The setup wizard requires write permissions to generate the configuration files and update rewrite proxies.
            </div>
            <div class="d-flex flex-wrap gap-2 mt-2">
                <span class="writable-badge <?php echo $configWritable ? 'bg-success text-success' : 'bg-danger text-danger'; ?> bg-opacity-10">
                    /config directory: <?php echo $configWritable ? 'Writable' : 'Not Writable'; ?>
                </span>
                <span class="writable-badge <?php echo $htaccessWritable ? 'bg-success text-success' : 'bg-danger text-danger'; ?> bg-opacity-10">
                    .htaccess file: <?php echo $htaccessWritable ? 'Writable' : 'Not Writable'; ?>
                </span>
            </div>
        </div>
    <?php endif; ?>
    <?php if (isset($showCodeManual) && $showCodeManual): ?>
        <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-warning rounded-3 p-3 mb-4" role="alert">
            <h6 class="fw-bold mb-2"><i class="bi bi-file-earmark-code-fill me-2"></i>Manual Action Required</h6>
            <div class="small mb-3 text-white-50">
                The setup wizard does not have permission to write configuration files. Please create or edit the files below with the generated contents:
            </div>
            
            <div class="mb-3">
                <label class="form-label text-secondary small fw-medium">1. Create/Overwrite <code>config/database.php</code></label>
                <textarea class="form-control form-control-custom text-monospace small" style="font-family: monospace; height: 180px; font-size: 0.75rem; background: rgba(0,0,0,0.4);" readonly><?php echo htmlspecialchars($generatedDatabase); ?></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label text-secondary small fw-medium">2. Create/Overwrite <code>config/rdconnect.php</code></label>
                <textarea class="form-control form-control-custom text-monospace small" style="font-family: monospace; height: 180px; font-size: 0.75rem; background: rgba(0,0,0,0.4);" readonly><?php echo htmlspecialchars($generatedRdconnect); ?></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label text-secondary small fw-medium">3. Create/Overwrite <code>.htaccess</code> (in the root directory)</label>
                <textarea class="form-control form-control-custom text-monospace small" style="font-family: monospace; height: 180px; font-size: 0.75rem; background: rgba(0,0,0,0.4);" readonly><?php echo htmlspecialchars($generatedHtaccess); ?></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label text-secondary small fw-medium">4. Create/Overwrite <code>public/.htaccess</code> (inside public directory)</label>
                <textarea class="form-control form-control-custom text-monospace small" style="font-family: monospace; height: 180px; font-size: 0.75rem; background: rgba(0,0,0,0.4);" readonly><?php echo htmlspecialchars($generatedPublicHtaccess); ?></textarea>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($setupCompleted) && $setupCompleted): ?>
        <div class="text-center py-4">
            <div class="mb-4">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 4.5rem; filter: drop-shadow(0 0 15px rgba(25, 135, 84, 0.4));"></i>
            </div>
            <h3 class="fw-bold text-white mb-2">Setup Completed Successfully!</h3>
            <p class="text-secondary mb-4 mx-auto" style="max-width: 450px; font-size: 0.95rem;">
                All configurations have been written and the database schema has been initialized. You can now log in using your superadmin credentials.
            </p>
            <a href="<?php echo htmlspecialchars($baseUrl ?? '/rdclient'); ?>/login" class="btn btn-setup px-5 py-2.5 d-inline-flex align-items-center gap-2 text-decoration-none">
                <i class="bi bi-box-arrow-in-right"></i> Go to Login Page
            </a>
        </div>
    <?php else: ?>
        <form action="<?php echo htmlspecialchars($baseUrl ?? '/rdclient'); ?>/setup/save" method="POST" enctype="multipart/form-data" data-no-ajax>
            <!-- CSRF Protection -->
            <?php echo \App\Helpers\CSRF::input(); ?>

            <!-- Step 1: App Database configuration -->
            <div class="section-card">
                <div class="section-title">
                    <i class="bi bi-database-fill text-info"></i> 1. Application Database Details
                </div>
                
                <?php if (isset($showOverwritePrompt) && $showOverwritePrompt): ?>
                    <div class="alert border-0 rounded-3 p-3 mb-3 small" style="color: #fef08a; background-color: rgba(234, 179, 8, 0.1); border: 1px solid rgba(234, 179, 8, 0.2);" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <strong>Tables Detected:</strong> The target database already contains existing tables. Please select how you want to proceed:
                    </div>
                    
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="db_action" id="db_action_use" value="use_existing" <?php echo (!isset($_POST['db_action']) || $_POST['db_action'] === 'use_existing') ? 'checked' : ''; ?> required>
                        <label class="form-check-label text-light small fw-medium" for="db_action_use">
                            Use existing tables (skip database schema import)
                        </label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="db_action" id="db_action_merge" value="merge" <?php echo (isset($_POST['db_action']) && $_POST['db_action'] === 'merge') ? 'checked' : ''; ?> required>
                        <label class="form-check-label text-info small fw-bold" for="db_action_merge">
                            Merge database (only add/remove columns or tables, preserve existing data, migrate legacy privileges)
                        </label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="db_action" id="db_action_overwrite" value="overwrite" <?php echo (isset($_POST['db_action']) && $_POST['db_action'] === 'overwrite') ? 'checked' : ''; ?> required>
                        <label class="form-check-label text-danger small fw-bold" for="db_action_overwrite">
                            Drop existing tables and perform a fresh import (WARNING: All existing data will be lost!)
                        </label>
                    </div>
                <?php endif; ?>

                <div class="row g-3">
                    <?php if (\App\Helpers\Environment::database()): ?>
                        <p class="mb-2">Database settings are managed through the server environment.</p>
                    <?php else: ?>
                    <div class="col-md-8">
                        <label class="form-label text-secondary small fw-medium">Database Host</label>
                        <input type="text" class="form-control form-control-custom" name="db_host" value="<?php echo htmlspecialchars($_POST['db_host'] ?? ''); ?>" required placeholder="e.g. 127.0.0.1">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-medium">Port</label>
                        <input type="text" class="form-control form-control-custom" name="db_port" value="<?php echo htmlspecialchars($_POST['db_port'] ?? ''); ?>" required placeholder="e.g. 3306">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label text-secondary small fw-medium">Database Name</label>
                        <input type="text" class="form-control form-control-custom" name="db_name" value="<?php echo htmlspecialchars($_POST['db_name'] ?? ''); ?>" required placeholder="e.g. rdclient">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-medium">Database User</label>
                        <input type="text" class="form-control form-control-custom" name="db_user" value="<?php echo htmlspecialchars($_POST['db_user'] ?? ''); ?>" required placeholder="e.g. root">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-medium">Database Password</label>
                        <input type="password" class="form-control form-control-custom" name="db_pass" value="" placeholder="Enter database password (optional)">
                    </div>

                    <?php endif; ?>
                    <div class="col-md-12 mt-3 pt-3 border-top border-secondary border-opacity-10">
                        <label class="form-label text-secondary small fw-medium">Application Domain Name</label>
                        <input type="text" class="form-control form-control-custom" name="app_domain" value="<?php echo htmlspecialchars($_POST['app_domain'] ?? (explode(':', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'))[0])); ?>" required placeholder="e.g. panel.example.com">
                        <div class="text-secondary small mt-1" style="font-size: 0.725rem;">Public host name of this installation (used in authenticator labels). Defaults to the current request host.</div>
                    </div>

                    <div class="col-md-12 mt-3 pt-3 border-top border-secondary border-opacity-10">
                        <label class="form-label text-secondary small fw-medium d-block mb-2">Application URL Access Mode</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="use_public_subfolder" id="url_mode_subfolder" value="1" <?php echo (!isset($_POST['use_public_subfolder']) || $_POST['use_public_subfolder'] == '1') ? 'checked' : ''; ?> required>
                            <label class="form-check-label text-light small fw-medium" for="url_mode_subfolder">
                                Subfolder Access (includes <code>/public</code> in the URL, e.g. <code>http://localhost/rdclient/public/</code>)
                            </label>
                            <div class="text-secondary small mt-1" style="font-size: 0.725rem;">Recommended for standard localhost/XAMPP setups where the document root points to <code>htdocs</code>.</div>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="use_public_subfolder" id="url_mode_direct" value="0" <?php echo (isset($_POST['use_public_subfolder']) && $_POST['use_public_subfolder'] == '0') ? 'checked' : ''; ?> required>
                            <label class="form-check-label text-light small fw-medium" for="url_mode_direct">
                                Direct Access (no <code>/public</code> in the URL, e.g. <code>http://localhost/rdclient/</code> or <code>http://localhost/</code> via virtual host)
                            </label>
                            <div class="text-secondary small mt-1" style="font-size: 0.725rem;">Select this if your Apache/Nginx VirtualHost DocumentRoot points directly to the <code>public/</code> folder.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Backup restore -->
            <div class="section-card">
                <div class="section-title">
                    <i class="bi bi-archive text-success"></i> 2. Restore from backup (optional)
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="restore_backup" name="restore_backup" <?php echo isset($_POST['restore_backup']) ? 'checked' : ''; ?>>
                    <label class="form-check-label text-light small fw-medium" for="restore_backup">
                        I have a backup file from another RDConnect server
                    </label>
                </div>
                <div id="backup-restore-fields" style="<?php echo isset($_POST['restore_backup']) ? '' : 'display: none;'; ?>">
                    <div class="rounded-3 p-3 mb-3" style="background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.28); color: #fcd34d;">
                        <div class="small">Connection passwords and 2FA secrets are encrypted with <code>APP_KEY</code> or <code>config/app_key.php</code> from the original server. Paste that key below or the backup cannot be decrypted.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-medium">Backup file</label>
                        <input type="file" class="form-control form-control-custom" name="backup_file" id="backup_file" accept=".json,application/json">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-medium">Encryption key from the original server</label>
                        <textarea class="form-control form-control-custom font-monospace" name="backup_app_key" id="backup_app_key" rows="3" placeholder="Paste config/app_key.php or the key string"></textarea>
                    </div>
                    <p class="text-secondary small mb-2">Restore these sections:</p>
                    <?php foreach (\App\Helpers\Backup::SECTIONS as $bKey => $bLabel): ?>
                        <div class="form-check mb-2">
                            <input class="form-check-input backup-section" type="checkbox" name="backup_sections[]" value="<?php echo htmlspecialchars($bKey); ?>" id="bs-<?php echo htmlspecialchars($bKey); ?>" <?php echo empty($_POST['backup_sections']) || in_array($bKey, (array)($_POST['backup_sections'] ?? []), true) ? 'checked' : ''; ?>>
                            <label class="form-check-label text-light small" for="bs-<?php echo htmlspecialchars($bKey); ?>"><?php echo htmlspecialchars($bLabel); ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Step 3: Remote Terminal Integration -->
            <div class="section-card">
                <div class="section-title">
                    <i class="bi bi-display-fill text-indigo" style="color: #6366f1;"></i> 3. Remote Terminal Integration Settings
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="guac_skip" name="guac_skip" <?php echo isset($_POST['guac_skip']) ? 'checked' : ''; ?>>
                    <label class="form-check-label text-secondary small" for="guac_skip">
                        Skip/Setup integration details later
                    </label>
                </div>

                <div id="guac-settings-container" style="<?php echo isset($_POST['guac_skip']) ? 'display: none;' : ''; ?>">
                    <?php if (\App\Helpers\Environment::guacamole()): ?>
                        <p class="mb-2">Guacamole settings are managed through the server environment.</p>
                    <?php else: ?>
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label text-secondary small fw-medium">API Base URL</label>
                            <input type="url" class="form-control form-control-custom" id="guac_api_url" name="guac_api_url" value="<?php echo htmlspecialchars($_POST['guac_api_url'] ?? ''); ?>" placeholder="e.g. http://127.0.0.1:8080/guacamole">
                            <div class="text-secondary small mt-1" style="font-size: 0.725rem;">Address of the backend servlet container. Will be used to construct internal rewrite tunnels.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-medium">Integration Username</label>
                            <input type="text" class="form-control form-control-custom" id="guac_api_user" name="guac_api_user" value="<?php echo htmlspecialchars($_POST['guac_api_user'] ?? ''); ?>" placeholder="e.g. guacadmin">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small fw-medium">Integration Password</label>
                            <input type="password" class="form-control form-control-custom" id="guac_api_pass" name="guac_api_pass" value="" placeholder="Enter password">
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Step 3: Admin account setup -->
            <div class="section-card">
                <div class="section-title">
                    <i class="bi bi-shield-lock-fill text-warning"></i> 4. Create Superadmin Credentials
                </div>
                <p class="text-secondary small mb-3" id="admin-restore-hint" style="display:none;">Optional when restoring users from backup. Fill these only if you want to reset the superadmin password on this server.</p>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label text-secondary small fw-medium">Superadmin Username</label>
                        <input type="text" class="form-control form-control-custom" name="admin_username" id="admin_username" value="<?php echo htmlspecialchars($_POST['admin_username'] ?? 'admin'); ?>" required placeholder="e.g. admin">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label text-secondary small fw-medium">Superadmin Email</label>
                        <input type="email" class="form-control form-control-custom" name="admin_email" id="admin_email" value="<?php echo htmlspecialchars($_POST['admin_email'] ?? ''); ?>" required placeholder="e.g. admin@example.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-medium">Admin Password</label>
                        <input type="password" class="form-control form-control-custom" name="admin_pass" id="admin_pass" value="" required placeholder="Choose password">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-medium">Confirm Password</label>
                        <input type="password" class="form-control form-control-custom" name="admin_pass_confirm" id="admin_pass_confirm" value="" required placeholder="Retype password">
                    </div>
                </div>
            </div>

            <div class="section-card">
                <div class="section-title">
                    <i class="bi bi-circle-half text-info"></i> 5. Initial Appearance
                </div>
                <label class="form-label text-secondary small fw-medium" for="default_color_mode">Default color mode</label>
                <select class="form-select form-control-custom" id="default_color_mode" name="default_color_mode">
                    <option value="dark" <?php echo ($_POST['default_color_mode'] ?? 'dark') === 'dark' ? 'selected' : ''; ?>>Dark</option>
                    <option value="light" <?php echo ($_POST['default_color_mode'] ?? 'dark') === 'light' ? 'selected' : ''; ?>>Light</option>
                </select>
                <div class="text-secondary small mt-2">Used on the login page and for accounts until users choose their own mode. An existing or restored Appearance setting takes priority.</div>
            </div>

            <button type="submit" class="btn btn-setup w-100 mt-2">
                <i class="bi bi-check-circle-fill me-2"></i>Complete System Setup
            </button>
        </form>
    <?php endif; ?>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const guacSkip = document.getElementById("guac_skip");
    const guacContainer = document.getElementById("guac-settings-container");
    const guacInputs = guacContainer.querySelectorAll("input");

    function toggleGuacSettings() {
        if (guacSkip.checked) {
            guacContainer.style.display = "none";
            guacInputs.forEach(input => input.removeAttribute("required"));
        } else {
            guacContainer.style.display = "block";
            guacInputs.forEach(input => {
                if (input.id === "guac_api_url" || input.id === "guac_api_user" || input.id === "guac_api_pass") {
                    input.setAttribute("required", "required");
                }
            });
        }
    }

    guacSkip.addEventListener("change", toggleGuacSettings);
    // Init state
    toggleGuacSettings();

    const restoreBackup = document.getElementById("restore_backup");
    const backupFields = document.getElementById("backup-restore-fields");
    const adminHint = document.getElementById("admin-restore-hint");
    const adminInputs = ["admin_username", "admin_email", "admin_pass", "admin_pass_confirm"]
        .map(id => document.getElementById(id));
    const usersSection = document.getElementById("bs-users");

    function restoringUsers() {
        return !!(restoreBackup && restoreBackup.checked && usersSection && usersSection.checked);
    }

    function toggleBackup() {
        if (!restoreBackup || !backupFields) {
            return;
        }
        backupFields.style.display = restoreBackup.checked ? "block" : "none";
        const fileInput = document.getElementById("backup_file");
        const keyInput = document.getElementById("backup_app_key");
        if (restoreBackup.checked) {
            if (fileInput) fileInput.setAttribute("required", "required");
            if (keyInput) keyInput.setAttribute("required", "required");
        } else {
            if (fileInput) fileInput.removeAttribute("required");
            if (keyInput) keyInput.removeAttribute("required");
        }
        const optionalAdmin = restoringUsers();
        adminInputs.forEach(input => {
            if (!input) return;
            if (optionalAdmin) {
                input.removeAttribute("required");
            } else if (input.id !== "admin_username") {
                input.setAttribute("required", "required");
            }
        });
        if (adminHint) {
            adminHint.style.display = optionalAdmin ? "block" : "none";
        }
    }

    if (restoreBackup) {
        restoreBackup.addEventListener("change", toggleBackup);
    }
    if (usersSection) {
        usersSection.addEventListener("change", toggleBackup);
    }
    toggleBackup();

    // Proactively clear corrupted "undefined" tokens from localStorage & sessionStorage to prevent AngularJS JSON parsing crashes
    function cleanupStorage() {
        try {
            for (let i = localStorage.length - 1; i >= 0; i--) {
                const key = localStorage.key(i);
                if (key && localStorage.getItem(key) === "undefined") {
                    localStorage.removeItem(key);
                }
            }
            for (let i = sessionStorage.length - 1; i >= 0; i--) {
                const key = sessionStorage.key(i);
                if (key && sessionStorage.getItem(key) === "undefined") {
                    sessionStorage.removeItem(key);
                }
            }
        } catch (e) {
            console.error("Failed to clean up storage:", e);
        }
    }
    cleanupStorage();
    setInterval(cleanupStorage, 500);
});
</script>
<?php require __DIR__ . '/partials/notify.php'; ?>
</body>
</html>
