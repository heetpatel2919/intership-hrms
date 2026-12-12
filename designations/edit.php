<?php
/**
 * Edit Designation
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$designationId = input_int('id');
if (!$designationId) {
    redirect(APP_URL . '/designations/', 'Invalid designation ID', 'error');
}

$designation = db_select_one('SELECT * FROM designations WHERE id = ?', [$designationId]);
if (!$designation) {
    redirect(APP_URL . '/designations/', 'Designation not found', 'error');
}

$pageTitle = 'Edit Designation: ' . $designation['name'];

$errors = [];
$formData = [
    'department_id' => $designation['department_id'],
    'name' => $designation['name'],
    'description' => $designation['description'],
];

$departments = db_select('SELECT id, name FROM departments ORDER BY name');

if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $formData = [
            'department_id' => input_int('department_id'),
            'name' => trim(input('name')),
            'description' => trim(input('description')),
        ];
        
        if (!$formData['department_id']) {
            $errors['department_id'] = 'Department is required';
        }
        if (!$formData['name']) {
            $errors['name'] = 'Designation name is required';
        } else {
            $existing = db_select_one('SELECT id FROM designations WHERE name = ? AND department_id = ? AND id != ?', [$formData['name'], $formData['department_id'], $designationId]);
            if ($existing) $errors['name'] = 'Designation already exists in this department';
        }
        
        if (empty($errors)) {
            db_update('designations', [
                'department_id' => $formData['department_id'],
                'name' => $formData['name'],
                'description' => $formData['description'] ?: null,
            ], 'id = ?', [$designationId]);
            
            log_activity('designation_update', "Updated designation: {$formData['name']}");
            
            redirect(APP_URL . '/designations/', 'Designation updated successfully!', 'success');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Edit Designation</h1>
        <p class="text-muted mb-0"><?= e($designation['name']) ?></p>
    </div>
    <a href="<?= APP_URL ?>/designations/" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i> Back to List
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="" novalidate>
                    <?= csrf_field() ?>
                    
                    <div class="mb-3">
                        <label for="department_id" class="form-label">Department <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['department_id']) ? 'is-invalid' : '' ?>" id="department_id" name="department_id" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['id'] ?>" <?= $formData['department_id'] == $dept['id'] ? 'selected' : '' ?>>
                                <?= e($dept['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['department_id'])): ?>
                            <div class="invalid-feedback"><?= e($errors['department_id']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Designation Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e($formData['name']) ?>" required maxlength="100">
                        <?php if (isset($errors['name'])): ?>
                            <div class="invalid-feedback"><?= e($errors['name']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?= e($formData['description']) ?></textarea>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= APP_URL ?>/designations/" class="btn btn-outline-secondary">
                            <i class="bi bi-x-circle me-2"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>