<?php
/**
 * Add User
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

$username = trim(input('username'));
$email = trim(strtolower(input('email')));
$password = input('password');
$role = input('role');
$status = input('status') ? 'active' : 'inactive';

$errors = [];

if (!$username) $errors['username'] = 'Username is required';
if (!$email) $errors['email'] = 'Email is required';
elseif (!validate_email($email)) $errors['email'] = 'Invalid email format';
if (!$password) $errors['password'] = 'Password is required';
elseif (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters';
if (!in_array($role, ['admin', 'hr'])) $errors['role'] = 'Invalid role';

if (!db_select_one('SELECT id FROM users WHERE username = ?', [$username])) {
    // ok
} else {
    $errors['username'] = 'Username already exists';
}

if (!db_select_one('SELECT id FROM users WHERE email = ?', [$email])) {
    // ok
} else {
    $errors['email'] = 'Email already exists';
}

if (!empty($errors)) {
    // Store errors in session and redirect back
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_data'] = compact('username', 'email', 'role', 'status');
    redirect(APP_URL . '/settings/users.php', 'Please fix the errors below', 'error');
}

db_insert('users', [
    'username' => $username,
    'email' => $email,
    'password' => hash_password($password),
    'role' => $role,
    'status' => $status,
]);

log_activity('user_create', "Created user: {$username} ({$role})");

redirect(APP_URL . '/settings/users.php', 'User created successfully', 'success');