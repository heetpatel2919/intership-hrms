<?php
/**
 * Check-In API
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
$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');
$nonWorkingLabel = attendance_non_working_label($today, holiday_names_between($today, $today, (int) $employeeId));
if ($nonWorkingLabel !== null) {
    echo json_encode(['success' => false, 'message' => $nonWorkingLabel . ' is a non-working day. Check-in is unavailable.']);
    exit;
}
$checkInOpensAt = substr(get_app_setting('attendance_work_start', substr(WORKING_HOURS_START, 0, 5)), 0, 5);
if (date('H:i:s') < $checkInOpensAt . ':00') {
    echo json_encode([
        'success' => false,
        'message' => 'Check-in is not open yet. It opens at ' . date('g:i A', strtotime($checkInOpensAt)) . '.',
    ]);
    exit;
}

$openAttendance = db_select_one(
    'SELECT attendance_date, check_in FROM attendance
     WHERE employee_id = ? AND check_in IS NOT NULL AND check_out IS NULL
     ORDER BY check_in DESC LIMIT 1',
    [$employeeId]
);
if ($openAttendance) {
    if ($openAttendance['attendance_date'] === $today) {
        echo json_encode(['success' => false, 'message' => 'Already checked in today']);
    } else {
        echo json_encode(['success' => false, 'message' => 'This employee has an open shift from ' . format_date($openAttendance['attendance_date']) . '. Check out before starting another.']);
    }
    exit;
}

// Check if already checked in today
$existing = db_select_one('SELECT * FROM attendance WHERE employee_id = ? AND attendance_date = ?', [$employeeId, $today]);

if ($existing) {
    if ($existing['check_in']) {
        echo json_encode(['success' => false, 'message' => 'Already checked in today']);
        exit;
    }
    // Update existing record (e.g., was on leave, now checking in)
    $status = get_attendance_status($now);
    db_update('attendance', [
        'check_in' => $now,
        'status' => $status,
        'notes' => 'Checked in via system'
    ], 'id = ?', [$existing['id']]);
    
    log_activity('attendance_checkin', "Checked in employee #{$employeeId} at " . date('H:i:s', strtotime($now)));
    
    echo json_encode([
        'success' => true,
        'message' => 'Checked in successfully',
        'data' => [
            'check_in' => $now,
            'status' => $status,
            'late_minutes' => calculate_late_minutes($now)
        ]
    ]);
    exit;
}

// Create new attendance record
$status = get_attendance_status($now);
$attendanceId = db_insert('attendance', [
    'employee_id' => $employeeId,
    'attendance_date' => $today,
    'check_in' => $now,
    'status' => $status,
    'notes' => 'Checked in via system'
]);

log_activity('attendance_checkin', "Checked in employee #{$employeeId} at " . date('H:i:s', strtotime($now)));

echo json_encode([
    'success' => true,
    'message' => 'Checked in successfully',
    'data' => [
        'id' => $attendanceId,
        'check_in' => $now,
        'status' => $status,
        'late_minutes' => calculate_late_minutes($now)
    ]
]);
