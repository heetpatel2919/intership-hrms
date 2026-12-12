<?php
/**
 * Monthly Attendance Report
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Monthly Attendance Report';
$pageScripts = ['attendance-monthly'];

// Get month/year from query or default to current
$month = input_int('month', date('m'));
$year = input_int('year', date('Y'));

if ($month < 1 || $month > 12) $month = date('m');
if ($year < 2020 || $year > 2030) $year = date('Y');

$prevMonth = $month === 1 ? 12 : $month - 1;
$prevYear = $month === 1 ? $year - 1 : $year;
$nextMonth = $month === 12 ? 1 : $month + 1;
$nextYear = $month === 12 ? $year + 1 : $year;

$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$monthName = date('F Y', mktime(0, 0, 0, $month, 1, $year));

// Pagination
$page = max(1, input_int('page', 1));
$perPage = DEFAULT_PAGE_SIZE;
$search = trim(input('search', ''));
$departmentFilter = input_int('department', 0);
$statusFilter = input('status', '');

// Get employees with filters
$where = 'WHERE e.status = "active"';
$params = [];

if ($search) {
    $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

if ($departmentFilter) {
    $where .= ' AND e.department_id = ?';
    $params[] = $departmentFilter;
}

$employeeSql = "SELECT e.*, d.name as department_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id {$where} ORDER BY e.first_name, e.last_name";
$allEmployees = db_select($employeeSql, $params);

// Get attendance for the month
$attendanceSql = "SELECT a.* FROM attendance a JOIN employees e ON a.employee_id = e.id {$where} AND MONTH(a.attendance_date) = ? AND YEAR(a.attendance_date) = ?";
$attendanceParams = array_merge($params, [$month, $year]);
$attendanceRecords = db_select($attendanceSql, $attendanceParams);

// Create lookup: employee_id -> [date -> record]
$attendanceLookup = [];
foreach ($attendanceRecords as $att) {
    if (!isset($attendanceLookup[$att['employee_id']])) {
        $attendanceLookup[$att['employee_id']] = [];
    }
    $attendanceLookup[$att['employee_id']][$att['attendance_date']] = $att;
}

// Calculate summary for each employee
$employeeSummaries = [];
foreach ($allEmployees as $emp) {
    $empAtt = $attendanceLookup[$emp['id']] ?? [];
    $employeeAttendancePeriod = attendance_work_period_for_month($month, $year, (int) $emp['id']);
    
    $summary = [
        'employee' => $emp,
        'present' => 0,
        'late' => 0,
        'half_day' => 0,
        'absent' => 0,
        'on_leave' => 0,
        'total_days' => 0,
        'working_days' => 0,
    ];
    
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $dayOfWeek = date('N', strtotime($date));
        
        // Skip weekends
        if ($dayOfWeek >= 6) continue;

        // Public, company and manually entered holidays are not scheduled workdays.
        if (isset($employeeAttendancePeriod['holidays'][$date])) continue;

        // Match the monthly reports: future weekdays are not part of this period yet.
        if ($date > $employeeAttendancePeriod['end_date']) continue;
        
        $summary['working_days']++;
        
        $att = $empAtt[$date] ?? null;
        $onLeave = db_select_one(
            'SELECT total_days, start_date, end_date FROM leave_applications
             WHERE employee_id = ? AND status = "approved" AND ? BETWEEN start_date AND end_date
             ORDER BY id DESC LIMIT 1',
            [$emp['id'], $date]
        );

        // Approved leave takes precedence if an attendance record also exists for that date.
        if ($onLeave) {
            $leaveDays = ($onLeave['start_date'] === $onLeave['end_date'] && (float) $onLeave['total_days'] < 1)
                ? (float) $onLeave['total_days'] : 1.0;
            $summary['total_days']++;
            $summary['on_leave'] += $leaveDays;
        } elseif ($att) {
            $summary['total_days']++;
            $summary[$att['status']] = ($summary[$att['status']] ?? 0) + 1;
        } else {
            $summary['absent']++;
        }
    }
    
    // Calculate attendance percentage
    $summary['attendance_pct'] = $summary['working_days'] > 0 
        ? min(100, round((($summary['present'] + $summary['late'] + ($summary['half_day'] * 0.5) + $summary['on_leave']) / $summary['working_days']) * 100, 1))
        : 0;
    
    // Filter by status if needed
    if ($statusFilter) {
        $match = false;
        switch ($statusFilter) {
            case 'perfect': $match = $summary['attendance_pct'] === 100; break;
            case 'good': $match = $summary['attendance_pct'] >= 90 && $summary['attendance_pct'] < 100; break;
            case 'poor': $match = $summary['attendance_pct'] < 90; break;
            case 'has_late': $match = $summary['late'] > 0; break;
            case 'has_absent': $match = $summary['absent'] > 0; break;
        }
        if (!$match) continue;
    }
    
    $employeeSummaries[] = $summary;
}

// Pagination
$total = count($employeeSummaries);
$pagination = paginate($total, $page, $perPage);
$paginatedSummaries = array_slice($employeeSummaries, $pagination['offset'], $pagination['per_page']);

// Get departments for filter
$departments = db_select('SELECT id, name FROM departments ORDER BY name');

// Overall stats
$overallStats = [
    'total_employees' => count($allEmployees),
    'avg_attendance' => 0,
    'perfect_attendance' => 0,
    'total_late' => 0,
    'total_absent' => 0,
];

if (!empty($employeeSummaries)) {
    $overallStats['avg_attendance'] = round(array_sum(array_column($employeeSummaries, 'attendance_pct')) / count($employeeSummaries), 1);
    $overallStats['perfect_attendance'] = count(array_filter($employeeSummaries, fn($s) => $s['attendance_pct'] === 100));
    $overallStats['total_late'] = array_sum(array_column($employeeSummaries, 'late'));
    $overallStats['total_absent'] = array_sum(array_column($employeeSummaries, 'absent'));
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Monthly Attendance Report</h1>
        <p class="text-muted mb-0"><?= $monthName ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/attendance/monthly.php?month=<?= $prevMonth ?>&year=<?= $prevYear ?>" class="btn btn-outline-secondary">
            <i class="bi bi-chevron-left"></i>
        </a>
        <a href="<?= APP_URL ?>/attendance/monthly.php?month=<?= date('m') ?>&year=<?= date('Y') ?>" class="btn btn-outline-primary">
            Current Month
        </a>
        <a href="<?= APP_URL ?>/attendance/monthly.php?month=<?= $nextMonth ?>&year=<?= $nextYear ?>" class="btn btn-outline-secondary">
            <i class="bi bi-chevron-right"></i>
        </a>
        <a href="<?= APP_URL ?>/attendance/export.php?type=monthly&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-outline-success">
            <i class="bi bi-download me-1"></i> Export CSV
        </a>
        <a href="<?= APP_URL ?>/attendance/export.php?type=monthly_pdf&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-outline-danger">
            <i class="bi bi-file-earmark-pdf me-1"></i> Print
        </a>
    </div>
</div>

<!-- Overall Stats -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-primary-light me-3"><i class="bi bi-people"></i></div>
                <div>
                    <div class="stat-value"><?= $overallStats['total_employees'] ?></div>
                    <div class="stat-label">Total Employees</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-success-light me-3"><i class="bi bi-graph-up"></i></div>
                <div>
                    <div class="stat-value"><?= $overallStats['avg_attendance'] ?>%</div>
                    <div class="stat-label">Avg Attendance</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-info-light me-3"><i class="bi bi-award"></i></div>
                <div>
                    <div class="stat-value"><?= $overallStats['perfect_attendance'] ?></div>
                    <div class="stat-label">Perfect Attendance</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-warning-light me-3"><i class="bi bi-clock"></i></div>
                <div>
                    <div class="stat-value"><?= $overallStats['total_late'] ?></div>
                    <div class="stat-label">Total Late Days</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="month" value="<?= $month ?>">
        <input type="hidden" name="year" value="<?= $year ?>">
        <div class="col-md-4">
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
                <?php foreach ($departments as $dept): ?>
                <option value="<?= $dept['id'] ?>" <?= $departmentFilter == $dept['id'] ? 'selected' : '' ?>>
                    <?= e($dept['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label visually-hidden">Attendance Filter</label>
            <select class="form-select" name="status">
                <option value="">All</option>
                <option value="perfect" <?= $statusFilter === 'perfect' ? 'selected' : '' ?>>Perfect (100%)</option>
                <option value="good" <?= $statusFilter === 'good' ? 'selected' : '' ?>>Good (90-99%)</option>
                <option value="poor" <?= $statusFilter === 'poor' ? 'selected' : '' ?>>Needs Attention (<90%)</option>
                <option value="has_late" <?= $statusFilter === 'has_late' ? 'selected' : '' ?>>Has Late Days</option>
                <option value="has_absent" <?= $statusFilter === 'has_absent' ? 'selected' : '' ?>>Has Absent Days</option>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/attendance/monthly.php?month=<?= $month ?>&year=<?= $year ?>" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Monthly Attendance Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($paginatedSummaries)): ?>
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <h5>No Data Found</h5>
                <p><?= $search || $departmentFilter || $statusFilter ? 'Try adjusting your filters' : 'No active employees for this period' ?></p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="monthlyTable">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th class="text-center">Working Days</th>
                            <th class="text-center">Present</th>
                            <th class="text-center">Late</th>
                            <th class="text-center">Half Day</th>
                            <th class="text-center">Absent</th>
                            <th class="text-center">On Leave</th>
                            <th class="text-center">Attendance %</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($paginatedSummaries as $summary): 
                            $emp = $summary['employee'];
                            $pct = $summary['attendance_pct'];
                            $pctClass = $pct === 100 ? 'text-success' : ($pct >= 90 ? 'text-primary' : ($pct >= 75 ? 'text-warning' : 'text-danger'));
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm bg-primary-light">
                                        <span class="avatar-text"><?= e(strtoupper($emp['first_name'][0] . $emp['last_name'][0])) ?></span>
                                    </div>
                                    <div>
                                        <div class="fw-medium"><?= e($emp['first_name'] . ' ' . $emp['last_name']) ?></div>
                                        <small class="text-muted"><?= e($emp['employee_id']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($emp['department_name'] ?? '-') ?></td>
                            <td class="text-center"><?= $summary['working_days'] ?></td>
                            <td class="text-center text-success"><?= $summary['present'] ?></td>
                            <td class="text-center text-warning"><?= $summary['late'] ?></td>
                            <td class="text-center text-info"><?= $summary['half_day'] ?></td>
                            <td class="text-center text-danger"><?= $summary['absent'] ?></td>
                            <td class="text-center text-primary"><?= $summary['on_leave'] ?></td>
                            <td class="text-center">
                                <span class="fw-bold <?= $pctClass ?>"><?= $pct ?>%</span>
                            </td>
                            <td class="text-end">
                                <a href="<?= APP_URL ?>/attendance/employee.php?id=<?= $emp['id'] ?>&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i> Details
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
            <div class="card-footer">
                <?= pagination_links($pagination, APP_URL . '/attendance/monthly.php', ['month' => $month, 'year' => $year, 'search' => $search, 'department' => $departmentFilter, 'status' => $statusFilter]) ?>
                <div class="text-muted small mt-2">
                    Showing <?= $pagination['offset'] + 1 ?> to <?= min($pagination['offset'] + $pagination['per_page'], $total) ?> of <?= $total ?> employees
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
