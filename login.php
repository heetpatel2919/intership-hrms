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
    redirect(APP_URL . '/dashboard.php');
}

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
                redirect(APP_URL . '/dashboard.php', 'Welcome back, ' . $result['user']['username'] . '!', 'success');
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
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-light: #dbeafe;
        }
        
        * { box-sizing: border-box; }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f0f4f8 0%, #d9e2ec 100%);
            padding: 1rem;
        }
        
        .login-container {
            width: 100%;
            max-width: 420px;
        }
        
        .login-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
        
        .login-header {
            background: linear-gradient(135deg, var(--primary) 0%, #1e40af 100%);
            padding: 2.5rem 2rem;
            text-align: center;
            color: white;
        }
        
        .login-header .logo {
            width: 64px;
            height: 64px;
            background: rgba(255,255,255,0.2);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.75rem;
        }
        
        .login-header h1 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .login-header p {
            opacity: 0.9;
            font-size: 0.875rem;
            margin: 0;
        }
        
        .login-body {
            padding: 2rem;
        }
        
        .form-label {
            font-weight: 500;
            color: #334155;
            margin-bottom: 0.375rem;
            font-size: 0.8125rem;
        }
        
        .form-control {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 0.625rem 1rem;
            font-size: 0.9375rem;
            transition: all 150ms ease;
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
        }
        
        .input-group .form-control {
            border-left: none;
        }
        
        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            border-radius: 8px;
            font-size: 0.9375rem;
            width: 100%;
        }
        
        .btn-primary:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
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
            padding: 1.5rem 2rem 2rem;
            text-align: center;
            color: #64748b;
            font-size: 0.8125rem;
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
        
        .divider {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #94a3b8;
            font-size: 0.75rem;
            margin: 1.5rem 0;
        }
        
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }
        
        .demo-credentials {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            font-size: 0.75rem;
        }
        
        .demo-credentials strong {
            color: #334155;
            display: block;
            margin-bottom: 0.5rem;
        }
        
        .demo-credentials code {
            background: white;
            padding: 0.125rem 0.375rem;
            border-radius: 4px;
            font-size: 0.8125rem;
            color: var(--primary);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo">
                    <i class="bi bi-building"></i>
                </div>
                <h1>HRMS</h1>
                <p>Human Resource Management System</p>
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
                
                <div class="divider">Demo Credentials</div>
                
                <div class="demo-credentials">
                    <strong>Admin Access:</strong>
                    <div class="mb-1"><code>admin</code> / <code>Admin@123</code></div>
                    <strong>HR Access:</strong>
                    <div>Create via Admin panel after login</div>
                </div>
            </div>
            
            <div class="login-footer">
                <p class="mb-0">&copy; <?= date('Y') ?> HRMS. All rights reserved.</p>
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
