<?php
// app/views/users/index.php
use App\Helpers\Session;
require dirname(__DIR__) . '/header.php';
$superuser = $config['superuser'] ?? 'admin';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <p class="text-secondary mb-0 small">Create, edit, suspend, and delete user panel log-in accounts.</p>
    </div>
    <a href="<?php echo $baseUrl; ?>/users/add" class="btn btn-premium d-flex align-items-center gap-1">
        <i class="bi bi-person-plus-fill"></i>Add User
    </a>
</div>
<div class="card glass-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>2FA Status</th>
                        <th>Registration Date</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="ps-4 fw-semibold text-white">
                                <?php echo htmlspecialchars($user['username']); ?>
                            </td>
                            <td class="text-secondary"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-10">Admin</span>
                                <?php else: ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-10">Client</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['status'] === 'active'): ?>
                                    <span class="badge bg-success bg-opacity-15 text-success"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i>Active</span>
                                <?php else: ?>
                                    <span class="badge bg-warning bg-opacity-15 text-warning"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i>Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-secondary"><?php 
                                $user2fa = \App\Models\UserTwoFactor::findByUserUid($user['uid']);
                                $enforced = $user2fa ? (bool)$user2fa['enforced'] : false;
                                $hasSecret = $user2fa ? !empty($user2fa['secret']) : false;
                                if ($user['username'] === $superuser) {
                                    $enforced = !empty($config['admin_2fa_enforced']);
                                    // Main admin's secret could be in the database
                                }
                                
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
                            ?></td>
                            <td class="text-secondary small font-monospace"><?php echo htmlspecialchars($user['created_at']); ?></td>
                            <td class="text-end pe-4">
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
                                        <a href="<?php echo $baseUrl; ?>/users/delete/<?php echo $user['uid']; ?>?csrf_token=<?php echo App\Helpers\CSRF::generate(); ?>" 
                                           class="btn btn-sm btn-outline-danger" 
                                           title="Delete User"
                                           onclick="return confirm('Are you sure you want to delete user account: <?php echo htmlspecialchars($user['username']); ?>? This is permanent.');">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php echo \App\Helpers\Pagination::render($total, $limit, $page); ?>
    </div>
</div>

<?php require dirname(__DIR__) . '/footer.php'; ?>
