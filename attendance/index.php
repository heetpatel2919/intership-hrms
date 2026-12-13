<?php
/**
 * Attendance Dashboard
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Attendance';
$pageScripts = ['attendance'];

// Get today's date
$today = date('Y-m-d');
$todayHolidayNames = holiday_names_between($today, $today);
$todayNonWorkingLabel = attendance_non_working_label($today, $todayHolidayNames);
$currentMonth = date('m');
$currentYear = date('Y');

// Today's attendance summary
$todaySummary = db_select_one(
    'SELECT 
        COUNT(*) as total_employees,
        SUM(CASE WHEN status IN ("present", "late", "half_day") THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status = "late" THEN 1 ELSE 0 END) as late,
        SUM(CASE WHEN status = "absent" THEN 1 ELSE 0 END) as absent,
        SUM(CASE WHEN status = "on_leave" THEN 1 ELSE 0 END) as on_leave
     FROM attendance 
     WHERE attendance_date = ?',
    [$today]
);

// If no records for today, get active employee count
if (!$todaySummary || $todaySummary['total_employees'] == 0) {
    $todaySummary = [
        'total_employees' => (int) db_select_one('SELECT COUNT(*) as c FROM employees WHERE status = "active"')['c'],
        'present' => 0,
        'late' => 0,
        'absent' => 0,
        'on_leave' => 0,
    ];
}

// Show self check-in/out only when this account is linked to an active employee.
$userEmployee = null;
$userAttendance = null;
$user = current_user();
if ($user) {
    $userEmployee = db_select_one('SELECT id FROM employees WHERE user_id = ? AND status = "active"', [$user['id']]);
    if ($userEmployee) {
        $userAttendance = db_select_one('SELECT * FROM attendance WHERE employee_id = ? AND attendance_date = ?', [$userEmployee['id'], $today]);
        if (!$userAttendance) {
            $userAttendance = db_select_one(
                'SELECT * FROM attendance
                 WHERE employee_id = ? AND check_in IS NOT NULL AND check_out IS NULL
                   AND check_in >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                 ORDER BY check_in DESC LIMIT 1',
                [$userEmployee['id']]
            );
        }
    }
}

// Monthly attendance stats
$monthlyStats = db_select_one(
    'SELECT 
        COUNT(DISTINCT employee_id) as employees_tracked,
        SUM(CASE WHEN status IN ("present", "late", "half_day") THEN 1 ELSE 0 END) as total_present,
        SUM(CASE WHEN status = "late" THEN 1 ELSE 0 END) as total_late,
        SUM(CASE WHEN status = "absent" THEN 1 ELSE 0 END) as total_absent,
        SUM(CASE WHEN status = "on_leave" THEN 1 ELSE 0 END) as total_on_leave
     FROM attendance 
     WHERE MONTH(attendance_date) = ? AND YEAR(attendance_date) = ?',
    [$currentMonth, $currentYear]
);

// Recent attendance records (last 7 days)
$recentAttendance = db_select(
    'SELECT a.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
     FROM attendance a
     JOIN employees e ON a.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     WHERE a.attendance_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
     ORDER BY a.attendance_date DESC, a.check_in ASC
     LIMIT 20',
    []
);

// Departments for filter
$departments = db_select('SELECT id, name FROM departments ORDER BY name');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Attendance Management</h1>
        <p class="text-muted mb-0">Track employee attendance and manage check-in/out</p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/attendance/daily.php" class="btn btn-outline-primary">
            <i class="bi bi-calendar-day me-2"></i> Daily View
        </a>
        <a href="<?= APP_URL ?>/attendance/monthly.php" class="btn btn-outline-primary">
            <i class="bi bi-calendar-month me-2"></i> Monthly Report
        </a>
        <a href="<?= APP_URL ?>/attendance/monthly.php" class="btn btn-primary">
            <i class="bi bi-person-plus me-2"></i> Employee Attendance
        </a>
    </div>
</div>

<!-- Quick Stats -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-success-light me-3">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div>
                    <div class="stat-value"><?= $todaySummary['present'] ?? 0 ?></div>
                    <div class="stat-label">Present Today</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-warning-light me-3">
                    <i class="bi bi-clock"></i>
                </div>
                <div>
                    <div class="stat-value"><?= $todaySummary['late'] ?? 0 ?></div>
                    <div class="stat-label">Late Today</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-danger-light me-3">
                    <i class="bi bi-x-circle"></i>
                </div>
                <div>
                    <div class="stat-value"><?= $todaySummary['absent'] ?? 0 ?></div>
                    <div class="stat-label">Absent Today</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-primary-light me-3">
                    <i class="bi bi-calendar-check"></i>
                </div>
                <div>
                    <div class="stat-value"><?= $todaySummary['on_leave'] ?? 0 ?></div>
                    <div class="stat-label">On Leave Today</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Self check-in/out is available only for accounts linked to an employee record. -->
    <?php if ($userEmployee): ?>
    <div class="col-xl-4 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-person-badge me-2"></i>My Attendance Today</h5>
                <span class="badge <?= $todayNonWorkingLabel !== null ? 'bg-secondary' : 'bg-primary' ?>"><?= e($todayNonWorkingLabel ?? format_date($userAttendance['attendance_date'] ?? $today, 'd M, l')) ?></span>
            </div>
            <div class="card-body">
                <?php if ($userAttendance): ?>
                    <div class="text-center mb-3">
                        <div class="display-4 fw-bold text-<?= in_array($userAttendance['status'], ['present', 'late']) ? 'success' : ($userAttendance['status'] === 'on_leave' ? 'primary' : 'danger') ?>">
                            <?= ucfirst(str_replace('_', ' ', $userAttendance['status'])) ?>
                        </div>
                    </div>
                    <div class="row g-3 text-center">
                        <div class="col-6">
                            <div class="fw-medium"><?= $userAttendance['check_in'] ? format_time($userAttendance['check_in']) : '--:--' ?></div>
                            <small class="text-muted">Check In</small>
                        </div>
                        <div class="col-6">
                            <div class="fw-medium"><?= $userAttendance['check_out'] ? format_time($userAttendance['check_out']) : '--:--' ?></div>
                            <small class="text-muted">Check Out</small>
                        </div>
                        <?php if ($userAttendance['check_in'] && $userAttendance['check_out']): ?>
                        <div class="col-12">
                            <div class="fw-medium"><?= calculate_hours_worked($userAttendance['check_in'], $userAttendance['check_out']) ?> hrs</div>
                            <small class="text-muted">Hours Worked</small>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php if ($userAttendance['check_in'] && !$userAttendance['check_out']): ?>
                    <div class="mt-3">
                        <form action="<?= APP_URL ?>/attendance/api/checkout.php" method="POST" id="myCheckoutForm">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger w-100" id="myCheckoutBtn">
                                <i class="bi bi-box-arrow-right me-2"></i> Check Out
                            </button>
                        </form>
                    </div>
                    <?php elseif (!$userAttendance['check_in'] && $todayNonWorkingLabel === null): ?>
                    <div class="mt-3">
                        <form action="<?= APP_URL ?>/attendance/api/checkin.php" method="POST" id="myCheckinForm">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-success w-100" id="myCheckinBtn">
                                <i class="bi bi-box-arrow-in-right me-2"></i> Check In
                            </button>
                        </form>
                    </div>
                    <?php else: ?>
                    <div class="mt-3 text-center text-muted">
                        <small><?= $todayNonWorkingLabel !== null ? e($todayNonWorkingLabel . ' is a non-working day') : 'Attendance completed for today' ?></small>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-clock text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-2"><?= $todayNonWorkingLabel !== null ? e($todayNonWorkingLabel) : 'Not Checked In' ?></h5>
                        <?php if ($todayNonWorkingLabel === null): ?><p class="text-muted small">Click below to start your day</p>
                        <form action="<?= APP_URL ?>/attendance/api/checkin.php" method="POST" id="myCheckinForm">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-success" id="myCheckinBtn">
                                <i class="bi bi-box-arrow-in-right me-2"></i> Check In
                            </button>
                        </form>
                        <?php else: ?><p class="text-muted small">Non-working day. Check-in is unavailable.</p><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Monthly Summary -->
    <div class="col-xl-<?= $userEmployee ? '8' : '12' ?>">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-calendar-month me-2"></i>Monthly Summary (<?= date('F Y') ?>)</h5>
                <a href="<?= APP_URL ?>/attendance/monthly.php" class="btn btn-sm btn-link p-0">View Detailed Report</a>
            </div>
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-md-3">
                        <div class="stat-value"><?= $monthlyStats['employees_tracked'] ?? 0 ?></div>
                        <div class="stat-label">Employees Tracked</div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-value text-success"><?= $monthlyStats['total_present'] ?? 0 ?></div>
                        <div class="stat-label">Total Present</div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-value text-warning"><?= $monthlyStats['total_late'] ?? 0 ?></div>
                        <div class="stat-label">Total Late</div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-value text-danger"><?= $monthlyStats['total_absent'] ?? 0 ?></div>
                        <div class="stat-label">Total Absent</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Attendance Records -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-list-check me-2"></i>Recent Attendance Records (Last 7 Days)</h5>
        <div class="btn-group btn-group-sm">
            <a href="<?= APP_URL ?>/attendance/daily.php?date=<?= $today ?>" class="btn btn-outline-primary">Full List</a>
            <a href="<?= APP_URL ?>/attendance/export.php?type=daily&date=<?= $today ?>" class="btn btn-outline-secondary">
                <i class="bi bi-download me-1"></i> Export
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentAttendance)): ?>
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <h5>No Recent Attendance Records</h5>
                <p>Records from the last 7 days will appear here</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Date</th>
                            <th>Department</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Hours</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAttendance as $att): ?>
                        <?php
                            $displayStatus = get_attendance_status_for_times($att['check_in'], $att['check_out'], $att['status']);
                            $rowHolidayNames = holiday_names_between($att['attendance_date'], $att['attendance_date'], (int) $att['employee_id']);
                            $nonWorkingLabel = attendance_non_working_label($att['attendance_date'], $rowHolidayNames);
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm bg-primary-light">
                                        <span class="avatar-text"><?= e(strtoupper($att['first_name'][0] . $att['last_name'][0])) ?></span>
                                    </div>
                                    <div>
                                        <div class="fw-medium"><?= e($att['first_name'] . ' ' . $att['last_name']) ?></div>
                                        <small class="text-muted"><?= e($att['employee_id']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap"><?= e(format_date($att['attendance_date'], 'd M Y')) ?></td>
                            <td><?= e($att['department_name'] ?? '-') ?></td>
                            <td><?= $att['check_in'] ? format_time($att['check_in']) : '<span class="text-muted">--:--</span>' ?></td>
                            <td><?= $att['check_out'] ? format_time($att['check_out']) : '<span class="text-muted">--:--</span>' ?></td>
                            <td>
                                <?php if ($att['check_in'] && $att['check_out']): ?>
                                    <span class="fw-medium"><?= calculate_hours_worked($att['check_in'], $att['check_out']) ?> hrs</span>
                                <?php else: ?>
                                    <span class="text-muted">--</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($nonWorkingLabel !== null): ?>
                                    <span class="badge bg-secondary"><?= e($nonWorkingLabel) ?></span>
                                <?php else: ?>
                                    <?= status_badge($displayStatus) ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= APP_URL ?>/attendance/view.php?id=<?= $att['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Handle my check-in/check-out via AJAX
document.getElementById('myCheckinForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('myCheckinBtn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Checking in...';
    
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
            showToast(data.message || 'Checked in successfully', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.message || 'Check-in failed', 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (error) {
        showToast('An error occurred', 'error');
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
});

document.getElementById('myCheckoutForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('myCheckoutBtn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Checking out...';
    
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
            showToast(data.message || 'Checked out successfully', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.message || 'Check-out failed', 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (error) {
        showToast('An error occurred', 'error');
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
});
</script>
