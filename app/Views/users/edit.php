<?php
// app/views/users/edit.php
require dirname(__DIR__) . '/header.php';
use App\Helpers\CSRF;
$superuser = $config['superuser'] ?? 'admin';
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card glass-card">
            <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
                <h5 class="card-title fw-bold mb-0">Modify Account: <?php echo htmlspecialchars($user['username']); ?></h5>
            </div>
            <div class="card-body p-4">
                <form action="<?php echo $baseUrl; ?>/users/edit/<?php echo $user['uid']; ?>" method="POST">
                    <!-- CSRF Protection -->
                    <?php echo CSRF::input(); ?>
                    
                    <!-- Hidden ID -->
                    <input type="hidden" name="id" value="<?php echo $user['uid']; ?>">

                    <div class="row g-3">
                        <!-- Username -->
                        <div class="col-12">
                            <label for="username" class="form-label text-secondary small fw-medium">Username</label>
                            <input type="text" class="form-control form-control-custom" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                        </div>
                        
                        <!-- Email -->
                        <div class="col-12">
                            <label for="email" class="form-label text-secondary small fw-medium">Email Address</label>
                            <input type="email" class="form-control form-control-custom" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>

                        <!-- Password -->
                        <div class="col-12">
                            <label for="password" class="form-label text-secondary small fw-medium">Reset Password (Optional)</label>
                            <div class="input-group">
                                <input type="password" class="form-control form-control-custom" id="password" name="password" placeholder="Leave empty to keep current password" style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                <button type="button" class="btn btn-outline-light border-opacity-10 px-3 d-flex align-items-center gap-1" id="btn-toggle-password" style="border-color: rgba(255, 255, 255, 0.1) !important; color: rgba(255,255,255,0.7); font-size: 0.85rem;" title="Show/Hide Password">
                                    <i class="bi bi-eye-slash-fill" id="eye-icon"></i>
                                </button>
                                <button type="button" class="btn btn-premium d-flex align-items-center gap-1 px-3" id="btn-generate-password" style="border-top-left-radius: 0; border-bottom-left-radius: 0; font-size: 0.85rem;">
                                    <i class="bi bi-key-fill"></i> Generate
                                </button>
                            </div>
                            <!-- Strength Indicator -->
                            <div class="mt-2" id="password-strength-container" style="display: none;">
                                <div class="progress bg-dark bg-opacity-50" style="height: 6px; border-radius: 3px; border: 1px solid rgba(255,255,255,0.05);">
                                    <div class="progress-bar" id="password-strength-bar" role="progressbar" style="width: 0%; border-radius: 3px; transition: width 0.3s ease, background-color 0.3s ease;"></div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mt-1">
                                    <span class="small text-secondary" id="password-strength-text" style="font-size: 0.72rem;">Strength: Weak</span>
                                    <span class="small text-info d-none" id="password-copy-text" style="font-size: 0.72rem; cursor: pointer; user-select: none;"><i class="bi bi-clipboard me-1"></i>Copy Password</span>
                                </div>
                            </div>
                        </div>

                        <!-- Role -->
                        <div class="col-md-6">
                            <label for="role" class="form-label text-secondary small fw-medium">Access Role</label>
                            <?php if (App\Helpers\Session::get('user_name') === $superuser): ?>
                                <select class="form-select form-control-custom" id="role" name="role" required>
                                    <option value="client" <?php echo ($user['role'] === 'client') ? 'selected' : ''; ?>>Client (Regular User)</option>
                                    <option value="admin" <?php echo ($user['role'] === 'admin') ? 'selected' : ''; ?>>Administrator (Full Access)</option>
                                </select>
                            <?php else: ?>
                                <select class="form-select form-control-custom" id="role" disabled>
                                    <option value="<?php echo htmlspecialchars($user['role']); ?>" selected><?php echo ($user['role'] === 'admin') ? 'Administrator (Full Access)' : 'Client (Regular User)'; ?></option>
                                </select>
                                <input type="hidden" name="role" value="<?php echo htmlspecialchars($user['role']); ?>">
                            <?php endif; ?>
                        </div>

                        <!-- Status -->
                        <div class="col-md-6">
                            <label for="status" class="form-label text-secondary small fw-medium">Account Status</label>
                            <select class="form-select form-control-custom" id="status" name="status" required>
                                <option value="active" <?php echo ($user['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="suspended" <?php echo ($user['status'] === 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                            </select>
                        </div>

                        <!-- Max Simultaneous Connections -->
                        <div class="col-12">
                            <label for="max_simultaneous_connections" class="form-label text-secondary small fw-medium">Max Simultaneous Connections Limit</label>
                            <input type="number" class="form-control form-control-custom" id="max_simultaneous_connections" name="max_simultaneous_connections" value="<?php echo htmlspecialchars($user['max_simultaneous_connections'] ?? 1); ?>" min="1" required>
                            <div class="form-text text-secondary small">Controls how many remote connection sessions this user can run simultaneously.</div>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch form-switch-custom">
                                <input class="form-check-input" type="checkbox" id="allow_file_transfer" name="allow_file_transfer" value="1" <?php echo (!isset($user['allow_file_transfer']) || $user['allow_file_transfer']) ? 'checked' : ''; ?>>
                                <label class="form-check-label text-white small fw-medium" for="allow_file_transfer">Allow file transfer in the viewer</label>
                            </div>
                            <div class="form-text text-secondary small">Shows the viewer upload overlay. Actual transfer uses Guacamole RDP drive or SFTP (Ctrl+Alt+Shift menu).</div>
                        </div>

                        <?php $passwordChangePending = !empty($user['must_change_password']); ?>
                        <div class="col-12 mt-3">
                            <div class="form-check form-switch form-switch-custom">
                                <input class="form-check-input" type="checkbox" id="must_change_password" name="must_change_password" value="1"
                                    <?php echo $passwordChangePending ? 'checked disabled' : ''; ?>>
                                <label class="form-check-label text-white small fw-medium" for="must_change_password">Require password change at next login</label>
                            </div>
                            <?php if ($passwordChangePending): ?>
                                <div class="form-text text-warning small">Waiting for this user to change their password. The option is locked until they complete that, then you can tick it again.</div>
                            <?php else: ?>
                                <div class="form-text text-secondary small">At next login they must set a new password. After they do, this turns off so you can request it again later.</div>
                            <?php endif; ?>
                        </div>

                        <!-- Two-Factor Authentication Enforcement -->
                        <?php if (App\Helpers\Session::get('user_name') === $superuser && $user['username'] !== $superuser): ?>
                        <?php 
                            $is2FaEnforced = \App\Models\UserTwoFactor::isEnforced($user['uid']);
                        ?>
                        <div class="col-12 mt-3">
                            <div class="form-check form-switch form-switch-custom">
                                <input class="form-check-input" type="checkbox" id="twofactor_enforced" name="twofactor_enforced" value="1" <?php echo $is2FaEnforced ? 'checked' : ''; ?>>
                                <label class="form-check-label text-white small fw-medium" for="twofactor_enforced">Enforce Two-Factor Authentication (2FA)</label>
                            </div>
                            <div class="form-text text-secondary small">When enabled, this user must complete 2FA setup at next login. This no longer depends on the global 2FA switch.</div>
                        </div>
                        <?php endif; ?>

                        <!-- Administrator Privileges Option -->
                        <div class="col-12" id="privileges-section" style="display: none;">
                            <div class="card bg-opacity-10 bg-white border border-opacity-10 p-3 rounded-3 mt-3">
                                <h6 class="fw-bold mb-3 text-white">
                                    <i class="bi bi-shield-lock-fill text-warning me-2"></i>Administrator Privileges
                                </h6>
                                <p class="text-secondary small mb-3">Granular actions this administrator is authorized to perform:</p>
                                <div class="row g-2">
                                    <div class="col-md-6 col-sm-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="priv_sync_connection" name="priv_sync_connection" value="1" <?php echo !empty($user['priv_sync_connection']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label text-white small" for="priv_sync_connection">Sync Connections</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-sm-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="priv_add_connection" name="priv_add_connection" value="1" <?php echo !empty($user['priv_add_connection']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label text-white small" for="priv_add_connection">Add Connections</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-sm-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="priv_edit_connection" name="priv_edit_connection" value="1" <?php echo !empty($user['priv_edit_connection']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label text-white small" for="priv_edit_connection">Edit Connections</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-sm-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="priv_delete_connection" name="priv_delete_connection" value="1" <?php echo !empty($user['priv_delete_connection']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label text-white small" for="priv_delete_connection">Delete Connections</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-sm-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="priv_manage_groups" name="priv_manage_groups" value="1" <?php echo !empty($user['priv_manage_groups']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label text-white small" for="priv_manage_groups">Manage Connection Groups</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-sm-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="priv_view_session_history" name="priv_view_session_history" value="1" <?php echo !empty($user['priv_view_session_history']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label text-white small" for="priv_view_session_history">View Session History Logs</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-sm-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="priv_disconnect_session" name="priv_disconnect_session" value="1" <?php echo !empty($user['priv_disconnect_session']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label text-white small" for="priv_disconnect_session">Remote Session Disconnections</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-sm-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="priv_view_activity_logs" name="priv_view_activity_logs" value="1" <?php echo !empty($user['priv_view_activity_logs']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label text-white small" for="priv_view_activity_logs">View Activity Logs</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-sm-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="priv_export_logs" name="priv_export_logs" value="1" <?php echo !empty($user['priv_export_logs']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label text-white small" for="priv_export_logs">Export Logs Wizard</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3 mt-4 pt-3 border-top border-opacity-10">
                        <a href="<?php echo $baseUrl; ?>/users" class="btn btn-outline-light border-opacity-10">Cancel</a>
                        <button type="submit" class="btn btn-premium"><i class="bi bi-save me-1"></i>Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const roleSelect = document.getElementById("role");
    const privilegesSection = document.getElementById("privileges-section");

    function togglePrivileges() {
        if (roleSelect && roleSelect.value === "admin") {
            privilegesSection.style.display = "block";
        } else {
            privilegesSection.style.display = "none";
        }
    }

    if (roleSelect) {
        roleSelect.addEventListener("change", togglePrivileges);
        togglePrivileges();
    }

    // Password generation, toggle, copy and strength checks
    const passwordInput = document.getElementById("password");
    const generateBtn = document.getElementById("btn-generate-password");
    const togglePasswordBtn = document.getElementById("btn-toggle-password");
    const eyeIcon = document.getElementById("eye-icon");
    const strengthContainer = document.getElementById("password-strength-container");
    const strengthBar = document.getElementById("password-strength-bar");
    const strengthText = document.getElementById("password-strength-text");
    const copyText = document.getElementById("password-copy-text");

    // Toggle password visibility
    if (togglePasswordBtn) {
        togglePasswordBtn.addEventListener("click", function() {
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                eyeIcon.className = "bi bi-eye-fill";
            } else {
                passwordInput.type = "password";
                eyeIcon.className = "bi bi-eye-slash-fill";
            }
        });
    }

    // Generate random password
    function generatePassword(length = 16) {
        const chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+~`|}{[]:;?><,./-=";
        let password = "";
        
        // Ensure we get at least one of each class first
        const lowercase = "abcdefghijklmnopqrstuvwxyz";
        const uppercase = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
        const numbers = "0123456789";
        const symbols = "!@#$%^&*()_+~`|}{[]:;?><,./-=";
        
        password += lowercase.charAt(Math.floor(Math.random() * lowercase.length));
        password += uppercase.charAt(Math.floor(Math.random() * uppercase.length));
        password += numbers.charAt(Math.floor(Math.random() * numbers.length));
        password += symbols.charAt(Math.floor(Math.random() * symbols.length));
        
        for (let i = 4; i < length; i++) {
            password += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        
        // Shuffle characters
        return password.split('').sort(() => 0.5 - Math.random()).join('');
    }

    // Check strength
    function checkStrength(val) {
        if (!val) {
            strengthContainer.style.display = "none";
            return;
        }
        strengthContainer.style.display = "block";
        
        let score = 0;
        if (val.length >= 8) score++;
        if (val.length >= 12) score++;
        if (/[a-z]/.test(val)) score++;
        if (/[A-Z]/.test(val)) score++;
        if (/[0-9]/.test(val)) score++;
        if (/[^a-zA-Z0-9]/.test(val)) score++;
        
        score = Math.min(5, score);
        
        let pct = (score / 5) * 100;
        strengthBar.style.width = pct + "%";
        
        if (score <= 2) {
            strengthBar.className = "progress-bar bg-danger";
            strengthText.innerHTML = "Strength: <span class='text-danger fw-bold'>Weak</span>";
        } else if (score <= 4) {
            strengthBar.className = "progress-bar bg-warning";
            strengthText.innerHTML = "Strength: <span class='text-warning fw-bold'>Medium</span>";
        } else {
            strengthBar.className = "progress-bar bg-success";
            strengthText.innerHTML = "Strength: <span class='text-success fw-bold'>Strong</span>";
        }
    }

    if (passwordInput) {
        passwordInput.addEventListener("input", function() {
            checkStrength(this.value);
            if (this.value) {
                copyText.classList.remove("d-none");
            } else {
                copyText.classList.add("d-none");
            }
        });
    }

    if (generateBtn) {
        generateBtn.addEventListener("click", function() {
            const pass = generatePassword();
            passwordInput.value = pass;
            passwordInput.type = "text";
            if (eyeIcon) eyeIcon.className = "bi bi-eye-fill";
            
            checkStrength(pass);
            copyText.classList.remove("d-none");
            
            // Auto copy to clipboard
            navigator.clipboard.writeText(pass).then(function() {
                const originalText = copyText.innerHTML;
                copyText.innerHTML = "<i class='bi bi-check-lg text-success me-1'></i>Copied!";
                setTimeout(function() {
                    copyText.innerHTML = originalText;
                }, 2000);
            }).catch(function(err) {
                console.error("Could not copy password: ", err);
            });
        });
    }

    if (copyText) {
        copyText.addEventListener("click", function() {
            const pass = passwordInput.value;
            if (!pass) return;
            navigator.clipboard.writeText(pass).then(function() {
                const originalText = copyText.innerHTML;
                copyText.innerHTML = "<i class='bi bi-check-lg text-success me-1'></i>Copied!";
                setTimeout(function() {
                    copyText.innerHTML = originalText;
                }, 2000);
            }).catch(function(err) {
                console.error("Could not copy password: ", err);
            });
        });
    }
});
</script>

<?php require dirname(__DIR__) . '/footer.php'; ?>
