<?php
/**
 * Main Entry Point
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if ((int) db_select_one('SELECT COUNT(*) AS total FROM users')['total'] === 0) {
    header('Location: ' . APP_URL . '/setup.php');
    exit;
}

if (is_logged_in()) {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
} else {
    header('Location: ' . APP_URL . '/login.php');
    exit;
}