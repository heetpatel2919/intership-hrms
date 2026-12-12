<?php
/**
 * Logout Handler
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// Verify CSRF token
if (!verify_csrf()) {
    http_response_code(403);
    exit('Invalid CSRF token');
}

logout_user();

// Redirect to login with success message
header('Location: ' . APP_URL . '/login.php?logout=1');
exit;