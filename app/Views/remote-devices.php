<?php
// app/views/remote-devices.php
require __DIR__ . '/header.php';
$superuser = $config['superuser'] ?? 'admin';
?>

<!-- Connections Listing Header & Search Panel -->
<div class="row align-items-center mb-4">
    <div class="col-md-5 mb-2 mb-md-0">
        <h5 class="fw-bold mb-0">Authorized Remote Terminals</h5>
        <p class="text-secondary mb-0 small">Select a system below to launch an embedded browser connection session.</p>
    </div>
    <div class="col-md-7">
        <div class="row g-2 justify-content-md-end">
            <!-- Group filter -->
            <div class="col-sm-5">
                <select class="form-select form-control-custom shadow-sm" id="group-filter">
                    <option value="">All Groups</option>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?php echo htmlspecialchars($group['name']); ?>"><?php echo htmlspecialchars($group['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- Search field -->
            <div class="col-sm-6">
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-transparent border-end-0 text-secondary" style="border: 1px solid var(--panel-border); border-radius: 8px 0 0 8px;">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" class="form-control form-control-custom border-start-0" id="search-input" placeholder="Search systems..." style="border-radius: 0 8px 8px 0;">
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Connections Cards Grid -->
<div class="row g-4" id="connections-grid">
    <?php if (empty($connections)): ?>
        <div class="col-12 text-center py-5">
            <div class="card glass-card p-5">
                <i class="bi bi-hdd-network-fill text-secondary fs-1 mb-3"></i>
                <h5>No Connections Available</h5>
                <p class="text-secondary">You do not have permission to access any remote systems currently. Please contact your administrator.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($connections as $conn): ?>
            <?php 
                $isDisabled = isset($conn['enabled']) && $conn['enabled'] == 0;
                $isAdminBypass = (\App\Helpers\Session::get('user_name') === $superuser);
                $showAsDisabled = $isDisabled && !$isAdminBypass;
            ?>
            <div class="col-md-4 col-sm-6 connection-item-card" 
                 data-name="<?php echo htmlspecialchars(strtolower($conn['name'])); ?>"
                 data-host="<?php echo htmlspecialchars(strtolower($conn['host'])); ?>"
                 data-group="<?php echo htmlspecialchars($conn['group_name'] ?? ''); ?>">
                 
                <div class="card glass-card connection-card protocol-<?php echo $conn['protocol']; ?> h-100 p-3" style="<?php echo $showAsDisabled ? 'filter: grayscale(0.8); opacity: 0.5; pointer-events: none;' : ''; ?>">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="protocol-badge <?php echo $conn['protocol']; ?>"><?php echo $conn['protocol']; ?></span>
                        <div class="d-flex gap-1 align-items-center">
                            <?php if ($showAsDisabled): ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-10 py-1 px-2 rounded-2 small" style="font-size: 0.75rem;">
                                    <i class="bi bi-x-circle-fill me-1"></i>Disabled
                                </span>
                            <?php elseif ($isDisabled): ?>
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-10 py-1 px-2 rounded-2 small" style="font-size: 0.75rem;" title="This connection is disabled but accessible via admin bypass">
                                    <i class="bi bi-shield-check me-1"></i>Inactive (Admin Bypass)
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($conn['group_name'])): ?>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-10 py-1 px-2 rounded-2 small" style="font-size: 0.75rem;">
                                    <?php echo htmlspecialchars($conn['group_name']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <h5 class="fw-bold mb-1 text-white"><?php echo htmlspecialchars($conn['name']); ?></h5>
                    <p class="text-secondary font-monospace small mb-4">
                        <i class="bi bi-pc-display me-1"></i><?php echo htmlspecialchars($conn['host']); ?>:<?php echo htmlspecialchars($conn['port']); ?>
                    </p>
                    
                    <div class="d-flex gap-2 mt-auto" style="pointer-events: auto;">
                        <?php if ($showAsDisabled): ?>
                            <button class="btn btn-secondary w-100 text-center disabled" disabled style="cursor: not-allowed; opacity: 0.6;">
                                <i class="bi bi-slash-circle me-2"></i>Disabled
                            </button>
                        <?php else: ?>
                            <a href="<?php echo $baseUrl; ?>/connections/launch/<?php echo $conn['rid']; ?>" class="btn btn-premium w-100 text-center" target="_blank">
                                <i class="bi bi-box-arrow-up-right me-2"></i>Connect
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const searchInput = document.getElementById("search-input");
    const groupFilter = document.getElementById("group-filter");
    const cards = document.querySelectorAll(".connection-item-card");

    function filterConnections() {
        const query = searchInput.value.toLowerCase().trim();
        const selectedGroup = groupFilter.value;

        cards.forEach(card => {
            const name = card.getAttribute("data-name");
            const host = card.getAttribute("data-host");
            const group = card.getAttribute("data-group");

            const matchesSearch = name.includes(query) || host.includes(query);
            const matchesGroup = !selectedGroup || group === selectedGroup;

            if (matchesSearch && matchesGroup) {
                card.style.display = "block";
            } else {
                card.style.display = "none";
            }
        });
    }

    if (searchInput) searchInput.addEventListener("input", filterConnections);
    if (groupFilter) groupFilter.addEventListener("change", filterConnections);
});
</script>

<?php require __DIR__ . '/footer.php'; ?>
