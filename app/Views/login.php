<?php
// app/views/login.php
use App\Helpers\Session;
use App\Helpers\CSRF;

$config = require dirname(__DIR__, 2) . '/config/app.php';
$baseUrl = $config['url'];
$brand = \App\Helpers\Branding::current();
$wallpaperSurface = 'login';
?>
<!DOCTYPE html>
<html lang="en" class="surface-login<?php echo !empty($brand['wallpaper_login_url']) ? ' has-wallpaper' : ''; ?>" <?php echo \App\Helpers\Theme::htmlAttrs(); ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Login - <?php echo htmlspecialchars(\App\Helpers\Branding::name()); ?></title>
    <?php require __DIR__ . '/partials/head-assets.php'; ?>
    <style>
        body {
            background: radial-gradient(circle at center, #1e293b, #0f172a);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Outfit', 'Inter', sans-serif;
        }
        .login-card {
            background: var(--panel-bg, rgba(30, 41, 59, 0.6));
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid var(--panel-border, rgba(255, 255, 255, 0.08));
            border-radius: 10px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            width: 100%;
            max-width: 420px;
            padding: 2.5rem;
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
        }
        .form-control-custom:focus {
            border-color: var(--accent-indigo, #6366f1);
            box-shadow: 0 0 0 3px rgba(var(--accent-glow-rgb, 99, 102, 241), 0.2);
            color: var(--text-primary, #ffffff);
        }
        .btn-login {
            background: linear-gradient(135deg, var(--accent-indigo, #6366f1), var(--accent-purple, #a855f7));
            border: none;
            color: white;
            padding: 0.5rem;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(var(--accent-glow-rgb, 99, 102, 241), 0.4);
        }
    </style>
    <?php require __DIR__ . '/partials/theme-assets.php'; ?>
</head>
<body class="login-pack">
<?php require __DIR__ . '/partials/wallpaper.php'; ?>

<div class="login-card">
    <div class="text-center mb-4">
        <h1 class="brand-logo mb-1 d-flex align-items-center justify-content-center gap-2">
            <?php $brand = \App\Helpers\Branding::current(); ?>
            <?php if (!empty($brand['logo_url'])): ?>
                <img src="<?php echo htmlspecialchars($brand['logo_url']); ?>" alt="" style="height: 42px; max-width: 180px; object-fit: contain;">
            <?php else: ?>
                <i class="bi bi-display me-1"></i>
            <?php endif; ?>
            <?php echo htmlspecialchars($brand['name']); ?>
        </h1>
        <p class="page-lead small mt-2">Secure Remote Desktop Access</p>
    </div>

    <form action="<?php echo $baseUrl; ?>/login" method="POST">
        <!-- CSRF Token -->
        <?php echo CSRF::input(); ?>
        <?php echo \App\Helpers\ReturnUrl::hiddenInput(); ?>

        <div class="mb-3">
            <label for="username" class="form-label text-secondary small fw-medium">Username</label>
            <div class="input-group">
                <span class="input-group-text">
                    <i class="bi bi-person"></i>
                </span>
                <input type="text" class="form-control form-control-custom" id="username" name="username" placeholder="Enter username" required>
            </div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label text-secondary small fw-medium">Password</label>
            <div class="input-group">
                <span class="input-group-text">
                    <i class="bi bi-lock"></i>
                </span>
                <input type="password" class="form-control form-control-custom" id="password" name="password" placeholder="Enter password" required>
                <button type="button" class="btn" id="toggle-password" aria-label="Show password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between mb-4">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                <label class="form-check-label text-secondary small" for="remember">Remember me</label>
            </div>
        </div>

        <button type="submit" class="btn btn-login w-100 mb-2">Sign In</button>
    </form>
</div>

<script>
    const togglePassword = document.getElementById('toggle-password');
    const passwordInput = document.getElementById('password');

    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        const eyeIcon = this.querySelector('i');
        eyeIcon.classList.toggle('bi-eye');
        eyeIcon.classList.toggle('bi-eye-slash');
    });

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
</script>
<?php require __DIR__ . '/partials/notify.php'; ?>
</body>
</html>
