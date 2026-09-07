<?php
use App\Helpers\Session;
use App\Helpers\CSRF;
require dirname(__DIR__) . '/header.php';
$forced = !empty($forced);
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card glass-card">
            <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
                <h5 class="card-title fw-bold mb-0 text-white">
                    <i class="bi bi-key-fill text-warning me-2"></i>Change Password
                </h5>
            </div>
            <div class="card-body p-4">
                <?php if ($forced): ?>
                    <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-warning small mb-4">
                        Your administrator requires you to set a new password before you can continue.
                    </div>
                <?php endif; ?>

                <form action="<?php echo htmlspecialchars($baseUrl); ?>/profile/password" method="POST" autocomplete="off">
                    <?php echo CSRF::input(); ?>

                    <div class="mb-3">
                        <label for="current_password" class="form-label text-secondary small fw-medium">Current password</label>
                        <input type="password" class="form-control form-control-custom" id="current_password" name="current_password" required autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label text-secondary small fw-medium">New password</label>
                        <input type="password" class="form-control form-control-custom" id="new_password" name="new_password" required autocomplete="new-password" minlength="12">
                        <div class="form-text text-secondary small">At least 12 characters, including a letter and a number. Must differ from the current password.</div>
                    </div>
                    <div class="mb-4">
                        <label for="new_password_confirm" class="form-label text-secondary small fw-medium">Confirm new password</label>
                        <input type="password" class="form-control form-control-custom" id="new_password_confirm" name="new_password_confirm" required autocomplete="new-password" minlength="12">
                    </div>

                    <button type="submit" class="btn btn-premium w-100">
                        <i class="bi bi-shield-check me-1"></i>Update password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/footer.php'; ?>
