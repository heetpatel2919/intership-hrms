<?php
/**
 * Delete Designation
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/designations/', 'Invalid request method', 'error');
}

if (!verify_csrf()) {
    redirect(APP_URL . '/designations/', 'Invalid CSRF token', 'error');
}

$designationId = input_int('id');
if (!$designationId) {
    redirect(APP_URL . '/designations/', 'Invalid designation ID', 'error');
}

$designation = db_select_one('SELECT name FROM designations WHERE id = ?', [$designationId]);
if (!$designation) {
    redirect(APP_URL . '/designations/', 'Designation not found', 'error');
}

// Check if designation has employees
$employeeCount = db_select_one('SELECT COUNT(*) as count FROM employees WHERE designation_id = ?', [$designationId])['count'];
if ($employeeCount > 0) {
    redirect(APP_URL . '/designations/', 'Cannot delete designation with assigned employees', 'error');
}

// Check if designation has salary structures
$salaryCount = db_select_one('SELECT COUNT(*) as count FROM salary_structures WHERE designation_id = ?', [$designationId])['count'];
if ($salaryCount > 0) {
    redirect(APP_URL . '/designations/', 'Cannot delete designation with linked salary structures', 'error');
}

db_delete('designations', 'id = ?', [$designationId]);

log_activity('designation_delete', "Deleted designation: {$designation['name']}");

redirect(APP_URL . '/designations/', 'Designation deleted successfully', 'success');