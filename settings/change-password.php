<?php
/**
 * Change Password
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$pageTitle = 'Change Password';

$errors = [];
$success = false;

if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $currentPassword = input('current_password');
        $newPassword = input('new_password');
        $confirmPassword = input('confirm_password');
        
        if (!$currentPassword) $errors['current_password'] = 'Current password is required';
        if (!$newPassword) $errors['new_password'] = 'New password is required';
        elseif (($passwordError = password_policy_error($newPassword)) !== null) $errors['new_password'] = $passwordError;
        if (!$confirmPassword) $errors['confirm_password'] = 'Please confirm new password';
        elseif ($newPassword !== $confirmPassword) $errors['confirm_password'] = 'Passwords do not match';
        
        if (empty($errors)) {
            $user = current_user();
            $userData = db_select_one('SELECT password FROM users WHERE id = ?', [$user['id']]);
            
            if (!verify_password($currentPassword, $userData['password'])) {
                $errors['current_password'] = 'Current password is incorrect';
            } else {
                $hashedPassword = hash_password($newPassword);
                db_update('users', ['password' => $hashedPassword, 'must_change_password' => 0], 'id = ?', [$user['id']]);
                clear_login_failures($user['username']);
                
                log_activity('password_change', 'Changed own password');
                
                $success = true;
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Change Password</h1>
        <p class="text-muted mb-0">Update your account password</p>
    </div>
    <a href="<?= APP_URL ?>/settings/profile.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i> Back to Profile
    </a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i> Password changed successfully!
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

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-key me-2"></i>Change Password</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" novalidate>
                    <?= csrf_field() ?>
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>" id="current_password" name="current_password" required autocomplete="current-password">
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="current_password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <?php if (isset($errors['current_password'])): ?>
                            <div class="invalid-feedback"><?= e($errors['current_password']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                        <input type="password" class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>" id="new_password" name="new_password" required minlength="12" autocomplete="new-password">
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="new_password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <?php if (isset($errors['new_password'])): ?>
                            <div class="invalid-feedback"><?= e($errors['new_password']) ?></div>
                        <?php endif; ?>
                        <div class="form-text">Use a secure password that meets the system password rules (at least 12 characters).</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" id="confirm_password" name="confirm_password" required autocomplete="new-password">
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="confirm_password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <?php if (isset($errors['confirm_password'])): ?>
                            <div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i> Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
