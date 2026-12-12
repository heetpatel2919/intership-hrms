<?php
/**
 * Download Backup
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$filename = basename(input('file', ''));
if (!$filename) {
    http_response_code(400);
    exit('Invalid filename');
}

// Security: prevent directory traversal
$filename = basename($filename);
if (strpos($filename, '..') !== false || strpos($filename, '/') !== false) {
    http_response_code(400);
    exit('Invalid filename');
}

$backupDir = backup_storage_dir();
$filepath = $backupDir . '/' . $filename;

if (!file_exists($filepath)) {
    http_response_code(404);
    exit('File not found');
}

// Log download
log_activity('backup_download', "Downloaded backup: {$filename}");

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: no-store, private, max-age=0');
header('Pragma: no-cache');

readfile($filepath);
exit;
