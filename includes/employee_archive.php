<?php
/** Build and download an employee's offboarding archive (never includes password hashes). */

function employee_archive_data(int $employeeId): array
{
    ensure_employee_login_schema();
    ensure_holiday_employee_scope_column();
    ensure_payroll_increment_column();

    $employee = db_select_one(
        'SELECT e.*, d.name AS department_name, dg.name AS designation_name,
                u.username AS login_username, u.email AS login_email, u.status AS login_status
         FROM employees e
         LEFT JOIN departments d ON d.id = e.department_id
         LEFT JOIN designations dg ON dg.id = e.designation_id
         LEFT JOIN users u ON u.id = e.employee_user_id
         WHERE e.id = ?',
        [$employeeId]
    );
    if (!$employee) return [];

    $tables = [];
    $tables['Employee Profile'] = [[
        'Employee ID' => $employee['employee_id'], 'First Name' => $employee['first_name'],
        'Last Name' => $employee['last_name'], 'Email' => $employee['email'],
        'Phone' => $employee['phone'], 'Address' => $employee['address'],
        'Date of Birth' => $employee['date_of_birth'], 'Gender' => $employee['gender'],
        'Department' => $employee['department_name'], 'Designation' => $employee['designation_name'],
        'Date of Joining' => $employee['date_of_joining'], 'Status' => $employee['status'],
        'Login Username' => $employee['login_username'], 'Login Email' => $employee['login_email'],
        'Login Status' => $employee['login_status'], 'Profile Photo Path' => $employee['profile_photo'],
        'Created At' => $employee['created_at'], 'Updated At' => $employee['updated_at'],
    ]];
    $tables['Attendance'] = db_select(
        'SELECT attendance_date, check_in, check_out, status, notes, created_at, updated_at
         FROM attendance WHERE employee_id = ? ORDER BY attendance_date', [$employeeId]
    );
    $tables['Payroll'] = db_select(
        'SELECT month, year, basic_salary, hra, transport_allowance, medical_allowance, other_allowance,
                increment_amount, gross_salary, pf_deduction, tax_deduction, other_deduction,
                attendance_deduction, net_salary, status, generated_at, paid_at
         FROM payroll WHERE employee_id = ? ORDER BY year, month', [$employeeId]
    );
    $tables['Leave Applications'] = db_select(
        'SELECT lt.name AS leave_type, la.start_date, la.end_date, la.total_days, la.reason,
                la.status, la.reject_reason, reviewer.username AS reviewed_by, la.approved_at,
                la.created_at, la.updated_at
         FROM leave_applications la
         JOIN leave_types lt ON lt.id = la.leave_type_id
         LEFT JOIN users reviewer ON reviewer.id = la.approved_by
         WHERE la.employee_id = ? ORDER BY la.start_date', [$employeeId]
    );
    $tables['Leave Balances'] = db_select(
        'SELECT lt.name AS leave_type, lb.year, lb.allocated_days, lb.carried_forward,
                lb.used_days, (lb.allocated_days + lb.carried_forward - lb.used_days) AS balance,
                lb.created_at, lb.updated_at
         FROM leave_balances lb JOIN leave_types lt ON lt.id = lb.leave_type_id
         WHERE lb.employee_id = ? ORDER BY lb.year, lt.name', [$employeeId]
    );
    $tables['Salary Structures'] = db_select(
        'SELECT basic_salary, hra, transport_allowance, medical_allowance, other_allowance,
                pf_deduction, tax_deduction, other_deduction, effective_from, created_at, updated_at
         FROM salary_structures WHERE employee_id = ? ORDER BY effective_from', [$employeeId]
    );
    $tables['Employee Holidays'] = db_select(
        'SELECT name, holiday_date, holiday_type, is_recurring, description, created_at
         FROM holidays WHERE employee_id = ? ORDER BY holiday_date, name', [$employeeId]
    );
    if (!empty($employee['employee_user_id'])) {
        $tables['Account Activity'] = db_select(
            'SELECT action, description, ip_address, user_agent, created_at
             FROM activity_logs WHERE user_id = ? AND action <> ? ORDER BY created_at',
            [$employee['employee_user_id'], 'login_failed']
        );
        $tables['Scheduled Reports'] = db_select(
            'SELECT name, report_type, schedule, day_of_week, day_of_month, time, recipients,
                    format, parameters, is_active, last_run, next_run, created_at, updated_at
             FROM scheduled_reports WHERE created_by = ? ORDER BY created_at',
            [$employee['employee_user_id']]
        );
    } else {
        $tables['Account Activity'] = [];
        $tables['Scheduled Reports'] = [];
    }

    return ['employee' => $employee, 'sheets' => $tables];
}

function employee_archive_column_number(int $number): string
{
    $label = '';
    while ($number > 0) {
        $number--;
        $label = chr(65 + ($number % 26)) . $label;
        $number = intdiv($number, 26);
    }
    return $label;
}

function employee_archive_xml(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function employee_archive_xlsx_cell(string $reference, $value, string $column): string
{
    if ($value === null || $value === '') return '<c r="' . $reference . '"/>';
    $numericColumn = preg_match('/^(id|month|year|total_days|allocated_days|carried_forward|used_days|balance|basic_salary|hra|transport_allowance|medical_allowance|other_allowance|increment_amount|gross_salary|pf_deduction|tax_deduction|other_deduction|attendance_deduction|net_salary)$/i', $column);
    if ($numericColumn && is_numeric($value)) {
        return '<c r="' . $reference . '"><v>' . employee_archive_xml((string) $value) . '</v></c>';
    }
    return '<c r="' . $reference . '" t="inlineStr"><is><t xml:space="preserve">' . employee_archive_xml((string) $value) . '</t></is></c>';
}

function employee_archive_xlsx(array $archive): string
{
    if (!class_exists(ZipArchive::class)) throw new RuntimeException('The PHP ZIP extension is required to create Excel archives.');
    $tmp = tempnam(sys_get_temp_dir(), 'hrms-employee-archive-');
    if ($tmp === false) throw new RuntimeException('Could not create the Excel archive.');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        @unlink($tmp);
        throw new RuntimeException('Could not open the Excel archive.');
    }

    $sheets = $archive['sheets'];
    $sheetNames = array_keys($sheets);
    $contentOverrides = '';
    $workbookSheets = '';
    $relationshipItems = '';
    foreach ($sheetNames as $index => $sheetName) {
        $sheetNumber = $index + 1;
        $contentOverrides .= '<Override PartName="/xl/worksheets/sheet' . $sheetNumber . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $workbookSheets .= '<sheet name="' . employee_archive_xml(substr($sheetName, 0, 31)) . '" sheetId="' . $sheetNumber . '" r:id="rId' . $sheetNumber . '"/>';
        $relationshipItems .= '<Relationship Id="rId' . $sheetNumber . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sheetNumber . '.xml"/>';

        $rows = $sheets[$sheetName];
        $columns = [];
        foreach ($rows as $row) foreach (array_keys($row) as $column) $columns[$column] = true;
        $columns = array_keys($columns);
        if (!$columns) $columns = ['No records'];
        $xmlRows = '<row r="1">';
        foreach ($columns as $columnIndex => $column) {
            $cell = employee_archive_column_number($columnIndex + 1) . '1';
            $xmlRows .= '<c r="' . $cell . '" t="inlineStr"><is><t>' . employee_archive_xml($column) . '</t></is></c>';
        }
        $xmlRows .= '</row>';
        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 2;
            $xmlRows .= '<row r="' . $rowNumber . '">';
            foreach ($columns as $columnIndex => $column) {
                $cell = employee_archive_column_number($columnIndex + 1) . $rowNumber;
                $xmlRows .= employee_archive_xlsx_cell($cell, $row[$column] ?? null, $column);
            }
            $xmlRows .= '</row>';
        }
        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $xmlRows . '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet' . $sheetNumber . '.xml', $worksheet);
    }

    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' . $contentOverrides . '</Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $workbookSheets . '</sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $relationshipItems . '</Relationships>');
    $zip->close();
    return $tmp;
}

function employee_archive_pdf_text(string $value): string
{
    $value = str_replace(["\r", "\n", "\t"], [' ', ' ', ' '], $value);
    if (function_exists('iconv')) $value = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value) ?: '';
    else $value = preg_replace('/[^\x20-\x7E]/', '?', $value);
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
}

function employee_archive_pdf(array $archive): string
{
    $lines = ['Employee Data Archive', 'Employee: ' . $archive['employee']['first_name'] . ' ' . $archive['employee']['last_name'], 'Employee ID: ' . $archive['employee']['employee_id'], 'Generated: ' . date('Y-m-d H:i:s'), ''];
    foreach ($archive['sheets'] as $sheetName => $rows) {
        $lines[] = '=== ' . $sheetName . ' (' . count($rows) . ' records) ===';
        if (!$rows) $lines[] = 'No records';
        foreach ($rows as $row) {
            $parts = [];
            foreach ($row as $label => $value) {
                if ($value !== null && $value !== '') $parts[] = $label . ': ' . (string) $value;
            }
            $line = $parts ? implode(' | ', $parts) : 'No data';
            foreach (explode("\n", wordwrap($line, 92, "\n", true)) as $wrapped) $lines[] = $wrapped;
        }
        $lines[] = '';
    }

    $pageLines = array_chunk($lines, 55);
    $objectBodies = [];
    $pageReferences = [];
    $objectBodies[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objectBodies[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    foreach ($pageLines as $pageIndex => $page) {
        $pageObject = 4 + ($pageIndex * 2);
        $contentObject = $pageObject + 1;
        $pageReferences[] = $pageObject . ' 0 R';
        $commands = "BT\n/F1 9 Tf\n44 790 Td\n13 TL\n";
        foreach ($page as $line) $commands .= '(' . employee_archive_pdf_text($line) . ") Tj\nT*\n";
        $commands .= 'ET';
        $objectBodies[$pageObject] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Resources << /Font << /F1 3 0 R >> >> /Contents ' . $contentObject . ' 0 R >>';
        $objectBodies[$contentObject] = '<< /Length ' . strlen($commands) . ">>\nstream\n" . $commands . "\nendstream";
    }
    $objectBodies[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageReferences) . '] /Count ' . count($pageReferences) . ' >>';
    ksort($objectBodies);

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [0];
    foreach ($objectBodies as $objectNumber => $body) {
        $offsets[$objectNumber] = strlen($pdf);
        $pdf .= $objectNumber . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xrefOffset = strlen($pdf);
    $maxObject = max(array_keys($objectBodies));
    $pdf .= "xref\n0 " . ($maxObject + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= $maxObject; $i++) $pdf .= sprintf('%010d 00000 n ', $offsets[$i] ?? 0) . "\n";
    $pdf .= "trailer\n<< /Size " . ($maxObject + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";
    return $pdf;
}
