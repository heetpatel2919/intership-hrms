<?php
/**
 * Settings Dashboard
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$pageTitle = 'Settings';

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Settings</h1>
        <p class="text-muted mb-0">System configuration and administration</p>
    </div>
</div>

<!-- Settings Categories -->
<div class="row g-4 mb-4">
    <!-- User Management -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-primary-light me-3">
                        <i class="bi bi-people"></i>
                    </div>
                    <h5 class="mb-0">User Management</h5>
                </div>
                <p class="text-muted small mb-3">Manage administrators and HR users</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/settings/users.php" class="btn btn-outline-primary">
                        <i class="bi bi-person-gear me-2"></i> Manage Users
                    </a>
                    <a href="<?= APP_URL ?>/settings/roles.php" class="btn btn-outline-secondary">
                        <i class="bi bi-shield me-2"></i> Roles & Permissions
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Profile & Security -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-success-light me-3">
                        <i class="bi bi-person-circle"></i>
                    </div>
                    <h5 class="mb-0">Profile & Security</h5>
                </div>
                <p class="text-muted small mb-3">Update your profile and change password</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/settings/profile.php" class="btn btn-outline-primary">
                        <i class="bi bi-person me-2"></i> My Profile
                    </a>
                    <a href="<?= APP_URL ?>/settings/change-password.php" class="btn btn-outline-secondary">
                        <i class="bi bi-key me-2"></i> Change Password
                    </a>
                    <a href="<?= APP_URL ?>/settings/activity-logs.php" class="btn btn-outline-secondary">
                        <i class="bi bi-clock-history me-2"></i> Activity Logs
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Organization -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-info-light me-3">
                        <i class="bi bi-building"></i>
                    </div>
                    <h5 class="mb-0">Organization</h5>
                </div>
                <p class="text-muted small mb-3">Company information and branding</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/settings/organization.php" class="btn btn-outline-primary">
                        <i class="bi bi-info-circle me-2"></i> Organization Info
                    </a>
                    <a href="<?= APP_URL ?>/settings/branding.php" class="btn btn-outline-secondary">
                        <i class="bi bi-palette me-2"></i> Branding
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- System Settings -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-warning-light me-3">
                        <i class="bi bi-gear"></i>
                    </div>
                    <h5 class="mb-0">System Settings</h5>
                </div>
                <p class="text-muted small mb-3">Configure system-wide settings</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/settings/system.php" class="btn btn-outline-primary">
                        <i class="bi bi-sliders me-2"></i> General Settings
                    </a>
                    <a href="<?= APP_URL ?>/settings/email.php" class="btn btn-outline-secondary">
                        <i class="bi bi-envelope me-2"></i> Email Settings
                    </a>
                    <a href="<?= APP_URL ?>/settings/backup.php" class="btn btn-outline-secondary">
                        <i class="bi bi-download me-2"></i> Backup & Restore
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Attendance Settings -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-primary-light me-3">
                        <i class="bi bi-clock"></i>
                    </div>
                    <h5 class="mb-0">Attendance Rules</h5>
                </div>
                <p class="text-muted small mb-3">Configure attendance policies</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/settings/attendance.php" class="btn btn-outline-primary">
                        <i class="bi bi-gear me-2"></i> Attendance Settings
                    </a>
                    <a href="<?= APP_URL ?>/settings/holidays.php" class="btn btn-outline-secondary">
                        <i class="bi bi-calendar-event me-2"></i> Holidays
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Leave Settings -->
    <div class="col-xl-4 col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="stat-icon bg-success-light me-3">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <h5 class="mb-0">Leave Policies</h5>
                </div>
                <p class="text-muted small mb-3">Configure leave types and rules</p>
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/settings/leave.php" class="btn btn-outline-primary">
                        <i class="bi bi-gear me-2"></i> Leave Settings
                    </a>
                    <a href="<?= APP_URL ?>/leaves/types.php" class="btn btn-outline-secondary">
                        <i class="bi bi-tags me-2"></i> Leave Types
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- System Info -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>System Information</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label text-muted small">PHP Version</label>
                <div class="fw-medium"><?= PHP_VERSION ?></div>
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted small">MySQL Version</label>
                <div class="fw-medium">
                    <?php 
                    $db = db();
                    echo $db->getAttribute(PDO::ATTR_SERVER_VERSION);
                    ?>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted small">Server Software</label>
                <div class="fw-medium"><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></div>
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted small">Memory Limit</label>
                <div class="fw-medium"><?= ini_get('memory_limit') ?></div>
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted small">Max Execution Time</label>
                <div class="fw-medium"><?= ini_get('max_execution_time') ?>s</div>
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted small">Upload Max Size</label>
                <div class="fw-medium"><?= ini_get('upload_max_filesize') ?></div>
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted small">Post Max Size</label>
                <div class="fw-medium"><?= ini_get('post_max_size') ?></div>
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted small">Timezone</label>
                <div class="fw-medium"><?= date_default_timezone_get() ?></div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>