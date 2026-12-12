<?php
/**
 * Attendance Reports
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Attendance Reports';
$pageScripts = ['reports-attendance'];

$type = input('type', 'daily'); // daily, monthly, employee, late
if (!in_array($type, ['daily', 'monthly', 'employee', 'late'], true)) {
    $type = 'daily';
}
$date = input('date', date('Y-m-d'));
$month = input_int('month', date('m'));
$year = input_int('year', date('Y'));
$employeeId = input_int('employee', 0);
$departmentFilter = input_int('department', 0);
$search = trim(input('search', ''));

if (!validate_date($date)) $date = date('Y-m-d');
if ($month < 1 || $month > 12) $month = date('m');
if ($year < 2020 || $year > 2030) $year = date('Y');

$departments = db_select('SELECT id, name FROM departments ORDER BY name');
$employees = db_select('SELECT id, employee_id, first_name, last_name FROM employees WHERE status = "active" ORDER BY first_name');

$data = [];

if ($type === 'daily') {
    // Daily attendance report
    $where = 'WHERE a.attendance_date = ?';
    $params = [$date];
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    if ($search) {
        $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    $data = db_select(
        "SELECT a.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
         FROM attendance a
         JOIN employees e ON a.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         {$where}
         ORDER BY e.first_name",
        $params
    );
    
} elseif ($type === 'monthly') {
    // Monthly attendance summary
    $attendancePeriod = attendance_work_period_for_month($month, $year);
    $holidayDates = array_keys($attendancePeriod['holidays']);
    $holidayAttendanceFilter = $holidayDates
        ? ' AND a.attendance_date NOT IN (' . implode(', ', array_fill(0, count($holidayDates), '?')) . ')'
        : '';
    $employeeHolidayAttendanceFilter = ' AND NOT EXISTS (
        SELECT 1 FROM holidays eh WHERE eh.employee_id = e.id
          AND ((eh.is_recurring = 0 AND eh.holiday_date = a.attendance_date)
            OR (eh.is_recurring = 1 AND MONTH(eh.holiday_date) = MONTH(a.attendance_date)
                AND DAYOFMONTH(eh.holiday_date) = DAYOFMONTH(a.attendance_date)))
    )';
    $where = 'WHERE MONTH(a.attendance_date) = ? AND YEAR(a.attendance_date) = ?';
    $params = [$month, $year];
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    if ($search) {
        $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    $data = db_select(
        "SELECT e.id AS employee_db_id, e.employee_id, e.first_name, e.last_name, d.name as department_name,
                COUNT(a.id) as total_records,
                SUM(CASE WHEN a.status = 'present' AND approved_leave.id IS NULL THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN a.status = 'late' AND approved_leave.id IS NULL THEN 1 ELSE 0 END) as late_count,
                SUM(CASE WHEN a.status = 'absent' AND approved_leave.id IS NULL THEN 1 ELSE 0 END) as absent_count,
                SUM(CASE WHEN a.status = 'on_leave' AND approved_leave.id IS NULL THEN 1 ELSE 0 END) as leave_count,
                SUM(CASE WHEN a.status = 'half_day' AND approved_leave.id IS NULL THEN 1 ELSE 0 END) as half_day_count
         FROM employees e
         LEFT JOIN attendance a ON e.id = a.employee_id 
             AND MONTH(a.attendance_date) = ? AND YEAR(a.attendance_date) = ?
             AND DAYOFWEEK(a.attendance_date) BETWEEN 2 AND 6
             AND a.attendance_date <= ?
             {$holidayAttendanceFilter}
             {$employeeHolidayAttendanceFilter}
         LEFT JOIN leave_applications approved_leave ON approved_leave.employee_id = e.id
             AND approved_leave.status = 'approved'
             AND a.attendance_date BETWEEN approved_leave.start_date AND approved_leave.end_date
         LEFT JOIN departments d ON e.department_id = d.id
         WHERE e.status = 'active'
         " . ($departmentFilter ? ' AND e.department_id = ?' : '') . "
         " . ($search ? ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)' : '') . "
         GROUP BY e.id
         ORDER BY e.first_name",
        array_merge([$month, $year, $attendancePeriod['end_date']], $holidayDates, $departmentFilter ? [$departmentFilter] : [], $search ? [$searchTerm, $searchTerm, $searchTerm] : [])
    );

    $approvedLeaveDays = approved_leave_days_for_month($month, $year, $attendancePeriod['end_date']);
    foreach ($data as &$row) {
        $employeePeriod = attendance_work_period_for_month($month, $year, (int) $row['employee_db_id']);
        $approvedDays = $approvedLeaveDays[(int) $row['employee_db_id']] ?? 0.0;
        $row['leave_count'] = (float) $row['leave_count'] + (float) $approvedDays;
        $recordedDays = (float) $row['present_count'] + (float) $row['late_count']
            + (float) $row['half_day_count'] + (float) $row['absent_count'] + (float) $row['leave_count'];
        $row['absent_count'] += max(0, $employeePeriod['working_days'] - $recordedDays);
        $row['working_days'] = $employeePeriod['working_days'];
    }
    unset($row);
    
} elseif ($type === 'employee') {
    // Individual employee attendance
    if (!$employeeId) {
        // Show employee selector
    } else {
        $where = 'WHERE a.employee_id = ? AND MONTH(a.attendance_date) = ? AND YEAR(a.attendance_date) = ?';
        $params = [$employeeId, $month, $year];
        
        $data = db_select(
            "SELECT a.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
             FROM attendance a
             JOIN employees e ON a.employee_id = e.id
             LEFT JOIN departments d ON e.department_id = d.id
             {$where}
             ORDER BY a.attendance_date",
            $params
        );
    }
    
} elseif ($type === 'late') {
    // Late comers report
    $lateThreshold = get_app_setting('attendance_late_threshold', substr(LATE_THRESHOLD, 0, 5));
    $where = 'WHERE a.status = "late" AND MONTH(a.attendance_date) = ? AND YEAR(a.attendance_date) = ?';
    $params = [$lateThreshold, $month, $year];
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    
    $data = db_select(
        "SELECT a.*, e.employee_id, e.first_name, e.last_name, d.name as department_name,
                TIME(a.check_in) as check_in_time,
                TIMEDIFF(TIME(a.check_in), ?) as late_duration
         FROM attendance a
         JOIN employees e ON a.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         {$where}
         ORDER BY a.attendance_date DESC, late_duration DESC",
        $params
    );
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Attendance Reports</h1>
        <p class="text-muted mb-0">Attendance analysis and reports</p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/reports/attendance.php?type=daily" class="btn <?= $type === 'daily' ? 'btn-primary' : 'btn-outline-secondary' ?>">Daily</a>
        <a href="<?= APP_URL ?>/reports/attendance.php?type=monthly" class="btn <?= $type === 'monthly' ? 'btn-primary' : 'btn-outline-secondary' ?>">Monthly</a>
        <a href="<?= APP_URL ?>/reports/attendance.php?type=employee" class="btn <?= $type === 'employee' ? 'btn-primary' : 'btn-outline-secondary' ?>">Employee</a>
        <a href="<?= APP_URL ?>/reports/attendance.php?type=late" class="btn <?= $type === 'late' ? 'btn-primary' : 'btn-outline-secondary' ?>">Late Comers</a>
        <a href="<?= APP_URL ?>/reports/export.php?type=attendance&type2=<?= $type ?>&date=<?= $date ?>&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-success">Export</a>
    </div>
</div>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <div class="col-md-3">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search employee..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-2">
            <label class="form-label visually-hidden">Department</label>
            <select class="form-select" name="department">
                <option value="">All Departments</option>
                <?php foreach (db_select('SELECT id, name FROM departments ORDER BY name') as $dept): ?>
                <option value="<?= $dept['id'] ?>" <?= $departmentFilter == $dept['id'] ? 'selected' : '' ?>>
                    <?= e($dept['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($type === 'daily'): ?>
        <div class="col-md-2">
            <label class="form-label visually-hidden">Date</label>
            <input type="date" class="form-control" name="date" value="<?= e($date) ?>">
        </div>
        <?php elseif ($type !== 'employee'): ?>
        <div class="col-md-2">
            <label class="form-label visually-hidden">Month</label>
            <select class="form-select" name="month">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= $m ?>" <?= $month == $m ? 'selected' : '' ?>><?= date('M', mktime(0,0,0,$m,1)) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label visually-hidden">Year</label>
            <select class="form-select" name="year">
                <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <?php endif; ?>
        <?php if ($type === 'employee'): ?>
        <div class="col-md-3">
            <label class="form-label visually-hidden">Employee</label>
            <select class="form-select" name="employee">
                <option value="">Select Employee</option>
                <?php foreach ($employees as $emp): ?>
                <option value="<?= $emp['id'] ?>" <?= $employeeId == $emp['id'] ? 'selected' : '' ?>>
                    <?= e($emp['employee_id'] . ' - ' . $emp['first_name'] . ' ' . $emp['last_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/reports/attendance.php?type=<?= $type ?>" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Report Content -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <?php
            $typeLabels = [
                'daily' => 'Daily Attendance - ' . format_date($date, 'l, d F Y'),
                'monthly' => 'Monthly Attendance - ' . date('F Y', mktime(0,0,0,$month,1,$year)),
                'employee' => $employeeId ? 'Employee Attendance - ' . date('F Y', mktime(0,0,0,$month,1,$year)) : 'Employee Attendance (Select Employee)',
                'late' => 'Late Comers - ' . date('F Y', mktime(0,0,0,$month,1,$year))
            ];
            echo $typeLabels[$type] ?? 'Attendance Report';
            ?>
        </h5>
        <div class="text-muted small">Generated on <?= date('d M Y, h:i A') ?></div>
    </div>
    <div class="card-body p-0">
        <?php if ($type === 'employee' && !$employeeId): ?>
            <div class="empty-state">
                <i class="bi bi-person"></i>
                <h5>Select an Employee</h5>
                <p>Choose an employee from the filter to view their attendance history</p>
            </div>
        <?php elseif (empty($data)): ?>
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <h5>No Attendance Records</h5>
                <p>No records found for the selected criteria</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <?php if ($type === 'monthly'): ?>
                            <th>Employee</th>
                            <th>Department</th>
                            <th class="text-center">Working Days</th>
                            <th class="text-center">Present</th>
                            <th class="text-center">Late</th>
                            <th class="text-center">Half Day</th>
                            <th class="text-center">Absent</th>
                            <th class="text-center">On Leave</th>
                            <th class="text-center" title="Present, late, and approved leave days count fully; half-days count as half; absences reduce the percentage">Attendance %</th>
                            <?php elseif ($type === 'late'): ?>
                            <th>Date</th>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Check In</th>
                            <th>Late By</th>
                            <?php else: ?>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Hours</th>
                            <th>Status</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                        <tr>
                            <?php if ($type === 'monthly'): 
                                $workingDays = (int) $row['working_days'];
                                $attendanceDays = (float) $row['present_count'] + (float) $row['late_count'] + ((float) $row['half_day_count'] * 0.5) + (float) $row['leave_count'];
                                $pct = $workingDays > 0 ? min(100, round(($attendanceDays / $workingDays) * 100, 1)) : 0;
                            ?>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm bg-primary-light">
                                        <span class="avatar-text"><?= e(strtoupper($row['first_name'][0] . $row['last_name'][0])) ?></span>
                                    </div>
                                    <div>
                                        <div class="fw-medium"><?= e($row['first_name'] . ' ' . $row['last_name']) ?></div>
                                        <small class="text-muted"><?= e($row['employee_id']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($row['department_name'] ?? '-') ?></td>
                            <td class="text-center"><?= $workingDays ?></td>
                            <td class="text-center text-success"><?= $row['present_count'] ?></td>
                            <td class="text-center text-warning"><?= $row['late_count'] ?></td>
                            <td class="text-center text-info"><?= $row['half_day_count'] ?></td>
                            <td class="text-center text-danger"><?= $row['absent_count'] ?></td>
                            <td class="text-center text-primary"><?= $row['leave_count'] ?></td>
                            <td class="text-center fw-bold <?= $pct === 100 ? 'text-success' : ($pct >= 90 ? 'text-primary' : ($pct >= 75 ? 'text-warning' : 'text-danger')) ?>"><?= $pct ?>%</td>
                            <?php elseif ($type === 'late'): ?>
                            <td><?= format_date($row['attendance_date']) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm bg-primary-light">
                                        <span class="avatar-text"><?= e(strtoupper($row['first_name'][0] . $row['last_name'][0])) ?></span>
                                    </div>
                                    <div>
                                        <div class="fw-medium"><?= e($row['first_name'] . ' ' . $row['last_name']) ?></div>
                                        <small class="text-muted"><?= e($row['employee_id']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($row['department_name'] ?? '-') ?></td>
                            <td><?= $row['check_in_time'] ?></td>
                            <td class="text-warning fw-bold">
                                <?php 
                                $late = strtotime($row['check_in_time']) - strtotime($lateThreshold);
                                echo $late > 0 ? round($late / 60) . ' min' : '0 min';
                                ?>
                            </td>
                            <?php else: ?>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm bg-primary-light">
                                        <span class="avatar-text"><?= e(strtoupper($row['first_name'][0] . $row['last_name'][0])) ?></span>
                                    </div>
                                    <div>
                                        <div class="fw-medium"><?= e($row['first_name'] . ' ' . $row['last_name']) ?></div>
                                        <small class="text-muted"><?= e($row['employee_id']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($row['department_name'] ?? '-') ?></td>
                            <td><?= $row['check_in'] ? format_time($row['check_in']) : '<span class="text-muted">--:--</span>' ?></td>
                            <td><?= $row['check_out'] ? format_time($row['check_out']) : '<span class="text-muted">--:--</span>' ?></td>
                            <td>
                                <?php if ($row['check_in'] && $row['check_out']): ?>
                                    <?= calculate_hours_worked($row['check_in'], $row['check_out']) ?> hrs
                                <?php else: ?>
                                    <span class="text-muted">--</span>
                                <?php endif; ?>
                            </td>
                            <td><?= status_badge($row['status']) ?></td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
