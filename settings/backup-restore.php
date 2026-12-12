<?php
/**
 * Restore Database from Backup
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

$dropTables = input('drop_tables') ? true : false;

if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
    redirect(APP_URL . '/settings/backup.php', 'No backup file uploaded', 'error');
}

$file = $_FILES['backup_file'];
$maxBackupBytes = 50 * 1024 * 1024;
if ((int) ($file['size'] ?? 0) > $maxBackupBytes) {
    redirect(APP_URL . '/settings/backup.php', 'Backup file exceeds the 50 MB limit', 'error');
}
$filename = $file['name'];
$tmpName = $file['tmp_name'];

// Validate file extension
$allowedExt = ['sql', 'gz'];
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
if (!in_array($ext, $allowedExt)) {
    redirect(APP_URL . '/settings/backup.php', 'Invalid file type. Only .sql and .gz files allowed', 'error');
}

$backupDir = backup_storage_dir();

$targetPath = $backupDir . '/restore_' . bin2hex(random_bytes(16)) . '.' . $ext;
if (!move_uploaded_file($tmpName, $targetPath)) {
    redirect(APP_URL . '/settings/backup.php', 'Failed to save uploaded file', 'error');
}

try {
    $sql = '';
    
    if (str_ends_with($targetPath, '.gz')) {
        $fp = gzopen($targetPath, 'r');
        if (!$fp) throw new Exception('Failed to open gzipped file');
        while (!gzeof($fp)) {
            $remaining = $maxBackupBytes + 1 - strlen($sql);
            if ($remaining <= 0) {
                gzclose($fp);
                throw new Exception('Expanded backup exceeds the 50 MB limit');
            }
            $sql .= gzread($fp, min(8192, $remaining));
        }
        gzclose($fp);
    } else {
        $sql = file_get_contents($targetPath, false, null, 0, $maxBackupBytes + 1);
    }
    if (strlen($sql) > $maxBackupBytes) {
        throw new Exception('Expanded backup exceeds the 50 MB limit');
    }
    
    if (empty($sql)) {
        throw new Exception('Backup file is empty');
    }
    
    // Keep semicolons inside quoted values intact when parsing HRMS SQL backups.
    $statements = split_sql_statements($sql);
    
    db()->beginTransaction();
    
    if ($dropTables) {
        // Get all tables and drop them
        $tables = db()->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        db()->exec("SET FOREIGN_KEY_CHECKS = 0");
        foreach ($tables as $table) {
            db()->exec("DROP TABLE IF EXISTS `{$table}`");
        }
        db()->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
    
    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if (!empty($stmt) && !str_starts_with($stmt, '--')) {
            db()->exec($stmt);
        }
    }
    
    db()->commit();
    
    if (file_exists($targetPath)) {
        unlink($targetPath);
    }
    log_activity('backup_restore', "Restored database from backup: {$filename}");
    
    redirect(APP_URL . '/settings/backup.php', 'Database restored successfully from ' . $filename, 'success');
    
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    // Clean up uploaded file
    if (file_exists($targetPath)) unlink($targetPath);
    
    error_log('HRMS backup restore failed: ' . $e->getMessage());
    redirect(APP_URL . '/settings/backup.php', 'Restore failed. Check the protected server error log.', 'error');
}
