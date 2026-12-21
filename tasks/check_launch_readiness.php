<?php
/** Read-only operational checks for HR and payroll launch preparation. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$blockers = 0;
$warnings = 0;
$today = date('Y-m-d');
$leaveYear = leave_year_for_date($today);
$checks = [
    ['Active employees', 'SELECT COUNT(*) AS n FROM employees WHERE status = "active"', [], 'minimum'],
    ['Active employees without a current salary structure', 'SELECT COUNT(*) AS n FROM employees e WHERE e.status = "active" AND NOT EXISTS (SELECT 1 FROM salary_structures s WHERE s.employee_id = e.id AND s.effective_from <= ?)', [$today], 'block'],
    ['Active employees without an active employee login', 'SELECT COUNT(*) AS n FROM employees e LEFT JOIN users u ON u.id = e.employee_user_id AND u.role = "employee" AND u.status = "active" WHERE e.status = "active" AND u.id IS NULL', [], 'block'],
    ['Missing applicable leave balances', 'SELECT COUNT(*) AS n FROM employees e CROSS JOIN leave_types t WHERE e.status = "active" AND t.is_active = 1 AND (LOWER(t.name) <> "maternity leave" OR LOWER(COALESCE(e.gender, "")) = "female") AND NOT EXISTS (SELECT 1 FROM leave_balances b WHERE b.employee_id = e.id AND b.leave_type_id = t.id AND b.year = ?)', [$leaveYear], 'block'],
    ['Payroll rows with inconsistent totals', 'SELECT COUNT(*) AS n FROM payroll WHERE ABS(gross_salary - (basic_salary + hra + transport_allowance + medical_allowance + other_allowance + increment_amount)) > 0.02 OR ABS(net_salary - GREATEST(0, gross_salary - pf_deduction - tax_deduction - other_deduction - attendance_deduction)) > 0.02', [], 'block'],
    ['Employees with joining dates in the future', 'SELECT COUNT(*) AS n FROM employees WHERE status = "active" AND date_of_joining > ?', [$today], 'warn'],
    ['Known sample employee records', 'SELECT COUNT(*) AS n FROM employees WHERE (employee_id = "EMP-2026-0001" AND email = "john.doe@company.com") OR (employee_id = "EMP-2026-0002" AND email = "jane.smith@company.com") OR (employee_id = "EMP-2026-0003" AND email = "mike.wilson@company.com") OR (employee_id = "EMP-2026-0004" AND email = "sarah.jones@company.com") OR (employee_id = "EMP-2026-0005" AND email = "david.brown@company.com")', [], 'block'],
    ['Next year state holiday entries', 'SELECT COUNT(*) AS n FROM holidays WHERE employee_id IS NULL AND holiday_type = "official" AND YEAR(holiday_date) = ?', [(int) date('Y') + 1], 'calendar'],
];

echo "HRMS launch checks for {$today}\n";
foreach ($checks as [$label, $sql, $params, $mode]) {
    try {
        $count = (int) db_select_one($sql, $params)['n'];
        $issue = $mode === 'minimum' || $mode === 'calendar' ? $count === 0 : $count > 0;
        $severity = in_array($mode, ['minimum', 'block'], true) ? 'BLOCK' : 'WARN';
        $state = $issue ? $severity : 'OK';
        if ($state === 'BLOCK') $blockers++;
        if ($state === 'WARN') $warnings++;
        echo "[{$state}] {$label} — {$count}\n";
    } catch (Throwable $e) {
        $blockers++;
        echo "[BLOCK] {$label} — check unavailable\n";
    }
}
echo "\nManual checks still required\n";
echo "- Confirm company holidays, attendance policy and payroll amounts with HR.\n";
echo "- Confirm a test email reaches its inbox and scheduled reports run.\n";
echo "- Confirm a backup can be restored into a separate database.\n";
echo "- Complete a pilot for employee attendance, leave and payroll.\n";
echo "\n{$blockers} blocking checks, {$warnings} warnings.\n";
exit($blockers > 0 ? 1 : 0);
