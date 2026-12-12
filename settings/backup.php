<?php
/**
 * Backup & Restore
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$backupDefaults = [
    'backup_auto_enabled' => false,
    'backup_time' => '02:00',
    'backup_retention_days' => '30',
    'backup_last_run_date' => '',
];
if (is_post()) {
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
    $time = trim(input('backup_time', '02:00'));
    $retention = trim(input('backup_retention', '30'));
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)
        || !ctype_digit($retention) || (int) $retention < 1 || (int) $retention > 365) {
        redirect(APP_URL . '/settings/backup.php', 'Choose a valid backup time and retention from 1 to 365 days.', 'error');
    }
    save_app_settings([
        'backup_auto_enabled' => isset($_POST['auto_backup_enabled']),
        'backup_time' => $time,
        'backup_retention_days' => (string) (int) $retention,
    ]);
    log_activity('backup_schedule_update', 'Updated automatic backup schedule');
    redirect(APP_URL . '/settings/backup.php', 'Backup schedule saved.', 'success');
}
$backupSettings = get_app_settings($backupDefaults);
$backupDirectory = 'Not configured';
try {
    $backupDirectory = backup_storage_dir();
} catch (Throwable $e) {
    // The panel stays usable so production backup storage can be configured.
}

$pageTitle = 'Backup & Restore';

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Backup & Restore</h1>
        <p class="text-muted mb-0">Manage database backups and restore operations</p>
    </div>
</div>

<div class="row g-4">
    <!-- Create Backup -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-download me-2"></i>Create Backup</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= APP_URL ?>/settings/backup-create.php" onsubmit="return confirm('Create a full database backup?');">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Backup Type</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="backup_type" value="full" checked>
                            <label class="form-check-label">Full Backup (Structure + Data)</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="backup_type" value="structure">
                            <label class="form-check-label">Structure Only</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="backup_type" value="data">
                            <label class="form-check-label">Data Only</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Compression</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="compress" checked>
                            <label class="form-check-label">Compress with GZIP</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tables to Backup</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="tables[]" value="all" checked>
                            <label class="form-check-label">All Tables</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="tables[]" value="users">
                            <label class="form-check-label">Users</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="tables[]" value="employees">
                            <label class="form-check-label">Employees</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="tables[]" value="attendance">
                            <label class="form-check-label">Attendance</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="tables[]" value="leave_applications">
                            <label class="form-check-label">Leave Applications</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="tables[]" value="payroll">
                            <label class="form-check-label">Payroll</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-download me-1"></i> Generate Backup
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Scheduled Backups -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock me-2"></i>Scheduled Backups</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Enable Automatic Backups</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="auto_backup_enabled" <?= $backupSettings['backup_auto_enabled'] ? 'checked' : '' ?>>
                            <label class="form-check-label">Enable automatic daily backups</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Backup Time</label>
                        <input type="time" class="form-control" name="backup_time" value="<?= e($backupSettings['backup_time']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Retention Period (days)</label>
                        <input type="number" class="form-control" name="backup_retention" value="<?= e($backupSettings['backup_retention_days']) ?>" min="1" max="365" required>
                        <div class="form-text">Successful scheduled runs remove older HRMS backup files.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Backup Directory</label>
                        <input type="text" class="form-control" value="<?= e($backupDirectory) ?>" readonly>
                        <div class="form-text">Private backup directory; set HRMS_BACKUP_DIR outside the website on production.</div>
                    </div>
                    <div class="alert alert-info py-2">Automatic backups require the server task runner to execute <code>tasks/run_scheduled_backup.php</code> every 5 minutes. It creates at most one backup per day, at or shortly after the selected time.</div>
                    <?php if ($backupSettings['backup_last_run_date'] !== ''): ?>
                        <p class="text-muted small">Last successful scheduled backup: <?= e($backupSettings['backup_last_run_date']) ?></p>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">Save Schedule</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Existing Backups -->
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-hdd-stack me-2"></i>Existing Backups</h5>
                <button class="btn btn-sm btn-outline-primary" onclick="refreshBackups()">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                </button>
            </div>
            <div class="card-body">
                <div id="backupsList">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2">Loading backups...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Restore -->
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-upload me-2"></i>Restore Database</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <strong>Warning:</strong> Restoring a backup will overwrite the current database. This action cannot be undone. Make sure you have a current backup before proceeding.
                </div>
                
                <form method="POST" action="<?= APP_URL ?>/settings/backup-restore.php" enctype="multipart/form-data" onsubmit="return confirm('WARNING: This will overwrite the current database. Are you sure you want to continue?');">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Backup File</label>
                        <input type="file" class="form-control" name="backup_file" accept=".sql,.gz" required>
                        <div class="form-text">Select a .sql or .sql.gz backup file</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Options</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="drop_tables" checked>
                            <label class="form-check-label">Drop existing tables before restore</label>
                        </div>
                        <div class="form-text">Restore accepts SQL backups up to 50 MB. Use only a trusted backup.</div>
                    </div>
                    <button type="submit" class="btn btn-danger" onclick="return confirm('WARNING: This will overwrite the current database. This action cannot be undone. Continue?');">
                        <i class="bi bi-upload me-1"></i> Restore Database
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
async function refreshBackups() {
    const list = document.getElementById('backupsList');
    list.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="mt-2">Loading backups...</p></div>';
    
    try {
        const response = await fetch('<?= APP_URL ?>/settings/backup-list.php', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const html = await response.text();
        list.innerHTML = html;
    } catch (error) {
        list.innerHTML = '<div class="alert alert-danger">Error loading backups: ' + error.message + '</div>';
    }
}

// Load backups on page load
document.addEventListener('DOMContentLoaded', refreshBackups);
</script>
