<?php
/** Create a database backup for an authenticated administrator. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/settings/backup.php', 'Invalid request method', 'error');
}
if (!verify_csrf()) {
    redirect(APP_URL . '/settings/backup.php', 'Invalid CSRF token', 'error');
}

$backupType = input('backup_type', 'full');
$tables = input('tables', ['all']);
if (!is_array($tables)) {
    $tables = [];
}
$tables = array_values(array_filter($tables, static fn($table) => is_string($table) && preg_match('/^[A-Za-z0-9_]+$/', $table)));

try {
    $backup = create_database_backup($backupType, input('compress') !== '', $tables);
    log_activity('backup_create', "Created {$backupType} backup: {$backup['filename']}");
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $backup['filename'] . '"');
    header('Content-Length: ' . filesize($backup['path']));
    header('Cache-Control: no-store, private, max-age=0');
    header('Pragma: no-cache');
    readfile($backup['path']);
    exit;
} catch (Throwable $e) {
    error_log('HRMS backup creation failed: ' . $e->getMessage());
    redirect(APP_URL . '/settings/backup.php', 'Backup failed. Check the protected server error log.', 'error');
}
