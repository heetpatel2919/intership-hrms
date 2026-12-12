<?php
/**
 * Main Configuration Loader
 * HRMS - Human Resource Management System
 */

// Define initialization constant
define('HRMS_INIT', true);

// Base path
define('BASE_PATH', dirname(__DIR__));

// Load environment-specific config if exists
$envFile = BASE_PATH . '/config/.env.php';
$runtimeConfig = [];
if (file_exists($envFile)) {
    $loadedConfig = require $envFile;
    if (is_array($loadedConfig)) {
        $runtimeConfig = $loadedConfig;
    }
}

$appEnvironment = strtolower((string) (getenv('HRMS_ENV') ?: ($runtimeConfig['environment'] ?? 'local')));
define('HRMS_ENVIRONMENT', $appEnvironment);
$requestHost = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$hostName = strtolower((string) parse_url('http://' . $requestHost, PHP_URL_HOST));
$remoteAddress = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
$peerIsLoopback = filter_var($remoteAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
    ? (strpos($remoteAddress, '127.') === 0)
    : ($remoteAddress === '::1');
$isLocalHost = in_array($hostName, ['localhost', '127.0.0.1', '::1'], true)
    || (str_ends_with($hostName, '.localhost'))
    // WAMP virtual hosts such as "hrms2" may not resolve through PHP's DNS APIs.
    // Permit single-label aliases only for requests coming directly from this machine.
    || ($peerIsLoopback && preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $hostName));
if ($appEnvironment !== 'production' && !$isLocalHost) {
    http_response_code(503);
    die('Set HRMS_ENV=production and configure the public application URL before using a non-local host.');
}
$defaultAppUrl = $isLocalHost && !in_array($hostName, ['localhost', '127.0.0.1', '::1'], true)
    ? 'http://' . $requestHost
    : 'http://localhost/hrms';
$configuredAppUrl = getenv('HRMS_APP_URL') ?: ($runtimeConfig['app_url'] ?? $defaultAppUrl);
if (!filter_var($configuredAppUrl, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($configuredAppUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) {
    die('Invalid HRMS application URL configuration.');
}
define('APP_URL', rtrim($configuredAppUrl, '/'));

if ($appEnvironment === 'production' && strtolower((string) parse_url(APP_URL, PHP_URL_SCHEME)) !== 'https') {
    http_response_code(503);
    die('Production application URL must use HTTPS.');
}
if ($appEnvironment === 'production' && PHP_VERSION_ID < 80337) {
    http_response_code(503);
    die('This HRMS deployment requires a current supported PHP security release.');
}

// Public production deployments must use HTTPS. For a TLS-terminating reverse proxy,
// set HRMS_TRUSTED_TLS_PROXY=1 only in the trusted web-server environment.
$httpsEnabled = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off' && $_SERVER['HTTPS'] !== '';
if ($appEnvironment === 'production' && !$httpsEnabled && getenv('HRMS_TRUSTED_TLS_PROXY') !== '1') {
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    if ($requestUri === '' || $requestUri[0] !== '/' || preg_match('/[\r\n]/', $requestUri)) {
        $requestUri = '/';
    }
    $secureUrl = parse_url(APP_URL);
    $secureOrigin = 'https://' . $secureUrl['host']
        . (isset($secureUrl['port']) ? ':' . $secureUrl['port'] : '');
    header('Location: ' . $secureOrigin . $requestUri, true, 302);
    exit;
}

// Database configuration
$dbConfig = require_once BASE_PATH . '/config/database.php';

// Create PDO connection
try {
    $dsn = "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}";
    $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], $dbConfig['options']);
} catch (PDOException $e) {
    // In production, log this error instead of displaying
    if ($appEnvironment !== 'production' && defined('DEBUG') && DEBUG) {
        die("Database connection failed: " . $e->getMessage());
    } else {
        die("Database connection failed. Please check configuration.");
    }
}

// Make PDO globally available
$GLOBALS['pdo'] = $pdo;

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', $appEnvironment === 'production' || $httpsEnabled);
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.use_trans_sid', 0);
ini_set('session.cookie_samesite', 'Strict');

if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: object-src 'none'; base-uri 'self'; frame-ancestors 'none'");
    header('Cache-Control: no-store, private, max-age=0');
    header('Pragma: no-cache');
    if ($appEnvironment === 'production' && ($httpsEnabled || getenv('HRMS_TRUSTED_TLS_PROXY') === '1')) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting (adjust for production)
error_reporting(E_ALL);
ini_set('display_errors', $appEnvironment !== 'production' && defined('DEBUG') && DEBUG ? '1' : '0');
ini_set('log_errors', '1');
// Keep logs in a private runtime directory outside the document root.
$runtimeDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
    . 'hrms-private-' . substr(hash('sha256', BASE_PATH), 0, 12);
if (!is_dir($runtimeDir)) {
    @mkdir($runtimeDir, 0700, true);
}
$realRuntimeDir = realpath($runtimeDir);
$realAppRoot = realpath(BASE_PATH);
if ($realRuntimeDir !== false && $realAppRoot !== false && is_writable($realRuntimeDir)
    && !str_starts_with(strtolower($realRuntimeDir . DIRECTORY_SEPARATOR), strtolower(rtrim($realAppRoot, '\\/') . DIRECTORY_SEPARATOR))) {
    ini_set('error_log', $realRuntimeDir . DIRECTORY_SEPARATOR . 'php_errors.log');
}

// Application constants
define('CSRF_TOKEN', $_SESSION['csrf_token']);
define('SESSION_TIMEOUT', 3600); // 1 hour
define('LATE_THRESHOLD', '09:30:00'); // Check-ins by 09:30 are on time
define('WORKING_HOURS_START', '09:00:00');
define('WORKING_HOURS_END', '18:00:00');
define('COMPANY_NAME', 'HRMS Demo Company');
define('COMPANY_ADDRESS', '123 Business Street, City, State - 123456');
define('COMPANY_PHONE', '+91-XXXXXXXXXX');
define('COMPANY_EMAIL', 'hr@company.com');

// Pagination defaults
define('DEFAULT_PAGE_SIZE', 10);
define('MAX_PAGE_SIZE', 100);

// Upload settings
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// Ensure upload directory exists
if (!is_dir(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
    mkdir(UPLOAD_PATH . '/profiles', 0755, true);
    mkdir(UPLOAD_PATH . '/documents', 0755, true);
}
