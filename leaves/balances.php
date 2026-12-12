<?php
/**
 * Leave Balances
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Leave Balances';
$pageScripts = ['leaves-balances'];

// Pagination
$page = max(1, input_int('page', 1));
$perPage = DEFAULT_PAGE_SIZE;
$search = trim(input('search', ''));
$departmentFilter = input_int('department', 0);
$currentLeaveYear = leave_year_for_date(date('Y-m-d'));
$year = input_int('year', $currentLeaveYear);

// Get leave types
$leaveTypes = db_select('SELECT id, name FROM leave_types WHERE is_active = TRUE ORDER BY name');

// Build WHERE clause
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

// Get employees
$employees = db_select("SELECT e.*, d.name as department_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id {$where} ORDER BY e.first_name, e.last_name", $params);

// Get leave balances for all employees
$balanceParams = array_merge($params, [$year]);
$balances = db_select(
    "SELECT lb.*, e.id as emp_id, lt.name as leave_type_name
     FROM leave_balances lb
     JOIN employees e ON lb.employee_id = e.id
     JOIN leave_types lt ON lb.leave_type_id = lt.id
     {$where} AND lb.year = ?
     ORDER BY e.first_name, e.last_name, lt.name",
    $balanceParams
);

// Create lookup: emp_id -> [leave_type_id -> balance]
$balanceLookup = [];
foreach ($balances as $bal) {
    if (!isset($balanceLookup[$bal['emp_id']])) {
        $balanceLookup[$bal['emp_id']] = [];
    }
    $balanceLookup[$bal['emp_id']][$bal['leave_type_id']] = $bal;
}

// Departments for filter
$departments = db_select('SELECT id, name FROM departments ORDER BY name');

// Available years
$years = range($currentLeaveYear, 2020);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Leave Balances</h1>
        <p class="text-muted mb-0">View and manage employee leave balances for <?= $year ?></p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/leaves/balances.php?year=<?= $year - 1 ?>" class="btn btn-outline-secondary">Previous Year</a>
        <a href="<?= APP_URL ?>/leaves/balances.php?year=<?= $currentLeaveYear ?>" class="btn btn-outline-primary">Current Year</a>
        <a href="<?= APP_URL ?>/leaves/balances.php?year=<?= $year + 1 ?>" class="btn btn-outline-secondary">Next Year</a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#initializeModal">
            <i class="bi bi-plus-circle me-2"></i> Initialize Balances
        </button>
    </div>
</div>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="year" value="<?= $year ?>">
        <div class="col-md-3">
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
            <label class="form-label visually-hidden">Year</label>
            <select class="form-select" name="year">
                <?php foreach ($years as $y): ?>
                <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-5 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/leaves/balances.php?year=<?= $year ?>" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Balances Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($employees)): ?>
            <div class="empty-state">
                <i class="bi bi-people"></i>
                <h5>No Employees Found</h5>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <?php foreach ($leaveTypes as $lt): ?>
                            <th class="text-center" style="min-width: 100px;">
                                <span class="badge" style="background-color: <?= $lt['color'] ?? '#2563eb' ?>20; color: <?= $lt['color'] ?? '#2563eb' ?>">
                                    <?= e($lt['name']) ?>
                                </span>
                            </th>
                            <?php endforeach; ?>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $emp): 
                            $empBalances = $balanceLookup[$emp['id']] ?? [];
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
                            <?php foreach ($leaveTypes as $lt): 
                                $bal = $empBalances[$lt['id']] ?? null;
                                $balance = $bal ? ($bal['allocated_days'] + $bal['carried_forward'] - $bal['used_days']) : 0;
                                $color = $balance < 0 ? 'text-danger' : ($balance === 0 ? 'text-warning' : 'text-success');
                            ?>
                            <td class="text-center">
                                <?php if (strcasecmp($lt['name'], 'Maternity Leave') === 0
                                    && strtolower((string) ($emp['gender'] ?? '')) !== 'female'): ?>
                                    <span class="text-muted">Not eligible</span>
                                <?php elseif ($bal): ?>
                                    <span class="fw-bold <?= $color ?>"><?= $balance ?></span>
                                    <br><small class="text-muted">Used: <?= $bal['used_days'] ?> / Alloc: <?= $bal['allocated_days'] ?></small>
                                <?php else: ?>
                                    <span class="text-muted">Not initialized</span>
                                <?php endif; ?>
                            </td>
                            <?php endforeach; ?>
                            <td class="text-end">
                                <a href="<?= APP_URL ?>/leaves/balance-edit.php?employee_id=<?= $emp['id'] ?>&year=<?= $year ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Edit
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

<!-- Initialize Balances Modal -->
<div class="modal fade" id="initializeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= APP_URL ?>/leaves/balance-init.php" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="year" value="<?= $year ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Initialize Leave Balances for <?= $year ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>This will create leave balance records for all active employees who don't have balances for <?= $year ?>. Existing balances will not be modified.</p>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Each employee will get the default days for each leave type as defined in Leave Types.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department (optional)</label>
                        <select class="form-select" name="department_id">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['id'] ?>"><?= e($dept['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Initialize Balances</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
