<?php
/**
 * Header Template
 * HRMS - Human Resource Management System
 */

// Prevent direct access
if (!defined('HRMS_INIT')) {
    die('Direct access not permitted');
}

$pageTitle = $pageTitle ?? 'HRMS';
$user = current_user();
$isEmployeePortal = $user && $user['role'] === 'employee';
$userDisplayName = $user ? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) : '';
if ($user && $userDisplayName === '') $userDisplayName = $user['username'] ?? 'User';
$userInitials = $user ? strtoupper(mb_substr($user['first_name'] ?? '', 0, 1) . mb_substr($user['last_name'] ?? '', 0, 1)) : '';
if ($user && $userInitials === '') $userInitials = strtoupper(mb_substr($user['username'] ?? 'U', 0, 1));
$flash = flash();
$themePalette = branding_theme_palette();
$themeKey = get_app_setting('branding_theme_color', 'primary');
$activeTheme = $themePalette[$themeKey] ?? $themePalette['primary'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Human Resource Management System">
    <meta name="app-url" content="<?= e(APP_URL) ?>">
    <title><?= e($pageTitle) ?> | HRMS</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
    
    <!-- Custom CSS -->
    <link href="<?= APP_URL ?>/assets/css/app.css" rel="stylesheet">
    <style>
        :root {
            --primary: <?= e($activeTheme['primary']) ?>;
            --primary-hover: <?= e($activeTheme['hover']) ?>;
            --primary-light: <?= e($activeTheme['light']) ?>;
        }
    </style>
    
    <!-- CSRF Token for AJAX -->
    <meta name="csrf-token" content="<?= e(CSRF_TOKEN) ?>">
</head>
<body>
    <!-- Toast Container -->
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;" id="toastContainer"></div>
    
    <?php if ($flash): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            showToast(<?= json_encode($flash['message'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, <?= json_encode($flash['type'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
        });
    </script>
    <?php endif; ?>
    
    <div class="wrapper">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="<?= APP_URL ?><?= $isEmployeePortal ? '/employee-dashboard.php' : '/dashboard.php' ?>" class="sidebar-brand">
                    <i class="bi bi-building me-2"></i>
                    <span class="brand-text">HRMS</span>
                </a>
                <button class="btn btn-sm btn-outline-light sidebar-toggle d-md-none" id="sidebarToggle" aria-label="Toggle sidebar">
                    <i class="bi bi-chevron-left"></i>
                </button>
            </div>
            
            <nav class="sidebar-nav">
                <ul class="nav flex-column">
                    <?php if ($isEmployeePortal): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/employee-dashboard.php') ? 'active' : '' ?>" href="<?= APP_URL ?>/employee-dashboard.php">
                            <i class="bi bi-speedometer2"></i><span>My Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/attendance/') ? 'active' : '' ?>" href="<?= APP_URL ?>/attendance/employee.php">
                            <i class="bi bi-clock"></i><span>My Attendance</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/payroll/') ? 'active' : '' ?>" href="<?= APP_URL ?>/payroll/my.php">
                            <i class="bi bi-currency-rupee"></i><span>My Payroll</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/leaves/') ? 'active' : '' ?>" href="<?= APP_URL ?>/leaves/applications.php">
                            <i class="bi bi-calendar-check"></i>
                            <span>My Leave Requests</span>
                        </a>
                    </li>
                    <?php else: ?>
                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/dashboard.php') ? 'active' : '' ?>" href="<?= APP_URL ?>/dashboard.php">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    
                    <!-- Employee Management -->
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/employees/') ? 'active' : '' ?>" href="<?= APP_URL ?>/employees/">
                            <i class="bi bi-people"></i>
                            <span>Employees</span>
                        </a>
                    </li>
                    
                    <!-- Department Management -->
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/departments/') ? 'active' : '' ?>" href="<?= APP_URL ?>/departments/">
                            <i class="bi bi-building"></i>
                            <span>Departments</span>
                        </a>
                    </li>
                    
                    <!-- Designation Management -->
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/designations/') ? 'active' : '' ?>" href="<?= APP_URL ?>/designations/">
                            <i class="bi bi-briefcase"></i>
                            <span>Designations</span>
                        </a>
                    </li>
                    
                    <!-- Attendance -->
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/attendance/') ? 'active' : '' ?>" href="<?= APP_URL ?>/attendance/">
                            <i class="bi bi-clock"></i>
                            <span>Attendance</span>
                        </a>
                    </li>
                    
                    <!-- Leave Management -->
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/leaves/') ? 'active' : '' ?>" href="<?= APP_URL ?>/leaves/">
                            <i class="bi bi-calendar-check"></i>
                            <span>Leave Management</span>
                        </a>
                    </li>
                    
                    <!-- Payroll -->
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/payroll/') ? 'active' : '' ?>" href="<?= APP_URL ?>/payroll/">
                            <i class="bi bi-currency-rupee"></i>
                            <span>Payroll</span>
                        </a>
                    </li>
                    
                    <!-- Reports -->
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/reports/') ? 'active' : '' ?>" href="<?= APP_URL ?>/reports/">
                            <i class="bi bi-graph-up"></i>
                            <span>Reports</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Settings (Admin only) -->
                    <?php if (is_admin()): ?>
                    <li class="nav-item mt-3">
                        <hr class="sidebar-divider">
                        <span class="nav-section-title">Administration</span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= is_active('/settings/') ? 'active' : '' ?>" href="<?= APP_URL ?>/settings/">
                            <i class="bi bi-gear"></i>
                            <span>Settings</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content Wrapper -->
        <div class="main-wrapper">
            <!-- Top Navbar -->
            <header class="topbar">
                <div class="container-fluid">
                    <button class="btn btn-link text-dark d-md-none me-2" id="mobileSidebarToggle" aria-label="Toggle sidebar">
                        <i class="bi bi-list fs-4"></i>
                    </button>

                    <button class="btn btn-outline-secondary btn-sm me-3" id="appBackButton" type="button" aria-label="Go back">
                        <i class="bi bi-arrow-left me-sm-1"></i><span class="d-none d-sm-inline">Back</span>
                    </button>
                    
                    <h4 class="page-title mb-0"><?= e($pageTitle) ?></h4>
                    
                    <div class="topbar-actions ms-auto">
                        <!-- Notifications -->
                        <div class="dropdown me-2">
                            <button class="btn btn-link text-dark position-relative" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-bell fs-5"></i>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationBadge" style="display: none;">3</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-lg" aria-labelledby="notificationDropdown">
                                <li><h6 class="dropdown-header">Notifications</h6></li>
                                <li><hr class="dropdown-divider"></li>
                                <li class="text-center py-3 text-muted" id="notificationList">No new notifications</li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-center" href="#">View All</a></li>
                            </ul>
                        </div>
                        
                        <!-- User Menu -->
                        <div class="dropdown">
                            <button class="btn btn-link text-dark d-flex align-items-center gap-2" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="avatar avatar-sm">
                                    <?php if ($user): ?>
                                        <span class="avatar-text"><?= e($userInitials) ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="d-none d-sm-inline"><?= e($userDisplayName) ?></span>
                                <i class="bi bi-chevron-down ms-1"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li>
                                    <div class="dropdown-header">
                                        <div class="fw-bold"><?= e($userDisplayName) ?></div>
                                        <div class="text-muted small"><?= e($user['email'] ?? '') ?></div>
                                        <div><?= role_badge($user['role'] ?? 'hr') ?></div>
                                    </div>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="<?= APP_URL ?>/settings/profile.php">
                                        <i class="bi bi-person me-2"></i> Profile
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?= APP_URL ?>/settings/change-password.php">
                                        <i class="bi bi-key me-2"></i> Change Password
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="<?= APP_URL ?>/logout.php" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-2"></i> Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Page Content -->
            <main class="page-content">
                <div class="container-fluid">
