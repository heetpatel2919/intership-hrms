<?php
/**
 * Organization Information
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$pageTitle = 'Organization Information';

$errors = [];
$success = false;

// Organization settings (stored in a settings table or config file)
$settings = [
    'company_name' => COMPANY_NAME,
    'company_address' => COMPANY_ADDRESS,
    'company_phone' => COMPANY_PHONE,
    'company_email' => COMPANY_EMAIL,
    'company_website' => '',
    'company_gstin' => '',
    'company_pan' => '',
    'company_tan' => '',
    'working_hours_start' => WORKING_HOURS_START,
    'working_hours_end' => WORKING_HOURS_END,
    'late_threshold' => LATE_THRESHOLD,
    'timezone' => 'Asia/Kolkata',
    'currency' => 'INR',
    'date_format' => 'd/m/Y',
];
$storedOrganizationSettings = [];
foreach ($settings as $key => $default) {
    $storedOrganizationSettings['organization_' . $key] = $default;
}
foreach (get_app_settings($storedOrganizationSettings) as $key => $value) {
    $settings[substr($key, strlen('organization_'))] = $value;
}

if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $settings = [
            'company_name' => trim(input('company_name')),
            'company_address' => trim(input('company_address')),
            'company_phone' => trim(input('company_phone')),
            'company_email' => trim(strtolower(input('company_email'))),
            'company_website' => trim(input('company_website')),
            'company_gstin' => trim(strtoupper(input('company_gstin'))),
            'company_pan' => trim(strtoupper(input('company_pan'))),
            'company_tan' => trim(strtoupper(input('company_tan'))),
            'working_hours_start' => input('working_hours_start'),
            'working_hours_end' => input('working_hours_end'),
            'late_threshold' => input('late_threshold'),
            'timezone' => input('timezone'),
            'currency' => input('currency'),
            'date_format' => input('date_format'),
        ];
        
        $errors = [];
        if (!$settings['company_name']) $errors['company_name'] = 'Company name is required';
        if (!$settings['company_email'] || !validate_email($settings['company_email'])) $errors['company_email'] = 'Valid email is required';
        if (!$settings['working_hours_start']) $errors['working_hours_start'] = 'Working hours start is required';
        if (!$settings['working_hours_end']) $errors['working_hours_end'] = 'Working hours end is required';
        if (!$settings['late_threshold']) $errors['late_threshold'] = 'Late threshold is required';
        if ($settings['company_website'] && filter_var($settings['company_website'], FILTER_VALIDATE_URL) === false) {
            $errors['company_website'] = 'Enter a valid website URL';
        }
        
        if (empty($errors)) {
            $toStore = [];
            foreach ($settings as $key => $value) {
                $toStore['organization_' . $key] = $value;
            }
            save_app_settings($toStore);
            $success = true;
            
            log_activity('org_settings_update', 'Updated organization settings');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Organization Information</h1>
        <p class="text-muted mb-0">Manage company details and basic settings</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        Organization settings saved successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="" novalidate>
    <?= csrf_field() ?>
    
    <div class="row g-4">
        <!-- Basic Information -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-building me-2"></i>Basic Information</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="company_name" class="form-label">Company Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['company_name']) ? 'is-invalid' : '' ?>" id="company_name" name="company_name" value="<?= e($settings['company_name']) ?>" required>
                            <?php if (isset($errors['company_name'])): ?>
                                <div class="invalid-feedback"><?= e($errors['company_name']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="company_email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control <?= isset($errors['company_email']) ? 'is-invalid' : '' ?>" id="company_email" name="company_email" value="<?= e($settings['company_email']) ?>" required>
                            <?php if (isset($errors['company_email'])): ?>
                                <div class="invalid-feedback"><?= e($errors['company_email']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="company_phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="company_phone" name="company_phone" value="<?= e($settings['company_phone']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="company_website" class="form-label">Website</label>
                            <input type="url" class="form-control" id="company_website" name="company_website" value="<?= e($settings['company_website']) ?>" placeholder="https://example.com">
                        </div>
                        <div class="col-12">
                            <label for="company_address" class="form-label">Address</label>
                            <textarea class="form-control" id="company_address" name="company_address" rows="3"><?= e($settings['company_address']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Legal Information -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-shield-check me-2"></i>Legal Information</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="company_gstin" class="form-label">GSTIN</label>
                            <input type="text" class="form-control" id="company_gstin" name="company_gstin" value="<?= e($settings['company_gstin']) ?>" placeholder="29ABCDE1234F1Z5" maxlength="15">
                        </div>
                        <div class="col-md-4">
                            <label for="company_pan" class="form-label">PAN</label>
                            <input type="text" class="form-control" id="company_pan" name="company_pan" value="<?= e($settings['company_pan']) ?>" placeholder="ABCDE1234F" maxlength="10">
                        </div>
                        <div class="col-md-4">
                            <label for="company_tan" class="form-label">TAN</label>
                            <input type="text" class="form-control" id="company_tan" name="company_tan" value="<?= e($settings['company_tan']) ?>" placeholder="DELH12345A" maxlength="10">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Working Hours & Time Settings -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-clock me-2"></i>Working Hours & Time Settings</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="working_hours_start" class="form-label">Work Start Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control <?= isset($errors['working_hours_start']) ? 'is-invalid' : '' ?>" id="working_hours_start" name="working_hours_start" value="<?= e($settings['working_hours_start']) ?>" required>
                            <?php if (isset($errors['working_hours_start'])): ?>
                                <div class="invalid-feedback"><?= e($errors['working_hours_start']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <label for="working_hours_end" class="form-label">Work End Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control <?= isset($errors['working_hours_end']) ? 'is-invalid' : '' ?>" id="working_hours_end" name="working_hours_end" value="<?= e($settings['working_hours_end']) ?>" required>
                            <?php if (isset($errors['working_hours_end'])): ?>
                                <div class="invalid-feedback"><?= e($errors['working_hours_end']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <label for="late_threshold" class="form-label">Late Threshold <span class="text-danger">*</span></label>
                            <input type="time" class="form-control <?= isset($errors['late_threshold']) ? 'is-invalid' : '' ?>" id="late_threshold" name="late_threshold" value="<?= e($settings['late_threshold']) ?>" required>
                            <?php if (isset($errors['late_threshold'])): ?>
                                <div class="invalid-feedback"><?= e($errors['late_threshold']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <label for="timezone" class="form-label">Timezone</label>
                            <select class="form-select" id="timezone" name="timezone">
                                <option value="Asia/Kolkata" <?= $settings['timezone'] === 'Asia/Kolkata' ? 'selected' : '' ?>>Asia/Kolkata (IST)</option>
                                <option value="UTC" <?= $settings['timezone'] === 'UTC' ? 'selected' : '' ?>>UTC</option>
                                <option value="Asia/Dubai" <?= $settings['timezone'] === 'Asia/Dubai' ? 'selected' : '' ?>>Asia/Dubai</option>
                                <option value="Asia/Singapore" <?= $settings['timezone'] === 'Asia/Singapore' ? 'selected' : '' ?>>Asia/Singapore</option>
                                <option value="America/New_York" <?= $settings['timezone'] === 'America/New_York' ? 'selected' : '' ?>>America/New_York</option>
                                <option value="America/Los_Angeles" <?= $settings['timezone'] === 'America/Los_Angeles' ? 'selected' : '' ?>>America/Los_Angeles</option>
                                <option value="Europe/London" <?= $settings['timezone'] === 'Europe/London' ? 'selected' : '' ?>>Europe/London</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Currency & Format Settings -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-currency-rupee me-2"></i>Currency & Format</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="currency" class="form-label">Currency</label>
                            <select class="form-select" id="currency" name="currency">
                                <option value="INR" <?= $settings['currency'] === 'INR' ? 'selected' : '' ?>>Indian Rupee (₹)</option>
                                <option value="USD" <?= $settings['currency'] === 'USD' ? 'selected' : '' ?>>US Dollar ($)</option>
                                <option value="EUR" <?= $settings['currency'] === 'EUR' ? 'selected' : '' ?>>Euro (€)</option>
                                <option value="GBP" <?= $settings['currency'] === 'GBP' ? 'selected' : '' ?>>British Pound (£)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="date_format" class="form-label">Date Format</label>
                            <select class="form-select" id="date_format" name="date_format">
                                <option value="d/m/Y" <?= $settings['date_format'] === 'd/m/Y' ? 'selected' : '' ?>>DD/MM/YYYY</option>
                                <option value="m/d/Y" <?= $settings['date_format'] === 'm/d/Y' ? 'selected' : '' ?>>MM/DD/YYYY</option>
                                <option value="Y-m-d" <?= $settings['date_format'] === 'Y-m-d' ? 'selected' : '' ?>>YYYY-MM-DD</option>
                                <option value="d M Y" <?= $settings['date_format'] === 'd M Y' ? 'selected' : '' ?>>DD MMM YYYY</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="col-12">
            <div class="d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i> Save Settings
                </button>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>
