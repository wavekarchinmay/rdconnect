<?php
// app/Views/profile/twofactor.php
use App\Helpers\Session;
require dirname(__DIR__) . '/header.php';
$superuser = $config['superuser'] ?? 'admin';
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card glass-card">
            <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
                <h5 class="card-title fw-bold mb-0 text-white"><i class="bi bi-shield-lock-fill text-indigo me-2"></i>Two-Factor Authentication (2FA)</h5>
            </div>
            <div class="card-body p-4">
                <?php if (!$hasSecret): ?>
                    <!-- Setup Flow -->
                    <div class="text-center mb-4">
                        <p class="text-secondary small text-start">
                            Two-factor authentication adds an extra layer of security to your account by requiring a verification code from your mobile device upon logging in.
                        </p>
                        
                        <div class="bg-white p-3 d-inline-block rounded-3 my-3 border border-light border-opacity-10">
                            <div id="qr-canvas" style="width:180px;height:180px;" aria-label="Scan QR Code"></div>
                        </div>
                        
                        <p class="text-light small text-start mb-3">
                            <strong>Instructions:</strong> Scan the QR code above with your Google Authenticator or preferred MFA mobile app. If you cannot scan the code, enter this secret key manually:
                        </p>
                        <div class="bg-black bg-opacity-20 border border-opacity-15 border-white text-white font-monospace p-2 rounded-3 text-center mb-4 select-all">
                            <?php echo htmlspecialchars($secret); ?>
                        </div>
                    </div>

                    <form action="<?php echo $baseUrl; ?>/profile/twofactor/setup" method="POST" autocomplete="off">
                        <?php echo App\Helpers\CSRF::input(); ?>
                        <div class="mb-4">
                            <label for="code" class="form-label text-secondary small fw-medium text-center d-block">Enter Verification Code</label>
                            <input type="text" 
                                   class="form-control form-control-custom text-center fs-4 fw-bold" 
                                   id="code" 
                                   name="code" 
                                   placeholder="000000" 
                                   pattern="[0-9]{6}" 
                                   inputmode="numeric"
                                   maxlength="6" 
                                   style="letter-spacing: 0.25rem;"
                                   required 
                                   autofocus>
                        </div>
                        <button type="submit" class="btn btn-premium w-100"><i class="bi bi-shield-fill-check me-1"></i>Verify & Enable 2FA</button>
                    </form>
                    
                <?php else: ?>
                    <!-- Active State / Options Flow -->
                    <div class="d-flex align-items-center gap-3 p-3 bg-success bg-opacity-10 border border-success border-opacity-10 text-success rounded-3 mb-4">
                        <i class="bi bi-shield-fill-check fs-2"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Two-Factor Authentication is Active</h6>
                            <p class="mb-0 small text-secondary">Your account is secured with Google Authenticator.</p>
                        </div>
                    </div>

                    <div class="border-top border-opacity-10 border-white pt-4">
                        <h6 class="text-white fw-bold mb-3">Settings & Security Policy</h6>
                        
                        <?php if ($enforced): ?>
                            <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-warning p-3 rounded-3 mb-4" role="alert">
                                <div class="d-flex gap-2">
                                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                                    <div>
                                        <h6 class="fw-bold mb-1" style="color: inherit;">2FA is Enforced</h6>
                                        <?php if ($user['username'] === $superuser): ?>
                                            <p class="mb-0 small text-white-50">Two-Factor Authentication is enforced for the primary administrator account via the application configuration file (<code class="text-warning">config/app.php</code>).</p>
                                        <?php else: ?>
                                            <p class="mb-0 small text-white-50">Two-factor authentication is enforced on your account by administrator policy. You cannot disable it.</p>
                                        <?php endif; ?>
                                        <p class="mb-0 small mt-2 fw-medium">To disable 2FA, please contact your system administrator.</p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex flex-wrap gap-2">
                            <p class="text-secondary small mb-3">Enter your current password to disable or reset 2FA.</p>
                            <?php if (!$enforced): ?>
                                <form action="<?php echo htmlspecialchars($baseUrl); ?>/profile/twofactor/disable" method="POST" onsubmit="return confirm('Are you sure you want to disable Two-Factor Authentication? Your account security will be reduced.');" class="mb-3">
                                    <?php echo App\Helpers\CSRF::input(); ?>
                                    <div class="mb-2">
                                        <input type="password" class="form-control form-control-custom" name="current_password" placeholder="Current password" autocomplete="current-password" required>
                                    </div>
                                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-shield-fill-x me-1"></i>Disable 2FA</button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-outline-danger mb-3" disabled title="Cannot disable enforced 2FA"><i class="bi bi-shield-fill-x me-1"></i>Disable 2FA</button>
                            <?php endif; ?>

                            <form action="<?php echo htmlspecialchars($baseUrl); ?>/profile/twofactor/reset" method="POST" onsubmit="return confirm('Are you sure you want to reset and re-configure your 2FA credentials? This will clear your current authenticator key and let you register a new device.');">
                                <?php echo App\Helpers\CSRF::input(); ?>
                                <div class="mb-2">
                                    <input type="password" class="form-control form-control-custom" name="current_password" placeholder="Current password" autocomplete="current-password" required>
                                </div>
                                <button type="submit" class="btn btn-outline-warning"><i class="bi bi-arrow-repeat me-1"></i>Reset & Re-register Device</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    // Limit input to numbers
    const codeInput = document.getElementById('code');
    if (codeInput) {
        codeInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    }
    <?php if (!$hasSecret && !empty($qrCodeUrl)): ?>
    function drawQr() {
        const el = document.getElementById('qr-canvas');
        if (window.QRCode && el && !el.getAttribute('data-qr-ready')) {
            el.setAttribute('data-qr-ready', '1');
            new QRCode(el, {
                text: <?php echo json_encode($qrCodeUrl); ?>,
                width: 180,
                height: 180,
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    }
    if (window.QRCode) {
        drawQr();
    } else {
        const s = document.createElement('script');
        s.src = <?php echo json_encode(rtrim($baseUrl, '/') . '/assets/js/qrcode.min.js'); ?>;
        s.onload = drawQr;
        document.head.appendChild(s);
    }
    <?php endif; ?>
</script>

<?php require dirname(__DIR__) . '/footer.php'; ?>
