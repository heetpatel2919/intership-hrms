<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

require_admin();
if (!is_post() || !verify_csrf()) redirect(APP_URL . '/settings/email.php', 'Invalid request.', 'error');
$recipient = trim(input('email'));
if (!validate_email($recipient)) redirect(APP_URL . '/settings/email.php', 'Enter a valid email address.', 'error');
$sent = hrms_send_mail($recipient, 'HRMS test email', 'This is a test message from HRMS.');
redirect(APP_URL . '/settings/email.php', $sent ? 'Test message submitted to the mail service. Check the recipient inbox.' : 'The mail service could not accept the message. Check the sender and hosting mail service.', $sent ? 'success' : 'error');
