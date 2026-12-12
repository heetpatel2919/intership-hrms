<?php
/**
 * Reports Dashboard
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Reports';
$pageScripts = ['reports'];

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Reports</h1>
        <p class="text-muted mb-0">Generate and export various HR reports</p>
    </div>
</div>

<!-- Report Categories -->
<div class="row g-4 mb-4">
    <!-- Employee Reports -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-primary-light me-3">
                        <i class="bi bi-people"></i>
                    </div>
                    <h5 class="mb-0">Employee Reports</h5>
                </div>
                <p class="text-muted small mb-3">Comprehensive employee directory and details</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/reports/employees.php" class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark-text me-2"></i> Employee Directory
                    </a>
                    <a href="<?= APP_URL ?>/reports/employees.php?type=detailed" class="btn btn-outline-secondary">
                        <i class="bi bi-person-lines-fill me-2"></i> Detailed Profiles
                    </a>
                    <a href="<?= APP_URL ?>/reports/employees.php?type=contact" class="btn btn-outline-secondary">
                        <i class="bi bi-phone me-2"></i> Contact Directory
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Department Reports -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-success-light me-3">
                        <i class="bi bi-building"></i>
                    </div>
                    <h5 class="mb-0">Department Reports</h5>
                </div>
                <p class="text-muted small mb-3">Department-wise employee distribution and analysis</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/reports/departments.php" class="btn btn-outline-primary">
                        <i class="bi bi-diagram-3 me-2"></i> Department Summary
                    </a>
                    <a href="<?= APP_URL ?>/reports/departments.php?type=employees" class="btn btn-outline-secondary">
                        <i class="bi bi-people me-2"></i> Dept-wise Employees
                    </a>
                    <a href="<?= APP_URL ?>/reports/departments.php?type=budget" class="btn btn-outline-secondary">
                        <i class="bi bi-currency-rupee me-2"></i> Salary Budget
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Attendance Reports -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-warning-light me-3">
                        <i class="bi bi-clock"></i>
                    </div>
                    <h5 class="mb-0">Attendance Reports</h5>
                </div>
                <p class="text-muted small mb-3">Daily, monthly, and employee attendance reports</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/reports/attendance.php?type=daily" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-day me-2"></i> Daily Attendance
                    </a>
                    <a href="<?= APP_URL ?>/reports/attendance.php?type=monthly" class="btn btn-outline-secondary">
                        <i class="bi bi-calendar-month me-2"></i> Monthly Summary
                    </a>
                    <a href="<?= APP_URL ?>/reports/attendance.php?type=employee" class="btn btn-outline-secondary">
                        <i class="bi bi-person me-2"></i> Employee History
                    </a>
                    <a href="<?= APP_URL ?>/reports/attendance.php?type=late" class="btn btn-outline-secondary">
                        <i class="bi bi-exclamation-triangle me-2"></i> Late Comers
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Leave Reports -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-info-light me-3">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <h5 class="mb-0">Leave Reports</h5>
                </div>
                <p class="text-muted small mb-3">Leave applications, balances, and trends</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/reports/leaves.php?type=applications" class="btn btn-outline-primary">
                        <i class="bi bi-file-text me-2"></i> Leave Applications
                    </a>
                    <a href="<?= APP_URL ?>/reports/leaves.php?type=balances" class="btn btn-outline-secondary">
                        <i class="bi bi-calendar-check me-2"></i> Leave Balances
                    </a>
                    <a href="<?= APP_URL ?>/reports/leaves.php?type=trends" class="btn btn-outline-secondary">
                        <i class="bi bi-graph-up me-2"></i> Leave Trends
                    </a>
                    <a href="<?= APP_URL ?>/reports/leaves.php?type=pending" class="btn btn-outline-secondary">
                        <i class="bi bi-hourglass me-2"></i> Pending Approvals
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Payroll Reports -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-danger-light me-3">
                        <i class="bi bi-currency-rupee"></i>
                    </div>
                    <h5 class="mb-0">Payroll Reports</h5>
                </div>
                <p class="text-muted small mb-3">Payroll summaries, salary slips, and payment status</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/reports/payroll.php?type=monthly" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-month me-2"></i> Monthly Payroll
                    </a>
                    <a href="<?= APP_URL ?>/reports/payroll.php?type=salary_slips" class="btn btn-outline-secondary">
                        <i class="bi bi-file-earmark-text me-2"></i> Salary Slips
                    </a>
                    <a href="<?= APP_URL ?>/reports/payroll.php?type=payments" class="btn btn-outline-secondary">
                        <i class="bi bi-check-circle me-2"></i> Payment Status
                    </a>
                    <a href="<?= APP_URL ?>/reports/payroll.php?type=tax" class="btn btn-outline-secondary">
                        <i class="bi bi-calculator me-2"></i> Tax Summary
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Custom Reports -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-secondary-light me-3">
                        <i class="bi bi-gear"></i>
                    </div>
                    <h5 class="mb-0">Custom Reports</h5>
                </div>
                <p class="text-muted small mb-3">Build custom reports with flexible filters</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/reports/custom.php" class="btn btn-outline-primary">
                        <i class="bi bi-sliders me-2"></i> Report Builder
                    </a>
                    <a href="<?= APP_URL ?>/reports/scheduled.php" class="btn btn-outline-secondary">
                        <i class="bi bi-clock me-2"></i> Scheduled Reports
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Stats -->
<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Quick Overview</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php
                    $stats = [
                        'Total Employees' => db_select_one('SELECT COUNT(*) as c FROM employees WHERE status = "active"')['c'],
                        'Departments' => db_select_one('SELECT COUNT(*) as c FROM departments')['c'],
                        'This Month Payroll' => db_select_one('SELECT COUNT(*) as c FROM payroll WHERE month = ? AND year = ?', [date('m'), date('Y')])['c'],
                        'Pending Leaves' => db_select_one('SELECT COUNT(*) as c FROM leave_applications WHERE status = "pending"')['c'],
                        'Today Present' => db_select_one('SELECT COUNT(*) as c FROM attendance WHERE attendance_date = ? AND status IN ("present", "late")', [date('Y-m-d')])['c'],
                        'On Leave Today' => db_select_one('SELECT COUNT(*) as c FROM attendance WHERE attendance_date = ? AND status = "on_leave"', [date('Y-m-d')])['c'],
                    ];
                    
                    foreach ($stats as $label => $value):
                ?>
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="stat-card text-center">
                            <div class="stat-value"><?= $value ?></div>
                            <div class="stat-label"><?= $label ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>