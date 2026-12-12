<?php
/**
 * Leave Types Management
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$pageTitle = 'Leave Types';

$errors = [];
$formData = ['name' => '', 'description' => '', 'default_days' => 0, 'is_active' => true];

// Handle form submission
if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $action = input('action');
        
        if ($action === 'add') {
            $formData = [
                'name' => trim(input('name')),
                'description' => trim(input('description')),
                'default_days' => input_int('default_days'),
                'is_active' => input('is_active') ? true : false,
            ];
            
            if (!$formData['name']) {
                $errors['name'] = 'Leave type name is required';
            } elseif (db_select_one('SELECT id FROM leave_types WHERE name = ?', [$formData['name']])) {
                $errors['name'] = 'Leave type already exists';
            }
            
            if (empty($errors)) {
                db_insert('leave_types', $formData);
                log_activity('leave_type_create', "Created leave type: {$formData['name']}");
                redirect(APP_URL . '/leaves/types.php', 'Leave type added successfully', 'success');
            }
        } elseif ($action === 'edit') {
            $typeId = input_int('id');
            $formData = [
                'name' => trim(input('name')),
                'description' => trim(input('description')),
                'default_days' => input_int('default_days'),
                'is_active' => input('is_active') ? true : false,
            ];
            
            if (!$formData['name']) {
                $errors['name'] = 'Leave type name is required';
            } else {
                $existing = db_select_one('SELECT id FROM leave_types WHERE name = ? AND id != ?', [$formData['name'], $typeId]);
                if ($existing) $errors['name'] = 'Leave type already exists';
            }
            
            if (empty($errors)) {
                db_update('leave_types', $formData, 'id = ?', [$typeId]);
                log_activity('leave_type_update', "Updated leave type: {$formData['name']}");
                redirect(APP_URL . '/leaves/types.php', 'Leave type updated successfully', 'success');
            }
        } elseif ($action === 'delete') {
            $typeId = input_int('id');
            $type = db_select_one('SELECT name FROM leave_types WHERE id = ?', [$typeId]);
            
            if ($type) {
                // Check if used in applications or balances
                $appCount = db_select_one('SELECT COUNT(*) as c FROM leave_applications WHERE leave_type_id = ?', [$typeId])['c'];
                $balCount = db_select_one('SELECT COUNT(*) as c FROM leave_balances WHERE leave_type_id = ?', [$typeId])['c'];
                
                if ($appCount > 0 || $balCount > 0) {
                    $errors['delete'] = 'Cannot delete leave type with existing applications or balances';
                } else {
                    db_delete('leave_types', 'id = ?', [$typeId]);
                    log_activity('leave_type_delete', "Deleted leave type: {$type['name']}");
                    redirect(APP_URL . '/leaves/types.php', 'Leave type deleted successfully', 'success');
                }
            }
        }
    }
}

// Get all leave types
$leaveTypes = db_select('SELECT * FROM leave_types ORDER BY is_active DESC, name');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Leave Types</h1>
        <p class="text-muted mb-0">Configure leave types and default allocations</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLeaveTypeModal">
        <i class="bi bi-plus-circle me-2"></i> Add Leave Type
    </button>
</div>

<?php if (!empty($errors['delete'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= e($errors['delete']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Leave Types Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($leaveTypes)): ?>
            <div class="empty-state">
                <i class="bi bi-tags"></i>
                <h5>No Leave Types</h5>
                <p>Create your first leave type to get started</p>
                <button class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#addLeaveTypeModal">
                    <i class="bi bi-plus-circle me-2"></i> Add Leave Type
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Description</th>
                            <th class="text-center">Default Days</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leaveTypes as $type): ?>
                        <tr>
                            <td class="fw-medium"><?= e($type['name']) ?></td>
                            <td><?= e($type['description'] ?? '-') ?></td>
                            <td class="text-center">
                                <span class="badge bg-primary-light text-primary"><?= $type['default_days'] ?> days</span>
                            </td>
                            <td class="text-center">
                                <?php if ($type['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-secondary" onclick="editLeaveType(<?= htmlspecialchars(json_encode($type, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php
                                    $appCount = db_select_one('SELECT COUNT(*) as c FROM leave_applications WHERE leave_type_id = ?', [$type['id']])['c'];
                                    $balCount = db_select_one('SELECT COUNT(*) as c FROM leave_balances WHERE leave_type_id = ?', [$type['id']])['c'];
                                    $canDelete = $appCount == 0 && $balCount == 0;
                                    ?>
                                    <form action="<?= APP_URL ?>/leaves/types.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this leave type?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $type['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger <?= !$canDelete ? 'disabled' : '' ?>" title="<?= $canDelete ? 'Delete' : 'Cannot delete - in use' ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Leave Type Modal -->
<div class="modal fade" id="addLeaveTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">Add Leave Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" name="name" value="<?= e($formData['name']) ?>" required maxlength="50">
                        <?php if (isset($errors['name'])): ?>
                            <div class="invalid-feedback"><?= e($errors['name']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"><?= e($formData['description']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Default Days per Year <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="default_days" value="<?= $formData['default_days'] ?>" min="0" max="365" required>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" name="is_active" id="is_active" <?= $formData['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Leave Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Leave Type Modal -->
<div class="modal fade" id="editLeaveTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Leave Type</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="edit_name" required maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Default Days per Year <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="default_days" id="edit_default_days" min="0" max="365" required>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" name="is_active" id="edit_is_active">
                        <label class="form-check-label" for="edit_is_active">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
function editLeaveType(type) {
    document.getElementById('edit_id').value = type.id;
    document.getElementById('edit_name').value = type.name;
    document.getElementById('edit_description').value = type.description || '';
    document.getElementById('edit_default_days').value = type.default_days;
    document.getElementById('edit_is_active').checked = type.is_active == 1;
    
    new bootstrap.Modal(document.getElementById('editLeaveTypeModal')).show();
}
</script>
