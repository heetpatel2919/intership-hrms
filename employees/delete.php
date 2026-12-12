<?php
/**
 * Delete/Deactivate Employee
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/employees/', 'Invalid request method', 'error');
}

if (!verify_csrf()) {
    redirect(APP_URL . '/employees/', 'Invalid CSRF token', 'error');
}

$employeeId = input_int('id');
if (!$employeeId) {
    redirect(APP_URL . '/employees/', 'Invalid employee ID', 'error');
}

$employee = db_select_one('SELECT employee_id, first_name, last_name, profile_photo FROM employees WHERE id = ?', [$employeeId]);
if (!$employee) {
    redirect(APP_URL . '/employees/', 'Employee not found', 'error');
}

// Soft delete - set status to inactive
db_update('employees', ['status' => 'inactive'], 'id = ?', [$employeeId]);

// Delete profile photo if exists
if ($employee['profile_photo']) {
    delete_upload($employee['profile_photo']);
}

log_activity('employee_deactivate', "Deactivated employee: {$employee['employee_id']} ({$employee['first_name']} {$employee['last_name']})");

redirect(APP_URL . '/employees/', 'Employee deactivated successfully', 'success');