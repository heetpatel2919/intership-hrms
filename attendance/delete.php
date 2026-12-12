<?php
/**
 * Delete Attendance Record
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/attendance/', 'Invalid request method', 'error');
}

if (!verify_csrf()) {
    redirect(APP_URL . '/attendance/', 'Invalid CSRF token', 'error');
}

$attendanceId = input_int('id');
$redirect = input('redirect', APP_URL . '/attendance/');

if (!$attendanceId) {
    redirect($redirect, 'Invalid attendance ID', 'error');
}

$attendance = db_select_one('SELECT a.*, e.employee_id, e.first_name, e.last_name FROM attendance a JOIN employees e ON a.employee_id = e.id WHERE a.id = ?', [$attendanceId]);

if (!$attendance) {
    redirect($redirect, 'Attendance record not found', 'error');
}

db_delete('attendance', 'id = ?', [$attendanceId]);

log_activity('attendance_delete', "Deleted attendance record for {$attendance['employee_id']} ({$attendance['first_name']} {$attendance['last_name']}) on {$attendance['attendance_date']}");

redirect($redirect, 'Attendance record deleted successfully', 'success');