<?php
// app/views/viewer.php
use App\Helpers\Session;

$theme = Session::get('theme', 'dark');
$themeStyle = Session::get('theme_style', 'indigo');
$config = require dirname(__DIR__, 2) . '/config/app.php';
$baseUrl = $config['url'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?php echo htmlspecialchars($theme); ?>"
    data-theme-style="<?php echo htmlspecialchars($themeStyle); ?>" class="h-100">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Viewer - <?php echo htmlspecialchars($connection['name']); ?></title>
    <!-- Google Fonts - Outfit & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom Style CSS -->
    <link href="<?php echo $baseUrl; ?>/assets/css/style.css" rel="stylesheet">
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
            transform: translate(-50%, calc(-100% + 15px));
            z-index: 1000;
            width: auto;
            min-width: 60%;
            max-width: 95%;
            padding: 0.4rem 1.5rem 0.6rem 1.5rem;
            border-bottom-left-radius: 12px;
            border-bottom-right-radius: 12px;
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(20px) saturate(190%);
            -webkit-backdrop-filter: blur(20px) saturate(190%);
            border: 1px solid rgba(0, 0, 0, 0.15);
            border-top: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #0f172a;
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .viewer-toolbar:focus-within,
        .viewer-toolbar.expanded,
        .viewer-toolbar.show-toolbar {
            transform: translate(-50%, 0) !important;
            opacity: 1 !important;
        }

        @media (hover: hover) {
            .viewer-toolbar:hover {
                transform: translate(-50%, 0) !important;
                opacity: 1 !important;
            }
        }

        .viewer-toolbar::after {
            content: '';
            position: absolute;
            bottom: 4px;
            left: 50%;
            transform: translateX(-50%);
            width: 32px;
            height: 3px;
            background: rgba(0, 0, 0, 0.25);
            border-radius: 1.5px;
            transition: opacity 0.3s;
        }

        .viewer-toolbar:focus-within::after,
        .viewer-toolbar.expanded::after,
        .viewer-toolbar.show-toolbar::after {
            opacity: 0;
        }

        @media (hover: hover) {
            .viewer-toolbar:hover::after {
                opacity: 0;
            }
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
            font-size: 1.45rem !important;
        }

        /* Fullscreen adjustments: completely hidden when inactive */
        #viewer-container.fullscreen-active .viewer-toolbar {
            transform: translate(-50%, -100%);
            opacity: 0;
        }

        #viewer-container.fullscreen-active .viewer-toolbar.show-toolbar,
        #viewer-container.fullscreen-active .viewer-toolbar.expanded {
            transform: translate(-50%, 0) !important;
            opacity: 1 !important;
        }

        #toolbar-trigger-strip {
            display: none;
            position: fixed;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 120px;
            height: 12px;
            z-index: 1001;
            cursor: pointer;
            align-items: flex-start;
            justify-content: center;
        }

        #viewer-container.fullscreen-active #toolbar-trigger-strip {
            display: flex;
        }

        #toolbar-trigger-strip .trigger-bar {
            width: 60px;
            height: 4px;
            background: rgba(255, 255, 255, 0.25);
            border-bottom-left-radius: 4px;
            border-bottom-right-radius: 4px;
            transition: background 0.3s, height 0.3s;
        }

        [data-bs-theme="light"] #toolbar-trigger-strip .trigger-bar {
            background: rgba(0, 0, 0, 0.15);
        }

        #toolbar-trigger-strip:hover .trigger-bar {
            height: 6px;
            background: var(--accent-indigo);
        }

        #viewer-container.fullscreen-active .viewer-toolbar.show-toolbar~#toolbar-trigger-strip {
            pointer-events: none;
            opacity: 0;
        }

        #top-sensor {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 10px;
            z-index: 999;
            background: transparent;
        }

        #viewer-container.fullscreen-active #top-sensor {
            display: block;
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
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }
    </style>
</head>

<body class="viewer-body">

    <div id="viewer-container">
        <!-- Toolbar -->
        <div class="viewer-toolbar">
            <div class="d-flex align-items-center gap-3">
                <h6 class="mb-0 fw-bold d-inline-flex align-items-center gap-2">
                    <i class="bi bi-pc-display fs-4" style="color: var(--accent-indigo);"></i>
                    <span><?php echo htmlspecialchars($connection['name']); ?></span>
                    <span class="protocol-badge <?php echo $connection['protocol']; ?>"
                        style="padding: 0.2rem 0.55rem; font-size: 0.65rem; border-radius: 6px; font-weight: 800;">
                        <?php echo $connection['protocol']; ?>
                    </span>
                </h6>
            </div>



            <!-- Toolbar Right: Status, Fullscreen & Inactivity -->
            <div class="d-flex align-items-center gap-3">
                <div class="d-none d-md-flex align-items-center gap-2 text-success small fw-semibold">
                    <span class="status-dot bg-success"></span>Connected
                </div>

                <span
                    class="badge bg-danger bg-opacity-15 text-danger border border-danger border-opacity-20 py-1 px-2 rounded-2 fw-semibold"
                    id="timeout-timer"
                    style="font-family: monospace; font-size: 0.78rem; height: 36px; display: inline-flex; align-items: center;">
                    <i class="bi bi-clock-fill me-1"></i>Idle: 20:00
                </span>

                <button class="btn btn-sm viewer-btn-outline d-flex align-items-center justify-content-center"
                    id="keyboard-btn" title="Toggle Keyboard"
                    style="border-radius: 8px; width: 36px; height: 36px;">
                    <i class="bi bi-keyboard-fill"></i>
                </button>

                <button class="btn btn-sm viewer-btn-outline d-flex align-items-center justify-content-center"
                    id="fullscreen-btn" title="Toggle Fullscreen"
                    style="border-radius: 8px; width: 36px; height: 36px;">
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>

                <a href="<?php echo $baseUrl; ?>/dashboard"
                    class="btn btn-sm d-flex align-items-center justify-content-center text-danger hover-bg-danger-soft"
                    id="destroy-btn" title="Destroy Session"
                    style="border-radius: 8px; width: 36px; height: 36px; border: none; background: transparent; font-size: 1.15rem;">
                    <i class="bi bi-power"></i>
                </a>
            </div>
        </div>

        <!-- Trigger strip for fullscreen mode (replacing the circular handle) -->
        <div id="toolbar-trigger-strip">
            <div class="trigger-bar"></div>
        </div>

        <!-- Top sensor for hover detection in fullscreen -->
        <div id="top-sensor"></div>

        <!-- RDConnect Stream IFrame -->
        <iframe src="about:blank" class="viewer-iframe" id="rdc-iframe"
            allow="clipboard-read; clipboard-write; fullscreen; microphone; camera; autoplay"></iframe>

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
                <div class="d-flex justify-content-center gap-3">
                    <a href="<?php echo $baseUrl; ?>/dashboard"
                        class="btn btn-outline-light border-opacity-10 px-4 py-2.5 rounded-3 d-flex align-items-center gap-2">
                        <i class="bi bi-grid-1x2-fill"></i> Dashboard
                    </a>
                    <a href="#" onclick="window.location.reload(); return false;"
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const iframe = document.getElementById("rdc-iframe");
            let dragListenersInterval = null;
            const container = document.getElementById("viewer-container");
            const fullscreenBtn = document.getElementById("fullscreen-btn");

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

            // Mask and secure the raw remote URL using a Blob URL wrapper inside the iframe
            const actualUrl = <?php echo json_encode($iframeUrl); ?>;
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
    <iframe id="inner-iframe" src="${actualUrl}" allow="clipboard-read; clipboard-write; fullscreen; microphone; camera; autoplay"></iframe>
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
            const triggerStrip = document.getElementById("toolbar-trigger-strip");
            let showTimer = null;

            // Helper function to check if the document is in fullscreen mode
            function isCurrentlyFullscreen() {
                return !!(document.fullscreenElement || 
                          document.webkitFullscreenElement || 
                          document.mozFullScreenElement || 
                          document.msFullscreenElement);
            }

            // 1. Fullscreen Toggling
            fullscreenBtn.addEventListener("click", function () {
                if (!isCurrentlyFullscreen()) {
                    const reqFS = container.requestFullscreen || 
                                  container.webkitRequestFullscreen || 
                                  container.mozRequestFullScreen || 
                                  container.msRequestFullscreen;
                    if (reqFS) {
                        reqFS.call(container).catch(err => {
                            console.error(`Error attempting to enable fullscreen: ${err.message}`);
                        });
                    }
                } else {
                    const exitFS = document.exitFullscreen || 
                                   document.webkitExitFullscreen || 
                                   document.mozCancelFullScreen || 
                                   document.msExitFullscreen;
                    if (exitFS) {
                        exitFS.call(document);
                    }
                }
                // Force immediate refocus to keep keyboard inputs active
                iframe.focus();
            });

            // Handle escape key or standard/prefixed fullscreen state changes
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
                        // Show toolbar initially on entering fullscreen, then it will hide
                        toolbar.classList.add("show-toolbar");
                        if (showTimer) clearTimeout(showTimer);
                        showTimer = setTimeout(function () {
                            toolbar.classList.remove("show-toolbar");
                        }, 3000);
                    } else {
                        container.classList.remove("fullscreen-active");
                        toolbar.classList.remove("show-toolbar");
                        fullscreenBtn.innerHTML = '<i class="bi bi-arrows-fullscreen"></i>';
                        if (showTimer) clearTimeout(showTimer);
                    }
                    // Redirect focus back to the connection container iframe (prevents VNC keyboard lock)
                    setTimeout(function () {
                        iframe.focus();
                    }, 150);
                });
            });

            const topSensor = document.getElementById("top-sensor");
            let mobileHideTimer = null;

            function resetMobileHideTimer() {
                if (mobileHideTimer) clearTimeout(mobileHideTimer);
                mobileHideTimer = setTimeout(function () {
                    toolbar.classList.remove("expanded");
                    toolbar.classList.remove("show-toolbar");
                }, 4000); // Auto slideup after 4 seconds on mobile/idle
            }

            function showToolbarAndClearTimer() {
                if (!container.classList.contains("fullscreen-active")) return;
                toolbar.classList.add("show-toolbar");
                if (showTimer) clearTimeout(showTimer);
            }

            function hideToolbarWithDelay() {
                if (!container.classList.contains("fullscreen-active")) return;
                if (showTimer) clearTimeout(showTimer);
                showTimer = setTimeout(function () {
                    toolbar.classList.remove("show-toolbar");
                }, 1000); // 1000ms delay when cursor leaves the area
            }

            // Hover and touch slide triggers
            toolbar.addEventListener("mouseenter", function () {
                toolbar.classList.add("expanded");
                showToolbarAndClearTimer();
                if (mobileHideTimer) clearTimeout(mobileHideTimer);
            });

            toolbar.addEventListener("mouseleave", function () {
                toolbar.classList.remove("expanded");
                hideToolbarWithDelay();
            });

            toolbar.addEventListener("touchstart", function () {
                toolbar.classList.add("expanded");
                if (isCurrentlyFullscreen()) {
                    toolbar.classList.add("show-toolbar");
                }
                resetMobileHideTimer();
            }, { passive: true });

            toolbar.addEventListener("click", function () {
                // Reset auto-hide timer when clicking buttons on the toolbar
                resetMobileHideTimer();
            });

            document.addEventListener("click", function (e) {
                if (!toolbar.contains(e.target)) {
                    toolbar.classList.remove("expanded");
                }
            });

            window.addEventListener("blur", function () {
                toolbar.classList.remove("expanded");
            });

            if (triggerStrip) {
                const handleTrigger = function (e) {
                    if (e && e.type === "click") {
                        // Prevent click event duplicating touchstart actions
                        // but let touchstart respond instantly
                    }
                    const isFS = isCurrentlyFullscreen();
                    if (isFS) {
                        toolbar.classList.toggle("show-toolbar");
                    } else {
                        toolbar.classList.toggle("expanded");
                    }
                    resetMobileHideTimer();
                };
                triggerStrip.addEventListener("mouseenter", showToolbarAndClearTimer);
                triggerStrip.addEventListener("mouseleave", hideToolbarWithDelay);
                triggerStrip.addEventListener("click", handleTrigger);
                triggerStrip.addEventListener("touchstart", handleTrigger, { passive: true });
            }

            if (topSensor) {
                topSensor.addEventListener("mouseenter", showToolbarAndClearTimer);
                topSensor.addEventListener("mouseleave", hideToolbarWithDelay);
                topSensor.addEventListener("touchstart", function () {
                    if (isCurrentlyFullscreen()) {
                        toolbar.classList.add("show-toolbar");
                        resetMobileHideTimer();
                    }
                }, { passive: true });
            }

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
            if (keyboardBtn) {
                keyboardBtn.addEventListener("click", function (e) {
                    e.stopPropagation();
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
                });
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
                    window.location.href = "<?php echo $baseUrl; ?>/dashboard";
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

            function showDisconnectScreen() {
                if (isDisconnected) return;
                isDisconnected = true;

                // Stop the idle and storage cleanup intervals
                if (idleInterval) clearInterval(idleInterval);
                if (storageCleanupInterval) clearInterval(storageCleanupInterval);
                if (dragListenersInterval) clearInterval(dragListenersInterval);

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

                fetch("<?php echo $baseUrl; ?>/connections/status/<?php echo $connection['rid']; ?>")
                    .then(response => {
                        // Check if we got redirected to the login page (meaning session expired or logged out)
                        if (response.redirected && response.url.indexOf('/login') !== -1) {
                            window.location.href = "<?php echo $baseUrl; ?>/login";
                            return null;
                        }
                        if (!response.ok) {
                            window.location.href = "<?php echo $baseUrl; ?>/login";
                            return null;
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (!data) return;
                        if (data.status === 'revoked') {
                            clearInterval(statusInterval);
                            window.location.reload();
                        } else if (data.status === 'active') {
                            hasBeenActive = true;
                            disconnectCount = 0;
                        } else if (data.status === 'disconnected') {
                            disconnectCount++;
                            if (hasBeenActive || disconnectCount >= 6) { // 30 seconds grace period (6 polls * 5s)
                                showDisconnectScreen();
                            }
                        }
                    })
                    .catch(err => {
                        console.error("Error checking connection status:", err);
                    });
            }, 5000);

            // 5. Drag and Drop File Upload Event Forwarding
            const allowFileTransfer = <?php echo json_encode((bool)$allowFileTransfer); ?>;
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
</body>

</html>