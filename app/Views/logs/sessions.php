<?php
// app/views/logs/sessions.php
require dirname(__DIR__) . '/header.php';

$currentUser = \App\Models\User::findByUid(\App\Helpers\Session::get('user_id'));
$superuser = $config['superuser'] ?? 'admin';
$isDefaultAdmin = (\App\Helpers\Session::get('user_name') === $superuser);
$canDisconnect = $isDefaultAdmin || !empty($currentUser['priv_disconnect_session']);
?>

<div class="mb-4">
    <p class="text-secondary mb-0 small">Monitor active connections and historical logins for remote terminals.</p>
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
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">User</th>
                        <th>Connection</th>
                        <th>Protocol</th>
                        <th>Tunnel Token (Short)</th>
                        <th>Started At</th>
                        <th>Client IP</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activeSessions)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-secondary small">No users are currently connected to remote desktops.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($activeSessions as $sess): ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-white"><?php echo htmlspecialchars($sess['username']); ?></td>
                                <td class="fw-semibold text-info"><?php echo htmlspecialchars($sess['connection_name']); ?></td>
                                <td><span class="protocol-badge <?php echo $sess['protocol']; ?>"><?php echo $sess['protocol']; ?></span></td>
                                <td class="font-monospace text-secondary small" title="<?php echo htmlspecialchars($sess['session_id']); ?>">
                                    <?php echo htmlspecialchars(substr($sess['session_id'], 0, 16)); ?>...
                                </td>
                                <td class="font-monospace text-secondary small"><?php echo htmlspecialchars($sess['started_at']); ?></td>
                                <td class="font-monospace text-secondary small"><?php echo htmlspecialchars($sess['ip_address']); ?></td>
                                <td class="text-end pe-4">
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
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Historical Logs Section -->
<div class="card glass-card">
    <div class="card-header border-bottom border-opacity-10 bg-transparent py-3">
        <h5 class="card-title fw-bold mb-0 text-white">Historical Logs</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">User</th>
                        <th>Connection Name</th>
                        <th>Protocol</th>
                        <th>Started At</th>
                        <th>Ended At</th>
                        <th>Duration</th>
                        <th class="pe-4">Client IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-secondary">No connection history logs found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-white"><?php echo htmlspecialchars($log['username']); ?></td>
                                <td class="text-white"><?php echo htmlspecialchars($log['connection_name']); ?></td>
                                <td><span class="protocol-badge <?php echo $log['protocol']; ?>"><?php echo $log['protocol']; ?></span></td>
                                <td class="font-monospace text-secondary small"><?php echo htmlspecialchars($log['started_at']); ?></td>
                                <td class="font-monospace text-secondary small">
                                    <?php echo $log['ended_at'] ? htmlspecialchars($log['ended_at']) : '<span class="text-success small">Active</span>'; ?>
                                </td>
                                <td class="text-secondary small">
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
                                </td>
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

<?php require dirname(__DIR__) . '/footer.php'; ?>
