<?php
/**
 * Reset User Password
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
if (!$userId) {
    redirect(APP_URL . '/settings/users.php', 'Invalid user ID', 'error');
}

$user = db_select_one('SELECT id, username FROM users WHERE id = ?', [$userId]);
if (!$user) {
    redirect(APP_URL . '/settings/users.php', 'User not found', 'error');
}

// Generate temporary password
$tempPassword = substr(bin2hex(random_bytes(8)), 0, 10);
$hashedPassword = hash_password($tempPassword);

db_update('users', ['password' => $hashedPassword, 'must_change_password' => 1], 'id = ?', [$userId]);

log_activity('user_password_reset', "Reset password for user: {$user['username']}");

// In a real system, you'd email this to the user
// For now, show it in a flash message (not secure for production!)
redirect(APP_URL . '/settings/users.php', "Password reset for {$user['username']}. Temporary password: {$tempPassword} (Please share securely!)", 'warning');
