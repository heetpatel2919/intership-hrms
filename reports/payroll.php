<?php
/**
 * Payroll Reports
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();
ensure_payroll_increment_column();

$pageTitle = 'Payroll Reports';
$pageScripts = ['reports-payroll'];

$type = input('type', 'monthly'); // monthly, salary_slips, payments, tax
$month = input_int('month', date('m'));
$year = input_int('year', date('Y'));
$departmentFilter = input_int('department', 0);
$statusFilter = input('status', '');

if ($month < 1 || $month > 12) $month = date('m');
if ($year < 2020 || $year > 2030) $year = date('Y');

$departments = db_select('SELECT id, name FROM departments ORDER BY name');

$data = [];

if ($type === 'monthly') {
    // Monthly payroll summary
    $where = 'WHERE p.month = ? AND p.year = ?';
    $params = [$month, $year];
    
    if ($statusFilter) {
        $where .= ' AND p.status = ?';
        $params[] = $statusFilter;
    }
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    
    $data = db_select(
        "SELECT p.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
         FROM payroll p
         JOIN employees e ON p.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         {$where}
         ORDER BY e.first_name",
        $params
    );
    
} elseif ($type === 'salary_slips') {
    // Salary slips for printing
    $where = 'WHERE p.month = ? AND p.year = ?';
    $params = [$month, $year];
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    
    $data = db_select(
        "SELECT p.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
         FROM payroll p
         JOIN employees e ON p.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         {$where}
         ORDER BY e.first_name",
        $params
    );
    
} elseif ($type === 'payments') {
    // Payment status report
    $where = 'WHERE 1=1';
    $params = [];
    
    if ($statusFilter) {
        $where .= ' AND p.status = ?';
        $params[] = $statusFilter;
    }
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    if ($month && $year) {
        $where .= ' AND p.month = ? AND p.year = ?';
        $params = array_merge($params, [$month, $year]);
    }
    
    $data = db_select(
        "SELECT p.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
         FROM payroll p
         JOIN employees e ON p.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         {$where}
         ORDER BY p.status, e.first_name",
        $params
    );
    
} elseif ($type === 'tax') {
    // Tax summary report
    $where = 'WHERE p.month = ? AND p.year = ?';
    $params = [$month, $year];
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    
    $data = db_select(
        "SELECT p.*, e.employee_id, e.first_name, e.last_name, d.name as department_name,
                (p.tax_deduction * 12) as annual_tax,
                (p.gross_salary * 12) as annual_gross
         FROM payroll p
         JOIN employees e ON p.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         {$where}
         ORDER BY e.first_name",
        $params
    );
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Payroll Reports</h1>
        <p class="text-muted mb-0">Payroll summaries, salary slips, and tax reports</p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/reports/payroll.php?type=monthly" class="btn <?= $type === 'monthly' ? 'btn-primary' : 'btn-outline-secondary' ?>">Monthly</a>
        <a href="<?= APP_URL ?>/reports/payroll.php?type=salary_slips" class="btn <?= $type === 'salary_slips' ? 'btn-primary' : 'btn-outline-secondary' ?>">Salary Slips</a>
        <a href="<?= APP_URL ?>/reports/payroll.php?type=payments" class="btn <?= $type === 'payments' ? 'btn-primary' : 'btn-outline-secondary' ?>">Payments</a>
        <a href="<?= APP_URL ?>/reports/payroll.php?type=tax" class="btn <?= $type === 'tax' ? 'btn-primary' : 'btn-outline-secondary' ?>">Tax Summary</a>
        <a href="<?= APP_URL ?>/reports/export.php?type=payroll&type2=<?= $type ?>&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-success">Export</a>
    </div>
</div>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="type" value="<?= e($type) ?>">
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
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
                <option value="on_hold" <?= $statusFilter === 'on_hold' ? 'selected' : '' ?>>On Hold</option>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/reports/payroll.php?type=<?= $type ?>" class="btn btn-outline-secondary">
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
                'monthly' => 'Monthly Payroll - ' . date('F Y', mktime(0,0,0,$month,1,$year)),
                'salary_slips' => 'Salary Slips - ' . date('F Y', mktime(0,0,0,$month,1,$year)),
                'payments' => 'Payment Status Report',
                'tax' => 'Tax Summary - ' . date('F Y', mktime(0,0,0,$month,1,$year))
            ];
            echo $typeLabels[$type] ?? 'Payroll Report';
            ?>
        </h5>
        <div class="text-muted small">Generated on <?= date('d M Y, h:i A') ?></div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($data)): ?>
            <div class="empty-state">
                <i class="bi bi-currency-rupee"></i>
                <h5>No Payroll Records</h5>
                <p>No records found for the selected criteria</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <?php if ($type === 'monthly' || $type === 'salary_slips'): ?>
                            <th>Employee</th>
                            <th>Department</th>
                            <th class="text-end">Basic</th>
                            <th class="text-end">Allowances</th>
                            <th class="text-end">Increment</th>
                            <th class="text-end">Gross</th>
                            <th class="text-end">Deductions</th>
                            <th class="text-end">Net</th>
                            <th>Status</th>
                            <?php if ($type === 'salary_slips'): ?>
                            <th class="text-end">Actions</th>
                            <?php endif; ?>
                            <?php elseif ($type === 'payments'): ?>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Month/Year</th>
                            <th class="text-end">Net Salary</th>
                            <th>Status</th>
                            <th>Generated</th>
                            <th>Paid On</th>
                            <?php elseif ($type === 'tax'): ?>
                            <th>Employee</th>
                            <th>Department</th>
                            <th class="text-end">Monthly Gross</th>
                            <th class="text-end">Monthly Tax</th>
                            <th class="text-end">Annual Gross</th>
                            <th class="text-end">Annual Tax</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $totals = ['basic' => 0, 'allowances' => 0, 'increment' => 0, 'gross' => 0, 'deductions' => 0, 'net' => 0, 'tax' => 0, 'annual_gross' => 0, 'annual_tax' => 0];
                        foreach ($data as $row): 
                            $allowances = $row['hra'] + $row['transport_allowance'] + $row['medical_allowance'] + $row['other_allowance'];
                            $increment = (float) ($row['increment_amount'] ?? 0);
                            $deductions = $row['pf_deduction'] + $row['tax_deduction'] + $row['other_deduction'] + (float) ($row['attendance_deduction'] ?? 0);
                            
                            $totals['basic'] += $row['basic_salary'];
                            $totals['allowances'] += $allowances;
                            $totals['increment'] += $increment;
                            $totals['gross'] += $row['gross_salary'];
                            $totals['deductions'] += $deductions;
                            $totals['net'] += $row['net_salary'];
                            $totals['tax'] += $row['tax_deduction'];
                            $totals['annual_gross'] += $row['gross_salary'] * 12;
                            $totals['annual_tax'] += $row['tax_deduction'] * 12;
                        ?>
                        <tr>
                            <?php if ($type === 'monthly' || $type === 'salary_slips'): ?>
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
                            <td class="text-end"><?= format_currency($row['basic_salary']) ?></td>
                            <td class="text-end"><?= format_currency($allowances) ?></td>
                            <td class="text-end"><?= format_currency($increment) ?></td>
                            <td class="text-end fw-bold"><?= format_currency($row['gross_salary']) ?></td>
                            <td class="text-end text-danger"><?= format_currency($deductions) ?></td>
                            <td class="text-end fw-bold text-success"><?= format_currency($row['net_salary']) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <?php if ($type === 'salary_slips'): ?>
                            <td class="text-end">
                                <a href="<?= APP_URL ?>/payroll/slip.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                    <i class="bi bi-file-earmark-text"></i> Slip
                                </a>
                            </td>
                            <?php endif; ?>
                            <?php elseif ($type === 'payments'): ?>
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
                            <td><?= date('F Y', mktime(0,0,0,$row['month'],1,$row['year'])) ?></td>
                            <td class="text-end fw-bold"><?= format_currency($row['net_salary']) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td><?= format_date($row['generated_at']) ?></td>
                            <td><?= $row['paid_at'] ? format_date($row['paid_at']) : '<span class="text-muted">-</span>' ?></td>
                            <?php elseif ($type === 'tax'): ?>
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
                            <td class="text-end"><?= format_currency($row['gross_salary']) ?></td>
                            <td class="text-end text-danger"><?= format_currency($row['tax_deduction']) ?></td>
                            <td class="text-end"><?= format_currency($row['annual_gross']) ?></td>
                            <td class="text-end text-danger"><?= format_currency($row['annual_tax']) ?></td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                        
                        <!-- Totals Row -->
                        <?php if ($type !== 'payments'): ?>
                        <tr class="fw-bold bg-light">
                            <td colspan="<?= $type === 'tax' ? 2 : 3 ?>">TOTAL</td>
                            <?php if ($type === 'tax'): ?>
                            <td class="text-end"><?= format_currency($totals['annual_gross'] / 12) ?></td>
                            <td class="text-end text-danger"><?= format_currency($totals['tax']) ?></td>
                            <td class="text-end"><?= format_currency($totals['annual_gross']) ?></td>
                            <td class="text-end text-danger"><?= format_currency($totals['annual_tax']) ?></td>
                            <?php else: ?>
                            <td class="text-end"><?= format_currency($totals['basic']) ?></td>
                            <td class="text-end"><?= format_currency($totals['allowances']) ?></td>
                            <td class="text-end"><?= format_currency($totals['increment']) ?></td>
                            <td class="text-end"><?= format_currency($totals['gross']) ?></td>
                            <td class="text-end text-danger"><?= format_currency($totals['deductions']) ?></td>
                            <td class="text-end text-success"><?= format_currency($totals['net']) ?></td>
                            <td></td>
                            <?php endif; ?>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
