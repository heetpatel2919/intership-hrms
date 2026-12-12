<?php
/**
 * Salary Structure Management
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Salary Structures';
$pageScripts = ['payroll-structure'];

// Pagination
$page = max(1, input_int('page', 1));
$perPage = DEFAULT_PAGE_SIZE;
$search = trim(input('search', ''));
$employeeFilter = input_int('employee', 0);

// Build WHERE clause
$where = 'WHERE 1=1';
$params = [];

if ($search) {
    $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

if ($employeeFilter) {
    $where .= ' AND ss.employee_id = ?';
    $params[] = $employeeFilter;
}

// Count total
$countSql = "SELECT COUNT(*) as total FROM salary_structures ss JOIN employees e ON ss.employee_id = e.id {$where}";
$total = (int) db_select_one($countSql, $params)['total'];

// Pagination
$pagination = paginate($total, $page, $perPage);

// Get salary structures
$sql = "SELECT ss.*, e.employee_id, e.first_name, e.last_name, d.name as department_name, dg.name as designation_name
        FROM salary_structures ss
        JOIN employees e ON ss.employee_id = e.id
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN designations dg ON e.designation_id = dg.id
        {$where}
        ORDER BY ss.effective_from DESC, e.first_name
        LIMIT ? OFFSET ?";

$params[] = $pagination['per_page'];
$params[] = $pagination['offset'];

$structures = db_select($sql, $params);

// Get employees for filter
$employees = db_select('SELECT id, employee_id, first_name, last_name FROM employees WHERE status = "active" ORDER BY first_name');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Salary Structures</h1>
        <p class="text-muted mb-0">Manage employee salary components and structures</p>
    </div>
    <a href="<?= APP_URL ?>/payroll/structure-add.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-2"></i> Add Salary Structure
    </a>
</div>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search employee..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label visually-hidden">Employee</label>
            <select class="form-select" name="employee">
                <option value="">All Employees</option>
                <?php foreach ($employees as $emp): ?>
                <option value="<?= $emp['id'] ?>" <?= $employeeFilter == $emp['id'] ? 'selected' : '' ?>>
                    <?= e($emp['employee_id'] . ' - ' . $emp['first_name'] . ' ' . $emp['last_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-5 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/payroll/structure.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Structures Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($structures)): ?>
            <div class="empty-state">
                <i class="bi bi-sliders"></i>
                <h5>No Salary Structures</h5>
                <p>Create salary structures for employees</p>
                <a href="<?= APP_URL ?>/payroll/structure-add.php" class="btn btn-primary mt-3">
                    <i class="bi bi-plus-circle me-2"></i> Add Salary Structure
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Effective From</th>
                            <th>Basic</th>
                            <th>Allowances</th>
                            <th>Deductions</th>
                            <th>Gross</th>
                            <th>Net</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($structures as $ss): 
                            $allowances = $ss['hra'] + $ss['transport_allowance'] + $ss['medical_allowance'] + $ss['other_allowance'];
                            $deductions = $ss['pf_deduction'] + $ss['tax_deduction'] + $ss['other_deduction'];
                            $gross = $ss['basic_salary'] + $allowances;
                            $net = $gross - $deductions;
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm bg-primary-light">
                                        <span class="avatar-text"><?= e(strtoupper($ss['first_name'][0] . $ss['last_name'][0])) ?></span>
                                    </div>
                                    <div>
                                        <div class="fw-medium"><?= e($ss['first_name'] . ' ' . $ss['last_name']) ?></div>
                                        <small class="text-muted"><?= e($ss['employee_id']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($ss['department_name'] ?? '-') ?></td>
                            <td><?= e($ss['designation_name'] ?? '-') ?></td>
                            <td><?= format_date($ss['effective_from']) ?></td>
                            <td><?= format_currency($ss['basic_salary']) ?></td>
                            <td><?= format_currency($allowances) ?></td>
                            <td><?= format_currency($deductions) ?></td>
                            <td><?= format_currency($gross) ?></td>
                            <td class="fw-bold"><?= format_currency($net) ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= APP_URL ?>/payroll/structure-view.php?id=<?= $ss['id'] ?>" class="btn btn-outline-secondary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= APP_URL ?>/payroll/structure-edit.php?id=<?= $ss['id'] ?>" class="btn btn-outline-secondary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="<?= APP_URL ?>/payroll/structure-delete.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this salary structure?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $ss['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
            <div class="card-footer">
                <?= pagination_links($pagination, APP_URL . '/payroll/structure.php', ['search' => $search, 'employee' => $employeeFilter]) ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>