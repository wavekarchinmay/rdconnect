<!DOCTYPE html>
<html lang="en" <?php echo \App\Helpers\Theme::htmlAttrs(); ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    <?php require __DIR__ . '/partials/head-assets.php'; ?>
    <style>
        body {
            background: radial-gradient(circle at center, #1e293b, #0f172a);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .error-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 90%;
            padding: 2.5rem;
            text-align: center;
        }
        .error-code {
            font-size: 6rem;
            font-weight: 800;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }
    </style>
    <?php require __DIR__ . '/partials/theme-assets.php'; ?>
</head>
<body>
    <div class="error-card">
        <div class="error-code">404</div>
        <h3 class="mb-3 text-white">Oops! Page Not Found</h3>
        <p class="text-secondary mb-4">The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.</p>
        <a href="index.php" class="btn btn-indigo px-4 py-2 text-white" style="background: #6366f1;">Back to Dashboard</a>
    </div>
<?php require __DIR__ . '/partials/notify.php'; ?>
</body>
</html>
