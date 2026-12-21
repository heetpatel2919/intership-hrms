<?php
/** Admin-only employee data archive and offboarding. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
ensure_employee_login_schema();
ensure_holiday_employee_scope_column();
$employeeId = input_int('id');
$targetStatus = input('status', 'inactive');
if (!in_array($targetStatus, ['inactive', 'terminated'], true)) $targetStatus = 'inactive';
$employee = $employeeId ? db_select_one('SELECT id, employee_id, first_name, last_name, status, profile_photo, employee_user_id FROM employees WHERE id = ?', [$employeeId]) : null;
if (!$employee) redirect(APP_URL . '/employees/', 'Employee not found.', 'error');

if (is_post()) {
    if (!verify_csrf()) redirect(APP_URL . '/employees/', 'Invalid CSRF token.', 'error');
    $action = input('offboard_action');
    if (!in_array($action, ['deactivate', 'delete'], true)) {
        redirect(APP_URL . '/employees/offboard.php?id=' . $employeeId . '&status=' . $targetStatus, 'Choose deactivation or permanent deletion.', 'error');
    }
    if ($action === 'deactivate') {
        db_update('employees', ['status' => $targetStatus], 'id = ?', [$employeeId]);
        log_activity('employee_deactivate', 'Deactivated employee ' . $employee['employee_id']);
        redirect(APP_URL . '/employees/', 'Employee deactivated. Historical records have been retained.', 'success');
    }
    if (input('confirm_archive') !== '1') {
        redirect(APP_URL . '/employees/offboard.php?id=' . $employeeId . '&status=' . $targetStatus, 'Confirm that you have saved the employee archive before continuing.', 'error');
    }

    try {
        db()->beginTransaction();
        // Permanent deletion removes employee-linked business records.
        foreach (['attendance', 'payroll', 'salary_structures', 'leave_applications', 'leave_balances', 'holidays'] as $table) {
            db_delete($table, 'employee_id = ?', [$employeeId]);
        }
        if (!empty($employee['employee_user_id'])) {
            db_delete('scheduled_reports', 'created_by = ?', [$employee['employee_user_id']]);
            db_delete('activity_logs', 'user_id = ?', [$employee['employee_user_id']]);
            db_update('employees', ['employee_user_id' => null], 'id = ?', [$employeeId]);
            db_delete('users', 'id = ? AND role = "employee"', [$employee['employee_user_id']]);
        }

        db_delete('employees', 'id = ?', [$employeeId]);
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('Employee offboarding failed: ' . $e->getMessage());
        redirect(APP_URL . '/employees/offboard.php?id=' . $employeeId . '&status=' . $targetStatus, 'Could not complete employee offboarding. No changes were saved.', 'error');
    }

    if (!empty($employee['profile_photo'])) delete_upload($employee['profile_photo']);
    log_activity('employee_permanently_deleted', 'Completed employee offboarding for ' . $employee['employee_id']);
    redirect(APP_URL . '/employees/', 'Employee and associated data permanently deleted.', 'success');
}

$pageTitle = 'Employee Offboarding';
include __DIR__ . '/../includes/header.php';
$employeeName = $employee['first_name'] . ' ' . $employee['last_name'];
?>
<div class="d-flex justify-content-between align-items-start mb-4">
    <div><h1 class="h3 mb-1">Employee Offboarding</h1><p class="text-muted mb-0"><?= e($employeeName) ?> · <?= e($employee['employee_id']) ?></p></div>
    <a class="btn btn-outline-secondary" href="<?= APP_URL ?>/employees/"><i class="bi bi-arrow-left me-1"></i> Back</a>
</div>
<div class="card shadow-sm mb-4"><div class="card-header"><h2 class="h5 mb-0">1. Save the employee archive</h2></div>
    <div class="card-body">
        <p>Download the employee records before proceeding. Excel is best for sorting and analysis; PDF is convenient for reading and printing. Both include the employee profile, attendance, payroll, leave, salary history, employee-specific holidays, and account activity. Passwords are never included.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="<?= APP_URL ?>/employees/archive.php?id=<?= (int) $employeeId ?>&format=xlsx"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Download Excel workbook</a>
            <a class="btn btn-outline-primary" href="<?= APP_URL ?>/employees/archive.php?id=<?= (int) $employeeId ?>&format=pdf"><i class="bi bi-file-earmark-pdf me-2"></i>Download PDF</a>
        </div>
    </div>
</div>
<div class="card shadow-sm border-warning"><div class="card-header"><h2 class="h5 mb-0">2. Choose an offboarding action</h2></div>
    <div class="card-body">
        <p><strong>Deactivate</strong> keeps the employee profile and historical records. <strong>Delete permanently</strong> removes the profile, login and linked records and cannot be undone.</p>
        <form method="POST">
            <?= csrf_field() ?>
            <button class="btn btn-warning mb-3" name="offboard_action" value="deactivate" type="submit" onclick="return confirm('Deactivate this employee and retain their history?')">Deactivate employee</button>
            <div class="alert alert-warning">Permanent deletion removes attendance, payroll, leave, salary and linked account records.</div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" value="1" id="confirm_archive" name="confirm_archive" onchange="document.getElementById('delete_employee').disabled = !this.checked"><label class="form-check-label" for="confirm_archive">I have downloaded and saved the employee archive.</label></div>
            <button class="btn btn-danger" id="delete_employee" name="offboard_action" value="delete" type="submit" disabled onclick="return confirm('Permanently delete this employee and linked records?')">Permanently delete employee and data</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
