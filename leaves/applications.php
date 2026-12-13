<?php
/**
 * Leave Applications
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$pageTitle = 'Leave Applications';
$pageScripts = ['leaves-applications'];

$user = current_user();
$isAdminOrHR = is_admin() || is_hr();

// Get employee ID for current user (if applicable)
$myEmployeeId = null;
if ($user) {
    $employeeLink = $user['role'] === 'employee' ? 'employee_user_id' : 'user_id';
    $emp = db_select_one('SELECT id FROM employees WHERE ' . $employeeLink . ' = ?', [$user['id']]);
    if ($emp) $myEmployeeId = $emp['id'];
}

// Pagination
$page = max(1, input_int('page', 1));
$perPage = DEFAULT_PAGE_SIZE;
$search = $isAdminOrHR ? trim(input('search', '')) : '';
$statusFilter = input('status', '');
$typeFilter = input_int('type', 0);
$departmentFilter = input_int('department', 0);
$dateFrom = input('date_from', '');
$dateTo = input('date_to', '');

// Build WHERE clause
$where = 'WHERE 1=1';
$params = [];

// Non-admin users only see their own applications
if (!$isAdminOrHR) {
    if ($myEmployeeId) {
        $where .= ' AND la.employee_id = ?';
        $params[] = $myEmployeeId;
    } else {
        $where .= ' AND 1=0'; // No access
    }
}

if ($search) {
    $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if ($statusFilter) {
    $where .= ' AND la.status = ?';
    $params[] = $statusFilter;
}

if ($typeFilter) {
    $where .= ' AND la.leave_type_id = ?';
    $params[] = $typeFilter;
}

if ($departmentFilter) {
    $where .= ' AND e.department_id = ?';
    $params[] = $departmentFilter;
}

if ($dateFrom && validate_date($dateFrom)) {
    $where .= ' AND la.start_date >= ?';
    $params[] = $dateFrom;
}

if ($dateTo && validate_date($dateTo)) {
    $where .= ' AND la.end_date <= ?';
    $params[] = $dateTo;
}

// Count total
$countSql = "SELECT COUNT(*) as total FROM leave_applications la JOIN employees e ON la.employee_id = e.id {$where}";
$total = (int) db_select_one($countSql, $params)['total'];

// Pagination
$pagination = paginate($total, $page, $perPage);

// Get applications
$leaveYearStartMonth = max(1, min(12, (int) get_app_setting('leave_leave_year_start', '1')));
$sql = "SELECT la.*, e.employee_id AS employee_code, e.first_name, e.last_name, e.department_id, e.gender,
        d.name as department_name, lt.name as leave_type_name,
        (lb.allocated_days + lb.carried_forward - lb.used_days) AS balance_left,
        u.username as approved_by_name
        FROM leave_applications la
        JOIN employees e ON la.employee_id = e.id
        LEFT JOIN departments d ON e.department_id = d.id
        JOIN leave_types lt ON la.leave_type_id = lt.id
        LEFT JOIN leave_balances lb ON lb.employee_id = la.employee_id
            AND lb.leave_type_id = la.leave_type_id
            AND (LOWER(lt.name) <> 'maternity leave' OR e.gender = 'female')
            AND lb.year = CASE WHEN MONTH(la.start_date) < {$leaveYearStartMonth}
                THEN YEAR(la.start_date) - 1 ELSE YEAR(la.start_date) END
        LEFT JOIN users u ON la.approved_by = u.id
        {$where}
        ORDER BY la.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $pagination['per_page'];
$params[] = $pagination['offset'];

$applications = db_select($sql, $params);

// Get filter options
$leaveTypes = db_select('SELECT id, name FROM leave_types WHERE is_active = TRUE ORDER BY name');
$departments = db_select('SELECT id, name FROM departments ORDER BY name');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Leave Applications</h1>
        <p class="text-muted mb-0">View and manage leave requests</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/leaves/" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i> Back
        </a>
        <?php if ($myEmployeeId): ?>
        <a href="<?= APP_URL ?>/leaves/apply.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i> Apply for Leave
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <?php if ($isAdminOrHR): ?>
        <div class="col-md-3">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search employee..." value="<?= e($search) ?>">
            </div>
        </div>
        <?php endif; ?>
        <div class="col-md-2">
            <label class="form-label visually-hidden">Status</label>
            <select class="form-select" name="status">
                <option value="">All Status</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label visually-hidden">Leave Type</label>
            <select class="form-select" name="type">
                <option value="">All Types</option>
                <?php foreach ($leaveTypes as $lt): ?>
                <option value="<?= $lt['id'] ?>" <?= $typeFilter == $lt['id'] ? 'selected' : '' ?>>
                    <?= e($lt['name']) ?>
                </option>
                <?php endforeach; ?>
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
            <label class="form-label visually-hidden">From Date</label>
            <input type="date" class="form-control" name="date_from" value="<?= e($dateFrom) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label visually-hidden">To Date</label>
            <input type="date" class="form-control" name="date_to" value="<?= e($dateTo) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/leaves/applications.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Applications Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($applications)): ?>
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <h5>No Leave Applications</h5>
                <p><?= $search || $statusFilter || $typeFilter || $departmentFilter ? 'Try adjusting your filters' : 'No leave applications found' ?></p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>Period</th>
                            <th>Days</th>
                            <th>Balance Left</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Applied</th>
                            <th>Reviewed By</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm bg-primary-light">
                                        <span class="avatar-text"><?= e(strtoupper($app['first_name'][0] . $app['last_name'][0])) ?></span>
                                    </div>
                                    <div>
                                        <div class="fw-medium"><?= e($app['first_name'] . ' ' . $app['last_name']) ?></div>
                                        <small class="text-muted"><?= e($app['employee_code']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge" style="background-color: <?= $app['leave_type_color'] ?? '#2563eb' ?>20; color: <?= $app['leave_type_color'] ?? '#2563eb' ?>">
                                    <?= e($app['leave_type_name']) ?>
                                </span>
                            </td>
                            <td><?= format_date($app['start_date']) ?> - <?= format_date($app['end_date']) ?></td>
                            <td><?= $app['total_days'] ?></td>
                            <td>
                                <?php if (strcasecmp($app['leave_type_name'], 'Maternity Leave') === 0
                                    && strtolower((string) ($app['gender'] ?? '')) !== 'female'): ?>
                                    <span class="text-muted">Not eligible</span>
                                <?php elseif ($app['balance_left'] !== null): ?>
                                    <span class="badge <?= (float) $app['balance_left'] < 0 ? 'bg-danger' : 'bg-success' ?>">
                                        <?= number_format((float) $app['balance_left'], 1) ?> days
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">Not set</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($app['reason']) ?></td>
                            <td><?= status_badge($app['status']) ?></td>
                            <td><?= format_date($app['created_at']) ?></td>
                            <td>
                                <?php if ($app['approved_by_name']): ?>
                                    <?= e($app['approved_by_name']) ?>
                                    <br><small class="text-muted"><?= format_date($app['approved_at']) ?></small>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= APP_URL ?>/leaves/view.php?id=<?= $app['id'] ?>" class="btn btn-outline-secondary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($app['status'] === 'pending' && $isAdminOrHR): ?>
                                        <a href="<?= APP_URL ?>/leaves/approve.php?id=<?= $app['id'] ?>&action=approve" class="btn btn-outline-success" title="Approve" data-confirm="Approve this leave request?">
                                            <i class="bi bi-check"></i>
                                        </a>
                                        <a href="<?= APP_URL ?>/leaves/approve.php?id=<?= $app['id'] ?>&action=reject" class="btn btn-outline-danger" title="Reject" data-confirm="Reject this leave request?">
                                            <i class="bi bi-x"></i>
                                        </a>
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
                <?= pagination_links($pagination, APP_URL . '/leaves/applications.php', ['search' => $search, 'status' => $statusFilter, 'type' => $typeFilter, 'department' => $departmentFilter, 'date_from' => $dateFrom, 'date_to' => $dateTo]) ?>
                <div class="text-muted small mt-2">
                    Showing <?= $pagination['offset'] + 1 ?> to <?= min($pagination['offset'] + $pagination['per_page'], $total) ?> of <?= $total ?> applications
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
