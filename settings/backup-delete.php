<?php
/**
 * Delete Backup
 * HRMS - Human Resource Management System
 */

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

$filename = basename(input('filename', ''));
if (!$filename) {
    redirect(APP_URL . '/settings/backup.php', 'Invalid filename', 'error');
}

// Security: prevent directory traversal
$filename = basename($filename);
if (strpos($filename, '..') !== false || strpos($filename, '/') !== false) {
    redirect(APP_URL . '/settings/backup.php', 'Invalid filename', 'error');
}

$backupDir = backup_storage_dir();
$filepath = $backupDir . '/' . $filename;

if (!file_exists($filepath)) {
    redirect(APP_URL . '/settings/backup.php', 'File not found', 'error');
}

if (unlink($filepath)) {
    log_activity('backup_delete', "Deleted backup: {$filename}");
    redirect(APP_URL . '/settings/backup.php', 'Backup deleted successfully', 'success');
} else {
    redirect(APP_URL . '/settings/backup.php', 'Failed to delete backup', 'error');
}
