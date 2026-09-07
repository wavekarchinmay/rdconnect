<?php
// app/views/remote-devices.php
require __DIR__ . '/header.php';
$superuser = $config['superuser'] ?? 'admin';
?>

<!-- Connections Listing Header & Search Panel -->
<div class="page-toolbar mb-4">
    <div class="page-toolbar-inner">
        <div class="page-toolbar-text">
            <h5 class="fw-bold mb-1">Authorized Remote Terminals</h5>
            <p class="small mb-0">Select a system below to launch an embedded browser connection session.</p>
        </div>
        <div class="page-toolbar-actions">
            <select class="rd-toolbar-control" id="group-filter">
                <option value="">All Groups</option>
                <?php foreach ($groups as $group): ?>
                    <option value="<?php echo htmlspecialchars($group['name']); ?>"><?php echo htmlspecialchars($group['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <label class="rd-toolbar-search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="text" id="search-input" placeholder="Search systems..." autocomplete="off">
            </label>
        </div>
    </div>
</div>

<!-- Connections Cards Grid -->
<div class="row g-3 g-md-4" id="connections-grid">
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
                $proto = \App\Helpers\Security::protocolClass($conn['protocol'] ?? '');
            ?>
            <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 connection-item-card"
                 data-name="<?php echo htmlspecialchars(strtolower($conn['name'])); ?>"
                 data-host="<?php echo htmlspecialchars(strtolower($conn['host'])); ?>"
                 data-group="<?php echo htmlspecialchars($conn['group_name'] ?? ''); ?>">

                <article class="rd-pc-card protocol-<?php echo htmlspecialchars($proto); ?><?php echo $showAsDisabled ? ' is-disabled' : ''; ?>">
                    <div class="rd-pc-preview" aria-hidden="true">
                        <div class="rd-pc-desktop">
                            <div class="rd-pc-window">
                                <div class="rd-pc-titlebar">
                                    <span></span><span></span><span></span>
                                </div>
                                <div class="rd-pc-window-body"></div>
                            </div>
                            <div class="rd-pc-taskbar">
                                <span class="rd-pc-start"></span>
                            </div>
                        </div>
                        <div class="rd-pc-preview-meta">
                            <span class="rd-pc-protocol"><?php echo htmlspecialchars(strtoupper($proto)); ?></span>
                            <?php if ($showAsDisabled): ?>
                                <span class="rd-pc-chip is-danger">Disabled</span>
                            <?php elseif ($isDisabled): ?>
                                <span class="rd-pc-chip is-warn" title="This connection is disabled but accessible via admin bypass">Admin bypass</span>
                            <?php endif; ?>
                            <?php if (!empty($conn['group_name'])): ?>
                                <span class="rd-pc-chip"><?php echo htmlspecialchars($conn['group_name']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="rd-pc-body">
                        <h3 class="rd-pc-name"><?php echo htmlspecialchars($conn['name']); ?></h3>
                        <p class="rd-pc-host"><?php echo htmlspecialchars($conn['host']); ?>:<?php echo htmlspecialchars($conn['port']); ?></p>
                        <?php if ($showAsDisabled): ?>
                            <button type="button" class="rd-pc-connect" disabled>Disabled</button>
                        <?php else: ?>
                            <a href="<?php echo $baseUrl; ?>/connections/launch/<?php echo htmlspecialchars($conn['rid']); ?>" class="rd-pc-connect" target="_blank" rel="noopener">Connect</a>
                        <?php endif; ?>
                    </div>
                </article>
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

            card.style.display = (matchesSearch && matchesGroup) ? "" : "none";
        });
    }

    if (searchInput) searchInput.addEventListener("input", filterConnections);
    if (groupFilter) groupFilter.addEventListener("change", filterConnections);
});
</script>

<?php require __DIR__ . '/footer.php'; ?>
