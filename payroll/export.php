<?php
/**
 * Payroll Export
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();
ensure_payroll_increment_column();

$type = input('type', 'monthly');

switch ($type) {
    case 'monthly':
        exportMonthly();
        break;
    case 'employee':
        exportEmployee();
        break;
    case 'salary_slips':
        exportSalarySlips();
        break;
    default:
        http_response_code(400);
        echo 'Invalid export type';
}

function exportMonthly() {
    $month = input_int('month', date('m'));
    $year = input_int('year', date('Y'));
    $departmentFilter = input_int('department', 0);
    $statusFilter = input('status', '');
    
    if ($month < 1 || $month > 12) $month = date('m');
    if ($year < 2020 || $year > 2030) $year = date('Y');
    
    $where = 'WHERE p.month = ? AND p.year = ?';
    $params = [$month, $year];
    
    if ($statusFilter) {
        $where .= ' AND p.status = ?';
        $params[] = $statusFilter;
    }
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    
    $payroll = db_select(
        "SELECT p.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
         FROM payroll p
         JOIN employees e ON p.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         {$where}
         ORDER BY e.first_name",
        $params
    );
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payroll_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    safe_fputcsv($output, [
        'Employee ID', 'Name', 'Department', 'Month', 'Year',
        'Basic Salary', 'HRA', 'Transport', 'Medical', 'Other Allowance', 'Service Increment',
        'PF Deduction', 'Tax Deduction', 'Other Deduction', 'Attendance Deduction',
        'Gross Salary', 'Total Deductions', 'Net Salary',
        'Status', 'Generated On', 'Paid On'
    ]);
    
    foreach ($payroll as $p) {
        $allowances = $p['hra'] + $p['transport_allowance'] + $p['medical_allowance'] + $p['other_allowance'];
        $deductions = $p['pf_deduction'] + $p['tax_deduction'] + $p['other_deduction'] + ($p['attendance_deduction'] ?? 0);
        
        safe_fputcsv($output, [
            $p['employee_id'],
            $p['first_name'] . ' ' . $p['last_name'],
            $p['department_name'] ?? '',
            $p['month'],
            $p['year'],
            $p['basic_salary'],
            $p['hra'],
            $p['transport_allowance'],
            $p['medical_allowance'],
            $p['other_allowance'],
            $p['increment_amount'] ?? 0,
            $p['pf_deduction'],
            $p['tax_deduction'],
            $p['other_deduction'],
            $p['attendance_deduction'] ?? 0,
            $p['gross_salary'],
            $deductions,
            $p['net_salary'],
            ucfirst($p['status']),
            $p['generated_at'],
            $p['paid_at'] ?? '',
        ]);
    }
    
    fclose($output);
    exit;
}

function exportEmployee() {
    $employeeId = input_int('id');
    $month = input_int('month', date('m'));
    $year = input_int('year', date('Y'));
    
    if (!$employeeId) {
        http_response_code(400);
        echo 'Employee ID required';
        exit;
    }
    
    $payroll = db_select_one(
        'SELECT p.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
         FROM payroll p
         JOIN employees e ON p.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         WHERE p.employee_id = ? AND p.month = ? AND p.year = ?',
        [$employeeId, $month, $year]
    );
    
    if (!$payroll) {
        http_response_code(404);
        echo 'Payroll not found';
        exit;
    }
    
    $deductions = $payroll['pf_deduction'] + $payroll['tax_deduction'] + $payroll['other_deduction'] + ($payroll['attendance_deduction'] ?? 0);
    $allowances = $payroll['hra'] + $payroll['transport_allowance'] + $payroll['medical_allowance'] + $payroll['other_allowance'];
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payslip_' . $payroll['employee_id'] . '_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Header info
    safe_fputcsv($output, ['Salary Slip']);
    safe_fputcsv($output, ['Company', get_app_setting('organization_company_name', COMPANY_NAME)]);
    safe_fputcsv($output, ['Address', get_app_setting('organization_company_address', COMPANY_ADDRESS)]);
    safe_fputcsv($output, ['Phone', get_app_setting('organization_company_phone', COMPANY_PHONE)]);
    safe_fputcsv($output, ['Email', get_app_setting('organization_company_email', COMPANY_EMAIL)]);
    safe_fputcsv($output, []);
    safe_fputcsv($output, ['Employee ID', $payroll['employee_id']]);
    safe_fputcsv($output, ['Name', $payroll['first_name'] . ' ' . $payroll['last_name']]);
    safe_fputcsv($output, ['Department', $payroll['department_name'] ?? '']);
    safe_fputcsv($output, ['Month/Year', date('F Y', mktime(0,0,0,$payroll['month'],1,$payroll['year']))]);
    safe_fputcsv($output, ['Status', ucfirst($payroll['status'])]);
    safe_fputcsv($output, []);
    
    // Earnings
    safe_fputcsv($output, ['EARNINGS']);
    safe_fputcsv($output, ['Component', 'Amount']);
    safe_fputcsv($output, ['Basic Salary', $payroll['basic_salary']]);
    if ($payroll['hra'] > 0) safe_fputcsv($output, ['HRA', $payroll['hra']]);
    if ($payroll['transport_allowance'] > 0) safe_fputcsv($output, ['Transport Allowance', $payroll['transport_allowance']]);
    if ($payroll['medical_allowance'] > 0) safe_fputcsv($output, ['Medical Allowance', $payroll['medical_allowance']]);
    if ($payroll['other_allowance'] > 0) safe_fputcsv($output, ['Other Allowance', $payroll['other_allowance']]);
    safe_fputcsv($output, ['Total Earnings', $payroll['gross_salary']]);
    safe_fputcsv($output, []);
    
    // Deductions
    safe_fputcsv($output, ['DEDUCTIONS']);
    safe_fputcsv($output, ['Component', 'Amount']);
    if ($payroll['pf_deduction'] > 0) safe_fputcsv($output, ['PF Deduction', $payroll['pf_deduction']]);
    if ($payroll['tax_deduction'] > 0) safe_fputcsv($output, ['Tax Deduction', $payroll['tax_deduction']]);
    if ($payroll['other_deduction'] > 0) safe_fputcsv($output, ['Other Deduction', $payroll['other_deduction']]);
    if (($payroll['attendance_deduction'] ?? 0) > 0) safe_fputcsv($output, ['Attendance Deduction (absence and half days)', $payroll['attendance_deduction']]);
    safe_fputcsv($output, ['Total Deductions', $deductions]);
    safe_fputcsv($output, []);
    
    // Net
    safe_fputcsv($output, ['NET SALARY', $payroll['net_salary']]);
    
    fclose($output);
    exit;
}

function exportSalarySlips() {
    // Generate individual salary slips as CSV (one per row with all details)
    $month = input_int('month', date('m'));
    $year = input_int('year', date('Y'));
    
    $payroll = db_select(
        "SELECT p.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
         FROM payroll p
         JOIN employees e ON p.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         WHERE p.month = ? AND p.year = ?
         ORDER BY e.first_name",
        [$month, $year]
    );
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="salary_slips_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    safe_fputcsv($output, [
        'Employee ID', 'Name', 'Department', 'Month', 'Year',
        'Basic', 'HRA', 'Transport', 'Medical', 'Other Allowance', 'Service Increment',
        'Gross', 'PF', 'Tax', 'Other Deductions', 'Attendance Deduction', 'Total Deductions', 'Net',
        'Status', 'Generated', 'Paid'
    ]);
    
    foreach ($payroll as $p) {
        $allowances = $p['hra'] + $p['transport_allowance'] + $p['medical_allowance'] + $p['other_allowance'];
        $deductions = $p['pf_deduction'] + $p['tax_deduction'] + $p['other_deduction'] + ($p['attendance_deduction'] ?? 0);
        
        safe_fputcsv($output, [
            $p['employee_id'],
            $p['first_name'] . ' ' . $p['last_name'],
            $p['department_name'] ?? '',
            $p['month'],
            $p['year'],
            $p['basic_salary'],
            $p['hra'],
            $p['transport_allowance'],
            $p['medical_allowance'],
            $p['other_allowance'],
            $p['increment_amount'] ?? 0,
            $p['gross_salary'],
            $p['pf_deduction'],
            $p['tax_deduction'],
            $p['other_deduction'],
            $p['attendance_deduction'] ?? 0,
            $deductions,
            $p['net_salary'],
            ucfirst($p['status']),
            $p['generated_at'],
            $p['paid_at'] ?? '',
        ]);
    }
    
    fclose($output);
    exit;
}
