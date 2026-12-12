<?php
/**
 * Add Salary Structure
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Add Salary Structure';

$errors = [];
$formData = [
    'employee_id' => '',
    'designation_id' => '',
    'basic_salary' => 0,
    'hra' => 0,
    'transport_allowance' => 0,
    'medical_allowance' => 0,
    'other_allowance' => 0,
    'pf_deduction' => 0,
    'tax_deduction' => 0,
    'other_deduction' => 0,
    'effective_from' => date('Y-m-d'),
];

// Get active employees without current salary structure
$employees = db_select(
    'SELECT e.id, e.employee_id, e.first_name, e.last_name, d.name as department_name, dg.name as designation_name
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN designations dg ON e.designation_id = dg.id
     WHERE e.status = "active"
     AND NOT EXISTS (
         SELECT 1 FROM salary_structures ss 
         WHERE ss.employee_id = e.id AND ss.effective_from <= CURDATE()
     )
     ORDER BY e.first_name'
);

// Get all employees for dropdown (including those with structures)
$allEmployees = db_select(
    'SELECT e.id, e.employee_id, e.first_name, e.last_name, d.name as department_name, dg.name as designation_name
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN designations dg ON e.designation_id = dg.id
     WHERE e.status = "active"
     ORDER BY e.first_name'
);

// Get designations
$designations = db_select('SELECT id, name FROM designations ORDER BY name');

if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $formData = [
            'employee_id' => input_int('employee_id'),
            'designation_id' => input_int('designation_id') ?: null,
            'basic_salary' => input_float('basic_salary'),
            'hra' => input_float('hra'),
            'transport_allowance' => input_float('transport_allowance'),
            'medical_allowance' => input_float('medical_allowance'),
            'other_allowance' => input_float('other_allowance'),
            'pf_deduction' => input_float('pf_deduction'),
            'tax_deduction' => input_float('tax_deduction'),
            'other_deduction' => input_float('other_deduction'),
            'effective_from' => input('effective_from'),
        ];
        
        if (!$formData['employee_id']) {
            $errors['employee_id'] = 'Employee is required';
        } else {
            // Check if employee already has active structure
            $existing = db_select_one(
                'SELECT id FROM salary_structures WHERE employee_id = ? AND effective_from <= CURDATE()',
                [$formData['employee_id']]
            );
            if ($existing) {
                $errors['employee_id'] = 'Employee already has an active salary structure';
            }
        }
        
        if (!$formData['effective_from'] || !validate_date($formData['effective_from'])) {
            $errors['effective_from'] = 'Valid effective date is required';
        }
        
        // Validate numeric fields
        $numericFields = ['basic_salary', 'hra', 'transport_allowance', 'medical_allowance', 'other_allowance', 'pf_deduction', 'tax_deduction', 'other_deduction'];
        foreach ($numericFields as $field) {
            if ($formData[$field] < 0) {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' cannot be negative';
            }
        }
        
        if (empty($errors)) {
            db_insert('salary_structures', $formData);
            
            log_activity('salary_structure_create', "Created salary structure for employee ID {$formData['employee_id']}");
            
            redirect(APP_URL . '/payroll/structure.php', 'Salary structure created successfully', 'success');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Add Salary Structure</h1>
        <p class="text-muted mb-0">Create a new salary structure for an employee</p>
    </div>
    <a href="<?= APP_URL ?>/payroll/structure.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i> Back
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-xl-10">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-sliders me-2"></i>Salary Structure Details</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" novalidate>
                    <?= csrf_field() ?>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="employee_id" class="form-label">Employee <span class="text-danger">*</span></label>
                            <select class="form-select <?= isset($errors['employee_id']) ? 'is-invalid' : '' ?>" id="employee_id" name="employee_id" required>
                                <option value="">Select Employee</option>
                                <?php foreach ($allEmployees as $emp): ?>
                                <option value="<?= $emp['id'] ?>" <?= $formData['employee_id'] == $emp['id'] ? 'selected' : '' ?>>
                                    <?= e($emp['employee_id'] . ' - ' . $emp['first_name'] . ' ' . $emp['last_name'] . ' (' . $emp['department_name'] . ' - ' . $emp['designation_name'] . ')') ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['employee_id'])): ?>
                                <div class="invalid-feedback"><?= e($errors['employee_id']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="designation_id" class="form-label">Designation (Optional)</label>
                            <select class="form-select" id="designation_id" name="designation_id">
                                <option value="">Select Designation</option>
                                <?php foreach ($designations as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= $formData['designation_id'] == $d['id'] ? 'selected' : '' ?>>
                                    <?= e($d['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="effective_from" class="form-label">Effective From <span class="text-danger">*</span></label>
                            <input type="date" class="form-control <?= isset($errors['effective_from']) ? 'is-invalid' : '' ?>" id="effective_from" name="effective_from" value="<?= e($formData['effective_from']) ?>" required>
                            <?php if (isset($errors['effective_from'])): ?>
                                <div class="invalid-feedback"><?= e($errors['effective_from']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    <h6 class="mb-3">Earnings</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="basic_salary" class="form-label">Basic Salary <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" class="form-control <?= isset($errors['basic_salary']) ? 'is-invalid' : '' ?>" id="basic_salary" name="basic_salary" value="<?= $formData['basic_salary'] ?>" min="0" step="0.01" required>
                            </div>
                            <?php if (isset($errors['basic_salary'])): ?>
                                <div class="invalid-feedback"><?= e($errors['basic_salary']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4">
                            <label for="hra" class="form-label">HRA</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" class="form-control" id="hra" name="hra" value="<?= $formData['hra'] ?>" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="transport_allowance" class="form-label">Transport Allowance</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" class="form-control" id="transport_allowance" name="transport_allowance" value="<?= $formData['transport_allowance'] ?>" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="medical_allowance" class="form-label">Medical Allowance</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" class="form-control" id="medical_allowance" name="medical_allowance" value="<?= $formData['medical_allowance'] ?>" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="other_allowance" class="form-label">Other Allowance</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" class="form-control" id="other_allowance" name="other_allowance" value="<?= $formData['other_allowance'] ?>" min="0" step="0.01">
                            </div>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    <h6 class="mb-3">Deductions</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="pf_deduction" class="form-label">PF Deduction</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" class="form-control" id="pf_deduction" name="pf_deduction" value="<?= $formData['pf_deduction'] ?>" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="tax_deduction" class="form-label">Tax Deduction</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" class="form-control" id="tax_deduction" name="tax_deduction" value="<?= $formData['tax_deduction'] ?>" min="0" step="0.01">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="other_deduction" class="form-label">Other Deduction</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" class="form-control" id="other_deduction" name="other_deduction" value="<?= $formData['other_deduction'] ?>" min="0" step="0.01">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Calculated Summary -->
                    <div class="card bg-light mb-4">
                        <div class="card-body">
                            <h6 class="mb-3">Calculated Summary</h6>
                            <div class="row g-2" id="salarySummary">
                                <div class="col-md-3">
                                    <label class="form-label small text-muted">Basic</label>
                                    <div class="fw-medium" id="sumBasic">₹0.00</div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-muted">Total Allowances</label>
                                    <div class="fw-medium text-success" id="sumAllowances">₹0.00</div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-muted">Gross Salary</label>
                                    <div class="fw-bold" id="sumGross">₹0.00</div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-muted">Total Deductions</label>
                                    <div class="fw-medium text-danger" id="sumDeductions">₹0.00</div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-muted">Net Salary</label>
                                    <div class="fw-bold text-primary fs-5" id="sumNet">₹0.00</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= APP_URL ?>/payroll/structure.php" class="btn btn-outline-secondary">
                            <i class="bi bi-x-circle me-2"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i> Save Salary Structure
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Auto-calculate summary
function calculateSummary() {
    const basic = parseFloat(document.getElementById('basic_salary').value) || 0;
    const hra = parseFloat(document.getElementById('hra').value) || 0;
    const transport = parseFloat(document.getElementById('transport_allowance').value) || 0;
    const medical = parseFloat(document.getElementById('medical_allowance').value) || 0;
    const otherAllow = parseFloat(document.getElementById('other_allowance').value) || 0;
    const pf = parseFloat(document.getElementById('pf_deduction').value) || 0;
    const tax = parseFloat(document.getElementById('tax_deduction').value) || 0;
    const otherDed = parseFloat(document.getElementById('other_deduction').value) || 0;
    
    const allowances = hra + transport + medical + otherAllow;
    const gross = basic + allowances;
    const deductions = pf + tax + otherDed;
    const net = gross - deductions;
    
    document.getElementById('sumBasic').textContent = formatCurrency(basic);
    document.getElementById('sumAllowances').textContent = formatCurrency(allowances);
    document.getElementById('sumGross').textContent = formatCurrency(gross);
    document.getElementById('sumDeductions').textContent = formatCurrency(deductions);
    document.getElementById('sumNet').textContent = formatCurrency(net);
}

['basic_salary', 'hra', 'transport_allowance', 'medical_allowance', 'other_allowance', 'pf_deduction', 'tax_deduction', 'other_deduction'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', calculateSummary);
});

// Initialize
calculateSummary();
</script>