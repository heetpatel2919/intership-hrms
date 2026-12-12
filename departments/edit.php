<?php
/**
 * Edit Department
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$departmentId = input_int('id');
if (!$departmentId) {
    redirect(APP_URL . '/departments/', 'Invalid department ID', 'error');
}

$department = db_select_one('SELECT * FROM departments WHERE id = ?', [$departmentId]);
if (!$department) {
    redirect(APP_URL . '/departments/', 'Department not found', 'error');
}

$pageTitle = 'Edit Department: ' . $department['name'];

$errors = [];
$formData = [
    'name' => $department['name'],
    'description' => $department['description'],
];

if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $formData = [
            'name' => trim(input('name')),
            'description' => trim(input('description')),
        ];
        
        if (!$formData['name']) {
            $errors['name'] = 'Department name is required';
        } else {
            $existing = db_select_one('SELECT id FROM departments WHERE name = ? AND id != ?', [$formData['name'], $departmentId]);
            if ($existing) $errors['name'] = 'Department name already exists';
        }
        
        if (empty($errors)) {
            db_update('departments', [
                'name' => $formData['name'],
                'description' => $formData['description'] ?: null,
            ], 'id = ?', [$departmentId]);
            
            log_activity('department_update', "Updated department: {$formData['name']}");
            
            redirect(APP_URL . '/departments/', 'Department updated successfully!', 'success');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Edit Department</h1>
        <p class="text-muted mb-0"><?= e($department['name']) ?></p>
    </div>
    <a href="<?= APP_URL ?>/departments/" class="btn btn-outline-secondary">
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
                        <label for="name" class="form-label">Department Name <span class="text-danger">*</span></label>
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
                        <a href="<?= APP_URL ?>/departments/" class="btn btn-outline-secondary">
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