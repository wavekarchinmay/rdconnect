<?php
// app/Views/users/twofactor_wizard.php
use App\Helpers\Session;
require dirname(__DIR__) . '/header.php';
?>

<?php 
    $global2FA = \App\Models\Setting::get('twofactor_global', '0') === '1';
    $superuser = $config['superuser'] ?? 'admin';
    
    // Fetch all users to compute overall database statistics
    $allUsers = \App\Models\User::all();
    $active2FA = 0;
    $pending2FA = 0;
    $disabled2FA = 0;
    foreach ($allUsers as $u) {
        $u2fa = \App\Models\UserTwoFactor::findByUserUid($u['uid']);
        $uEnforced = $u2fa ? (bool)$u2fa['enforced'] : false;
        $uHasSecret = $u2fa ? !empty($u2fa['secret']) : false;
        if ($u['username'] === $superuser) {
            $uEnforced = !empty($config['admin_2fa_enforced']);
        }
        if ($uHasSecret) {
            $active2FA++;
        } elseif ($uEnforced) {
            $pending2FA++;
        } else {
            $disabled2FA++;
        }
    }
?>

<div class="card glass-card mb-4 border-opacity-15 border-warning">
    <div class="card-header border-bottom border-opacity-10 bg-transparent py-3 d-flex align-items-center justify-content-between">
        <h5 class="card-title fw-bold mb-0 text-white d-flex align-items-center">
            <i class="bi bi-shield-lock-fill text-warning me-2"></i>2FA Management Controls
        </h5>
        <span class="badge <?php echo $global2FA ? 'bg-success' : 'bg-danger'; ?> bg-opacity-10 <?php echo $global2FA ? 'text-success' : 'text-danger'; ?> border <?php echo $global2FA ? 'border-success' : 'border-danger'; ?> border-opacity-10 py-2 px-3 fw-bold">
            Global 2FA Status: <?php echo $global2FA ? 'ACTIVE' : 'INACTIVE'; ?>
        </span>
    </div>
    <div class="card-body p-4">
        <div class="row g-4 align-items-center">
            <div class="col-md-7 border-md-end border-opacity-10 border-white">
                <h6 class="text-white fw-bold mb-2">Google Authenticator Two-Factor Security</h6>
                <p class="text-secondary small mb-3">
                    Enforce high security across user logins. When enabled globally, users with enforced 2FA will be redirected to the 2FA Setup/Verification page upon login. You can toggle global state, modify individual enforcement via Edit User, or reset individual keys below.
                </p>
                <form action="<?php echo $baseUrl; ?>/users/twofactor/toggle" method="POST" class="d-inline">
                    <?php echo App\Helpers\CSRF::input(); ?>
                    <button type="submit" class="btn <?php echo $global2FA ? 'btn-outline-danger' : 'btn-premium'; ?> d-inline-flex align-items-center gap-1">
                        <i class="bi <?php echo $global2FA ? 'bi-shield-slash-fill' : 'bi-shield-fill-check'; ?>"></i>
                        <?php echo $global2FA ? 'Disable 2FA Globally' : 'Enable 2FA Globally'; ?>
                    </button>
                </form>
            </div>
            <div class="col-md-5">
                <h6 class="text-secondary small fw-medium mb-3 text-center text-md-start">2FA Status Summary (All Users)</h6>
                <div class="row g-3 text-center">
                    <div class="col-4">
                        <div class="p-2 rounded bg-black bg-opacity-20 border border-opacity-10 border-success">
                            <div class="fs-4 fw-bold text-success"><?php echo $active2FA; ?></div>
                            <div class="text-secondary small font-monospace" style="font-size: 0.65rem;">Active</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded bg-black bg-opacity-20 border border-opacity-10 border-warning">
                            <div class="fs-4 fw-bold text-warning"><?php echo $pending2FA; ?></div>
                            <div class="text-secondary small font-monospace" style="font-size: 0.65rem;">Pending</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded bg-black bg-opacity-20 border border-opacity-10 border-secondary">
                            <div class="fs-4 fw-bold text-secondary"><?php echo $disabled2FA; ?></div>
                            <div class="text-secondary small font-monospace" style="font-size: 0.65rem;">Disabled</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card glass-card">
    <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
        <h6 class="card-title fw-bold mb-0 text-white">User 2FA Credentials List</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Username</th>
                        <th>Role</th>
                        <th>2FA Enforced</th>
                        <th>2FA Configuration Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <?php 
                            $user2fa = \App\Models\UserTwoFactor::findByUserUid($user['uid']);
                            $enforced = $user2fa ? (bool)$user2fa['enforced'] : false;
                            $hasSecret = $user2fa ? !empty($user2fa['secret']) : false;
                            if ($user['username'] === $superuser) {
                                $enforced = !empty($config['admin_2fa_enforced']);
                            }
                        ?>
                        <tr>
                            <td class="ps-4 fw-semibold text-white">
                                <?php echo htmlspecialchars($user['username']); ?>
                            </td>
                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-10">Admin</span>
                                <?php else: ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-10">Client</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($enforced): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-10"><i class="bi bi-check-circle-fill me-1"></i>Enforced</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-10"><i class="bi bi-x-circle-fill me-1"></i>Not Enforced</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($hasSecret): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-10"><i class="bi bi-shield-fill-check me-1"></i>Configured</span>
                                <?php else: ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-10"><i class="bi bi-shield-fill-exclamation me-1"></i>Pending Setup</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <?php if ($hasSecret): ?>
                                    <form action="<?php echo $baseUrl; ?>/users/twofactor/reset/<?php echo $user['uid']; ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to reset 2FA for <?php echo htmlspecialchars($user['username']); ?>? The user will be required to setup 2FA again on next login.');">
                                        <?php echo App\Helpers\CSRF::input(); ?>
                                        <input type="hidden" name="id" value="<?php echo $user['uid']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-warning d-inline-flex align-items-center gap-1" title="Reset 2FA Credentials">
                                            <i class="bi bi-shield-lock-fill"></i> Reset 2FA
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-secondary small font-monospace">-</span>
                                <?php endif; ?>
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
