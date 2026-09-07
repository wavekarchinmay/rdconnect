<?php
// app/views/logs/activity.php
require dirname(__DIR__) . '/header.php';
?>

<div class="page-toolbar mb-4">
    <div class="page-toolbar-inner">
        <p class="page-toolbar-text small mb-0">Audit history of all administrative actions, logins, configuration adjustments, and security operations.</p>
    </div>
</div>

<div class="card glass-card">
    <div class="card-header border-bottom border-opacity-10 bg-transparent py-3 d-flex align-items-center justify-content-between">
        <h5 class="card-title fw-bold mb-0">System Activity Trail</h5>
        <div class="col-md-3">
            <input type="text" class="form-control form-control-custom form-control-sm" id="log-search" placeholder="Quick filter logs...">
        </div>
    </div>
    <div class="card-body p-0">
        <div class="data-list" id="logs-table" style="--data-cols: 5">
            <div class="data-list-head">
                <div>Timestamp</div>
                <div>User</div>
                <div>Action</div>
                <div>Details</div>
                <div>IP Address</div>
            </div>
            <?php if (empty($logs)): ?>
                <div class="data-row is-empty">No activity logs found.</div>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <div class="data-row log-row">
                        <div class="data-cell font-monospace text-secondary small" data-label="Timestamp"><?php echo htmlspecialchars($log['created_at']); ?></div>
                        <div class="data-cell fw-semibold text-white" data-label="User">
                            <?php echo htmlspecialchars($log['username'] ?? 'System / Anonymous'); ?>
                        </div>
                        <div class="data-cell" data-label="Action">
                            <?php
                            $badgeClass = 'bg-secondary';
                            if (str_contains($log['action'], 'create')) $badgeClass = 'bg-success';
                            elseif (str_contains($log['action'], 'delete')) $badgeClass = 'bg-danger';
                            elseif (str_contains($log['action'], 'update')) $badgeClass = 'bg-info';
                            elseif (str_contains($log['action'], 'failed')) $badgeClass = 'bg-warning text-dark';
                            elseif (str_contains($log['action'], 'success')) $badgeClass = 'bg-success';
                            ?>
                            <span class="badge <?php echo $badgeClass; ?> bg-opacity-15 border border-opacity-10 py-1 px-2 rounded-2 small" style="font-size: 0.75rem;">
                                <?php echo htmlspecialchars($log['action']); ?>
                            </span>
                        </div>
                        <div class="data-cell text-secondary small" data-label="Details"><?php echo htmlspecialchars($log['details']); ?></div>
                        <div class="data-cell font-monospace text-secondary small" data-label="IP Address"><?php echo htmlspecialchars($log['ip_address']); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php echo \App\Helpers\Pagination::render($total, $limit, $page); ?>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const searchInput = document.getElementById("log-search");
    const rows = document.querySelectorAll(".log-row");

    if (searchInput) {
        searchInput.addEventListener("input", function() {
            const query = this.value.toLowerCase().trim();
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        });
    }
});
</script>

<?php require dirname(__DIR__) . '/footer.php'; ?>
