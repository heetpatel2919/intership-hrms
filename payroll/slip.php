<?php
/**
 * Salary Slip (Printable)
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
$user = current_user();
$isEmployeePortal = $user && $user['role'] === 'employee';
if (!$isEmployeePortal) require_hr();
ensure_payroll_increment_column();

$payrollId = input_int('id');
$isPrint = isset($_GET['print']);

if (!$payrollId) {
    die('Invalid payroll ID');
}

$payroll = db_select_one(
    'SELECT p.*, e.employee_user_id, e.employee_id, e.first_name, e.last_name, e.email, e.phone, e.address, e.date_of_joining, e.date_of_birth, e.gender, d.name as department_name, dg.name as designation_name
     FROM payroll p
     JOIN employees e ON p.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN designations dg ON e.designation_id = dg.id
     WHERE p.id = ?',
    [$payrollId]
);

if (!$payroll) {
    die('Payroll record not found');
}
if ($isEmployeePortal && (int) $payroll['employee_user_id'] !== (int) $user['id']) {
    http_response_code(404);
    exit('Payroll record not found');
}

$deductions = $payroll['pf_deduction'] + $payroll['tax_deduction'] + $payroll['other_deduction'] + ($payroll['attendance_deduction'] ?? 0);
$allowances = $payroll['hra'] + $payroll['transport_allowance'] + $payroll['medical_allowance'] + $payroll['other_allowance'];

$monthName = date('F Y', mktime(0,0,0,$payroll['month'],1,$payroll['year']));
$generatedDate = format_date($payroll['generated_at']);
$paidDate = $payroll['paid_at'] ? format_date($payroll['paid_at']) : 'Not Paid';

$pageTitle = 'Salary Slip - ' . $payroll['employee_id'];

// If print mode, use minimal layout
if ($isPrint) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary Slip - <?= e($payroll['employee_id']) ?> - <?= $monthName ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 12px; line-height: 1.4; color: #333; padding: 20px; }
        .slip-container { max-width: 800px; margin: 0 auto; border: 1px solid #333; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 20px; }
        .company-name { font-size: 22px; font-weight: bold; color: #2563eb; margin-bottom: 5px; }
        .slip-title { font-size: 18px; font-weight: bold; margin: 10px 0; text-transform: uppercase; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 20px; }
        .info-item { padding: 5px 0; }
        .info-label { font-weight: bold; color: #666; font-size: 11px; text-transform: uppercase; }
        .info-value { font-size: 13px; }
        .section { margin-bottom: 20px; }
        .section-title { font-weight: bold; font-size: 14px; border-bottom: 1px solid #333; padding-bottom: 5px; margin-bottom: 10px; color: #2563eb; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f0f0f0; font-weight: bold; font-size: 11px; text-transform: uppercase; }
        td { font-size: 12px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .amount { font-weight: bold; }
        .total-row { background: #f8f9fa; font-weight: bold; }
        .net-row { background: #dcfce7; font-weight: bold; font-size: 14px; }
        .footer { margin-top: 30px; display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .signature { text-align: center; }
        .signature-line { border-top: 1px solid #333; width: 200px; margin: 40px auto 10px; }
        .watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-45deg); font-size: 100px; color: rgba(0,0,0,0.03); z-index: -1; pointer-events: none; }
        @media print { body { padding: 0; } .no-print { display: none !important; } .slip-container { border: none; box-shadow: none; } }
    </style>
</head>
<body>
    <div class="watermark"><?= $payroll['status'] === 'paid' ? 'PAID' : 'PENDING' ?></div>
    <div class="slip-container">
        <div class="header">
            <div class="company-name"><?= e(get_app_setting('organization_company_name', COMPANY_NAME)) ?></div>
            <div><?= e(get_app_setting('organization_company_address', COMPANY_ADDRESS)) ?></div>
            <div><?= e(get_app_setting('organization_company_phone', COMPANY_PHONE)) ?> | <?= e(get_app_setting('organization_company_email', COMPANY_EMAIL)) ?></div>
            <div class="slip-title">Salary Slip</div>
            <div><?= $monthName ?></div>
        </div>
        
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Employee ID</div>
                <div class="info-value"><?= e($payroll['employee_id']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Name</div>
                <div class="info-value"><?= e($payroll['first_name'] . ' ' . $payroll['last_name']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Department</div>
                <div class="info-value"><?= e($payroll['department_name'] ?? '-') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Designation</div>
                <div class="info-value"><?= e($payroll['designation_name'] ?? '-') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Date of Joining</div>
                <div class="info-value"><?= format_date($payroll['date_of_joining']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Pay Period</div>
                <div class="info-value"><?= $monthName ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Generated On</div>
                <div class="info-value"><?= $generatedDate ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Status</div>
                <div class="info-value"><?= ucfirst($payroll['status']) ?></div>
            </div>
        </div>
        
        <div class="section">
            <div class="section-title">EARNINGS</div>
            <table>
                <thead>
                    <tr>
                        <th>Component</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Basic Salary</td>
                        <td class="text-right amount"><?= format_currency($payroll['basic_salary']) ?></td>
                    </tr>
                    <?php if ($payroll['hra'] > 0): ?>
                    <tr>
                        <td>House Rent Allowance (HRA)</td>
                        <td class="text-right amount"><?= format_currency($payroll['hra']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($payroll['transport_allowance'] > 0): ?>
                    <tr>
                        <td>Transport Allowance</td>
                        <td class="text-right amount"><?= format_currency($payroll['transport_allowance']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($payroll['medical_allowance'] > 0): ?>
                    <tr>
                        <td>Medical Allowance</td>
                        <td class="text-right amount"><?= format_currency($payroll['medical_allowance']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($payroll['other_allowance'] > 0): ?>
                    <tr>
                        <td>Other Allowance</td>
                        <td class="text-right amount"><?= format_currency($payroll['other_allowance']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (($payroll['increment_amount'] ?? 0) > 0): ?>
                    <tr>
                        <td>Service Increment</td>
                        <td class="text-right amount"><?= format_currency($payroll['increment_amount']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="total-row">
                        <td>Total Earnings</td>
                        <td class="text-right amount"><?= format_currency($payroll['gross_salary']) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="section">
            <div class="section-title">DEDUCTIONS</div>
            <table>
                <thead>
                    <tr>
                        <th>Component</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($payroll['pf_deduction'] > 0): ?>
                    <tr>
                        <td>Provident Fund (PF)</td>
                        <td class="text-right amount"><?= format_currency($payroll['pf_deduction']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($payroll['tax_deduction'] > 0): ?>
                    <tr>
                        <td>Tax Deduction (TDS)</td>
                        <td class="text-right amount"><?= format_currency($payroll['tax_deduction']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($payroll['other_deduction'] > 0): ?>
                    <tr>
                        <td>Other Deductions</td>
                        <td class="text-right amount"><?= format_currency($payroll['other_deduction']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if (($payroll['attendance_deduction'] ?? 0) > 0): ?>
                    <tr>
                        <td>Attendance Deduction (absence and half days)</td>
                        <td class="text-right amount"><?= format_currency($payroll['attendance_deduction']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="total-row">
                        <td>Total Deductions</td>
                        <td class="text-right amount"><?= format_currency($deductions) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="section">
            <table>
                <tbody>
                    <tr class="net-row">
                        <td>NET SALARY</td>
                        <td class="text-right amount"><?= format_currency($payroll['net_salary']) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="footer">
            <div class="signature">
                <div class="signature-line"></div>
                <div>Employee Signature</div>
            </div>
            <div class="signature">
                <div class="signature-line"></div>
                <div>Authorized Signatory</div>
            </div>
        </div>
        
        <div style="margin-top: 30px; padding-top: 15px; border-top: 1px solid #ddd; font-size: 10px; color: #666; text-align: center;">
            <p>This is a computer-generated salary slip and does not require a signature.</p>
            <p>Generated on <?= date('d M Y') ?> | <?= e(get_app_setting('organization_company_name', COMPANY_NAME)) ?></p>
        </div>
    </div>
    <script>
        window.onload = function() { window.print(); }
    </script>
</body>
</html>
<?php
    exit;
}
?>

<!-- Web View -->
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h1 class="h3 mb-1">Salary Slip</h1>
        <p class="text-muted mb-0"><?= e($payroll['first_name'] . ' ' . $payroll['last_name']) ?> • <?= $monthName ?></p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/payroll/slip.php?id=<?= $payrollId ?>&print=1" class="btn btn-primary" target="_blank">
            <i class="bi bi-printer me-2"></i> Print
        </a>
        <a href="<?= APP_URL ?><?= $isEmployeePortal ? '/payroll/my.php' : '/payroll/view.php?id=' . $payrollId ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i> Back
        </a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-xl-8">
        <div class="card no-print" style="display: none;">
            <div class="card-body text-center py-5">
                <i class="bi bi-file-earmark-text text-muted" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Click "Print" to view the salary slip</h5>
                <p class="text-muted">The salary slip will open in a print preview window</p>
            </div>
        </div>
        
        <!-- Salary Slip Preview -->
        <div class="card border-0 shadow" style="background: white;">
            <div class="p-4" style="font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 13px;">
                <div class="text-center border-bottom pb-4 mb-4" style="border-color: #333;">
                    <h2 class="mb-1" style="color: #2563eb;"><?= e(get_app_setting('organization_company_name', COMPANY_NAME)) ?></h2>
                    <p class="mb-1 small"><?= e(get_app_setting('organization_company_address', COMPANY_ADDRESS)) ?></p>
                    <p class="mb-3 small"><?= e(get_app_setting('organization_company_phone', COMPANY_PHONE)) ?> | <?= e(get_app_setting('organization_company_email', COMPANY_EMAIL)) ?></p>
                    <h4 class="mb-1 text-uppercase" style="letter-spacing: 1px;">Salary Slip</h4>
                    <p class="mb-0 fw-bold"><?= $monthName ?></p>
                </div>
                
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <p class="mb-1 small text-muted">Employee ID</p>
                        <p class="fw-bold"><?= e($payroll['employee_id']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1 small text-muted">Name</p>
                        <p class="fw-bold"><?= e($payroll['first_name'] . ' ' . $payroll['last_name']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1 small text-muted">Department</p>
                        <p><?= e($payroll['department_name'] ?? '-') ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1 small text-muted">Designation</p>
                        <p><?= e($payroll['designation_name'] ?? '-') ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1 small text-muted">Date of Joining</p>
                        <p><?= format_date($payroll['date_of_joining']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1 small text-muted">Pay Period</p>
                        <p class="fw-bold"><?= $monthName ?></p>
                    </div>
                </div>
                
                <h6 class="text-primary border-bottom pb-2 mb-3">EARNINGS</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Component</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Basic Salary</td>
                                <td class="text-end fw-bold"><?= format_currency($payroll['basic_salary']) ?></td>
                            </tr>
                            <?php if ($payroll['hra'] > 0): ?>
                            <tr>
                                <td>House Rent Allowance (HRA)</td>
                                <td class="text-end fw-bold"><?= format_currency($payroll['hra']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($payroll['transport_allowance'] > 0): ?>
                            <tr>
                                <td>Transport Allowance</td>
                                <td class="text-end fw-bold"><?= format_currency($payroll['transport_allowance']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($payroll['medical_allowance'] > 0): ?>
                            <tr>
                                <td>Medical Allowance</td>
                                <td class="text-end fw-bold"><?= format_currency($payroll['medical_allowance']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($payroll['other_allowance'] > 0): ?>
                            <tr>
                                <td>Other Allowance</td>
                                <td class="text-end fw-bold"><?= format_currency($payroll['other_allowance']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr class="table-success">
                                <td class="fw-bold">Total Earnings</td>
                                <td class="text-end fw-bold"><?= format_currency($payroll['gross_salary']) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <h6 class="text-danger border-bottom pb-2 mb-3">DEDUCTIONS</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Component</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($payroll['pf_deduction'] > 0): ?>
                            <tr>
                                <td>Provident Fund (PF)</td>
                                <td class="text-end fw-bold"><?= format_currency($payroll['pf_deduction']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($payroll['tax_deduction'] > 0): ?>
                            <tr>
                                <td>Tax Deduction (TDS)</td>
                                <td class="text-end fw-bold"><?= format_currency($payroll['tax_deduction']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($payroll['other_deduction'] > 0): ?>
                            <tr>
                                <td>Other Deductions</td>
                                <td class="text-end fw-bold"><?= format_currency($payroll['other_deduction']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if (($payroll['attendance_deduction'] ?? 0) > 0): ?>
                            <tr>
                                <td>Attendance Deduction (absence and half days)</td>
                                <td class="text-end fw-bold"><?= format_currency($payroll['attendance_deduction']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr class="table-danger">
                                <td class="fw-bold">Total Deductions</td>
                                <td class="text-end fw-bold"><?= format_currency($deductions) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <tbody>
                            <tr class="table-success">
                                <td class="fw-bold fs-5">NET SALARY</td>
                                <td class="text-end fw-bold fs-5 text-success"><?= format_currency($payroll['net_salary']) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <div class="row mt-5">
                    <div class="col-6 text-center">
                        <div style="border-top: 1px solid #333; width: 200px; margin: 40px auto 10px;"></div>
                        <p class="small">Employee Signature</p>
                    </div>
                    <div class="col-6 text-center">
                        <div style="border-top: 1px solid #333; width: 200px; margin: 40px auto 10px;"></div>
                        <p class="small">Authorized Signatory</p>
                    </div>
                </div>
                
                <div class="text-center mt-4 pt-3 border-top" style="border-color: #ddd; font-size: 11px; color: #666;">
                    <p class="mb-1">This is a computer-generated salary slip and does not require a signature.</p>
                    <p class="mb-0">Generated on <?= date('d M Y') ?> | <?= e(get_app_setting('organization_company_name', COMPANY_NAME)) ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
