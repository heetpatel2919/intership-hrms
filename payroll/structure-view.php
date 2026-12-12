<?php
/**
 * View Salary Structure
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$structureId = input_int('id');
if (!$structureId) {
    redirect(APP_URL . '/payroll/structure.php', 'Invalid structure ID', 'error');
}

$structure = db_select_one(
    'SELECT ss.*, e.employee_id, e.first_name, e.last_name, e.email, d.name as department_name, dg.name as designation_name
     FROM salary_structures ss
     JOIN employees e ON ss.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN designations dg ON e.designation_id = dg.id
     WHERE ss.id = ?',
    [$structureId]
);

if (!$structure) {
    redirect(APP_URL . '/payroll/structure.php', 'Salary structure not found', 'error');
}

$pageTitle = 'Salary Structure Details';

$allowances = $structure['hra'] + $structure['transport_allowance'] + $structure['medical_allowance'] + $structure['other_allowance'];
$deductions = $structure['pf_deduction'] + $structure['tax_deduction'] + $structure['other_deduction'];
$gross = $structure['basic_salary'] + $allowances;
$net = $gross - $deductions;

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Salary Structure Details</h1>
        <p class="text-muted mb-0"><?= e($structure['first_name'] . ' ' . $structure['last_name']) ?> • <?= e($structure['employee_id']) ?></p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/payroll/structure-edit.php?id=<?= $structureId ?>" class="btn btn-outline-primary">
            <i class="bi bi-pencil me-2"></i> Edit
        </a>
        <a href="<?= APP_URL ?>/payroll/structure.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i> Back
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <!-- Employee Info -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person me-2"></i>Employee Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Employee ID</label>
                        <div class="fw-medium"><?= e($structure['employee_id']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Name</label>
                        <div class="fw-medium"><?= e($structure['first_name'] . ' ' . $structure['last_name']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Email</label>
                        <div class="fw-medium"><?= e($structure['email']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Department</label>
                        <div class="fw-medium"><?= e($structure['department_name'] ?? '-') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Designation</label>
                        <div class="fw-medium"><?= e($structure['designation_name'] ?? '-') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Effective From</label>
                        <div class="fw-medium"><?= format_date($structure['effective_from']) ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Earnings -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-plus-circle me-2 text-success"></i>Earnings</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Basic Salary</label>
                        <div class="fw-medium"><?= format_currency($structure['basic_salary']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">HRA</label>
                        <div class="fw-medium"><?= format_currency($structure['hra']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Transport Allowance</label>
                        <div class="fw-medium"><?= format_currency($structure['transport_allowance']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Medical Allowance</label>
                        <div class="fw-medium"><?= format_currency($structure['medical_allowance']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Other Allowance</label>
                        <div class="fw-medium"><?= format_currency($structure['other_allowance']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Total Allowances</label>
                        <div class="fw-bold text-success"><?= format_currency($allowances) ?></div>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-medium">Gross Salary</span>
                    <span class="fw-bold fs-5"><?= format_currency($gross) ?></span>
                </div>
            </div>
        </div>
        
        <!-- Deductions -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-dash-circle me-2 text-danger"></i>Deductions</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">PF Deduction</label>
                        <div class="fw-medium"><?= format_currency($structure['pf_deduction']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Tax Deduction</label>
                        <div class="fw-medium"><?= format_currency($structure['tax_deduction']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Other Deduction</label>
                        <div class="fw-medium"><?= format_currency($structure['other_deduction']) ?></div>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-medium">Total Deductions</span>
                    <span class="fw-bold text-danger"><?= format_currency($deductions) ?></span>
                </div>
            </div>
        </div>
        
        <!-- Net Salary Summary -->
        <div class="card bg-primary bg-opacity-10 border-primary">
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-md-4">
                        <div class="fw-medium text-muted">Gross Salary</div>
                        <div class="fw-bold"><?= format_currency($gross) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="fw-medium text-danger">Deductions</div>
                        <div class="fw-bold text-danger"><?= format_currency($deductions) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="fw-medium text-success">Net Salary</div>
                        <div class="fw-bold text-success fs-4"><?= format_currency($net) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4">
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/payroll/structure-edit.php?id=<?= $structureId ?>" class="btn btn-primary">
                        <i class="bi bi-pencil me-2"></i> Edit Structure
                    </a>
                    <a href="<?= APP_URL ?>/payroll/generate.php?employee_id=<?= $structure['employee_id'] ?>" class="btn btn-outline-success">
                        <i class="bi bi-currency-rupee me-2"></i> Generate Payroll
                    </a>
                    <a href="<?= APP_URL ?>/employees/view.php?id=<?= $structure['employee_id'] ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-person me-2"></i> View Employee
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>