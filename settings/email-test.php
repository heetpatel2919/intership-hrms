<?php
/**
 * Test Email
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!verify_csrf()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

require_login();
require_admin();

$email = trim(input('email'));
if (!$email || !validate_email($email)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

http_response_code(501);
echo json_encode([
    'success' => false,
    'message' => 'Email delivery is not configured. No email was sent.',
]);
