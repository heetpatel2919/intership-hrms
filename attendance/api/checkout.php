<?php
/**
 * Check-Out API
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!verify_csrf()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

require_login();
auto_checkout_stale_attendance_records(true);

$user = current_user();
$requestedEmployeeId = input_int('employee_id');
$selfEmployeeLink = $user['role'] === 'employee' ? 'employee_user_id' : 'user_id';
$employee = ((is_admin() || is_hr()) && $requestedEmployeeId > 0)
    ? db_select_one('SELECT id FROM employees WHERE id = ? AND status = "active"', [$requestedEmployeeId])
    : db_select_one('SELECT id FROM employees WHERE ' . $selfEmployeeLink . ' = ? AND status = "active"', [$user['id']]);

if (!$employee) {
    echo json_encode(['success' => false, 'message' => $requestedEmployeeId > 0
        ? 'Active employee record not found'
        : 'No employee record is linked to this account']);
    exit;
}

$employeeId = $employee['id'];
$now = date('Y-m-d H:i:s');
$checkoutWindowStart = date('Y-m-d H:i:s', time() - 86400);

// A shift may cross midnight; allow checkout up to 24 hours after check-in.
$attendance = db_select_one(
    'SELECT * FROM attendance
     WHERE employee_id = ? AND check_in IS NOT NULL AND check_out IS NULL AND check_in >= ?
     ORDER BY check_in DESC LIMIT 1',
    [$employeeId, $checkoutWindowStart]
);

if (!$attendance) {
    echo json_encode(['success' => false, 'message' => 'No open check-in found within the last 24 hours']);
    exit;
}

if (!$attendance['check_in']) {
    echo json_encode(['success' => false, 'message' => 'Not checked in yet']);
    exit;
}

if ($attendance['check_out']) {
    echo json_encode(['success' => false, 'message' => 'Already checked out']);
    exit;
}

// Calculate hours worked
$hoursWorked = calculate_hours_worked($attendance['check_in'], $now);

// Determine final status based on hours worked
$finalStatus = get_attendance_status_for_times($attendance['check_in'], $now, $attendance['status']);

// Update record
db_update('attendance', [
    'check_out' => $now,
    'status' => $finalStatus,
    'notes' => ($attendance['notes'] ? $attendance['notes'] . '; ' : '') . 'Checked out via system'
], 'id = ?', [$attendance['id']]);

log_activity('attendance_checkout', "Checked out employee #{$employeeId} at " . date('H:i:s', strtotime($now)) . " (Hours: {$hoursWorked})");

echo json_encode([
    'success' => true,
    'message' => 'Checked out successfully',
    'data' => [
        'check_out' => $now,
        'hours_worked' => $hoursWorked,
        'status' => $finalStatus
    ]
]);
