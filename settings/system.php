<?php
/**
 * System Settings
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$pageTitle = 'System Settings';

$systemDefaults = [
    'app_name' => 'HRMS', 'session_timeout' => '60', 'maintenance_mode' => false,
    'max_file_size' => '2',
    'password_min_length' => '12', 'pwd_require_upper' => true, 'pwd_require_number' => true,
    'pwd_require_special' => false,
    'default_page_size' => '10', 'max_page_size' => '100',
    'date_format' => 'd/m/Y', 'time_format' => 'h:i A', 'number_format' => 'en-IN',
];
$systemGroups = [
    'general' => ['app_name', 'session_timeout', 'maintenance_mode'],
    'uploads' => ['max_file_size'],
    'security' => ['password_min_length', 'pwd_require_upper', 'pwd_require_number', 'pwd_require_special'],
    'display' => ['default_page_size', 'max_page_size', 'date_format', 'time_format', 'number_format'],
];
if (is_post()) {
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
    $group = input('setting_group');
    if (!isset($systemGroups[$group])) {
        redirect(APP_URL . '/settings/system.php', 'Invalid settings group', 'error');
    }
    $values = [];
    foreach ($systemGroups[$group] as $key) {
        $default = $systemDefaults[$key];
        $values['system_' . $key] = is_bool($default) ? isset($_POST[$key]) : trim(input($key));
    }
    $ranges = [
        'session_timeout' => [5, 1440], 'max_file_size' => [1, 50],
        'password_min_length' => [12, 32], 'default_page_size' => [5, 100], 'max_page_size' => [10, 500],
    ];
    foreach ($ranges as $key => [$min, $max]) {
        if (isset($values['system_' . $key]) && (!ctype_digit($values['system_' . $key])
            || (int) $values['system_' . $key] < $min || (int) $values['system_' . $key] > $max)) {
            redirect(APP_URL . '/settings/system.php', 'One or more settings are outside the allowed range', 'error');
        }
    }
    $allowedValues = [
        'date_format' => ['d/m/Y', 'm/d/Y', 'Y-m-d', 'd M Y'],
        'time_format' => ['H:i', 'h:i A'],
        'number_format' => ['en-IN', 'en-US', 'de-DE'],
    ];
    foreach ($allowedValues as $key => $allowed) {
        if (isset($values['system_' . $key]) && !in_array($values['system_' . $key], $allowed, true)) {
            redirect(APP_URL . '/settings/system.php', 'Invalid display setting', 'error');
        }
    }
    if (isset($values['system_app_name']) && ($values['system_app_name'] === '' || strlen($values['system_app_name']) > 100)) {
        redirect(APP_URL . '/settings/system.php', 'Application name must be between 1 and 100 characters', 'error');
    }
    save_app_settings($values);
    log_activity('system_settings_update', "Updated system settings: {$group}");
    redirect(APP_URL . '/settings/system.php', 'System settings saved', 'success');
}
$systemSettings = get_app_settings(array_combine(
    array_map(static fn($key) => 'system_' . $key, array_keys($systemDefaults)),
    array_values($systemDefaults)
));

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">System Settings</h1>
        <p class="text-muted mb-0">Configure system-wide settings</p>
    </div>
</div>

<div class="row g-4">
    <!-- General Settings -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-sliders me-2"></i>General Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="general">
                    <div class="mb-3">
                        <label class="form-label">Application Name</label>
                        <input type="text" class="form-control" name="app_name" value="<?= e($systemSettings['system_app_name']) ?>" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Session Timeout (minutes)</label>
                        <input type="number" class="form-control" name="session_timeout" value="<?= e($systemSettings['system_session_timeout']) ?>" min="5" max="1440">
                        <div class="form-text">Session timeout in minutes (default: 60)</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Maintenance Mode</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintenance_mode" <?= $systemSettings['system_maintenance_mode'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="maintenance_mode">Enable Maintenance Mode</label>
                        </div>
                        <div class="form-text">When enabled, only admins can access the system</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Debug Mode</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="debug_mode" disabled>
                            <label class="form-check-label" for="debug_mode">Debug output is controlled by server configuration</label>
                        </div>
                        <div class="form-text">Show detailed error messages (not recommended for production)</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save General Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- File Upload Settings -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-upload me-2"></i>File Upload Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="uploads">
                    <div class="mb-3">
                        <label class="form-label">Max File Size (MB)</label>
                        <input type="number" class="form-control" name="max_file_size" value="<?= e($systemSettings['system_max_file_size']) ?>" min="1" max="50">
                        <div class="form-text">Maximum file upload size in MB</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Allowed File Types</label>
                        <input type="text" class="form-control" value="jpg, png, gif, webp" readonly>
                        <div class="form-text">Comma-separated list of allowed file extensions</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Upload Directory</label>
                        <input type="text" class="form-control" name="upload_dir" value="uploads" readonly>
                        <div class="form-text">Relative to project root</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Upload Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Security Settings -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-shield me-2"></i>Security Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="security">
                    <div class="mb-3">
                        <label class="form-label">Password Min Length</label>
                        <input type="number" class="form-control" name="password_min_length" value="<?= e($systemSettings['system_password_min_length']) ?>" min="12" max="32">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Require Uppercase</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="pwd_require_upper" <?= $systemSettings['system_pwd_require_upper'] ? 'checked' : '' ?>>
                            <label class="form-check-label">Require uppercase letter</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Require Numbers</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="pwd_require_number" <?= $systemSettings['system_pwd_require_number'] ? 'checked' : '' ?>>
                            <label class="form-check-label">Require number</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Require Special Characters</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="pwd_require_special" <?= $systemSettings['system_pwd_require_special'] ? 'checked' : '' ?>>
                            <label class="form-check-label">Require special character</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Login Attempts Before Lockout</label>
                        <input type="number" class="form-control" value="5" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lockout Duration (minutes)</label>
                        <input type="number" class="form-control" value="15" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Force HTTPS</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" disabled>
                            <label class="form-check-label">Force HTTPS (requires SSL)</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">CSRF Protection</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" checked disabled>
                            <label class="form-check-label">Enable CSRF protection on forms</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Security Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Pagination Settings -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-list-ol me-2"></i>Pagination & Display</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="setting_group" value="display">
                    <div class="mb-3">
                        <label class="form-label">Default Page Size</label>
                        <input type="number" class="form-control" name="default_page_size" value="<?= e($systemSettings['system_default_page_size']) ?>" min="5" max="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Max Page Size</label>
                        <input type="number" class="form-control" name="max_page_size" value="<?= e($systemSettings['system_max_page_size']) ?>" min="10" max="500">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date Format</label>
                        <select class="form-select" name="date_format">
                            <?php foreach (['d/m/Y' => 'DD/MM/YYYY', 'm/d/Y' => 'MM/DD/YYYY', 'Y-m-d' => 'YYYY-MM-DD', 'd M Y' => 'DD MMM YYYY'] as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $systemSettings['system_date_format'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Time Format</label>
                        <select class="form-select" name="time_format">
                            <option value="H:i" <?= $systemSettings['system_time_format'] === 'H:i' ? 'selected' : '' ?>>24-hour (HH:MM)</option>
                            <option value="h:i A" <?= $systemSettings['system_time_format'] === 'h:i A' ? 'selected' : '' ?>>12-hour (HH:MM AM/PM)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Number Format</label>
                        <select class="form-select" name="number_format">
                            <option value="en-IN" <?= $systemSettings['system_number_format'] === 'en-IN' ? 'selected' : '' ?>>Indian (1,00,000.00)</option>
                            <option value="en-US" <?= $systemSettings['system_number_format'] === 'en-US' ? 'selected' : '' ?>>US (100,000.00)</option>
                            <option value="de-DE" <?= $systemSettings['system_number_format'] === 'de-DE' ? 'selected' : '' ?>>German (100.000,00)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Display Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- System Information -->
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>System Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted small">PHP Version</div>
                            <div class="fw-bold"><?= PHP_VERSION ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted small">MySQL Version</div>
                            <div class="fw-bold">
                                <?php 
                                $db = db();
                                echo $db->getAttribute(PDO::ATTR_SERVER_VERSION);
                                ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted small">Server</div>
                            <div class="fw-bold"><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted small">OS</div>
                            <div class="fw-bold"><?= PHP_OS_FAMILY ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted small">Memory Limit</div>
                            <div class="fw-bold"><?= ini_get('memory_limit') ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted small">Max Execution Time</div>
                            <div class="fw-bold"><?= ini_get('max_execution_time') ?>s</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted small">Upload Max Size</div>
                            <div class="fw-bold"><?= ini_get('upload_max_filesize') ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted small">Post Max Size</div>
                            <div class="fw-bold"><?= ini_get('post_max_size') ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted small">Timezone</div>
                            <div class="fw-bold"><?= date_default_timezone_get() ?></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded">
                            <div class="text-muted small">PDO Drivers</div>
                            <div class="fw-bold"><?= implode(', ', PDO::getAvailableDrivers()) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const values = <?= json_encode($systemSettings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.querySelectorAll('form [name]').forEach((control) => {
        const name = control.name;
        if (name === 'csrf_token' || name === 'setting_group' || name === 'upload_dir') return;
        const key = 'system_' + name;
        if (!(key in values)) return;
        const value = values[key];
        if (control.type === 'checkbox') control.checked = value === true || value === '1';
        else control.value = value;
    });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
