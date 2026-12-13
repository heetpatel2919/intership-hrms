<?php
/** Download a private employee offboarding archive. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/employee_archive.php';

require_admin();
$employeeId = input_int('id');
$format = input('format');
if (!$employeeId || !in_array($format, ['xlsx', 'pdf'], true)) {
    http_response_code(400);
    exit('Invalid archive request.');
}
$archive = employee_archive_data($employeeId);
if (!$archive) {
    http_response_code(404);
    exit('Employee not found.');
}
$employee = $archive['employee'];
$safeId = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $employee['employee_id']);
$filename = 'employee-' . $safeId . '-archive.' . $format;
header('Cache-Control: no-store, private, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="' . $filename . '"');

if ($format === 'xlsx') {
    try {
        $path = employee_archive_xlsx($archive);
    } catch (Throwable $e) {
        error_log('Employee archive XLSX error: ' . $e->getMessage());
        http_response_code(500);
        exit('Could not create the Excel archive.');
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    @unlink($path);
    exit;
}

$pdf = employee_archive_pdf($archive);
header('Content-Type: application/pdf');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
