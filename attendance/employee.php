<?php
/**
 * Employee Attendance Detail
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$user = current_user();
$isSelfService = $user && $user['role'] === 'employee';
if ($isSelfService) {
    $linkedEmployee = db_select_one('SELECT id FROM employees WHERE employee_user_id = ? AND status = "active"', [$user['id']]);
    if (!$linkedEmployee) {
        redirect(APP_URL . '/employee-dashboard.php', 'No active employee record is linked to your account.', 'error');
    }
    $employeeId = (int) $linkedEmployee['id'];
} else {
    require_hr();
    $employeeId = input_int('id');
}

$pageTitle = 'Employee Attendance';
$pageScripts = ['attendance-employee'];

$month = input_int('month', date('m'));
$year = input_int('year', date('Y'));

if ($month < 1 || $month > 12) $month = date('m');
if ($year < 2020 || $year > 2030) $year = date('Y');

$employee = db_select_one('SELECT e.*, d.name as department_name, dg.name as designation_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id LEFT JOIN designations dg ON e.designation_id = dg.id WHERE e.id = ?', [$employeeId]);

if (!$employee) {
    redirect(APP_URL . '/attendance/monthly.php', $employeeId > 0 ? 'Employee not found. Choose an employee from the monthly report.' : 'Choose an employee from the monthly report to view attendance.', 'error');
}

$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$monthName = date('F Y', mktime(0, 0, 0, $month, 1, $year));
$attendancePeriod = attendance_work_period_for_month($month, $year, $employeeId);
$monthHolidayNames = holiday_names_between(sprintf('%04d-%02d-01', $year, $month), date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $month))), $employeeId);

$prevMonth = $month === 1 ? 12 : $month - 1;
$prevYear = $month === 1 ? $year - 1 : $year;
$nextMonth = $month === 12 ? 1 : $month + 1;
$nextYear = $month === 12 ? $year + 1 : $year;

// Get attendance records for the month
$attendanceRecords = db_select(
    'SELECT * FROM attendance WHERE employee_id = ? AND MONTH(attendance_date) = ? AND YEAR(attendance_date) = ? ORDER BY attendance_date',
    [$employeeId, $month, $year]
);

$attendanceLookup = [];
foreach ($attendanceRecords as $att) {
    $attendanceLookup[$att['attendance_date']] = $att;
}

// Get leave applications for the month
$leaveRecords = db_select(
    'SELECT la.*, lt.name as leave_type_name FROM leave_applications la JOIN leave_types lt ON la.leave_type_id = lt.id WHERE la.employee_id = ? AND la.status = "approved" AND ((MONTH(la.start_date) = ? AND YEAR(la.start_date) = ?) OR (MONTH(la.end_date) = ? AND YEAR(la.end_date) = ?) OR (la.start_date <= ? AND la.end_date >= ?))',
    [$employeeId, $month, $year, $month, $year, date('Y-m-d', mktime(0,0,0,$month,$daysInMonth,$year)), date('Y-m-d', mktime(0,0,0,$month,1,$year))]
);

$leaveLookup = [];
foreach ($leaveRecords as $leave) {
    $start = max($leave['start_date'], date('Y-m-d', mktime(0,0,0,$month,1,$year)));
    $end = min($leave['end_date'], date('Y-m-d', mktime(0,0,0,$month,$daysInMonth,$year)));
    
    $current = $start;
    while ($current <= $end) {
        $leaveLookup[$current] = $leave;
        $current = date('Y-m-d', strtotime($current . ' +1 day'));
    }
}

// Build daily data
$dailyData = [];
$summary = ['present' => 0, 'late' => 0, 'half_day' => 0, 'absent' => 0, 'on_leave' => 0, 'weekend' => 0, 'holiday' => 0];

for ($day = 1; $day <= $daysInMonth; $day++) {
    $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
    $dayOfWeek = date('N', strtotime($date));
    $dayName = date('D', strtotime($date));
    
    $isWeekend = $dayOfWeek >= 6 && !attendance_is_marked_working_day($date);
    $nonWorkingLabel = attendance_non_working_label($date, $monthHolidayNames);
    // Only mark a scheduled weekday absent after it has actually passed.
    $isFuture = $date > date('Y-m-d');
    $att = $attendanceLookup[$date] ?? null;
    $leave = $leaveLookup[$date] ?? null;
    
    $status = '';
    $checkIn = $checkOut = $hours = null;
    
    if ($nonWorkingLabel !== null) {
        $status = 'weekend';
        if ($isWeekend) {
            $summary['weekend']++;
        } else {
            $summary['holiday']++;
        }
        if ($att) {
            $checkIn = $att['check_in'];
            $checkOut = $att['check_out'];
            $hours = ($checkIn && $checkOut) ? calculate_hours_worked($checkIn, $checkOut) : null;
        }
    } elseif ($isFuture) {
        $status = 'upcoming';
    } elseif ($leave) {
        $status = 'on_leave';
        $summary['on_leave'] += ($leave['start_date'] === $leave['end_date'] && (float) $leave['total_days'] < 1)
            ? (float) $leave['total_days'] : 1.0;
    } elseif ($att) {
        $status = $att['status'];
        $checkIn = $att['check_in'];
        $checkOut = $att['check_out'];
        $hours = ($checkIn && $checkOut) ? calculate_hours_worked($checkIn, $checkOut) : null;
        $summary[$status]++;
    } else {
        $status = 'absent';
        $summary['absent']++;
    }
    
    $dailyData[] = [
        'date' => $date,
        'day' => $day,
        'day_name' => $dayName,
        'is_weekend' => $isWeekend,
        'non_working_label' => $nonWorkingLabel,
        'status' => $status,
        'check_in' => $checkIn,
        'check_out' => $checkOut,
        'hours' => $hours,
        'leave_type' => $leave['leave_type_name'] ?? null,
    ];
}

// Calculate attendance percentage
$workingDays = $attendancePeriod['working_days'];
$presentDays = $summary['present'] + $summary['late'] + ($summary['half_day'] * 0.5) + $summary['on_leave'];
$attendancePct = $workingDays > 0 ? round(($presentDays / $workingDays) * 100, 1) : 0;

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Attendance Detail</h1>
        <p class="text-muted mb-0"><?= e($employee['first_name'] . ' ' . $employee['last_name']) ?> • <?= e($employee['employee_id']) ?> • <?= $monthName ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/attendance/employee.php?id=<?= $employeeId ?>&month=<?= $prevMonth ?>&year=<?= $prevYear ?>" class="btn btn-outline-secondary">
            <i class="bi bi-chevron-left"></i>
        </a>
        <a href="<?= APP_URL ?>/attendance/employee.php?id=<?= $employeeId ?>&month=<?= date('m') ?>&year=<?= date('Y') ?>" class="btn btn-outline-primary">
            Current
        </a>
        <a href="<?= APP_URL ?>/attendance/employee.php?id=<?= $employeeId ?>&month=<?= $nextMonth ?>&year=<?= $nextYear ?>" class="btn btn-outline-secondary">
            <i class="bi bi-chevron-right"></i>
        </a>
        <?php if (!$isSelfService): ?><a href="<?= APP_URL ?>/attendance/export.php?type=employee&id=<?= $employeeId ?>&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-outline-success">
            <i class="bi bi-download me-1"></i> Export
        </a><?php endif; ?>
        <?php if (!$isSelfService): ?><a href="<?= APP_URL ?>/employees/view.php?id=<?= $employeeId ?>" class="btn btn-outline-secondary">
            <i class="bi bi-person"></i> Profile
        </a><?php endif; ?>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-2 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-success"><?= $summary['present'] ?></div>
            <div class="stat-label">Present</div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-warning"><?= $summary['late'] ?></div>
            <div class="stat-label">Late</div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-info"><?= $summary['half_day'] ?></div>
            <div class="stat-label">Half Day</div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-danger"><?= $summary['absent'] ?></div>
            <div class="stat-label">Absent</div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-primary"><?= $summary['on_leave'] ?></div>
            <div class="stat-label">On Leave</div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value <?= $attendancePct === 100 ? 'text-success' : ($attendancePct >= 90 ? 'text-primary' : ($attendancePct >= 75 ? 'text-warning' : 'text-danger')) ?>">
                <?= $attendancePct ?>%
            </div>
            <div class="stat-label">Attendance</div>
        </div>
    </div>
</div>

<!-- Daily Calendar View -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-calendar-week me-2"></i>Daily Records - <?= $monthName ?></h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 80px;">Date</th>
                        <th style="width: 60px;">Day</th>
                        <th>Status</th>
                        <th style="width: 100px;">Check In</th>
                        <th style="width: 100px;">Check Out</th>
                        <th style="width: 80px;">Hours</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dailyData as $day): ?>
                    <tr class="<?= $day['non_working_label'] !== null ? 'table-light' : '' ?>">
                        <td class="fw-medium"><?= format_date($day['date']) ?></td>
                        <td><?= $day['day_name'] ?></td>
                        <td>
                            <?php if ($day['non_working_label'] !== null): ?>
                                <span class="badge bg-secondary"><?= e($day['non_working_label']) ?></span>
                            <?php elseif ($day['status'] === 'upcoming'): ?>
                                <span class="badge bg-light text-muted">Upcoming</span>
                            <?php else: ?>
                                <?= status_badge($day['status']) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($day['check_in']): ?>
                                <?= format_time($day['check_in']) ?>
                                <?php if ($day['status'] === 'late'): ?>
                                    <span class="badge bg-warning text-dark ms-1">Late</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">--:--</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($day['check_out']): ?>
                                <?= format_time($day['check_out']) ?>
                            <?php else: ?>
                                <span class="text-muted">--:--</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($day['hours'] !== null): ?>
                                <span class="fw-medium"><?= $day['hours'] ?> hrs</span>
                            <?php else: ?>
                                <span class="text-muted">--</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($day['leave_type']): ?>
                                <span class="badge bg-primary-light text-primary"><?= e($day['leave_type']) ?></span>
                            <?php elseif ($day['status'] === 'absent' && $day['non_working_label'] === null): ?>
                                <span class="text-muted">No record</span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
