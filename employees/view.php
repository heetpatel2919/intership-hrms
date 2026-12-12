<?php
/**
 * View Employee Profile
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$employeeId = input_int('id');
if (!$employeeId) {
    redirect(APP_URL . '/employees/', 'Invalid employee ID', 'error');
}

$employee = db_select_one(
    'SELECT e.*, d.name as department_name, dg.name as designation_name
     FROM employees e
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN designations dg ON e.designation_id = dg.id
     WHERE e.id = ?',
    [$employeeId]
);

if (!$employee) {
    redirect(APP_URL . '/employees/', 'Employee not found', 'error');
}

$pageTitle = $employee['first_name'] . ' ' . $employee['last_name'];
$pageScripts = ['employee-view'];

// Get leave balances
$leaveBalances = db_select(
    'SELECT lb.*, lt.name as leave_type_name
     FROM leave_balances lb
     JOIN leave_types lt ON lb.leave_type_id = lt.id
     WHERE lb.employee_id = ? AND lb.year = ?
       AND (LOWER(lt.name) <> "maternity leave" OR ? = "female")
     ORDER BY lt.name',
    [$employeeId, leave_year_for_date(date('Y-m-d')), strtolower((string) ($employee['gender'] ?? ''))]
);

// Get recent attendance (last 30 days)
$recentAttendance = db_select(
    'SELECT * FROM attendance 
     WHERE employee_id = ? AND attendance_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     ORDER BY attendance_date DESC',
    [$employeeId]
);

// Get recent leave applications
$recentLeaves = db_select(
    'SELECT la.*, lt.name as leave_type_name
     FROM leave_applications la
     JOIN leave_types lt ON la.leave_type_id = lt.id
     WHERE la.employee_id = ?
     ORDER BY la.created_at DESC
     LIMIT 10',
    [$employeeId]
);

// Get salary structure
$salaryStructure = db_select_one(
    'SELECT * FROM salary_structures 
     WHERE employee_id = ? AND effective_from <= CURDATE()
     ORDER BY effective_from DESC LIMIT 1',
    [$employeeId]
);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1"><?= e($employee['first_name'] . ' ' . $employee['last_name']) ?></h1>
        <p class="text-muted mb-0"><?= e($employee['employee_id']) ?> • <?= e($employee['email']) ?></p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/employees/edit.php?id=<?= $employee['id'] ?>" class="btn btn-outline-primary">
            <i class="bi bi-pencil me-2"></i> Edit
        </a>
        <a href="<?= APP_URL ?>/employees/" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i> Back
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Profile Card -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-body text-center py-4">
                <?php if ($employee['profile_photo']): ?>
                    <img src="<?= APP_URL ?>/uploads/profiles/<?= e($employee['profile_photo']) ?>" alt="" class="avatar avatar-xl mb-3">
                <?php else: ?>
                    <div class="avatar avatar-xl bg-primary-light mx-auto mb-3">
                        <span class="avatar-text"><?= e(strtoupper($employee['first_name'][0] . $employee['last_name'][0])) ?></span>
                    </div>
                <?php endif; ?>
                
                <h4 class="mb-1"><?= e($employee['first_name'] . ' ' . $employee['last_name']) ?></h4>
                <div class="text-muted mb-2"><?= e($employee['employee_id']) ?></div>
                <?= status_badge($employee['status']) ?>
                
                <hr class="my-3">
                
                <div class="text-start">
                    <div class="mb-2">
                        <i class="bi bi-envelope text-muted me-2"></i>
                        <a href="mailto:<?= e($employee['email']) ?>" class="text-decoration-none"><?= e($employee['email']) ?></a>
                    </div>
                    <?php if ($employee['phone']): ?>
                    <div class="mb-2">
                        <i class="bi bi-phone text-muted me-2"></i>
                        <?= e($employee['phone']) ?>
                    </div>
                    <?php endif; ?>
                    <div class="mb-2">
                        <i class="bi bi-building text-muted me-2"></i>
                        <?= e($employee['department_name'] ?? '-') ?>
                    </div>
                    <div class="mb-2">
                        <i class="bi bi-briefcase text-muted me-2"></i>
                        <?= e($employee['designation_name'] ?? '-') ?>
                    </div>
                    <div class="mb-2">
                        <i class="bi bi-calendar text-muted me-2"></i>
                        Joined: <?= format_date($employee['date_of_joining']) ?>
                    </div>
                    <?php if ($employee['date_of_birth']): ?>
                    <div class="mb-2">
                        <i class="bi bi-cake text-muted me-2"></i>
                        Born: <?= format_date($employee['date_of_birth']) ?> (<?= calculate_age($employee['date_of_birth']) ?> years)
                    </div>
                    <?php endif; ?>
                    <?php if ($employee['address']): ?>
                    <div class="mb-2">
                        <i class="bi bi-geo-alt text-muted me-2"></i>
                        <?= e($employee['address']) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="card mt-4">
            <div class="card-header">
                <h6 class="mb-0">Quick Stats</h6>
            </div>
            <div class="card-body">
                <div class="row g-3 text-center">
                    <div class="col-6">
                        <div class="stat-value text-primary"><?= count(array_filter($recentAttendance, fn($a) => in_array($a['status'], ['present', 'late', 'half_day']))) ?></div>
                        <div class="stat-label">Present (30 days)</div>
                    </div>
                    <div class="col-6">
                        <div class="stat-value text-warning"><?= count(array_filter($recentAttendance, fn($a) => $a['status'] === 'late')) ?></div>
                        <div class="stat-label">Late (30 days)</div>
                    </div>
                    <div class="col-6">
                        <div class="stat-value text-info"><?= count(array_filter($recentLeaves, fn($l) => $l['status'] === 'pending')) ?></div>
                        <div class="stat-label">Pending Leaves</div>
                    </div>
                    <div class="col-6">
                        <div class="stat-value text-success"><?= $salaryStructure ? format_currency($salaryStructure['basic_salary'] + $salaryStructure['hra'] + $salaryStructure['transport_allowance'] + $salaryStructure['medical_allowance'] + $salaryStructure['other_allowance']) : '-' ?></div>
                        <div class="stat-label">Gross Salary</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Tabs -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" id="employeeTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="attendance-tab" data-bs-toggle="tab" data-bs-target="#attendance" type="button" role="tab">
                            <i class="bi bi-clock me-1"></i> Attendance
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="leaves-tab" data-bs-toggle="tab" data-bs-target="#leaves" type="button" role="tab">
                            <i class="bi bi-calendar-check me-1"></i> Leave Balances
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="leave-apps-tab" data-bs-toggle="tab" data-bs-target="#leave-apps" type="button" role="tab">
                            <i class="bi bi-file-text me-1"></i> Leave Applications
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="payroll-tab" data-bs-toggle="tab" data-bs-target="#payroll" type="button" role="tab">
                            <i class="bi bi-currency-rupee me-1"></i> Payroll
                        </button>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="employeeTabsContent">
                    <!-- Attendance Tab -->
                    <div class="tab-pane fade show active" id="attendance" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Check In</th>
                                        <th>Check Out</th>
                                        <th>Hours</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($recentAttendance)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">No attendance records in the last 30 days</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($recentAttendance as $att): ?>
                                    <tr>
                                        <td><?= format_date($att['attendance_date']) ?></td>
                                        <td><?= $att['check_in'] ? format_time($att['check_in']) : '-' ?></td>
                                        <td><?= $att['check_out'] ? format_time($att['check_out']) : '-' ?></td>
                                        <td>
                                            <?php if ($att['check_in'] && $att['check_out']): ?>
                                                <?= calculate_hours_worked($att['check_in'], $att['check_out']) ?> hrs
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td><?= status_badge($att['status']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end">
                            <a href="<?= APP_URL ?>/attendance/employee.php?id=<?= $employeeId ?>" class="btn btn-sm btn-outline-primary">View Full History</a>
                        </div>
                    </div>
                    
                    <!-- Leave Balances Tab -->
                    <div class="tab-pane fade" id="leaves" role="tabpanel">
                        <?php if (empty($leaveBalances)): ?>
                            <div class="empty-state">
                                <i class="bi bi-calendar-check"></i>
                                <h5>No Leave Balances</h5>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Leave Type</th>
                                            <th>Allocated</th>
                                            <th>Carried Forward</th>
                                            <th>Used</th>
                                            <th>Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($leaveBalances as $lb): 
                                            $balance = $lb['allocated_days'] + $lb['carried_forward'] - $lb['used_days'];
                                        ?>
                                        <tr>
                                            <td><?= e($lb['leave_type_name']) ?></td>
                                            <td><?= $lb['allocated_days'] ?></td>
                                            <td><?= $lb['carried_forward'] ?></td>
                                            <td><?= $lb['used_days'] ?></td>
                                            <td class="fw-bold <?= $balance < 0 ? 'text-danger' : 'text-success' ?>"><?= $balance ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Leave Applications Tab -->
                    <div class="tab-pane fade" id="leave-apps" role="tabpanel">
                        <?php if (empty($recentLeaves)): ?>
                            <div class="empty-state">
                                <i class="bi bi-file-text"></i>
                                <h5>No Leave Applications</h5>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Type</th>
                                            <th>From - To</th>
                                            <th>Days</th>
                                            <th>Reason</th>
                                            <th>Status</th>
                                            <th>Applied</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentLeaves as $la): ?>
                                        <tr>
                                            <td><?= e($la['leave_type_name']) ?></td>
                                            <td><?= format_date($la['start_date']) ?> - <?= format_date($la['end_date']) ?></td>
                                            <td><?= $la['total_days'] ?></td>
                                            <td><?= e($la['reason']) ?></td>
                                            <td><?= status_badge($la['status']) ?></td>
                                            <td><?= format_date($la['created_at']) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Payroll Tab -->
                    <div class="tab-pane fade" id="payroll" role="tabpanel">
                        <?php if ($salaryStructure): ?>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">Earnings</h6>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Basic Salary</span>
                                                <span class="fw-medium"><?= format_currency($salaryStructure['basic_salary']) ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>HRA</span>
                                                <span class="fw-medium"><?= format_currency($salaryStructure['hra']) ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Transport Allowance</span>
                                                <span class="fw-medium"><?= format_currency($salaryStructure['transport_allowance']) ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Medical Allowance</span>
                                                <span class="fw-medium"><?= format_currency($salaryStructure['medical_allowance']) ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Other Allowance</span>
                                                <span class="fw-medium"><?= format_currency($salaryStructure['other_allowance']) ?></span>
                                            </div>
                                            <hr>
                                            <div class="d-flex justify-content-between fw-bold">
                                                <span>Gross Salary</span>
                                                <span><?= format_currency($salaryStructure['basic_salary'] + $salaryStructure['hra'] + $salaryStructure['transport_allowance'] + $salaryStructure['medical_allowance'] + $salaryStructure['other_allowance']) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6 class="text-muted mb-2">Deductions</h6>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>PF Deduction</span>
                                                <span class="fw-medium"><?= format_currency($salaryStructure['pf_deduction']) ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Tax Deduction</span>
                                                <span class="fw-medium"><?= format_currency($salaryStructure['tax_deduction']) ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Other Deduction</span>
                                                <span class="fw-medium"><?= format_currency($salaryStructure['other_deduction']) ?></span>
                                            </div>
                                            <hr>
                                            <div class="d-flex justify-content-between fw-bold">
                                                <span>Total Deductions</span>
                                                <span><?= format_currency($salaryStructure['pf_deduction'] + $salaryStructure['tax_deduction'] + $salaryStructure['other_deduction']) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card bg-success bg-opacity-10 border-success">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">Net Salary (Monthly)</h6>
                                            <small class="text-muted">Effective from <?= format_date($salaryStructure['effective_from']) ?></small>
                                        </div>
                                        <div class="text-end">
                                            <?php 
                                            $gross = $salaryStructure['basic_salary'] + $salaryStructure['hra'] + $salaryStructure['transport_allowance'] + $salaryStructure['medical_allowance'] + $salaryStructure['other_allowance'];
                                            $deductions = $salaryStructure['pf_deduction'] + $salaryStructure['tax_deduction'] + $salaryStructure['other_deduction'];
                                            $net = $gross - $deductions;
                                            ?>
                                            <h3 class="text-success mb-0"><?= format_currency($net) ?></h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-currency-rupee"></i>
                                <h5>No Salary Structure</h5>
                                <p>Assign a salary structure to this employee</p>
                                <a href="<?= APP_URL ?>/payroll/structure.php?employee_id=<?= $employeeId ?>" class="btn btn-primary mt-3">Add Salary Structure</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
