<?php
/** Configure HRMS notifications using the server's PHP mail service. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$errors = [];
$events = [
    'leave_applied' => 'Leave request submitted to HR',
    'leave_decision' => 'Leave approved or rejected',
    'payroll_generated' => 'Payroll generated',
    'payroll_paid' => 'Payroll marked paid',
];
$values = [
    'mail_from_email' => get_app_setting('mail_from_email', ''),
    'mail_from_name' => get_app_setting('mail_from_name', 'HRMS'),
    'mail_hr_email' => get_app_setting('mail_hr_email', ''),
    'mail_notifications_enabled' => get_app_setting('mail_notifications_enabled', '0'),
];
foreach ($events as $key => $label) $values['mail_notify_' . $key] = get_app_setting('mail_notify_' . $key, '1');

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Invalid form token.';
    } else {
        foreach (['mail_from_email', 'mail_from_name', 'mail_hr_email'] as $key) $values[$key] = trim(input($key));
        $values['mail_notifications_enabled'] = isset($_POST['mail_notifications_enabled']) ? '1' : '0';
        foreach ($events as $key => $label) $values['mail_notify_' . $key] = isset($_POST['mail_notify_' . $key]) ? '1' : '0';
        if ($values['mail_from_email'] !== '' && !validate_email($values['mail_from_email'])) $errors[] = 'Enter a valid sender email.';
        if ($values['mail_hr_email'] !== '' && !validate_email($values['mail_hr_email'])) $errors[] = 'Enter a valid HR email.';
        if ($values['mail_notifications_enabled'] === '1' && (!$values['mail_from_email'] || !$values['mail_hr_email'])) {
            $errors[] = 'A sender email and HR email are required to enable notifications.';
        }
        if ($values['mail_from_name'] === '' || preg_match('/[\r\n]/', $values['mail_from_name'])) $errors[] = 'Enter a valid sender name.';
        if (!$errors) {
            save_app_settings($values);
            redirect(APP_URL . '/settings/email.php', 'Email settings saved.', 'success');
        }
    }
}
$pageTitle = 'Email Settings';
include __DIR__ . '/../includes/header.php';
?>
<div class="mb-4"><h1 class="h3 mb-1">Email Settings</h1><p class="text-muted">Configure HRMS notifications through the server's PHP mail service.</p></div>
<?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
<div class="row g-4">
    <div class="col-lg-7"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Notification settings</h2></div><div class="card-body">
        <form method="POST">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="from_email">Sender email</label><input class="form-control" type="email" id="from_email" name="mail_from_email" value="<?= e($values['mail_from_email']) ?>"></div>
            <div class="mb-3"><label class="form-label" for="from_name">Sender name</label><input class="form-control" id="from_name" name="mail_from_name" value="<?= e($values['mail_from_name']) ?>" required></div>
            <div class="mb-3"><label class="form-label" for="hr_email">HR recipient email</label><input class="form-control" type="email" id="hr_email" name="mail_hr_email" value="<?= e($values['mail_hr_email']) ?>"></div>
            <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" id="mail_enabled" name="mail_notifications_enabled" <?= $values['mail_notifications_enabled'] === '1' ? 'checked' : '' ?>><label class="form-check-label" for="mail_enabled">Enable notifications</label></div>
            <?php foreach ($events as $key => $label): ?>
            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="notify_<?= e($key) ?>" name="mail_notify_<?= e($key) ?>" <?= $values['mail_notify_' . $key] === '1' ? 'checked' : '' ?>><label class="form-check-label" for="notify_<?= e($key) ?>"><?= e($label) ?></label></div>
            <?php endforeach; ?>
            <button class="btn btn-primary mt-3" type="submit">Save settings</button>
        </form>
    </div></div></div>
    <div class="col-lg-5"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Send a test email</h2></div><div class="card-body">
        <p>The hosting server must provide a working PHP mail service. A successful submission does not guarantee inbox delivery.</p>
        <form method="POST" action="<?= APP_URL ?>/settings/email-test.php">
            <?= csrf_field() ?>
            <label class="form-label" for="test_email">Recipient email</label>
            <input class="form-control mb-3" type="email" name="email" id="test_email" required>
            <button class="btn btn-outline-primary" type="submit">Send test email</button>
        </form>
    </div></div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
