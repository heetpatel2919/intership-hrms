<?php
/**
 * Generate Payroll
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

require_login();
require_hr();
ensure_payroll_increment_column();

$pageTitle = 'Generate Payroll';
$pageScripts = ['payroll-generate'];

// Get month/year from query or default to current
$month = input_int('month', date('m'));
$year = input_int('year', date('Y'));
$employeeId = input_int('employee_id', 0);

if ($month < 1 || $month > 12) $month = date('m');
if ($year < 2020 || $year > 2030) $year = date('Y');

$monthName = date('F Y', mktime(0, 0, 0, $month, 1, $year));

$errors = [];
$success = false;
$generatedCount = 0;
$notifyRecipients = [];

// Get employees with salary structures
$where = 'WHERE e.status = "active"';
$params = [];

if ($employeeId) {
    $where .= ' AND e.id = ?';
    $params[] = $employeeId;
}

// Select the latest salary structure effective by the end of the selected pay period.
$periodEnd = date('Y-m-t', mktime(0, 0, 0, $month, 1, $year));
$employees = db_select(
    "SELECT e.*,
            ss.basic_salary, ss.hra, ss.transport_allowance, ss.medical_allowance,
            ss.other_allowance, ss.pf_deduction, ss.tax_deduction, ss.other_deduction,
            ss.effective_from AS salary_effective_from,
            d.name as department_name, dg.name as designation_name
     FROM employees e
     JOIN salary_structures ss ON ss.employee_id = e.id
       AND ss.effective_from <= ?
       AND NOT EXISTS (
           SELECT 1 FROM salary_structures newer
           WHERE newer.employee_id = ss.employee_id
             AND newer.effective_from <= ?
             AND (newer.effective_from > ss.effective_from
                  OR (newer.effective_from = ss.effective_from AND newer.id > ss.id))
       )
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN designations dg ON e.designation_id = dg.id
     {$where}
     ORDER BY e.first_name",
    array_merge([$periodEnd, $periodEnd], $params)
);

// Check existing payroll for this month
$existingPayroll = [];
if (!empty($employees)) {
    $empIds = array_column($employees, 'id');
    $placeholders = implode(',', array_fill(0, count($empIds), '?'));
    $existing = db_select(
        "SELECT employee_id, status FROM payroll WHERE employee_id IN ($placeholders) AND month = ? AND year = ?",
        array_merge($empIds, [$month, $year])
    );
    foreach ($existing as $ex) {
        $existingPayroll[$ex['employee_id']] = $ex['status'];
    }
}

if (is_post() && input('action') === 'generate') {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $selectedEmployees = input_array('employees');
        $overrideExisting = input('override_existing') ? true : false;
        
        if (empty($selectedEmployees)) {
            $errors['employees'] = 'Please select at least one employee';
        } else {
            db()->beginTransaction();
            try {
                foreach ($selectedEmployees as $empId) {
                    $empId = (int) $empId;
                    $emp = null;
                    foreach ($employees as $e) {
                        if ($e['id'] == $empId) {
                            $emp = $e;
                            break;
                        }
                    }
                    
                    if (!$emp) continue;
                    
                    // Check if already exists
                    $exists = isset($existingPayroll[$empId]);
                    if ($exists && !$overrideExisting) {
                        continue; // Skip
                    }
                    if ($exists && $existingPayroll[$empId] === 'paid') {
                        continue; // Never overwrite a paid payroll record.
                    }
                    
                    // Calculate salary
                    $allowances = $emp['hra'] + $emp['transport_allowance'] + $emp['medical_allowance'] + $emp['other_allowance'];
                    $increment = payroll_service_increment($emp['date_of_joining'] ?? null, $month, $year);
                    $gross = $emp['basic_salary'] + $allowances + $increment;
                    $attendancePay = payroll_attendance_deduction(
                        (int) $emp['id'], $month, $year, (float) $gross, $emp['date_of_joining'] ?? null
                    );
                    $attendanceDeduction = $attendancePay['deduction'];
                    $deductions = $emp['pf_deduction'] + $emp['tax_deduction'] + $emp['other_deduction'] + $attendanceDeduction;
                    $net = max(0, $gross - $deductions);
                    
                    if ($exists) {
                        // Update existing
                        db_update('payroll', [
                            'basic_salary' => $emp['basic_salary'],
                            'hra' => $emp['hra'],
                            'transport_allowance' => $emp['transport_allowance'],
                            'medical_allowance' => $emp['medical_allowance'],
                            'other_allowance' => $emp['other_allowance'],
                            'increment_amount' => $increment,
                            'pf_deduction' => $emp['pf_deduction'],
                            'tax_deduction' => $emp['tax_deduction'],
                            'other_deduction' => $emp['other_deduction'],
                            'attendance_deduction' => $attendanceDeduction,
                            'gross_salary' => $gross,
                            'net_salary' => $net,
                            'status' => 'pending',
                            'updated_at' => date('Y-m-d H:i:s'),
                        ], 'employee_id = ? AND month = ? AND year = ?', [$empId, $month, $year]);
                    } else {
                        // Insert new
                        db_insert('payroll', [
                            'employee_id' => $empId,
                            'month' => $month,
                            'year' => $year,
                            'basic_salary' => $emp['basic_salary'],
                            'hra' => $emp['hra'],
                            'transport_allowance' => $emp['transport_allowance'],
                            'medical_allowance' => $emp['medical_allowance'],
                            'other_allowance' => $emp['other_allowance'],
                            'increment_amount' => $increment,
                            'pf_deduction' => $emp['pf_deduction'],
                            'tax_deduction' => $emp['tax_deduction'],
                            'other_deduction' => $emp['other_deduction'],
                            'attendance_deduction' => $attendanceDeduction,
                            'gross_salary' => $gross,
                            'net_salary' => $net,
                            'status' => 'pending',
                        ]);
                    }
                    $generatedCount++;
                    if (!$exists) $notifyRecipients[] = (string) $emp['email'];
                }
                
                db()->commit();
                $success = true;
                foreach ($notifyRecipients as $recipient) {
                    hrms_notify('payroll_generated', $recipient, 'Payroll generated', "Your payroll for {$monthName} is available in HRMS.");
                }
                
                log_activity('payroll_generate', "Generated payroll for {$generatedCount} employees for {$monthName}");
            } catch (Exception $e) {
                db()->rollBack();
                $errors['generate'] = 'Failed to generate payroll: ' . $e->getMessage();
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Generate Payroll</h1>
        <p class="text-muted mb-0">Generate monthly payroll for employees</p>
    </div>
    <a href="<?= APP_URL ?>/payroll/" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i> Back
    </a>
</div>

<!-- Month/Year Selector -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="employee_id" value="<?= $employeeId ?>">
            <div class="col-md-3">
                <label class="form-label">Month</label>
                <select class="form-select" name="month">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $month == $m ? 'selected' : '' ?>>
                        <?= date('F', mktime(0,0,0,$m,1)) ?>
                    </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Year</label>
                <select class="form-select" name="year">
                    <?php for ($y = date('Y') + 1; $y >= 2020; $y--): ?>
                    <option value="<?= $y ?>" <?= $year == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Employee (Optional)</label>
                <select class="form-select" name="employee_id">
                    <option value="">All Employees</option>
                    <?php 
                    $allEmps = db_select('SELECT id, employee_id, first_name, last_name FROM employees WHERE status = "active" ORDER BY first_name');
                    foreach ($allEmps as $emp): 
                    ?>
                    <option value="<?= $emp['id'] ?>" <?= $employeeId == $emp['id'] ? 'selected' : '' ?>>
                        <?= e($emp['employee_id'] . ' - ' . $emp['first_name'] . ' ' . $emp['last_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Load Employees</button>
            </div>
        </form>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i>
        Successfully generated payroll for <?= $generatedCount ?> employee(s) for <?= $monthName ?>.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($errors['generate'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?= e($errors['generate']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (empty($employees)): ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-people text-muted" style="font-size: 3rem;"></i>
            <h5 class="mt-3">No Employees with Salary Structures</h5>
            <p class="text-muted">Assign salary structures to employees before generating payroll</p>
            <a href="<?= APP_URL ?>/payroll/structure-add.php" class="btn btn-primary mt-3">Add Salary Structure</a>
        </div>
    </div>
<?php else: ?>
    <!-- Employee Selection -->
    <form method="POST" action="" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="generate">
        <input type="hidden" name="month" value="<?= $month ?>">
        <input type="hidden" name="year" value="<?= $year ?>">
        
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-people me-2"></i>Select Employees (<?= count($employees) ?> found)</h5>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary" onclick="toggleAll(true)">Select All</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="toggleAll(false)">Deselect All</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">
                                    <input type="checkbox" id="selectAll" onchange="toggleCheckboxes(this.checked)">
                                </th>
                                <th>Employee</th>
                                <th>Department</th>
                                <th>Designation</th>
                                <th>Basic</th>
                                <th>Increment</th>
                                <th>Gross</th>
                                <th>Attendance Cut</th>
                                <th>Net</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): 
                                $allowances = $emp['hra'] + $emp['transport_allowance'] + $emp['medical_allowance'] + $emp['other_allowance'];
                                $increment = payroll_service_increment($emp['date_of_joining'] ?? null, $month, $year);
                                $gross = $emp['basic_salary'] + $allowances + $increment;
                                $deductions = $emp['pf_deduction'] + $emp['tax_deduction'] + $emp['other_deduction'];
                                $attendancePay = payroll_attendance_deduction(
                                    (int) $emp['id'], $month, $year, (float) $gross, $emp['date_of_joining'] ?? null
                                );
                                $attendanceDeduction = $attendancePay['deduction'];
                                $net = max(0, $gross - $deductions - $attendanceDeduction);
                                $existing = isset($existingPayroll[$emp['id']]);
                                $alreadyPaid = $existing && $existingPayroll[$emp['id']] === 'paid';
                            ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="employees[]" value="<?= $emp['id'] ?>" class="empCheckbox" <?= $alreadyPaid ? 'disabled' : '' ?>>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar avatar-sm bg-primary-light">
                                            <span class="avatar-text"><?= e(strtoupper($emp['first_name'][0] . $emp['last_name'][0])) ?></span>
                                        </div>
                                        <div>
                                            <div class="fw-medium"><?= e($emp['first_name'] . ' ' . $emp['last_name']) ?></div>
                                            <small class="text-muted"><?= e($emp['employee_id']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($emp['department_name'] ?? '-') ?></td>
                                <td><?= e($emp['designation_name'] ?? '-') ?></td>
                                <td><?= format_currency($emp['basic_salary']) ?></td>
                                <td><?= format_currency($increment) ?></td>
                                <td><?= format_currency($gross) ?></td>
                                <td>
                                    <div><?= format_currency($attendanceDeduction) ?></div>
                                    <small class="text-muted"><?= e((string) $attendancePay['absent_days']) ?> absent, <?= e((string) $attendancePay['half_days']) ?> half day</small>
                                </td>
                                <td class="fw-bold"><?= format_currency($net) ?></td>
                                <td>
                                    <?php if ($alreadyPaid): ?>
                                        <span class="badge bg-warning text-dark">Already Paid</span>
                                    <?php elseif ($existing): ?>
                                        <span class="badge bg-warning text-dark">Already Generated</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Ready</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="override_existing" id="override_existing">
                        <label class="form-check-label" for="override_existing">Recalculate existing unpaid payroll (includes attendance deductions)</label>
                    </div>
                    <button type="submit" class="btn btn-primary" id="generateBtn" disabled>
                        <i class="bi bi-currency-rupee me-2"></i> Generate Payroll (<span id="selectedCount">0</span>)
                    </button>
                </div>
            </div>
        </div>
        <p class="text-muted small mb-4">Attendance deductions use the month’s weekday rate. A full absence deducts one day’s pay; a half day deducts half. Approved leave and weekends are not deducted. For the current month, only completed days are counted.</p>
    </form>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
function toggleCheckboxes(checked) {
    document.querySelectorAll('.empCheckbox:not(:disabled)').forEach(cb => {
        cb.checked = checked;
    });
    updateSelectedCount();
}

function toggleAll(select) {
    document.querySelectorAll('.empCheckbox:not(:disabled)').forEach(cb => {
        cb.checked = select;
    });
    updateSelectedCount();
}

function updateSelectedCount() {
    const count = document.querySelectorAll('.empCheckbox:checked').length;
    document.getElementById('selectedCount').textContent = count;
    document.getElementById('generateBtn').disabled = count === 0;
}

document.querySelectorAll('.empCheckbox').forEach(cb => {
    cb.addEventListener('change', updateSelectedCount);
});

// Initialize
updateSelectedCount();
</script>
