<?php
// app/views/viewer.php
use App\Helpers\Session;

$theme = Session::get('theme', 'dark');
$themeStyle = Session::get('theme_style', 'indigo');
$config = require dirname(__DIR__, 2) . '/config/app.php';
$baseUrl = $config['url'];
?>
<!DOCTYPE html>
<html lang="en" <?php echo \App\Helpers\Theme::htmlAttrs(); ?> class="h-100">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Viewer - <?php echo htmlspecialchars($connection['name']); ?></title>
    <?php require __DIR__ . '/partials/head-assets.php'; ?>
    <?php if (empty(\App\Helpers\Branding::current()['icon_url'])): ?>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect fill='%236366f1' width='32' height='32' rx='6'/%3E%3Cpath fill='%23fff' d='M8 10h16v12H8z'/%3E%3C/svg%3E">
    <?php endif; ?>
    <link href="<?php echo htmlspecialchars($baseUrl); ?>/assets/css/style.css" rel="stylesheet">
    <?php require __DIR__ . '/partials/theme-assets.php'; ?>
    <style>
        body.viewer-body,
        html {
            height: 100% !important;
            margin: 0;
            overflow: hidden !important;
            background: #000;
            font-family: 'Outfit', 'Inter', system-ui, -apple-system, sans-serif;
        }

        #viewer-container {
            position: relative;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        .viewer-toolbar {
            position: fixed;
            top: 0;
            left: 50%;
            transform: translate(-50%, -105%); /* Slide up completely by default */
            z-index: 1001; /* Must be on top of handle */
            width: auto;
            min-width: 450px;
            max-width: 90%;
            padding: 0.3rem 1rem;
            border-bottom-left-radius: 10px;
            border-bottom-right-radius: 10px;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px) saturate(190%);
            -webkit-backdrop-filter: blur(20px) saturate(190%);
            border: 1px solid rgba(0, 0, 0, 0.15);
            border-top: none;
            box-shadow: none; /* No shadow when hidden to prevent edge bleeding */
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #0f172a;
            /* Transition transform and box-shadow for smooth slide down */
            transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.35s ease;
        }

        .viewer-toolbar.show-toolbar {
            transform: translate(-50%, 0) !important;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
        }

        .viewer-toolbar h6,
        .viewer-toolbar span:not(.protocol-badge):not(.badge),
        .viewer-toolbar div:not(.status-dot) {
            color: #0f172a !important;
        }

        .viewer-toolbar i:not(.text-danger):not(.text-success) {
            color: #475569 !important;
        }

        .viewer-toolbar .protocol-badge.rdp {
            color: #1d4ed8 !important;
            background: rgba(29, 78, 216, 0.1) !important;
            border: 1px solid rgba(29, 78, 216, 0.15) !important;
        }

        .viewer-toolbar .protocol-badge.vnc {
            color: #047857 !important;
            background: rgba(4, 120, 87, 0.1) !important;
            border: 1px solid rgba(4, 120, 87, 0.15) !important;
        }

        .viewer-toolbar .protocol-badge.ssh {
            color: #b45309 !important;
            background: rgba(180, 83, 9, 0.1) !important;
            border: 1px solid rgba(180, 83, 9, 0.15) !important;
        }

        .viewer-iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
            background: #000;
            z-index: 1;
        }

        .hover-bg-danger-soft {
            transition: var(--transition-smooth);
        }

        .hover-bg-danger-soft:hover {
            background: rgba(220, 53, 69, 0.15) !important;
            color: #dc3545 !important;
        }

        .viewer-btn-outline {
            background: transparent;
            border: 1px solid rgba(0, 0, 0, 0.15);
            color: #475569 !important;
            transition: var(--transition-smooth);
        }

        .viewer-btn-outline:hover {
            background: rgba(0, 0, 0, 0.05);
            color: #0f172a !important;
        }

        .viewer-btn-outline i {
            color: #475569 !important;
        }

        .viewer-btn-outline.btn-active-state {
            background: rgba(99, 102, 241, 0.15) !important;
            border-color: rgba(99, 102, 241, 0.35) !important;
            color: #6366f1 !important;
        }

        .viewer-btn-outline.btn-active-state i {
            color: #6366f1 !important;
        }

        .viewer-toolbar #destroy-btn {
            background: transparent;
            border: none;
            color: #dc3545 !important;
            transition: var(--transition-smooth);
        }

        .viewer-toolbar #destroy-btn:hover {
            background: rgba(220, 53, 69, 0.12) !important;
            color: #dc3545 !important;
        }

        .viewer-toolbar #destroy-btn i {
            color: #dc3545 !important;
            font-size: 0.95rem !important;
        }

        .viewer-btn-compact {
            width: 28px !important;
            height: 28px !important;
            padding: 0 !important;
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem !important;
            border-radius: 6px !important;
        }

        .viewer-btn-compact i {
            font-size: 0.85rem !important;
        }

        /* Top hover sensor (restricted to handle width) */
        #top-hover-sensor {
            position: fixed;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 12px;
            z-index: 999;
            background: transparent;
            pointer-events: all;
        }

        /* Slide-down handle/trigger */
        #toolbar-handle {
            position: fixed;
            top: 0;
            left: 50%;
            transform: translate(-50%, -100%);
            z-index: 1000;
            width: 80px;
            height: 20px;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px) saturate(190%);
            -webkit-backdrop-filter: blur(10px) saturate(190%);
            border: 1px solid rgba(0, 0, 0, 0.15);
            border-top: none;
            border-bottom-left-radius: 12px;
            border-bottom-right-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            cursor: pointer;
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.2s;
        }

        #toolbar-handle:hover {
            background: rgba(255, 255, 255, 0.95);
            color: var(--accent-indigo);
        }

        #top-hover-sensor:hover ~ #toolbar-handle,
        #toolbar-handle:hover {
            transform: translate(-50%, 0);
        }

        /* Hide handle when toolbar is visible/slid down */
        .viewer-toolbar.show-toolbar ~ #toolbar-handle {
            transform: translate(-50%, -100%) !important;
        }

        /* Light/Dark mode compatibility for the toolbar & handle */
        [data-bs-theme="dark"] .viewer-toolbar {
            background: rgba(15, 22, 42, 0.85);
            border-color: rgba(255, 255, 255, 0.1);
            box-shadow: none; /* No shadow when hidden */
        }

        [data-bs-theme="dark"] .viewer-toolbar.show-toolbar {
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.5);
        }

        [data-bs-theme="dark"] .viewer-toolbar h6,
        [data-bs-theme="dark"] .viewer-toolbar span:not(.protocol-badge):not(.badge),
        [data-bs-theme="dark"] .viewer-toolbar div:not(.status-dot) {
            color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .viewer-toolbar i:not(.text-danger):not(.text-success) {
            color: #94a3b8 !important;
        }

        [data-bs-theme="dark"] .viewer-btn-outline {
            border-color: rgba(255, 255, 255, 0.15);
            color: #94a3b8 !important;
        }

        [data-bs-theme="dark"] .viewer-btn-outline:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .viewer-btn-outline i {
            color: #94a3b8 !important;
        }

        [data-bs-theme="dark"] #toolbar-handle {
            background: rgba(15, 22, 42, 0.85);
            border-color: rgba(255, 255, 255, 0.1);
            color: #94a3b8;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
        }

        [data-bs-theme="dark"] #toolbar-handle:hover {
            background: rgba(30, 41, 59, 0.95);
            color: #6366f1;
        }

        /* Drag and Drop Overlay CSS */
        #drop-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(9, 11, 22, 0.75);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 1500;
            display: none;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        #drop-overlay.d-flex {
            display: flex !important;
        }

        .drop-zone-card {
            border: 2px dashed rgba(255, 255, 255, 0.3);
            background: rgba(15, 22, 42, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-radius: 16px;
            padding: 2.5rem;
            max-width: 450px;
            width: 90%;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.5);
            transform: scale(0.9);
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        #drop-overlay.d-flex .drop-zone-card {
            transform: scale(1);
        }

        .drop-icon-wrapper {
            width: 80px;
            height: 80px;
            border-radius: 24px;
            background: rgba(99, 102, 241, 0.15);
            color: #6366f1;
            border: 1px solid rgba(99, 102, 241, 0.25);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            animation: float-slow 3s ease-in-out infinite;
        }

        @keyframes float-slow {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-8px);
            }
        }

        #session-loading {
            position: absolute;
            inset: 0;
            z-index: 1400;
            background: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
        }

        /* Tablet + phone: Microsoft RD-style compact centered chip */
        @media (max-width: 1024px) {
            .viewer-toolbar {
                width: auto !important;
                min-width: 0 !important;
                max-width: none !important;
                left: 50%;
                padding: 4px 6px;
                padding-top: calc(4px + env(safe-area-inset-top, 0px));
                gap: 2px;
                justify-content: center;
                border-radius: 0 0 12px 12px;
            }

            .viewer-toolbar-title .protocol-badge,
            #timeout-timer,
            #collapse-toolbar-btn {
                display: none !important;
            }

            .viewer-toolbar-title span:not(.protocol-badge) {
                max-width: 7rem;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                display: inline-block;
            }

            .viewer-btn-compact {
                width: 36px !important;
                height: 36px !important;
            }

            .viewer-btn-compact i {
                font-size: 1rem !important;
            }

            #toolbar-handle {
                top: env(safe-area-inset-top, 0px);
                width: 48px;
                height: 14px;
                border-bottom-left-radius: 8px;
                border-bottom-right-radius: 8px;
            }

            #top-hover-sensor {
                top: env(safe-area-inset-top, 0px);
                width: 48px;
                height: 18px;
            }
        }

        /* Phone: icons only */
        @media (max-width: 767px) {
            .viewer-toolbar-title {
                display: none !important;
            }

            .viewer-toolbar {
                padding: 3px 4px;
                padding-top: calc(3px + env(safe-area-inset-top, 0px));
            }

            .viewer-btn-compact {
                width: 32px !important;
                height: 32px !important;
            }

            .viewer-overlay-actions {
                flex-direction: column !important;
                width: 100%;
            }

            .viewer-overlay-actions .btn {
                width: 100%;
                justify-content: center;
            }

            #disconnect-overlay .card {
                max-width: calc(100vw - 2rem) !important;
                margin: 0 0.75rem;
            }
        }
    </style>
</head>

<body class="viewer-body">

    <div id="viewer-container">
        <!-- Hover Sensor for the top 10% of the screen -->
        <div id="top-hover-sensor"></div>

        <!-- Toolbar -->
        <div class="viewer-toolbar">
            <div class="d-flex align-items-center gap-2 viewer-toolbar-title">
                <h6 class="mb-0 fw-bold d-inline-flex align-items-center gap-2" style="font-size: 0.85rem !important;">
                    <i class="bi bi-pc-display fs-6" style="color: var(--accent-indigo); font-size: 1rem !important;"></i>
                    <span><?php echo htmlspecialchars($connection['name']); ?></span>
                    <span class="protocol-badge <?php echo htmlspecialchars(\App\Helpers\Security::protocolClass($connection['protocol'] ?? '')); ?>"
                        style="padding: 0.12rem 0.4rem; font-size: 0.6rem; border-radius: 4px; font-weight: 800;">
                        <?php echo htmlspecialchars(\App\Helpers\Security::protocolClass($connection['protocol'] ?? '')); ?>
                    </span>
                </h6>
            </div>

            <!-- Toolbar Right: Status, Fullscreen & Inactivity -->
            <div class="d-flex align-items-center gap-2">
                <span
                    class="badge bg-danger bg-opacity-15 text-danger border border-danger border-opacity-20 py-1 px-2 rounded-2 fw-semibold"
                    style="font-size: 0.75rem !important; padding: 0.2rem 0.45rem !important;"
                    id="timeout-timer">
                    <i class="bi bi-clock-fill me-1"></i>Idle: 20:00
                </span>

                <button class="btn btn-sm viewer-btn-outline viewer-btn-compact d-flex align-items-center justify-content-center"
                    id="keyboard-btn" title="Toggle Keyboard">
                    <i class="bi bi-keyboard-fill"></i>
                </button>

                <button class="btn btn-sm viewer-btn-outline viewer-btn-compact d-flex align-items-center justify-content-center"
                    id="fullscreen-btn" title="Toggle Fullscreen">
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>

                <button type="button"
                    class="btn btn-sm viewer-btn-outline viewer-btn-compact text-danger hover-bg-danger-soft"
                    id="destroy-btn" title="Disconnect">
                    <i class="bi bi-power"></i>
                </button>

                <button class="btn btn-sm viewer-btn-outline viewer-btn-compact d-flex align-items-center justify-content-center"
                    id="collapse-toolbar-btn" title="Hide Toolbar">
                    <i class="bi bi-chevron-up"></i>
                </button>
            </div>
        </div>

        <!-- Slide-down Trigger Handle -->
        <div id="toolbar-handle">
            <i class="bi bi-chevron-down" style="font-size: 0.85rem; line-height: 1;"></i>
        </div>

        <!-- RDConnect Stream IFrame -->
        <iframe src="about:blank" class="viewer-iframe" id="rdc-iframe"
            allow="clipboard-read; clipboard-write; fullscreen"></iframe>

        <div id="session-loading">
            <div class="text-center">
                <div class="spinner-border text-light mb-3" role="status" aria-hidden="true"></div>
                <div class="small">Starting secure session…</div>
            </div>
        </div>

        <!-- Drag & Drop Upload Overlay -->
        <div id="drop-overlay">
            <div class="drop-zone-card">
                <div class="drop-icon-wrapper">
                    <i class="bi bi-cloud-arrow-up-fill fs-1"></i>
                </div>
                <h4 class="fw-bold mb-2 text-white">Upload Files</h4>
                <p class="text-white-50 mb-0 small">
                    Drop your files here to instantly upload them to your remote session
                </p>
            </div>
        </div>

        <!-- Disconnect Overlay Card -->
        <div id="disconnect-overlay"
            class="position-fixed top-0 start-0 w-100 h-100 d-none justify-content-center align-items-center"
            style="background: rgba(9, 11, 22, 0.88); backdrop-filter: blur(20px) saturate(180%); -webkit-backdrop-filter: blur(20px) saturate(180%); z-index: 2000;">
            <div class="card glass-card p-4 p-md-5 text-center shadow-lg border border-danger border-opacity-20 mx-3"
                style="max-width: 500px; background: rgba(15, 22, 42, 0.75);">
                <div class="premium-icon-wrapper mx-auto mb-4 d-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger animate-pulse"
                    style="width: 80px; height: 80px; border-radius: 24px; border: 1px solid rgba(220, 53, 69, 0.25); box-shadow: 0 8px 24px rgba(220, 53, 69, 0.15);">
                    <i class="bi bi-exclamation-triangle-fill fs-1 text-danger"></i>
                </div>
                <h3 class="fw-bold mb-3 text-white">Session Disconnected</h3>
                <p class="text-secondary mb-4 small" style="line-height: 1.6;">
                    Your remote terminal session has closed unexpectedly, or your login credentials expired. The dynamic
                    access session has been terminated.
                </p>
                <div class="d-flex justify-content-center gap-3 viewer-overlay-actions">
                    <a href="<?php echo htmlspecialchars($baseUrl); ?>/dashboard"
                        class="btn btn-outline-light border-opacity-10 px-4 py-2.5 rounded-3 d-flex align-items-center gap-2">
                        <i class="bi bi-grid-1x2-fill"></i> Dashboard
                    </a>
                    <a href="<?php echo htmlspecialchars($baseUrl); ?>/connections/launch/<?php echo htmlspecialchars($connection['rid']); ?>"
                        class="btn btn-premium px-4 py-2.5 rounded-3 d-flex align-items-center gap-2">
                        <i class="bi bi-arrow-clockwise"></i> Reconnect
                    </a>
                </div>
            </div>
        </div>

        <!-- Inactivity Warning Modal -->
        <div class="modal fade" id="inactivityModal" tabindex="-1" aria-labelledby="inactivityModalLabel"
            aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content glass-card border-danger">
                    <div class="modal-header border-bottom border-opacity-10 bg-transparent py-3">
                        <h5 class="modal-title fw-bold text-white" id="inactivityModalLabel"><i
                                class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Inactivity Warning</h5>
                    </div>
                    <div class="modal-body bg-transparent p-4">
                        <p class="mb-0 text-white-50">Your session has been idle. You will be logged out in <span
                                id="modal-countdown" class="fw-bold text-danger">60</span> seconds due to inactivity.
                        </p>
                    </div>
                    <div class="modal-footer border-top border-opacity-10 bg-transparent">
                        <button type="button" class="btn btn-premium px-4" id="keep-active-btn">Keep Connection
                            Active</button>
                    </div>
                </div>
            </div>
        </div>


    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="<?php echo htmlspecialchars(rtrim($baseUrl, '/')); ?>/assets/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const iframe = document.getElementById("rdc-iframe");
            let dragListenersInterval = null;
            const container = document.getElementById("viewer-container");
            const fullscreenBtn = document.getElementById("fullscreen-btn");
            const isIos = /iP(hone|od|ad)/.test(navigator.userAgent)
                || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            if (fullscreenBtn && isIos) {
                fullscreenBtn.style.display = 'none';
            }
            const sessionLoading = document.getElementById("session-loading");
            const connectionRid = <?php echo json_encode($connection['rid']); ?>;

            function appUrl(path) {
                const suffix = path.charAt(0) === '/' ? path : '/' + path;
                const base = <?php echo json_encode(rtrim($baseUrl, '/')); ?>;
                try {
                    const u = new URL(base + suffix);
                    if (window.location.protocol === 'https:' && u.protocol === 'http:') {
                        u.protocol = 'https:';
                    }
                    return u.href;
                } catch (e) {
                    return suffix;
                }
            }

            function loginUrlWithReturn() {
                return appUrl('/login') + '?redirect=' + encodeURIComponent(
                    btoa('/connections/launch/' + connectionRid).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
                );
            }

            function getInnerGuacFrame() {
                try {
                    return iframe.contentDocument?.getElementById("inner-iframe") ||
                        iframe.contentWindow?.document?.getElementById("inner-iframe") || null;
                } catch (e) {
                    return null;
                }
            }

            function innerClientReady() {
                try {
                    const inner = getInnerGuacFrame();
                    if (!inner) return false;
                    const hash = String(inner.contentWindow?.location?.hash || '');
                    return hash.indexOf('/client/') !== -1;
                } catch (e) {
                    return false;
                }
            }

            function looksLikeGuacLogin() {
                try {
                    const inner = getInnerGuacFrame();
                    if (!inner) return false;
                    const win = inner.contentWindow;
                    const doc = inner.contentDocument || win?.document;
                    if (!win || !doc) return false;
                    const hash = String(win.location.hash || '');
                    if (hash.indexOf('/client/') !== -1) {
                        return false;
                    }
                    if (doc.querySelector('input[name="username"], input[type="password"], .login-ui, guac-client-ui .login')) {
                        return true;
                    }
                    const href = String(win.location.href || '');
                    if (/#\/?$/.test(href) || /#\/login/i.test(href)) {
                        return doc.body && doc.body.innerText && /password|username|login/i.test(doc.body.innerText);
                    }
                    return false;
                } catch (e) {
                    return false;
                }
            }

            function hideSessionLoading() {
                if (sessionLoading) {
                    sessionLoading.style.display = 'none';
                }
            }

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

            // Run cleanup immediately
            cleanupStorage();

            // Periodically clean up storage while this page is open to capture any runtime writes
            const storageCleanupInterval = setInterval(cleanupStorage, 200);

            // Mask and secure the raw remote URL using a Blob URL wrapper inside the iframe.
            // Always match the current page origin so HTTPS frontends never load http:// rdservice (mixed content).
            const actualUrl = (function () {
                const raw = <?php echo json_encode($iframeUrl, JSON_UNESCAPED_SLASHES); ?>;
                try {
                    const u = new URL(raw, window.location.href);
                    u.protocol = window.location.protocol;
                    u.host = window.location.host;
                    return u.href;
                } catch (e) {
                    return raw;
                }
            })();
            const blobHtml = `<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        html, body, iframe {
            margin: 0; padding: 0; width: 100%; height: 100%; border: none; overflow: hidden; background: #000;
        }
    </style>
</head>
<body>
    <iframe id="inner-iframe" src="${actualUrl}" allow="clipboard-read; clipboard-write; fullscreen"></iframe>
    <script>
        window.addEventListener("focus", function() {
            document.getElementById("inner-iframe").focus();
        });
        setTimeout(function() {
            document.getElementById("inner-iframe").focus();
        }, 100);
    <\/script>
</body>
</html>`;

            const blob = new Blob([blobHtml], { type: 'text/html' });
            const blobUrl = URL.createObjectURL(blob);
            iframe.src = blobUrl;

            const keyboardBtn = document.getElementById("keyboard-btn");
            const toolbar = document.querySelector(".viewer-toolbar");
            const toolbarHandle = document.getElementById("toolbar-handle");
            const collapseBtn = document.getElementById("collapse-toolbar-btn");
            const destroyBtn = document.getElementById("destroy-btn");
            let toolbarHideTimeout = null;
            let ignoreToolbarActionsUntil = 0;

            function showToolbar() {
                toolbar.classList.add("show-toolbar");
                ignoreToolbarActionsUntil = Date.now() + 600;
                resetToolbarHideTimeout();
            }

            function hideToolbar() {
                toolbar.classList.remove("show-toolbar");
                if (toolbarHideTimeout) {
                    clearTimeout(toolbarHideTimeout);
                    toolbarHideTimeout = null;
                }
            }

            function resetToolbarHideTimeout() {
                if (toolbarHideTimeout) clearTimeout(toolbarHideTimeout);
                toolbarHideTimeout = setTimeout(function() {
                    if (!toolbar.matches(':hover') && !toolbarHandle.matches(':hover')) {
                        hideToolbar();
                    }
                }, 3000);
            }

            // Show toolbar on handle click
            toolbarHandle.addEventListener("click", function(e) {
                e.stopPropagation();
                showToolbar();
            });

            // Collapse button click
            if (collapseBtn) {
                collapseBtn.addEventListener("click", function(e) {
                    e.stopPropagation();
                    hideToolbar();
                });
            }

            // Keep toolbar visible on mouse enter, start timeout on mouse leave
            toolbar.addEventListener("mouseenter", function() {
                if (toolbarHideTimeout) clearTimeout(toolbarHideTimeout);
            });
            toolbar.addEventListener("mouseleave", function() {
                resetToolbarHideTimeout();
            });

            // Touch events for mobile (preventDefault avoids iOS ghost-clicks hitting Disconnect)
            toolbarHandle.addEventListener("touchstart", function(e) {
                e.preventDefault();
                e.stopPropagation();
                showToolbar();
            }, { passive: false });

            if (destroyBtn) {
                destroyBtn.addEventListener("click", function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (Date.now() < ignoreToolbarActionsUntil) {
                        return;
                    }
                    if (confirm("Disconnect this session and return to the dashboard?")) {
                        window.location.href = appUrl("/dashboard");
                    }
                });
            }

            // Hide when clicking outside
            document.addEventListener("click", function(e) {
                if (!toolbar.contains(e.target) && !toolbarHandle.contains(e.target)) {
                    hideToolbar();
                }
            });

            // Hide on window blur (e.g. clicking iframe)
            window.addEventListener("blur", function() {
                setTimeout(hideToolbar, 150);
            });

            // Helper function to check if the document is in fullscreen mode
            function isCurrentlyFullscreen() {
                return !!(document.fullscreenElement ||
                    document.webkitFullscreenElement ||
                    document.mozFullScreenElement ||
                    document.msFullscreenElement);
            }

            // 1. Fullscreen Toggling (Android/Chrome; hidden on iPhone because iOS has no Fullscreen API)
            if (fullscreenBtn) {
                fullscreenBtn.addEventListener("click", function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (Date.now() < ignoreToolbarActionsUntil) {
                        return;
                    }
                    const target = container || document.documentElement;
                    if (!isCurrentlyFullscreen()) {
                        const reqFS = target.requestFullscreen
                            || target.webkitRequestFullscreen
                            || document.documentElement.requestFullscreen
                            || document.documentElement.webkitRequestFullscreen;
                        if (reqFS) {
                            Promise.resolve(reqFS.call(target)).catch(function () {
                                const fallback = document.documentElement.requestFullscreen
                                    || document.documentElement.webkitRequestFullscreen;
                                if (fallback) {
                                    fallback.call(document.documentElement);
                                }
                            });
                        }
                    } else {
                        const exitFS = document.exitFullscreen || document.webkitExitFullscreen;
                        if (exitFS) {
                            exitFS.call(document);
                        }
                    }
                    iframe.focus();
                });
            }

            // Handle escape key or fullscreen state changes
            const fullscreenEvents = [
                'fullscreenchange',
                'webkitfullscreenchange',
                'mozfullscreenchange',
                'MSFullscreenChange'
            ];

            fullscreenEvents.forEach(evt => {
                document.addEventListener(evt, function () {
                    const isFS = isCurrentlyFullscreen();
                    if (isFS) {
                        container.classList.add("fullscreen-active");
                        fullscreenBtn.innerHTML = '<i class="bi bi-fullscreen-exit"></i>';
                        showToolbar();
                    } else {
                        container.classList.remove("fullscreen-active");
                        hideToolbar();
                        fullscreenBtn.innerHTML = '<i class="bi bi-arrows-fullscreen"></i>';
                    }
                    setTimeout(function () {
                        iframe.focus();
                    }, 150);
                });
            });

            let isKeyboardOpen = false;

            // Helper to sanitize Guacamole input fields to prevent auto-capitalization on mobile
            function sanitizeGuacInputs() {
                try {
                    const innerIframe = iframe.contentDocument?.getElementById("inner-iframe") ||
                        iframe.contentWindow?.document?.getElementById("inner-iframe");
                    if (innerIframe) {
                        const guacDoc = innerIframe.contentDocument || innerIframe.contentWindow?.document;
                        if (guacDoc) {
                            const inputs = guacDoc.querySelectorAll("textarea, input");
                            inputs.forEach(input => {
                                // Add listeners to track focus/blur state to toggle the keyboard properly
                                if (!input.hasAttribute("data-listeners-bound")) {
                                    input.setAttribute("data-listeners-bound", "true");
                                    input.addEventListener("focus", function () {
                                        isKeyboardOpen = true;
                                        keyboardBtn.classList.add("btn-active-state");
                                    });
                                    input.addEventListener("blur", function () {
                                        isKeyboardOpen = false;
                                        keyboardBtn.classList.remove("btn-active-state");
                                    });
                                }

                                if (input.getAttribute("autocapitalize") !== "none") {
                                    input.setAttribute("autocapitalize", "none");
                                    input.setAttribute("autocorrect", "off");
                                    input.setAttribute("autocomplete", "off");
                                    input.setAttribute("spellcheck", "false");
                                }
                            });
                        }
                    }
                } catch (e) {
                    // Ignore cross-origin or load state errors
                }
            }

            // Periodically sanitize inputs (handles dynamically created input sinks)
            setInterval(sanitizeGuacInputs, 1000);

            // 2. Mobile Virtual Keyboard Toggle
            function toggleKeyboard(e) {
                if (e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                try {
                    const innerIframe = iframe.contentDocument?.getElementById("inner-iframe") ||
                        iframe.contentWindow?.document?.getElementById("inner-iframe");
                    if (innerIframe) {
                        const guacDoc = innerIframe.contentDocument || innerIframe.contentWindow?.document;
                        if (guacDoc) {
                            // Ensure any existing input is sanitized immediately before toggle focus
                            sanitizeGuacInputs();

                            // Guacamole uses a hidden textarea for keyboard input on touch devices
                            const inputSink = guacDoc.querySelector("textarea") || guacDoc.querySelector("input");
                            if (inputSink) {
                                if (isKeyboardOpen) {
                                    inputSink.blur();
                                    iframe.focus();
                                } else {
                                    inputSink.focus();
                                    inputSink.click();
                                }
                            } else {
                                iframe.focus();
                            }
                        }
                    } else {
                        iframe.focus();
                    }
                } catch (err) {
                    console.error("Failed to toggle virtual keyboard:", err);
                    iframe.focus();
                }
            }

            if (keyboardBtn) {
                // Prevent mousedown from stealing focus on desktop
                keyboardBtn.addEventListener("mousedown", function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                });
                // Handle click on desktop
                keyboardBtn.addEventListener("click", toggleKeyboard);

                // Handle touch on mobile directly on touchstart and prevent default/focus-shifting
                keyboardBtn.addEventListener("touchstart", function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    toggleKeyboard();
                }, { passive: false });
            }



            // 3. Idle Session Timeout Handling
            // If no mouse or keyboard action inside the main viewer for 20 minutes, log out connection
            const IDLE_LIMIT = 20 * 60; // 20 minutes in seconds
            const WARNING_LIMIT = IDLE_LIMIT - 60; // 19 minutes (show modal 1 minute before)
            let idleSeconds = 0;
            const timerDisplay = document.getElementById("timeout-timer");
            const inactivityModal = new bootstrap.Modal(document.getElementById('inactivityModal'));
            const modalCountdown = document.getElementById("modal-countdown");
            const keepActiveBtn = document.getElementById("keep-active-btn");
            let modalShown = false;

            function resetIdle() {
                idleSeconds = 0;
                if (modalShown) {
                    inactivityModal.hide();
                    modalShown = false;
                }
            }

            keepActiveBtn.addEventListener("click", function () {
                resetIdle();
                iframe.focus();
            });

            // Reset idle timer on page events in the parent window
            window.addEventListener("mousemove", resetIdle);
            window.addEventListener("keydown", resetIdle);
            window.addEventListener("click", resetIdle);

            // Track active connection updates
            const idleInterval = setInterval(function () {
                // Reset idle timer if the VNC/RDP iframe currently has keyboard focus (user is active)
                if (document.activeElement === iframe) {
                    resetIdle();
                }

                idleSeconds++;

                let remaining = IDLE_LIMIT - idleSeconds;
                if (remaining <= 0) {
                    clearInterval(idleInterval);
                    inactivityModal.hide();
                    alert("Your session has timed out due to inactivity.");
                    window.location.href = appUrl('/dashboard');
                } else {
                    let m = Math.floor(remaining / 60);
                    let s = remaining % 60;
                    timerDisplay.textContent = `Idle: ${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;

                    // Show warning modal when close to timing out
                    if (idleSeconds >= WARNING_LIMIT) {
                        if (!modalShown) {
                            inactivityModal.show();
                            modalShown = true;
                        }
                        modalCountdown.textContent = remaining;
                    }
                }
            }, 1000);

            // 4. Unexpected Logout / Redirection to Login Page Detection
            const disconnectOverlay = document.getElementById("disconnect-overlay");
            let isDisconnected = false;
            let guacWatchInterval = null;

            function showDisconnectScreen() {
                if (isDisconnected) return;
                isDisconnected = true;

                // Stop the idle and storage cleanup intervals
                if (idleInterval) clearInterval(idleInterval);
                if (storageCleanupInterval) clearInterval(storageCleanupInterval);
                if (dragListenersInterval) clearInterval(dragListenersInterval);
                if (typeof guacWatchInterval !== 'undefined' && guacWatchInterval) {
                    clearInterval(guacWatchInterval);
                }
                hideSessionLoading();

                // Safely remove the iframe to prevent showing remote login screen
                if (iframe) {
                    iframe.src = 'about:blank';
                    iframe.remove();
                }

                // Show overlay
                disconnectOverlay.classList.remove("d-none");
                disconnectOverlay.classList.add("d-flex");
            }

            // 4.1. Heuristic 1: Clean up localStorage and sessionStorage on iframe load
            iframe.addEventListener("load", function () {
                cleanupStorage();
            });

            // 4.2. Heuristic 2: Poll local status endpoint every 5 seconds to verify active connection
            let hasBeenActive = false;
            let disconnectCount = 0;
            const statusInterval = setInterval(function () {
                if (isDisconnected) {
                    clearInterval(statusInterval);
                    return;
                }

                fetch(appUrl('/connections/status/' + connectionRid))
                    .then(response => {
                        if (response.redirected && response.url.indexOf('/login') !== -1) {
                            window.location.href = loginUrlWithReturn();
                            return null;
                        }
                        if (!response.ok) {
                            window.location.href = loginUrlWithReturn();
                            return null;
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (!data) return;
                        if (data.status === 'revoked') {
                            clearInterval(statusInterval);
                            window.location.href = appUrl('/dashboard');
                        } else if (data.status === 'active') {
                            hasBeenActive = true;
                            disconnectCount = 0;
                            hideSessionLoading();
                        } else if (data.status === 'disconnected') {
                            if (hasBeenActive) {
                                showDisconnectScreen();
                            } else {
                                disconnectCount++;
                                if (disconnectCount >= 6) {
                                    showDisconnectScreen();
                                }
                            }
                        }
                    })
                    .catch(err => {
                        console.error("Error checking connection status:", err);
                    });
            }, 5000);

            guacWatchInterval = setInterval(function () {
                if (isDisconnected) {
                    clearInterval(guacWatchInterval);
                    return;
                }
                if (innerClientReady()) {
                    hideSessionLoading();
                }
                if (looksLikeGuacLogin()) {
                    showDisconnectScreen();
                }
            }, 400);

            // 5. Drag and Drop File Upload Event Forwarding
            const allowFileTransfer = <?php echo json_encode((bool) $allowFileTransfer); ?>;
            if (allowFileTransfer) {
                const dropOverlay = document.getElementById("drop-overlay");
                let dragCounter = 0;

                function showOverlay() {
                    dragCounter = 1;
                    dropOverlay.classList.remove("d-none");
                    dropOverlay.classList.add("d-flex");
                }

                function getInnerGuacElements() {
                    try {
                        const outerDoc = iframe.contentDocument || iframe.contentWindow?.document;
                        if (!outerDoc) return null;

                        const innerIframe = outerDoc.getElementById("inner-iframe");
                        if (!innerIframe) return null;

                        const innerWin = innerIframe.contentWindow;
                        const innerDoc = innerIframe.contentDocument || innerWin?.document;
                        if (!innerDoc) return null;

                        const innerBody = innerDoc.body || innerDoc.documentElement;
                        return { window: innerWin, document: innerDoc, body: innerBody };
                    } catch (err) {
                        console.error("Error accessing inner Guacamole elements:", err);
                        return null;
                    }
                }

                function ensureDragListeners() {
                    try {
                        const innerElements = getInnerGuacElements();
                        if (!innerElements) return;

                        const innerDoc = innerElements.document;
                        const rootEl = innerDoc.documentElement;
                        if (rootEl && !rootEl.hasAttribute("data-drag-bound")) {
                            rootEl.setAttribute("data-drag-bound", "true");

                            innerDoc.addEventListener("dragenter", function (e) {
                                e.preventDefault();
                                showOverlay();
                            });

                            innerDoc.addEventListener("dragover", function (e) {
                                e.preventDefault();
                                e.stopPropagation();
                            });

                            console.log("Drag listeners bound to inner Guacamole iframe successfully.");
                        }
                    } catch (err) {
                        // Ignore cross-origin errors if they transiently happen during loading
                    }
                }

                // Check and bind every 1 second
                dragListenersInterval = setInterval(ensureDragListeners, 1000);

                function forwardDragEvent(e) {
                    try {
                        const innerElements = getInnerGuacElements();
                        if (!innerElements) {
                            console.error("Guacamole inner iframe elements not accessible.");
                            return;
                        }

                        const innerWin = innerElements.window;
                        const innerBody = innerElements.body;

                        // Create drop event in the inner context
                        let dropEvent;
                        try {
                            dropEvent = new innerWin.DragEvent("drop", {
                                bubbles: true,
                                cancelable: true
                            });
                        } catch (err) {
                            dropEvent = new DragEvent("drop", {
                                bubbles: true,
                                cancelable: true
                            });
                        }

                        // Attach the dataTransfer from the original event
                        Object.defineProperty(dropEvent, 'dataTransfer', {
                            value: e.dataTransfer,
                            writable: false,
                            configurable: true,
                            enumerable: true
                        });

                        // Dispatch the event to the inner iframe body
                        innerBody.dispatchEvent(dropEvent);
                    } catch (err) {
                        console.error("Failed to forward drag event:", err);
                    }
                }

                window.addEventListener("dragenter", function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    dragCounter++;
                    if (dragCounter === 1) {
                        dropOverlay.classList.remove("d-none");
                        dropOverlay.classList.add("d-flex");
                    }
                });

                window.addEventListener("dragover", function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.dataTransfer.dropEffect = 'copy';
                });

                window.addEventListener("dragleave", function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    dragCounter--;
                    if (dragCounter <= 0) {
                        dragCounter = 0;
                        dropOverlay.classList.add("d-none");
                        dropOverlay.classList.remove("d-flex");
                    }
                });

                window.addEventListener("drop", function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    dragCounter = 0;
                    dropOverlay.classList.add("d-none");
                    dropOverlay.classList.remove("d-flex");

                    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                        forwardDragEvent(e);
                    }
                });
            }
        });
    </script>
<?php require __DIR__ . '/partials/notify.php'; ?>
</body>

</html>