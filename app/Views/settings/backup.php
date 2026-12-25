<?php
require dirname(__DIR__) . '/header.php';
use App\Helpers\CSRF;
?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card glass-card h-100">
            <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
                <h5 class="card-title fw-bold mb-0"><i class="bi bi-download me-2"></i>Export configuration</h5>
            </div>
            <div class="card-body p-4">
                <div class="rounded-3 p-3 mb-4" style="background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.28); color: #fcd34d;">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Encryption key required</div>
                    <div class="small" style="color: inherit; opacity: 0.9;">
                        Connection passwords and 2FA secrets stay encrypted with <code>APP_KEY</code> or <code>config/app_key.php</code>.
                        Copy that file (or its key value) before you restore this backup on another server.
                        Without it, passwords cannot be decrypted. Current key fingerprint:
                        <code><?php echo htmlspecialchars($keyFingerprint); ?></code>
                    </div>
                </div>

                <form action="<?php echo htmlspecialchars($baseUrl); ?>/settings/backup/export" method="POST" data-no-ajax>
                    <?php echo CSRF::input(); ?>
                    <p class="text-secondary small mb-3">Choose what to include:</p>
                    <?php foreach ($sections as $key => $label): ?>
                        <?php if (strpos($key, 'logs_') === 0) continue; ?>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="sections[]" value="<?php echo htmlspecialchars($key); ?>" id="ex-<?php echo htmlspecialchars($key); ?>" checked>
                            <label class="form-check-label text-light small" for="ex-<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($label); ?></label>
                        </div>
                    <?php endforeach; ?>
                    <div class="mt-3 mb-2 text-secondary small fw-semibold text-uppercase" style="letter-spacing: .04em;">Logs</div>
                    <?php foreach ($sections as $key => $label): ?>
                        <?php if (strpos($key, 'logs_') !== 0) continue; ?>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="sections[]" value="<?php echo htmlspecialchars($key); ?>" id="ex-<?php echo htmlspecialchars($key); ?>">
                            <label class="form-check-label text-light small" for="ex-<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($label); ?></label>
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-primary mt-3">
                        <i class="bi bi-download me-1"></i>Download backup
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card glass-card h-100">
            <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
                <h5 class="card-title fw-bold mb-0"><i class="bi bi-upload me-2"></i>Restore configuration</h5>
            </div>
            <div class="card-body p-4">
                <p class="text-secondary small mb-3">Selected sections replace existing data. Login sessions are never imported.</p>
                <form action="<?php echo htmlspecialchars($baseUrl); ?>/settings/backup/import" method="POST" enctype="multipart/form-data" data-no-ajax>
                    <?php echo CSRF::input(); ?>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-medium">Backup file</label>
                        <input type="file" class="form-control form-control-custom" name="backup_file" accept=".json,application/json" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-medium">Encryption key from the source server</label>
                        <textarea class="form-control form-control-custom font-monospace" name="app_key" rows="3" required placeholder="Paste config/app_key.php contents or the key string"></textarea>
                    </div>
                    <p class="text-secondary small mb-2">Restore these sections:</p>
                    <?php foreach ($sections as $key => $label): ?>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="sections[]" value="<?php echo htmlspecialchars($key); ?>" id="im-<?php echo htmlspecialchars($key); ?>" checked>
                            <label class="form-check-label text-light small" for="im-<?php echo htmlspecialchars($key); ?>"><?php echo htmlspecialchars($label); ?></label>
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" class="btn btn-warning mt-3" onclick="return confirm('This will replace the selected data on this server. Continue?');">
                        <i class="bi bi-upload me-1"></i>Restore backup
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require dirname(__DIR__) . '/footer.php'; ?>
