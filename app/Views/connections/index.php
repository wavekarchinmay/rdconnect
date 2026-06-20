<?php
// app/views/connections/index.php
require dirname(__DIR__) . '/header.php';
?>

<?php 
    $currentUser = \App\Models\User::findByUid(\App\Helpers\Session::get('user_id'));
    $superuser = isset($config['superuser']) ? $config['superuser'] : 'admin';
    $isDefaultAdmin = (\App\Helpers\Session::get('user_name') === $superuser);
    $canSync = $isDefaultAdmin || !empty($currentUser['priv_sync_connection']);
    $canAdd = $isDefaultAdmin || !empty($currentUser['priv_add_connection']);
    $canEdit = $isDefaultAdmin || !empty($currentUser['priv_edit_connection']);
    $canDelete = $isDefaultAdmin || !empty($currentUser['priv_delete_connection']);
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <p class="text-secondary mb-0 small">Create, edit, and provision connection routes mapping to VNC, RDP, or SSH.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canSync): ?>
            <a href="<?php echo $baseUrl; ?>/connections/sync" class="btn btn-outline-info d-flex align-items-center gap-1" title="Import connections directly configured in remote panel">
                <i class="bi bi-arrow-repeat animate-spin-hover"></i>Sync Connections
            </a>
        <?php endif; ?>
        <?php if ($canAdd): ?>
            <a href="<?php echo $baseUrl; ?>/connections/add" class="btn btn-premium d-flex align-items-center gap-1">
                <i class="bi bi-plus-lg"></i>Add Connection
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="card glass-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Connection Name</th>
                        <th>Protocol</th>
                        <th>Host / Endpoint</th>
                        <th>Group</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($connections)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-secondary">
                                <i class="bi bi-hdd-network-fill fs-2 mb-2 d-block"></i>
                                No connection endpoints configured.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($connections as $conn): ?>
                            <tr>
                                <td class="ps-4 text-white">
                                    <div class="d-flex align-items-center gap-2">
                                        <span><?php echo htmlspecialchars($conn['name']); ?></span>
                                        <?php if (isset($conn['enabled']) && $conn['enabled'] == 0): ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-10 py-0.5 px-2 rounded-2" style="font-size: 0.65rem; font-weight: 600;">
                                                <i class="bi bi-x-circle-fill me-1"></i>Disabled
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($conn['rdc_connection_id'])): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-10 py-0.5 px-2 rounded-2 font-monospace" style="font-size: 0.65rem; font-weight: 600;">
                                                <i class="bi bi-cloud-check-fill me-1"></i>Synced
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-10 py-0.5 px-2 rounded-2" style="font-size: 0.65rem; font-weight: 600;" title="This connection profile is not yet provisioned in the remote panel. Click the Sync button to connect it.">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>Unsynced
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="protocol-badge <?php echo $conn['protocol']; ?>">
                                        <?php echo $conn['protocol']; ?>
                                    </span>
                                </td>
                                <td class="font-monospace text-secondary small">
                                    <?php echo htmlspecialchars($conn['host']); ?>:<?php echo htmlspecialchars($conn['port']); ?>
                                </td>
                                <td>
                                    <?php if (!empty($conn['group_name'])): ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-10">
                                            <?php echo htmlspecialchars($conn['group_name']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-secondary small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-flex justify-content-end gap-2">
                                                                        <?php if (App\Helpers\Session::get('user_name') === (isset($config['superuser']) ? $config['superuser'] : 'admin')): ?>
                                            <?php if (isset($conn['enabled']) && $conn['enabled'] == 0): ?>
                                                <a href="<?php echo $baseUrl; ?>/connections/toggle/<?php echo $conn['rid']; ?>" class="btn btn-sm btn-outline-success" title="Enable Connection">
                                                    <i class="bi bi-toggle-off"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="<?php echo $baseUrl; ?>/connections/toggle/<?php echo $conn['rid']; ?>" class="btn btn-sm btn-outline-warning" title="Disable Connection">
                                                    <i class="bi bi-toggle-on"></i>
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($canSync): ?>
                                            <a href="<?php echo $baseUrl; ?>/connections/sync-one/<?php echo $conn['rid']; ?>" class="btn btn-sm btn-outline-secondary" title="Sync Connection with remote panel">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($canEdit): ?>
                                            <a href="<?php echo $baseUrl; ?>/connections/edit/<?php echo $conn['rid']; ?>" class="btn btn-sm btn-outline-info" title="Edit Connection">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($canDelete): ?>
                                            <a href="<?php echo $baseUrl; ?>/connections/delete/<?php echo $conn['rid']; ?>?csrf_token=<?php echo App\Helpers\CSRF::generate(); ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               title="Delete Connection"
                                               onclick="return confirm('Are you sure you want to delete this connection profile? This will also remove it from RDConnect.');">
                                                <i class="bi bi-trash-fill"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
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
