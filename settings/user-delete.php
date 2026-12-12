<?php
/**
 * Delete User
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

if ($userId === $_SESSION['user_id']) {
    redirect(APP_URL . '/settings/users.php', 'Cannot delete your own account', 'error');
}

$user = db_select_one('SELECT username FROM users WHERE id = ?', [$userId]);
if (!$user) {
    redirect(APP_URL . '/settings/users.php', 'User not found', 'error');
}

db_delete('users', 'id = ?', [$userId]);

log_activity('user_delete', "Deleted user: {$user['username']}");

redirect(APP_URL . '/settings/users.php', 'User deleted successfully', 'success');