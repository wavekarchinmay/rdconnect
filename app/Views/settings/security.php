<?php
// app/Views/settings/security.php
require dirname(__DIR__) . '/header.php';
?>

<div class="row">
    <!-- Tab Navigation -->
    <div class="col-12 mb-4">
        <ul class="nav nav-tabs border-0" id="securityTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link nav-tab-custom active" id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings-pane" type="button" role="tab" aria-controls="settings-pane" aria-selected="true">
                    <i class="bi bi-shield-fill-exclamation me-2"></i>Brute Force Settings
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link nav-tab-custom" id="iprules-tab" data-bs-toggle="tab" data-bs-target="#iprules-pane" type="button" role="tab" aria-controls="iprules-pane" aria-selected="false">
                    <i class="bi bi-globe2 me-2"></i>IP Rules (Whitelist/Blacklist)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link nav-tab-custom position-relative" id="lockouts-tab" data-bs-toggle="tab" data-bs-target="#lockouts-pane" type="button" role="tab" aria-controls="lockouts-pane" aria-selected="false">
                    <i class="bi bi-shield-slash-fill me-2"></i>Failed Attempts & Lockouts
                    <?php if ($lockoutCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                            <?php echo $lockoutCount; ?>
                        </span>
                    <?php endif; ?>
                </button>
            </li>
        </ul>
    </div>

    <!-- Tab Contents -->
    <div class="col-12">
        <div class="tab-content" id="securityTabsContent">
            
            <!-- Tab 1: Brute Force Settings -->
            <div class="tab-pane fade show active" id="settings-pane" role="tabpanel" aria-labelledby="settings-tab" tabindex="0">
                <div class="card glass-card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-4 text-white"><i class="bi bi-gear-fill me-2 text-indigo"></i>Configure Brute Force Controls</h5>
                    <form action="<?php echo $baseUrl; ?>/settings/security/save" method="POST">
                        <!-- CSRF Protection -->
                        <?php echo \App\Helpers\CSRF::input(); ?>

                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" role="switch" id="enabled" name="enabled" value="1" <?php echo ($settings['enabled'] === '1') ? 'checked' : ''; ?>>
                            <label class="form-check-label text-light fw-medium" for="enabled">Enable Login Brute Force Protection</label>
                            <div class="text-secondary small">Automatically track and lock out users/IPs after consecutive failed login attempts.</div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="max_attempts" class="form-label text-secondary small fw-medium">Max Failed Login Attempts</label>
                                <input type="number" class="form-control form-control-custom" id="max_attempts" name="max_attempts" min="1" max="100" value="<?php echo htmlspecialchars($settings['max_attempts']); ?>" required>
                                <div class="text-secondary small mt-1" style="font-size: 0.75rem;">Number of failed attempts allowed before triggering a temporary lockout.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="lockout_duration" class="form-label text-secondary small fw-medium">Temporary Lockout Duration (Minutes)</label>
                                <input type="number" class="form-control form-control-custom" id="lockout_duration" name="lockout_duration" min="1" max="1440" value="<?php echo htmlspecialchars($settings['lockout_duration']); ?>" required>
                                <div class="text-secondary small mt-1" style="font-size: 0.75rem;">Minutes a user/IP is temporarily blocked from attempting to log in again.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="max_lockouts" class="form-label text-secondary small fw-medium">Max Temporary Lockouts before Suspension</label>
                                <input type="number" class="form-control form-control-custom" id="max_lockouts" name="max_lockouts" min="1" max="50" value="<?php echo htmlspecialchars($settings['max_lockouts']); ?>" required>
                                <div class="text-secondary small mt-1" style="font-size: 0.75rem;">Temporary lockout event threshold before the account is permanently suspended/disabled.</div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch mt-md-4 pt-md-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="bypass_2fa" name="bypass_2fa" value="1" <?php echo ($settings['bypass_2fa'] === '1') ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-light fw-medium" for="bypass_2fa">Bypass 2FA for Whitelisted IPs</label>
                                    <div class="text-secondary small" style="font-size: 0.75rem;">Skip the Google Authenticator challenge step entirely if logging in from a whitelisted IP.</div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-premium px-4 py-2">
                            <i class="bi bi-check-circle-fill me-2"></i>Save Security Configurations
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tab 2: IP Rules (Whitelist / Blacklist) -->
            <div class="tab-pane fade" id="iprules-pane" role="tabpanel" aria-labelledby="iprules-tab" tabindex="0">
                <div class="row">
                    <!-- Add IP Rule Column -->
                    <div class="col-lg-4 mb-4">
                        <div class="card glass-card border-0 shadow-sm p-4 h-100">
                            <h5 class="fw-bold mb-4 text-white"><i class="bi bi-plus-circle-fill text-indigo me-2"></i>Add IP Rule</h5>
                            <form action="<?php echo $baseUrl; ?>/settings/security/ip/add" method="POST">
                                <?php echo \App\Helpers\CSRF::input(); ?>
                                
                                <div class="mb-3">
                                    <label for="ip_address" class="form-label text-secondary small fw-medium">IP Address</label>
                                    <input type="text" class="form-control form-control-custom" id="ip_address" name="ip_address" placeholder="e.g. 192.168.1.100 or ::1" required>
                                    <div class="text-secondary small mt-1" style="font-size: 0.75rem;">Supports standard IPv4 or IPv6 formats.</div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label text-secondary small fw-medium d-block">Rule Type</label>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="type" id="type_whitelist" value="whitelist" checked>
                                        <label class="form-check-label text-light small fw-medium" for="type_whitelist">
                                            <span class="badge bg-success bg-opacity-20 text-success border border-success border-opacity-30 px-2.5 py-1 rounded-pill">Whitelist</span>
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="type" id="type_blacklist" value="blacklist">
                                        <label class="form-check-label text-light small fw-medium" for="type_blacklist">
                                            <span class="badge bg-danger bg-opacity-20 text-danger border border-danger border-opacity-30 px-2.5 py-1 rounded-pill">Blacklist</span>
                                        </label>
                                    </div>
                                    <div class="text-secondary small mt-2" style="font-size: 0.75rem;">
                                        Whitelisted IPs bypass lockouts and 2FA (if configured). Blacklisted IPs are completely blocked from logging in.
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-premium w-100 py-2.5">
                                    <i class="bi bi-shield-plus me-2"></i>Apply IP Rule
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Manage IP Rules Column -->
                    <div class="col-lg-8 mb-4">
                        <div class="card glass-card border-0 shadow-sm p-4 h-100">
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-4 gap-3">
                                <h5 class="fw-bold mb-0 text-white"><i class="bi bi-list-ul me-2 text-indigo"></i>Active IP Access Rules</h5>
                                
                                <form action="<?php echo $baseUrl; ?>/settings/security" method="GET" class="d-flex gap-2" style="max-width: 300px; width: 100%;">
                                    <input type="text" name="search" class="form-control form-control-custom py-1.5" placeholder="Search IP..." value="<?php echo htmlspecialchars($search); ?>">
                                    <button type="submit" class="btn btn-outline-secondary px-3 py-1.5"><i class="bi bi-search"></i></button>
                                </form>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-custom align-middle mb-0">
                                    <thead>
                                        <tr class="text-secondary small border-bottom border-secondary border-opacity-10" style="font-size: 0.75rem;">
                                            <th class="pb-3 ps-0">IP Address</th>
                                            <th class="pb-3">Rule Type</th>
                                            <th class="pb-3">Created At</th>
                                            <th class="pb-3 text-end pe-0">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($rules) === 0): ?>
                                            <tr>
                                                <td colspan="4" class="text-center py-4 text-white-50 small">
                                                    No IP rules found matching search / filter.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($rules as $rule): ?>
                                                <tr class="small border-bottom border-secondary border-opacity-5">
                                                    <td class="font-monospace text-white fw-medium ps-0 py-3">
                                                        <?php echo htmlspecialchars($rule['ip_address']); ?>
                                                    </td>
                                                    <td class="py-3">
                                                        <?php if ($rule['type'] === 'whitelist'): ?>
                                                            <span class="badge bg-success bg-opacity-15 text-success border border-success border-opacity-20 px-2 py-0.5 rounded">Whitelist</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger bg-opacity-15 text-danger border border-danger border-opacity-20 px-2 py-0.5 rounded">Blacklist</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-white-50 py-3">
                                                        <?php echo htmlspecialchars($rule['created_at']); ?>
                                                    </td>
                                                    <td class="text-end pe-0 py-3">
                                                        <form action="<?php echo $baseUrl; ?>/settings/security/ip/delete" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this IP rule?');">
                                                            <?php echo \App\Helpers\CSRF::input(); ?>
                                                            <input type="hidden" name="id" value="<?php echo $rule['id']; ?>">
                                                            <input type="hidden" name="ip_address" value="<?php echo htmlspecialchars($rule['ip_address']); ?>">
                                                            <input type="hidden" name="type" value="<?php echo $rule['type']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger px-2.5 py-1" title="Delete Rule">
                                                                <i class="bi bi-trash3-fill me-1"></i> Remove
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Rules Pagination -->
                            <?php if ($totalRules > $limit): ?>
                                <div class="d-flex align-items-center justify-content-between mt-4">
                                    <div class="small text-white-50">
                                        Showing rules <?php echo (($page - 1) * $limit) + 1; ?> to <?php echo min($page * $limit, $totalRules); ?> of <?php echo $totalRules; ?>
                                    </div>
                                    <nav>
                                        <ul class="pagination pagination-sm mb-0">
                                            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                                <a class="page-link" href="?search=<?php echo urlencode($search); ?>&page=<?php echo $page - 1; ?>#iprules-pane">&laquo;</a>
                                            </li>
                                            <?php for ($i = 1; $i <= ceil($totalRules / $limit); $i++): ?>
                                                <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>#iprules-pane"><?php echo $i; ?></a>
                                                </li>
                                            <?php endfor; ?>
                                            <li class="page-item <?php echo ($page >= ceil($totalRules / $limit)) ? 'disabled' : ''; ?>">
                                                <a class="page-link" href="?search=<?php echo urlencode($search); ?>&page=<?php echo $page + 1; ?>#iprules-pane">&raquo;</a>
                                            </li>
                                        </ul>
                                    </nav>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Active Lockouts / Failed Attempts -->
            <div class="tab-pane fade" id="lockouts-pane" role="tabpanel" aria-labelledby="lockouts-tab" tabindex="0">
                <div class="card glass-card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-4 text-white"><i class="bi bi-shield-slash-fill text-indigo me-2"></i>Failed Login Attempts & Active Lockouts</h5>
                    
                    <div class="table-responsive">
                        <table class="table table-custom align-middle mb-0">
                            <thead>
                                <tr class="text-secondary small border-bottom border-secondary border-opacity-10" style="font-size: 0.75rem;">
                                    <th class="pb-3 ps-0">IP Address</th>
                                    <th class="pb-3">Username Attempted</th>
                                    <th class="pb-3">Failures Count</th>
                                    <th class="pb-3">Status</th>
                                    <th class="pb-3">Last Failed Attempt</th>
                                    <th class="pb-3 text-end pe-0">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($activeAttempts) === 0): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-white-50 small">
                                            No active failed login attempts or lockouts found. All systems are operational.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($activeAttempts as $attempt): ?>
                                        <?php 
                                        $isLocked = ($attempt['failed_count'] >= (int)$settings['max_attempts']);
                                        ?>
                                        <tr class="small border-bottom border-secondary border-opacity-5">
                                            <td class="font-monospace text-white fw-medium ps-0 py-3">
                                                <?php echo htmlspecialchars($attempt['ip_address'] ?: 'N/A'); ?>
                                            </td>
                                            <td class="text-white py-3 fw-medium">
                                                <?php echo htmlspecialchars($attempt['username'] ?: 'N/A'); ?>
                                            </td>
                                            <td class="py-3 fw-bold <?php echo $isLocked ? 'text-danger' : 'text-warning'; ?>">
                                                <?php echo htmlspecialchars($attempt['failed_count']); ?> / <?php echo htmlspecialchars($settings['max_attempts']); ?>
                                            </td>
                                            <td class="py-3">
                                                <?php if ($isLocked): ?>
                                                    <span class="badge bg-danger bg-opacity-15 text-danger border border-danger border-opacity-20 px-2 py-0.5 rounded">Locked Out</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning bg-opacity-15 text-warning border border-warning border-opacity-20 px-2 py-0.5 rounded">Failed Attempt</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-white-50 py-3">
                                                <?php echo htmlspecialchars($attempt['last_attempt_at']); ?>
                                            </td>
                                            <td class="text-end pe-0 py-3">
                                                <form action="<?php echo $baseUrl; ?>/settings/security/lockout/clear" method="POST" class="d-inline" onsubmit="return confirm('Clear attempts counter and restore login access for this user/IP?');">
                                                    <?php echo \App\Helpers\CSRF::input(); ?>
                                                    <input type="hidden" name="ip_address" value="<?php echo htmlspecialchars($attempt['ip_address']); ?>">
                                                    <input type="hidden" name="username" value="<?php echo htmlspecialchars($attempt['username']); ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger px-2.5 py-1" title="Remove Entry & Unlock">
                                                        <i class="bi bi-trash3-fill me-1"></i> Remove
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Enable switching active tabs via hash URLs on page load (e.g. redirecting to #iprules-pane)
    const hash = window.location.hash;
    if (hash) {
        const tabEl = document.querySelector(`button[data-bs-target="${hash}"]`);
        if (tabEl) {
            bootstrap.Tab.getInstance(tabEl)?.show() || new bootstrap.Tab(tabEl).show();
        }
    }
    
    // Update window hash URL on tab changes
    const tabTriggerEls = document.querySelectorAll('button[data-bs-toggle="tab"]');
    tabTriggerEls.forEach(tabEl => {
        tabEl.addEventListener('shown.bs.tab', function (event) {
            const targetHash = event.target.getAttribute('data-bs-target');
            history.replaceState(null, null, targetHash);
        });
    });
});
</script>

<?php require dirname(__DIR__) . '/footer.php'; ?>
