<?php
/**
 * Activity Logs
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$pageTitle = 'Activity Logs';
$pageScripts = ['settings-activity-logs'];

// Pagination
$page = max(1, input_int('page', 1));
$perPage = DEFAULT_PAGE_SIZE;
$search = trim(input('search', ''));
$actionFilter = input('action', '');
$userFilter = input_int('user', 0);
$dateFrom = input('date_from', '');
$dateTo = input('date_to', '');

// Build WHERE clause
$where = 'WHERE 1=1';
$params = [];

if ($search) {
    $where .= ' AND (al.description LIKE ? OR u.username LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm];
}

if ($actionFilter) {
    $where .= ' AND al.action = ?';
    $params[] = $actionFilter;
}

if ($userFilter) {
    $where .= ' AND al.user_id = ?';
    $params[] = $userFilter;
}

if ($dateFrom && validate_date($dateFrom)) {
    $where .= ' AND DATE(al.created_at) >= ?';
    $params[] = $dateFrom;
}

if ($dateTo && validate_date($dateTo)) {
    $where .= ' AND DATE(al.created_at) <= ?';
    $params[] = $dateTo;
}

// Count total
$countSql = "SELECT COUNT(*) as total FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id {$where}";
$total = (int) db_select_one($countSql, $params)['total'];

// Pagination
$pagination = paginate($total, $page, $perPage);

// Get logs
$sql = "SELECT al.*, u.username, u.email 
        FROM activity_logs al 
        LEFT JOIN users u ON al.user_id = u.id 
        {$where} 
        ORDER BY al.created_at DESC 
        LIMIT ? OFFSET ?";
$params[] = $pagination['per_page'];
$params[] = $pagination['offset'];

$logs = db_select($sql, $params);

// Get filter options
$actions = db_select('SELECT DISTINCT action FROM activity_logs ORDER BY action');
$users = db_select('SELECT id, username FROM users ORDER BY username');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Activity Logs</h1>
        <p class="text-muted mb-0">View system activity and audit trail</p>
    </div>
</div>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search description..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-2">
            <label class="form-label visually-hidden">Action</label>
            <select class="form-select" name="action">
                <option value="">All Actions</option>
                <?php foreach ($actions as $act): ?>
                <option value="<?= e($act['action']) ?>" <?= $actionFilter === $act['action'] ? 'selected' : '' ?>>
                    <?= e($act['action']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label visually-hidden">User</label>
            <select class="form-select" name="user">
                <option value="">All Users</option>
                <?php foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>" <?= $userFilter == $u['id'] ? 'selected' : '' ?>>
                    <?= e($u['username']) ?>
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
        <div class="col-md-1 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i>
            </button>
            <a href="<?= APP_URL ?>/settings/activity-logs.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Logs Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($logs)): ?>
            <div class="empty-state">
                <i class="bi bi-clock-history"></i>
                <h5>No Activity Logs</h5>
                <p>No logs found for the selected criteria</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>User</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>IP Address</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td>
                                <?php if ($log['username']): ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar avatar-sm bg-primary-light">
                                            <span class="avatar-text"><?= e(strtoupper($log['username'][0])) ?></span>
                                        </div>
                                        <div>
                                            <div class="fw-medium"><?= e($log['username']) ?></div>
                                            <small class="text-muted"><?= e($log['email'] ?? '') ?></small>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">System</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-primary-light text-primary"><?= e($log['action']) ?></span></td>
                            <td><?= e($log['description']) ?></td>
                            <td><?= e($log['ip_address'] ?? '-') ?></td>
                            <td class="text-muted small"><?= format_datetime($log['created_at']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
            <div class="card-footer">
                <?= pagination_links($pagination, APP_URL . '/settings/activity-logs.php', ['search' => $search, 'action' => $actionFilter, 'user' => $userFilter, 'date_from' => $dateFrom, 'date_to' => $dateTo]) ?>
                <div class="text-muted small mt-2">
                    Showing <?= $pagination['offset'] + 1 ?> to <?= min($pagination['offset'] + $pagination['per_page'], $total) ?> of <?= $total ?> logs
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>