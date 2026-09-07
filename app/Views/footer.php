<?php
// app/views/footer.php
$config = require dirname(__DIR__, 2) . '/config/app.php';
$baseUrl = $config['url'];
?>
        </main>
    </div> <!-- End Main Content -->
</div> <!-- End App Container -->

<!-- Global JS Variables -->
<script>
    const BASE_URL = <?php echo json_encode($baseUrl); ?>;
    const CSRF_TOKEN = "<?php echo App\Helpers\CSRF::generate(); ?>";
    function loginUrlWithReturn() {
        let path = window.location.pathname || '/dashboard';
        try {
            const base = new URL(BASE_URL, window.location.origin);
            const basePath = (base.pathname || '').replace(/\/$/, '');
            if (basePath && path.indexOf(basePath) === 0) {
                path = path.slice(basePath.length) || '/dashboard';
            }
        } catch (e) {}
        if (path.charAt(0) !== '/') {
            path = '/' + path;
        }
        const b64 = btoa(path).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        return BASE_URL + '/login?redirect=' + encodeURIComponent(b64);
    }
</script>

<!-- Bootstrap 5 Bundle JS (with Popper) -->
<script src="<?php echo htmlspecialchars(rtrim($baseUrl, '/')); ?>/assets/js/bootstrap.bundle.min.js"></script>

<!-- Custom Dashboard Logic -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Sidebar responsive toggle
    const sidebarToggleBtn = document.getElementById("sidebar-toggle-btn");
    const sidebarCloseBtn = document.getElementById("sidebar-close-btn");
    const sidebar = document.getElementById("sidebar");

    if (sidebarToggleBtn && sidebar) {
        sidebarToggleBtn.addEventListener("click", function() {
            sidebar.classList.add("show");
        });
    }

    if (sidebarCloseBtn && sidebar) {
        sidebarCloseBtn.addEventListener("click", function() {
            sidebar.classList.remove("show");
        });
    }

    // Theme toggle (Dark / Light Mode)
    const themeSwitchBtn = document.getElementById("theme-switch");
    if (themeSwitchBtn) {
        themeSwitchBtn.addEventListener("click", function() {
            fetch(BASE_URL + "/theme/toggle", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                    "X-CSRF-TOKEN": CSRF_TOKEN
                },
                body: "csrf_token=" + encodeURIComponent(CSRF_TOKEN)
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === "success") {
                    // Update theme attribute
                    document.documentElement.setAttribute("data-bs-theme", data.theme);
                    
                    // Update icon
                    const icon = themeSwitchBtn.querySelector("i");
                    if (data.theme === "dark") {
                        icon.className = "bi bi-sun-fill";
                    } else {
                        icon.className = "bi bi-moon-fill";
                    }
                }
            })
            .catch(error => console.error("Theme toggle request failed:", error));
        });
    }

    // Theme style selection (Indigo / Emerald / Amber)
    document.querySelectorAll(".btn-style-select").forEach(btn => {
        btn.addEventListener("click", function() {
            const style = this.getAttribute("data-style");
            fetch(BASE_URL + "/theme/style", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                    "X-CSRF-TOKEN": CSRF_TOKEN
                },
                body: "style=" + encodeURIComponent(style) + "&csrf_token=" + encodeURIComponent(CSRF_TOKEN)
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === "success") {
                    const applied = data.style || style;
                    document.documentElement.setAttribute("data-theme-style", applied);
                    document.querySelectorAll(".btn-style-select").forEach(item => {
                        item.classList.toggle("active", item.getAttribute("data-style") === applied);
                    });
                }
            })
            .catch(error => console.error("Theme style change failed:", error));
        });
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

    // Poll authentication status every 5 seconds to automatically log out if session is terminated
    setInterval(function() {
        fetch(BASE_URL + "/auth/status")
            .then(response => response.json())
            .then(data => {
                if (data && data.authenticated === false) {
                    window.location.href = loginUrlWithReturn();
                }
            })
            .catch(error => {
                console.error("Auth status check failed:", error);
            });
    }, 5000);
});
</script>
<?php require __DIR__ . '/partials/notify.php'; ?>
</body>
</html>
