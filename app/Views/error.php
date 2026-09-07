<!DOCTYPE html>
<html lang="en" <?php echo \App\Helpers\Theme::htmlAttrs(); ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Error - <?php echo htmlspecialchars(\App\Helpers\Branding::name()); ?></title>
    <?php require __DIR__ . '/partials/head-assets.php'; ?>
    <style>
        body {
            background: radial-gradient(circle at center, #1e293b, #0f172a);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
            color: #f8fafc;
            padding: 2rem 1rem;
            margin: 0;
        }
        .error-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            max-width: <?php echo $isDev ? '850px' : '500px'; ?>;
            width: 100%;
            padding: 2.5rem;
            text-align: <?php echo $isDev ? 'left' : 'center'; ?>;
        }
        .error-title {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            background: linear-gradient(135deg, #f43f5e, #fb7185);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .data-kv {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }
        .data-kv .data-row {
            display: grid;
            grid-template-columns: 7.5rem minmax(0, 1fr);
            gap: 0.35rem 1rem;
            align-items: start;
        }
        .trace-panel {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 1rem;
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
            font-size: 0.825rem;
            max-height: 350px;
            overflow-y: auto;
            color: #cbd5e1;
            white-space: pre-wrap;
            word-break: break-all;
        }
        .btn-indigo {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            border: none;
            transition: all 0.2s ease-in-out;
        }
        .btn-indigo:hover {
            opacity: 0.95;
            transform: translateY(-1px);
        }
    </style>
    <?php require __DIR__ . '/partials/theme-assets.php'; ?>
</head>
<body>
    <div class="error-card">
        <?php if (!$isDev): ?>
            <!-- Production view -->
            <div class="mb-4">
                <i class="bi bi-exclamation-triangle-fill" style="font-size: 4.5rem; color: #f43f5e; display: inline-block;"></i>
            </div>
            <h2 class="error-title mb-3">Something Went Wrong!</h2>
            <p class="text-secondary mb-4" style="line-height: 1.6; font-size: 1.025rem;">
                An unexpected error occurred during execution. Please try again later or contact your system administrator if the issue persists.
            </p>
            <a href="<?php echo htmlspecialchars($baseUrl); ?>/dashboard" class="btn btn-indigo px-4 py-2.5 text-white rounded-3">
                <i class="bi bi-house-door me-2"></i>Back to Dashboard
            </a>
        <?php else: ?>
            <!-- Development view -->
            <div class="d-flex align-items-center gap-3 mb-4">
                <i class="bi bi-bug-fill" style="color: #f43f5e !important; font-size: 2.5rem;"></i>
                <div>
                    <h3 class="error-title mb-0">Runtime Exception</h3>
                    <p class="text-secondary mb-0 small" style="font-weight: 500;">Development Mode Enabled</p>
                </div>
            </div>
            
            <div class="data-list data-kv mb-4">
                <div class="data-row">
                    <div class="data-cell text-secondary fw-semibold">Type</div>
                    <div class="data-cell font-monospace text-warning"><?php echo htmlspecialchars($class); ?></div>
                </div>
                <div class="data-row">
                    <div class="data-cell text-secondary fw-semibold">Message</div>
                    <div class="data-cell fw-medium text-white" style="word-break: break-all;"><?php echo htmlspecialchars($message); ?></div>
                </div>
                <div class="data-row">
                    <div class="data-cell text-secondary fw-semibold">File</div>
                    <div class="data-cell font-monospace text-info" style="word-break: break-all;"><?php echo htmlspecialchars($file); ?></div>
                </div>
                <div class="data-row">
                    <div class="data-cell text-secondary fw-semibold">Line</div>
                    <div class="data-cell font-monospace text-info"><?php echo htmlspecialchars($line); ?></div>
                </div>
            </div>

            <h6 class="text-secondary fw-semibold mb-2">Stack Trace</h6>
            <pre class="trace-panel mb-4"><?php echo htmlspecialchars($trace); ?></pre>

            <div class="d-flex gap-3">
                <a href="<?php echo htmlspecialchars($baseUrl); ?>/dashboard" class="btn btn-indigo px-4 py-2.5 text-white rounded-3">
                    <i class="bi bi-house-door me-2"></i>Back to Dashboard
                </a>
                <button onclick="window.location.reload();" class="btn btn-outline-secondary border-secondary border-opacity-20 px-4 py-2.5 text-white-50 rounded-3" style="background: rgba(255,255,255,0.02);">
                    <i class="bi bi-arrow-clockwise me-2"></i>Retry
                </button>
            </div>
        <?php endif; ?>
    </div>
<?php require __DIR__ . '/partials/notify.php'; ?>
</body>
</html>
