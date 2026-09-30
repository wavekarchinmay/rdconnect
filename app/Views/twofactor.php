<?php
// app/Views/twofactor.php
use App\Helpers\Session;
use App\Helpers\CSRF;

$config = require dirname(__DIR__, 2) . '/config/app.php';
$baseUrl = $config['url'];
?>
<!DOCTYPE html>
<html lang="en" class="surface-login<?php echo !empty(\App\Helpers\Branding::current()['wallpaper_login_url']) ? ' has-wallpaper' : ''; ?>" <?php echo \App\Helpers\Theme::htmlAttrs(); ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Two-Factor Authentication - <?php echo htmlspecialchars(\App\Helpers\Branding::name()); ?></title>
    <?php require __DIR__ . '/partials/head-assets.php'; ?>
    <style>
        body {
            background: radial-gradient(circle at center, #1e293b, #0f172a);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: safe center;
            justify-content: center;
            padding: max(1rem, env(safe-area-inset-top)) max(1rem, env(safe-area-inset-right)) max(1rem, env(safe-area-inset-bottom)) max(1rem, env(safe-area-inset-left));
            font-family: 'Outfit', 'Inter', sans-serif;
        }
        .tfa-card {
            background: var(--panel-bg, rgba(30, 41, 59, 0.6));
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid var(--panel-border, rgba(255, 255, 255, 0.08));
            border-radius: 10px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            width: 100%;
            max-width: <?php echo $hasSecret ? '420px' : '480px'; ?>;
            padding: clamp(1.25rem, 5vw, 2.5rem);
            transition: all 0.3s ease;
            color: var(--text-primary, #f8fafc);
        }
        .brand-logo {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--accent-indigo, #6366f1);
        }
        .form-control-custom {
            background: var(--panel-bg, rgba(0, 0, 0, 0.2));
            border: 1px solid var(--panel-border, rgba(255, 255, 255, 0.1));
            color: var(--text-primary, #ffffff);
            border-radius: 10px;
            padding: 0.75rem 1rem;
            letter-spacing: 0.25rem;
            font-size: 1.25rem;
            font-weight: 700;
        }
        .form-control-custom:focus {
            border-color: var(--accent-indigo, #6366f1);
            box-shadow: 0 0 0 3px rgba(var(--accent-glow-rgb, 99, 102, 241), 0.2);
            color: var(--text-primary, #ffffff);
        }
        .btn-tfa {
            background: linear-gradient(135deg, var(--accent-indigo, #6366f1), var(--accent-purple, #a855f7));
            border: none;
            color: white;
            padding: 0.75rem;
            font-size: 0.9rem;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        .btn-tfa:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.4);
        }
        .secret-box {
            background: rgba(0, 0, 0, 0.2);
            border: 1px dashed rgba(255, 255, 255, 0.15);
            font-size: 1rem;
            letter-spacing: 0.1rem;
        }
    </style>
    <?php require __DIR__ . '/partials/theme-assets.php'; ?>
</head>
<body class="login-pack tfa-auth-screen">
<?php $wallpaperSurface = 'login'; $brand = \App\Helpers\Branding::current(); require __DIR__ . '/partials/wallpaper.php'; ?>

<div class="tfa-card">
    <div class="text-center mb-4">
        <h1 class="brand-logo mb-1"><i class="bi bi-shield-lock-fill me-2"></i>2-Step Verification</h1>
        <p class="page-lead small mt-2">
            <?php echo $hasSecret ? 'Confirm your identity' : 'Set up two-factor authentication'; ?>
        </p>
    </div>

    <form action="<?php echo $baseUrl; ?>/login/twofactor" method="POST" autocomplete="off">
        <!-- CSRF Token -->
        <?php echo CSRF::input(); ?>
        <?php echo \App\Helpers\ReturnUrl::hiddenInput(); ?>

        <?php if (!$hasSecret): ?>
            <!-- Setup Flow -->
            <div class="text-center mb-4">
                <div class="bg-white p-3 d-inline-block rounded-3 mb-3 border border-light border-opacity-10">
                    <div id="qr-canvas" style="width:180px;height:180px;" aria-label="Scan QR Code"></div>
                </div>
                <p class="text-light small text-start mb-3">
                    <strong>Instructions:</strong> Scan the QR code above with your Google Authenticator (or similar) mobile app. If you cannot scan the code, enter this secret key manually:
                </p>
                <div class="secret-box text-white font-monospace p-2 rounded-3 text-center mb-3 select-all">
                    <?php echo htmlspecialchars($secret); ?>
                </div>
            </div>
        <?php else: ?>
            <!-- Regular Verification Flow -->
            <p class="text-light small text-center mb-4">
                Please enter the 6-digit security code generated by your Authenticator app for account <strong><?php echo htmlspecialchars($user['username']); ?></strong>.
            </p>
        <?php endif; ?>

        <div class="mb-4">
            <label for="code" class="form-label text-secondary small fw-medium text-center d-block">Authentication Code</label>
            <input type="text" 
                   class="form-control form-control-custom text-center" 
                   id="code" 
                   name="code" 
                   placeholder="000000" 
                   pattern="[0-9]{6}" 
                   inputmode="numeric"
                   maxlength="6" 
                   required 
                   autofocus>
        </div>

        <button type="submit" class="btn btn-tfa w-100 mb-3">
            <?php echo $hasSecret ? 'Verify & Login' : 'Verify & Complete Setup'; ?>
        </button>
        
        <div class="text-center">
            <a href="<?php echo htmlspecialchars(\App\Helpers\ReturnUrl::loginUrl($config, \App\Helpers\ReturnUrl::fromInput())); ?>" class="text-secondary small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Cancel & Return to Login
            </a>
        </div>
    </form>
</div>

<script>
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

    // Auto-focus and limit code field to numbers
    const codeInput = document.getElementById('code');
    if (codeInput) {
        codeInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    }

</script>
<?php if (!$hasSecret && !empty($qrCodeUrl)): ?>
<script src="<?php echo htmlspecialchars(rtrim($baseUrl, '/')); ?>/assets/js/qrcode.min.js"></script>
<script>
    new QRCode(document.getElementById('qr-canvas'), {
        text: <?php echo json_encode($qrCodeUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        width: 180,
        height: 180,
        correctLevel: QRCode.CorrectLevel.M
    });
</script>
<?php endif; ?>
<?php require __DIR__ . '/partials/notify.php'; ?>
</body>
</html>
