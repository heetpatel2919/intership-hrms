<?php
/**
 * Edit Employee
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();
ensure_employee_login_schema();

$employeeId = input_int('id');
if (!$employeeId) {
    redirect(APP_URL . '/employees/', 'Invalid employee ID', 'error');
}

$employee = db_select_one('SELECT * FROM employees WHERE id = ?', [$employeeId]);
if (!$employee) {
    redirect(APP_URL . '/employees/', 'Employee not found', 'error');
}
$employeeLogin = !empty($employee['employee_user_id'])
    ? db_select_one('SELECT id, username FROM users WHERE id = ? AND role = "employee"', [$employee['employee_user_id']])
    : null;

$pageTitle = 'Edit Employee: ' . $employee['first_name'] . ' ' . $employee['last_name'];
$pageScripts = ['employee-form'];

// Get departments and designations
$departments = db_select('SELECT id, name FROM departments ORDER BY name');
$designations = db_select('SELECT id, name, department_id FROM designations ORDER BY name');

$errors = [];
$formData = [
    'department_id' => $employee['department_id'],
    'designation_id' => $employee['designation_id'],
    'first_name' => $employee['first_name'],
    'last_name' => $employee['last_name'],
    'email' => $employee['email'],
    'phone' => $employee['phone'],
    'address' => $employee['address'],
    'date_of_birth' => $employee['date_of_birth'],
    'gender' => $employee['gender'],
    'date_of_joining' => $employee['date_of_joining'],
    'status' => $employee['status'],
    'account_username' => $employeeLogin['username'] ?? '',
];

if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        // Collect form data
        $formData = [
            'department_id' => input_int('department_id'),
            'designation_id' => input_int('designation_id'),
            'first_name' => trim(input('first_name')),
            'last_name' => trim(input('last_name')),
            'email' => trim(strtolower(input('email'))),
            'phone' => trim(input('phone')),
            'address' => trim(input('address')),
            'date_of_birth' => input('date_of_birth'),
            'gender' => input('gender'),
            'date_of_joining' => input('date_of_joining'),
            'status' => input('status', 'active'),
            'account_username' => trim(input('account_username')),
        ];
        $newLoginPassword = input('account_password');
        $offboardingTarget = in_array($formData['status'], ['inactive', 'terminated'], true)
            && $formData['status'] !== $employee['status']
            ? $formData['status']
            : null;
        
        // Validation
        if (!$formData['department_id']) $errors['department_id'] = 'Department is required';
        if (!$formData['designation_id']) $errors['designation_id'] = 'Designation is required';
        if (!$formData['first_name']) $errors['first_name'] = 'First name is required';
        if (!$formData['last_name']) $errors['last_name'] = 'Last name is required';
        if (!$formData['email']) {
            $errors['email'] = 'Email is required';
        } elseif (!validate_email($formData['email'])) {
            $errors['email'] = 'Invalid email format';
        } else {
            $existing = db_select_one('SELECT id FROM employees WHERE email = ? AND id != ?', [$formData['email'], $employeeId]);
            if ($existing) $errors['email'] = 'Email already exists';
        }
        if ($formData['phone'] && !validate_phone($formData['phone'])) {
            $errors['phone'] = 'Invalid phone number (10 digits, starting with 6-9)';
        }
        if ($formData['date_of_birth'] && !validate_date($formData['date_of_birth'])) {
            $errors['date_of_birth'] = 'Invalid date format';
        }
        if ($formData['date_of_joining'] && !validate_date($formData['date_of_joining'])) {
            $errors['date_of_joining'] = 'Invalid date format';
        }
        if (!in_array($formData['status'], ['active', 'inactive', 'on_leave', 'terminated'])) {
            $errors['status'] = 'Invalid status';
        }
        if ($offboardingTarget !== null && !is_admin()) {
            $errors['status'] = 'Only an administrator can offboard an employee and purge linked records.';
        }
        if ($employeeLogin) {
            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $formData['account_username'])) {
                $errors['account_username'] = 'Use 3–50 letters, numbers, dots, underscores, or hyphens.';
            } else {
                $existingUsername = db_select_one('SELECT id FROM users WHERE username = ? AND id != ?', [$formData['account_username'], $employeeLogin['id']]);
                if ($existingUsername) $errors['account_username'] = 'That username is already in use.';
            }
            if ($newLoginPassword !== '' && ($passwordError = password_policy_error($newLoginPassword)) !== null) {
                $errors['account_password'] = $passwordError;
            }
        }
        
        // Handle profile photo upload
        $profilePhoto = $employee['profile_photo'];
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $upload = handle_upload($_FILES['profile_photo'], 'profiles');
            if ($upload['success']) {
                // Delete old photo
                if ($profilePhoto) delete_upload($profilePhoto);
                $profilePhoto = $upload['path'];
            } else {
                $errors['profile_photo'] = $upload['error'];
            }
        }
        
        // Handle photo removal
        if (input('remove_photo') === '1') {
            if ($profilePhoto) delete_upload($profilePhoto);
            $profilePhoto = null;
        }
        
        // Check if designation belongs to selected department
        if ($formData['department_id'] && $formData['designation_id']) {
            $desig = db_select_one('SELECT department_id FROM designations WHERE id = ?', [$formData['designation_id']]);
            if ($desig && $desig['department_id'] != $formData['department_id']) {
                $errors['designation_id'] = 'Selected designation does not belong to the selected department';
            }
        }
        
        if (empty($errors)) {
            try {
                db()->beginTransaction();
                db_update('employees', [
                'department_id' => $formData['department_id'],
                'designation_id' => $formData['designation_id'],
                'first_name' => $formData['first_name'],
                'last_name' => $formData['last_name'],
                'email' => $formData['email'],
                'phone' => $formData['phone'] ?: null,
                'address' => $formData['address'] ?: null,
                'date_of_birth' => $formData['date_of_birth'] ?: null,
                'gender' => $formData['gender'] ?: null,
                'date_of_joining' => $formData['date_of_joining'],
                // Keep the current status until the admin confirms archive and data cleanup.
                'status' => $offboardingTarget !== null ? $employee['status'] : $formData['status'],
                'profile_photo' => $profilePhoto,
                ], 'id = ?', [$employeeId]);

                if ($employeeLogin) {
                    $loginUpdate = [
                        'username' => $formData['account_username'],
                        'first_name' => $formData['first_name'],
                        'last_name' => $formData['last_name'],
                        'email' => $formData['email'],
                    ];
                    if ($newLoginPassword !== '') {
                        $loginUpdate['password'] = hash_password($newLoginPassword);
                        $loginUpdate['must_change_password'] = 1;
                    }
                    db_update('users', $loginUpdate, 'id = ? AND role = "employee"', [$employeeLogin['id']]);
                    clear_login_failures($employeeLogin['username'], $formData['account_username']);
                }
                db()->commit();
            } catch (Throwable $e) {
                if (db()->inTransaction()) db()->rollBack();
                $errors['db'] = 'Unable to save employee changes. Please check that the login username and email are unique.';
            }

            if (empty($errors)) {
                log_activity('employee_update', "Updated employee: {$employee['employee_id']} ({$formData['first_name']} {$formData['last_name']})");
                if ($offboardingTarget !== null) {
                    redirect(APP_URL . '/employees/offboard.php?id=' . $employeeId . '&status=' . $offboardingTarget);
                }
                redirect(APP_URL . '/employees/view.php?id=' . $employeeId, 'Employee updated successfully!', 'success');
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Edit Employee</h1>
        <p class="text-muted mb-0"><?= e($employee['employee_id']) ?> • <?= e($employee['first_name'] . ' ' . $employee['last_name']) ?></p>
    </div>
    <a href="<?= APP_URL ?>/employees/view.php?id=<?= $employeeId ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i> Back to Profile
    </a>
</div>

<?php if (!empty($errors['db'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= e($errors['db']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    
    <div class="row g-4">
        <!-- Personal Information -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-person me-2"></i>Personal Information</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>" id="first_name" name="first_name" value="<?= e($formData['first_name']) ?>" required>
                            <?php if (isset($errors['first_name'])): ?>
                                <div class="invalid-feedback"><?= e($errors['first_name']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>" id="last_name" name="last_name" value="<?= e($formData['last_name']) ?>" required>
                            <?php if (isset($errors['last_name'])): ?>
                                <div class="invalid-feedback"><?= e($errors['last_name']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= e($formData['email']) ?>" required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($formData['phone']) ?>" placeholder="10-digit mobile number" pattern="[6-9]\d{9}">
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= e($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="date_of_birth" class="form-label">Date of Birth</label>
                            <input type="date" class="form-control <?= isset($errors['date_of_birth']) ? 'is-invalid' : '' ?>" id="date_of_birth" name="date_of_birth" value="<?= e($formData['date_of_birth']) ?>" max="<?= date('Y-m-d', strtotime('-18 years')) ?>">
                            <?php if (isset($errors['date_of_birth'])): ?>
                                <div class="invalid-feedback"><?= e($errors['date_of_birth']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="gender" class="form-label">Gender</label>
                            <select class="form-select" id="gender" name="gender">
                                <option value="">Select Gender</option>
                                <option value="male" <?= $formData['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
                                <option value="female" <?= $formData['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
                                <option value="other" <?= $formData['gender'] === 'other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?= e($formData['address']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Employment Information -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-briefcase me-2"></i>Employment Information</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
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
                        <div class="col-md-6">
                            <label for="designation_id" class="form-label">Designation <span class="text-danger">*</span></label>
                            <select class="form-select <?= isset($errors['designation_id']) ? 'is-invalid' : '' ?>" id="designation_id" name="designation_id" required>
                                <option value="">Select Designation</option>
                                <?php foreach ($designations as $desig): ?>
                                <option value="<?= $desig['id'] ?>" data-department="<?= $desig['department_id'] ?>" <?= $formData['designation_id'] == $desig['id'] ? 'selected' : '' ?>>
                                    <?= e($desig['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['designation_id'])): ?>
                                <div class="invalid-feedback"><?= e($errors['designation_id']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="date_of_joining" class="form-label">Date of Joining <span class="text-danger">*</span></label>
                            <input type="date" class="form-control <?= isset($errors['date_of_joining']) ? 'is-invalid' : '' ?>" id="date_of_joining" name="date_of_joining" value="<?= e($formData['date_of_joining']) ?>" max="<?= date('Y-m-d') ?>" required>
                            <?php if (isset($errors['date_of_joining'])): ?>
                                <div class="invalid-feedback"><?= e($errors['date_of_joining']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $formData['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                <option value="on_leave" <?= $formData['status'] === 'on_leave' ? 'selected' : '' ?>>On Leave</option>
                                <option value="terminated" <?= $formData['status'] === 'terminated' ? 'selected' : '' ?>>Terminated</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Employee Login -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Employee Login</h5>
                </div>
                <div class="card-body">
                    <?php if ($employeeLogin): ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="account_username" class="form-label">Username</label>
                            <input type="text" class="form-control <?= isset($errors['account_username']) ? 'is-invalid' : '' ?>" id="account_username" name="account_username" value="<?= e($formData['account_username']) ?>" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" required autocomplete="off">
                            <?php if (isset($errors['account_username'])): ?><div class="invalid-feedback"><?= e($errors['account_username']) ?></div><?php endif; ?>
                            <div class="form-text">This employee can also change their username from My Profile.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="account_password" class="form-label">Set New Password</label>
                            <input type="password" class="form-control <?= isset($errors['account_password']) ? 'is-invalid' : '' ?>" id="account_password" name="account_password" minlength="12" autocomplete="new-password">
                            <?php if (isset($errors['account_password'])): ?><div class="invalid-feedback"><?= e($errors['account_password']) ?></div><?php endif; ?>
                            <div class="form-text">Leave blank to keep the current password. A new password requires the employee to change it at next sign-in.</div>
                        </div>
                    </div>
                    <?php else: ?>
                    <p class="text-muted mb-0">No employee login is linked to this record. Create employee accounts in <a href="<?= APP_URL ?>/settings/users.php">Settings → Users</a>.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Profile Photo -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-image me-2"></i>Profile Photo</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-center">
                        <div class="col-auto">
                            <div class="avatar avatar-lg bg-primary-light" id="photoPreview">
                                <?php if ($employee['profile_photo']): ?>
                                    <img src="<?= APP_URL ?>/uploads/profiles/<?= e($employee['profile_photo']) ?>" alt="" class="rounded-circle" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <span class="avatar-text" id="previewInitials"><?= e(strtoupper($formData['first_name'][0] . $formData['last_name'][0])) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col">
                            <label for="profile_photo" class="form-label">Upload New Photo</label>
                            <input type="file" class="form-control <?= isset($errors['profile_photo']) ? 'is-invalid' : '' ?>" id="profile_photo" name="profile_photo" accept="image/*">
                            <?php if (isset($errors['profile_photo'])): ?>
                                <div class="invalid-feedback"><?= e($errors['profile_photo']) ?></div>
                            <?php endif; ?>
                            <div class="form-text">Max 2MB. Allowed: JPG, PNG, GIF, WebP</div>
                            <?php if ($employee['profile_photo']): ?>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="remove_photo" id="remove_photo" value="1">
                                    <label class="form-check-label text-danger" for="remove_photo">
                                        <i class="bi bi-trash me-1"></i> Remove current photo
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="col-12">
            <div class="d-flex justify-content-end gap-2">
                <a href="<?= APP_URL ?>/employees/view.php?id=<?= $employeeId ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle me-2"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Update initials preview
document.getElementById('first_name')?.addEventListener('input', updateInitials);
document.getElementById('last_name')?.addEventListener('input', updateInitials);

function updateInitials() {
    const first = document.getElementById('first_name').value;
    const last = document.getElementById('last_name').value;
    const initials = (first[0] || '') + (last[0] || '');
    document.getElementById('previewInitials').textContent = initials.toUpperCase() || '?';
}

// Photo preview
document.getElementById('profile_photo')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('photoPreview');
            preview.style.backgroundImage = `url(${e.target.result})`;
            preview.innerHTML = '';
        };
        reader.readAsDataURL(file);
    }
});

// Filter designations by department
document.getElementById('department_id')?.addEventListener('change', function() {
    const deptId = this.value;
    const designationSelect = document.getElementById('designation_id');
    
    Array.from(designationSelect.options).forEach(option => {
        if (option.value === '') return;
        const optionDept = option.dataset.department;
        option.style.display = !deptId || optionDept == deptId ? '' : 'none';
        if (!deptId || optionDept == deptId) {
            if (!designationSelect.value) designationSelect.value = option.value;
        }
    });
    
    // Reset if current selection is hidden
    if (designationSelect.value && designationSelect.options[designationSelect.selectedIndex].style.display === 'none') {
        designationSelect.value = '';
    }
});
</script>
