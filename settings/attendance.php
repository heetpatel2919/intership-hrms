<?php
/**
 * Attendance Settings
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$pageTitle = 'Attendance Settings';

$attendanceDefaults = [
    'work_start' => '09:00', 'work_end' => '18:00', 'late_threshold' => '09:30',
    'half_day_threshold' => '4', 'grace_period' => '0',
    'weekend' => ['6', '7'], 'auto_holidays' => true,
    'allow_self_checkin' => true, 'allow_admin_checkin' => true, 'require_location' => false,
    'allowed_distance' => '100', 'office_lat' => '', 'office_lng' => '',
    'early_checkin' => '30', 'late_checkout' => '60',
    'attendance_notifications' => true, 'notify_late' => true, 'notify_absent' => true,
    'notify_half_day' => false, 'notify_early_departure' => false, 'notify_overtime' => false,
    'hr_attendance_email' => 'hr@company.com', 'manager_emails' => '',
];
$attendanceGroups = [
    'time' => ['work_start', 'work_end', 'late_threshold', 'half_day_threshold', 'grace_period'],
    'weekends' => ['weekend', 'auto_holidays'],
    'checkin' => ['allow_self_checkin', 'allow_admin_checkin', 'require_location', 'allowed_distance', 'office_lat', 'office_lng', 'early_checkin', 'late_checkout'],
    'notifications' => ['attendance_notifications', 'notify_late', 'notify_absent', 'notify_half_day', 'notify_early_departure', 'notify_overtime', 'hr_attendance_email', 'manager_emails'],
];

if (is_post()) {
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
    $group = input('setting_group');
    if (!isset($attendanceGroups[$group])) {
        redirect(APP_URL . '/settings/attendance.php', 'Invalid settings group', 'error');
    }
    $values = [];
    foreach ($attendanceGroups[$group] as $key) {
        $default = $attendanceDefaults[$key];
        if ($key === 'weekend') {
            $days = array_filter(input_array('weekend'), static fn($day) => is_scalar($day));
            $value = array_values(array_unique(array_filter(array_map('strval', $days), static fn($day) => in_array($day, ['1', '2', '3', '4', '5', '6', '7'], true))));
        } elseif (is_bool($default)) {
            $value = isset($_POST[$key]);
        } else {
            $value = trim(input($key));
        }
        $values['attendance_' . $key] = $value;
    }
    if ($group === 'time' && (!preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/', $values['attendance_work_start'])
        || !preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/', $values['attendance_work_end'])
        || !preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/', $values['attendance_late_threshold']))) {
        redirect(APP_URL . '/settings/attendance.php', 'Enter valid attendance times', 'error');
    }
    if ($group === 'notifications' && $values['attendance_hr_attendance_email'] !== ''
        && !validate_email($values['attendance_hr_attendance_email'])) {
        redirect(APP_URL . '/settings/attendance.php', 'Enter a valid HR notification email', 'error');
    }
    $numericRanges = [
        'attendance_half_day_threshold' => [1, 8], 'attendance_grace_period' => [0, 60],
        'attendance_allowed_distance' => [10, 1000], 'attendance_early_checkin' => [0, 120],
        'attendance_late_checkout' => [0, 240],
    ];
    foreach ($numericRanges as $key => [$min, $max]) {
        if (isset($values[$key]) && (!is_numeric($values[$key]) || $values[$key] < $min || $values[$key] > $max)) {
            redirect(APP_URL . '/settings/attendance.php', 'One or more numeric settings are outside the allowed range', 'error');
        }
    }
    // Coordinate fields only belong to the check-in settings form. Other
    // settings forms (especially notifications) do not submit them.
    foreach (['attendance_office_lat' => [-90, 90], 'attendance_office_lng' => [-180, 180]] as $key => [$min, $max]) {
        if (isset($values[$key]) && $values[$key] !== ''
            && (!is_numeric($values[$key]) || $values[$key] < $min || $values[$key] > $max)) {
            redirect(APP_URL . '/settings/attendance.php', 'Office coordinates are invalid', 'error');
        }
    }
    save_app_settings($values);
    log_activity('attendance_settings_update', "Updated attendance settings: {$group}");
    redirect(APP_URL . '/settings/attendance.php', 'Attendance settings saved', 'success');
}

$attendanceSettings = get_app_settings(array_combine(
    array_map(static fn($key) => 'attendance_' . $key, array_keys($attendanceDefaults)),
    array_values($attendanceDefaults)
));

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Attendance Settings</h1>
        <p class="text-muted mb-0">Configure attendance rules and policies</p>
    </div>
</div>

<div class="row g-4">
    <!-- Time Settings -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock me-2"></i>Time Rules</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="time">
                    <div class="mb-3">
                        <label class="form-label">Work Start Time</label>
                        <input type="time" class="form-control" name="work_start" value="<?= WORKING_HOURS_START ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Work End Time</label>
                        <input type="time" class="form-control" name="work_end" value="<?= WORKING_HOURS_END ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Late Threshold</label>
                        <input type="time" class="form-control" name="late_threshold" value="<?= e($attendanceSettings['attendance_late_threshold']) ?>">
                        <div class="form-text">Check-ins through this time are on time. Late minutes start after it (for example, 9:35 AM is 5 minutes late).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Half Day Threshold (hours)</label>
                        <input type="number" class="form-control" name="half_day_threshold" value="<?= e($attendanceSettings['attendance_half_day_threshold']) ?>" min="1" max="8" step="0.5">
                        <div class="form-text">Working this many hours or less counts as a half day. A full day is 8 working hours.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Grace Period (minutes)</label>
                        <input type="number" class="form-control" name="grace_period" value="0" min="0" max="60">
                        <div class="form-text">Minutes after start time before marking late</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Time Rules</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Weekends & Holidays -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-x me-2"></i>Weekends & Holidays</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="weekends">
                    <div class="mb-3">
                        <label class="form-label">Weekend Days</label>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="weekend[]" value="6" checked>
                                    <label class="form-check-label">Saturday</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="weekend[]" value="7" checked>
                                    <label class="form-check-label">Sunday</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="weekend[]" value="1">
                                    <label class="form-check-label">Monday</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="weekend[]" value="2">
                                    <label class="form-check-label">Tuesday</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-text">Select days to be considered as weekends</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Auto-create Holiday Records</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="auto_holidays" checked>
                            <label class="form-check-label">Automatically mark weekends as holidays in attendance</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Weekend Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Check-in/out Settings -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-geo-alt me-2"></i>Check-in/out Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="checkin">
                    <div class="mb-3">
                        <label class="form-label">Allow Self Check-in</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="allow_self_checkin" checked>
                            <label class="form-check-label">Employees can check in/out themselves</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Allow HR/Admin Check-in for Others</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="allow_admin_checkin" checked>
                            <label class="form-check-label">HR/Admin can check in/out for employees</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Require Location (GPS)</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="require_location">
                            <label class="form-check-label">Require GPS location for check-in/out</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Allowed Distance from Office (meters)</label>
                        <input type="number" class="form-control" name="allowed_distance" value="100" min="10" max="1000">
                        <div class="form-text">Maximum distance from office coordinates for valid check-in</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Office Coordinates</label>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="office_lat" placeholder="Latitude (e.g., 28.6139)" value="">
                            </div>
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="office_lng" placeholder="Longitude (e.g., 77.2090)" value="">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Allow Early Check-in (minutes before start)</label>
                        <input type="number" class="form-control" name="early_checkin" value="30" min="0" max="120">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Allow Late Check-out (minutes after end)</label>
                        <input type="number" class="form-control" name="late_checkout" value="60" min="0" max="240">
                    </div>
                    <button type="submit" class="btn btn-primary">Save Check-in Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Notifications -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bell me-2"></i>Attendance Notifications</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="notifications">
                    <div class="mb-3">
                        <label class="form-label">Enable Attendance Notifications</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="attendance_notifications" checked>
                            <label class="form-check-label">Send email notifications for attendance events</label>
                        </div>
                    </div>
                    
                    <h6 class="mt-3 mb-3">Notify On</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_late" checked>
                                <label class="form-check-label">Late Arrival</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_absent" checked>
                                <label class="form-check-label">Absent</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_half_day">
                                <label class="form-check-label">Half Day</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_early_departure">
                                <label class="form-check-label">Early Departure</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_overtime">
                                <label class="form-check-label">Overtime</label>
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="mt-3 mb-3">Recipients</h6>
                    <div class="mb-3">
                        <label class="form-label">HR Email</label>
                        <input type="email" class="form-control" name="hr_attendance_email" value="hr@company.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Manager Emails (comma-separated)</label>
                        <input type="text" class="form-control" name="manager_emails" placeholder="manager1@company.com, manager2@company.com">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Notification Settings</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const values = <?= json_encode($attendanceSettings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.querySelectorAll('form [name]').forEach((control) => {
        const name = control.name;
        if (name === 'csrf_token' || name === 'setting_group') return;
        const key = 'attendance_' + name.replace(/\[\]$/, '');
        if (!(key in values)) return;
        const value = values[key];
        if (name.endsWith('[]')) {
            control.checked = Array.isArray(value) && value.includes(control.value);
        } else if (control.type === 'checkbox') {
            control.checked = value === true || value === '1';
        } else {
            control.value = value;
        }
    });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
