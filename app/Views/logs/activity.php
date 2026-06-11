<?php
// app/views/logs/activity.php
require dirname(__DIR__) . '/header.php';
?>

<div class="mb-4">
    <p class="text-secondary mb-0 small">Audit history of all administrative actions, logins, configuration adjustments, and security operations.</p>
</div>

<div class="card glass-card">
    <div class="card-header border-bottom border-opacity-10 bg-transparent py-3 d-flex align-items-center justify-content-between">
        <h5 class="card-title fw-bold mb-0">System Activity Trail</h5>
        <div class="col-md-3">
            <input type="text" class="form-control form-control-custom form-control-sm" id="log-search" placeholder="Quick filter logs...">
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0" id="logs-table">
                <thead>
                    <tr>
                        <th class="ps-4">Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th class="pe-4">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-secondary">No activity logs found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr class="log-row">
                                <td class="ps-4 font-monospace text-secondary small"><?php echo htmlspecialchars($log['created_at']); ?></td>
                                <td class="fw-semibold text-white">
                                    <?php echo htmlspecialchars($log['username'] ?? 'System / Anonymous'); ?>
                                </td>
                                <td>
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
                                </td>
                                <td class="text-secondary small"><?php echo htmlspecialchars($log['details']); ?></td>
                                <td class="font-monospace text-secondary small pe-4"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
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
