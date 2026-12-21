<?php
/** Build and deliver scheduled CSV reports. */
require_once __DIR__ . '/notifications.php';

function hrms_report_types(): array
{
    return [
        'employee_directory' => 'Employee directory',
        'department_summary' => 'Department summary',
        'attendance_daily' => 'Daily attendance',
        'attendance_monthly' => 'Monthly attendance',
        'attendance_late' => 'Late attendance',
        'leave_applications' => 'Leave applications',
        'leave_balances' => 'Leave balances',
        'payroll_monthly' => 'Monthly payroll',
        'payroll_payments' => 'Payroll payment status',
        'payroll_tax' => 'Payroll tax summary',
    ];
}

function hrms_next_report_run(string $schedule, int $weekday, int $monthday, string $time, ?DateTimeImmutable $now = null): DateTimeImmutable
{
    $now = $now ?? new DateTimeImmutable();
    [$hour, $minute] = array_map('intval', explode(':', $time));
    $candidate = $now->setTime($hour, $minute);
    if ($schedule === 'daily') return $candidate > $now ? $candidate : $candidate->modify('+1 day');
    if ($schedule === 'weekly') {
        for ($i = 0; $i < 8; $i++, $candidate = $candidate->modify('+1 day')) {
            if ((int) $candidate->format('N') === $weekday && $candidate > $now) return $candidate;
        }
    }
    if ($schedule === 'monthly') {
        $month = $now->modify('first day of this month')->setTime($hour, $minute);
        for ($i = 0; $i < 2; $i++, $month = $month->modify('first day of next month')) {
            $candidate = $month->setDate((int) $month->format('Y'), (int) $month->format('m'), min(max(1, $monthday), (int) $month->format('t')));
            if ($candidate > $now) return $candidate;
        }
    }
    throw new InvalidArgumentException('Invalid report schedule.');
}

function hrms_report_csv(array $report): string
{
    $type = $report['report_type'];
    $parameters = json_decode($report['parameters'] ?: '{}', true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($parameters) || array_diff(array_keys($parameters), ['department', 'status', 'date_from', 'date_to'])) {
        throw new InvalidArgumentException('Report parameters may contain department, status, date_from and date_to only.');
    }
    $employee = ' LEFT JOIN employees e ON e.id = r.employee_id LEFT JOIN departments d ON d.id = e.department_id ';
    $definitions = [
        'employee_directory' => ['SELECT e.employee_id, e.first_name, e.last_name, e.email, d.name AS department, e.date_of_joining, e.status FROM employees e LEFT JOIN departments d ON d.id = e.department_id WHERE 1=1', 'e.department_id', 'e.status', null],
        'department_summary' => ['SELECT d.name AS department, (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id AND e.status = "active") AS active_employees FROM departments d WHERE 1=1', 'd.id', null, null],
        'attendance_daily' => ['SELECT e.employee_id, e.first_name, e.last_name, d.name AS department, r.attendance_date, r.check_in, r.check_out, r.status FROM attendance r' . $employee . 'WHERE 1=1', 'e.department_id', 'r.status', 'r.attendance_date'],
        'attendance_monthly' => ['SELECT e.employee_id, e.first_name, e.last_name, d.name AS department, r.attendance_date, r.check_in, r.check_out, r.status FROM attendance r' . $employee . 'WHERE 1=1', 'e.department_id', 'r.status', 'r.attendance_date'],
        'attendance_late' => ['SELECT e.employee_id, e.first_name, e.last_name, d.name AS department, r.attendance_date, r.check_in, r.status FROM attendance r' . $employee . 'WHERE r.status = "late"', 'e.department_id', 'r.status', 'r.attendance_date'],
        'leave_applications' => ['SELECT e.employee_id, e.first_name, e.last_name, d.name AS department, lt.name AS leave_type, r.start_date, r.end_date, r.total_days, r.status FROM leave_applications r' . $employee . 'JOIN leave_types lt ON lt.id = r.leave_type_id WHERE 1=1', 'e.department_id', 'r.status', 'r.start_date'],
        'leave_balances' => ['SELECT e.employee_id, e.first_name, e.last_name, d.name AS department, lt.name AS leave_type, r.year, r.allocated_days, r.carried_forward, r.used_days FROM leave_balances r' . $employee . 'JOIN leave_types lt ON lt.id = r.leave_type_id WHERE 1=1', 'e.department_id', null, null],
        'payroll_monthly' => ['SELECT e.employee_id, e.first_name, e.last_name, d.name AS department, r.year, r.month, r.gross_salary, r.increment_amount, r.attendance_deduction, r.net_salary, r.status FROM payroll r' . $employee . 'WHERE 1=1', 'e.department_id', 'r.status', "STR_TO_DATE(CONCAT(r.year, '-', LPAD(r.month, 2, '0'), '-01'), '%Y-%m-%d')"],
        'payroll_payments' => ['SELECT e.employee_id, e.first_name, e.last_name, d.name AS department, r.year, r.month, r.net_salary, r.status, r.paid_at FROM payroll r' . $employee . 'WHERE 1=1', 'e.department_id', 'r.status', "STR_TO_DATE(CONCAT(r.year, '-', LPAD(r.month, 2, '0'), '-01'), '%Y-%m-%d')"],
        'payroll_tax' => ['SELECT e.employee_id, e.first_name, e.last_name, d.name AS department, r.year, r.month, r.tax_deduction, r.pf_deduction FROM payroll r' . $employee . 'WHERE 1=1', 'e.department_id', null, "STR_TO_DATE(CONCAT(r.year, '-', LPAD(r.month, 2, '0'), '-01'), '%Y-%m-%d')"],
    ];
    if (!isset($definitions[$type])) throw new InvalidArgumentException('Unsupported report type.');
    [$sql, $departmentColumn, $statusColumn, $dateColumn] = $definitions[$type];
    $params = [];
    if (isset($parameters['department'])) {
        if (!filter_var($parameters['department'], FILTER_VALIDATE_INT) || (int) $parameters['department'] < 1) throw new InvalidArgumentException('Invalid department.');
        $sql .= " AND {$departmentColumn} = ?";
        $params[] = (int) $parameters['department'];
    }
    if (isset($parameters['status'])) {
        if (!$statusColumn || !is_string($parameters['status'])) throw new InvalidArgumentException('Status is unavailable for this report.');
        $sql .= " AND {$statusColumn} = ?";
        $params[] = $parameters['status'];
    }
    if ($dateColumn) {
        $defaultStart = $type === 'attendance_daily' ? date('Y-m-d') : date('Y-m-01');
        $defaultEnd = date('Y-m-d');
        if (strpos($type, 'payroll_') === 0) $defaultEnd = date('Y-m-t');
        $start = $parameters['date_from'] ?? $defaultStart;
        $end = $parameters['date_to'] ?? $defaultEnd;
        if (!is_string($start) || !is_string($end) || !validate_date($start) || !validate_date($end) || $start > $end) throw new InvalidArgumentException('Invalid report dates.');
        $sql .= " AND {$dateColumn} BETWEEN ? AND ?";
        array_push($params, $start, $end);
    } elseif (isset($parameters['date_from']) || isset($parameters['date_to'])) {
        throw new InvalidArgumentException('Date filters are unavailable for this report.');
    }
    $rows = db_select($sql, $params);
    $stream = fopen('php://temp', 'w+');
    if (!$stream) throw new RuntimeException('Could not create CSV.');
    if ($rows) {
        safe_fputcsv($stream, array_keys($rows[0]));
        foreach ($rows as $row) safe_fputcsv($stream, array_values($row));
    } else {
        safe_fputcsv($stream, ['No records']);
    }
    rewind($stream);
    $csv = stream_get_contents($stream);
    fclose($stream);
    return (string) $csv;
}

function hrms_deliver_report(array $report): void
{
    if ($report['format'] !== 'csv') throw new RuntimeException('Only CSV delivery is supported.');
    $recipients = array_unique(array_map('trim', explode(',', $report['recipients'])));
    foreach ($recipients as $recipient) if (!validate_email($recipient)) throw new RuntimeException('Invalid report recipient.');
    $csv = hrms_report_csv($report);
    $failed = false;
    foreach ($recipients as $recipient) {
        if (!hrms_send_mail($recipient, 'HRMS report: ' . $report['name'], 'Your scheduled HRMS report is attached.', $csv, 'hrms-report-' . date('Y-m-d') . '.csv')) $failed = true;
    }
    if ($failed) throw new RuntimeException('The mail service could not accept all report messages.');
}
