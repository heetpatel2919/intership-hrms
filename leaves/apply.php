<?php
/**
 * Apply for Leave
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

require_login();
$user = current_user();
if (!$user || !in_array($user['role'], ['admin', 'hr', 'employee'], true)) {
    redirect(APP_URL . '/dashboard.php', 'Access denied.', 'error');
}

$pageTitle = 'Apply for Leave';
$pageScripts = ['leaves-apply'];
$leaveYear = leave_year_for_date(date('Y-m-d'));

$employeeLink = $user['role'] === 'employee' ? 'employee_user_id' : 'user_id';
$employee = db_select_one('SELECT e.*, lb.allocated_days, lb.used_days, lb.carried_forward, lt.name as leave_type_name
    FROM employees e
    LEFT JOIN leave_balances lb ON e.id = lb.employee_id AND lb.year = ?
    LEFT JOIN leave_types lt ON lb.leave_type_id = lt.id
    WHERE e.' . $employeeLink . ' = ?', [$leaveYear, $user['id']]);

if (!$employee) {
    redirect(APP_URL . '/leaves/applications.php', 'Employee record not found', 'error');
}

$employeeId = $employee['id'];

// Get leave balances for current year
$leaveBalances = db_select(
    'SELECT lb.*, lt.name as leave_type_name
     FROM leave_balances lb
     JOIN leave_types lt ON lb.leave_type_id = lt.id
     WHERE lb.employee_id = ? AND lb.year = ? AND lt.is_active = TRUE
       AND (LOWER(lt.name) <> "maternity leave" OR ? = "female")
     ORDER BY lt.name',
    [$employeeId, $leaveYear, strtolower((string) ($employee['gender'] ?? ''))]
);

$errors = [];
$halfDayEnabled = get_app_setting('leave_allow_half_day', '1') === '1';
$allowWeekendLeave = get_app_setting('leave_allow_weekend_leave', '0') === '1';
$allowHolidayLeave = get_app_setting('leave_allow_holiday_leave', '1') === '1';
$allowNegativeBalance = get_app_setting('leave_allow_negative_balance', '0') === '1';
$holidayDatesForUi = $allowHolidayLeave ? [] : holiday_dates_between(date('Y-01-01'), date('Y-12-31', strtotime('+1 year')), (int) $employeeId);
$minLeaveDate = date('Y-m-d', strtotime('+' . max(0, (int) get_app_setting('leave_advance_notice', '1')) . ' days'));
$formData = [
    'leave_type_id' => '',
    'start_date' => $minLeaveDate,
    'end_date' => $minLeaveDate,
    'reason' => '',
    'half_day' => '0',
];

if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $formData = [
            'leave_type_id' => input_int('leave_type_id'),
            'start_date' => input('start_date'),
            'end_date' => input('end_date'),
            'reason' => trim(input('reason')),
            'half_day' => isset($_POST['half_day']) ? '1' : '0',
        ];
        
        if (!$formData['leave_type_id']) {
            $errors['leave_type_id'] = 'Leave type is required';
        }
        if (!$formData['start_date']) {
            $errors['start_date'] = 'Start date is required';
        } elseif (!validate_date($formData['start_date'])) {
            $errors['start_date'] = 'Invalid start date';
        }
        if (!$formData['end_date']) {
            $errors['end_date'] = 'End date is required';
        } elseif (!validate_date($formData['end_date'])) {
            $errors['end_date'] = 'Invalid end date';
        }
        if ($formData['start_date'] && $formData['end_date'] && $formData['start_date'] > $formData['end_date']) {
            $errors['end_date'] = 'End date must be after or equal to start date';
        } elseif ($formData['start_date'] && $formData['end_date']
            && validate_date($formData['start_date']) && validate_date($formData['end_date'])
            && leave_year_for_date($formData['start_date']) !== leave_year_for_date($formData['end_date'])) {
            $errors['end_date'] = 'A leave request cannot span leave-year boundaries';
        }
        if (!$formData['reason']) {
            $errors['reason'] = 'Reason is required';
        }
        if ($formData['start_date'] && $formData['start_date'] < $minLeaveDate) {
            $errors['start_date'] = 'Apply at least ' . (int) get_app_setting('leave_advance_notice', '1') . ' day(s) in advance';
        }
        
        // Count applicable working days using the configured weekend and holiday rules.
        $totalDays = 0;
        if ($formData['start_date'] && $formData['end_date'] && validate_date($formData['start_date']) && validate_date($formData['end_date'])) {
            $start = strtotime($formData['start_date']);
            $end = strtotime($formData['end_date']);
            $holidayNames = holiday_names_between($formData['start_date'], $formData['end_date'], (int) $employeeId);
            $current = $start;
            while ($current <= $end) {
                $dateKey = date('Y-m-d', $current);
                $isWorkingDay = $allowWeekendLeave || !is_weekend($dateKey) || attendance_is_marked_working_day($dateKey);
                $isHoliday = isset($holidayNames[$dateKey]);
                if ($isWorkingDay && ($allowHolidayLeave || !$isHoliday)) {
                    $totalDays += 1;
                }
                $current = strtotime('+1 day', $current);
            }
        }

        if ($formData['half_day'] === '1') {
            if (!$halfDayEnabled) {
                $errors['half_day'] = 'Half-day leave is disabled by policy';
            } elseif ($formData['start_date'] !== $formData['end_date']) {
                $errors['half_day'] = 'Half-day leave must be for a single date';
            } elseif ($totalDays > 0) {
                $totalDays = 0.5;
            }
        }
        $minDuration = (float) get_app_setting('leave_min_leave_duration', '0.5');
        $maxDuration = (float) get_app_setting('leave_max_leave_duration', '30');
        if ($totalDays > 0 && ($totalDays < $minDuration || $totalDays > $maxDuration)) {
            $errors['duration'] = "Requested leave must be between {$minDuration} and {$maxDuration} day(s)";
        }
        if ($totalDays <= 0) {
            $errors['duration'] = 'The selected dates do not include any eligible leave days';
        }
        
        // Check leave balance
        if ($formData['leave_type_id'] && $totalDays > 0) {
            $selectedLeaveType = db_select_one('SELECT id, name FROM leave_types WHERE id = ? AND is_active = TRUE', [$formData['leave_type_id']]);
            if (!$selectedLeaveType) {
                $errors['leave_type_id'] = 'Selected leave type is not active';
            } elseif (strcasecmp($selectedLeaveType['name'], 'Maternity Leave') === 0
                && strtolower((string) ($employee['gender'] ?? '')) !== 'female') {
                $errors['leave_type_id'] = 'Maternity leave is available only to female employees';
            }
            $balance = db_select_one(
                'SELECT lb.*, lt.name as leave_type_name FROM leave_balances lb JOIN leave_types lt ON lb.leave_type_id = lt.id WHERE lb.employee_id = ? AND lb.leave_type_id = ? AND lb.year = ?',
                [$employeeId, $formData['leave_type_id'], leave_year_for_date($formData['start_date'])]
            );
            
            if (!$balance) {
                $errors['balance'] = 'A leave balance is not set up for this leave type and year';
            } else {
                $available = $balance['allocated_days'] + $balance['carried_forward'] - $balance['used_days'];
                if (!$allowNegativeBalance && $totalDays > $available) {
                    $errors['balance'] = "Insufficient {$balance['leave_type_name']} balance. Available: {$available} days, Requested: {$totalDays} days";
                }
            }
        }
        
        // Check for overlapping leave applications
        if (empty($errors)) {
            $overlap = db_select_one(
                'SELECT id FROM leave_applications 
                 WHERE employee_id = ? AND status IN ("pending", "approved") 
                 AND start_date <= ? AND end_date >= ?',
                [$employeeId, $formData['end_date'], $formData['start_date']]
            );
            if ($overlap) {
                $errors['overlap'] = 'You already have a pending or approved leave application overlapping with these dates';
            }
        }
        
        if (empty($errors)) {
            db_insert('leave_applications', [
                'employee_id' => $employeeId,
                'leave_type_id' => $formData['leave_type_id'],
                'start_date' => $formData['start_date'],
                'end_date' => $formData['end_date'],
                'total_days' => $totalDays,
                'reason' => $formData['reason'],
                'status' => 'pending',
            ]);
            
            log_activity('leave_apply', "Applied for leave: {$formData['start_date']} to {$formData['end_date']} ({$totalDays} days)");
            hrms_notify('leave_applied', get_app_setting('mail_hr_email', ''), 'New leave request', 'A leave request has been submitted. Please review it in HRMS.');
            
            redirect(APP_URL . '/leaves/applications.php', 'Leave application submitted successfully', 'success');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Apply for Leave</h1>
        <p class="text-muted mb-0">Submit a new leave request</p>
    </div>
    <a href="<?= APP_URL ?>/leaves/applications.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i> Back
    </a>
</div>

<?php if (!empty($errors['balance'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?= e($errors['balance']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (!empty($errors['overlap'])): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?= e($errors['overlap']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Leave Balance Summary -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-check me-2"></i>Your Leave Balances (<?= $leaveYear ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($leaveBalances)): ?>
                    <div class="empty-state py-3">
                        <i class="bi bi-calendar-x"></i>
                        <h6>No Leave Balances</h6>
                        <p class="small">Contact HR to set up your leave balances</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th class="text-center">Allocated</th>
                                    <th class="text-center">Carried</th>
                                    <th class="text-center">Used</th>
                                    <th class="text-center">Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leaveBalances as $bal): 
                                    $balance = $bal['allocated_days'] + $bal['carried_forward'] - $bal['used_days'];
                                    $color = '#2563eb';
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge" style="background-color: <?= $color ?>20; color: <?= $color ?>"><?= e($bal['leave_type_name']) ?></span>
                                    </td>
                                    <td class="text-center"><?= $bal['allocated_days'] ?></td>
                                    <td class="text-center"><?= $bal['carried_forward'] ?></td>
                                    <td class="text-center"><?= $bal['used_days'] ?></td>
                                    <td class="text-center fw-bold <?= $balance < 0 ? 'text-danger' : 'text-success' ?>"><?= $balance ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Leave Application Form -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-plus me-2"></i>New Leave Application</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" novalidate>
                    <?= csrf_field() ?>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="leave_type_id" class="form-label">Leave Type <span class="text-danger">*</span></label>
                            <select class="form-select <?= isset($errors['leave_type_id']) ? 'is-invalid' : '' ?>" id="leave_type_id" name="leave_type_id" required>
                                <option value="">Select Leave Type</option>
                                <?php foreach ($leaveBalances as $bal): 
                                    $balance = $bal['allocated_days'] + $bal['carried_forward'] - $bal['used_days'];
                                    $color = '#2563eb';
                                ?>
                                <option value="<?= $bal['leave_type_id'] ?>" data-balance="<?= $balance ?>" data-color="<?= $color ?>" <?= $formData['leave_type_id'] == $bal['leave_type_id'] ? 'selected' : '' ?>>
                                    <?= e($bal['leave_type_name']) ?> (Balance: <?= $balance ?> days)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['leave_type_id'])): ?>
                                <div class="invalid-feedback"><?= e($errors['leave_type_id']) ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control <?= isset($errors['start_date']) ? 'is-invalid' : '' ?>" id="start_date" name="start_date" value="<?= e($formData['start_date']) ?>" min="<?= e($minLeaveDate) ?>" required>
                            <?php if (isset($errors['start_date'])): ?>
                                <div class="invalid-feedback"><?= e($errors['start_date']) ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="end_date" class="form-label">End Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control <?= isset($errors['end_date']) ? 'is-invalid' : '' ?>" id="end_date" name="end_date" value="<?= e($formData['end_date']) ?>" min="<?= e($minLeaveDate) ?>" required>
                            <?php if (isset($errors['end_date'])): ?>
                                <div class="invalid-feedback"><?= e($errors['end_date']) ?></div>
                            <?php endif; ?>
                        </div>

                        <?php if ($halfDayEnabled): ?>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="half_day" name="half_day" value="1" <?= $formData['half_day'] === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="half_day">Request half-day leave (0.5 day, one date only)</label>
                            </div>
                            <?php if (isset($errors['half_day'])): ?><div class="text-danger small"><?= e($errors['half_day']) ?></div><?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="col-md-6">
                            <label class="form-label">Working Days</label>
                            <input type="text" class="form-control" id="workingDays" value="0" readonly>
                            <div class="form-text">Calculated using the configured weekend and holiday policy</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="reason" class="form-label">Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control <?= isset($errors['reason']) ? 'is-invalid' : '' ?>" id="reason" name="reason" rows="4" required placeholder="Enter reason for leave..."><?= e($formData['reason']) ?></textarea>
                        <?php if (isset($errors['reason'])): ?>
                            <div class="invalid-feedback"><?= e($errors['reason']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($errors['balance'])): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i><?= e($errors['balance']) ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($errors['overlap'])): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i><?= e($errors['overlap']) ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($errors['duration'])): ?>
                        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?= e($errors['duration']) ?></div>
                    <?php endif; ?>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= APP_URL ?>/leaves/applications.php" class="btn btn-outline-secondary">
                            <i class="bi bi-x-circle me-2"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send me-2"></i> Submit Application
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Calculate working days
const allowWeekendLeave = <?= json_encode($allowWeekendLeave) ?>;
const allowHolidayLeave = <?= json_encode($allowHolidayLeave) ?>;
const leaveHolidayDates = <?= json_encode($holidayDatesForUi, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
function calculateWorkingDays() {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    const workingDaysEl = document.getElementById('workingDays');
    
    if (!startDate || !endDate) {
        workingDaysEl.value = '0';
        return;
    }
    
    const start = new Date(startDate);
    const end = new Date(endDate);
    
    if (start > end) {
        workingDaysEl.value = '0';
        return;
    }
    
    let count = 0;
    const current = new Date(start);
    while (current <= end) {
        const dayOfWeek = current.getDay(); // 0 = Sunday, 6 = Saturday
        const dateKey = current.getFullYear() + '-' + String(current.getMonth() + 1).padStart(2, '0') + '-' + String(current.getDate()).padStart(2, '0');
        const workingDay = allowWeekendLeave || (dayOfWeek !== 0 && dayOfWeek !== 6);
        const notExcludedHoliday = allowHolidayLeave || !leaveHolidayDates.includes(dateKey);
        if (workingDay && notExcludedHoliday) {
            count++;
        }
        current.setDate(current.getDate() + 1);
    }
    if (document.getElementById('half_day')?.checked && startDate === endDate && count > 0) {
        count = 0.5;
    }
    
    workingDaysEl.value = count;
}

document.getElementById('start_date')?.addEventListener('change', calculateWorkingDays);
document.getElementById('end_date')?.addEventListener('change', calculateWorkingDays);
document.getElementById('half_day')?.addEventListener('change', calculateWorkingDays);

// Set min date for end_date based on start_date
document.getElementById('start_date')?.addEventListener('change', function() {
    const endDateInput = document.getElementById('end_date');
    endDateInput.min = this.value;
    if (endDateInput.value && endDateInput.value < this.value) {
        endDateInput.value = this.value;
    }
    calculateWorkingDays();
});

// Initialize
calculateWorkingDays();
</script>
