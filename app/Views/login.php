<?php
// app/views/login.php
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
    <title>Login - RDConnect</title>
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
        .login-card {
            background: rgba(30, 41, 59, 0.6);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            width: 100%;
            max-width: 420px;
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
        }
        .form-control-custom:focus {
            background: rgba(0, 0, 0, 0.3);
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
            color: #ffffff;
        }
        .btn-login {
            background: linear-gradient(135deg, #6366f1, #a855f7);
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
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.4);
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <h1 class="brand-logo mb-1"><i class="bi bi-display me-2"></i>RDConnect</h1>
        <p class="text-secondary" style="font-size: 0.9rem;">Secure Remote Desktop Access</p>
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

    <form action="<?php echo $baseUrl; ?>/login" method="POST">
        <!-- CSRF Token -->
        <?php echo CSRF::input(); ?>

        <div class="mb-3">
            <label for="username" class="form-label text-secondary small fw-medium">Username</label>
            <div class="input-group">
                <span class="input-group-text bg-transparent border-end-0 text-secondary" style="border: 1px solid rgba(255,255,255,0.1); border-radius: 10px 0 0 10px;">
                    <i class="bi bi-person"></i>
                </span>
                <input type="text" class="form-control form-control-custom border-start-0" id="username" name="username" placeholder="Enter username" style="border-radius: 0 10px 10px 0;" required>
            </div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label text-secondary small fw-medium">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-transparent border-end-0 text-secondary" style="border: 1px solid rgba(255,255,255,0.1); border-radius: 10px 0 0 10px;">
                    <i class="bi bi-lock"></i>
                </span>
                <input type="password" class="form-control form-control-custom border-start-0 border-end-0" id="password" name="password" placeholder="Enter password" style="border-radius: 0;" required>
                <button type="button" class="btn btn-outline-secondary" id="toggle-password" style="border: 1px solid rgba(255,255,255,0.1); border-radius: 0 10px 10px 0; color: #94a3b8;">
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
</body>
</html>
