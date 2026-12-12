<?php
/**
 * View Payroll Record
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();
ensure_payroll_increment_column();

$payrollId = input_int('id');
if (!$payrollId) {
    redirect(APP_URL . '/payroll/', 'Invalid payroll ID', 'error');
}

$payroll = db_select_one(
    'SELECT p.*, e.employee_id, e.first_name, e.last_name, e.email, e.phone, d.name as department_name, dg.name as designation_name
     FROM payroll p
     JOIN employees e ON p.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN designations dg ON e.designation_id = dg.id
     WHERE p.id = ?',
    [$payrollId]
);

if (!$payroll) {
    redirect(APP_URL . '/payroll/', 'Payroll record not found', 'error');
}

$pageTitle = 'Payroll Details';

$deductions = $payroll['pf_deduction'] + $payroll['tax_deduction'] + $payroll['other_deduction'] + ($payroll['attendance_deduction'] ?? 0);
$allowances = $payroll['hra'] + $payroll['transport_allowance'] + $payroll['medical_allowance'] + $payroll['other_allowance'];

$user = current_user();
$isAdmin = is_admin();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Payroll Details</h1>
        <p class="text-muted mb-0"><?= e($payroll['first_name'] . ' ' . $payroll['last_name']) ?> • <?= date('F Y', mktime(0,0,0,$payroll['month'],1,$payroll['year'])) ?></p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/payroll/slip.php?id=<?= $payrollId ?>" class="btn btn-primary" target="_blank">
            <i class="bi bi-file-earmark-text me-2"></i> Salary Slip
        </a>
        <?php if ($payroll['status'] === 'pending' && $isAdmin): ?>
        <form method="POST" action="<?= APP_URL ?>/payroll/payment.php" class="d-inline" onsubmit="return confirm('Mark as paid?');">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $payrollId ?>">
            <input type="hidden" name="action" value="mark_paid">
            <button type="submit" class="btn btn-success"><i class="bi bi-check me-2"></i> Mark Paid</button>
        </form>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/payroll/" class="btn btn-outline-secondary">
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
                        <div class="fw-medium"><?= e($payroll['employee_id']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Name</label>
                        <div class="fw-medium"><?= e($payroll['first_name'] . ' ' . $payroll['last_name']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Email</label>
                        <div class="fw-medium"><?= e($payroll['email']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Phone</label>
                        <div class="fw-medium"><?= e($payroll['phone'] ?? '-') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Department</label>
                        <div class="fw-medium"><?= e($payroll['department_name'] ?? '-') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Designation</label>
                        <div class="fw-medium"><?= e($payroll['designation_name'] ?? '-') ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Payroll Details -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-currency-rupee me-2"></i>Payroll Details</h5>
                <span class="badge bg-primary"><?= date('F Y', mktime(0,0,0,$payroll['month'],1,$payroll['year'])) ?></span>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Status</label>
                        <div><?= status_badge($payroll['status']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Generated</label>
                        <div class="fw-medium"><?= format_datetime($payroll['generated_at']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Paid On</label>
                        <div class="fw-medium"><?= $payroll['paid_at'] ? format_datetime($payroll['paid_at']) : '<span class="text-muted">Not paid yet</span>' ?></div>
                    </div>
                </div>
                
                <hr>
                
                <!-- Earnings -->
                <h6 class="mb-3"><i class="bi bi-plus-circle text-success me-2"></i>Earnings</h6>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Basic Salary</label>
                        <div class="fw-medium"><?= format_currency($payroll['basic_salary']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">HRA</label>
                        <div class="fw-medium"><?= format_currency($payroll['hra']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Transport Allowance</label>
                        <div class="fw-medium"><?= format_currency($payroll['transport_allowance']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Medical Allowance</label>
                        <div class="fw-medium"><?= format_currency($payroll['medical_allowance']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Other Allowance</label>
                        <div class="fw-medium"><?= format_currency($payroll['other_allowance']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Service Increment</label>
                        <div class="fw-medium"><?= format_currency($payroll['increment_amount'] ?? 0) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Total Allowances</label>
                        <div class="fw-bold text-success"><?= format_currency($allowances) ?></div>
                    </div>
                </div>
                
                <hr>
                
                <!-- Deductions -->
                <h6 class="mb-3"><i class="bi bi-dash-circle text-danger me-2"></i>Deductions</h6>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">PF Deduction</label>
                        <div class="fw-medium"><?= format_currency($payroll['pf_deduction']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Tax Deduction</label>
                        <div class="fw-medium"><?= format_currency($payroll['tax_deduction']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Other Deduction</label>
                        <div class="fw-medium"><?= format_currency($payroll['other_deduction']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Attendance Deduction (absence and half days)</label>
                        <div class="fw-medium"><?= format_currency($payroll['attendance_deduction'] ?? 0) ?></div>
                    </div>
                </div>
                
                <hr>
                
                <!-- Summary -->
                <div class="row g-3 text-center">
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded">
                            <div class="fw-medium text-muted">Gross Salary</div>
                            <div class="fw-bold"><?= format_currency($payroll['gross_salary']) ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded">
                            <div class="fw-medium text-danger">Total Deductions</div>
                            <div class="fw-bold text-danger"><?= format_currency($deductions) ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-success bg-opacity-10 rounded">
                            <div class="fw-medium text-success">Net Salary</div>
                            <div class="fw-bold text-success fs-4"><?= format_currency($payroll['net_salary']) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4">
        <!-- Actions -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightning me-2"></i>Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/payroll/slip.php?id=<?= $payrollId ?>" class="btn btn-primary" target="_blank">
                        <i class="bi bi-file-earmark-text me-2"></i> View Salary Slip
                    </a>
                    <a href="<?= APP_URL ?>/payroll/slip.php?id=<?= $payrollId ?>&print=1" class="btn btn-outline-primary" target="_blank">
                        <i class="bi bi-printer me-2"></i> Print Salary Slip
                    </a>
                    <?php if ($payroll['status'] === 'pending' && $isAdmin): ?>
                    <form method="POST" action="<?= APP_URL ?>/payroll/payment.php" onsubmit="return confirm('Mark this payroll as paid?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $payrollId ?>">
                        <input type="hidden" name="action" value="mark_paid">
                        <button type="submit" class="btn btn-success w-100"><i class="bi bi-check-circle me-2"></i> Mark as Paid</button>
                    </form>
                    <?php endif; ?>
                    <a href="<?= APP_URL ?>/employees/view.php?id=<?= $payroll['employee_id'] ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-person me-2"></i> View Employee
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Quick Summary -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Summary</h5>
            </div>
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-6">
                        <div class="fw-bold text-primary"><?= format_currency($payroll['basic_salary']) ?></div>
                        <small class="text-muted">Basic</small>
                    </div>
                    <div class="col-6">
                        <div class="fw-bold text-success"><?= format_currency($allowances) ?></div>
                        <small class="text-muted">Allowances</small>
                    </div>
                    <div class="col-6">
                        <div class="fw-bold text-danger"><?= format_currency($deductions) ?></div>
                        <small class="text-muted">Deductions</small>
                    </div>
                    <div class="col-6">
                        <div class="fw-bold text-primary"><?= format_currency($payroll['gross_salary']) ?></div>
                        <small class="text-muted">Gross</small>
                    </div>
                    <div class="col-12">
                        <hr>
                        <div class="fw-bold text-success fs-4"><?= format_currency($payroll['net_salary']) ?></div>
                        <small class="text-muted">Net Pay</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
