<?php
/** Employee-only payroll history. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$user = current_user();
if (!$user || $user['role'] !== 'employee') {
    redirect(APP_URL . '/payroll/');
}

$employee = db_select_one('SELECT id, employee_id, first_name, last_name FROM employees WHERE employee_user_id = ? AND status = "active"', [$user['id']]);
if (!$employee) {
    redirect(APP_URL . '/employee-dashboard.php', 'No active employee record is linked to your account.', 'error');
}

ensure_payroll_increment_column();
$payrollRecords = db_select(
    'SELECT id, month, year, gross_salary, increment_amount, attendance_deduction, net_salary, status, generated_at
     FROM payroll WHERE employee_id = ? ORDER BY year DESC, month DESC',
    [$employee['id']]
);
$pageTitle = 'My Payroll';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h1 class="h3 mb-1">My Payroll</h1><p class="text-muted mb-0"><?= e($employee['first_name'] . ' ' . $employee['last_name']) ?> · <?= e($employee['employee_id']) ?></p></div>
    <a href="<?= APP_URL ?>/employee-dashboard.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Dashboard</a>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Salary History</h5></div>
    <div class="card-body p-0">
        <?php if (!$payrollRecords): ?>
            <div class="empty-state"><i class="bi bi-currency-rupee"></i><h5>No Payroll Records</h5><p>Your salary records will appear here when payroll is generated.</p></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>Month</th><th>Gross Salary</th><th>Increment</th><th>Attendance Deduction</th><th>Net Salary</th><th>Status</th><th>Salary Slip</th></tr></thead>
                    <tbody>
                    <?php foreach ($payrollRecords as $record): ?>
                        <tr>
                            <td class="text-nowrap"><?= e(date('F Y', mktime(0, 0, 0, (int) $record['month'], 1, (int) $record['year']))) ?></td>
                            <td><?= format_currency($record['gross_salary']) ?></td>
                            <td><?= format_currency($record['increment_amount'] ?? 0) ?></td>
                            <td><?= format_currency($record['attendance_deduction'] ?? 0) ?></td>
                            <td class="fw-semibold"><?= format_currency($record['net_salary']) ?></td>
                            <td><?= status_badge($record['status']) ?></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/payroll/slip.php?id=<?= (int) $record['id'] ?>"><i class="bi bi-file-earmark-text me-1"></i>View</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
