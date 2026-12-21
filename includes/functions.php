<?php
/**
 * Helper Functions
 * HRMS - Human Resource Management System
 */

// Prevent direct access
if (!defined('HRMS_INIT')) {
    die('Direct access not permitted');
}

/**
 * Get PDO instance
 */
function db(): PDO
{
    return $GLOBALS['pdo'];
}

/**
 * Execute a SELECT query and return all results
 */
function db_select(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Execute a SELECT query and return single result
 */
function db_select_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() ?: null;
}

/**
 * Execute INSERT query and return last insert ID
 */
function db_insert(string $table, array $data): int
{
    $columns = implode(', ', array_keys($data));
    $placeholders = ':' . implode(', :', array_keys($data));
    $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
    
    $stmt = db()->prepare($sql);
    $stmt->execute($data);
    
    return (int) db()->lastInsertId();
}

/**
 * Execute UPDATE query and return affected rows
 */
function db_update(string $table, array $data, string $where, array $whereParams = []): int
{
    $setClause = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($data)));
    $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
    
    $params = array_merge(array_values($data), $whereParams);
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->rowCount();
}

/**
 * Execute DELETE query and return affected rows
 */
function db_delete(string $table, string $where, array $params = []): int
{
    $sql = "DELETE FROM {$table} WHERE {$where}";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/**
 * Read application settings, falling back to the supplied defaults.
 */
function get_app_settings(array $defaults): array
{
    $stored = db_select('SELECT setting_key, setting_value FROM app_settings');
    $values = [];
    foreach ($stored as $row) {
        $values[$row['setting_key']] = $row['setting_value'];
    }

    foreach ($defaults as $key => $default) {
        if (!array_key_exists($key, $values)) {
            continue;
        }
        if (is_array($default)) {
            $decoded = json_decode($values[$key], true);
            $defaults[$key] = is_array($decoded) ? $decoded : $default;
        } elseif (is_bool($default)) {
            $defaults[$key] = $values[$key] === '1';
        } else {
            $defaults[$key] = $values[$key];
        }
    }
    return $defaults;
}

/**
 * Read one setting without changing the configured default when it is absent.
 */
function get_app_setting(string $key, string $default = ''): string
{
    $row = db_select_one('SELECT setting_value FROM app_settings WHERE setting_key = ?', [$key]);
    return $row ? (string) $row['setting_value'] : $default;
}

/**
 * Save a set of application settings atomically.
 */
function save_app_settings(array $values): void
{
    $stmt = db()->prepare(
        'INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP'
    );
    db()->beginTransaction();
    try {
        foreach ($values as $key => $value) {
            if (!preg_match('/^[a-z][a-z0-9_]{0,99}$/', (string) $key)) {
                throw new InvalidArgumentException('Invalid application setting key');
            }
            $stored = is_array($value)
                ? json_encode(array_values($value), JSON_THROW_ON_ERROR)
                : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);
            $stmt->execute([$key, $stored]);
        }
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }
}

/** Approved application accent themes and their CSS variable values. */
function branding_theme_palette(): array
{
    return [
        'primary' => ['primary' => '#2563eb', 'hover' => '#1d4ed8', 'light' => '#dbeafe'],
        'success' => ['primary' => '#16a34a', 'hover' => '#15803d', 'light' => '#dcfce7'],
        'danger' => ['primary' => '#dc2626', 'hover' => '#b91c1c', 'light' => '#fee2e2'],
        'warning' => ['primary' => '#f59e0b', 'hover' => '#d97706', 'light' => '#fef3c7'],
        'info' => ['primary' => '#0ea5e9', 'hover' => '#0284c7', 'light' => '#e0f2fe'],
        'secondary' => ['primary' => '#64748b', 'hover' => '#475569', 'light' => '#f1f5f9'],
        'purple' => ['primary' => '#8b5cf6', 'hover' => '#7c3aed', 'light' => '#ede9fe'],
        'pink' => ['primary' => '#ec4899', 'hover' => '#db2777', 'light' => '#fce7f3'],
        'teal' => ['primary' => '#14b8a6', 'hover' => '#0d9488', 'light' => '#ccfbf1'],
    ];
}

/**
 * Sanitize output for HTML
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize output for HTML attributes
 */
function ea(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Check if request is POST
 */
function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Check if request is AJAX
 */
function is_ajax(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get input value with default
 */
function input(string $key, $default = ''): string
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_scalar($value) ? (string) $value : (is_scalar($default) ? (string) $default : '');
}

/**
 * Get integer input
 */
function input_int(string $key, int $default = 0): int
{
    $value = input($key);
    $validated = filter_var($value, FILTER_VALIDATE_INT);
    return $validated !== false ? (int) $validated : $default;
}

/**
 * Get float input
 */
function input_float(string $key, float $default = 0.0): float
{
    $value = input($key);
    return is_numeric($value) ? (float) $value : $default;
}

/**
 * Get an array input without accepting scalar values as arrays.
 */
function input_array(string $key): array
{
    $value = $_POST[$key] ?? $_GET[$key] ?? [];
    return is_array($value) ? $value : [];
}

/**
 * Redirect with optional message
 */
function redirect(string $url, string $message = '', string $type = 'success'): never
{
    if ($message) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }
    header("Location: {$url}");
    exit;
}

/**
 * Get and clear flash message
 */
function flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Generate CSRF token field
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(CSRF_TOKEN) . '">';
}

/**
 * Verify CSRF token
 */
function verify_csrf(): bool
{
    if (!is_post()) return true;
    
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals(CSRF_TOKEN, $token);
}

/**
 * Hash password
 */
function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 */
function verify_password(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

/**
 * Check if user is logged in
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/** Add employee self-service account fields to existing installations. */
function ensure_employee_login_schema(): void
{
    static $ready = false;
    if ($ready) return;

    $userColumns = db_select('SHOW COLUMNS FROM users');
    $userColumnNames = array_column($userColumns, 'Field');
    $roleColumn = null;
    foreach ($userColumns as $column) {
        if ($column['Field'] === 'role') $roleColumn = $column;
    }
    if ($roleColumn && !str_contains((string) $roleColumn['Type'], 'employee')) {
        db()->exec("ALTER TABLE users MODIFY role ENUM('admin', 'hr', 'employee') NOT NULL DEFAULT 'hr'");
    }
    if (!in_array('must_change_password', $userColumnNames, true)) {
        db()->exec('ALTER TABLE users ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER status');
    }

    $employeeColumns = db_select('SHOW COLUMNS FROM employees');
    if (!in_array('employee_user_id', array_column($employeeColumns, 'Field'), true)) {
        db()->exec('ALTER TABLE employees ADD COLUMN employee_user_id INT NULL UNIQUE AFTER user_id, ADD CONSTRAINT fk_employee_login_user FOREIGN KEY (employee_user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE');
    }
    $ready = true;
}

/**
 * Get current user
 */
function current_user(): ?array
{
    if (!is_logged_in()) return null;
    ensure_employee_login_schema();
    return db_select_one(
        'SELECT id, username, email, first_name, last_name, role, status, must_change_password FROM users WHERE id = ?',
        [$_SESSION['user_id']]
    );
}

/**
 * Check if user has role
 */
function has_role(string $role): bool
{
    $user = current_user();
    return $user && $user['role'] === $role;
}

/**
 * Check if user is admin
 */
function is_admin(): bool
{
    return has_role('admin');
}

/**
 * Check if user is HR
 */
function is_hr(): bool
{
    return has_role('hr');
}

function is_employee(): bool
{
    return has_role('employee');
}

/**
 * Require login
 */
function require_login(): void
{
    if (!is_logged_in()) {
        redirect(APP_URL . '/login.php');
    }

    check_session_timeout();
    if (!is_logged_in()) {
        return;
    }

    $user = current_user();
    if (!$user || $user['status'] !== 'active') {
        logout_user();
        redirect(APP_URL . '/login.php', 'Your account is inactive. Please contact an administrator.', 'error');
    }
    if ($user['role'] !== 'admin' && get_app_setting('system_maintenance_mode', '0') === '1') {
        http_response_code(503);
        exit('The HRMS is temporarily unavailable for maintenance.');
    }

    $currentPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if (!empty($user['must_change_password']) && !in_array($currentPage, ['change-password.php', 'logout.php'], true)) {
        redirect(APP_URL . '/settings/change-password.php', 'Change your temporary password to continue.', 'warning');
    }

    if (!headers_sent()) {
        header('Cache-Control: no-store, private, max-age=0');
        header('Pragma: no-cache');
    }

    auto_checkout_stale_attendance_records();
}

/**
 * Require admin role
 */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        redirect(is_employee() ? APP_URL . '/employee-dashboard.php' : APP_URL . '/dashboard.php', 'Access denied. Admin only.', 'error');
    }
}

/**
 * Require HR or Admin role
 */
function require_hr(): void
{
    require_login();
    if (!is_hr() && !is_admin()) {
        redirect(is_employee() ? APP_URL . '/employee-dashboard.php' : APP_URL . '/dashboard.php', 'Access denied. HR or Admin only.', 'error');
    }
}

/**
 * Log activity
 */
function log_activity(string $action, string $description = ''): void
{
    if (!is_logged_in()) return;
    
    db_insert('activity_logs', [
        'user_id' => $_SESSION['user_id'],
        'action' => $action,
        'description' => $description,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
    ]);
}

/**
 * Format date for display
 */
function format_date(?string $date, string $format = 'd M Y'): string
{
    if (!$date) return '-';
    if ($format === 'd M Y') {
        $format = get_app_setting('system_date_format', $format);
    }
    return date($format, strtotime($date));
}

/**
 * Format datetime for display
 */
function format_datetime(?string $datetime, string $format = 'd M Y, h:i A'): string
{
    if (!$datetime) return '-';
    if ($format === 'd M Y, h:i A') {
        $format = get_app_setting('system_date_format', 'd/m/Y') . ', ' . get_app_setting('system_time_format', 'h:i A');
    }
    return date($format, strtotime($datetime));
}

/**
 * Format time for display
 */
function format_time(?string $time, string $format = 'h:i A'): string
{
    if (!$time) return '-';
    if ($format === 'h:i A') {
        $format = get_app_setting('system_time_format', $format);
    }
    return date($format, strtotime($time));
}

/**
 * Format currency
 */
function format_currency(float $amount, string $currency = '₹'): string
{
    $format = get_app_setting('system_number_format', 'en-IN');
    if ($format === 'de-DE') {
        $formatted = number_format($amount, 2, ',', '.');
    } elseif ($format === 'en-IN') {
        $fixed = number_format($amount, 2, '.', '');
        [$integer, $fraction] = explode('.', $fixed, 2);
        if (strlen($integer) > 3) {
            $lastThree = substr($integer, -3);
            $leading = substr($integer, 0, -3);
            $leading = preg_replace('/\\B(?=(?:\\d{2})+(?!\\d))/', ',', $leading);
            $integer = $leading . ',' . $lastThree;
        }
        $formatted = $integer . '.' . $fraction;
    } else {
        $formatted = number_format($amount, 2, '.', ',');
    }
    return $currency . ' ' . $formatted;
}

/** Write a CSV row while preventing spreadsheet formula execution. */
function safe_fputcsv($stream, array $fields): int|false
{
    $safeFields = array_map(static function ($value) {
        if (!is_string($value)) {
            return $value;
        }
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) ? "'" . $value : $value;
    }, $fields);
    return fputcsv($stream, $safeFields, ',', '"', '');
}

/** Resolve backup storage to a writable directory outside the document root. */
function backup_storage_dir(): string
{
    $configured = getenv('HRMS_BACKUP_DIR');
    $environment = defined('HRMS_ENVIRONMENT') ? HRMS_ENVIRONMENT : strtolower((string) (getenv('HRMS_ENV') ?: 'local'));
    if ($environment === 'production'
        && ($configured === false || $configured === '')) {
        throw new RuntimeException('Production must configure a persistent private HRMS_BACKUP_DIR.');
    }
    $directory = $configured !== false && $configured !== ''
        ? $configured
        : rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'hrms-backups';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Private backup storage is unavailable.');
    }
    $realDirectory = realpath($directory);
    $realRoot = realpath(BASE_PATH);
    if ($realDirectory === false || $realRoot === false) {
        throw new RuntimeException('Private backup storage could not be resolved.');
    }
    $candidate = strtolower(rtrim($realDirectory, '\\/'));
    $publicRoots = [$realRoot];
    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($documentRoot !== false) {
        $publicRoots[] = $documentRoot;
    }
    foreach ($publicRoots as $publicRoot) {
        $root = strtolower(rtrim($publicRoot, '\\/'));
        if ($candidate === $root || str_starts_with($candidate . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Backup storage must be outside the public web root.');
        }
    }
    return $realDirectory;
}

/** Create a SQL backup in the private backup directory. */
function create_database_backup(string $backupType = 'full', bool $compress = true, array $requestedTables = ['all']): array
{
    if (!in_array($backupType, ['full', 'structure', 'data'], true)) {
        throw new InvalidArgumentException('Invalid backup type.');
    }
    $backupDir = backup_storage_dir();
    $databaseName = (string) (require BASE_PATH . '/config/database.php')['dbname'];
    $filename = 'backup_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $databaseName) . '_' . date('Y-m-d_H-i-s') . '.sql' . ($compress ? '.gz' : '');
    $filepath = $backupDir . DIRECTORY_SEPARATOR . $filename;
    $output = $compress ? gzopen($filepath, 'wb9') : fopen($filepath, 'wb');
    if ($output === false) {
        throw new RuntimeException('Could not create backup file.');
    }
    $write = static function (string $content) use ($compress, $output): void {
        $written = $compress ? gzwrite($output, $content) : fwrite($output, $content);
        if ($written === false || $written !== strlen($content)) {
            throw new RuntimeException('Could not write the complete backup.');
        }
    };

    try {
        $write("SET FOREIGN_KEY_CHECKS=0;\n\n");
        $availableTables = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $tables = in_array('all', $requestedTables, true)
            ? $availableTables
            : array_values(array_intersect($availableTables, $requestedTables));
        if (!$tables) {
            throw new InvalidArgumentException('Select at least one valid table to back up.');
        }
        foreach ($tables as $table) {
            $quotedTable = '`' . str_replace('`', '``', $table) . '`';
            if ($backupType === 'full' || $backupType === 'structure') {
                $create = db()->query('SHOW CREATE TABLE ' . $quotedTable)->fetch(PDO::FETCH_NUM);
                if (!$create) {
                    throw new RuntimeException('Could not read a table definition.');
                }
                $write($create[1] . ";\n\n");
            }
            if ($backupType !== 'full' && $backupType !== 'data') {
                continue;
            }
            $rows = db()->query('SELECT * FROM ' . $quotedTable);
            $columns = null;
            while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                if ($columns === null) {
                    $columns = array_keys($row);
                    $quotedColumns = implode(', ', array_map(static fn($column) => '`' . str_replace('`', '``', $column) . '`', $columns));
                }
                $values = [];
                foreach ($row as $value) {
                    $values[] = $value === null ? 'NULL' : db()->quote((string) $value);
                }
                $write('INSERT INTO ' . $quotedTable . ' (' . $quotedColumns . ') VALUES (' . implode(', ', $values) . ");\n");
            }
            $write("\n");
        }
        $write("SET FOREIGN_KEY_CHECKS=1;\n");
        if ($compress) {
            gzclose($output);
        } else {
            fclose($output);
        }
    } catch (Throwable $e) {
        if ($compress) {
            gzclose($output);
        } else {
            fclose($output);
        }
        if (is_file($filepath)) {
            unlink($filepath);
        }
        throw $e;
    }

    return ['filename' => $filename, 'path' => $filepath];
}

/** Split a SQL dump on statement terminators, preserving semicolons inside quoted values. */
function split_sql_statements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $quote = null;
    $length = strlen($sql);
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        if ($quote !== null) {
            $buffer .= $char;
            if ($char === '\\' && $quote !== '`' && $i + 1 < $length) {
                $buffer .= $sql[++$i];
            } elseif ($char === $quote) {
                if ($i + 1 < $length && $sql[$i + 1] === $quote) {
                    $buffer .= $sql[++$i];
                } else {
                    $quote = null;
                }
            }
            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $buffer .= $char;
        } elseif ($char === ';') {
            if (trim($buffer) !== '') {
                $statements[] = trim($buffer);
            }
            $buffer = '';
        } else {
            $buffer .= $char;
        }
    }
    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }
    return $statements;
}

/**
 * Generate unique employee ID
 */
function generate_employee_id(): string
{
    $year = date('Y');
    $prefix = "EMP-{$year}-";
    
    $last = db_select_one(
        "SELECT employee_id FROM employees WHERE employee_id LIKE ? ORDER BY id DESC LIMIT 1",
        [$prefix . '%']
    );
    
    if ($last) {
        $lastNum = (int) substr($last['employee_id'], -4);
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    
    return $prefix . str_pad((string) $newNum, 4, '0', STR_PAD_LEFT);
}

/**
 * Calculate age from date of birth
 */
function calculate_age(string $dob): int
{
    return (int) date_diff(date_create($dob), date_create('today'))->format('%y');
}

/**
 * Calculate tenure in months
 */
function calculate_tenure_months(string $doj): int
{
    return (int) date_diff(date_create($doj), date_create('today'))->format('%m');
}

/**
 * Get working days in month (excluding weekends)
 */
function get_working_days(int $month, int $year): int
{
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    $monthStart = sprintf('%04d-%02d-01', $year, $month);
    $holidays = holiday_names_between($monthStart, date('Y-m-t', strtotime($monthStart)));
    $workingDays = 0;
    
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $dayOfWeek = date('N', strtotime("{$year}-{$month}-{$day}"));
        $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
        if (attendance_is_scheduled_working_day($date, $holidays)) {
            $workingDays++;
        }
    }
    
    return $workingDays;
}

/**
 * Check if date is weekend
 */
function is_weekend(string $date): bool
{
    return date('N', strtotime($date)) >= 6;
}

/** Persist dates that HR has explicitly scheduled as working days. */
function ensure_attendance_working_day_overrides_table(): void
{
    static $ready = false;
    if ($ready) return;
    db()->exec('CREATE TABLE IF NOT EXISTS attendance_working_day_overrides (
        work_date DATE PRIMARY KEY,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    db()->exec('DELETE FROM attendance_working_day_overrides WHERE DAYOFWEEK(work_date) = 1');
    $ready = true;
}

function attendance_is_national_holiday(string $date): bool
{
    static $cache = [];
    if (array_key_exists($date, $cache)) return $cache[$date];
    $monthDay = date('m-d', strtotime($date));
    if (in_array($monthDay, ['01-26', '08-15', '10-02'], true)) return $cache[$date] = true;

    ensure_holiday_employee_scope_column();
    $cache[$date] = (bool) db_select_one(
        'SELECT id FROM holidays
         WHERE holiday_type = ? AND (holiday_date = ? OR (is_recurring = 1 AND MONTH(holiday_date) = MONTH(?) AND DAY(holiday_date) = DAY(?)))
         LIMIT 1',
        ['national', $date, $date, $date]
    );
    return $cache[$date];
}

function attendance_is_marked_working_day(string $date): bool
{
    static $cache = [];
    if (array_key_exists($date, $cache)) return $cache[$date];
    ensure_attendance_working_day_overrides_table();
    return $cache[$date] = (bool) db_select_one('SELECT work_date FROM attendance_working_day_overrides WHERE work_date = ?', [$date]);
}

function attendance_set_working_day(string $date, ?int $userId = null): void
{
    if (date('N', strtotime($date)) === '7' || attendance_is_national_holiday($date)) {
        throw new InvalidArgumentException('Sundays and national holidays cannot be made working days');
    }
    ensure_attendance_working_day_overrides_table();
    db()->prepare('INSERT INTO attendance_working_day_overrides (work_date, created_by) VALUES (?, ?) ON DUPLICATE KEY UPDATE created_by = VALUES(created_by)')
        ->execute([$date, $userId]);
}

function attendance_remove_working_day_override(string $date): void
{
    ensure_attendance_working_day_overrides_table();
    db()->prepare('DELETE FROM attendance_working_day_overrides WHERE work_date = ?')->execute([$date]);
}

/** A scheduled working day includes explicit HR overrides and excludes national/company holidays. */
function attendance_is_scheduled_working_day(string $date, array $holidayNames = []): bool
{
    if (attendance_is_national_holiday($date)) return false;
    if (date('N', strtotime($date)) === '7') return false;
    if (attendance_is_marked_working_day($date)) return true;
    return !is_weekend($date) && !isset($holidayNames[$date]);
}

/** Ensure holidays can optionally apply to one employee instead of the whole organization. */
function ensure_holiday_employee_scope_column(): void
{
    static $checked = false;
    if ($checked) return;
    $column = db_select_one("SHOW COLUMNS FROM holidays LIKE 'employee_id'");
    if (!$column) {
        db()->exec('ALTER TABLE holidays ADD COLUMN employee_id INT NULL AFTER id, ADD INDEX idx_holiday_employee_date (employee_id, holiday_date)');
    }
    $indexes = db_select('SHOW INDEX FROM holidays');
    $indexNames = array_unique(array_column($indexes, 'Key_name'));
    if (in_array('uk_holiday_name_date', $indexNames, true)) {
        db()->exec('ALTER TABLE holidays DROP INDEX uk_holiday_name_date, ADD UNIQUE KEY uk_holiday_name_date_scope (name, holiday_date, employee_id)');
    } elseif (!in_array('uk_holiday_name_date_scope', $indexNames, true)) {
        db()->exec('ALTER TABLE holidays ADD UNIQUE KEY uk_holiday_name_date_scope (name, holiday_date, employee_id)');
    }
    $checked = true;
}

/** Return configured holiday names by date, expanding annual holidays. */
function holiday_names_between(string $startDate, string $endDate, ?int $employeeId = null): array
{
    if (!validate_date($startDate) || !validate_date($endDate) || $startDate > $endDate) return [];
    ensure_holiday_employee_scope_column();
    $scopeFilter = $employeeId !== null ? ' AND (employee_id IS NULL OR employee_id = ?)' : ' AND employee_id IS NULL';
    $holidayParams = [$startDate, $endDate];
    if ($employeeId !== null) $holidayParams[] = $employeeId;
    $rows = db_select(
        'SELECT name, holiday_date, is_recurring FROM holidays
         WHERE ((is_recurring = 0 AND holiday_date BETWEEN ? AND ?) OR is_recurring = 1)' . $scopeFilter,
        $holidayParams
    );
    $names = [];
    $startYear = (int) substr($startDate, 0, 4);
    $endYear = (int) substr($endDate, 0, 4);
    foreach ($rows as $row) {
        if (!(bool) $row['is_recurring']) {
            $dates = [$row['holiday_date']];
        } else {
            $dates = [];
            $month = (int) substr($row['holiday_date'], 5, 2);
            $day = (int) substr($row['holiday_date'], 8, 2);
            for ($year = $startYear; $year <= $endYear; $year++) {
                if (checkdate($month, $day, $year)) $dates[] = sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }
        foreach ($dates as $date) {
            if ($date >= $startDate && $date <= $endDate) $names[$date][] = $row['name'];
        }
    }
    // India's fixed national holidays apply even when the calendar has not been entered manually.
    $fixedNationalHolidays = ['-01-26' => 'Republic Day', '-08-15' => 'Independence Day', '-10-02' => 'Gandhi Jayanti'];
    for ($year = $startYear; $year <= $endYear; $year++) {
        foreach ($fixedNationalHolidays as $suffix => $name) {
            $date = $year . $suffix;
            if ($date >= $startDate && $date <= $endDate) $names[$date][] = $name;
        }
    }
    foreach ($names as $date => $dayNames) {
        $names[$date] = implode(', ', array_unique($dayNames));
        if (attendance_is_marked_working_day($date) && !attendance_is_national_holiday($date)) unset($names[$date]);
    }
    return $names;
}

/** A configured holiday overrides the weekend label; otherwise show the weekday name. */
function attendance_non_working_label(string $date, array $holidayNames = []): ?string
{
    if (attendance_is_national_holiday($date)) return (string) ($holidayNames[$date] ?? 'National Holiday');
    if (date('N', strtotime($date)) === '7') {
        return (string) ($holidayNames[$date] ?? date('l', strtotime($date)));
    }
    if (attendance_is_marked_working_day($date)) return null;
    if (isset($holidayNames[$date])) return (string) $holidayNames[$date];
    return is_weekend($date) ? date('l', strtotime($date)) : null;
}

/** Return the configured leave-year label for a date. */
function leave_year_for_date(string $date): int
{
    $startMonth = max(1, min(12, (int) get_app_setting('leave_leave_year_start', '1')));
    $year = (int) date('Y', strtotime($date));
    return (int) date('n', strtotime($date)) < $startMonth ? $year - 1 : $year;
}

/** Return holiday dates that fall in a validated date range, including annual repeats. */
function holiday_dates_between(string $startDate, string $endDate, ?int $employeeId = null): array
{
    return array_keys(holiday_names_between($startDate, $endDate, $employeeId));
}

/** Return the report period and scheduled Monday-to-Friday days for a month. */
function attendance_work_period_for_month(int $month, int $year, ?int $employeeId = null): array
{
    if ($month < 1 || $month > 12 || $year < 1) {
        return ['start_date' => '', 'end_date' => '', 'working_days' => 0, 'holidays' => []];
    }

    $monthStart = sprintf('%04d-%02d-01', $year, $month);
    $calendarEnd = date('Y-m-t', strtotime($monthStart));
    $today = date('Y-m-d');
    if ($monthStart > $today) {
        return [
            'start_date' => $monthStart,
            'end_date' => date('Y-m-d', strtotime($monthStart . ' -1 day')),
            'working_days' => 0,
            'holidays' => [],
        ];
    }

    $periodEnd = $calendarEnd < $today ? $calendarEnd : $today;
    $holidays = holiday_names_between($monthStart, $periodEnd, $employeeId);
    $workingDays = 0;
    for ($date = new DateTimeImmutable($monthStart), $lastDate = new DateTimeImmutable($periodEnd);
        $date <= $lastDate;
        $date = $date->modify('+1 day')) {
        if (attendance_is_scheduled_working_day($date->format('Y-m-d'), $holidays)) {
            $workingDays++;
        }
    }

    return ['start_date' => $monthStart, 'end_date' => $periodEnd, 'working_days' => $workingDays, 'holidays' => $holidays];
}

/** Ensure payroll snapshots can store the service increment as a separate earning. */
function ensure_payroll_increment_column(): void
{
    $columns = db_select('SHOW COLUMNS FROM payroll');
    if (!in_array('increment_amount', array_column($columns, 'Field'), true)) {
        db()->exec('ALTER TABLE payroll ADD COLUMN increment_amount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER other_allowance');
    }
}

/** Apply recurring service increments using the current local date for eligibility. */
function payroll_service_increment(?string $dateOfJoining, int $month, int $year): float
{
    if (!$dateOfJoining || !validate_date($dateOfJoining) || $month < 1 || $month > 12 || $year < 1) {
        return 0.0;
    }

    $joiningDate = new DateTimeImmutable($dateOfJoining);
    $fiveYearAnniversary = $joiningDate->modify('+5 years');
    $tenYearAnniversary = $joiningDate->modify('+10 years');
    // Past payroll uses the end of its period. Current and future payroll
    // cannot award service that has not yet been completed.
    $periodEnd = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
    $periodEnd = $periodEnd->modify('last day of this month');
    $today = new DateTimeImmutable('today');
    $eligibilityDate = $periodEnd < $today ? $periodEnd : $today;
    if ($tenYearAnniversary <= $eligibilityDate) {
        return 20000.0;
    }
    return $fiveYearAnniversary <= $eligibilityDate ? 10000.0 : 0.0;
}

/** Calculate unpaid absence and half-day deductions for a payroll month.
 * Approved leave and weekends are not deducted. Missing weekday attendance rows
 * through yesterday (or the end of a past month) are treated as absences.
 */
function payroll_attendance_deduction(int $employeeId, int $month, int $year, float $monthlyGross, ?string $dateOfJoining = null): array
{
    $monthStart = sprintf('%04d-%02d-01', $year, $month);
    $monthEnd = date('Y-m-t', strtotime($monthStart));
    $today = date('Y-m-d');
    if ($monthStart > $today) {
        return ['absent_days' => 0, 'half_days' => 0, 'scheduled_days' => 0, 'deduction' => 0.0];
    }

    $periodEnd = $monthEnd < $today ? $monthEnd : date('Y-m-d', strtotime($today . ' -1 day'));
    if ($periodEnd < $monthStart) {
        return ['absent_days' => 0, 'half_days' => 0, 'scheduled_days' => 0, 'deduction' => 0.0];
    }
    $holidayNames = holiday_names_between($monthStart, $monthEnd, $employeeId);
    $scheduledDays = 0;
    $attendanceByDate = [];
    $attendanceRows = db_select(
        'SELECT attendance_date, status FROM attendance WHERE employee_id = ? AND attendance_date BETWEEN ? AND ?',
        [$employeeId, $monthStart, $periodEnd]
    );
    foreach ($attendanceRows as $row) {
        $attendanceByDate[$row['attendance_date']] = $row['status'];
    }

    $approvedLeaveDates = [];
    $leaveRows = db_select(
        'SELECT start_date, end_date, total_days FROM leave_applications
         WHERE employee_id = ? AND status = ? AND start_date <= ? AND end_date >= ?',
        [$employeeId, 'approved', $periodEnd, $monthStart]
    );
    foreach ($leaveRows as $leave) {
        $start = max($monthStart, $leave['start_date']);
        $end = min($periodEnd, $leave['end_date']);
        for ($date = new DateTimeImmutable($start), $last = new DateTimeImmutable($end); $date <= $last; $date = $date->modify('+1 day')) {
            if (attendance_is_scheduled_working_day($date->format('Y-m-d'), $holidayNames)) {
                $key = $date->format('Y-m-d');
                $fraction = $leave['start_date'] === $leave['end_date'] && (float) $leave['total_days'] === 0.5 ? 0.5 : 1.0;
                $approvedLeaveDates[$key] = max($approvedLeaveDates[$key] ?? 0.0, $fraction);
            }
        }
    }

    $absentDays = 0.0;
    $halfDays = 0.0;
    for ($date = new DateTimeImmutable($monthStart), $last = new DateTimeImmutable($periodEnd); $date <= $last; $date = $date->modify('+1 day')) {
        $dateKey = $date->format('Y-m-d');
        if (!attendance_is_scheduled_working_day($dateKey, $holidayNames) || ($dateOfJoining && $dateKey < $dateOfJoining)) {
            continue;
        }
        $scheduledDays++;
        $status = $attendanceByDate[$dateKey] ?? 'absent';
        $paidLeave = $approvedLeaveDates[$dateKey] ?? 0.0;
        if ($status === 'absent') {
            $absentDays += max(0.0, 1.0 - $paidLeave);
        } elseif ($status === 'half_day') {
            $halfDays += max(0.0, 0.5 - $paidLeave) * 2;
        }
    }

    $daysInMonth = 0;
    for ($date = new DateTimeImmutable($monthStart), $last = new DateTimeImmutable($monthEnd); $date <= $last; $date = $date->modify('+1 day')) {
        if (attendance_is_scheduled_working_day($date->format('Y-m-d'), $holidayNames)) {
            $daysInMonth++;
        }
    }

    $dailyRate = $daysInMonth > 0 ? $monthlyGross / $daysInMonth : 0.0;
    return [
        'absent_days' => $absentDays,
        'half_days' => $halfDays,
        'scheduled_days' => $scheduledDays,
        'deduction' => round($dailyRate * ($absentDays + ($halfDays * 0.5)), 2),
    ];
}

/** Return approved leave days by employee for one report month up to its end date. */
function approved_leave_days_for_month(int $month, int $year, ?string $throughDate = null): array
{
    if ($month < 1 || $month > 12 || $year < 1) {
        return [];
    }

    $monthStart = sprintf('%04d-%02d-01', $year, $month);
    $monthEnd = date('Y-m-t', strtotime($monthStart));
    if ($throughDate !== null && $throughDate < $monthEnd) {
        $monthEnd = $throughDate;
    }
    if ($monthEnd < $monthStart) {
        return [];
    }
    $applications = db_select(
        'SELECT employee_id, start_date, end_date, total_days
         FROM leave_applications
         WHERE status = ? AND start_date <= ? AND end_date >= ?',
        ['approved', $monthEnd, $monthStart]
    );
    $daysByEmployee = [];

    foreach ($applications as $application) {
        $startDate = $application['start_date'] > $monthStart ? $application['start_date'] : $monthStart;
        $endDate = $application['end_date'] < $monthEnd ? $application['end_date'] : $monthEnd;

        $employeeHolidayNames = holiday_names_between($monthStart, $monthEnd, (int) $application['employee_id']);
        $days = 0.0;
        $date = new DateTimeImmutable($startDate);
        $lastDate = new DateTimeImmutable($endDate);
        while ($date <= $lastDate) {
            if (attendance_is_scheduled_working_day($date->format('Y-m-d'), $employeeHolidayNames)) {
                $isHalfDay = $startDate === $endDate && (float) $application['total_days'] < 1.0;
                $days += $isHalfDay ? (float) $application['total_days'] : 1.0;
            }
            $date = $date->modify('+1 day');
        }

        $employeeId = (int) $application['employee_id'];
        $daysByEmployee[$employeeId] = ($daysByEmployee[$employeeId] ?? 0.0) + $days;
    }

    return $daysByEmployee;
}

/**
 * Pagination helper
 */
function paginate(int $total, int $page = 1, int $perPage = DEFAULT_PAGE_SIZE): array
{
    $page = max(1, $page);
    if ($perPage === DEFAULT_PAGE_SIZE) {
        $perPage = (int) get_app_setting('system_default_page_size', (string) DEFAULT_PAGE_SIZE);
    }
    $maxPerPage = max(1, min(500, (int) get_app_setting('system_max_page_size', (string) MAX_PAGE_SIZE)));
    $perPage = min(max(1, $perPage), $maxPerPage);
    $totalPages = (int) ceil($total / $perPage);
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
    
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $page > 1,
        'has_next' => $page < $totalPages,
        'prev_page' => $page - 1,
        'next_page' => $page + 1,
    ];
}

/**
 * Build pagination links
 */
function pagination_links(array $pagination, string $baseUrl, array $params = []): string
{
    if ($pagination['total_pages'] <= 1) return '';
    
    $html = '<nav aria-label="Pagination"><ul class="pagination pagination-sm justify-content-center">';
    
    // Previous
    if ($pagination['has_prev']) {
        $query = http_build_query(array_merge($params, ['page' => $pagination['prev_page']]));
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?' . $query . '">&laquo; Previous</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&laquo; Previous</span></li>';
    }
    
    // Page numbers
    $start = max(1, $pagination['current_page'] - 2);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    if ($start > 1) {
        $query = http_build_query(array_merge($params, ['page' => 1]));
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?' . $query . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $query = http_build_query(array_merge($params, ['page' => $i]));
        if ($i === $pagination['current_page']) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?' . $query . '">' . $i . '</a></li>';
        }
    }
    
    if ($end < $pagination['total_pages']) {
        if ($end < $pagination['total_pages'] - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $query = http_build_query(array_merge($params, ['page' => $pagination['total_pages']]));
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?' . $query . '">' . $pagination['total_pages'] . '</a></li>';
    }
    
    // Next
    if ($pagination['has_next']) {
        $query = http_build_query(array_merge($params, ['page' => $pagination['next_page']]));
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?' . $query . '">Next &raquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">Next &raquo;</span></li>';
    }
    
    $html .= '</ul></nav>';
    
    return $html;
}

/**
 * JSON response for AJAX
 */
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Success JSON response
 */
function json_success(array $data = [], string $message = ''): never
{
    json_response([
        'success' => true,
        'message' => $message,
        'data' => $data,
    ]);
}

/**
 * Error JSON response
 */
function json_error(string $message, array $errors = [], int $status = 400): never
{
    json_response([
        'success' => false,
        'message' => $message,
        'errors' => $errors,
    ], $status);
}

/**
 * Validate required fields
 */
function validate_required(array $data, array $required): array
{
    $errors = [];
    foreach ($required as $field) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    return $errors;
}

/**
 * Validate email
 */
function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone (Indian format)
 */
function validate_phone(string $phone): bool
{
    return preg_match('/^[6-9]\d{9}$/', $phone) === 1;
}

/**
 * Validate date
 */
function validate_date(string $date, string $format = 'Y-m-d'): bool
{
    $d = date_create_from_format($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Sanitize filename
 */
function sanitize_filename(string $filename): string
{
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
    return $filename;
}

/**
 * Handle file upload
 */
function handle_upload(array $file, string $subdir = '', array $allowedTypes = ALLOWED_IMAGE_TYPES): array
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error: ' . $file['error']];
    }
    
    $maxFileSize = max(1, min(50, (int) get_app_setting('system_max_file_size', '2'))) * 1024 * 1024;
    if ($file['size'] > $maxFileSize) {
        return ['success' => false, 'error' => 'File too large. Max ' . ($maxFileSize / 1024 / 1024) . 'MB'];
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'error' => 'Invalid file type'];
    }
    
    $extensionsByMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    $ext = $extensionsByMime[$mimeType] ?? null;
    if ($ext === null) {
        return ['success' => false, 'error' => 'Unsupported image type'];
    }

    try {
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    } catch (Throwable $e) {
        return ['success' => false, 'error' => 'Could not create a safe filename'];
    }
    
    $targetDir = UPLOAD_PATH . ($subdir ? '/' . $subdir : '');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    
    $targetPath = $targetDir . '/' . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'error' => 'Failed to move uploaded file'];
    }
    
    return [
        'success' => true,
        'filename' => $filename,
        'path' => $subdir ? $subdir . '/' . $filename : $filename,
        'full_path' => $targetPath,
    ];
}

/**
 * Delete uploaded file
 */
function delete_upload(string $relativePath): bool
{
    $fullPath = UPLOAD_PATH . '/' . $relativePath;
    if (file_exists($fullPath)) {
        return unlink($fullPath);
    }
    return false;
}

/**
 * Get attendance status based on check-in time
 */
function get_attendance_status(?string $checkIn): string
{
    if (!$checkIn) return 'absent';
    
    $checkInTime = date('H:i:s', strtotime($checkIn));
    $lateThreshold = get_app_setting('attendance_late_threshold', substr(LATE_THRESHOLD, 0, 5)) . ':00';
    
    if ($checkInTime > $lateThreshold) {
        return 'late';
    }
    
    return 'present';
}

/** Determine attendance status using the configured start-time and half-day rules. */
function get_attendance_status_for_times(?string $checkIn, ?string $checkOut, ?string $otherStatus = null): string
{
    if ($otherStatus === 'on_leave') return 'on_leave';
    if (!$checkIn) return 'absent';

    if ($checkOut) {
        $halfDayLimit = (float) get_app_setting('attendance_half_day_threshold', '4');
        $workedHours = calculate_hours_worked($checkIn, $checkOut);
        // A zero-duration punch (for example, equal check-in and check-out)
        // is not a half day. Classify it by check-in time until corrected.
        if ($workedHours > 0 && $workedHours <= $halfDayLimit) {
            return 'half_day';
        }
    }

    return get_attendance_status($checkIn);
}

/** Close unattended punches at exactly 24 hours after check-in. */
function auto_checkout_stale_attendance_records(bool $force = false): int
{
    $lastCheck = (int) ($_SESSION['attendance_auto_checkout_checked_at'] ?? 0);
    if (!$force && time() - $lastCheck < 30) {
        return 0;
    }
    $_SESSION['attendance_auto_checkout_checked_at'] = time();

    $cutoff = date('Y-m-d H:i:s', time() - 86400);
    $openRecords = db_select(
        'SELECT id, employee_id, check_in, status, notes
         FROM attendance
         WHERE check_in IS NOT NULL AND check_out IS NULL AND check_in <= ? AND status <> ?',
        [$cutoff, 'on_leave']
    );
    $closedCount = 0;
    foreach ($openRecords as $record) {
        $automaticCheckOut = date('Y-m-d H:i:s', strtotime($record['check_in']) + 86400);
        $status = get_attendance_status_for_times($record['check_in'], $automaticCheckOut, $record['status']);
        $notes = trim(($record['notes'] ? $record['notes'] . '; ' : '') . 'Automatically checked out 24 hours after check-in');
        $updated = db_update('attendance', [
            'check_out' => $automaticCheckOut,
            'status' => $status,
            'notes' => $notes,
        ], 'id = ? AND check_out IS NULL AND check_in <= ?', [$record['id'], $cutoff]);
        if ($updated > 0) {
            $closedCount++;
            db_insert('activity_logs', [
                'user_id' => null,
                'action' => 'attendance_auto_checkout',
                'description' => "Automatically checked out employee #{$record['employee_id']} 24 hours after check-in",
                'ip_address' => '',
                'user_agent' => 'HRMS automatic checkout',
            ]);
        }
    }
    return $closedCount;
}

/**
 * Calculate late minutes
 */
function calculate_late_minutes(?string $checkIn): int
{
    if (!$checkIn) return 0;
    
    $checkInTime = strtotime($checkIn);
    $thresholdTime = strtotime(date('Y-m-d', strtotime($checkIn)) . ' ' . get_app_setting('attendance_late_threshold', substr(LATE_THRESHOLD, 0, 5)));
    
    if ($checkInTime <= $thresholdTime) return 0;
    
    return (int) (($checkInTime - $thresholdTime) / 60);
}

/**
 * Calculate hours worked
 */
function calculate_hours_worked(?string $checkIn, ?string $checkOut): float
{
    if (!$checkIn || !$checkOut) return 0;
    
    $diff = strtotime($checkOut) - strtotime($checkIn);
    return round($diff / 3600, 2);
}

/**
 * Get status badge HTML
 */
function status_badge(string $status): string
{
    $classes = [
        'active' => 'bg-success',
        'inactive' => 'bg-secondary',
        'on_leave' => 'bg-warning text-dark',
        'terminated' => 'bg-danger',
        'present' => 'bg-success',
        'absent' => 'bg-danger',
        'late' => 'bg-warning text-dark',
        'half_day' => 'bg-info',
        'on_leave' => 'bg-primary',
        'pending' => 'bg-warning text-dark',
        'approved' => 'bg-success',
        'rejected' => 'bg-danger',
        'cancelled' => 'bg-secondary',
        'paid' => 'bg-success',
        'on_hold' => 'bg-info',
    ];
    
    $class = $classes[$status] ?? 'bg-secondary';
    $label = ucfirst(str_replace('_', ' ', $status));
    
    return '<span class="badge ' . $class . '">' . $label . '</span>';
}

/**
 * Get role badge HTML
 */
function role_badge(string $role): string
{
    $classes = [
        'admin' => 'bg-danger',
        'hr' => 'bg-primary',
        'employee' => 'bg-info text-dark',
    ];
    
    $class = $classes[$role] ?? 'bg-secondary';
    $label = ucfirst($role);
    
    return '<span class="badge ' . $class . '">' . $label . '</span>';
}

/**
 * Build query string preserving existing params
 */
function build_query(array $override = []): string
{
    $params = array_merge($_GET, $override);
    // Remove empty values
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return http_build_query($params);
}

/**
 * Check if current page matches URL
 */
function is_active(string $url): bool
{
    $current = (string) ($_SERVER['REQUEST_URI'] ?? '');
    return strpos($current, $url) !== false;
}
