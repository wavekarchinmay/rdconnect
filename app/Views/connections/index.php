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

<div class="page-toolbar mb-4">
    <div class="page-toolbar-inner">
        <p class="page-toolbar-text small mb-0">Create, edit, and provision connection routes mapping to VNC, RDP, or SSH.</p>
        <div class="page-toolbar-actions">
            <?php if ($canSync): ?>
                <form action="<?php echo htmlspecialchars($baseUrl); ?>/connections/sync" method="POST" class="d-inline">
                    <?php echo \App\Helpers\CSRF::input(); ?>
                    <button type="submit" class="btn btn-outline-info d-flex align-items-center gap-1" title="Import connections directly configured in remote panel">
                        <i class="bi bi-arrow-repeat animate-spin-hover"></i>Sync Connections
                    </button>
                </form>
            <?php endif; ?>
            <?php if ($canAdd): ?>
                <a href="<?php echo $baseUrl; ?>/connections/add" class="btn btn-premium d-flex align-items-center gap-1">
                    <i class="bi bi-plus-lg"></i>Add Connection
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card glass-card">
    <div class="card-body p-0">
        <div class="data-list" style="--data-cols: 5">
            <div class="data-list-head">
                <div>Connection Name</div>
                <div>Protocol</div>
                <div>Host / Endpoint</div>
                <div>Group</div>
                <div class="data-cell-actions">Actions</div>
            </div>
            <?php if (empty($connections)): ?>
                <div class="data-row is-empty">
                    <i class="bi bi-hdd-network-fill fs-2 mb-2 d-block"></i>
                    No connection endpoints configured.
                </div>
            <?php else: ?>
                <?php foreach ($connections as $conn): ?>
                    <div class="data-row">
                        <div class="data-cell text-white" data-label="Connection Name">
                            <div class="d-flex align-items-center flex-wrap gap-2">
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
                        </div>
                        <div class="data-cell" data-label="Protocol">
                            <span class="protocol-badge <?php echo htmlspecialchars(\App\Helpers\Security::protocolClass($conn['protocol'] ?? '')); ?>">
                                <?php echo htmlspecialchars(\App\Helpers\Security::protocolClass($conn['protocol'] ?? '')); ?>
                            </span>
                        </div>
                        <div class="data-cell font-monospace text-secondary small" data-label="Host / Endpoint">
                            <?php echo htmlspecialchars($conn['host']); ?>:<?php echo htmlspecialchars($conn['port']); ?>
                        </div>
                        <div class="data-cell" data-label="Group">
                            <?php if (!empty($conn['group_name'])): ?>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-10">
                                    <?php echo htmlspecialchars($conn['group_name']); ?>
                                </span>
                            <?php else: ?>
                                <span class="text-secondary small">-</span>
                            <?php endif; ?>
                        </div>
                        <div class="data-cell data-cell-actions" data-label="Actions">
                            <div class="d-flex justify-content-end gap-2">
                                <?php if (App\Helpers\Session::get('user_name') === (isset($config['superuser']) ? $config['superuser'] : 'admin')): ?>
                                    <?php if (isset($conn['enabled']) && $conn['enabled'] == 0): ?>
                                        <form action="<?php echo htmlspecialchars($baseUrl); ?>/connections/toggle/<?php echo htmlspecialchars($conn['rid']); ?>" method="POST" class="d-inline">
                                            <?php echo \App\Helpers\CSRF::input(); ?>
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($conn['rid']); ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Enable Connection">
                                                <i class="bi bi-toggle-off"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?php echo htmlspecialchars($baseUrl); ?>/connections/toggle/<?php echo htmlspecialchars($conn['rid']); ?>" method="POST" class="d-inline">
                                            <?php echo \App\Helpers\CSRF::input(); ?>
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($conn['rid']); ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Disable Connection">
                                                <i class="bi bi-toggle-on"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($canSync): ?>
                                    <form action="<?php echo htmlspecialchars($baseUrl); ?>/connections/sync-one/<?php echo htmlspecialchars($conn['rid']); ?>" method="POST" class="d-inline">
                                        <?php echo \App\Helpers\CSRF::input(); ?>
                                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($conn['rid']); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="Sync Connection with remote panel">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canEdit): ?>
                                    <a href="<?php echo $baseUrl; ?>/connections/edit/<?php echo $conn['rid']; ?>" class="btn btn-sm btn-outline-info" title="Edit Connection">
                                        <i class="bi bi-pencil-fill"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form action="<?php echo htmlspecialchars($baseUrl); ?>/connections/delete/<?php echo htmlspecialchars($conn['rid']); ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this connection profile? This will also remove it from Guacamole.');">
                                        <?php echo \App\Helpers\CSRF::input(); ?>
                                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($conn['rid']); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Connection">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php echo \App\Helpers\Pagination::render($total, $limit, $page); ?>
    </div>
</div>

<?php require dirname(__DIR__) . '/footer.php'; ?>
