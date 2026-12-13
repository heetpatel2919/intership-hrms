<?php
/**
 * My Profile
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

// HR/admin accounts may not be linked to an employee row. Keep their contact
// details on the user record as well so saving the profile does not silently
// discard phone/address for those accounts. Older installations are upgraded
// in place when this page is opened.
try {
    $userColumns = db_select("SHOW COLUMNS FROM users");
    $userColumnNames = array_column($userColumns, 'Field');
    if (!in_array('phone', $userColumnNames, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN phone VARCHAR(20) NULL');
    }
    if (!in_array('address', $userColumnNames, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN address TEXT NULL');
    }
    if (!in_array('profile_photo', $userColumnNames, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN profile_photo VARCHAR(255) NULL');
    }
} catch (Throwable $e) {
    // The profile remains usable for employee-linked accounts if a restricted
    // database user cannot apply the compatibility migration.
}

$pageTitle = 'My Profile';

$user = current_user();
$user = $user ? db_select_one('SELECT * FROM users WHERE id = ?', [$user['id']]) : null;
$employee = null;

if ($user) {
    $employeeLink = $user['role'] === 'employee' ? 'employee_user_id' : 'user_id';
    $employee = db_select_one('SELECT e.*, d.name as department_name, dg.name as designation_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id LEFT JOIN designations dg ON e.designation_id = dg.id WHERE e.' . $employeeLink . ' = ?', [$user['id']]);
}

$profileFirstName = $employee['first_name'] ?? $user['first_name'] ?? '';
$profileLastName = $employee['last_name'] ?? $user['last_name'] ?? '';
$profileUsername = $user['username'] ?? '';
$profilePhone = trim((string) ($employee['phone'] ?? '')) !== ''
    ? $employee['phone']
    : ($user['phone'] ?? '');
$profileAddress = trim((string) ($employee['address'] ?? '')) !== ''
    ? $employee['address']
    : ($user['address'] ?? '');

$errors = [];
$success = false;

if (is_post() && input('action') === 'update_profile') {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $firstName = trim(input('first_name'));
        $lastName = trim(input('last_name'));
        $profileFirstName = $firstName;
        $profileLastName = $lastName;
        $email = trim(strtolower(input('email')));
        $profileUsername = trim(input('username', $user['username']));
        $phone = trim(input('phone'));
        $address = trim(input('address'));
        $profilePhone = $phone;
        $profileAddress = $address;
        
        if (!$firstName) $errors['first_name'] = 'First name is required';
        if (!$lastName) $errors['last_name'] = 'Last name is required';
        if ($user['role'] === 'employee' && !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $profileUsername)) {
            $errors['username'] = 'Use 3–50 letters, numbers, dots, underscores, or hyphens.';
        }
        if (!$email) $errors['email'] = 'Email is required';
        elseif (!validate_email($email)) $errors['email'] = 'Invalid email format';
        if ($phone && !validate_phone($phone)) $errors['phone'] = 'Invalid phone number';
        
        if (empty($errors)) {
            // Validate the unique account email before saving either profile record.
            if ($email !== $user['email']) {
                $existing = db_select_one('SELECT id FROM users WHERE email = ? AND id != ?', [$email, $user['id']]);
                if ($existing) {
                    $errors['email'] = 'Email already in use';
                }
            }
            if ($user['role'] === 'employee' && $profileUsername !== $user['username']) {
                $existingUsername = db_select_one('SELECT id FROM users WHERE username = ? AND id != ?', [$profileUsername, $user['id']]);
                if ($existingUsername) $errors['username'] = 'That username is already in use';
            }
            
            if (empty($errors)) {
                $userUpdate = [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone ?: null,
                    'address' => $address ?: null,
                ];
                if ($user['role'] === 'employee') $userUpdate['username'] = $profileUsername;
                db_update('users', $userUpdate, 'id = ?', [$user['id']]);
                if ($user['role'] === 'employee' && $profileUsername !== $user['username']) {
                    clear_login_failures($user['username'], $profileUsername);
                }
                $_SESSION['email'] = $email;
                $_SESSION['username'] = $profileUsername;

                if ($employee) {
                    db_update('employees', [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'email' => $email,
                        'phone' => $phone ?: null,
                        'address' => $address ?: null,
                    ], 'id = ?', [$employee['id']]);
                }

                log_activity('profile_update', "Updated own profile");
                $success = true;
                
                // Refresh user data
                $user = current_user();
                $user = $user ? db_select_one('SELECT * FROM users WHERE id = ?', [$user['id']]) : null;
                if ($employee) {
                    $employee = db_select_one('SELECT e.*, d.name as department_name, dg.name as designation_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id LEFT JOIN designations dg ON e.designation_id = dg.id WHERE e.' . $employeeLink . ' = ?', [$user['id']]);
                }
            }
        }
    }
}

// Handle profile photo upload
if (is_post() && input('action') === 'upload_photo') {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } elseif ($user && isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $upload = handle_upload($_FILES['profile_photo'], 'profiles');
        if ($upload['success']) {
            $oldPhoto = $employee['profile_photo'] ?? $user['profile_photo'] ?? null;
            db_update('users', ['profile_photo' => $upload['path']], 'id = ?', [$user['id']]);
            if ($employee) {
                db_update('employees', ['profile_photo' => $upload['path']], 'id = ?', [$employee['id']]);
            }
            if ($oldPhoto) delete_upload($oldPhoto);
            
            log_activity('profile_photo_update', "Updated profile photo");
            
            redirect(APP_URL . '/settings/profile.php', 'Profile photo updated successfully', 'success');
        } else {
            $errors['photo'] = $upload['error'];
        }
    } elseif (!$user) {
        $errors['photo'] = 'Unable to identify your account. Please sign in again.';
    } elseif (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors['photo'] = 'Choose an image before uploading.';
    } else {
        $errors['photo'] = 'The image could not be uploaded. Please choose a smaller image and try again.';
    }
}

// Handle photo removal
if (is_post() && input('action') === 'remove_photo') {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } elseif ($user && (!empty($employee['profile_photo']) || !empty($user['profile_photo']))) {
        $oldPhoto = $employee['profile_photo'] ?? $user['profile_photo'];
        if ($employee) {
            db_update('employees', ['profile_photo' => null], 'id = ?', [$employee['id']]);
        }
        db_update('users', ['profile_photo' => null], 'id = ?', [$user['id']]);
        delete_upload($oldPhoto);
        
        log_activity('profile_photo_remove', "Removed profile photo");
        
        redirect(APP_URL . '/settings/profile.php', 'Profile photo removed', 'success');
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">My Profile</h1>
        <p class="text-muted mb-0">Manage your personal information</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        Profile updated successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Profile Photo & Info -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-body text-center py-4">
                <?php $profilePhoto = $employee['profile_photo'] ?? $user['profile_photo'] ?? null; ?>
                <?php if ($profilePhoto): ?>
                    <img src="<?= APP_URL ?>/uploads/<?= e($profilePhoto) ?>" alt="Profile photo" class="avatar avatar-xl mb-3">
                <?php else: ?>
                    <div class="avatar avatar-xl bg-primary-light mx-auto mb-3">
                        <span class="avatar-text"><?= e(strtoupper(mb_substr($profileFirstName, 0, 1) . mb_substr($profileLastName, 0, 1)) ?: strtoupper(mb_substr($user['username'] ?? 'U', 0, 1))) ?></span>
                    </div>
                <?php endif; ?>
                
                <h4 class="mb-1"><?= e(trim($profileFirstName . ' ' . $profileLastName) ?: ($user['username'] ?? 'User')) ?></h4>
                <?php if ($employee): ?><div class="text-muted mb-2"><?= e($employee['employee_id']) ?></div><?php endif; ?>
                <?= $employee ? status_badge($employee['status']) : role_badge($user['role']) ?>
                
                <hr class="my-3">
                
                <!-- Photo Upload -->
                <form method="POST" action="" enctype="multipart/form-data" class="mb-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload_photo">
                    <input type="file" class="form-control mb-2" name="profile_photo" accept="image/jpeg,image/png,image/gif,image/webp" required>
                    <button type="submit" class="btn btn-sm btn-primary w-100">
                        <i class="bi bi-upload me-1"></i> Upload Photo
                    </button>
                </form>
                
                <?php if ($profilePhoto): ?>
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove_photo">
                    <button type="submit" class="btn btn-sm btn-outline-danger w-100" onclick="return confirm('Remove your profile photo?');">
                        <i class="bi bi-trash me-1"></i> Remove Photo
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Profile Details -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person me-2"></i>Personal Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>" id="first_name" name="first_name" value="<?= e($profileFirstName) ?>" required>
                            <?php if (isset($errors['first_name'])): ?>
                                <div class="invalid-feedback"><?= e($errors['first_name']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>" id="last_name" name="last_name" value="<?= e($profileLastName) ?>" required>
                            <?php if (isset($errors['last_name'])): ?>
                                <div class="invalid-feedback"><?= e($errors['last_name']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= e($employee['email'] ?? $user['email']) ?>" required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php if ($user['role'] === 'employee'): ?>
                        <div class="col-md-6">
                            <label for="username" class="form-label">Login Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>" id="username" name="username" value="<?= e($profileUsername) ?>" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" required autocomplete="username">
                            <?php if (isset($errors['username'])): ?><div class="invalid-feedback"><?= e($errors['username']) ?></div><?php endif; ?>
                            <div class="form-text">Change the username you use to sign in. Change your password from the Change Password page.</div>
                        </div>
                        <?php endif; ?>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($profilePhone) ?>" placeholder="10-digit mobile number" pattern="[6-9]\d{9}">
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= e($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?= e($profileAddress) ?></textarea>
                        </div>
                    </div>
                    
                    <?php if ($employee): ?>
                    <hr class="my-4">
                    <h6 class="text-muted">Employment Details (Read-only)</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Employee ID</label>
                            <input type="text" class="form-control" value="<?= e($employee['employee_id']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department</label>
                            <input type="text" class="form-control" value="<?= e($employee['department_name'] ?? '-') ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Designation</label>
                            <input type="text" class="form-control" value="<?= e($employee['designation_name'] ?? '-') ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date of Joining</label>
                            <input type="text" class="form-control" value="<?= $employee['date_of_joining'] ? format_date($employee['date_of_joining']) : '-' ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date of Birth</label>
                            <input type="text" class="form-control" value="<?= $employee['date_of_birth'] ? format_date($employee['date_of_birth']) : '-' ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Gender</label>
                            <input type="text" class="form-control" value="<?= $employee['gender'] ? ucfirst($employee['gender']) : '-' ?>" readonly>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="d-flex justify-content-end gap-2 mt-4">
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
