<?php
/**
 * Delete Department
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/departments/', 'Invalid request method', 'error');
}

if (!verify_csrf()) {
    redirect(APP_URL . '/departments/', 'Invalid CSRF token', 'error');
}

$departmentId = input_int('id');
if (!$departmentId) {
    redirect(APP_URL . '/departments/', 'Invalid department ID', 'error');
}

$department = db_select_one('SELECT name FROM departments WHERE id = ?', [$departmentId]);
if (!$department) {
    redirect(APP_URL . '/departments/', 'Department not found', 'error');
}

// Check if department has employees
$employeeCount = db_select_one('SELECT COUNT(*) as count FROM employees WHERE department_id = ?', [$departmentId])['count'];
if ($employeeCount > 0) {
    redirect(APP_URL . '/departments/', 'Cannot delete department with assigned employees', 'error');
}

// Check if department has designations
$designationCount = db_select_one('SELECT COUNT(*) as count FROM designations WHERE department_id = ?', [$departmentId])['count'];
if ($designationCount > 0) {
    redirect(APP_URL . '/departments/', 'Cannot delete department with assigned designations', 'error');
}

db_delete('departments', 'id = ?', [$departmentId]);

log_activity('department_delete', "Deleted department: {$department['name']}");

redirect(APP_URL . '/departments/', 'Department deleted successfully', 'success');