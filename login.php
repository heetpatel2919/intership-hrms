<?php
/**
 * Login Page
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    $existingUser = current_user();
    if ($existingUser && !empty($existingUser['must_change_password'])) {
        redirect(APP_URL . '/settings/change-password.php');
    }
    redirect(APP_URL . ($existingUser && $existingUser['role'] === 'employee' ? '/employee-dashboard.php' : '/dashboard.php'));
}

$themePalette = branding_theme_palette();
$themeKey = get_app_setting('branding_theme_color', 'primary');
$activeTheme = $themePalette[$themeKey] ?? $themePalette['primary'];

$errors = [];
$username = '';

if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $username = trim(input('username'));
        $password = input('password');
        
        if (!$username) {
            $errors['username'] = 'Username or email is required';
        }
        if (!$password) {
            $errors['password'] = 'Password is required';
        }
        
        if (empty($errors)) {
            $result = login_user($username, $password);
            if ($result['success']) {
                if (!empty($result['user']['must_change_password'])) {
                    redirect(APP_URL . '/settings/change-password.php', 'Set your own password to finish signing in.', 'warning');
                }
                $landingPage = $result['user']['role'] === 'employee' ? '/employee-dashboard.php' : '/dashboard.php';
                redirect(APP_URL . $landingPage, 'Welcome back, ' . $result['user']['username'] . '!', 'success');
            } else {
                $errors['login'] = $result['message'];
            }
        }
    }
}

$pageTitle = 'Login';
$hideSidebar = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="app-url" content="<?= e(APP_URL) ?>">
    <title>Login | HRMS</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Google Fonts - Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: <?= e($activeTheme['primary']) ?>;
            --primary-hover: <?= e($activeTheme['hover']) ?>;
            --primary-light: <?= e($activeTheme['light']) ?>;
        }
        
        * { box-sizing: border-box; }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f3f6fb;
            padding: 2rem;
        }
        
        .login-container {
            width: 100%;
            max-width: 960px;
        }
        
        .login-card {
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 28px 80px rgb(15 23 42 / 0.12), 0 4px 14px rgb(15 23 42 / 0.04);
            border: 1px solid #e7edf5;
            overflow: hidden;
            animation: login-enter 420ms ease-out both;
        }
        
        .login-header {
            position: relative;
            isolation: isolate;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 560px;
            padding: 3.25rem;
            background: linear-gradient(145deg, var(--primary) 0%, var(--primary-hover) 100%);
            color: white;
            overflow: hidden;
        }

        .login-header::before,
        .login-header::after {
            content: '';
            position: absolute;
            z-index: -1;
            border: 1px solid rgb(255 255 255 / 0.16);
            border-radius: 50%;
        }

        .login-header::before {
            width: 390px;
            height: 390px;
            right: -210px;
            top: -150px;
            box-shadow: 0 0 0 38px rgb(255 255 255 / 0.04), 0 0 0 78px rgb(255 255 255 / 0.035);
        }

        .login-header::after {
            width: 300px;
            height: 300px;
            left: -210px;
            bottom: -170px;
            box-shadow: 0 0 0 40px rgb(255 255 255 / 0.04);
        }
        
        .login-header .logo {
            width: 58px;
            height: 58px;
            background: rgb(255 255 255 / 0.16);
            border: 1px solid rgb(255 255 255 / 0.24);
            border-radius: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2.5rem;
            font-size: 1.5rem;
            box-shadow: inset 0 1px 0 rgb(255 255 255 / 0.12);
        }
        
        .login-header h1 {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: -0.04em;
            margin-bottom: 0.75rem;
        }
        
        .login-header p {
            color: rgb(255 255 255 / 0.82);
            font-size: 0.95rem;
            line-height: 1.7;
            margin: 0;
        }

        .brand-kicker {
            display: block;
            color: rgb(255 255 255 / 0.72);
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            margin-bottom: 0.7rem;
        }

        .brand-security {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            color: rgb(255 255 255 / 0.8);
            font-size: 0.8rem;
        }

        .login-panel {
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 0;
            padding: 3.5rem 4rem 2rem;
        }

        .login-intro {
            margin-bottom: 2rem;
        }

        .login-intro h2 {
            color: #172033;
            font-size: 1.75rem;
            font-weight: 650;
            letter-spacing: -0.04em;
            margin: 0 0 0.5rem;
        }

        .login-intro p {
            color: #718096;
            font-size: 0.9rem;
            margin: 0;
        }
        
        .login-body {
            padding: 0;
        }
        
        .form-label {
            font-weight: 500;
            color: #334155;
            margin-bottom: 0.375rem;
            font-size: 0.8125rem;
        }
        
        .form-control {
            border: 1px solid #cbd5e1;
            border-radius: 0 10px 10px 0;
            padding: 0.75rem 1rem;
            font-size: 0.9375rem;
            transition: border-color 160ms ease, box-shadow 160ms ease, background-color 160ms ease;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
            outline: none;
        }
        
        .form-control::placeholder {
            color: #94a3b8;
        }
        
        .input-group-text {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-right: none;
            color: #64748b;
            border-radius: 10px 0 0 10px;
            padding-inline: 0.9rem;
        }
        
        .input-group .form-control {
            border-left: none;
        }

        .input-group > .toggle-password {
            border-left: none;
            border-radius: 0 10px 10px 0;
            background: #f8fafc;
        }
        
        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            border-radius: 10px;
            font-size: 0.9375rem;
            width: 100%;
            box-shadow: 0 8px 18px color-mix(in srgb, var(--primary) 20%, transparent);
            transition: transform 160ms ease, box-shadow 160ms ease, background-color 160ms ease;
        }
        
        .btn-primary:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 10px 22px color-mix(in srgb, var(--primary) 26%, transparent);
        }
        
        .btn-primary:disabled {
            opacity: 0.7;
        }
        
        .alert {
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
        }
        
        .alert-danger {
            background: #fef2f2;
            color: #dc2626;
        }
        
        .login-footer {
            padding-top: 2rem;
            color: #94a3b8;
            font-size: 0.75rem;
        }
        
        .login-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .login-footer a:hover {
            text-decoration: underline;
        }
        
        .toggle-password {
            background: none;
            border: none;
            color: #64748b;
            padding: 0.375rem;
        }
        
        .toggle-password:hover {
            color: var(--primary);
        }
        
        @keyframes login-enter {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 700px) {
            body { padding: 1rem; align-items: flex-start; }
            .login-container { max-width: 480px; margin: auto; }
            .login-card { grid-template-columns: 1fr; border-radius: 20px; }
            .login-header { min-height: 0; padding: 1.5rem 1.75rem; }
            .login-brand { display: flex; align-items: center; gap: 1rem; }
            .login-header .logo { width: 48px; height: 48px; margin: 0; border-radius: 14px; }
            .login-header h1 { font-size: 1.35rem; margin-bottom: 0.2rem; }
            .login-header p { font-size: 0.78rem; }
            .brand-kicker, .brand-security { display: none; }
            .login-panel { padding: 2rem 1.75rem 1.5rem; }
            .login-intro { margin-bottom: 1.5rem; }
            .login-intro h2 { font-size: 1.5rem; }
            .login-footer { padding-top: 1.5rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            .login-card { animation: none; }
            *, *::before, *::after { transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-brand">
                    <div class="logo">
                        <i class="bi bi-building"></i>
                    </div>
                    <div class="brand-copy">
                        <span class="brand-kicker">People &amp; Operations</span>
                        <h1>HRMS</h1>
                        <p>Human Resource Management System</p>
                    </div>
                </div>
                <div class="brand-security">
                    <i class="bi bi-shield-lock"></i>
                    <span>Secure access to your workspace</span>
                </div>
            </div>

            <div class="login-panel">
                <div class="login-intro">
                    <h2>Welcome back</h2>
                    <p>Sign in to continue to your workspace.</p>
                </div>
                <div class="login-body">
                <?php if (!empty($errors['login'])): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-circle me-2"></i>
                        <?= e($errors['login']) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" novalidate>
                    <?= csrf_field() ?>
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username or Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" 
                                   class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>" 
                                   id="username" 
                                   name="username" 
                                   value="<?= e($username) ?>"
                                   placeholder="Enter username or email"
                                   autocomplete="username"
                                   required autofocus>
                        </div>
                        <?php if (isset($errors['username'])): ?>
                            <div class="invalid-feedback d-block"><?= e($errors['username']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" 
                                   class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" 
                                   id="password" 
                                   name="password" 
                                   placeholder="Enter password"
                                   autocomplete="current-password"
                                   required>
                            <button type="button" class="input-group-text toggle-password" data-target="password" style="border-left: none; background: #f8fafc;">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback d-block"><?= e($errors['password']) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (isset($errors['csrf'])): ?>
                        <div class="alert alert-danger alert-sm mb-3"><?= e($errors['csrf']) ?></div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Sign In
                    </button>
                </form>
                </div>
                <div class="login-footer">
                    <p class="mb-0">&copy; <?= date('Y') ?> HRMS. All rights reserved.</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
    
    <script>
        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.dataset.target;
                const input = document.getElementById(targetId);
                const icon = btn.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.replace('bi-eye', 'bi-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.replace('bi-eye-slash', 'bi-eye');
                }
            });
        });
        
        // Auto-focus username field
        document.getElementById('username')?.focus();
        
        // Enter key handling
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
                const form = e.target.closest('form');
                if (form) form.querySelector('button[type="submit"]')?.click();
            }
        });
    </script>
</body>
</html>
