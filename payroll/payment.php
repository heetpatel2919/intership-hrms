<?php
/**
 * Payroll Payment Handling
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

require_login();
require_admin(); // Only admins can mark as paid

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}
if (!verify_csrf()) {
    http_response_code(403);
    exit('Invalid CSRF token');
}

$payrollId = input_int('id');
$action = input('action'); // 'mark_paid' or 'mark_pending'

if (!$payrollId || !in_array($action, ['mark_paid', 'mark_pending'])) {
    redirect(APP_URL . '/payroll/', 'Invalid request', 'error');
}

$payroll = db_select_one('SELECT * FROM payroll WHERE id = ?', [$payrollId]);
if (!$payroll) {
    redirect(APP_URL . '/payroll/', 'Payroll record not found', 'error');
}

if ($action === 'mark_paid') {
    if ($payroll['status'] === 'paid') {
        redirect(APP_URL . '/payroll/view.php?id=' . $payrollId, 'Already marked as paid', 'warning');
    }
    
    db_update('payroll', [
        'status' => 'paid',
        'paid_at' => date('Y-m-d H:i:s'),
    ], 'id = ?', [$payrollId]);
    
    log_activity('payroll_payment', "Marked payroll #{$payrollId} as paid for employee ID {$payroll['employee_id']}");
    $employee = db_select_one('SELECT email FROM employees WHERE id = ?', [$payroll['employee_id']]);
    if ($employee) hrms_notify('payroll_paid', (string) $employee['email'], 'Payroll marked paid', 'Your payroll has been marked paid. Please view the details in HRMS.');
    
    redirect(APP_URL . '/payroll/view.php?id=' . $payrollId, 'Payroll marked as paid successfully', 'success');
} elseif ($action === 'mark_pending') {
    if ($payroll['status'] === 'pending') {
        redirect(APP_URL . '/payroll/view.php?id=' . $payrollId, 'Already pending', 'warning');
    }
    
    db_update('payroll', [
        'status' => 'pending',
        'paid_at' => null,
    ], 'id = ?', [$payrollId]);
    
    log_activity('payroll_payment_revert', "Reverted payroll #{$payrollId} to pending for employee ID {$payroll['employee_id']}");
    
    redirect(APP_URL . '/payroll/view.php?id=' . $payrollId, 'Payroll reverted to pending', 'success');
}
