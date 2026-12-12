<?php
/**
 * Leave Settings
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$pageTitle = 'Leave Settings';

$leaveDefaults = [
    'leave_year_start' => '1', 'allow_half_day' => true, 'min_leave_duration' => '0.5',
    'max_leave_duration' => '30', 'advance_notice' => '1', 'allow_weekend_leave' => false,
    'allow_holiday_leave' => true, 'carry_forward' => true, 'max_carry_forward' => '10',
    'carry_forward_expiry' => '12', 'prorate_new_joiners' => true, 'prorate_leavers' => true,
    'allow_negative_balance' => false, 'approval_levels' => '1', 'auto_approve_short' => false,
    'auto_approve_threshold' => '1', 'require_mgr_annual' => true, 'require_mgr_sick' => true,
    'require_mgr_casual' => false, 'escalation_days' => '3', 'leave_notifications' => true,
    'notify_leave_applied' => true, 'notify_leave_approved' => true, 'notify_leave_cancelled' => true,
    'notify_balance_low' => true, 'notify_leave_expiring' => true, 'notify_pending_approval' => true,
    'hr_leave_email' => 'hr@company.com', 'leave_manager_emails' => '',
    'allow_encashment' => false, 'max_encashment_days' => '10', 'encashment_rate' => 'basic',
    'encashment_percentage' => '100', 'encash_earned' => true, 'encash_casual' => false, 'encash_sick' => false,
];
$leaveGroups = [
    'general' => ['leave_year_start', 'allow_half_day', 'min_leave_duration', 'max_leave_duration', 'advance_notice', 'allow_weekend_leave', 'allow_holiday_leave'],
    'balance' => ['carry_forward', 'max_carry_forward', 'carry_forward_expiry', 'prorate_new_joiners', 'prorate_leavers', 'allow_negative_balance'],
    'approval' => ['approval_levels', 'auto_approve_short', 'auto_approve_threshold', 'require_mgr_annual', 'require_mgr_sick', 'require_mgr_casual', 'escalation_days'],
    'notifications' => ['leave_notifications', 'notify_leave_applied', 'notify_leave_approved', 'notify_leave_cancelled', 'notify_balance_low', 'notify_leave_expiring', 'notify_pending_approval', 'hr_leave_email', 'leave_manager_emails'],
    'encashment' => ['allow_encashment', 'max_encashment_days', 'encashment_rate', 'encashment_percentage', 'encash_earned', 'encash_casual', 'encash_sick'],
];
if (is_post()) {
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
    $group = input('setting_group');
    if (!isset($leaveGroups[$group])) {
        redirect(APP_URL . '/settings/leave.php', 'Invalid settings group', 'error');
    }
    $values = [];
    foreach ($leaveGroups[$group] as $key) {
        $default = $leaveDefaults[$key];
        $values['leave_' . $key] = is_bool($default) ? isset($_POST[$key]) : trim(input($key));
    }
    if ($group === 'general' && !in_array($values['leave_leave_year_start'], ['1', '4', '7', '10'], true)) {
        redirect(APP_URL . '/settings/leave.php', 'Invalid leave year start month', 'error');
    }
    if ($group === 'notifications' && $values['leave_hr_leave_email'] !== '' && !validate_email($values['leave_hr_leave_email'])) {
        redirect(APP_URL . '/settings/leave.php', 'Enter a valid HR email address', 'error');
    }
    $ranges = [
        'min_leave_duration' => [0.5, 1], 'max_leave_duration' => [1, 365], 'advance_notice' => [0, 30],
        'max_carry_forward' => [0, 60], 'carry_forward_expiry' => [1, 24], 'approval_levels' => [1, 3],
        'auto_approve_threshold' => [0.5, 5], 'escalation_days' => [1, 30],
        'max_encashment_days' => [0, 30], 'encashment_percentage' => [1, 200],
    ];
    foreach ($ranges as $key => [$min, $max]) {
        if (isset($values['leave_' . $key]) && (!is_numeric($values['leave_' . $key])
            || (float) $values['leave_' . $key] < $min || (float) $values['leave_' . $key] > $max)) {
            redirect(APP_URL . '/settings/leave.php', 'One or more leave settings are outside the allowed range', 'error');
        }
    }
    if ($group === 'encashment' && !in_array($values['leave_encashment_rate'], ['basic', 'gross', 'custom'], true)) {
        redirect(APP_URL . '/settings/leave.php', 'Invalid encashment salary basis', 'error');
    }
    save_app_settings($values);
    log_activity('leave_settings_update', "Updated leave settings: {$group}");
    redirect(APP_URL . '/settings/leave.php', 'Leave settings saved', 'success');
}
$leaveSettings = get_app_settings(array_combine(
    array_map(static fn($key) => 'leave_' . $key, array_keys($leaveDefaults)),
    array_values($leaveDefaults)
));

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Leave Settings</h1>
        <p class="text-muted mb-0">Configure leave policies and rules</p>
    </div>
</div>

<div class="row g-4">
    <!-- General Leave Settings -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-check me-2"></i>General Leave Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="general">
                    <div class="mb-3">
                        <label class="form-label">Leave Year Start Month</label>
                        <select class="form-select" name="leave_year_start">
                            <option value="1">January</option>
                            <option value="4">April (Financial Year)</option>
                            <option value="7">July</option>
                            <option value="10">October</option>
                        </select>
                        <div class="form-text">When does the leave year start?</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Allow Half Day Leave</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="allow_half_day" checked>
                            <label class="form-check-label">Allow half-day leave applications</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Minimum Leave Duration (days)</label>
                        <input type="number" class="form-control" name="min_leave_duration" value="0.5" min="0.5" max="1" step="0.5">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Maximum Leave Duration (days)</label>
                        <input type="number" class="form-control" name="max_leave_duration" value="30" min="1" max="365">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Advance Notice Required (days)</label>
                        <input type="number" class="form-control" name="advance_notice" value="1" min="0" max="30">
                        <div class="form-text">Minimum days in advance to apply for leave</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Allow Leave on Weekends</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="allow_weekend_leave">
                            <label class="form-check-label">Allow leave applications that include weekends</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Allow Leave on Holidays</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="allow_holiday_leave" checked>
                            <label class="form-check-label">Allow leave applications that include holidays</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save General Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Leave Balance Settings -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calculator me-2"></i>Leave Balance Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="balance">
                    <div class="mb-3">
                        <label class="form-label">Carry Forward Leave</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="carry_forward" checked>
                            <label class="form-check-label">Allow carry forward of unused leave</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Max Carry Forward (days)</label>
                        <input type="number" class="form-control" name="max_carry_forward" value="10" min="0" max="60">
                        <div class="form-text">Maximum days that can be carried forward</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Carry Forward Expiry (months)</label>
                        <input type="number" class="form-control" name="carry_forward_expiry" value="12" min="1" max="24">
                        <div class="form-text">Carried forward leave expires after this many months</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pro-rate Leave for New Joiners</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="prorate_new_joiners" checked>
                            <label class="form-check-label">Pro-rate leave allocation based on joining date</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pro-rate Leave for Leavers</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="prorate_leavers" checked>
                            <label class="form-check-label">Pro-rate leave deduction based on leaving date</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Negative Leave Balance Allowed</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="allow_negative_balance">
                            <label class="form-check-label">Allow employees to apply for leave exceeding their balance</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Balance Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Approval Workflow -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person-check me-2"></i>Approval Workflow</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="approval">
                    <div class="mb-3">
                        <label class="form-label">Approval Levels</label>
                        <select class="form-select" name="approval_levels">
                            <option value="1">Single Level (HR only)</option>
                            <option value="2">Two Levels (Manager → HR)</option>
                            <option value="3">Three Levels (Supervisor → Manager → HR)</option>
                        </select>
                        <div class="form-text">Number of approval levels required</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Auto-approve for Short Leaves</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="auto_approve_short">
                            <label class="form-check-label">Auto-approve leaves shorter than threshold</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Auto-approve Threshold (days)</label>
                        <input type="number" class="form-control" name="auto_approve_threshold" value="1" min="0.5" max="5" step="0.5">
                        <div class="form-text">Leaves shorter than this are auto-approved</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Require Manager Approval for</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="require_mgr_annual" checked>
                            <label class="form-check-label">Annual/Earned Leave</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="require_mgr_sick" checked>
                            <label class="form-check-label">Sick Leave (more than 2 days)</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="require_mgr_casual">
                            <label class="form-check-label">Casual Leave</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Escalation (days)</label>
                        <input type="number" class="form-control" name="escalation_days" value="3" min="1" max="30">
                        <div class="form-text">Days before escalating to next approver</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Approval Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Notifications -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bell me-2"></i>Leave Notifications</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="notifications">
                    <div class="mb-3">
                        <label class="form-label">Enable Leave Notifications</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="leave_notifications" checked>
                            <label class="form-check-label">Send email notifications for leave events</label>
                        </div>
                    </div>
                    
                    <h6 class="mt-3 mb-3">Notify On</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_leave_applied" checked>
                                <label class="form-check-label">Leave Application Submitted</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_leave_approved" checked>
                                <label class="form-check-label">Leave Approved/Rejected</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_leave_cancelled" checked>
                                <label class="form-check-label">Leave Cancelled</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_balance_low" checked>
                                <label class="form-check-label">Low Leave Balance</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_leave_expiring" checked>
                                <label class="form-check-label">Carry Forward Expiring</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_pending_approval" checked>
                                <label class="form-check-label">Pending Approval Reminder</label>
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="mt-3 mb-3">Recipients</h6>
                    <div class="mb-3">
                        <label class="form-label">HR Email</label>
                        <input type="email" class="form-control" name="hr_leave_email" value="hr@company.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Manager Emails (comma-separated)</label>
                        <input type="text" class="form-control" name="leave_manager_emails" placeholder="manager1@company.com, manager2@company.com">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Notification Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Leave Encashment -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-currency-rupee me-2"></i>Leave Encashment</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="encashment">
                    <div class="mb-3">
                        <label class="form-label">Allow Leave Encashment</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="allow_encashment">
                            <label class="form-check-label">Allow employees to encash unused leave</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Max Encashment Days Per Year</label>
                        <input type="number" class="form-control" name="max_encashment_days" value="10" min="0" max="30">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Encashment Rate</label>
                        <select class="form-select" name="encashment_rate">
                            <option value="basic">Basic Salary Only</option>
                            <option value="gross">Gross Salary</option>
                            <option value="custom">Custom Percentage</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Custom Percentage</label>
                        <input type="number" class="form-control" name="encashment_percentage" value="100" min="1" max="200" step="1">
                        <div class="form-text">Percentage of selected salary basis for encashment</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Eligible Leave Types for Encashment</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="encash_earned" checked>
                            <label class="form-check-label">Earned Leave</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="encash_casual">
                            <label class="form-check-label">Casual Leave</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="encash_sick">
                            <label class="form-check-label">Sick Leave</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Encashment Settings</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const values = <?= json_encode($leaveSettings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.querySelectorAll('form [name]').forEach((control) => {
        const name = control.name;
        if (name === 'csrf_token' || name === 'setting_group') return;
        const key = 'leave_' + name;
        if (!(key in values)) return;
        const value = values[key];
        if (control.type === 'checkbox') control.checked = value === true || value === '1';
        else control.value = value;
    });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
