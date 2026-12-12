<?php
/**
 * Branding Settings
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$themePalette = branding_theme_palette();
$themeColor = get_app_setting('branding_theme_color', 'primary');
if (!isset($themePalette[$themeColor])) {
    $themeColor = 'primary';
}

if (is_post() && input('branding_action') === 'save_theme') {
    if (!verify_csrf()) {
        redirect(APP_URL . '/settings/branding.php', 'Your session expired. Please try again.', 'error');
    }

    $selectedTheme = input('theme_color');
    if (!isset($themePalette[$selectedTheme])) {
        redirect(APP_URL . '/settings/branding.php', 'Choose a valid color theme.', 'error');
    }

    save_app_settings(['branding_theme_color' => $selectedTheme]);
    log_activity('branding_theme_update', 'Updated the application color theme');
    redirect(APP_URL . '/settings/branding.php', 'Color theme saved.', 'success');
}

$pageTitle = 'Branding';

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Branding</h1>
        <p class="text-muted mb-0">Customize the look and feel of the application</p>
    </div>
</div>

<div class="row g-4">
    <!-- Logo Upload -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-image me-2"></i>Logo</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <div class="avatar avatar-xl bg-primary-light mx-auto mb-3">
                        <i class="bi bi-building" style="font-size: 2.5rem;"></i>
                    </div>
                    <h6>Current Logo</h6>
                    <p class="text-muted small">Upload a square logo (recommended: 200x200px)</p>
                </div>
                
                <form method="POST" action="" enctype="multipart/form-data" class="text-center">
                    <div class="mb-3">
                        <input type="file" class="form-control" name="logo" accept="image/*">
                        <div class="form-text">PNG, JPG, or SVG. Max 500KB. Recommended: 200x200px</div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload me-1"></i> Upload Logo
                    </button>
                </form>
                
                <hr class="my-4">
                
                <form method="POST" action="">
                    <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Remove the current logo?');">
                        <i class="bi bi-trash me-1"></i> Remove Logo
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Favicon Upload -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-window me-2"></i>Favicon</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <div class="avatar avatar-lg bg-primary-light mx-auto mb-3">
                        <i class="bi bi-window" style="font-size: 1.5rem;"></i>
                    </div>
                    <h6>Current Favicon</h6>
                    <p class="text-muted small">Upload a square icon (recommended: 32x32px or 16x16px)</p>
                </div>
                
                <form method="POST" action="" enctype="multipart/form-data" class="text-center">
                    <div class="mb-3">
                        <input type="file" class="form-control" name="favicon" accept="image/*">
                        <div class="form-text">ICO, PNG, or SVG. Max 100KB. Recommended: 32x32px</div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload me-1"></i> Upload Favicon
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Color Theme -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-palette me-2"></i>Color Theme</h5>
            </div>
            <div class="card-body">
                <p class="text-muted mb-4">Choose a color theme for the application. This will update the primary color throughout the interface.</p>
                
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="branding_action" value="save_theme">
                    <div class="row g-3">
                    <div class="col-md-3">
                        <div class="theme-option border rounded p-3 text-center">
                            <div class="color-preview bg-primary mb-2 rounded" style="height: 60px;"></div>
                            <h6>Default Blue</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="theme_color" value="primary" <?= $themeColor === 'primary' ? 'checked' : '' ?> required>
                                <label class="form-check-label">Default</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="theme-option border rounded p-3 text-center">
                            <div class="color-preview bg-success mb-2 rounded" style="height: 60px;"></div>
                            <h6>Green</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="theme_color" value="success" <?= $themeColor === 'success' ? 'checked' : '' ?> required>
                                <label class="form-check-label">Green</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="theme-option border rounded p-3 text-center">
                            <div class="color-preview bg-danger mb-2 rounded" style="height: 60px;"></div>
                            <h6>Red</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="theme_color" value="danger" <?= $themeColor === 'danger' ? 'checked' : '' ?> required>
                                <label class="form-check-label">Red</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="theme-option border rounded p-3 text-center">
                            <div class="color-preview bg-warning mb-2 rounded" style="height: 60px;"></div>
                            <h6>Orange</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="theme_color" value="warning" <?= $themeColor === 'warning' ? 'checked' : '' ?> required>
                                <label class="form-check-label">Orange</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="theme-option border rounded p-3 text-center">
                            <div class="color-preview bg-info mb-2 rounded" style="height: 60px;"></div>
                            <h6>Cyan</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="theme_color" value="info" <?= $themeColor === 'info' ? 'checked' : '' ?> required>
                                <label class="form-check-label">Cyan</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="theme-option border rounded p-3 text-center">
                            <div class="color-preview bg-secondary mb-2 rounded" style="height: 60px;"></div>
                            <h6>Gray</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="theme_color" value="secondary" <?= $themeColor === 'secondary' ? 'checked' : '' ?> required>
                                <label class="form-check-label">Gray</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="theme-option border rounded p-3 text-center">
                            <div class="color-preview" style="height: 60px; background: #8b5cf6;"></div>
                            <h6>Purple</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="theme_color" value="purple" <?= $themeColor === 'purple' ? 'checked' : '' ?> required>
                                <label class="form-check-label">Purple</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="theme-option border rounded p-3 text-center">
                            <div class="color-preview" style="height: 60px; background: #ec4899;"></div>
                            <h6>Pink</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="theme_color" value="pink" <?= $themeColor === 'pink' ? 'checked' : '' ?> required>
                                <label class="form-check-label">Pink</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="theme-option border rounded p-3 text-center">
                            <div class="color-preview" style="height: 60px; background: #14b8a6;"></div>
                            <h6>Teal</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="theme_color" value="teal" <?= $themeColor === 'teal' ? 'checked' : '' ?> required>
                                <label class="form-check-label">Teal</label>
                            </div>
                        </div>
                    </div>
                    </div>
                
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i> Save Theme
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Login Page Customization -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-box-arrow-in-right me-2"></i>Login Page</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Background Image</label>
                        <input type="file" class="form-control" name="login_bg" accept="image/*">
                        <div class="form-text">Upload a custom background image for the login page. Recommended: 1920x1080px</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Login Page Title</label>
                        <input type="text" class="form-control" name="login_title" value="HRMS" placeholder="HRMS">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Login Page Subtitle</label>
                        <input type="text" class="form-control" name="login_subtitle" value="Human Resource Management System" placeholder="Human Resource Management System">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Custom CSS (Advanced)</label>
                        <textarea class="form-control" name="custom_css" rows="5" placeholder="/* Custom CSS for login page */"></textarea>
                        <div class="form-text">Add custom CSS to further customize the login page appearance.</div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i> Save Login Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Email Templates -->
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-envelope me-2"></i>Email Templates</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Leave Approval Email</h6>
                            </div>
                            <div class="card-body">
                                <textarea class="form-control" rows="6" placeholder="Subject: Leave Application Approved
Dear {employee_name},

Your leave application from {start_date} to {end_date} ({total_days} days) has been approved.

Regards,
HR Department">{leave_approval_template}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Leave Rejection Email</h6>
                            </div>
                            <div class="card-body">
                                <textarea class="form-control" rows="6" placeholder="Subject: Leave Application Rejected
Dear {employee_name},

Your leave application from {start_date} to {end_date} has been rejected.

Reason: {reject_reason}

Regards,
HR Department">{leave_rejection_template}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Payroll Generated Email</h6>
                            </div>
                            <div class="card-body">
                                <textarea class="form-control" rows="6" placeholder="Subject: Payslip for {month_year}
Dear {employee_name},

Your payslip for {month_year} has been generated.

Net Salary: {net_salary}

Regards,
Payroll Department">{payroll_template}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">Attendance Alert Email</h6>
                            </div>
                            <div class="card-body">
                                <textarea class="form-control" rows="6" placeholder="Subject: Attendance Alert
Dear {employee_name},

You were marked {status} on {date}.

Please ensure timely attendance.

Regards,
HR Department">{attendance_alert_template}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary mt-3">
                    <i class="bi bi-save me-2"></i> Save Email Templates
                </button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
