<?php
// app/Views/twofactor.php
use App\Helpers\Session;
use App\Helpers\CSRF;

$config = require dirname(__DIR__, 2) . '/config/app.php';
$baseUrl = $config['url'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Authentication - RDConnect</title>
    <!-- Google Fonts - Outfit & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: radial-gradient(circle at center, #1e293b, #0f172a);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Outfit', 'Inter', sans-serif;
        }
        .tfa-card {
            background: rgba(30, 41, 59, 0.6);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            width: 100%;
            max-width: <?php echo $hasSecret ? '420px' : '480px'; ?>;
            padding: 2.5rem;
            transition: all 0.3s ease;
        }
        .brand-logo {
            font-size: 2.2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .form-control-custom {
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            letter-spacing: 0.25rem;
            font-size: 1.25rem;
            font-weight: 700;
        }
        .form-control-custom:focus {
            background: rgba(0, 0, 0, 0.3);
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
            color: #ffffff;
        }
        .btn-tfa {
            background: linear-gradient(135deg, #6366f1, #a855f7);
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
</head>
<body>

<div class="tfa-card">
    <div class="text-center mb-4">
        <h1 class="brand-logo mb-1"><i class="bi bi-shield-lock-fill me-2"></i>2-Step Verification</h1>
        <p class="text-secondary" style="font-size: 0.9rem;">
            <?php echo $hasSecret ? 'Confirm your identity' : 'Set up two-factor authentication'; ?>
        </p>
    </div>

    <!-- Alert Banners -->
    <?php if ($successMsg = Session::flash('success')): ?>
        <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success p-2 small rounded-3 mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i><?php echo htmlspecialchars($successMsg); ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMsg = Session::flash('error')): ?>
        <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger p-2 small rounded-3 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i><?php echo htmlspecialchars($errorMsg); ?>
        </div>
    <?php endif; ?>

    <form action="<?php echo $baseUrl; ?>/login/twofactor" method="POST" autocomplete="off">
        <!-- CSRF Token -->
        <?php echo CSRF::input(); ?>

        <?php if (!$hasSecret): ?>
            <!-- Setup Flow -->
            <div class="text-center mb-4">
                <div class="bg-white p-3 d-inline-block rounded-3 mb-3 border border-light border-opacity-10">
                    <img src="<?php echo $qrCodeUrl; ?>" alt="Scan QR Code" style="width: 180px; height: 180px;" />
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
            <a href="<?php echo $baseUrl; ?>/logout" class="text-secondary small text-decoration-none">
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
    setInterval(cleanupStorage, 500);

    // Auto-focus and limit code field to numbers
    const codeInput = document.getElementById('code');
    if (codeInput) {
        codeInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    }
</script>
</body>
</html>
