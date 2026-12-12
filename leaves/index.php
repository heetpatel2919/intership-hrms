<?php
/**
 * Leave Management Dashboard
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Leave Management';
$pageScripts = ['leaves'];
$leaveYear = leave_year_for_date(date('Y-m-d'));

// Get summary stats
$pendingCount = (int) db_select_one('SELECT COUNT(*) as c FROM leave_applications WHERE status = "pending"')['c'];
$approvedCount = (int) db_select_one('SELECT COUNT(*) as c FROM leave_applications WHERE status = "approved" AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())')['c'];
$rejectedCount = (int) db_select_one('SELECT COUNT(*) as c FROM leave_applications WHERE status = "rejected" AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())')['c'];
$totalEmployees = (int) db_select_one('SELECT COUNT(*) as c FROM employees WHERE status = "active"')['c'];

// Recent leave applications
$recentLeaves = db_select(
    'SELECT la.*, e.employee_id, e.first_name, e.last_name, e.department_id, d.name as department_name, lt.name as leave_type_name
     FROM leave_applications la
     JOIN employees e ON la.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     JOIN leave_types lt ON la.leave_type_id = lt.id
     ORDER BY la.created_at DESC
     LIMIT 10'
);

// Leave type distribution
$leaveTypeStats = db_select(
    'SELECT lt.name, COUNT(la.id) as count
     FROM leave_types lt
     LEFT JOIN leave_applications la ON lt.id = la.leave_type_id AND la.status IN ("pending", "approved")
     WHERE lt.is_active = TRUE
     GROUP BY lt.id
     ORDER BY count DESC'
);
$leaveStatusStats = db_select(
    'SELECT status, COUNT(*) AS count
     FROM leave_applications
     GROUP BY status
     ORDER BY FIELD(status, "pending", "approved", "rejected", "cancelled")'
);

// My leave balance (if HR user is also employee)
$user = current_user();
$myBalances = [];
if ($user) {
    $emp = db_select_one('SELECT id FROM employees WHERE user_id = ?', [$user['id']]);
    if ($emp) {
        $myBalances = db_select(
            'SELECT lb.*, lt.name as leave_type_name
             FROM leave_balances lb
             JOIN leave_types lt ON lb.leave_type_id = lt.id
             WHERE lb.employee_id = ? AND lb.year = ?
             ORDER BY lt.name',
            [$emp['id'], $leaveYear]
        );
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Leave Management</h1>
        <p class="text-muted mb-0">Manage leave applications, balances, and policies</p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/leaves/applications.php" class="btn btn-primary">
            <i class="bi bi-calendar-plus me-2"></i> Applications
        </a>
        <a href="<?= APP_URL ?>/leaves/balances.php" class="btn btn-outline-primary">
            <i class="bi bi-calendar-check me-2"></i> Balances
        </a>
        <a href="<?= APP_URL ?>/leaves/types.php" class="btn btn-outline-primary">
            <i class="bi bi-tags me-2"></i> Leave Types
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-warning-light me-3"><i class="bi bi-hourglass"></i></div>
                <div>
                    <div class="stat-value"><?= $pendingCount ?></div>
                    <div class="stat-label">Pending Approvals</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-success-light me-3"><i class="bi bi-check-circle"></i></div>
                <div>
                    <div class="stat-value"><?= $approvedCount ?></div>
                    <div class="stat-label">Approved This Month</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-danger-light me-3"><i class="bi bi-x-circle"></i></div>
                <div>
                    <div class="stat-value"><?= $rejectedCount ?></div>
                    <div class="stat-label">Rejected This Month</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-primary-light me-3"><i class="bi bi-people"></i></div>
                <div>
                    <div class="stat-value"><?= $totalEmployees ?></div>
                    <div class="stat-label">Active Employees</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- My Leave Balance -->
    <?php if (!empty($myBalances)): ?>
    <div class="col-xl-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-check me-2"></i>My Leave Balance (<?= $leaveYear ?>)</h5>
            </div>
            <div class="card-body">
                <?php foreach ($myBalances as $bal): 
                    $balance = $bal['allocated_days'] + $bal['carried_forward'] - $bal['used_days'];
                ?>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div>
                        <div class="fw-medium"><?= e($bal['leave_type_name']) ?></div>
                        <small class="text-muted">Allocated: <?= $bal['allocated_days'] ?> | Carried: <?= $bal['carried_forward'] ?></small>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold <?= $balance < 0 ? 'text-danger' : 'text-success' ?> fs-5"><?= $balance ?></div>
                        <small class="text-muted">Used: <?= $bal['used_days'] ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="text-center mt-3">
                    <a href="<?= APP_URL ?>/leaves/balances.php" class="btn btn-sm btn-outline-primary">View All Balances</a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Leave Type Distribution -->
    <div class="col-xl-<?= !empty($myBalances) ? '4' : '6' ?>">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Leave Types Overview</h5>
            </div>
            <div class="card-body">
                <canvas id="leaveTypeChart" height="300"></canvas>
            </div>
        </div>
    </div>
    <div class="col-xl-<?= !empty($myBalances) ? '4' : '6' ?>">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pie-chart-fill me-2"></i>Application Status Overview</h5>
            </div>
            <div class="card-body">
                <canvas id="leaveStatusChart" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Applications -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Recent Leave Applications</h5>
        <a href="<?= APP_URL ?>/leaves/applications.php" class="btn btn-sm btn-link p-0">View All</a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentLeaves)): ?>
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <h5>No Leave Applications</h5>
                <p>Applications will appear here as employees apply</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Type</th>
                            <th>Period</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Applied</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentLeaves as $leave): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm bg-primary-light">
                                        <span class="avatar-text"><?= e(strtoupper($leave['first_name'][0] . $leave['last_name'][0])) ?></span>
                                    </div>
                                    <div>
                                        <div class="fw-medium"><?= e($leave['first_name'] . ' ' . $leave['last_name']) ?></div>
                                        <small class="text-muted"><?= e($leave['employee_id']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-primary-light text-primary"><?= e($leave['leave_type_name']) ?></span></td>
                            <td><?= format_date($leave['start_date']) ?> - <?= format_date($leave['end_date']) ?></td>
                            <td><?= $leave['total_days'] ?></td>
                            <td><?= e($leave['reason']) ?></td>
                            <td><?= status_badge($leave['status']) ?></td>
                            <td><?= format_date($leave['created_at']) ?></td>
                            <td class="text-end">
                                <a href="<?= APP_URL ?>/leaves/view.php?id=<?= $leave['id'] ?>" class="btn btn-sm btn-outline-primary">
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
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('leaveTypeChart');
    if (ctx && <?= json_encode($leaveTypeStats, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>.length > 0) {
        const data = <?= json_encode($leaveTypeStats, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: data.map(d => d.name),
                datasets: [{
                    data: data.map(d => d.count),
                    backgroundColor: [
                        'rgba(37, 99, 235, 0.8)',
                        'rgba(22, 163, 74, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(220, 38, 38, 0.8)',
                        'rgba(14, 165, 233, 0.8)',
                        'rgba(168, 85, 247, 0.8)',
                    ],
                    borderWidth: 0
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
    }

    const statusCtx = document.getElementById('leaveStatusChart');
    const statusData = <?= json_encode($leaveStatusStats, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    if (statusCtx && statusData.length > 0) {
        const statusColors = {
            pending: 'rgba(245, 158, 11, 0.85)',
            approved: 'rgba(22, 163, 74, 0.85)',
            rejected: 'rgba(220, 38, 38, 0.85)',
            cancelled: 'rgba(107, 114, 128, 0.85)'
        };
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusData.map(item => item.status.charAt(0).toUpperCase() + item.status.slice(1)),
                datasets: [{
                    data: statusData.map(item => Number(item.count)),
                    backgroundColor: statusData.map(item => statusColors[item.status] || 'rgba(59, 130, 246, 0.85)'),
                    borderWidth: 0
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
    }
});
</script>
