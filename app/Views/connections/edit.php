<?php
// app/views/connections/edit.php
require dirname(__DIR__) . '/header.php';
use App\Helpers\CSRF;
$superuser = $config['superuser'] ?? 'admin';
$protocolPorts = $protocolPorts ?? ['rdp' => 3389, 'vnc' => 5900, 'ssh' => 22];
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card glass-card">
            <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
                <h5 class="card-title fw-bold mb-0">Modify Connection: <?php echo htmlspecialchars($connection['name']); ?></h5>
            </div>
            <div class="card-body p-4">
                <form action="<?php echo $baseUrl; ?>/connections/edit/<?php echo $connection['rid']; ?>" method="POST">
                    <!-- CSRF Protection -->
                    <?php echo CSRF::input(); ?>
                    
                    <!-- Hidden ID -->
                    <input type="hidden" name="id" value="<?php echo $connection['rid']; ?>">

                    <div class="row g-3">
                        <!-- Connection Name -->
                        <div class="col-md-6">
                            <label for="name" class="form-label text-secondary small fw-medium">Connection Name</label>
                            <input type="text" class="form-control form-control-custom" id="name" name="name" value="<?php echo htmlspecialchars($connection['name']); ?>" required>
                        </div>
                        
                        <!-- Protocol Select -->
                        <div class="col-md-6">
                            <label for="protocol" class="form-label text-secondary small fw-medium">Protocol</label>
                            <select class="form-select form-control-custom" id="protocol" name="protocol" required>
                                <option value="rdp" <?php echo ($connection['protocol'] === 'rdp') ? 'selected' : ''; ?>>RDP (Remote Desktop Protocol)</option>
                                <option value="vnc" <?php echo ($connection['protocol'] === 'vnc') ? 'selected' : ''; ?>>VNC (Virtual Network Computing)</option>
                                <option value="ssh" <?php echo ($connection['protocol'] === 'ssh') ? 'selected' : ''; ?>>SSH (Secure Shell)</option>
                            </select>
                        </div>

                        <!-- Host Endpoint -->
                        <div class="col-md-8">
                            <label for="host" class="form-label text-secondary small fw-medium">Host Address / IP</label>
                            <input type="text" class="form-control form-control-custom" id="host" name="host" value="<?php echo htmlspecialchars($connection['host']); ?>" required>
                        </div>

                        <!-- Port -->
                        <div class="col-md-4">
                            <label for="port" class="form-label text-secondary small fw-medium">Port</label>
                            <input type="number" class="form-control form-control-custom" id="port" name="port" value="<?php echo htmlspecialchars($connection['port']); ?>" required>
                        </div>

                        <!-- Username -->
                        <div class="col-md-6">
                            <label for="username" class="form-label text-secondary small fw-medium">Credential Username (Optional)</label>
                            <input type="text" class="form-control form-control-custom" id="username" name="username" value="<?php echo htmlspecialchars($connection['username'] ?? ''); ?>" placeholder="e.g. Administrator">
                        </div>

                        <!-- Password -->
                        <div class="col-md-6">
                            <label for="password" class="form-label text-secondary small fw-medium">Credential Password (Optional)</label>
                            <input type="password" class="form-control form-control-custom" id="password" name="password" placeholder="Enter password or leave unchanged">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="clear_password" name="clear_password" value="1">
                                <label class="form-check-label text-secondary small fw-medium" for="clear_password">
                                    Clear existing password
                                </label>
                            </div>
                        </div>

                        <!-- Group Category -->
                        <div class="col-md-12">
                            <label for="group_gid" class="form-label text-secondary small fw-medium">Connection Group</label>
                            <select class="form-select form-control-custom" id="group_gid" name="group_gid">
                                <option value="">No Group</option>
                                <?php foreach ($groups as $group): ?>
                                    <option value="<?php echo $group['gid']; ?>" <?php echo ($connection['group_gid'] === $group['gid']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($group['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Concurrent sessions (Guacamole max-connections) -->
                        <div class="col-md-12">
                            <div class="form-check form-switch form-section-card p-3 ms-0">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="allow_sharing" name="allow_sharing" value="1" <?php echo !empty($connection['allow_sharing']) ? 'checked' : ''; ?>>
                                <label class="form-check-label small fw-medium" for="allow_sharing">
                                    <i class="bi bi-people-fill me-1 text-primary"></i>Allow concurrent sessions
                                </label>
                                <div class="text-secondary small ms-4 mt-1" style="font-size: 0.75rem;">Lets more than one user or browser tab connect to this profile at the same time (Guacamole max-connections). This is not a Guacamole sharing profile.</div>
                            </div>
                        </div>

                        <!-- Connection Status -->
                        <?php if (App\Helpers\Session::get('user_name') === $superuser): ?>
                            <div class="col-md-12">
                                <div class="form-check form-switch form-section-card p-3 ms-0">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" id="enabled" name="enabled" value="1" <?php echo (!isset($connection['enabled']) || $connection['enabled'] == 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label small fw-medium" for="enabled">
                                        <i class="bi bi-power me-1 text-success"></i>Connection Status (Enabled)
                                    </label>
                                    <div class="text-secondary small ms-4 mt-1" style="font-size: 0.75rem;">If disabled, the connection is shown as inactive/dummy on the user dashboard and cannot be connected to.</div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- SFTP File Transfer Options -->
                        <div class="col-md-12">
                            <div class="form-check form-switch form-section-card p-3 ms-0">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="sftp_enable" name="sftp_enable" value="1" <?php echo !empty($connection['sftp_enable']) ? 'checked' : ''; ?>>
                                <label class="form-check-label small fw-medium" for="sftp_enable">
                                    <i class="bi bi-folder-symlink-fill me-1 text-info"></i>Enable SFTP File Transfer
                                </label>
                                <div class="text-secondary small ms-4 mt-1" style="font-size: 0.75rem;">Enables Guacamole SFTP (Ctrl+Alt+Shift devices menu). Required for VNC/SSH file transfer; optional alongside the RDP virtual drive.</div>
                            </div>
                        </div>

                        <div class="col-md-12 d-none" id="sftp-settings-container">
                            <div class="p-3 rounded-3 border border-opacity-10 mb-2 bg-dark bg-opacity-25" style="border-color: rgba(255, 255, 255, 0.15) !important;">
                                <h6 class="small fw-bold text-white mb-3"><i class="bi bi-sliders me-1 text-info"></i>SFTP Parameter Configuration</h6>
                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <label for="sftp_host" class="form-label text-secondary small fw-medium">SFTP Host / IP</label>
                                        <input type="text" class="form-control form-control-custom" id="sftp_host" name="sftp_host" value="<?php echo htmlspecialchars($connection['sftp_host'] ?? ''); ?>" placeholder="e.g. 192.168.1.50 (leave blank to default to main connection host)">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="sftp_port" class="form-label text-secondary small fw-medium">SFTP Port</label>
                                        <input type="number" class="form-control form-control-custom" id="sftp_port" name="sftp_port" value="<?php echo htmlspecialchars($connection['sftp_port'] ?? '22'); ?>" placeholder="22">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="sftp_username" class="form-label text-secondary small fw-medium">SFTP Username</label>
                                        <input type="text" class="form-control form-control-custom" id="sftp_username" name="sftp_username" value="<?php echo htmlspecialchars($connection['sftp_username'] ?? ''); ?>" placeholder="e.g. root or ubuntu">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="sftp_password" class="form-label text-secondary small fw-medium">SFTP Password</label>
                                        <input type="password" class="form-control form-control-custom" id="sftp_password" name="sftp_password" placeholder="Enter SFTP password or leave unchanged">
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="clear_sftp_password" name="clear_sftp_password" value="1">
                                            <label class="form-check-label text-secondary small fw-medium" for="clear_sftp_password">
                                                Clear existing SFTP password
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <label for="sftp_directory" class="form-label text-secondary small fw-medium">SFTP Default Upload Directory (Optional)</label>
                                        <input type="text" class="form-control form-control-custom" id="sftp_directory" name="sftp_directory" value="<?php echo htmlspecialchars($connection['sftp_directory'] ?? ''); ?>" placeholder="e.g. /home/ubuntu/uploads (defaults to connection home directory if blank)">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- User Access Permissions -->
                        <div class="col-md-12 mt-4">
                            <h6 class="fw-bold mb-2">User Access Control (Permissions)</h6>
                            <p class="text-secondary small mb-3">Select which users are allowed to access this remote system.</p>
                            
                            <div class="row g-3 ms-0" style="max-height: 250px; overflow-y: auto; padding-right: 5px;">
                                <?php if (empty($users)): ?>
                                    <div class="col-12 text-secondary small py-3 text-center">No user accounts found.</div>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <?php 
                                            $isAdmin = ($user['role'] === 'admin');
                                            $isChecked = $isAdmin || in_array($user['uid'], $assignedUsers); 
                                            $activeClass = $isChecked ? 'active-permission' : '';
                                        ?>
                                        <div class="col-md-4 col-sm-6 ps-0 mb-2">
                                            <label class="d-flex align-items-center justify-content-between p-3 rounded-3 user-permission-card <?php echo $activeClass; ?> <?php echo $isAdmin ? 'pe-none opacity-75' : ''; ?>" 
                                                   for="user-check-<?php echo $user['uid']; ?>">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-semibold text-uppercase" 
                                                         style="width: 36px; height: 36px; background: rgba(var(--accent-glow-rgb), 0.1); border: 1px solid rgba(var(--accent-glow-rgb), 0.2); color: var(--accent-indigo); font-size: 0.85rem;">
                                                        <?php echo substr($user['username'], 0, 2); ?>
                                                    </div>
                                                    <div>
                                                        <div class="fw-semibold text-white small"><?php echo htmlspecialchars($user['username']); ?></div>
                                                        <div class="text-secondary font-monospace text-uppercase" style="font-size: 0.65rem;">
                                                            <?php echo htmlspecialchars($user['role']); ?>
                                                            <?php if ($isAdmin): ?>
                                                                <span class="text-info ms-1" style="font-size: 0.6rem;">(Full Access)</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="form-check m-0">
                                                    <input class="form-check-input permission-checkbox" 
                                                           type="checkbox" 
                                                           name="users[]" 
                                                           value="<?php echo $user['uid']; ?>" 
                                                           id="user-check-<?php echo $user['uid']; ?>" 
                                                           <?php echo $isChecked ? 'checked' : ''; ?>
                                                           <?php echo $isAdmin ? 'disabled' : ''; ?>>
                                                    <?php if ($isAdmin): ?>
                                                        <input type="hidden" name="users[]" value="<?php echo $user['uid']; ?>">
                                                    <?php endif; ?>
                                                </div>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-3 mt-4 pt-3 border-top border-opacity-10">
                        <a href="<?php echo $baseUrl; ?>/connections" class="btn btn-outline-light border-opacity-10">Cancel</a>
                        <button type="submit" class="btn btn-premium"><i class="bi bi-save me-1"></i>Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const protocol = document.getElementById("protocol");
    const port = document.getElementById("port");

    const ports = <?php echo json_encode($protocolPorts); ?>;

    protocol.addEventListener("change", function() {
        const selected = this.value;
        if (ports[selected]) {
            port.value = ports[selected];
        }
    });

    // SFTP configuration toggle
    const sftpEnable = document.getElementById("sftp_enable");
    const sftpSettings = document.getElementById("sftp-settings-container");

    function toggleSftpFields() {
        if (sftpEnable.checked) {
            sftpSettings.classList.remove("d-none");
        } else {
            sftpSettings.classList.add("d-none");
        }
    }

    sftpEnable.addEventListener("change", toggleSftpFields);
    toggleSftpFields(); // Run initially

    // Toggle active state for permission cards
    const checkboxes = document.querySelectorAll(".permission-checkbox");
    checkboxes.forEach(chk => {
        chk.addEventListener("change", function() {
            const card = this.closest(".user-permission-card");
            if (this.checked) {
                card.classList.add("active-permission");
            } else {
                card.classList.remove("active-permission");
            }
        });
    });
});
</script>

<?php require dirname(__DIR__) . '/footer.php'; ?>
