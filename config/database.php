<?php
/**
 * Database Configuration
 * HRMS - Human Resource Management System
 */

// Prevent direct access
if (!defined('HRMS_INIT')) {
    http_response_code(404);
    die('Direct access not permitted');
}

$environment = defined('HRMS_ENVIRONMENT') ? HRMS_ENVIRONMENT : strtolower((string) (getenv('HRMS_ENV') ?: 'local'));
$host = getenv('HRMS_DB_HOST') ?: 'localhost';
$dbname = getenv('HRMS_DB_NAME') ?: 'hrms_db';
$username = getenv('HRMS_DB_USER') ?: 'root';
$password = getenv('HRMS_DB_PASSWORD');

if ($environment === 'production') {
    if ($password === false || $password === '' || $username === 'root'
        || getenv('HRMS_DB_HOST') === false || getenv('HRMS_DB_NAME') === false || getenv('HRMS_DB_USER') === false) {
        http_response_code(503);
        die('Production database configuration is incomplete.');
    }
} elseif ($password === false) {
    // Local WAMP development only. Production refuses these defaults above.
    $password = '';
}

return [
    'host' => $host,
    'dbname' => $dbname,
    'username' => $username,
    'password' => $password,
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ],
];
