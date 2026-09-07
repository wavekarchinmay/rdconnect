<?php
// app/views/users/index.php
use App\Helpers\Session;
require dirname(__DIR__) . '/header.php';
$superuser = $config['superuser'] ?? 'admin';
?>

<div class="page-toolbar mb-4">
    <div class="page-toolbar-inner">
        <p class="page-toolbar-text small mb-0">Create, edit, suspend, and delete user panel log-in accounts.</p>
        <div class="page-toolbar-actions">
            <a href="<?php echo $baseUrl; ?>/users/add" class="btn btn-premium d-flex align-items-center gap-1">
                <i class="bi bi-person-plus-fill"></i>Add User
            </a>
        </div>
    </div>
</div>
<div class="card glass-card">
    <div class="card-body p-0">
        <div class="data-list" style="--data-cols: 7">
            <div class="data-list-head">
                <div>Username</div>
                <div>Email</div>
                <div>Role</div>
                <div>Status</div>
                <div>2FA Status</div>
                <div>Registration Date</div>
                <div class="data-cell-actions">Actions</div>
            </div>
            <?php foreach ($users as $user): ?>
                <?php
                    $user2fa = \App\Models\UserTwoFactor::findByUserUid($user['uid']);
                    $enforced = $user2fa ? (bool)$user2fa['enforced'] : false;
                    $hasSecret = $user2fa ? !empty($user2fa['secret']) : false;
                    if ($user['username'] === $superuser) {
                        $enforced = !empty($config['admin_2fa_enforced']);
                    }
                ?>
                <div class="data-row">
                    <div class="data-cell fw-semibold text-white" data-label="Username">
                        <?php echo htmlspecialchars($user['username']); ?>
                    </div>
                    <div class="data-cell text-secondary" data-label="Email"><?php echo htmlspecialchars($user['email']); ?></div>
                    <div class="data-cell" data-label="Role">
                        <?php if ($user['role'] === 'admin'): ?>
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-10">Admin</span>
                        <?php else: ?>
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-10">Client</span>
                        <?php endif; ?>
                    </div>
                    <div class="data-cell" data-label="Status">
                        <?php if ($user['status'] === 'active'): ?>
                            <span class="badge bg-success bg-opacity-15 text-success"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i>Active</span>
                        <?php else: ?>
                            <span class="badge bg-warning bg-opacity-15 text-warning"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i>Suspended</span>
                        <?php endif; ?>
                    </div>
                    <div class="data-cell text-secondary" data-label="2FA Status"><?php
                        if ($hasSecret) {
                            if ($enforced) {
                                echo '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-10" title="Configured and active"><i class="bi bi-shield-fill-check me-1"></i>Enforced (Active)</span>';
                            } else {
                                echo '<span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-10" title="Configured by user"><i class="bi bi-shield-fill-check me-1"></i>Active (Optional)</span>';
                            }
                        } else {
                            if ($enforced) {
                                echo '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-10" title="Setup pending by user"><i class="bi bi-shield-fill-exclamation me-1"></i>Enforced (Pending)</span>';
                            } else {
                                echo '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-10" title="Not configured"><i class="bi bi-shield-fill-x me-1"></i>Disabled</span>';
                            }
                        }
                    ?></div>
                    <div class="data-cell text-secondary small font-monospace" data-label="Registration Date"><?php echo htmlspecialchars($user['created_at']); ?></div>
                    <div class="data-cell data-cell-actions" data-label="Actions">
                        <div class="d-flex justify-content-end gap-2 align-items-center">
                            <?php if (Session::get('user_name') === $superuser && $hasSecret): ?>
                                <form action="<?php echo $baseUrl; ?>/users/twofactor/reset/<?php echo $user['uid']; ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to reset 2FA for <?php echo htmlspecialchars($user['username']); ?>? The user will be required to setup 2FA again on next login.');">
                                    <?php echo App\Helpers\CSRF::input(); ?>
                                    <input type="hidden" name="id" value="<?php echo $user['uid']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Reset 2FA Credentials">
                                        <i class="bi bi-shield-lock-fill"></i>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php
                                $canEdit = true;
                                if ($user['username'] === $superuser && Session::get('user_name') !== $superuser) {
                                    $canEdit = false;
                                }
                            ?>
                            <?php if ($canEdit): ?>
                                <a href="<?php echo $baseUrl; ?>/users/edit/<?php echo $user['uid']; ?>" class="btn btn-sm btn-outline-info" title="Edit User">
                                    <i class="bi bi-pencil-fill"></i>
                                </a>
                            <?php endif; ?>

                            <?php
                                $canDelete = true;
                                if ($user['uid'] === Session::get('user_id')) {
                                    $canDelete = false;
                                }
                                if ($user['username'] === $superuser && Session::get('user_name') !== $superuser) {
                                    $canDelete = false;
                                }
                            ?>
                            <?php if ($canDelete): ?>
                                <form action="<?php echo htmlspecialchars($baseUrl); ?>/users/delete/<?php echo htmlspecialchars($user['uid']); ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete user account: <?php echo htmlspecialchars($user['username']); ?>? This is permanent.');">
                                    <?php echo App\Helpers\CSRF::input(); ?>
                                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($user['uid']); ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete User">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php echo \App\Helpers\Pagination::render($total, $limit, $page); ?>
    </div>
</div>

<?php require dirname(__DIR__) . '/footer.php'; ?>
