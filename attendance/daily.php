<?php
/**
 * Daily Attendance View
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Daily Attendance';
$pageScripts = ['attendance-daily'];

// Get date from query or default to today
$date = input('date', date('Y-m-d'));
if (!validate_date($date)) {
    $date = date('Y-m-d');
}

$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));
$isToday = $date === date('Y-m-d');
$holidayNames = holiday_names_between($date, $date);
$nonWorkingLabel = attendance_non_working_label($date, $holidayNames);

// Pagination
$page = max(1, input_int('page', 1));
$perPage = DEFAULT_PAGE_SIZE;
$search = trim(input('search', ''));
$departmentFilter = input_int('department', 0);
$statusFilter = input('status', '');

// Build WHERE clause for attendance
$where = 'WHERE a.attendance_date = ?';
$params = [$date];

if ($search) {
    $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if ($departmentFilter) {
    $where .= ' AND e.department_id = ?';
    $params[] = $departmentFilter;
}

if ($statusFilter) {
    $where .= ' AND a.status = ?';
    $params[] = $statusFilter;
}

// Get all active employees for this date (including those without attendance records)
$employeeSql = "SELECT e.*, d.name as department_name
                FROM employees e
                LEFT JOIN departments d ON e.department_id = d.id
                WHERE e.status = 'active'";
$employeeParams = [];

if ($departmentFilter) {
    $employeeSql .= ' AND e.department_id = ?';
    $employeeParams[] = $departmentFilter;
}

if ($search) {
    $employeeSql .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
    $searchTerm = "%{$search}%";
    $employeeParams = array_merge($employeeParams, [$searchTerm, $searchTerm, $searchTerm]);
}

$employeeSql .= ' ORDER BY e.first_name, e.last_name';

// Get all employees (for counting)
$allEmployees = db_select($employeeSql, $employeeParams);

// Get attendance records for this date
$attendanceRecords = db_select(
    "SELECT a.*, e.id as emp_id FROM attendance a JOIN employees e ON a.employee_id = e.id {$where}",
    $params
);

// Create lookup for attendance
$attendanceLookup = [];
foreach ($attendanceRecords as $att) {
    $attendanceLookup[$att['emp_id']] = $att;
}

// Keep an open shift visible for checkout even when it crossed midnight.
$openAttendanceLookup = [];
if ($isToday) {
    $openAttendanceRecords = db_select(
        'SELECT a.*, e.id as emp_id FROM attendance a JOIN employees e ON a.employee_id = e.id
         WHERE a.check_in IS NOT NULL AND a.check_out IS NULL
           AND a.check_in >= DATE_SUB(NOW(), INTERVAL 24 HOUR)'
    );
    foreach ($openAttendanceRecords as $openAtt) {
        $openAttendanceLookup[$openAtt['emp_id']] = $openAtt;
    }
}

// Count total for pagination
$total = count($allEmployees);
$pagination = paginate($total, $page, $perPage);

// Get paginated employees
$paginatedEmployees = array_slice($allEmployees, $pagination['offset'], $pagination['per_page']);

// Get departments for filter
$departments = db_select('SELECT id, name FROM departments ORDER BY name');

// Summary stats
$stats = [
    'present' => 0,
    'late' => 0,
    'absent' => 0,
    'on_leave' => 0,
    'half_day' => 0,
    'no_record' => 0,
    'non_working' => 0,
];

foreach ($allEmployees as $emp) {
    $att = $attendanceLookup[$emp['id']] ?? null;
    if ($nonWorkingLabel !== null) {
        $stats['non_working']++;
    } elseif ($att) {
        $stats[$att['status']] = ($stats[$att['status']] ?? 0) + 1;
    } else {
        // Check if on leave
        $onLeave = db_select_one(
            'SELECT 1 FROM leave_applications 
             WHERE employee_id = ? AND status = "approved" 
             AND ? BETWEEN start_date AND end_date',
            [$emp['id'], $date]
        );
        if ($onLeave) {
            $stats['on_leave']++;
        } else {
            $stats['no_record']++;
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Daily Attendance</h1>
        <p class="text-muted mb-0"><?= format_date($date, 'l, d F Y') ?></p>
        <?php if ($nonWorkingLabel !== null): ?><span class="badge bg-secondary mt-1"><?= e($nonWorkingLabel) ?> · Non-working day</span><?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/attendance/daily.php?date=<?= $prevDate ?>" class="btn btn-outline-secondary">
            <i class="bi bi-chevron-left"></i>
        </a>
        <a href="<?= APP_URL ?>/attendance/daily.php?date=<?= date('Y-m-d') ?>" class="btn btn-outline-primary">
            Today
        </a>
        <a href="<?= APP_URL ?>/attendance/daily.php?date=<?= $nextDate ?>" class="btn btn-outline-secondary">
            <i class="bi bi-chevron-right"></i>
        </a>
        <a href="<?= APP_URL ?>/attendance/export.php?type=daily&date=<?= $date ?>" class="btn btn-outline-success">
            <i class="bi bi-download me-1"></i> Export
        </a>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-success"><?= $stats['present'] ?></div>
            <div class="stat-label">Present</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-warning"><?= $stats['late'] ?></div>
            <div class="stat-label">Late</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-info"><?= $stats['half_day'] ?></div>
            <div class="stat-label">Half Day</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-primary"><?= $stats['on_leave'] ?></div>
            <div class="stat-label">On Leave</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-danger"><?= $stats['absent'] ?></div>
            <div class="stat-label">Absent</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-secondary"><?= $stats['no_record'] ?></div>
            <div class="stat-label">No Record</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-secondary"><?= $stats['non_working'] ?></div>
            <div class="stat-label">Non-working day</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <div class="col-md-4">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search by name or ID..." value="<?= e($search) ?>">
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
            <label class="form-label visually-hidden">Status</label>
            <select class="form-select" name="status">
                <option value="">All Status</option>
                <option value="present" <?= $statusFilter === 'present' ? 'selected' : '' ?>>Present</option>
                <option value="late" <?= $statusFilter === 'late' ? 'selected' : '' ?>>Late</option>
                <option value="half_day" <?= $statusFilter === 'half_day' ? 'selected' : '' ?>>Half Day</option>
                <option value="absent" <?= $statusFilter === 'absent' ? 'selected' : '' ?>>Absent</option>
                <option value="on_leave" <?= $statusFilter === 'on_leave' ? 'selected' : '' ?>>On Leave</option>
                <option value="no_record" <?= $statusFilter === 'no_record' ? 'selected' : '' ?>>No Record</option>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/attendance/daily.php?date=<?= e($date) ?>" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Attendance Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($paginatedEmployees)): ?>
            <div class="empty-state">
                <i class="bi bi-people"></i>
                <h5>No Employees Found</h5>
                <p><?= $search || $departmentFilter ? 'Try adjusting your filters' : 'No active employees in the system' ?></p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="attendanceTable">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Hours</th>
                            <th>Status</th>
                            <th>Late By</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($paginatedEmployees as $emp): 
                            $att = $attendanceLookup[$emp['id']] ?? $openAttendanceLookup[$emp['id']] ?? null;
                            $isOnLeave = false;
                            $isNonWorking = $nonWorkingLabel !== null;
                            
                            if (!$att && !$isNonWorking) {
                                $onLeave = db_select_one(
                                    'SELECT 1 FROM leave_applications 
                                     WHERE employee_id = ? AND status = "approved" 
                                     AND ? BETWEEN start_date AND end_date',
                                    [$emp['id'], $date]
                                );
                                $isOnLeave = (bool) $onLeave;
                            }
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
                            <td>
                                <?php if ($att && $att['check_in']): ?>
                                    <?= format_time($att['check_in']) ?>
                                    <?php if ($att['attendance_date'] !== $date): ?>
                                        <small class="text-muted d-block">Open since <?= format_date($att['attendance_date']) ?></small>
                                    <?php endif; ?>
                                    <?php if ($att['status'] === 'late'): ?>
                                        <span class="badge bg-warning text-dark ms-1">Late</span>
                                    <?php endif; ?>
                                <?php elseif ($isNonWorking): ?>
                                    <span class="text-muted"><?= e($nonWorkingLabel) ?></span>
                                <?php elseif ($isOnLeave): ?>
                                    <span class="text-muted">On Leave</span>
                                <?php else: ?>
                                    <span class="text-muted">--:--</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($att && $att['check_out']): ?>
                                    <?= format_time($att['check_out']) ?>
                                <?php elseif ($att && $att['check_in'] && !$att['check_out'] && $isToday): ?>
                                    <span class="text-success">Checked In</span>
                                <?php else: ?>
                                    <span class="text-muted">--:--</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($att && $att['check_in'] && $att['check_out']): ?>
                                    <?= calculate_hours_worked($att['check_in'], $att['check_out']) ?> hrs
                                <?php else: ?>
                                    <span class="text-muted">--</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isNonWorking): ?>
                                    <span class="badge bg-secondary"><?= e($nonWorkingLabel) ?></span>
                                    <?php if ($att && $att['check_in']): ?><small class="d-block text-muted">Punch: <?= e(ucfirst(str_replace('_', ' ', $att['status']))) ?></small><?php endif; ?>
                                <?php elseif ($att): ?>
                                    <?= status_badge($att['status']) ?>
                                <?php elseif ($isOnLeave): ?>
                                    <?= status_badge('on_leave') ?>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No Record</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($att && $att['status'] === 'late' && $att['check_in']): ?>
                                    <span class="text-warning fw-medium">
                                        <?= calculate_late_minutes($att['check_in']) ?> min
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">--</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($isToday && !$isNonWorking && !$att): ?>
                                    <form action="<?= APP_URL ?>/attendance/api/checkin.php" method="POST" class="d-inline" data-employee="<?= $emp['id'] ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="employee_id" value="<?= $emp['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success" data-bs-toggle="tooltip" title="Check In">
                                            <i class="bi bi-box-arrow-in-right"></i>
                                        </button>
                                    </form>
                                <?php elseif ($isToday && $att && $att['check_in'] && !$att['check_out']): ?>
                                    <form action="<?= APP_URL ?>/attendance/api/checkout.php" method="POST" class="d-inline" data-employee="<?= $emp['id'] ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="employee_id" value="<?= $emp['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Check Out">
                                            <i class="bi bi-box-arrow-right"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <a href="<?= APP_URL ?>/attendance/view.php?id=<?= $att['id'] ?? $emp['id'] ?>&date=<?= $date ?>" class="btn btn-sm btn-outline-secondary" data-bs-toggle="tooltip" title="View/Edit">
                                    <i class="bi bi-eye"></i>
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
                <?= pagination_links($pagination, APP_URL . '/attendance/daily.php', ['date' => $date, 'search' => $search, 'department' => $departmentFilter, 'status' => $statusFilter]) ?>
                <div class="text-muted small mt-2">
                    Showing <?= $pagination['offset'] + 1 ?> to <?= min($pagination['offset'] + $pagination['per_page'], $total) ?> of <?= $total ?> employees
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Handle check-in/check-out via AJAX for daily view
document.querySelectorAll('#attendanceTable form[data-employee]').forEach(form => {
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = this.querySelector('button');
        const originalHTML = btn.innerHTML;
        const employeeId = this.dataset.employee;
        
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        
        try {
            const formData = new FormData(this);
            const response = await fetch(this.action, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            
            if (data.success) {
                showToast(data.message, 'success');
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(data.message, 'error');
                btn.disabled = false;
                btn.innerHTML = originalHTML;
            }
        } catch (error) {
            showToast('An error occurred', 'error');
            btn.disabled = false;
            btn.innerHTML = originalHTML;
        }
    });
});
</script>
