<?php
/**
 * Toggle User Status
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
    redirect(APP_URL . '/settings/users.php', 'Cannot deactivate your own account', 'error');
}

$user = db_select_one('SELECT id, username, status FROM users WHERE id = ?', [$userId]);
if (!$user) {
    redirect(APP_URL . '/settings/users.php', 'User not found', 'error');
}

$newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
db_update('users', ['status' => $newStatus], 'id = ?', [$userId]);

log_activity('user_toggle', "Changed user {$user['username']} status to {$newStatus}");

redirect(APP_URL . '/settings/users.php', 'User status updated successfully', 'success');