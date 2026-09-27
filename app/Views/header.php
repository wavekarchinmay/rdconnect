<?php
// app/views/header.php
use App\Helpers\Session;

$theme = \App\Helpers\Theme::mode();
$themeStyle = \App\Helpers\Theme::accent();
$uiPack = \App\Helpers\Theme::id();
$currentRoute = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$role = Session::get('user_role', 'client');
$username = Session::get('user_name', 'User');
$config = require dirname(__DIR__, 2) . '/config/app.php';
$baseUrl = htmlspecialchars((string)$config['url'], ENT_QUOTES, 'UTF-8');
$brand = \App\Helpers\Branding::current();
$brandName = $brand['name'] ?? 'RDConnect';
$cssPath = dirname(__DIR__, 2) . '/public/assets/css/';
$styleVersion = (string)filemtime($cssPath . 'style.css');
$wallpaperVersion = (string)filemtime($cssPath . 'wallpaper.css');
?>
<!DOCTYPE html>
<html lang="en" class="surface-panel<?php echo !empty($brand['wallpaper_panel_url']) ? ' has-wallpaper' : ''; ?>" <?php echo \App\Helpers\Theme::htmlAttrs(); ?>>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? 'Remote Desktop Panel'); ?> - <?php echo htmlspecialchars($brandName); ?></title>
    <?php require __DIR__ . '/partials/head-assets.php'; ?>
    <link href="<?php echo htmlspecialchars($baseUrl); ?>/assets/css/style.css?v=<?php echo $styleVersion; ?>" rel="stylesheet">
    <link href="<?php echo htmlspecialchars($baseUrl); ?>/assets/css/wallpaper.css?v=<?php echo $wallpaperVersion; ?>" rel="stylesheet">
    <?php require __DIR__ . '/partials/theme-assets.php'; ?>
</head>

<body>
    <?php $wallpaperSurface = 'panel'; require __DIR__ . '/partials/wallpaper.php'; ?>

    <div id="app-container">
        <!-- Sidebar -->
        <aside id="sidebar" class="d-flex flex-column justify-content-between py-4">
            <div>
                <!-- Sidebar Header -->
                <div class="px-4 mb-4 d-flex align-items-center justify-content-between">
                    <span class="sidebar-brand d-flex align-items-center gap-2">
                        <?php if (!empty($brand['logo_url'])): ?>
                            <img src="<?php echo htmlspecialchars($brand['logo_url']); ?>" alt="" style="height: 28px; max-width: 120px; object-fit: contain;">
                        <?php else: ?>
                            <i class="bi bi-display"></i>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($brandName); ?>
                    </span>
                    <button class="btn btn-sm d-lg-none text-white border-0" id="sidebar-close-btn">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <!-- Navigation Links -->
                <nav class="nav flex-column mt-4">
                    <a href="<?php echo $baseUrl; ?>/dashboard"
                        class="nav-link-custom <?php echo ($pageTitle === 'Dashboard') ? 'active' : ''; ?>">
                        <i class="bi bi-grid-1x2-fill"></i>Dashboard
                    </a>

                    <a href="<?php echo $baseUrl; ?>/remote-devices"
                        class="nav-link-custom <?php echo ($pageTitle === 'Remote Devices') ? 'active' : ''; ?>">
                        <i class="bi bi-display"></i>Remote Devices
                    </a>

                    <a href="<?php echo $baseUrl; ?>/profile/sessions"
                        class="nav-link-custom <?php echo ($pageTitle === 'Active Login Sessions') ? 'active' : ''; ?>">
                        <i class="bi bi-shield-lock-fill"></i>Login Sessions
                    </a>

                    <a href="<?php echo $baseUrl; ?>/profile/twofactor"
                        class="nav-link-custom <?php echo ($pageTitle === 'My 2FA Settings') ? 'active' : ''; ?>">
                        <i class="bi bi-shield-fill-check"></i>2FA Security
                    </a>

                    <?php if ($role === 'admin'): ?>
                        <?php
                        $currentUser = \App\Models\User::findByUid(Session::get('user_id'));
                        $superuser = $config['superuser'] ?? 'admin';
                        $isDefaultAdmin = ($username === $superuser);
                        $hasConnAccess = $isDefaultAdmin || !empty($currentUser['priv_add_connection']) || !empty($currentUser['priv_edit_connection']) || !empty($currentUser['priv_delete_connection']) || !empty($currentUser['priv_sync_connection']);
                        $hasGroupsAccess = $isDefaultAdmin || !empty($currentUser['priv_manage_groups']);
                        $hasSessionsAccess = $isDefaultAdmin || !empty($currentUser['priv_view_session_history']);
                        $hasActivityAccess = $isDefaultAdmin || !empty($currentUser['priv_view_activity_logs']);
                        $hasExportAccess = $isDefaultAdmin || !empty($currentUser['priv_export_logs']);
                        ?>

                        <?php if ($hasConnAccess || $hasGroupsAccess || $isDefaultAdmin): ?>
                            <div class="px-4 py-2 mt-3 text-uppercase text-secondary font-monospace"
                                style="font-size: 0.75rem; letter-spacing: 1px;">Administration</div>
                        <?php endif; ?>

                        <?php if ($hasConnAccess): ?>
                            <a href="<?php echo $baseUrl; ?>/connections"
                                class="nav-link-custom <?php echo (str_contains($pageTitle, 'Connection') && !str_contains($pageTitle, 'Group')) ? 'active' : ''; ?>">
                                <i class="bi bi-hdd-network-fill"></i>Connections
                            </a>
                        <?php endif; ?>

                        <?php if ($hasGroupsAccess): ?>
                            <a href="<?php echo $baseUrl; ?>/connections/groups"
                                class="nav-link-custom <?php echo (str_contains($pageTitle, 'Group')) ? 'active' : ''; ?>">
                                <i class="bi bi-tags-fill"></i>Groups
                            </a>
                        <?php endif; ?>

                        <?php if ($isDefaultAdmin): ?>
                            <a href="<?php echo $baseUrl; ?>/users"
                                class="nav-link-custom <?php echo ($pageTitle === 'Manage Users') ? 'active' : ''; ?>">
                                <i class="bi bi-people-fill"></i>Users
                            </a>
                            <a href="<?php echo $baseUrl; ?>/users/twofactor"
                                class="nav-link-custom <?php echo ($pageTitle === '2FA Security Wizard') ? 'active' : ''; ?>">
                                <i class="bi bi-shield-lock-fill"></i>2FA Security
                            </a>
                            <a href="<?php echo $baseUrl; ?>/settings/security"
                                class="nav-link-custom <?php echo ($pageTitle === 'Login Security') ? 'active' : ''; ?>">
                                <i class="bi bi-shield-fill-exclamation"></i>Login Security
                            </a>
                            <a href="<?php echo $baseUrl; ?>/settings/guacamole"
                                class="nav-link-custom <?php echo ($pageTitle === 'Guacamole Settings') ? 'active' : ''; ?>">
                                <i class="bi bi-display-fill"></i>Guacamole Settings
                            </a>
                            <a href="<?php echo $baseUrl; ?>/settings/branding"
                                class="nav-link-custom <?php echo ($pageTitle === 'Appearance') ? 'active' : ''; ?>">
                                <i class="bi bi-palette-fill"></i>Appearance
                            </a>
                            <a href="<?php echo $baseUrl; ?>/settings/backup"
                                class="nav-link-custom <?php echo ($pageTitle === 'Backup & Restore') ? 'active' : ''; ?>">
                                <i class="bi bi-archive-fill"></i>Backup &amp; Restore
                            </a>
                        <?php endif; ?>

                        <?php if ($hasSessionsAccess || $hasActivityAccess || $hasExportAccess): ?>
                            <div class="px-4 py-2 mt-3 text-uppercase text-secondary font-monospace"
                                style="font-size: 0.75rem; letter-spacing: 1px;">Auditing</div>
                        <?php endif; ?>

                        <?php if ($hasSessionsAccess): ?>
                            <a href="<?php echo $baseUrl; ?>/logs/session"
                                class="nav-link-custom <?php echo (str_contains($pageTitle, 'Session History')) ? 'active' : ''; ?>">
                                <i class="bi bi-clock-history"></i>Sessions
                            </a>
                        <?php endif; ?>

                        <?php if ($hasActivityAccess): ?>
                            <a href="<?php echo $baseUrl; ?>/logs/activity"
                                class="nav-link-custom <?php echo (str_contains($pageTitle, 'Audit Activity')) ? 'active' : ''; ?>">
                                <i class="bi bi-shield-lock-fill"></i>Activity Logs
                            </a>
                        <?php endif; ?>

                        <?php if ($hasExportAccess): ?>
                            <a href="<?php echo $baseUrl; ?>/logs/export"
                                class="nav-link-custom <?php echo ($pageTitle === 'Export Logs') ? 'active' : ''; ?>">
                                <i class="bi bi-download"></i>Export Logs
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </nav>
            </div>

            <!-- User Info / Logout -->
            <div class="px-3">
                <hr class="my-3 text-secondary" style="opacity: 0.2;">
                <div class="d-flex align-items-center justify-content-between p-2 rounded-3 user-profile-badge">
                    <div class="d-flex align-items-center">
                        <div class="bg-indigo rounded-circle text-white d-flex align-items-center justify-content-center me-2 font-semibold"
                            style="width: 38px; height: 38px; background: var(--accent-indigo);">
                            <?php echo strtoupper(substr($username, 0, 2)); ?>
                        </div>
                        <div>
                            <div class="fw-semibold text-truncate" style="max-width: 100px; font-size: 0.85rem;">
                                <?php echo htmlspecialchars($username); ?></div>
                            <div class="text-secondary font-monospace text-uppercase" style="font-size: 0.65rem;">
                                <?php echo htmlspecialchars($role); ?></div>
                        </div>
                    </div>
                    <form action="<?php echo htmlspecialchars($baseUrl); ?>/logout" method="POST" class="d-inline">
                        <?php echo \App\Helpers\CSRF::input(); ?>
                        <?php echo \App\Helpers\ReturnUrl::hiddenInput(); ?>
                        <button type="submit" class="btn btn-link text-danger p-1" title="Log Out">
                            <i class="bi bi-box-arrow-right fs-5"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content Panel Wrapper -->
        <div id="main-content">
            <!-- Top Navbar Header -->
            <header class="top-navbar d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <button class="btn btn-sm text-secondary d-lg-none me-3 border-0" id="sidebar-toggle-btn">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    <h4 class="mb-0 fw-bold"><?php echo htmlspecialchars($pageTitle ?? 'Panel'); ?></h4>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <!-- Theme style palette dropdown (classic pack only) -->
                    <?php if ($uiPack === 'classic'): ?>
                    <div class="dropdown">
                        <button class="theme-circle-btn" type="button" id="theme-palette-select"
                            data-bs-toggle="dropdown" aria-expanded="false" title="Change Accent Style">
                            <i class="bi bi-palette-fill"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end glass-card p-2 shadow-lg"
                            aria-labelledby="theme-palette-select"
                            style="border: 1px solid var(--panel-border); background: var(--panel-bg); backdrop-filter: blur(15px); min-width: 170px;">
                            <li>
                                <button
                                    class="dropdown-item d-flex align-items-center gap-2 rounded-3 py-2 btn-style-select text-white-50 <?php echo ($themeStyle === 'indigo') ? 'active' : ''; ?>"
                                    data-style="indigo" style="font-size: 0.85rem; font-weight: 500;">
                                    <span class="rounded-circle"
                                        style="width: 12px; height: 12px; background: #6366f1; display: inline-block;"></span>
                                    Default Indigo
                                </button>
                            </li>
                            <li>
                                <button
                                    class="dropdown-item d-flex align-items-center gap-2 rounded-3 py-2 btn-style-select text-white-50 <?php echo ($themeStyle === 'emerald') ? 'active' : ''; ?>"
                                    data-style="emerald" style="font-size: 0.85rem; font-weight: 500;">
                                    <span class="rounded-circle"
                                        style="width: 12px; height: 12px; background: #10b981; display: inline-block;"></span>
                                    Ocean Emerald
                                </button>
                            </li>
                            <li>
                                <button
                                    class="dropdown-item d-flex align-items-center gap-2 rounded-3 py-2 btn-style-select text-white-50 <?php echo ($themeStyle === 'amber') ? 'active' : ''; ?>"
                                    data-style="amber" style="font-size: 0.85rem; font-weight: 500;">
                                    <span class="rounded-circle"
                                        style="width: 12px; height: 12px; background: #f59e0b; display: inline-block;"></span>
                                    Sunset Amber
                                </button>
                            </li>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <!-- Theme switch button -->
                    <button class="theme-circle-btn" id="theme-switch" title="Toggle Theme">
                        <i class="bi <?php echo ($theme === 'dark') ? 'bi-sun-fill' : 'bi-moon-fill'; ?>"></i>
                    </button>
                </div>
            </header>

            <!-- Main Scrollable Section Container -->
            <main class="container-fluid p-4">
