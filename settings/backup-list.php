<?php
/**
 * Backup List (AJAX)
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$backupDir = backup_storage_dir();

if (!is_dir($backupDir)) {
    echo '<div class="alert alert-info">No backups directory found</div>';
    exit;
}

$files = glob($backupDir . '/*.{sql,sql.gz}', GLOB_BRACE);
usort($files, function($a, $b) {
    return filemtime($b) - filemtime($a);
});

if (empty($files)) {
    echo '<div class="empty-state py-4"><i class="bi bi-hdd-stack"></i><h5>No Backups Found</h5><p>Create your first backup</p></div>';
    exit;
}

echo '<div class="table-responsive"><table class="table table-hover mb-0"><thead class="table-light"><tr><th>Filename</th><th>Size</th><th>Created</th><th>Type</th><th class="text-end">Actions</th></tr></thead><tbody>';

foreach ($files as $file) {
    $filename = basename($file);
    $size = filesize($file);
    $modified = filemtime($file);
    $isGz = str_ends_with($filename, '.gz');
    
    echo '<tr>';
    echo '<td class="fw-medium">' . e($filename) . '</td>';
    echo '<td>' . format_bytes($size) . '</td>';
    echo '<td>' . format_datetime($modified) . '</td>';
    echo '<td><span class="badge ' . ($isGz ? 'bg-info' : 'bg-secondary') . '">' . ($isGz ? 'Compressed' : 'Plain SQL') . '</span></td>';
    echo '<td class="text-end">';
    echo '<a href="' . APP_URL . '/settings/backup-download.php?file=' . urlencode($filename) . '" class="btn btn-sm btn-outline-primary" title="Download"><i class="bi bi-download"></i></a> ';
    echo '<form action="' . APP_URL . '/settings/backup-delete.php" method="POST" class="d-inline" onsubmit="return confirm(\'Delete this backup?\');">';
    echo csrf_field();
    echo '<input type="hidden" name="filename" value="' . e($filename) . '">';
    echo '<button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>';
    echo '</form>';
    echo '</td>';
    echo '</tr>';
}

echo '</tbody></table></div>';

function format_bytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}
