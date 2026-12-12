<?php
/**
 * Delete Salary Structure
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/payroll/structure.php', 'Invalid request method', 'error');
}

if (!verify_csrf()) {
    redirect(APP_URL . '/payroll/structure.php', 'Invalid CSRF token', 'error');
}

$structureId = input_int('id');
if (!$structureId) {
    redirect(APP_URL . '/payroll/structure.php', 'Invalid structure ID', 'error');
}

$structure = db_select_one('SELECT employee_id FROM salary_structures WHERE id = ?', [$structureId]);
if (!$structure) {
    redirect(APP_URL . '/payroll/structure.php', 'Salary structure not found', 'error');
}

// Check if used in payroll
$payrollCount = db_select_one('SELECT COUNT(*) as c FROM payroll WHERE employee_id = ?', [$structure['employee_id']])['c'];
if ($payrollCount > 0) {
    redirect(APP_URL . '/payroll/structure.php', 'Cannot delete salary structure linked to payroll records', 'error');
}

db_delete('salary_structures', 'id = ?', [$structureId]);

log_activity('salary_structure_delete', "Deleted salary structure ID {$structureId}");

redirect(APP_URL . '/payroll/structure.php', 'Salary structure deleted successfully', 'success');