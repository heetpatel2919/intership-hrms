<?php
/**
 * Department Reports
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Department Reports';
$pageScripts = ['reports-departments'];

$type = input('type', 'summary'); // summary, employees, budget
if (!in_array($type, ['summary', 'employees', 'budget'], true)) {
    $type = 'summary';
}
$search = trim(input('search', ''));

// Build query based on type
if ($type === 'employees') {
    // Department-wise employee list
    $where = 'WHERE 1=1';
    $params = [];
    
    if ($search) {
        $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ? OR d.name LIKE ?)';
        $searchTerm = "%{$search}%";
        $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
    }
    
    $data = db_select(
        "SELECT d.name as department_name, d.description as dept_description,
                e.employee_id, e.first_name, e.last_name, e.email, e.phone,
                dg.name as designation_name, e.date_of_joining, e.status
         FROM departments d
         LEFT JOIN employees e ON d.id = e.department_id AND e.status = 'active'
         LEFT JOIN designations dg ON e.designation_id = dg.id
         {$where}
         ORDER BY d.name, e.first_name",
        $params
    );
    
    // Group by department
    $grouped = [];
    foreach ($data as $row) {
        $dept = $row['department_name'] ?? 'Unassigned';
        if (!isset($grouped[$dept])) {
            $grouped[$dept] = [
                'description' => $row['dept_description'],
                'employees' => []
            ];
        }
        if ($row['employee_id']) {
            $grouped[$dept]['employees'][] = $row;
        }
    }
    
} elseif ($type === 'budget') {
    // Department salary budget
    $data = db_select(
        "SELECT d.name as department_name,
                COUNT(e.id) as employee_count,
                COALESCE(SUM(ss.basic_salary + ss.hra + ss.transport_allowance + ss.medical_allowance + ss.other_allowance), 0) as total_gross,
                COALESCE(SUM(ss.basic_salary), 0) as total_basic,
                COALESCE(SUM(ss.pf_deduction + ss.tax_deduction + ss.other_deduction), 0) as total_deductions,
                COALESCE(SUM(ss.basic_salary + ss.hra + ss.transport_allowance + ss.medical_allowance + ss.other_allowance - ss.pf_deduction - ss.tax_deduction - ss.other_deduction), 0) as total_net
         FROM departments d
         LEFT JOIN employees e ON d.id = e.department_id AND e.status = 'active'
         LEFT JOIN salary_structures ss ON e.id = ss.employee_id AND ss.effective_from <= CURDATE()
         GROUP BY d.id
         ORDER BY d.name"
    );
    
} else {
    // Summary (default)
    $data = db_select(
        "SELECT d.*, 
                COUNT(e.id) as employee_count,
                COUNT(CASE WHEN e.status = 'active' THEN 1 END) as active_count,
                COUNT(CASE WHEN e.status = 'on_leave' THEN 1 END) as on_leave_count,
                COUNT(CASE WHEN e.status = 'inactive' THEN 1 END) as inactive_count,
                COALESCE(AVG(ss.basic_salary + ss.hra + ss.transport_allowance + ss.medical_allowance + ss.other_allowance), 0) as avg_gross,
                COALESCE(SUM(ss.basic_salary + ss.hra + ss.transport_allowance + ss.medical_allowance + ss.other_allowance), 0) as total_gross
         FROM departments d
         LEFT JOIN employees e ON d.id = e.department_id
         LEFT JOIN salary_structures ss ON e.id = ss.employee_id AND ss.effective_from <= CURDATE()
         GROUP BY d.id
         ORDER BY d.name"
    );
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Department Reports</h1>
        <p class="text-muted mb-0">Department-wise analysis and reports</p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/reports/departments.php?type=summary" class="btn <?= $type === 'summary' ? 'btn-primary' : 'btn-outline-secondary' ?>">
            <i class="bi bi-bar-chart me-2"></i> Summary
        </a>
        <a href="<?= APP_URL ?>/reports/departments.php?type=employees" class="btn <?= $type === 'employees' ? 'btn-primary' : 'btn-outline-secondary' ?>">
            <i class="bi bi-people me-2"></i> Employees
        </a>
        <a href="<?= APP_URL ?>/reports/departments.php?type=budget" class="btn <?= $type === 'budget' ? 'btn-primary' : 'btn-outline-secondary' ?>">
            <i class="bi bi-currency-rupee me-2"></i> Budget
        </a>
        <a href="<?= APP_URL ?>/reports/export.php?type=department&type2=<?= $type ?>" class="btn btn-success">
            <i class="bi bi-download me-1"></i> Export
        </a>
    </div>
</div>

<!-- Filters -->
<?php if ($type === 'employees'): ?>
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="type" value="employees">
        <div class="col-md-8">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search employee, department..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/reports/departments.php?type=employees" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Report Content -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <?php
            $typeLabels = [
                'summary' => 'Department Summary',
                'employees' => 'Department-wise Employees',
                'budget' => 'Department Salary Budget'
            ];
            echo $typeLabels[$type] ?? 'Department Report';
            ?>
        </h5>
        <div class="text-muted small">Generated on <?= date('d M Y, h:i A') ?></div>
    </div>
    <div class="card-body">
        <?php if ($type === 'summary'): ?>
            <?php if (empty($data)): ?>
                <div class="empty-state">
                    <i class="bi bi-building"></i>
                    <h5>No Departments</h5>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Department</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Active</th>
                                <th class="text-center">On Leave</th>
                                <th class="text-center">Inactive</th>
                                <th class="text-end">Avg Gross</th>
                                <th class="text-end">Total Gross</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data as $dept): ?>
                            <tr>
                                <td>
                                    <div class="fw-medium"><?= e($dept['name']) ?></div>
                                    <small class="text-muted"><?= e($dept['description'] ?? '') ?></small>
                                </td>
                                <td class="text-center"><?= $dept['employee_count'] ?></td>
                                <td class="text-center text-success"><?= $dept['active_count'] ?></td>
                                <td class="text-center text-warning"><?= $dept['on_leave_count'] ?></td>
                                <td class="text-center text-secondary"><?= $dept['inactive_count'] ?></td>
                                <td class="text-end"><?= format_currency($dept['avg_gross']) ?></td>
                                <td class="text-end fw-bold"><?= format_currency($dept['total_gross']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
        <?php elseif ($type === 'employees'): ?>
            <?php if (empty($grouped)): ?>
                <div class="empty-state">
                    <i class="bi bi-people"></i>
                    <h5>No Employees</h5>
                </div>
            <?php else: ?>
                <?php foreach ($grouped as $deptName => $deptData): ?>
                <div class="mb-4">
                    <h6 class="text-primary border-bottom pb-2"><?= e($deptName) ?></h6>
                    <?php if ($deptData['description']): ?>
                    <p class="text-muted small"><?= e($deptData['description']) ?></p>
                    <?php endif; ?>
                    
                    <?php if (empty($deptData['employees'])): ?>
                        <p class="text-muted">No active employees in this department</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Employee ID</th>
                                        <th>Name</th>
                                        <th>Designation</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>DOJ</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($deptData['employees'] as $emp): ?>
                                    <tr>
                                        <td><?= e($emp['employee_id']) ?></td>
                                        <td><?= e($emp['first_name'] . ' ' . $emp['last_name']) ?></td>
                                        <td><?= e($emp['designation_name'] ?? '-') ?></td>
                                        <td><?= e($emp['email']) ?></td>
                                        <td><?= e($emp['phone'] ?? '-') ?></td>
                                        <td><?= format_date($emp['date_of_joining']) ?></td>
                                        <td><?= status_badge($emp['status']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
        <?php elseif ($type === 'budget'): ?>
            <?php if (empty($data)): ?>
                <div class="empty-state">
                    <i class="bi bi-currency-rupee"></i>
                    <h5>No Budget Data</h5>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Department</th>
                                <th class="text-center">Employees</th>
                                <th class="text-end">Total Basic</th>
                                <th class="text-end">Total Gross</th>
                                <th class="text-end">Total Deductions</th>
                                <th class="text-end">Total Net</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $grandTotalEmployees = 0;
                            $grandTotalBasic = 0;
                            $grandTotalGross = 0;
                            $grandTotalDeductions = 0;
                            $grandTotalNet = 0;
                            foreach ($data as $dept): 
                                $grandTotalEmployees += $dept['employee_count'];
                                $grandTotalBasic += $dept['total_basic'];
                                $grandTotalGross += $dept['total_gross'];
                                $grandTotalDeductions += $dept['total_deductions'];
                                $grandTotalNet += $dept['total_net'];
                            ?>
                            <tr>
                                <td class="fw-medium"><?= e($dept['department_name']) ?></td>
                                <td class="text-center"><?= $dept['employee_count'] ?></td>
                                <td class="text-end"><?= format_currency($dept['total_basic']) ?></td>
                                <td class="text-end"><?= format_currency($dept['total_gross']) ?></td>
                                <td class="text-end text-danger"><?= format_currency($dept['total_deductions']) ?></td>
                                <td class="text-end fw-bold text-success"><?= format_currency($dept['total_net']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="fw-bold bg-light">
                                <td>GRAND TOTAL</td>
                                <td class="text-center"><?= $grandTotalEmployees ?></td>
                                <td class="text-end"><?= format_currency($grandTotalBasic) ?></td>
                                <td class="text-end"><?= format_currency($grandTotalGross) ?></td>
                                <td class="text-end text-danger"><?= format_currency($grandTotalDeductions) ?></td>
                                <td class="text-end text-success"><?= format_currency($grandTotalNet) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
