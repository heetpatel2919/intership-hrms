<?php
/**
 * Leave Reports
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Leave Reports';
$pageScripts = ['reports-leaves'];

$type = input('type', 'applications'); // applications, balances, trends, pending
$month = input_int('month', date('m'));
$year = input_int('year', date('Y'));
$statusFilter = input('status', '');
$departmentFilter = input_int('department', 0);
$typeFilter = input_int('leave_type', 0);

if ($month < 1 || $month > 12) $month = date('m');
if ($year < 2020 || $year > 2030) $year = date('Y');

$departments = db_select('SELECT id, name FROM departments ORDER BY name');
$leaveTypes = db_select('SELECT id, name FROM leave_types WHERE is_active = TRUE ORDER BY name');

$data = [];

if ($type === 'applications') {
    // Leave applications report
    $where = 'WHERE 1=1';
    $params = [];
    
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
    
    $data = db_select(
        "SELECT la.*, e.employee_id, e.first_name, e.last_name, d.name as department_name, lt.name as leave_type_name
         FROM leave_applications la
         JOIN employees e ON la.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         JOIN leave_types lt ON la.leave_type_id = lt.id
         {$where}
         ORDER BY la.created_at DESC",
        $params
    );
    
} elseif ($type === 'balances') {
    // Leave balances report
    $where = 'WHERE lb.year = ?';
    $params = [$year];
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    if ($typeFilter) {
        $where .= ' AND lb.leave_type_id = ?';
        $params[] = $typeFilter;
    }
    
    $data = db_select(
        "SELECT e.employee_id, e.first_name, e.last_name, d.name as department_name,
                lt.name as leave_type_name,
                lb.allocated_days, lb.used_days, lb.carried_forward,
                (lb.allocated_days + lb.carried_forward - lb.used_days) as balance
         FROM leave_balances lb
         JOIN employees e ON lb.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         JOIN leave_types lt ON lb.leave_type_id = lt.id
         {$where}
         ORDER BY e.first_name, lt.name",
        $params
    );
    
} elseif ($type === 'trends') {
    // Leave trends (monthly for the year)
    $data = db_select(
        "SELECT MONTH(la.start_date) as month, lt.name as leave_type_name, COUNT(*) as count, SUM(la.total_days) as total_days
         FROM leave_applications la
         JOIN leave_types lt ON la.leave_type_id = lt.id
         WHERE YEAR(la.start_date) = ? AND la.status = 'approved'
         GROUP BY MONTH(la.start_date), lt.id
         ORDER BY MONTH(la.start_date), count DESC",
        [$year]
    );
    
} elseif ($type === 'pending') {
    // Pending approvals
    $data = db_select(
        "SELECT la.*, e.employee_id, e.first_name, e.last_name, d.name as department_name, lt.name as leave_type_name,
                DATEDIFF(la.start_date, CURDATE()) as days_until_start
         FROM leave_applications la
         JOIN employees e ON la.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         JOIN leave_types lt ON la.leave_type_id = lt.id
         WHERE la.status = 'pending'
         ORDER BY la.created_at"
    );
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Leave Reports</h1>
        <p class="text-muted mb-0">Leave applications, balances, and trends</p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/reports/leaves.php?type=applications" class="btn <?= $type === 'applications' ? 'btn-primary' : 'btn-outline-secondary' ?>">Applications</a>
        <a href="<?= APP_URL ?>/reports/leaves.php?type=balances" class="btn <?= $type === 'balances' ? 'btn-primary' : 'btn-outline-secondary' ?>">Balances</a>
        <a href="<?= APP_URL ?>/reports/leaves.php?type=trends" class="btn <?= $type === 'trends' ? 'btn-primary' : 'btn-outline-secondary' ?>">Trends</a>
        <a href="<?= APP_URL ?>/reports/leaves.php?type=pending" class="btn <?= $type === 'pending' ? 'btn-primary' : 'btn-outline-secondary' ?>">Pending</a>
        <a href="<?= APP_URL ?>/reports/export.php?type=leave&type2=<?= $type ?>&year=<?= $year ?>" class="btn btn-success">Export</a>
    </div>
</div>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <div class="col-md-3">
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
            <select class="form-select" name="leave_type">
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
                <?php foreach (db_select('SELECT id, name FROM departments ORDER BY name') as $dept): ?>
                <option value="<?= $dept['id'] ?>" <?= $departmentFilter == $dept['id'] ? 'selected' : '' ?>>
                    <?= e($dept['name']) ?>
                </option>
                <?php endforeach; ?>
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
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/reports/leaves.php?type=<?= $type ?>" class="btn btn-outline-secondary">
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
                'applications' => 'Leave Applications',
                'balances' => 'Leave Balances (' . $year . ')',
                'trends' => 'Leave Trends (' . $year . ')',
                'pending' => 'Pending Approvals'
            ];
            echo $typeLabels[$type] ?? 'Leave Report';
            ?>
        </h5>
        <div class="text-muted small">Generated on <?= date('d M Y, h:i A') ?></div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($data)): ?>
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <h5>No Data Found</h5>
                <p>No records found for the selected criteria</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <?php if ($type === 'applications'): ?>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>Period</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Applied</th>
                            <th>Reviewed</th>
                            <?php elseif ($type === 'balances'): ?>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Leave Type</th>
                            <th class="text-center">Allocated</th>
                            <th class="text-center">Carried</th>
                            <th class="text-center">Used</th>
                            <th class="text-center">Balance</th>
                            <?php elseif ($type === 'trends'): ?>
                            <th>Month</th>
                            <th>Leave Type</th>
                            <th class="text-center">Applications</th>
                            <th class="text-center">Total Days</th>
                            <?php elseif ($type === 'pending'): ?>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>Period</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Days Until Start</th>
                            <th class="text-end">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                        <tr>
                            <?php if ($type === 'applications'): ?>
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
                            <td><span class="badge bg-primary-light text-primary"><?= e($row['leave_type_name']) ?></span></td>
                            <td><?= format_date($row['start_date']) ?> - <?= format_date($row['end_date']) ?></td>
                            <td><?= $row['total_days'] ?></td>
                            <td><?= e($row['reason']) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td><?= format_date($row['created_at']) ?></td>
                            <td><?= $row['approved_at'] ? format_date($row['approved_at']) : '<span class="text-muted">-</span>' ?></td>
                            <?php elseif ($type === 'balances'): ?>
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
                            <td><span class="badge bg-primary-light text-primary"><?= e($row['leave_type_name']) ?></span></td>
                            <td class="text-center"><?= $row['allocated_days'] ?></td>
                            <td class="text-center"><?= $row['carried_forward'] ?></td>
                            <td class="text-center"><?= $row['used_days'] ?></td>
                            <td class="text-center fw-bold <?= $row['balance'] < 0 ? 'text-danger' : 'text-success' ?>"><?= $row['balance'] ?></td>
                            <?php elseif ($type === 'trends'): ?>
                            <td><?= date('F', mktime(0,0,0,$row['month'],1)) ?></td>
                            <td><?= e($row['leave_type_name']) ?></td>
                            <td class="text-center"><?= $row['count'] ?></td>
                            <td class="text-center"><?= $row['total_days'] ?></td>
                            <?php elseif ($type === 'pending'): ?>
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
                            <td><span class="badge bg-primary-light text-primary"><?= e($row['leave_type_name']) ?></span></td>
                            <td><?= format_date($row['start_date']) ?> - <?= format_date($row['end_date']) ?></td>
                            <td><?= $row['total_days'] ?></td>
                            <td><?= e($row['reason']) ?></td>
                            <td class="<?= $row['days_until_start'] < 0 ? 'text-danger' : '' ?>">
                                <?= $row['days_until_start'] >= 0 ? $row['days_until_start'] . ' days' : 'Started' ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= APP_URL ?>/leaves/approve.php?id=<?= $row['id'] ?>&action=approve" class="btn btn-sm btn-success" data-confirm="Approve?">Approve</a>
                                <a href="<?= APP_URL ?>/leaves/approve.php?id=<?= $row['id'] ?>&action=reject" class="btn btn-sm btn-danger" data-confirm="Reject?">Reject</a>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
