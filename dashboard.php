<?php
/**
 * Dashboard
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
require_hr();

$user = current_user();
$pageTitle = 'Dashboard';

// Get dashboard statistics
$totalEmployees = (int) db_select_one('SELECT COUNT(*) as total FROM employees WHERE status = "active"')['total'];
$totalDepartments = (int) db_select_one('SELECT COUNT(*) as total FROM departments')['total'];
$totalDesignations = (int) db_select_one('SELECT COUNT(*) as total FROM designations')['total'];

// Today's attendance
$today = date('Y-m-d');
$todayAttendance = db_select_one(
    'SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status IN ("present", "late", "half_day") THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status = "late" THEN 1 ELSE 0 END) as late,
        SUM(CASE WHEN status = "absent" THEN 1 ELSE 0 END) as absent,
        SUM(CASE WHEN status = "on_leave" THEN 1 ELSE 0 END) as on_leave
     FROM attendance 
     WHERE attendance_date = ?',
    [$today]
);

// Pending leave requests
$pendingLeaves = (int) db_select_one(
    'SELECT COUNT(*) as total FROM leave_applications WHERE status = "pending"'
)['total'];

// Monthly payroll summary
$currentMonth = date('m');
$currentYear = date('Y');
$payrollSummary = db_select_one(
    'SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = "paid" THEN 1 ELSE 0 END) as paid,
        SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending,
        SUM(net_salary) as total_net
     FROM payroll 
     WHERE month = ? AND year = ?',
    [$currentMonth, $currentYear]
);

// Recent activities
$recentActivities = db_select(
    'SELECT al.*, u.username 
     FROM activity_logs al 
     LEFT JOIN users u ON al.user_id = u.id 
     ORDER BY al.created_at DESC 
     LIMIT 10'
);

// Attendance trend (last 7 days)
$attendanceTrend = [];
$halfDayThreshold = (float) get_app_setting('attendance_half_day_threshold', '4');
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $dayIsWorking = attendance_is_scheduled_working_day($date, holiday_names_between($date, $date));
    $dayData = $dayIsWorking ? db_select_one(
        'SELECT 
            SUM(CASE
                WHEN status IN ("present", "late") THEN 1
                WHEN status = "half_day" AND check_in IS NOT NULL AND check_out > check_in
                     AND TIMESTAMPDIFF(SECOND, check_in, check_out) / 3600 <= ? THEN 0.5
                WHEN status = "half_day" AND check_in IS NOT NULL THEN 1
                ELSE 0 END) as present
         FROM attendance 
         WHERE attendance_date = ?',
        [$halfDayThreshold, $date]
    ) : null;
    $attendanceTrend[] = [
        'date' => $date,
        'label' => date('d M', strtotime($date)) . ' ' . date('D', strtotime($date)),
        'present' => $dayIsWorking ? round((float) ($dayData['present'] ?? 0), 1) : 0,
        'total' => $dayIsWorking ? $totalEmployees : 0,
    ];
}

// Department distribution
$deptDistribution = db_select(
    'SELECT d.name, COUNT(e.id) as count 
     FROM departments d 
     LEFT JOIN employees e ON d.id = e.department_id AND e.status = "active" 
     GROUP BY d.id 
     ORDER BY count DESC'
);

// Leave status distribution
$leaveStatus = db_select(
    'SELECT status, COUNT(*) as count 
     FROM leave_applications 
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     GROUP BY status'
);

// Upcoming birthdays (next 7 days)
$upcomingBirthdays = db_select(
    'SELECT id, employee_id, first_name, last_name, date_of_birth, department_id
     FROM employees 
     WHERE status = "active" 
     AND DATE_FORMAT(date_of_birth, "%m-%d") BETWEEN DATE_FORMAT(CURDATE(), "%m-%d") AND DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 7 DAY), "%m-%d")
     ORDER BY DATE_FORMAT(date_of_birth, "%m-%d")'
);

$pageScripts = ['dashboard'];

include __DIR__ . '/includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-primary-light me-3">
                    <i class="bi bi-people"></i>
                </div>
                <div>
                    <div class="stat-value"><?= $totalEmployees ?></div>
                    <div class="stat-label">Total Employees</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-success-light me-3">
                    <i class="bi bi-building"></i>
                </div>
                <div>
                    <div class="stat-value"><?= $totalDepartments ?></div>
                    <div class="stat-label">Departments</div>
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
                    <div class="stat-value"><?= $todayAttendance['present'] ?? 0 ?></div>
                    <div class="stat-label">Present Today</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-info-light me-3">
                    <i class="bi bi-calendar-check"></i>
                </div>
                <div>
                    <div class="stat-value"><?= $pendingLeaves ?></div>
                    <div class="stat-label">Pending Leaves</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <!-- Attendance Trend -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Attendance Trend (Last 7 Days)</h5>
                <span class="text-muted small"><?= format_date(date('Y-m-d', strtotime('-6 days'))) ?> - <?= format_date(date('Y-m-d')) ?></span>
            </div>
            <div class="card-body">
                <canvas id="attendanceChart" height="300"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Department Distribution -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Department Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="deptChart" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Second Row -->
<div class="row g-4 mb-4">
    <!-- Leave Status -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Leave Status (30 Days)</h5>
            </div>
            <div class="card-body">
                <canvas id="leaveChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Today's Attendance Summary</h5>
            </div>
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-6">
                        <div class="stat-value text-success"><?= $todayAttendance['present'] ?? 0 ?></div>
                        <div class="stat-label">Present</div>
                    </div>
                    <div class="col-6">
                        <div class="stat-value text-warning"><?= $todayAttendance['late'] ?? 0 ?></div>
                        <div class="stat-label">Late</div>
                    </div>
                    <div class="col-6">
                        <div class="stat-value text-danger"><?= $todayAttendance['absent'] ?? 0 ?></div>
                        <div class="stat-label">Absent</div>
                    </div>
                    <div class="col-6">
                        <div class="stat-value text-primary"><?= $todayAttendance['on_leave'] ?? 0 ?></div>
                        <div class="stat-label">On Leave</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Payroll Summary -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Payroll Summary (<?= date('F Y') ?>)</h5>
            </div>
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-6">
                        <div class="stat-value"><?= $payrollSummary['total'] ?? 0 ?></div>
                        <div class="stat-label">Total Records</div>
                    </div>
                    <div class="col-6">
                        <div class="stat-value text-success"><?= $payrollSummary['paid'] ?? 0 ?></div>
                        <div class="stat-label">Paid</div>
                    </div>
                    <div class="col-6">
                        <div class="stat-value text-warning"><?= $payrollSummary['pending'] ?? 0 ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="col-6">
                        <div class="stat-value"><?= format_currency($payrollSummary['total_net'] ?? 0) ?></div>
                        <div class="stat-label">Total Net Pay</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Third Row: Recent Activities & Upcoming Birthdays -->
<div class="row g-4">
    <!-- Recent Activities -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Activities</h5>
                <a href="<?= APP_URL ?>/settings/activity-logs.php" class="btn btn-sm btn-link p-0">View All</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentActivities)): ?>
                    <div class="empty-state">
                        <i class="bi bi-clock-history"></i>
                        <h5>No Recent Activities</h5>
                        <p>Activities will appear here as users perform actions</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Description</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentActivities as $activity): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar avatar-sm bg-primary-light">
                                                <span class="avatar-text"><?= e(strtoupper($activity['username'][0] ?? 'U')) ?></span>
                                            </div>
                                            <span><?= e($activity['username'] ?? 'System') ?></span>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-primary-light text-primary"><?= e($activity['action']) ?></span></td>
                                    <td><?= e($activity['description']) ?></td>
                                    <td class="text-muted small"><?= format_datetime($activity['created_at']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Upcoming Birthdays & Quick Actions -->
    <div class="col-xl-4">
        <!-- Upcoming Birthdays -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-gift me-2 text-danger"></i>Upcoming Birthdays</h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($upcomingBirthdays)): ?>
                    <div class="empty-state py-4">
                        <i class="bi bi-calendar-event"></i>
                        <h5>No Birthdays This Week</h5>
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($upcomingBirthdays as $emp): 
                            $dob = new DateTime($emp['date_of_birth']);
                            $dob->setDate(date('Y'), $dob->format('m'), $dob->format('d'));
                            $daysDiff = (int) $dob->diff(new DateTime())->format('%a');
                        ?>
                        <li class="list-group-item px-3">
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar avatar-sm bg-warning-light">
                                    <span class="avatar-text text-warning"><?= e(strtoupper($emp['first_name'][0])) ?></span>
                                </div>
                                <div>
                                    <div class="fw-medium"><?= e($emp['first_name'] . ' ' . $emp['last_name']) ?></div>
                                    <small class="text-muted"><?= e($emp['employee_id']) ?></small>
                                </div>
                                <span class="badge bg-danger ms-auto"><?= $daysDiff === 0 ? 'Today' : "In {$daysDiff} day(s)" ?></span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/employees/add.php" class="btn btn-primary">
                        <i class="bi bi-person-plus me-2"></i> Add Employee
                    </a>
                    <a href="<?= APP_URL ?>/departments/add.php" class="btn btn-outline-primary">
                        <i class="bi bi-building-add me-2"></i> Add Department
                    </a>
                    <a href="<?= APP_URL ?>/designations/add.php" class="btn btn-outline-primary">
                        <i class="bi bi-briefcase-plus me-2"></i> Add Designation
                    </a>
                    <a href="<?= APP_URL ?>/leaves/applications.php" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-plus me-2"></i> View Leave Applications
                    </a>
                    <a href="<?= APP_URL ?>/payroll/generate.php" class="btn btn-outline-primary">
                        <i class="bi bi-currency-rupee me-2"></i> Generate Payroll
                    </a>
                    <a href="<?= APP_URL ?>/reports/" class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark-text me-2"></i> Generate Reports
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Attendance Trend Chart
    const attendanceCtx = document.getElementById('attendanceChart');
    if (attendanceCtx) {
        const labels = <?= json_encode(array_column($attendanceTrend, 'label'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const presentData = <?= json_encode(array_column($attendanceTrend, 'present'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const totalData = <?= json_encode(array_column($attendanceTrend, 'total'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        
        new Chart(attendanceCtx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Present (full-day equivalent)',
                        data: presentData,
                        backgroundColor: 'rgba(22, 163, 74, 0.8)',
                        borderColor: 'rgba(22, 163, 74, 1)',
                        borderWidth: 1,
                        borderRadius: 6
                    },
                    {
                        label: 'Active Employees',
                        data: totalData,
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        borderColor: 'rgba(99, 102, 241, 1)',
                        borderWidth: 1,
                        borderRadius: 6,
                        type: 'line',
                        fill: false,
                        tension: 0.3,
                        pointBackgroundColor: 'rgba(99, 102, 241, 1)',
                        pointRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
    
    // Department Distribution Chart
    const deptCtx = document.getElementById('deptChart');
    if (deptCtx && <?= json_encode($deptDistribution, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>.length > 0) {
        const deptData = <?= json_encode($deptDistribution, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        new Chart(deptCtx, {
            type: 'doughnut',
            data: {
                labels: deptData.map(d => d.name),
                datasets: [{
                    data: deptData.map(d => d.count),
                    backgroundColor: [
                        'rgba(37, 99, 235, 0.8)',
                        'rgba(22, 163, 74, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(220, 38, 38, 0.8)',
                        'rgba(14, 165, 233, 0.8)',
                        'rgba(168, 85, 247, 0.8)',
                        'rgba(236, 72, 153, 0.8)',
                    ],
                    borderWidth: 0,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 15, usePointStyle: true } }
                },
                cutout: '60%'
            }
        });
    } else if (deptCtx) {
        deptCtx.parentElement.innerHTML = '<div class="empty-state py-5"><i class="bi bi-building"></i><h5>No Departments</h5><p>Add departments to see distribution</p></div>';
    }
    
    // Leave Status Chart
    const leaveCtx = document.getElementById('leaveChart');
    if (leaveCtx && <?= json_encode($leaveStatus, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>.length > 0) {
        const leaveData = <?= json_encode($leaveStatus, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const statusColors = {
            pending: 'rgba(245, 158, 11, 0.8)',
            approved: 'rgba(22, 163, 74, 0.8)',
            rejected: 'rgba(220, 38, 38, 0.8)',
            cancelled: 'rgba(100, 116, 139, 0.8)'
        };
        new Chart(leaveCtx, {
            type: 'pie',
            data: {
                labels: leaveData.map(d => d.status.charAt(0).toUpperCase() + d.status.slice(1)),
                datasets: [{
                    data: leaveData.map(d => d.count),
                    backgroundColor: leaveData.map(d => statusColors[d.status] || 'rgba(100, 116, 139, 0.8)'),
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 15, usePointStyle: true } }
                }
            }
        });
    } else if (leaveCtx) {
        leaveCtx.parentElement.innerHTML = '<div class="empty-state py-5"><i class="bi bi-calendar-check"></i><h5>No Leave Data</h5><p>Leave applications will appear here</p></div>';
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
