<?php
// app/views/dashboard.php
require __DIR__ . '/header.php';
?>

<!-- Statistics Widgets -->
<?php 
    $currentUser = \App\Models\User::findByUid(\App\Helpers\Session::get('user_id'));
    $superuser = isset($config['superuser']) ? $config['superuser'] : 'admin';
    $isDefaultAdmin = (\App\Helpers\Session::get('user_name') === $superuser);
    
    if ($role === 'admin') {
        $canManageConn = $isDefaultAdmin || !empty($currentUser['priv_add_connection']) || !empty($currentUser['priv_edit_connection']) || !empty($currentUser['priv_delete_connection']) || !empty($currentUser['priv_sync_connection']);
        $canViewHistory = $isDefaultAdmin || !empty($currentUser['priv_view_session_history']);

        $visibleCards = 0;
        if ($canManageConn) $visibleCards++;
        if ($canViewHistory) $visibleCards++;
        if ($isDefaultAdmin) $visibleCards++;
        $visibleCards++; // My Access is always visible for admins
        
        $colClass = "col-sm-6 col-xl-" . (12 / $visibleCards);
    } else {
        $visibleCards = 3;
        $colClass = "col-sm-6 col-xl-4";
    }
?>
<div class="row g-4 mb-4">
    <?php if ($role === 'admin'): ?>
        <!-- Total Connections Card -->
        <?php if ($canManageConn): ?>
        <div class="<?php echo $colClass; ?>">
            <div class="card glass-card h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary mb-1">Total Connections</h6>
                        <h2 class="mb-0 fw-bold"><?php echo $stats['total_connections']; ?></h2>
                    </div>
                    <div class="stat-icon bg-info bg-opacity-10 p-3 rounded-4">
                        <i class="bi bi-hdd-network-fill text-info"></i>
                    </div>
                </div>
                <a href="<?php echo $baseUrl; ?>/connections" class="text-info mt-3 text-decoration-none small">
                    Manage all <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Active Sessions Card -->
        <?php if ($canViewHistory): ?>
        <div class="<?php echo $colClass; ?>">
            <div class="card glass-card h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary mb-1">Active Sessions</h6>
                        <h2 class="mb-0 fw-bold"><?php echo $stats['active_sessions']; ?></h2>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 p-3 rounded-4">
                        <i class="bi bi-play-circle-fill text-success"></i>
                    </div>
                </div>
                <a href="<?php echo $baseUrl; ?>/logs/session" class="text-success mt-3 text-decoration-none small">
                    View history <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Total Users Card -->
        <?php if ($isDefaultAdmin): ?>
        <div class="<?php echo $colClass; ?>">
            <div class="card glass-card h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary mb-1">Registered Users</h6>
                        <h2 class="mb-0 fw-bold"><?php echo $stats['total_users']; ?></h2>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-10 p-3 rounded-4">
                        <i class="bi bi-people-fill text-warning"></i>
                    </div>
                </div>
                <a href="<?php echo $baseUrl; ?>/users" class="text-warning mt-3 text-decoration-none small">
                    Manage users <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- My Connections Card (Admin) -->
        <div class="<?php echo $colClass; ?>">
            <div class="card glass-card h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary mb-1">My Access</h6>
                        <h2 class="mb-0 fw-bold"><?php echo $stats['user_connections_count']; ?></h2>
                    </div>
                    <div class="stat-icon bg-danger bg-opacity-10 p-3 rounded-4">
                        <i class="bi bi-shield-check text-danger"></i>
                    </div>
                </div>
                <span class="text-secondary mt-3 small">Authorized systems</span>
            </div>
        </div>

    <?php else: ?>
        <!-- My Access Card (Client) -->
        <div class="<?php echo $colClass; ?>">
            <div class="card glass-card h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary mb-1">Authorized Systems</h6>
                        <h2 class="mb-0 fw-bold"><?php echo $stats['user_connections_count']; ?></h2>
                    </div>
                    <div class="stat-icon bg-danger bg-opacity-10 p-3 rounded-4">
                        <i class="bi bi-shield-check text-danger"></i>
                    </div>
                </div>
                <a href="<?php echo $baseUrl; ?>/remote-devices" class="text-danger mt-3 text-decoration-none small">
                    Launch terminal <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>

        <!-- My Active Sessions Card (Client) -->
        <div class="<?php echo $colClass; ?>">
            <div class="card glass-card h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary mb-1">Active Connections</h6>
                        <h2 class="mb-0 fw-bold"><?php echo $stats['user_active_sessions']; ?></h2>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 p-3 rounded-4">
                        <i class="bi bi-play-circle-fill text-success"></i>
                    </div>
                </div>
                <span class="text-secondary mt-3 small">Currently open sessions</span>
            </div>
        </div>

        <!-- My Login Sessions Card (Client) -->
        <div class="<?php echo $colClass; ?>">
            <div class="card glass-card h-100 p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary mb-1">Active Logins</h6>
                        <h2 class="mb-0 fw-bold"><?php echo $stats['user_login_sessions_count']; ?></h2>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-10 p-3 rounded-4">
                        <i class="bi bi-shield-lock-fill text-warning"></i>
                    </div>
                </div>
                <a href="<?php echo $baseUrl; ?>/profile/sessions" class="text-warning mt-3 text-decoration-none small">
                    Manage login sessions <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Welcome Overview Card -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card glass-card p-4 p-md-5 text-center position-relative overflow-hidden" style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.12) 0%, rgba(168, 85, 247, 0.12) 100%);">
            <!-- Decorative gradient circles -->
            <div class="position-absolute rounded-circle" style="width: 250px; height: 250px; background: radial-gradient(circle, var(--accent-indigo, #6366f1) 0%, transparent 70%); top: -120px; right: -120px; opacity: 0.25; filter: blur(30px); pointer-events: none;"></div>
            <div class="position-absolute rounded-circle" style="width: 200px; height: 200px; background: radial-gradient(circle, var(--accent-purple, #a855f7) 0%, transparent 70%); bottom: -100px; left: -100px; opacity: 0.15; filter: blur(25px); pointer-events: none;"></div>
            
            <div class="position-relative z-1 py-3">
                <div class="premium-icon-wrapper mx-auto mb-4 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px; border-radius: 24px; background: linear-gradient(135deg, var(--accent-indigo, #6366f1) 0%, var(--accent-purple, #a855f7) 100%); box-shadow: 0 8px 24px rgba(99, 102, 241, 0.25);">
                    <i class="bi bi-cpu text-white fs-1 animate-pulse" style="color: #ffffff !important;"></i>
                </div>
                <h1 class="display-6 fw-bold mb-3 text-white">Welcome to <?php echo htmlspecialchars(\App\Helpers\Branding::name()); ?></h1>
                <p class="page-lead mx-auto mb-4" style="max-width: 600px; font-size: 1.05rem; line-height: 1.65;">
                    Your premium gateway for secure, high-performance remote terminal access. Launch and monitor connection sessions with single-click simplicity.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="<?php echo $baseUrl; ?>/remote-devices" class="btn btn-premium px-4 py-2.5 rounded-3 d-flex align-items-center gap-2">
                        <i class="bi bi-display fs-5"></i> Access Remote Devices
                    </a>
                    <?php if ($role === 'admin' && $canManageConn): ?>
                        <a href="<?php echo $baseUrl; ?>/connections" class="btn btn-outline-secondary border-secondary border-opacity-20 px-4 py-2.5 rounded-3 d-flex align-items-center gap-2" style="background: rgba(255,255,255,0.03);">
                            <i class="bi bi-gear fs-5"></i> Configure Connections
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
