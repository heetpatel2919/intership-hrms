<?php
/** Exercise a fresh installation in a newly created, disposable local database. */
if (PHP_SAPI !== 'cli' || !in_array('--run', $argv ?? [], true)) {
    echo "Run locally with PHP CLI and --run to create and remove a temporary verification database.\n";
    exit(1);
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/scheduled_reports.php';
if (HRMS_ENVIRONMENT === 'production') {
    fwrite(STDERR, "Fresh install verification is intended for a local environment.\n");
    exit(1);
}

$database = 'hrms_verify_' . bin2hex(random_bytes(8));
$created = false;
$failed = false;
try {
    db()->exec("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    db()->exec("USE `{$database}`");
    $sql = file_get_contents(__DIR__ . '/../database/hrms_all_in_one.sql');
    if ($sql === false) throw new RuntimeException('Cannot read the installation SQL.');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $sql = preg_replace('/CREATE DATABASE IF NOT EXISTS `hrms_db`\s+DEFAULT CHARACTER SET utf8mb4\s+COLLATE utf8mb4_unicode_ci;/i', '', $sql);
    $sql = str_replace('USE `hrms_db`;', '', $sql);
    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement === '') continue;
        if (preg_match('/^(?:USE\b|(?:CREATE|DROP|ALTER)\s+DATABASE\b)/i', $statement)) {
            throw new RuntimeException('Unexpected database selection statement in installation SQL.');
        }
        db()->exec($statement);
    }
    $count = (int) db_select_one('SELECT COUNT(*) AS n FROM employees')['n'];
    if ($count !== 0) throw new RuntimeException('Fresh installation contains employees.');
    foreach ((require __DIR__ . '/../includes/gujarat_holidays_2027.php') as $date => $name) {
        if (!db_select_one('SELECT id FROM holidays WHERE holiday_date = ? AND name = ? AND holiday_type = "official" AND employee_id IS NULL', [$date, $name])) {
            throw new RuntimeException('The fresh installation calendar is incomplete.');
        }
    }
    echo "Fresh schema installed with no demo employees.\n";

    db_insert('departments', ['name' => 'Verification department']);
    $department = (int) db()->lastInsertId();
    db_insert('designations', ['department_id' => $department, 'name' => 'Verification role']);
    $designation = (int) db()->lastInsertId();
    $employee = db_insert('employees', [
        'employee_id' => 'VERIFY-001', 'department_id' => $department, 'designation_id' => $designation,
        'first_name' => 'Sample', 'last_name' => 'Worker', 'email' => 'verification@example.invalid',
        'date_of_joining' => '2026-02-02', 'status' => 'active',
    ]);
    $leaveType = (int) db_select_one('SELECT id FROM leave_types WHERE name = ?', ['Casual Leave'])['id'];
    for ($day = 2; $day <= 28; $day++) {
        $date = sprintf('2026-02-%02d', $day);
        if (is_weekend($date) || $day === 5) continue;
        db_insert('attendance', [
            'employee_id' => $employee, 'attendance_date' => $date,
            'status' => $day === 3 ? 'half_day' : 'present',
        ]);
    }
    foreach ([['2026-02-03', 0.5], ['2026-02-04', 1.0]] as [$date, $days]) {
        db_insert('leave_applications', [
            'employee_id' => $employee, 'leave_type_id' => $leaveType, 'start_date' => $date,
            'end_date' => $date, 'total_days' => $days, 'reason' => 'Verification', 'status' => 'approved',
        ]);
    }
    $deduction = payroll_attendance_deduction($employee, 2, 2026, 100000, '2026-02-02');
    if (abs($deduction['absent_days'] - 1.0) > 0.001 || abs($deduction['half_days']) > 0.001
        || abs($deduction['deduction'] - 5000.0) > 0.01) {
        throw new RuntimeException('Attendance deduction did not match the fixture.');
    }
    if (payroll_service_increment('2016-02-01', 2, 2026) !== 20000.0
        || payroll_service_increment('2021-02-01', 2, 2026) !== 10000.0) {
        throw new RuntimeException('Service increment did not match the fixture.');
    }
    foreach (hrms_report_types() as $type => $label) {
        hrms_report_csv(['report_type' => $type, 'parameters' => '{}']);
    }
    echo "Attendance deductions, service increments and all report queries passed.\n";
} catch (Throwable $e) {
    $failed = true;
    fwrite(STDERR, "Verification failed: " . $e->getMessage() . "\n");
} finally {
    if ($created) {
        try {
            db()->exec("DROP DATABASE `{$database}`");
            echo "Temporary verification database removed.\n";
        } catch (Throwable $e) {
            $failed = true;
            fwrite(STDERR, "Could not remove temporary database {$database}.\n");
        }
    }
}
exit($failed ? 1 : 0);
