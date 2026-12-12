<?php
/**
 * Payroll Dashboard
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();
ensure_payroll_increment_column();

$isAdmin = is_admin();
$pageTitle = 'Payroll Management';
$pageScripts = ['payroll'];

// Current month/year
$currentMonth = date('m');
$currentYear = date('Y');

// Stats
$totalEmployees = (int) db_select_one('SELECT COUNT(*) as c FROM employees WHERE status = "active"')['c'];
$payrollCount = (int) db_select_one('SELECT COUNT(*) as c FROM payroll WHERE month = ? AND year = ?', [$currentMonth, $currentYear])['c'];
$paidCount = (int) db_select_one('SELECT COUNT(*) as c FROM payroll WHERE month = ? AND year = ? AND status = "paid"', [$currentMonth, $currentYear])['c'];
$pendingCount = (int) db_select_one('SELECT COUNT(*) as c FROM payroll WHERE month = ? AND year = ? AND status = "pending"', [$currentMonth, $currentYear])['c'];
$totalNetPay = (float) db_select_one('SELECT COALESCE(SUM(net_salary), 0) as total FROM payroll WHERE month = ? AND year = ?', [$currentMonth, $currentYear])['total'];

// Employees without salary structure
$noStructureCount = (int) db_select_one(
    'SELECT COUNT(*) as c FROM employees e 
     WHERE e.status = "active" 
     AND NOT EXISTS (
         SELECT 1 FROM salary_structures ss 
         WHERE ss.employee_id = e.id AND ss.effective_from <= CURDATE()
     )')['c'];

// Recent payroll records
$recentPayroll = db_select(
    'SELECT p.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
     FROM payroll p
     JOIN employees e ON p.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     ORDER BY p.generated_at DESC
     LIMIT 10'
);

// Month/Year for filter
$month = input_int('month', $currentMonth);
$year = input_int('year', $currentYear);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Payroll Management</h1>
        <p class="text-muted mb-0">Manage salary structures, generate payroll, and process payments</p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/payroll/structure.php" class="btn btn-outline-primary">
            <i class="bi bi-sliders me-2"></i> Salary Structures
        </a>
        <a href="<?= APP_URL ?>/payroll/generate.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i> Generate Payroll
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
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
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-success-light me-3"><i class="bi bi-currency-rupee"></i></div>
                <div>
                    <div class="stat-value"><?= $payrollCount ?></div>
                    <div class="stat-label">Payroll Records (<?= date('F Y', mktime(0,0,0,$month,1,$year)) ?>)</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-info-light me-3"><i class="bi bi-check-circle"></i></div>
                <div>
                    <div class="stat-value text-success"><?= $paidCount ?></div>
                    <div class="stat-label">Paid</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-warning-light me-3"><i class="bi bi-clock"></i></div>
                <div>
                    <div class="stat-value text-warning"><?= $pendingCount ?></div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Additional Info -->
<div class="row g-4 mb-4">
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-currency-rupee me-2"></i>Total Net Pay (<?= date('F Y', mktime(0,0,0,$month,1,$year)) ?>)</h5>
            </div>
            <div class="card-body text-center">
                <div class="display-4 fw-bold text-primary"><?= format_currency($totalNetPay) ?></div>
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Attention Required</h5>
            </div>
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-6">
                        <div class="stat-value text-danger"><?= $noStructureCount ?></div>
                        <div class="stat-label">No Salary Structure</div>
                    </div>
                    <div class="col-6">
                        <div class="stat-value text-warning"><?= max(0, $totalEmployees - $payrollCount) ?></div>
                        <div class="stat-label">Not in Current Payroll</div>
                    </div>
                </div>
                <?php if ($noStructureCount > 0): ?>
                <div class="text-center mt-3">
                    <a href="<?= APP_URL ?>/payroll/structure.php" class="btn btn-sm btn-outline-primary">Assign Structures</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Payroll List -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Recent Payroll Records</h5>
        <div class="btn-group btn-group-sm">
            <a href="<?= APP_URL ?>/payroll/generate.php?month=<?= $month ?>&year=<?= $year ?>" class="btn btn-outline-primary">Generate for This Month</a>
            <a href="<?= APP_URL ?>/payroll/export.php?type=monthly&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-outline-success">
                <i class="bi bi-download me-1"></i> Export
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentPayroll)): ?>
            <div class="empty-state">
                <i class="bi bi-currency-rupee"></i>
                <h5>No Payroll Records</h5>
                <p>Generate payroll to see records here</p>
                <a href="<?= APP_URL ?>/payroll/generate.php" class="btn btn-primary mt-3">
                    <i class="bi bi-plus-circle me-2"></i> Generate Payroll
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Month/Year</th>
                            <th>Gross Salary</th>
                            <th>Increment</th>
                            <th>Deductions</th>
                            <th>Net Salary</th>
                            <th>Status</th>
                            <th>Generated</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentPayroll as $pay): 
                            $deductions = $pay['pf_deduction'] + $pay['tax_deduction'] + $pay['other_deduction'] + ($pay['attendance_deduction'] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm bg-primary-light">
                                        <span class="avatar-text"><?= e(strtoupper($pay['first_name'][0] . $pay['last_name'][0])) ?></span>
                                    </div>
                                    <div>
                                        <div class="fw-medium"><?= e($pay['first_name'] . ' ' . $pay['last_name']) ?></div>
                                        <small class="text-muted"><?= e($pay['employee_id']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($pay['department_name'] ?? '-') ?></td>
                            <td><?= date('F Y', mktime(0,0,0,$pay['month'],1,$pay['year'])) ?></td>
                            <td><?= format_currency($pay['gross_salary']) ?></td>
                            <td><?= format_currency($pay['increment_amount'] ?? 0) ?></td>
                            <td><?= format_currency($deductions) ?></td>
                            <td class="fw-bold"><?= format_currency($pay['net_salary']) ?></td>
                            <td><?= status_badge($pay['status']) ?></td>
                            <td><?= format_date($pay['generated_at']) ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= APP_URL ?>/payroll/view.php?id=<?= $pay['id'] ?>" class="btn btn-outline-secondary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= APP_URL ?>/payroll/slip.php?id=<?= $pay['id'] ?>" class="btn btn-outline-primary" title="Salary Slip" target="_blank">
                                        <i class="bi bi-file-earmark-text"></i>
                                    </a>
                                    <?php if ($pay['status'] === 'pending' && $isAdmin): ?>
                                    <form method="POST" action="<?= APP_URL ?>/payroll/payment.php" class="d-inline" onsubmit="return confirm('Mark this payroll as paid?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $pay['id'] ?>">
                                        <input type="hidden" name="action" value="mark_paid">
                                        <button type="submit" class="btn btn-outline-success" title="Mark as Paid"><i class="bi bi-check"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </div>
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
