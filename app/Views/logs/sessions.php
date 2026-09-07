<?php
// app/views/logs/sessions.php
require dirname(__DIR__) . '/header.php';

$currentUser = \App\Models\User::findByUid(\App\Helpers\Session::get('user_id'));
$superuser = $config['superuser'] ?? 'admin';
$isDefaultAdmin = (\App\Helpers\Session::get('user_name') === $superuser);
$canDisconnect = $isDefaultAdmin || !empty($currentUser['priv_disconnect_session']);
?>

<div class="page-toolbar mb-4">
    <div class="page-toolbar-inner">
        <p class="page-toolbar-text small mb-0">Monitor active connections and historical logins for remote terminals.</p>
    </div>
</div>

<!-- Active Sessions Section -->
<div class="card glass-card mb-4">
    <div class="card-header border-bottom border-opacity-10 bg-transparent py-3 d-flex align-items-center justify-content-between">
        <h5 class="card-title fw-bold mb-0 text-success"><span class="status-dot me-2 bg-success"></span>Active Remote Sessions</h5>
        <?php if (!empty($activeSessions) && $canDisconnect): ?>
            <form action="<?php echo $baseUrl; ?>/logs/session/disconnect-all" method="POST" class="mb-0" onsubmit="return confirm('Are you sure you want to disconnect ALL active remote sessions?');">
                <?php echo App\Helpers\CSRF::input(); ?>
                <button type="submit" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1 rounded-2" style="font-size: 0.8rem; font-weight: 600;">
                    <i class="bi bi-power"></i>Disconnect All
                </button>
            </form>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="data-list" style="--data-cols: 7">
            <div class="data-list-head">
                <div>User</div>
                <div>Connection</div>
                <div>Protocol</div>
                <div>Tunnel Token (Short)</div>
                <div>Started At</div>
                <div>Client IP</div>
                <div class="data-cell-actions">Actions</div>
            </div>
            <?php if (empty($activeSessions)): ?>
                <div class="data-row is-empty">No users are currently connected to remote desktops.</div>
            <?php else: ?>
                <?php foreach ($activeSessions as $sess): ?>
                    <div class="data-row">
                        <div class="data-cell fw-semibold text-white" data-label="User"><?php echo htmlspecialchars($sess['username']); ?></div>
                        <div class="data-cell fw-semibold text-info" data-label="Connection"><?php echo htmlspecialchars($sess['connection_name']); ?></div>
                        <div class="data-cell" data-label="Protocol"><span class="protocol-badge <?php echo htmlspecialchars(\App\Helpers\Security::protocolClass($sess['protocol'] ?? '')); ?>"><?php echo htmlspecialchars(\App\Helpers\Security::protocolClass($sess['protocol'] ?? '')); ?></span></div>
                        <div class="data-cell font-monospace text-secondary small" data-label="Tunnel Token (Short)">
                            <?php echo htmlspecialchars(substr(hash('sha256', (string)$sess['session_id']), 0, 12)); ?>
                        </div>
                        <div class="data-cell font-monospace text-secondary small" data-label="Started At"><?php echo htmlspecialchars($sess['started_at']); ?></div>
                        <div class="data-cell font-monospace text-secondary small" data-label="Client IP"><?php echo htmlspecialchars($sess['ip_address']); ?></div>
                        <div class="data-cell data-cell-actions" data-label="Actions">
                            <?php if ($canDisconnect): ?>
                                <form action="<?php echo $baseUrl; ?>/logs/session/disconnect" method="POST" class="d-inline mb-0" onsubmit="return confirm('Are you sure you want to disconnect this remote session?');">
                                    <?php echo App\Helpers\CSRF::input(); ?>
                                    <input type="hidden" name="active_connection_id" value="<?php echo htmlspecialchars($sess['active_connection_id']); ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2 rounded-2" title="Disconnect Session">
                                        <i class="bi bi-power"></i> Disconnect
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-secondary small">-</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Historical Logs Section -->
<div class="card glass-card">
    <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
        <h5 class="card-title fw-bold mb-0 text-white">Historical Logs</h5>
    </div>
    <div class="card-body p-0">
        <div class="data-list" style="--data-cols: 7">
            <div class="data-list-head">
                <div>User</div>
                <div>Connection Name</div>
                <div>Protocol</div>
                <div>Started At</div>
                <div>Ended At</div>
                <div>Duration</div>
                <div>Client IP</div>
            </div>
            <?php if (empty($logs)): ?>
                <div class="data-row is-empty">No connection history logs found.</div>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <div class="data-row">
                        <div class="data-cell fw-semibold text-white" data-label="User"><?php echo htmlspecialchars($log['username']); ?></div>
                        <div class="data-cell text-white" data-label="Connection Name"><?php echo htmlspecialchars($log['connection_name']); ?></div>
                        <div class="data-cell" data-label="Protocol"><span class="protocol-badge <?php echo htmlspecialchars(\App\Helpers\Security::protocolClass($log['protocol'] ?? '')); ?>"><?php echo htmlspecialchars(\App\Helpers\Security::protocolClass($log['protocol'] ?? '')); ?></span></div>
                        <div class="data-cell font-monospace text-secondary small" data-label="Started At"><?php echo htmlspecialchars($log['started_at']); ?></div>
                        <div class="data-cell font-monospace text-secondary small" data-label="Ended At">
                            <?php echo $log['ended_at'] ? htmlspecialchars($log['ended_at']) : '<span class="text-success small">Active</span>'; ?>
                        </div>
                        <div class="data-cell text-secondary small" data-label="Duration">
                            <?php
                            if ($log['ended_at']) {
                                $start = strtotime($log['started_at']);
                                $end = strtotime($log['ended_at']);
                                $diff = $end - $start;
                                if ($diff < 60) echo "$diff sec";
                                elseif ($diff < 3600) echo round($diff / 60) . " min";
                                else echo round($diff / 3600, 1) . " hr";
                            } else {
                                echo "-";
                            }
                            ?>
                        </div>
                        <div class="data-cell font-monospace text-secondary small" data-label="Client IP"><?php echo htmlspecialchars($log['ip_address']); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php echo \App\Helpers\Pagination::render($total, $limit, $page); ?>
    </div>
</div>

<?php require dirname(__DIR__) . '/footer.php'; ?>
