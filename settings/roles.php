<?php
/**
 * Roles and Permissions
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$pageTitle = 'Roles & Permissions';

$permissionRows = [
    ['area' => 'Dashboard', 'hr' => true, 'admin' => true],
    ['area' => 'Employees, attendance, leave, and reports', 'hr' => true, 'admin' => true],
    ['area' => 'Payroll and salary structures', 'hr' => true, 'admin' => true],
    ['area' => 'Mark payroll as paid', 'hr' => false, 'admin' => true],
    ['area' => 'Manage user accounts and assign roles', 'hr' => false, 'admin' => true],
    ['area' => 'System, organization, security, and backup settings', 'hr' => false, 'admin' => true],
    ['area' => 'Create, edit, or delete departments and designations', 'hr' => false, 'admin' => true],
];

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Roles & Permissions</h1>
        <p class="text-muted mb-0">See what Admin and HR users can access</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/settings/" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Back</a>
        <a href="<?= APP_URL ?>/settings/users.php" class="btn btn-primary"><i class="bi bi-people me-2"></i>Manage Users</a>
    </div>
</div>

<div class="alert alert-info">
    HRMS currently has two fixed roles. Use <strong>Manage Users</strong> to assign Admin or HR to an account. Permissions are built into the system and cannot be customized individually here.
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Access by role</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Area</th>
                    <th class="text-center">HR</th>
                    <th class="text-center">Admin</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($permissionRows as $permission): ?>
                <tr>
                    <td><?= e($permission['area']) ?></td>
                    <td class="text-center">
                        <?php if ($permission['hr']): ?><span class="badge bg-success">Allowed</span><?php else: ?><span class="text-muted">—</span><?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php if ($permission['admin']): ?><span class="badge bg-success">Allowed</span><?php else: ?><span class="text-muted">—</span><?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
