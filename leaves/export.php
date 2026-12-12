<?php
/**
 * Leave Export
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$type = input('type', 'applications');

switch ($type) {
    case 'applications':
        exportApplications();
        break;
    case 'balances':
        exportBalances();
        break;
    default:
        http_response_code(400);
        echo 'Invalid export type';
}

function exportApplications() {
    $statusFilter = input('status', '');
    $typeFilter = input_int('type', 0);
    $departmentFilter = input_int('department', 0);
    $dateFrom = input('date_from', '');
    $dateTo = input('date_to', '');
    $search = trim(input('search', ''));
    
    $user = current_user();
    $isAdminOrHR = is_admin() || is_hr();
    
    $where = 'WHERE 1=1';
    $params = [];
    
    if (!$isAdminOrHR) {
        $emp = db_select_one('SELECT id FROM employees WHERE user_id = ?', [$user['id']]);
        if ($emp) {
            $where .= ' AND la.employee_id = ?';
            $params[] = $emp['id'];
        } else {
            $where .= ' AND 1=0';
        }
    }
    
    if ($search) {
        $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    if ($statusFilter) {
        $where .= ' AND la.status = ?';
        $params[] = $statusFilter;
    }
    
    if ($typeFilter) {
        $where .= ' AND la.leave_type_id = ?';
        $params[] = $typeFilter;
    }
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    
    if ($dateFrom && validate_date($dateFrom)) {
        $where .= ' AND la.start_date >= ?';
        $params[] = $dateFrom;
    }
    
    if ($dateTo && validate_date($dateTo)) {
        $where .= ' AND la.end_date <= ?';
        $params[] = $dateTo;
    }
    
    $applications = db_select(
        "SELECT la.*, e.employee_id, e.first_name, e.last_name, d.name as department_name, lt.name as leave_type_name
         FROM leave_applications la
         JOIN employees e ON la.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         JOIN leave_types lt ON la.leave_type_id = lt.id
         {$where}
         ORDER BY la.created_at DESC",
        $params
    );
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leave_applications_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    safe_fputcsv($output, ['ID', 'Employee ID', 'Employee Name', 'Department', 'Leave Type', 'Start Date', 'End Date', 'Total Days', 'Reason', 'Status', 'Applied On', 'Reviewed By', 'Reviewed On', 'Rejection Reason']);
    
    foreach ($applications as $app) {
        safe_fputcsv($output, [
            $app['id'],
            $app['employee_id'],
            $app['first_name'] . ' ' . $app['last_name'],
            $app['department_name'] ?? '',
            $app['leave_type_name'],
            $app['start_date'],
            $app['end_date'],
            $app['total_days'],
            $app['reason'],
            ucfirst($app['status']),
            $app['created_at'],
            $app['approved_by'] ?? '',
            $app['approved_at'] ?? '',
            $app['reject_reason'] ?? '',
        ]);
    }
    
    fclose($output);
    exit;
}

function exportBalances() {
    $year = input_int('year', date('Y'));
    $departmentFilter = input_int('department', 0);
    $search = trim(input('search', ''));
    
    $where = 'WHERE e.status = "active"';
    $params = [];
    
    if ($search) {
        $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
        $searchTerm = "%{$search}%";
        $params = [$searchTerm, $searchTerm, $searchTerm];
    }
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    
    $employees = db_select("SELECT e.*, d.name as department_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id {$where} ORDER BY e.first_name", $params);
    
    $balanceParams = array_merge($params, [$year]);
    $balances = db_select(
        "SELECT lb.*, e.id as emp_id, lt.name as leave_type_name
         FROM leave_balances lb
         JOIN employees e ON lb.employee_id = e.id
         JOIN leave_types lt ON lb.leave_type_id = lt.id
         {$where} AND lb.year = ?",
        $balanceParams
    );
    
    $balanceLookup = [];
    foreach ($balances as $bal) {
        if (!isset($balanceLookup[$bal['emp_id']])) $balanceLookup[$bal['emp_id']] = [];
        $balanceLookup[$bal['emp_id']][$bal['leave_type_id']] = $bal;
    }
    
    $leaveTypes = db_select('SELECT id, name FROM leave_types WHERE is_active = TRUE ORDER BY name');
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leave_balances_' . $year . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    $headers = ['Employee ID', 'Name', 'Department'];
    foreach ($leaveTypes as $lt) {
        $headers[] = $lt['name'] . ' - Allocated';
        $headers[] = $lt['name'] . ' - Carried';
        $headers[] = $lt['name'] . ' - Used';
        $headers[] = $lt['name'] . ' - Balance';
    }
    safe_fputcsv($output, $headers);
    
    foreach ($employees as $emp) {
        $empBalances = $balanceLookup[$emp['id']] ?? [];
        $row = [
            $emp['employee_id'],
            $emp['first_name'] . ' ' . $emp['last_name'],
            $emp['department_name'] ?? '',
        ];
        
        foreach ($leaveTypes as $lt) {
            $bal = $empBalances[$lt['id']] ?? null;
            if ($bal) {
                $balance = $bal['allocated_days'] + $bal['carried_forward'] - $bal['used_days'];
                $row[] = $bal['allocated_days'];
                $row[] = $bal['carried_forward'];
                $row[] = $bal['used_days'];
                $row[] = $balance;
            } else {
                $row[] = '';
                $row[] = '';
                $row[] = '';
                $row[] = '';
            }
        }
        
        safe_fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}