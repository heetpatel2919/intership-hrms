<?php
/**
 * Designation Listing
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Designations';
$pageScripts = ['designations'];

// Pagination
$page = max(1, input_int('page', 1));
$perPage = DEFAULT_PAGE_SIZE;
$search = trim(input('search', ''));
$departmentFilter = input_int('department', 0);

// Build WHERE clause
$where = 'WHERE 1=1';
$params = [];

if ($search) {
    $where .= ' AND (dg.name LIKE ? OR dg.description LIKE ? OR d.name LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm];
}

if ($departmentFilter) {
    $where .= ' AND dg.department_id = ?';
    $params[] = $departmentFilter;
}

// Count total
$countSql = "SELECT COUNT(*) as total FROM designations dg LEFT JOIN departments d ON dg.department_id = d.id {$where}";
$total = (int) db_select_one($countSql, $params)['total'];

// Pagination
$pagination = paginate($total, $page, $perPage);

// Get designations with employee count
$sql = "SELECT dg.*, d.name as department_name, COUNT(e.id) as employee_count
        FROM designations dg
        LEFT JOIN departments d ON dg.department_id = d.id
        LEFT JOIN employees e ON dg.id = e.designation_id AND e.status = 'active'
        {$where}
        GROUP BY dg.id
        ORDER BY d.name, dg.name
        LIMIT ? OFFSET ?";

$params[] = $pagination['per_page'];
$params[] = $pagination['offset'];

$designations = db_select($sql, $params);

// Get departments for filter
$departments = db_select('SELECT id, name FROM departments ORDER BY name');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Designations</h1>
        <p class="text-muted mb-0">Manage job designations and titles</p>
    </div>
    <a href="<?= APP_URL ?>/designations/add.php" class="btn btn-primary">
        <i class="bi bi-briefcase-plus me-2"></i> Add Designation
    </a>
</div>

<!-- Search & Filter Bar -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search designations..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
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
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/designations/" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Designations Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($designations)): ?>
            <div class="empty-state">
                <i class="bi bi-briefcase"></i>
                <h5>No Designations Found</h5>
                <p><?= $search || $departmentFilter ? 'Try adjusting your filters' : 'Get started by adding your first designation' ?></p>
                <?php if (!$search && !$departmentFilter): ?>
                    <a href="<?= APP_URL ?>/designations/add.php" class="btn btn-primary mt-3">
                        <i class="bi bi-briefcase-plus me-2"></i> Add Designation
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Description</th>
                            <th>Employees</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($designations as $desig): ?>
                        <tr>
                            <td class="fw-medium"><?= e($desig['name']) ?></td>
                            <td><?= e($desig['department_name'] ?? '-') ?></td>
                            <td><?= e($desig['description'] ?? '-') ?></td>
                            <td>
                                <span class="badge bg-primary-light text-primary"><?= $desig['employee_count'] ?></span>
                            </td>
                            <td><?= format_date($desig['created_at']) ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= APP_URL ?>/designations/edit.php?id=<?= $desig['id'] ?>" class="btn btn-outline-secondary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ($desig['employee_count'] === 0): ?>
                                        <form action="<?= APP_URL ?>/designations/delete.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this designation?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $desig['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-outline-secondary" disabled title="Cannot delete - has employees">
                                            <i class="bi bi-trash"></i>
                                        </button>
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
                <?= pagination_links($pagination, APP_URL . '/designations/', ['search' => $search, 'department' => $departmentFilter]) ?>
                <div class="text-muted small mt-2">
                    Showing <?= $pagination['offset'] + 1 ?> to <?= min($pagination['offset'] + $pagination['per_page'], $total) ?> of <?= $total ?> designations
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>