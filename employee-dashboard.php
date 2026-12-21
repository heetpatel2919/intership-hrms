<?php
/** Employee self-service dashboard. */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$user = current_user();
if (!$user || $user['role'] !== 'employee') {
    redirect(APP_URL . '/dashboard.php');
}

$employee = db_select_one(
    'SELECT e.*, d.name AS department_name, dg.name AS designation_name
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN designations dg ON e.designation_id = dg.id
     WHERE e.employee_user_id = ? AND e.status = "active"',
    [$user['id']]
);
if (!$employee) {
    logout_user();
    redirect(APP_URL . '/login.php', 'No active employee record is linked to your account.', 'error');
}

$pageTitle = 'My Dashboard';
$today = date('Y-m-d');
$month = (int) date('m');
$year = (int) date('Y');
$monthStart = date('Y-m-01');
$attendanceRows = db_select(
    'SELECT * FROM attendance WHERE employee_id = ? AND attendance_date BETWEEN ? AND ? ORDER BY attendance_date DESC',
    [$employee['id'], $monthStart, $today]
);
$monthAttendance = ['present' => 0, 'late' => 0, 'half_day' => 0, 'on_leave' => 0];
foreach ($attendanceRows as $row) {
    $holidayNames = holiday_names_between($row['attendance_date'], $row['attendance_date'], (int) $employee['id']);
    if (!attendance_is_scheduled_working_day($row['attendance_date'], $holidayNames)) continue;
    $status = get_attendance_status_for_times($row['check_in'], $row['check_out'], $row['status']);
    if (isset($monthAttendance[$status])) $monthAttendance[$status]++;
}

$pendingLeaves = (int) db_select_one(
    'SELECT COUNT(*) AS total FROM leave_applications WHERE employee_id = ? AND status = "pending"',
    [$employee['id']]
)['total'];
ensure_payroll_increment_column();
$latestPayroll = db_select_one(
    'SELECT id, month, year, gross_salary, increment_amount, attendance_deduction, net_salary, status, generated_at
     FROM payroll WHERE employee_id = ? ORDER BY year DESC, month DESC LIMIT 1',
    [$employee['id']]
);
$recentLeaves = db_select(
    'SELECT la.id, la.start_date, la.end_date, la.total_days, la.status, lt.name AS leave_type_name
     FROM leave_applications la JOIN leave_types lt ON lt.id = la.leave_type_id
     WHERE la.employee_id = ? ORDER BY la.created_at DESC LIMIT 5',
    [$employee['id']]
);
$pageScripts = [];
include __DIR__ . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 mb-1">Welcome, <?= e($employee['first_name']) ?></h1>
    <p class="text-muted mb-0"><?= e($employee['employee_id']) ?> · <?= e($employee['department_name'] ?? 'No department') ?> · <?= e($employee['designation_name'] ?? 'No designation') ?></p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3"><div class="stat-card"><div class="stat-value text-success"><?= $monthAttendance['present'] ?></div><div class="stat-label">Present this month</div></div></div>
    <div class="col-md-6 col-xl-3"><div class="stat-card"><div class="stat-value text-warning"><?= $monthAttendance['late'] ?></div><div class="stat-label">Late this month</div></div></div>
    <div class="col-md-6 col-xl-3"><div class="stat-card"><div class="stat-value text-info"><?= $monthAttendance['half_day'] ?></div><div class="stat-label">Half days this month</div></div></div>
    <div class="col-md-6 col-xl-3"><div class="stat-card"><div class="stat-value text-primary"><?= $pendingLeaves ?></div><div class="stat-label">Pending leave requests</div></div></div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock me-2"></i>My Attendance</h5>
                <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/attendance/employee.php">View monthly attendance</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Date</th><th>Check in</th><th>Check out</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (!$attendanceRows): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No attendance records this month.</td></tr>
                    <?php else: foreach (array_slice($attendanceRows, 0, 7) as $row):
                        $rowHolidays = holiday_names_between($row['attendance_date'], $row['attendance_date'], (int) $employee['id']);
                        $nonWorking = attendance_non_working_label($row['attendance_date'], $rowHolidays);
                        $rowStatus = get_attendance_status_for_times($row['check_in'], $row['check_out'], $row['status']); ?>
                        <tr>
                            <td class="text-nowrap"><?= e(format_date($row['attendance_date'])) ?></td>
                            <td><?= !$nonWorking && $row['check_in'] ? e(format_time($row['check_in'])) : '—' ?></td>
                            <td><?= !$nonWorking && $row['check_out'] ? e(format_time($row['check_out'])) : '—' ?></td>
                            <td><?= $nonWorking !== null ? '<span class="badge bg-secondary">' . e($nonWorking) . '</span>' : status_badge($rowStatus) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-currency-rupee me-2"></i>My Latest Payroll</h5>
                <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/payroll/my.php">View all</a>
            </div>
            <div class="card-body">
                <?php if ($latestPayroll): ?>
                    <div class="text-muted mb-2"><?= e(date('F Y', mktime(0, 0, 0, (int) $latestPayroll['month'], 1, (int) $latestPayroll['year']))) ?> · <?= status_badge($latestPayroll['status']) ?></div>
                    <div class="display-6 fw-bold text-primary"><?= format_currency($latestPayroll['net_salary']) ?></div>
                    <div class="small text-muted">Net salary</div>
                    <a class="btn btn-primary mt-3" href="<?= APP_URL ?>/payroll/slip.php?id=<?= (int) $latestPayroll['id'] ?>">View salary slip</a>
                <?php else: ?>
                    <p class="text-muted mb-0">No payroll record is available yet.</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-calendar-check me-2"></i>My Leave Requests</h5>
                <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/leaves/applications.php">View all</a>
            </div>
            <div class="list-group list-group-flush">
                <?php if (!$recentLeaves): ?>
                    <div class="list-group-item text-muted">No leave requests yet.</div>
                <?php else: foreach ($recentLeaves as $leave): ?>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="<?= APP_URL ?>/leaves/view.php?id=<?= (int) $leave['id'] ?>">
                        <span><?= e($leave['leave_type_name']) ?><small class="d-block text-muted"><?= e(format_date($leave['start_date'])) ?> – <?= e(format_date($leave['end_date'])) ?></small></span>
                        <?= status_badge($leave['status']) ?>
                    </a>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
