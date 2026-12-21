<?php
/** Submit due reports from the operating system scheduler. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/scheduled_reports.php';

ensure_payroll_increment_column();
$lock = db()->query("SELECT GET_LOCK('hrms_scheduled_reports', 0)")->fetchColumn();
if ((int) $lock !== 1) exit("Another report run is in progress.\n");
try {
    $reports = db_select('SELECT * FROM scheduled_reports WHERE is_active = 1 AND (next_run IS NULL OR next_run <= NOW()) ORDER BY id');
    foreach ($reports as $report) {
        $success = false;
        try {
            hrms_deliver_report($report);
            $success = true;
            echo "Submitted report #{$report['id']}.\n";
        } catch (Throwable $e) {
            fwrite(STDERR, "Report #{$report['id']} failed: {$e->getMessage()}\n");
        }
        // Advance after every attempt to avoid repeatedly mailing partial deliveries.
        $next = hrms_next_report_run($report['schedule'], (int) $report['day_of_week'], (int) $report['day_of_month'], substr($report['time'], 0, 5));
        $updates = ['next_run' => $next->format('Y-m-d H:i:s')];
        if ($success) $updates['last_run'] = date('Y-m-d H:i:s');
        db_update('scheduled_reports', $updates, 'id = ?', [$report['id']]);
    }
} finally {
    db()->query("SELECT RELEASE_LOCK('hrms_scheduled_reports')");
}
