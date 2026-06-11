<?php
// app/views/connections/groups.php
require dirname(__DIR__) . '/header.php';
use App\Helpers\CSRF;
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <p class="text-secondary mb-0 small">Create and categorize connection groups to keep your remote terminals organized.</p>
    </div>
    <button type="button" class="btn btn-premium d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#addGroupModal">
        <i class="bi bi-plus-lg"></i>Add Group
    </button>
</div>

<div class="card glass-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Group Name</th>
                        <th>Description</th>
                        <th>Connections</th>
                        <th>Created Date</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($groups)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-secondary">
                                <i class="bi bi-tags-fill fs-2 mb-2 d-block"></i>
                                No connection groups configured.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($groups as $group): ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-white">
                                    <span class="d-flex align-items-center gap-2">
                                        <i class="bi bi-folder-fill text-info"></i>
                                        <?php echo htmlspecialchars($group['name']); ?>
                                    </span>
                                </td>
                                <td class="text-secondary small">
                                    <?php echo htmlspecialchars($group['description'] ?: 'No description provided'); ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-10">
                                        <?php echo $counts[$group['gid']] ?? 0; ?> terminals
                                    </span>
                                </td>
                                <td class="text-secondary small font-monospace">
                                    <?php echo date('Y-m-d H:i', strtotime($group['created_at'])); ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-flex justify-content-end gap-2">
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-info edit-group-btn" 
                                                data-gid="<?php echo $group['gid']; ?>"
                                                data-name="<?php echo htmlspecialchars($group['name']); ?>"
                                                data-description="<?php echo htmlspecialchars($group['description'] ?? ''); ?>"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editGroupModal"
                                                title="Edit Group">
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>
                                        <a href="<?php echo $baseUrl; ?>/connections/groups/delete/<?php echo $group['gid']; ?>?csrf_token=<?php echo CSRF::generate(); ?>" 
                                           class="btn btn-sm btn-outline-danger" 
                                           title="Delete Group"
                                           onclick="return confirm('Are you sure you want to delete this group? Connections within this group will be set to No Group.');">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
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

<!-- Add Group Modal -->
<div class="modal fade" id="addGroupModal" tabindex="-1" aria-labelledby="addGroupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card border border-light border-opacity-10">
            <div class="modal-header border-bottom border-opacity-10 bg-transparent py-3">
                <h5 class="modal-title fw-bold" id="addGroupModalLabel">New Connection Group</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo $baseUrl; ?>/connections/groups/add" method="POST">
                <?php echo CSRF::input(); ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="name" class="form-label text-secondary small fw-medium">Group Name</label>
                        <input type="text" class="form-control form-control-custom" id="name" name="name" placeholder="e.g. Production Systems" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label text-secondary small fw-medium">Description</label>
                        <textarea class="form-control form-control-custom" id="description" name="description" rows="3" placeholder="e.g. Core production databases and app servers"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-opacity-10 bg-transparent py-3">
                    <button type="button" class="btn btn-outline-light border-opacity-10" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-premium"><i class="bi bi-check-lg me-1"></i>Create Group</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Group Modal -->
<div class="modal fade" id="editGroupModal" tabindex="-1" aria-labelledby="editGroupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card border border-light border-opacity-10">
            <div class="modal-header border-bottom border-opacity-10 bg-transparent py-3">
                <h5 class="modal-title fw-bold" id="editGroupModalLabel">Edit Connection Group</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo $baseUrl; ?>/connections/groups/edit" method="POST">
                <?php echo CSRF::input(); ?>
                <input type="hidden" name="gid" id="edit-gid">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit-name" class="form-label text-secondary small fw-medium">Group Name</label>
                        <input type="text" class="form-control form-control-custom" id="edit-name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit-description" class="form-label text-secondary small fw-medium">Description</label>
                        <textarea class="form-control form-control-custom" id="edit-description" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-opacity-10 bg-transparent py-3">
                    <button type="button" class="btn btn-outline-light border-opacity-10" data-bs-toggle="modal">Cancel</button>
                    <button type="submit" class="btn btn-premium"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const editBtns = document.querySelectorAll(".edit-group-btn");
    const editGid = document.getElementById("edit-gid");
    const editName = document.getElementById("edit-name");
    const editDescription = document.getElementById("edit-description");

    editBtns.forEach(btn => {
        btn.addEventListener("click", function() {
            editGid.value = this.getAttribute("data-gid");
            editName.value = this.getAttribute("data-name");
            editDescription.value = this.getAttribute("data-description");
        });
    });
});
</script>

<?php require dirname(__DIR__) . '/footer.php'; ?>
