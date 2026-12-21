<?php
/** Application notifications delivered through the PHP mail service. */

function hrms_send_mail(string $recipient, string $subject, string $message, ?string $attachment = null, ?string $filename = null): bool
{
    $from = get_app_setting('mail_from_email', '');
    $name = get_app_setting('mail_from_name', 'HRMS');
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) return false;
    $name = str_replace(["\r", "\n"], '', $name);
    $subject = str_replace(["\r", "\n"], '', $subject);
    $headers = ['From: ' . $name . ' <' . $from . '>', 'MIME-Version: 1.0'];
    if ($attachment !== null && $filename !== null) {
        $boundary = 'hrms_' . bin2hex(random_bytes(12));
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);
        $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';
        $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n{$message}\r\n";
        $body .= "--{$boundary}\r\nContent-Type: text/csv; name=\"{$filename}\"\r\nContent-Disposition: attachment; filename=\"{$filename}\"\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($attachment)) . "--{$boundary}--\r\n";
    } else {
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $body = $message;
    }
    try {
        return @mail($recipient, $subject, $body, implode("\r\n", $headers));
    } catch (Throwable $e) {
        return false;
    }
}

function hrms_notify(string $event, string $recipient, string $subject, string $message): void
{
    try {
        if (get_app_setting('mail_notifications_enabled', '0') !== '1'
            || get_app_setting('mail_notify_' . $event, '1') !== '1') return;
        if (!hrms_send_mail($recipient, $subject, $message)) {
            error_log('HRMS notification could not be submitted: ' . $event);
        }
    } catch (Throwable $e) {
        error_log('HRMS notification failed: ' . $event);
    }
}
