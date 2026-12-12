<?php
/**
 * Initialize Leave Balances
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/leaves/balances.php', 'Invalid request method', 'error');
}

if (!verify_csrf()) {
    redirect(APP_URL . '/leaves/balances.php', 'Invalid CSRF token', 'error');
}

$year = input_int('year', leave_year_for_date(date('Y-m-d')));
$departmentId = input_int('department_id', 0);

// Get active leave types
$leaveTypes = db_select('SELECT id, name, default_days FROM leave_types WHERE is_active = TRUE');

// Get employees
$where = 'WHERE e.status = "active"';
$params = [];

if ($departmentId) {
    $where .= ' AND e.department_id = ?';
    $params[] = $departmentId;
}

$employees = db_select("SELECT id, gender, date_of_joining FROM employees e {$where}", $params);
$carryForwardEnabled = get_app_setting('leave_carry_forward', '1') === '1';
$prorateNewJoiners = get_app_setting('leave_prorate_new_joiners', '1') === '1';
$maxCarryForward = max(0, (float) get_app_setting('leave_max_carry_forward', '10'));
$leaveStartMonth = max(1, min(12, (int) get_app_setting('leave_leave_year_start', '1')));
$periodStart = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $leaveStartMonth));
$periodEnd = $periodStart->modify('+1 year')->modify('-1 day');

$created = 0;
$skipped = 0;

foreach ($employees as $emp) {
    foreach ($leaveTypes as $lt) {
        if (strcasecmp($lt['name'], 'Maternity Leave') === 0 && strtolower((string) ($emp['gender'] ?? '')) !== 'female') {
            continue;
        }
        // Check if balance already exists
        $existing = db_select_one(
            'SELECT id FROM leave_balances WHERE employee_id = ? AND leave_type_id = ? AND year = ?',
            [$emp['id'], $lt['id'], $year]
        );
        
        if (!$existing) {
            $allocatedDays = (float) $lt['default_days'];
            if ($prorateNewJoiners) {
                $joiningDate = new DateTimeImmutable($emp['date_of_joining']);
                if ($joiningDate > $periodEnd) {
                    $allocatedDays = 0;
                } elseif ($joiningDate > $periodStart) {
                    $monthOffset = ((int) $joiningDate->format('n') - $leaveStartMonth + 12) % 12;
                    $remainingMonths = max(0, 12 - $monthOffset);
                    $allocatedDays = round($allocatedDays * $remainingMonths / 12, 1);
                }
            }
            $carriedForward = 0.0;
            if ($carryForwardEnabled && $year > 0) {
                $previous = db_select_one(
                    'SELECT allocated_days, carried_forward, used_days FROM leave_balances WHERE employee_id = ? AND leave_type_id = ? AND year = ?',
                    [$emp['id'], $lt['id'], $year - 1]
                );
                if ($previous) {
                    $unused = max(0, (float) $previous['allocated_days'] + (float) $previous['carried_forward'] - (float) $previous['used_days']);
                    $carriedForward = min($maxCarryForward, $unused);
                }
            }
            db_insert('leave_balances', [
                'employee_id' => $emp['id'],
                'leave_type_id' => $lt['id'],
                'year' => $year,
                'allocated_days' => $allocatedDays,
                'used_days' => 0,
                'carried_forward' => $carriedForward,
            ]);
            $created++;
        } else {
            $skipped++;
        }
    }
}

log_activity('leave_balance_init', "Initialized leave balances for {$year}: {$created} created, {$skipped} skipped");

redirect(APP_URL . '/leaves/balances.php?year=' . $year, "Leave balances initialized: {$created} created, {$skipped} already existed", 'success');
