<?php
/**
 * Employee Listing
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Employees';
$pageScripts = ['employees'];

// Pagination
$page = max(1, input_int('page', 1));
$perPage = DEFAULT_PAGE_SIZE;
$search = trim(input('search', ''));
$departmentFilter = input_int('department', 0);
$designationFilter = input_int('designation', 0);
$statusFilter = input('status', '');

// Build WHERE clause
$where = 'WHERE 1=1';
$params = [];

if ($search) {
    $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ? OR e.email LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

if ($departmentFilter) {
    $where .= ' AND e.department_id = ?';
    $params[] = $departmentFilter;
}

if ($designationFilter) {
    $where .= ' AND e.designation_id = ?';
    $params[] = $designationFilter;
}

if ($statusFilter) {
    $where .= ' AND e.status = ?';
    $params[] = $statusFilter;
}

// Count total
$countSql = "SELECT COUNT(*) as total FROM employees e {$where}";
$total = (int) db_select_one($countSql, $params)['total'];

// Pagination
$pagination = paginate($total, $page, $perPage);

// Get employees
$sql = "SELECT e.*, d.name as department_name, dg.name as designation_name
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN designations dg ON e.designation_id = dg.id
        {$where}
        ORDER BY e.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $pagination['per_page'];
$params[] = $pagination['offset'];

$employees = db_select($sql, $params);

// Get departments and designations for filters
$departments = db_select('SELECT id, name FROM departments ORDER BY name');
$designations = db_select('SELECT id, name FROM designations ORDER BY name');

include __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Employees</h1>
        <p class="text-muted mb-0">Manage employee records and profiles</p>
    </div>
    <a href="<?= APP_URL ?>/employees/add.php" class="btn btn-primary">
        <i class="bi bi-person-plus me-2"></i> Add Employee
    </a>
</div>

<!-- Search & Filter Bar -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3">
        <div class="col-md-4">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search by name, ID, email..." value="<?= e($search) ?>">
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
            <label class="form-label visually-hidden">Designation</label>
            <select class="form-select" name="designation">
                <option value="">All Designations</option>
                <?php foreach ($designations as $desig): ?>
                <option value="<?= $desig['id'] ?>" <?= $designationFilter == $desig['id'] ? 'selected' : '' ?>>
                    <?= e($desig['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label visually-hidden">Status</label>
            <select class="form-select" name="status">
                <option value="">All Status</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="on_leave" <?= $statusFilter === 'on_leave' ? 'selected' : '' ?>>On Leave</option>
                <option value="terminated" <?= $statusFilter === 'terminated' ? 'selected' : '' ?>>Terminated</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/employees/" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Employees Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($employees)): ?>
            <div class="empty-state">
                <i class="bi bi-people"></i>
                <h5>No Employees Found</h5>
                <p><?= $search || $departmentFilter || $designationFilter || $statusFilter ? 'Try adjusting your filters' : 'Get started by adding your first employee' ?></p>
                <?php if (!$search && !$departmentFilter && !$designationFilter && !$statusFilter): ?>
                    <a href="<?= APP_URL ?>/employees/add.php" class="btn btn-primary mt-3">
                        <i class="bi bi-person-plus me-2"></i> Add Employee
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Employee ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Joining Date</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $emp): ?>
                        <tr data-href="<?= APP_URL ?>/employees/view.php?id=<?= $emp['id'] ?>">
                            <td class="fw-medium"><?= e($emp['employee_id']) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($emp['profile_photo']): ?>
                                        <img src="<?= APP_URL ?>/uploads/profiles/<?= e($emp['profile_photo']) ?>" alt="" class="avatar avatar-sm">
                                    <?php else: ?>
                                        <div class="avatar avatar-sm bg-primary-light">
                                            <span class="avatar-text"><?= e(strtoupper($emp['first_name'][0] . $emp['last_name'][0])) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="fw-medium"><?= e($emp['first_name'] . ' ' . $emp['last_name']) ?></div>
                                        <?php if ($emp['phone']): ?>
                                            <small class="text-muted"><?= e($emp['phone']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($emp['email']) ?></td>
                            <td><?= e($emp['department_name'] ?? '-') ?></td>
                            <td><?= e($emp['designation_name'] ?? '-') ?></td>
                            <td><?= format_date($emp['date_of_joining']) ?></td>
                            <td><?= status_badge($emp['status']) ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= APP_URL ?>/employees/view.php?id=<?= $emp['id'] ?>" class="btn btn-outline-secondary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= APP_URL ?>/employees/edit.php?id=<?= $emp['id'] ?>" class="btn btn-outline-secondary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if (is_admin()): ?>
                                        <form action="<?= APP_URL ?>/employees/delete.php" method="POST" class="d-inline" onsubmit="return confirm('Open the archive and offboarding options for this employee?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $emp['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger" title="Offboard employee">
                                                <i class="bi bi-person-x"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
                <?= pagination_links($pagination, APP_URL . '/employees/', ['search' => $search, 'department' => $departmentFilter, 'designation' => $designationFilter, 'status' => $statusFilter]) ?>
                <div class="text-muted small mt-2">
                    Showing <?= $pagination['offset'] + 1 ?> to <?= min($pagination['offset'] + $pagination['per_page'], $total) ?> of <?= $total ?> employees
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
