<?php
/** Run from the operating system scheduler, never from a web request. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (get_app_setting('backup_auto_enabled', '0') !== '1') {
    exit("Automatic backups are disabled.\n");
}

$backupDir = backup_storage_dir();
$lock = fopen($backupDir . DIRECTORY_SEPARATOR . '.scheduled-backup.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit("Another scheduled backup is running.\n");
}

try {
    $today = date('Y-m-d');
    $targetTime = get_app_setting('backup_time', '02:00');
    $lastRun = get_app_setting('backup_last_run_date', '');
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $targetTime)) {
        throw new RuntimeException('The saved backup time is invalid.');
    }
    if (date('H:i') < $targetTime || $lastRun === $today) {
        exit("No backup is due.\n");
    }

    $backup = create_database_backup('full', true, ['all']);
    save_app_settings(['backup_last_run_date' => $today]);
    log_activity('backup_create', 'Created scheduled backup: ' . $backup['filename']);

    $retentionDays = max(1, min(365, (int) get_app_setting('backup_retention_days', '30')));
    $cutoff = time() - ($retentionDays * 86400);
    foreach (glob($backupDir . DIRECTORY_SEPARATOR . 'backup_*.sql*') ?: [] as $oldBackup) {
        if (is_file($oldBackup) && filemtime($oldBackup) < $cutoff) {
            unlink($oldBackup);
        }
    }

    echo "Created {$backup['filename']}\n";
} catch (Throwable $e) {
    error_log('HRMS scheduled backup failed: ' . $e->getMessage());
    fwrite(STDERR, "Scheduled backup failed. Check the protected server error log.\n");
    exit(1);
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
