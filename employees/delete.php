<?php
/** Start the employee offboarding archive and data-removal flow. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect(APP_URL . '/employees/', 'Invalid offboarding request.', 'error');
}

$employeeId = input_int('id');
$employee = $employeeId ? db_select_one('SELECT id, status FROM employees WHERE id = ?', [$employeeId]) : null;
if (!$employee) redirect(APP_URL . '/employees/', 'Employee not found.', 'error');

redirect(APP_URL . '/employees/offboard.php?id=' . $employeeId . '&status=inactive');
