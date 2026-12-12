<?php
/**
 * Edit Leave Balance
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Edit Leave Balance';

$employeeId = input_int('employee_id');
$year = input_int('year', leave_year_for_date(date('Y-m-d')));

if (!$employeeId) {
    redirect(APP_URL . '/leaves/balances.php?year=' . $year, 'Invalid employee ID', 'error');
}

$employee = db_select_one('SELECT e.*, d.name as department_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id WHERE e.id = ?', [$employeeId]);

if (!$employee) {
    redirect(APP_URL . '/leaves/balances.php?year=' . $year, 'Employee not found', 'error');
}

// Get leave types
$leaveTypes = db_select(
    "SELECT id, name, default_days FROM leave_types WHERE is_active = TRUE
     AND (LOWER(name) <> 'maternity leave' OR ? = 'female') ORDER BY name",
    [strtolower((string) ($employee['gender'] ?? ''))]
);

// Get current balances
$balances = db_select(
    'SELECT * FROM leave_balances WHERE employee_id = ? AND year = ?',
    [$employeeId, $year]
);

$balanceLookup = [];
foreach ($balances as $bal) {
    $balanceLookup[$bal['leave_type_id']] = $bal;
}

$errors = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        foreach ($leaveTypes as $lt) {
            $allocated = input_int('allocated_' . $lt['id'], $lt['default_days']);
            $carried = input_int('carried_' . $lt['id'], 0);
            $used = input_int('used_' . $lt['id'], 0);
            
            if ($allocated < 0 || $carried < 0 || $used < 0) {
                $errors[$lt['id']] = 'Values cannot be negative';
                continue;
            }
            
            if (isset($balanceLookup[$lt['id']])) {
                db_update('leave_balances', [
                    'allocated_days' => $allocated,
                    'carried_forward' => $carried,
                    'used_days' => $used,
                ], 'id = ?', [$balanceLookup[$lt['id']]['id']]);
            } else {
                db_insert('leave_balances', [
                    'employee_id' => $employeeId,
                    'leave_type_id' => $lt['id'],
                    'year' => $year,
                    'allocated_days' => $allocated,
                    'carried_forward' => $carried,
                    'used_days' => $used,
                ]);
            }
        }
        
        log_activity('leave_balance_update', "Updated leave balances for {$employee['employee_id']} ({$employee['first_name']} {$employee['last_name']}) for {$year}");
        
        redirect(APP_URL . '/leaves/balances.php?year=' . $year, 'Leave balances updated successfully', 'success');
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Edit Leave Balance</h1>
        <p class="text-muted mb-0"><?= e($employee['first_name'] . ' ' . $employee['last_name']) ?> • <?= e($employee['employee_id']) ?> • <?= $year ?></p>
    </div>
    <a href="<?= APP_URL ?>/leaves/balances.php?year=<?= $year ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i> Back
    </a>
</div>

<form method="POST" action="" novalidate>
    <?= csrf_field() ?>
    
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Leave Balances for <?= $year ?></h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Leave Type</th>
                            <th class="text-center">Allocated Days</th>
                            <th class="text-center">Carried Forward</th>
                            <th class="text-center">Used Days</th>
                            <th class="text-center">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leaveTypes as $lt): 
                            $bal = $balanceLookup[$lt['id']] ?? null;
                            $allocated = $bal['allocated_days'] ?? $lt['default_days'];
                            $carried = $bal['carried_forward'] ?? 0;
                            $used = $bal['used_days'] ?? 0;
                            $balance = $allocated + $carried - $used;
                            $color = $balance < 0 ? 'text-danger' : ($balance === 0 ? 'text-warning' : 'text-success');
                            $ltColor = $lt['color'] ?? '#2563eb';
                        ?>
                        <tr>
                            <td>
                                <span class="badge" style="background-color: <?= $ltColor ?>20; color: <?= $ltColor ?>"><?= e($lt['name']) ?></span>
                            </td>
                            <td class="text-center">
                                <input type="number" class="form-control form-control-sm text-center" name="allocated_<?= $lt['id'] ?>" value="<?= $allocated ?>" min="0" max="365" style="width: 100px;">
                            </td>
                            <td class="text-center">
                                <input type="number" class="form-control form-control-sm text-center" name="carried_<?= $lt['id'] ?>" value="<?= $carried ?>" min="0" max="365" style="width: 100px;">
                            </td>
                            <td class="text-center">
                                <input type="number" class="form-control form-control-sm text-center" name="used_<?= $lt['id'] ?>" value="<?= $used ?>" min="0" max="365" style="width: 100px;">
                            </td>
                            <td class="text-center">
                                <span class="fw-bold <?= $color ?>" id="balance_<?= $lt['id'] ?>"><?= $balance ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <div class="d-flex justify-content-end gap-2">
                <a href="<?= APP_URL ?>/leaves/balances.php?year=<?= $year ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-x-circle me-2"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Auto-calculate balance
document.querySelectorAll('input[name^="allocated_"], input[name^="carried_"], input[name^="used_"]').forEach(input => {
    input.addEventListener('input', function() {
        const id = this.name.split('_')[1];
        const allocated = parseInt(document.querySelector(`input[name="allocated_${id}"]`).value) || 0;
        const carried = parseInt(document.querySelector(`input[name="carried_${id}"]`).value) || 0;
        const used = parseInt(document.querySelector(`input[name="used_${id}"]`).value) || 0;
        const balance = allocated + carried - used;
        
        const balanceEl = document.getElementById(`balance_${id}`);
        if (balanceEl) {
            balanceEl.textContent = balance;
            balanceEl.className = 'fw-bold ' + (balance < 0 ? 'text-danger' : (balance === 0 ? 'text-warning' : 'text-success'));
        }
    });
});
</script>
