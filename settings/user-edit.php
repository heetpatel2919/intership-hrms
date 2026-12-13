<?php
/**
 * Edit User
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/settings/users.php', 'Invalid request method', 'error');
}

if (!verify_csrf()) {
    redirect(APP_URL . '/settings/users.php', 'Invalid CSRF token', 'error');
}

$userId = input_int('id');
$username = trim(input('username'));
$email = trim(strtolower(input('email')));
$role = input('role');
$status = input('status') ? 'active' : 'inactive';

if (!$userId) {
    redirect(APP_URL . '/settings/users.php', 'Invalid user ID', 'error');
}

$user = db_select_one('SELECT id FROM users WHERE id = ?', [$userId]);
if (!$user) {
    redirect(APP_URL . '/settings/users.php', 'User not found', 'error');
}

$errors = [];

if (!$username) $errors['username'] = 'Username is required';
if (!$email) $errors['email'] = 'Email is required';
elseif (!validate_email($email)) $errors['email'] = 'Invalid email format';
if (!in_array($role, ['admin', 'hr', 'employee'])) $errors['role'] = 'Invalid role';

$existing = db_select_one('SELECT id FROM users WHERE username = ? AND id != ?', [$username, $userId]);
if ($existing) $errors['username'] = 'Username already exists';

$existing = db_select_one('SELECT id FROM users WHERE email = ? AND id != ?', [$email, $userId]);
if ($existing) $errors['email'] = 'Email already exists';

if (!empty($errors)) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_data'] = compact('username', 'email', 'role', 'status');
    redirect(APP_URL . '/settings/users.php', 'Please fix the errors below', 'error');
}

db_update('users', [
    'username' => $username,
    'email' => $email,
    'role' => $role,
    'status' => $status,
], 'id = ?', [$userId]);

log_activity('user_update', "Updated user ID {$userId}: {$username}");

redirect(APP_URL . '/settings/users.php', 'User updated successfully', 'success');
