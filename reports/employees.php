<?php
/**
 * Employee Reports
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Employee Reports';
$pageScripts = ['reports-employees'];

$type = input('type', 'directory'); // directory, detailed, contact
$departmentFilter = input_int('department', 0);
$designationFilter = input_int('designation', 0);
$statusFilter = input('status', 'active');
$search = trim(input('search', ''));

// Build query
$where = 'WHERE 1=1';
$params = [];

if ($statusFilter) {
    $where .= ' AND e.status = ?';
    $params[] = $statusFilter;
}

if ($departmentFilter) {
    $where .= ' AND e.department_id = ?';
    $params[] = $departmentFilter;
}

if ($designationFilter) {
    $where .= ' AND e.designation_id = ?';
    $params[] = $designationFilter;
}

if ($search) {
    $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ? OR e.email LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

// Get data
$employees = db_select(
    "SELECT e.*, d.name as department_name, dg.name as designation_name
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN designations dg ON e.designation_id = dg.id
     {$where}
     ORDER BY e.first_name, e.last_name",
    $params
);

// Get filter options
$departments = db_select('SELECT id, name FROM departments ORDER BY name');
$designations = db_select('SELECT id, name FROM designations ORDER BY name');

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Employee Reports</h1>
        <p class="text-muted mb-0">Generate employee directory and detailed reports</p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/reports/employees.php?type=detailed&<?= http_build_query(['department' => $departmentFilter, 'designation' => $designationFilter, 'status' => $statusFilter, 'search' => $search]) ?>" class="btn btn-outline-primary">
            <i class="bi bi-person-lines-fill me-2"></i> Detailed
        </a>
        <a href="<?= APP_URL ?>/reports/employees.php?type=contact&<?= http_build_query(['department' => $departmentFilter, 'designation' => $designationFilter, 'status' => $statusFilter, 'search' => $search]) ?>" class="btn btn-outline-secondary">
            <i class="bi bi-phone me-2"></i> Contact List
        </a>
        <a href="<?= APP_URL ?>/reports/export.php?type=employee&<?= http_build_query(['department' => $departmentFilter, 'designation' => $designationFilter, 'status' => $statusFilter, 'search' => $search]) ?>" class="btn btn-success">
            <i class="bi bi-download me-1"></i> Export
        </a>
    </div>
</div>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <div class="col-md-3">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search..." value="<?= e($search) ?>">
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
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="on_leave" <?= $statusFilter === 'on_leave' ? 'selected' : '' ?>>On Leave</option>
                <option value="terminated" <?= $statusFilter === 'terminated' ? 'selected' : '' ?>>Terminated</option>
                <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>All</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/reports/employees.php" class="btn btn-outline-secondary">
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
                'directory' => 'Employee Directory',
                'detailed' => 'Detailed Employee Profiles',
                'contact' => 'Contact Directory'
            ];
            echo $typeLabels[$type] ?? 'Employee Report';
            ?>
            <span class="badge bg-primary ms-2"><?= count($employees) ?> records</span>
        </h5>
        <div class="text-muted small">Generated on <?= date('d M Y, h:i A') ?></div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($employees)): ?>
            <div class="empty-state">
                <i class="bi bi-people"></i>
                <h5>No Employees Found</h5>
                <p>Try adjusting your filters</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="employeeReportTable">
                    <thead class="table-light">
                        <tr>
                            <?php if ($type === 'detailed'): ?>
                            <th>Photo</th>
                            <?php endif; ?>
                            <th>Employee ID</th>
                            <th>Name</th>
                            <?php if ($type !== 'contact'): ?>
                            <th>Email</th>
                            <?php endif; ?>
                            <th>Phone</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <?php if ($type === 'detailed'): ?>
                            <th>DOB</th>
                            <th>Gender</th>
                            <th>DOJ</th>
                            <th>Address</th>
                            <?php endif; ?>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $emp): ?>
                        <tr>
                            <?php if ($type === 'detailed'): ?>
                            <td>
                                <?php if ($emp['profile_photo']): ?>
                                    <img src="<?= APP_URL ?>/uploads/profiles/<?= e($emp['profile_photo']) ?>" alt="" class="avatar avatar-sm">
                                <?php else: ?>
                                    <div class="avatar avatar-sm bg-primary-light">
                                        <span class="avatar-text"><?= e(strtoupper($emp['first_name'][0] . $emp['last_name'][0])) ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <td class="fw-medium"><?= e($emp['employee_id']) ?></td>
                            <td><?= e($emp['first_name'] . ' ' . $emp['last_name']) ?></td>
                            <?php if ($type !== 'contact'): ?>
                            <td><?= e($emp['email']) ?></td>
                            <?php endif; ?>
                            <td><?= e($emp['phone'] ?? '-') ?></td>
                            <td><?= e($emp['department_name'] ?? '-') ?></td>
                            <td><?= e($emp['designation_name'] ?? '-') ?></td>
                            <?php if ($type === 'detailed'): ?>
                            <td><?= $emp['date_of_birth'] ? format_date($emp['date_of_birth']) : '-' ?></td>
                            <td><?= $emp['gender'] ? ucfirst($emp['gender']) : '-' ?></td>
                            <td><?= format_date($emp['date_of_joining']) ?></td>
                            <td class="text-truncate" style="max-width: 200px;"><?= e($emp['address'] ?? '-') ?></td>
                            <?php endif; ?>
                            <td><?= status_badge($emp['status']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>