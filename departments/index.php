<?php
/**
 * Department Listing
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Departments';
$pageScripts = ['departments'];

// Pagination
$page = max(1, input_int('page', 1));
$perPage = DEFAULT_PAGE_SIZE;
$search = trim(input('search', ''));

// Build WHERE clause
$where = 'WHERE 1=1';
$params = [];

if ($search) {
    $where .= ' AND (d.name LIKE ? OR d.description LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm];
}

// Count total
$countSql = "SELECT COUNT(*) as total FROM departments d {$where}";
$total = (int) db_select_one($countSql, $params)['total'];

// Pagination
$pagination = paginate($total, $page, $perPage);

// Get departments with employee count
$sql = "SELECT d.*, COUNT(e.id) as employee_count
        FROM departments d
        LEFT JOIN employees e ON d.id = e.department_id AND e.status = 'active'
        {$where}
        GROUP BY d.id
        ORDER BY d.name
        LIMIT ? OFFSET ?";

$params[] = $pagination['per_page'];
$params[] = $pagination['offset'];

$departments = db_select($sql, $params);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Departments</h1>
        <p class="text-muted mb-0">Manage organizational departments</p>
    </div>
    <a href="<?= APP_URL ?>/departments/add.php" class="btn btn-primary">
        <i class="bi bi-building-add me-2"></i> Add Department
    </a>
</div>

<!-- Search Bar -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-8">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search departments..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/departments/" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Departments Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($departments)): ?>
            <div class="empty-state">
                <i class="bi bi-building"></i>
                <h5>No Departments Found</h5>
                <p><?= $search ? 'Try adjusting your search' : 'Get started by adding your first department' ?></p>
                <?php if (!$search): ?>
                    <a href="<?= APP_URL ?>/departments/add.php" class="btn btn-primary mt-3">
                        <i class="bi bi-building-add me-2"></i> Add Department
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Employees</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments as $dept): ?>
                        <tr>
                            <td class="fw-medium"><?= e($dept['name']) ?></td>
                            <td><?= e($dept['description'] ?? '-') ?></td>
                            <td>
                                <span class="badge bg-primary-light text-primary"><?= $dept['employee_count'] ?></span>
                            </td>
                            <td><?= format_date($dept['created_at']) ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= APP_URL ?>/departments/edit.php?id=<?= $dept['id'] ?>" class="btn btn-outline-secondary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ($dept['employee_count'] === 0): ?>
                                        <form action="<?= APP_URL ?>/departments/delete.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this department?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $dept['id'] ?>">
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
                <?= pagination_links($pagination, APP_URL . '/departments/', ['search' => $search]) ?>
                <div class="text-muted small mt-2">
                    Showing <?= $pagination['offset'] + 1 ?> to <?= min($pagination['offset'] + $pagination['per_page'], $total) ?> of <?= $total ?> departments
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>