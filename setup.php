<?php
/** One-time administrator setup. Available only before the first user is created. */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if ((int) db_select_one('SELECT COUNT(*) AS total FROM users')['total'] > 0) {
    redirect(APP_URL . '/login.php');
}
$isProduction = HRMS_ENVIRONMENT === 'production';
$requiredSetupToken = (string) (getenv('HRMS_SETUP_TOKEN') ?: '');
if ($isProduction && strlen($requiredSetupToken) < 32) {
    http_response_code(503);
    exit('First administrator setup is disabled until a strong HRMS_SETUP_TOKEN is configured.');
}

$errors = [];
$username = '';
$email = '';
if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'The form expired. Please refresh and try again.';
    } elseif ($isProduction && !hash_equals($requiredSetupToken, input('setup_token'))) {
        $errors['setup_token'] = 'The setup token is invalid.';
    } else {
        $username = trim(input('username'));
        $email = trim(strtolower(input('email')));
        $password = input('password');
        $confirm = input('confirm_password');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
            $errors['username'] = 'Use 3–50 letters, numbers, dots, underscores or hyphens.';
        }
        if (!validate_email($email)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (strlen($password) < 12 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
            || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors['password'] = 'Use at least 12 characters with upper and lower case, a number and a symbol.';
        }
        if ($password !== $confirm) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }
        if (db_select_one('SELECT id FROM users WHERE username = ? OR email = ?', [$username, $email])) {
            $errors['username'] = 'That username or email is already in use.';
        }
        if (!$errors) {
            $lockName = 'hrms_first_admin_setup';
            $lockAcquired = (int) db()->query("SELECT GET_LOCK('{$lockName}', 10)")->fetchColumn() === 1;
            if (!$lockAcquired) {
                $errors['setup'] = 'Administrator setup is busy. Please try again.';
            } else {
                $alreadyCompleted = false;
                $created = false;
                try {
                    db()->beginTransaction();
                    $alreadyCompleted = (int) db_select_one('SELECT COUNT(*) AS total FROM users')['total'] > 0;
                    if (!$alreadyCompleted) {
                        db_insert('users', [
                            'username' => $username,
                            'email' => $email,
                            'password' => hash_password($password),
                            'role' => 'admin',
                            'status' => 'active',
                        ]);
                        $created = true;
                    }
                    db()->commit();
                } catch (Throwable $e) {
                    if (db()->inTransaction()) {
                        db()->rollBack();
                    }
                    error_log('Initial HRMS administrator setup failed.');
                    $errors['setup'] = 'Administrator setup could not be completed. Please try again.';
                } finally {
                    db()->query("SELECT RELEASE_LOCK('{$lockName}')");
                }
                if ($created) {
                    redirect(APP_URL . '/login.php', 'Administrator created. Sign in with your new credentials.', 'success');
                }
                if ($alreadyCompleted) {
                    redirect(APP_URL . '/login.php');
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set up HRMS administrator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h3 mb-2">Set up your HRMS</h1>
                    <p class="text-muted">Create the first administrator account. This page locks after the account is created.</p>
                    <?php if (isset($errors['csrf'])): ?><div class="alert alert-danger"><?= e($errors['csrf']) ?></div><?php endif; ?>
                    <?php if (isset($errors['setup'])): ?><div class="alert alert-danger"><?= e($errors['setup']) ?></div><?php endif; ?>
                    <form method="POST" action="">
                        <?= csrf_field() ?>
                    <?php if ($isProduction): ?>
                        <div class="mb-3">
                            <label class="form-label" for="setup_token">One-time setup token</label>
                            <input class="form-control" id="setup_token" name="setup_token" type="password" required autocomplete="off">
                            <?php if (isset($errors['setup_token'])): ?><div class="text-danger small mt-1"><?= e($errors['setup_token']) ?></div><?php endif; ?>
                        </div>
                    <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label" for="username">Username</label>
                            <input class="form-control" id="username" name="username" value="<?= e($username) ?>" required autocomplete="username">
                            <?php if (isset($errors['username'])): ?><div class="text-danger small mt-1"><?= e($errors['username']) ?></div><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="email">Email</label>
                            <input class="form-control" id="email" name="email" type="email" value="<?= e($email) ?>" required autocomplete="email">
                            <?php if (isset($errors['email'])): ?><div class="text-danger small mt-1"><?= e($errors['email']) ?></div><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="password">Password</label>
                            <input class="form-control" id="password" name="password" type="password" minlength="12" required autocomplete="new-password">
                            <?php if (isset($errors['password'])): ?><div class="text-danger small mt-1"><?= e($errors['password']) ?></div><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="confirm_password">Confirm password</label>
                            <input class="form-control" id="confirm_password" name="confirm_password" type="password" minlength="12" required autocomplete="new-password">
                            <?php if (isset($errors['confirm_password'])): ?><div class="text-danger small mt-1"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Create administrator</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
