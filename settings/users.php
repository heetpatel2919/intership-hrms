<?php
/**
 * User Management
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();
ensure_employee_login_schema();

$pageTitle = 'User Management';
$pageScripts = ['settings-users'];

if (is_post()) {
    if (!verify_csrf()) redirect(APP_URL . '/settings/users.php', 'Invalid CSRF token', 'error');
    $action = input('action');
    if ($action === 'hide_employee_credentials') {
        unset($_SESSION['employee_login_credentials']);
        redirect(APP_URL . '/settings/users.php', 'Temporary credentials hidden', 'success');
    }
    if ($action !== 'create_employee_logins') redirect(APP_URL . '/settings/users.php', 'Invalid request', 'error');

    $createdCredentials = [];
    try {
        db()->beginTransaction();
        $employeesToProvision = db_select(
            'SELECT id, employee_id, first_name, last_name, email, phone, address
             FROM employees WHERE status = ? AND employee_user_id IS NULL ORDER BY first_name, last_name',
            ['active']
        );
        foreach ($employeesToProvision as $employee) {
            $baseUsername = strtolower((string) preg_replace('/[^A-Za-z0-9._-]/', '', $employee['employee_id']));
            if ($baseUsername === '') $baseUsername = 'employee' . (int) $employee['id'];
            $username = $baseUsername;
            $suffix = 1;
            while (db_select_one('SELECT id FROM users WHERE username = ?', [$username])) {
                $username = $baseUsername . '-' . $suffix++;
            }

            $email = strtolower(trim($employee['email']));
            if (db_select_one('SELECT id FROM users WHERE email = ?', [$email])) {
                [$localPart, $domain] = array_pad(explode('@', $email, 2), 2, 'hrms.invalid');
                $email = $localPart . '+employee' . (int) $employee['id'] . '@' . $domain;
                if (strlen($email) > 100 || db_select_one('SELECT id FROM users WHERE email = ?', [$email])) {
                    $email = 'employee' . (int) $employee['id'] . '@hrms.invalid';
                }
            }

            $temporaryPassword = bin2hex(random_bytes(8)) . 'Aa1!';
            $userId = db_insert('users', [
                'username' => $username,
                'email' => $email,
                'first_name' => $employee['first_name'],
                'last_name' => $employee['last_name'],
                'phone' => $employee['phone'],
                'address' => $employee['address'],
                'password' => hash_password($temporaryPassword),
                'role' => 'employee',
                'status' => 'active',
                'must_change_password' => 1,
            ]);
            db_update('employees', ['employee_user_id' => $userId], 'id = ?', [$employee['id']]);
            $createdCredentials[] = [
                'employee_id' => $employee['employee_id'],
                'name' => $employee['first_name'] . ' ' . $employee['last_name'],
                'username' => $username,
                'password' => $temporaryPassword,
            ];
        }
        db()->commit();
        if ($createdCredentials) {
            $_SESSION['employee_login_credentials'] = $createdCredentials;
            log_activity('employee_accounts_created', 'Created ' . count($createdCredentials) . ' employee login accounts');
            redirect(APP_URL . '/settings/users.php', count($createdCredentials) . ' employee login accounts created. Copy the temporary credentials below.', 'success');
        }
        redirect(APP_URL . '/settings/users.php', 'All active employees already have a login account.', 'info');
    } catch (Throwable $error) {
        if (db()->inTransaction()) db()->rollBack();
        redirect(APP_URL . '/settings/users.php', 'Could not create employee accounts. Check for duplicate employee emails and try again.', 'error');
    }
}

$employeeLoginCredentials = $_SESSION['employee_login_credentials'] ?? [];

// Pagination
$page = max(1, input_int('page', 1));
$perPage = DEFAULT_PAGE_SIZE;
$search = trim(input('search', ''));
$roleFilter = input('role', '');

// Build WHERE clause
$where = 'WHERE 1=1';
$params = [];

if ($search) {
    $where .= ' AND (username LIKE ? OR email LIKE ?)';
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm];
}

if ($roleFilter) {
    $where .= ' AND role = ?';
    $params[] = $roleFilter;
}

// Count total
$countSql = "SELECT COUNT(*) as total FROM users {$where}";
$total = (int) db_select_one($countSql, $params)['total'];

// Pagination
$pagination = paginate($total, $page, $perPage);

// Get users
$sql = "SELECT * FROM users {$where} ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $pagination['per_page'];
$params[] = $pagination['offset'];

$users = db_select($sql, $params);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">User Management</h1>
        <p class="text-muted mb-0">Manage administrators, HR, and employee sign-in accounts</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-plus-circle me-2"></i> Add User
    </button>
</div>

<div class="card mb-4 border-primary-subtle">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h2 class="h5 mb-1">Employee Leave Logins</h2>
            <p class="text-muted mb-0">Create a separate employee account for every active employee who does not yet have one. Employees must change the temporary password at first sign-in.</p>
        </div>
        <form method="POST" action="<?= APP_URL ?>/settings/users.php" onsubmit="return confirm('Create login accounts for all active employees without an employee login? Temporary passwords will be shown once.');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_employee_logins">
            <button type="submit" class="btn btn-primary"><i class="bi bi-person-plus me-2"></i>Create Employee Logins</button>
        </form>
    </div>
</div>

<?php if ($employeeLoginCredentials): ?>
<div class="alert alert-warning">
    <div class="d-flex justify-content-between align-items-start gap-3">
        <div><strong>Temporary passwords — share each one privately.</strong> They are shown only in this session. Employees must set a new password when they sign in.</div>
        <form method="POST" action="<?= APP_URL ?>/settings/users.php" class="flex-shrink-0">
            <?= csrf_field() ?><input type="hidden" name="action" value="hide_employee_credentials">
            <button class="btn btn-sm btn-outline-dark" type="submit">Hide</button>
        </form>
    </div>
    <div class="table-responsive mt-3">
        <table class="table table-sm table-bordered bg-white mb-0">
            <thead><tr><th>Employee</th><th>Employee ID</th><th>Username</th><th>Temporary Password</th></tr></thead>
            <tbody><?php foreach ($employeeLoginCredentials as $credential): ?>
                <tr><td><?= e($credential['name']) ?></td><td><?= e($credential['employee_id']) ?></td><td><code><?= e($credential['username']) ?></code></td><td><code><?= e($credential['password']) ?></code></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="search-filter-bar">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label visually-hidden">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="search" placeholder="Search users..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-2">
            <label class="form-label visually-hidden">Role</label>
            <select class="form-select" name="role">
                <option value="">All Roles</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="hr" <?= $roleFilter === 'hr' ? 'selected' : '' ?>>HR</option>
                <option value="employee" <?= $roleFilter === 'employee' ? 'selected' : '' ?>>Employee</option>
            </select>
        </div>
        <div class="col-md-6 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            <a href="<?= APP_URL ?>/settings/users.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i>
            </a>
        </div>
    </form>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($users)): ?>
            <div class="empty-state">
                <i class="bi bi-people"></i>
                <h5>No Users Found</h5>
                <p><?= $search || $roleFilter ? 'Try adjusting your filters' : 'No users in the system' ?></p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): 
                            $isCurrentUser = $user['id'] === $_SESSION['user_id'];
                        ?>
                        <tr>
                            <td class="fw-medium"><?= e($user['username']) ?></td>
                            <td><?= e($user['email']) ?></td>
                            <td><?= role_badge($user['role']) ?></td>
                            <td><?= status_badge($user['status']) ?></td>
                            <td><?= $user['last_login'] ? format_datetime($user['last_login']) : '<span class="text-muted">Never</span>' ?></td>
                            <td><?= format_date($user['created_at']) ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-secondary" onclick="editUser(<?= htmlspecialchars(json_encode($user, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-outline-primary" onclick="resetPassword(<?= $user['id'] ?>)" title="Reset Password">
                                        <i class="bi bi-key"></i>
                                    </button>
                                    <?php if (!$isCurrentUser): ?>
                                    <form action="<?= APP_URL ?>/settings/user-toggle.php" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                        <button type="submit" class="btn btn-outline-<?= $user['status'] === 'active' ? 'warning' : 'success' ?>" title="<?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?>">
                                            <i class="bi bi-<?= $user['status'] === 'active' ? 'person-x' : 'person-check' ?>"></i>
                                        </button>
                                    </form>
                                    <form action="<?= APP_URL ?>/settings/user-delete.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this user? This cannot be undone.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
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
                <?= pagination_links($pagination, APP_URL . '/settings/users.php', ['search' => $search, 'role' => $roleFilter]) ?>
                <div class="text-muted small mt-2">
                    Showing <?= $pagination['offset'] + 1 ?> to <?= min($pagination['offset'] + $pagination['per_page'], $total) ?> of <?= $total ?> users
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= APP_URL ?>/settings/user-add.php" novalidate>
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Add User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="username" required maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password" required minlength="8">
                        <div class="form-text">Minimum 8 characters</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" name="role" required>
                            <option value="hr">HR</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3 form-check">
                        <input class="form-check-input" type="checkbox" name="status" id="status" checked>
                        <label class="form-check-label" for="status">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= APP_URL ?>/settings/user-edit.php" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="edit_user_id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="username" id="edit_username" required maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" id="edit_email" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select" name="role" id="edit_role" required>
                            <option value="hr">HR</option>
                            <option value="admin">Admin</option>
                            <option value="employee">Employee</option>
                        </select>
                    </div>
                    <div class="mb-3 form-check">
                        <input class="form-check-input" type="checkbox" name="status" id="edit_status">
                        <label class="form-check-label" for="edit_status">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
function editUser(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_status').checked = user.status === 'active';
    
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}

function resetPassword(userId) {
    if (confirm('Reset password for this user? A temporary password will be generated.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?= APP_URL ?>/settings/user-reset-password.php';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?= CSRF_TOKEN ?>">
            <input type="hidden" name="id" value="${userId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
