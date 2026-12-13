<?php
/**
 * Authentication Functions
 * HRMS - Human Resource Management System
 */

// Prevent direct access
if (!defined('HRMS_INIT')) {
    die('Direct access not permitted');
}

/**
 * Login user
 */
function login_user(string $username, string $password): array
{
    ensure_employee_login_schema();
    if (login_is_rate_limited($username)) {
        return ['success' => false, 'message' => 'Invalid credentials'];
    }

    $user = db_select_one(
        'SELECT id, username, email, password, role, status, must_change_password FROM users WHERE (username = ? OR email = ?) AND status = "active"',
        [$username, $username]
    );
    
    if (!$user) {
        // Keep unknown-account and wrong-password failures closer in timing.
        password_verify($password, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
        record_login_failure($username);
        return ['success' => false, 'message' => 'Invalid credentials'];
    }
    
    if (!verify_password($password, $user['password'])) {
        record_login_failure($username);
        return ['success' => false, 'message' => 'Invalid credentials'];
    }

    if ($user['role'] === 'employee' && !db_select_one('SELECT id FROM employees WHERE employee_user_id = ? AND status = "active"', [$user['id']])) {
        record_login_failure($username);
        return ['success' => false, 'message' => 'Invalid credentials'];
    }
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['login_time'] = time();
    
    // Update last login
    db_update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
    
    log_activity('login', 'User logged in');
    
    return ['success' => true, 'user' => $user];
}

/** Rate limit failed logins by normalized account name and direct client IP. */
function login_rate_limit_key(string $username): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    return hash('sha256', strtolower(trim($username)) . "\0" . $ip);
}

function login_account_rate_limit_key(string $username): string
{
    return hash('sha256', "account\0" . strtolower(trim($username)));
}

/** Clear stale failed-login throttles after an administrator changes an account's credentials. */
function clear_login_failures(string ...$usernames): void
{
    $keys = [];
    foreach ($usernames as $username) {
        if (trim($username) === '') continue;
        $keys[] = login_rate_limit_key($username);
        $keys[] = login_account_rate_limit_key($username);
    }
    $keys = array_values(array_unique($keys));
    if (!$keys) return;
    $placeholders = implode(', ', array_fill(0, count($keys), '?'));
    db_delete('activity_logs', "action = ? AND description IN ({$placeholders})", array_merge(['login_failed'], $keys));
}

function login_is_rate_limited(string $username): bool
{
    $keys = [login_rate_limit_key($username), login_account_rate_limit_key($username)];
    $rows = db_select(
        'SELECT description, COUNT(*) AS failures FROM activity_logs
         WHERE action = ? AND description IN (?, ?) AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
         GROUP BY description',
        array_merge(['login_failed'], $keys)
    );
    $counts = array_column($rows, 'failures', 'description');
    return (int) ($counts[$keys[0]] ?? 0) >= 5 || (int) ($counts[$keys[1]] ?? 0) >= 10;
}

function record_login_failure(string $username): void
{
    // Store a one-way key instead of the submitted username or client address.
    foreach ([login_rate_limit_key($username), login_account_rate_limit_key($username)] as $key) {
        db_insert('activity_logs', [
            'user_id' => null,
            'action' => 'login_failed',
            'description' => $key,
            'ip_address' => null,
            'user_agent' => null,
        ]);
    }

    // Keep only a day of throttle events; ordinary activity history is untouched.
    if (random_int(1, 100) === 1) {
        db()->exec("DELETE FROM activity_logs WHERE action = 'login_failed' AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 1000");
    }
}

/**
 * Logout user
 */
function logout_user(): void
{
    if (is_logged_in()) {
        log_activity('logout', 'User logged out');
    }
    
    // Unset all session variables
    $_SESSION = [];
    
    // Destroy session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
}

/**
 * Check session timeout
 */
function check_session_timeout(): void
{
    if (!is_logged_in()) return;
    
    $loginTime = $_SESSION['login_time'] ?? 0;
    $timeoutMinutes = (int) get_app_setting('system_session_timeout', '60');
    $timeoutSeconds = max(300, min(86400, $timeoutMinutes * 60));
    if (time() - $loginTime > $timeoutSeconds) {
        logout_user();
        redirect(APP_URL . '/login.php?timeout=1', 'Session expired. Please login again.', 'warning');
    }
    
    // Update last activity
    $_SESSION['login_time'] = time();
}

/** Return the first password policy violation, or null when the password is valid. */
function password_policy_error(string $password): ?string
{
    $minimum = max(12, min(32, (int) get_app_setting('system_password_min_length', '12')));
    if (strlen($password) < $minimum) {
        return "Password must be at least {$minimum} characters";
    }
    if (get_app_setting('system_pwd_require_upper', '1') === '1' && !preg_match('/[A-Z]/', $password)) {
        return 'Password must contain an uppercase letter';
    }
    if (get_app_setting('system_pwd_require_number', '1') === '1' && !preg_match('/[0-9]/', $password)) {
        return 'Password must contain a number';
    }
    if (get_app_setting('system_pwd_require_special', '0') === '1' && !preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Password must contain a symbol';
    }
    return null;
}

/**
 * Change password
 */
function change_password(int $userId, string $currentPassword, string $newPassword): array
{
    $user = db_select_one('SELECT password FROM users WHERE id = ?', [$userId]);
    
    if (!$user) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    if (!verify_password($currentPassword, $user['password'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    $passwordError = password_policy_error($newPassword);
    if ($passwordError !== null) {
        return ['success' => false, 'message' => $passwordError];
    }
    
    $hashed = hash_password($newPassword);
    db_update('users', ['password' => $hashed, 'must_change_password' => 0], 'id = ?', [$userId]);
    
    log_activity('password_change', 'User changed password');
    
    return ['success' => true, 'message' => 'Password changed successfully'];
}

/**
 * Create new user (admin only)
 */
function create_user(array $data): array
{
    $errors = validate_required($data, ['username', 'email', 'password', 'role']);
    
    if (!validate_email($data['email'])) {
        $errors['email'] = 'Invalid email format';
    }
    
    $passwordError = password_policy_error($data['password']);
    if ($passwordError !== null) {
        $errors['password'] = $passwordError;
    }
    
    if (!in_array($data['role'], ['admin', 'hr'])) {
        $errors['role'] = 'Invalid role';
    }
    
    // Check uniqueness
    if (db_select_one('SELECT id FROM users WHERE username = ?', [$data['username']])) {
        $errors['username'] = 'Username already exists';
    }
    
    if (db_select_one('SELECT id FROM users WHERE email = ?', [$data['email']])) {
        $errors['email'] = 'Email already exists';
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors];
    }
    
    $userId = db_insert('users', [
        'username' => $data['username'],
        'email' => $data['email'],
        'password' => hash_password($data['password']),
        'role' => $data['role'],
        'status' => $data['status'] ?? 'active',
    ]);
    
    log_activity('user_create', "Created user: {$data['username']} ({$data['role']})");
    
    return ['success' => true, 'user_id' => $userId, 'message' => 'User created successfully'];
}

/**
 * Update user
 */
function update_user(int $userId, array $data): array
{
    $allowed = ['email', 'role', 'status'];
    $updateData = [];
    
    foreach ($allowed as $field) {
        if (isset($data[$field])) {
            $updateData[$field] = $data[$field];
        }
    }
    
    if (empty($updateData)) {
        return ['success' => false, 'message' => 'No valid fields to update'];
    }
    
    if (isset($updateData['email']) && !validate_email($updateData['email'])) {
        return ['success' => false, 'message' => 'Invalid email format'];
    }
    
    if (isset($updateData['role']) && !in_array($updateData['role'], ['admin', 'hr'])) {
        return ['success' => false, 'message' => 'Invalid role'];
    }
    
    // Check email uniqueness
    if (isset($updateData['email'])) {
        $existing = db_select_one('SELECT id FROM users WHERE email = ? AND id != ?', [$updateData['email'], $userId]);
        if ($existing) {
            return ['success' => false, 'message' => 'Email already exists'];
        }
    }
    
    db_update('users', $updateData, 'id = ?', [$userId]);
    
    log_activity('user_update', "Updated user ID: {$userId}");
    
    return ['success' => true, 'message' => 'User updated successfully'];
}

/**
 * Delete user (admin only, cannot delete self)
 */
function delete_user(int $userId, int $currentUserId): array
{
    if ($userId === $currentUserId) {
        return ['success' => false, 'message' => 'Cannot delete your own account'];
    }
    
    $user = db_select_one('SELECT username FROM users WHERE id = ?', [$userId]);
    if (!$user) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    db_delete('users', 'id = ?', [$userId]);
    
    log_activity('user_delete', "Deleted user: {$user['username']}");
    
    return ['success' => true, 'message' => 'User deleted successfully'];
}

/**
 * Get all users with pagination
 */
function get_users(int $page = 1, int $perPage = DEFAULT_PAGE_SIZE, string $search = ''): array
{
    $where = 'WHERE 1=1';
    $params = [];
    
    if ($search) {
        $where .= ' AND (username LIKE ? OR email LIKE ?)';
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }
    
    // Count total
    $countSql = "SELECT COUNT(*) as total FROM users {$where}";
    $total = (int) db_select_one($countSql, $params)['total'];
    
    // Pagination
    $pagination = paginate($total, $page, $perPage);
    
    // Get users
    $sql = "SELECT id, username, email, role, status, last_login, created_at 
            FROM users {$where} 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?";
    
    $params[] = $pagination['per_page'];
    $params[] = $pagination['offset'];
    
    $users = db_select($sql, $params);
    
    return [
        'users' => $users,
        'pagination' => $pagination,
    ];
}

/**
 * Get user by ID
 */
function get_user(int $userId): ?array
{
    return db_select_one(
        'SELECT id, username, email, role, status, last_login, created_at FROM users WHERE id = ?',
        [$userId]
    );
}
