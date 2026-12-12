<?php
/**
 * Reports Export
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();
ensure_payroll_increment_column();

$type = input('type', 'employee');
$type2 = input('type2', '');

switch ($type) {
    case 'employee':
        exportEmployees($type2);
        break;
    case 'department':
        exportDepartments($type2);
        break;
    case 'attendance':
        exportAttendance($type2);
        break;
    case 'leave':
        exportLeaves($type2);
        break;
    case 'payroll':
        exportPayroll($type2);
        break;
    default:
        http_response_code(400);
        echo 'Invalid export type';
}

function exportEmployees($subtype) {
    $departmentFilter = input_int('department', 0);
    $designationFilter = input_int('designation', 0);
    $statusFilter = input('status', 'active');
    $search = trim(input('search', ''));
    
    $where = 'WHERE 1=1';
    $params = [];
    
    if ($statusFilter) {
        $where .= ' AND e.status = ?';
        $params[] = $statusFilter;
    }
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    if ($designationFilter) {
        $where .= ' AND e.designation_id = ?';
        $params[] = $designationFilter;
    }
    if ($search) {
        $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ? OR e.email LIKE ?)';
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    $employees = db_select(
        "SELECT e.*, d.name as department_name, dg.name as designation_name
         FROM employees e
         LEFT JOIN departments d ON e.department_id = d.id
         LEFT JOIN designations dg ON e.designation_id = dg.id
         {$where}
         ORDER BY e.first_name",
        $params
    );
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="employee_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    safe_fputcsv($output, ['Employee ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Department', 'Designation', 'DOB', 'Gender', 'Date of Joining', 'Status', 'Address']);
    
    foreach ($employees as $emp) {
        safe_fputcsv($output, [
            $emp['employee_id'],
            $emp['first_name'],
            $emp['last_name'],
            $emp['email'],
            $emp['phone'] ?? '',
            $emp['department_name'] ?? '',
            $emp['designation_name'] ?? '',
            $emp['date_of_birth'] ?? '',
            $emp['gender'] ? ucfirst($emp['gender']) : '',
            $emp['date_of_joining'],
            ucfirst($emp['status']),
            $emp['address'] ?? '',
        ]);
    }
    
    fclose($output);
    exit;
}

function exportDepartments($subtype) {
    $search = trim(input('search', ''));
    
    if ($subtype === 'employees') {
        $where = 'WHERE 1=1';
        $params = [];
        if ($search) {
            $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ? OR d.name LIKE ?)';
            $searchTerm = "%{$search}%";
            $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
        }
        
        $data = db_select(
            "SELECT d.name as department_name, d.description as dept_description,
                    e.employee_id, e.first_name, e.last_name, e.email, e.phone,
                    dg.name as designation_name, e.date_of_joining, e.status
             FROM departments d
             LEFT JOIN employees e ON d.id = e.department_id AND e.status = 'active'
             LEFT JOIN designations dg ON e.designation_id = dg.id
             {$where}
             ORDER BY d.name, e.first_name",
            $params
        );
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="department_employees_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        safe_fputcsv($output, ['Department', 'Description', 'Employee ID', 'Name', 'Designation', 'Email', 'Phone', 'Date of Joining', 'Status']);
        
        foreach ($data as $row) {
            safe_fputcsv($output, [
                $row['department_name'] ?? 'Unassigned',
                $row['dept_description'] ?? '',
                $row['employee_id'] ?? '',
                $row['employee_id'] ? ($row['first_name'] . ' ' . $row['last_name']) : '',
                $row['designation_name'] ?? '',
                $row['email'] ?? '',
                $row['phone'] ?? '',
                $row['date_of_joining'] ?? '',
                $row['status'] ?? '',
            ]);
        }
        
    } elseif ($subtype === 'budget') {
        $data = db_select(
            "SELECT d.name as department_name,
                    COUNT(e.id) as employee_count,
                    COALESCE(SUM(ss.basic_salary + ss.hra + ss.transport_allowance + ss.medical_allowance + ss.other_allowance), 0) as total_gross,
                    COALESCE(SUM(ss.basic_salary), 0) as total_basic,
                    COALESCE(SUM(ss.pf_deduction + ss.tax_deduction + ss.other_deduction), 0) as total_deductions,
                    COALESCE(SUM(ss.basic_salary + ss.hra + ss.transport_allowance + ss.medical_allowance + ss.other_allowance - ss.pf_deduction - ss.tax_deduction - ss.other_deduction), 0) as total_net
             FROM departments d
             LEFT JOIN employees e ON d.id = e.department_id AND e.status = 'active'
             LEFT JOIN salary_structures ss ON e.id = ss.employee_id AND ss.effective_from <= CURDATE()
             GROUP BY d.id
             ORDER BY d.name"
        );
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="department_budget_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        safe_fputcsv($output, ['Department', 'Employees', 'Total Basic', 'Total Gross', 'Total Deductions', 'Total Net']);
        
        foreach ($data as $dept) {
            safe_fputcsv($output, [
                $dept['department_name'],
                $dept['employee_count'],
                $dept['total_basic'],
                $dept['total_gross'],
                $dept['total_deductions'],
                $dept['total_net'],
            ]);
        }
    } else {
        // Summary
        $data = db_select(
            "SELECT d.*, 
                    COUNT(e.id) as employee_count,
                    COUNT(CASE WHEN e.status = 'active' THEN 1 END) as active_count,
                    COUNT(CASE WHEN e.status = 'on_leave' THEN 1 END) as on_leave_count,
                    COUNT(CASE WHEN e.status = 'inactive' THEN 1 END) as inactive_count,
                    COALESCE(AVG(ss.basic_salary + ss.hra + ss.transport_allowance + ss.medical_allowance + ss.other_allowance), 0) as avg_gross,
                    COALESCE(SUM(ss.basic_salary + ss.hra + ss.transport_allowance + ss.medical_allowance + ss.other_allowance), 0) as total_gross
             FROM departments d
             LEFT JOIN employees e ON d.id = e.department_id
             LEFT JOIN salary_structures ss ON e.id = ss.employee_id AND ss.effective_from <= CURDATE()
             GROUP BY d.id
             ORDER BY d.name"
        );
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="department_summary_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        safe_fputcsv($output, ['Department', 'Description', 'Total Employees', 'Active', 'On Leave', 'Inactive', 'Avg Gross', 'Total Gross']);
        
        foreach ($data as $dept) {
            safe_fputcsv($output, [
                $dept['name'],
                $dept['description'] ?? '',
                $dept['employee_count'],
                $dept['active_count'],
                $dept['on_leave_count'],
                $dept['inactive_count'],
                $dept['avg_gross'],
                $dept['total_gross'],
            ]);
        }
    }
    
    fclose($output);
    exit;
}

function exportAttendance($subtype) {
    $date = input('date', date('Y-m-d'));
    $month = input_int('month', date('m'));
    $year = input_int('year', date('Y'));
    $departmentFilter = input_int('department', 0);
    $search = trim(input('search', ''));
    
    if (!validate_date($date)) $date = date('Y-m-d');
    if ($month < 1 || $month > 12) $month = date('m');
    if ($year < 2020 || $year > 2030) $year = date('Y');
    
    if ($subtype === 'daily') {
        $where = 'WHERE a.attendance_date = ?';
        $params = [$date];
    } else {
        $where = 'WHERE MONTH(a.attendance_date) = ? AND YEAR(a.attendance_date) = ?';
        $params = [$month, $year];
    }
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    if ($search) {
        $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    if ($subtype === 'daily') {
        $data = db_select(
            "SELECT a.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
             FROM attendance a
             JOIN employees e ON a.employee_id = e.id
             LEFT JOIN departments d ON e.department_id = d.id
             {$where}
             ORDER BY e.first_name",
            $params
        );
    } else {
        $attendancePeriod = attendance_work_period_for_month($month, $year);
        $holidayDates = array_keys($attendancePeriod['holidays']);
        $holidayAttendanceFilter = $holidayDates
            ? ' AND a.attendance_date NOT IN (' . implode(', ', array_fill(0, count($holidayDates), '?')) . ')'
            : '';
        $employeeHolidayAttendanceFilter = ' AND NOT EXISTS (
            SELECT 1 FROM holidays eh WHERE eh.employee_id = e.id
              AND ((eh.is_recurring = 0 AND eh.holiday_date = a.attendance_date)
                OR (eh.is_recurring = 1 AND MONTH(eh.holiday_date) = MONTH(a.attendance_date)
                    AND DAYOFMONTH(eh.holiday_date) = DAYOFMONTH(a.attendance_date)))
        )';
        $data = db_select(
            "SELECT e.id AS employee_db_id, e.employee_id, e.first_name, e.last_name, d.name as department_name,
                    COUNT(a.id) as total_records,
                    SUM(CASE WHEN a.status = 'present' AND approved_leave.id IS NULL THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN a.status = 'late' AND approved_leave.id IS NULL THEN 1 ELSE 0 END) as late_count,
                    SUM(CASE WHEN a.status = 'absent' AND approved_leave.id IS NULL THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN a.status = 'on_leave' AND approved_leave.id IS NULL THEN 1 ELSE 0 END) as leave_count,
                    SUM(CASE WHEN a.status = 'half_day' AND approved_leave.id IS NULL THEN 1 ELSE 0 END) as half_day_count
             FROM employees e
             LEFT JOIN attendance a ON e.id = a.employee_id 
                 AND MONTH(a.attendance_date) = ? AND YEAR(a.attendance_date) = ?
                 AND DAYOFWEEK(a.attendance_date) BETWEEN 2 AND 6
                 AND a.attendance_date <= ?
                 {$holidayAttendanceFilter}
                 {$employeeHolidayAttendanceFilter}
             LEFT JOIN leave_applications approved_leave ON approved_leave.employee_id = e.id
                 AND approved_leave.status = 'approved'
                 AND a.attendance_date BETWEEN approved_leave.start_date AND approved_leave.end_date
             LEFT JOIN departments d ON e.department_id = d.id
             WHERE e.status = 'active'
             " . ($departmentFilter ? ' AND e.department_id = ?' : '') . "
             " . ($search ? ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)' : '') . "
             GROUP BY e.id
             ORDER BY e.first_name",
            array_merge([$month, $year, $attendancePeriod['end_date']], $holidayDates, $departmentFilter ? [$departmentFilter] : [], $search ? [$searchTerm, $searchTerm, $searchTerm] : [])
        );

        $approvedLeaveDays = approved_leave_days_for_month($month, $year, $attendancePeriod['end_date']);
        foreach ($data as &$row) {
            $employeePeriod = attendance_work_period_for_month($month, $year, (int) $row['employee_db_id']);
            $approvedDays = $approvedLeaveDays[(int) $row['employee_db_id']] ?? 0.0;
            $row['leave_count'] = (float) $row['leave_count'] + (float) $approvedDays;
            $recordedDays = (float) $row['present_count'] + (float) $row['late_count']
                + (float) $row['half_day_count'] + (float) $row['absent_count'] + (float) $row['leave_count'];
            $row['absent_count'] += max(0, $employeePeriod['working_days'] - $recordedDays);
            $row['working_days'] = $employeePeriod['working_days'];
        }
        unset($row);
    }
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_' . ($subtype === 'daily' ? $date : $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT)) . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    if ($subtype === 'daily') {
        safe_fputcsv($output, ['Date', 'Employee ID', 'Name', 'Department', 'Check In', 'Check Out', 'Hours', 'Status', 'Late Minutes']);
        foreach ($data as $row) {
            $hours = ($row['check_in'] && $row['check_out']) ? calculate_hours_worked($row['check_in'], $row['check_out']) : '';
            $late = ($row['status'] === 'late' && $row['check_in']) ? calculate_late_minutes($row['check_in']) : '';
            safe_fputcsv($output, [
                $row['attendance_date'],
                $row['employee_id'],
                $row['first_name'] . ' ' . $row['last_name'],
                $row['department_name'] ?? '',
                $row['check_in'] ? date('H:i', strtotime($row['check_in'])) : '',
                $row['check_out'] ? date('H:i', strtotime($row['check_out'])) : '',
                $hours,
                ucfirst(str_replace('_', ' ', $row['status'])),
                $late,
            ]);
        }
    } else {
        safe_fputcsv($output, ['Employee ID', 'Name', 'Department', 'Working Days', 'Present', 'Late', 'Half Day', 'Absent', 'On Leave', 'Attendance %']);
        foreach ($data as $row) {
            $workingDays = (int) $row['working_days'];
            $attendanceDays = (float) $row['present_count'] + (float) $row['late_count'] + ((float) $row['half_day_count'] * 0.5) + (float) $row['leave_count'];
            $pct = $workingDays > 0 ? min(100, round(($attendanceDays / $workingDays) * 100, 1)) : 0;
            safe_fputcsv($output, [
                $row['employee_id'],
                $row['first_name'] . ' ' . $row['last_name'],
                $row['department_name'] ?? '',
                $workingDays,
                $row['present_count'],
                $row['late_count'],
                $row['half_day_count'],
                $row['absent_count'],
                $row['leave_count'],
                $pct . '%',
            ]);
        }
    }
    
    fclose($output);
    exit;
}

function exportLeaves($subtype) {
    $month = input_int('month', date('m'));
    $year = input_int('year', date('Y'));
    $statusFilter = input('status', '');
    $departmentFilter = input_int('department', 0);
    $typeFilter = input_int('leave_type', 0);
    
    if ($month < 1 || $month > 12) $month = date('m');
    if ($year < 2020 || $year > 2030) $year = date('Y');
    
    if ($subtype === 'applications') {
        $where = 'WHERE 1=1';
        $params = [];
        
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
        
        $data = db_select(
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
        
        safe_fputcsv($output, ['ID', 'Employee ID', 'Name', 'Department', 'Leave Type', 'Start Date', 'End Date', 'Total Days', 'Reason', 'Status', 'Applied On', 'Reviewed By', 'Reviewed On', 'Rejection Reason']);
        
        foreach ($data as $app) {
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
        
    } elseif ($subtype === 'balances') {
        $where = 'WHERE lb.year = ?';
        $params = [$year];
        
        if ($departmentFilter) {
            $where .= ' AND e.department_id = ?';
            $params[] = $departmentFilter;
        }
        if ($typeFilter) {
            $where .= ' AND lb.leave_type_id = ?';
            $params[] = $typeFilter;
        }
        
        $data = db_select(
            "SELECT e.employee_id, e.first_name, e.last_name, d.name as department_name,
                    lt.name as leave_type_name,
                    lb.allocated_days, lb.used_days, lb.carried_forward,
                    (lb.allocated_days + lb.carried_forward - lb.used_days) as balance
             FROM leave_balances lb
             JOIN employees e ON lb.employee_id = e.id
             LEFT JOIN departments d ON e.department_id = d.id
             JOIN leave_types lt ON lb.leave_type_id = lt.id
             {$where}
             ORDER BY e.first_name, lt.name",
            $params
        );
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="leave_balances_' . $year . '.csv"');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        safe_fputcsv($output, ['Employee ID', 'Name', 'Department', 'Leave Type', 'Allocated', 'Carried Forward', 'Used', 'Balance']);
        
        foreach ($data as $row) {
            safe_fputcsv($output, [
                $row['employee_id'],
                $row['first_name'] . ' ' . $row['last_name'],
                $row['department_name'] ?? '',
                $row['leave_type_name'],
                $row['allocated_days'],
                $row['carried_forward'],
                $row['used_days'],
                $row['balance'],
            ]);
        }
    }
    
    fclose($output);
    exit;
}

function exportPayroll($subtype) {
    $month = input_int('month', date('m'));
    $year = input_int('year', date('Y'));
    $departmentFilter = input_int('department', 0);
    $statusFilter = input('status', '');
    
    if ($month < 1 || $month > 12) $month = date('m');
    if ($year < 2020 || $year > 2030) $year = date('Y');
    
    if ($subtype === 'monthly' || $subtype === 'salary_slips') {
        $where = 'WHERE p.month = ? AND p.year = ?';
        $params = [$month, $year];
    } else {
        $where = 'WHERE 1=1';
        $params = [];
    }
    
    if ($statusFilter) {
        $where .= ' AND p.status = ?';
        $params[] = $statusFilter;
    }
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    if ($subtype !== 'monthly' && $subtype !== 'salary_slips' && $month && $year) {
        $where .= ' AND p.month = ? AND p.year = ?';
        $params = array_merge($params, [$month, $year]);
    }
    
    $data = db_select(
        "SELECT p.*, e.employee_id, e.first_name, e.last_name, d.name as department_name
         FROM payroll p
         JOIN employees e ON p.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         {$where}
         ORDER BY e.first_name",
        $params
    );
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payroll_' . $subtype . '_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    if ($subtype === 'tax') {
        safe_fputcsv($output, ['Employee ID', 'Name', 'Department', 'Monthly Gross', 'Monthly Tax', 'Annual Gross', 'Annual Tax']);
        foreach ($data as $row) {
            $allowances = $row['hra'] + $row['transport_allowance'] + $row['medical_allowance'] + $row['other_allowance'];
            $deductions = $row['pf_deduction'] + $row['tax_deduction'] + $row['other_deduction'];
            safe_fputcsv($output, [
                $row['employee_id'],
                $row['first_name'] . ' ' . $row['last_name'],
                $row['department_name'] ?? '',
                $row['gross_salary'],
                $row['tax_deduction'],
                $row['gross_salary'] * 12,
                $row['tax_deduction'] * 12,
            ]);
        }
    } else {
        safe_fputcsv($output, ['Employee ID', 'Name', 'Department', 'Month', 'Year', 'Basic', 'HRA', 'Transport', 'Medical', 'Other Allowance', 'Service Increment', 'Gross', 'PF', 'Tax', 'Other Deductions', 'Total Deductions', 'Net', 'Status', 'Generated', 'Paid']);
        
        foreach ($data as $p) {
            $allowances = $p['hra'] + $p['transport_allowance'] + $p['medical_allowance'] + $p['other_allowance'];
            $deductions = $p['pf_deduction'] + $p['tax_deduction'] + $p['other_deduction'];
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
                $deductions,
                $p['net_salary'],
                ucfirst($p['status']),
                $p['generated_at'],
                $p['paid_at'] ?? '',
            ]);
        }
    }
    
    fclose($output);
    exit;
}
