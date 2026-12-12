<?php
/**
 * Attendance Export
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$type = input('type', 'daily');

switch ($type) {
    case 'daily':
        exportDaily();
        break;
    case 'monthly':
        exportMonthly();
        break;
    case 'employee':
        exportEmployee();
        break;
    case 'monthly_pdf':
        exportMonthlyPDF();
        break;
    default:
        http_response_code(400);
        echo 'Invalid export type';
}

function exportDaily() {
    $date = input('date', date('Y-m-d'));
    if (!validate_date($date)) $date = date('Y-m-d');
    $isFutureDate = $date > date('Y-m-d');
    
    $departmentFilter = input_int('department', 0);
    $statusFilter = input('status', '');
    $search = trim(input('search', ''));
    
    $where = 'WHERE a.attendance_date = ?';
    $params = [$date];
    
    if ($search) {
        $where .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    if ($departmentFilter) {
        $where .= ' AND e.department_id = ?';
        $params[] = $departmentFilter;
    }
    
    if ($statusFilter) {
        $where .= ' AND a.status = ?';
        $params[] = $statusFilter;
    }
    
    // Get all active employees
    $empWhere = 'WHERE e.status = "active"';
    $empParams = [];
    
    if ($departmentFilter) {
        $empWhere .= ' AND e.department_id = ?';
        $empParams[] = $departmentFilter;
    }
    
    if ($search) {
        $empWhere .= ' AND (e.first_name LIKE ? OR e.last_name LIKE ? OR e.employee_id LIKE ?)';
        $searchTerm = "%{$search}%";
        $empParams = array_merge($empParams, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    $employees = db_select("SELECT e.*, d.name as department_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id {$empWhere} ORDER BY e.first_name", $empParams);
    
    // Get attendance records
    $attendance = db_select("SELECT a.*, e.id as emp_id FROM attendance a JOIN employees e ON a.employee_id = e.id {$where}", $params);
    $attLookup = [];
    foreach ($attendance as $att) {
        $attLookup[$att['emp_id']] = $att;
    }
    
    // Generate CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_daily_' . $date . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // BOM for UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers
    safe_fputcsv($output, ['Date', 'Employee ID', 'Name', 'Department', 'Check In', 'Check Out', 'Hours Worked', 'Status', 'Late Minutes', 'Remarks']);
    
    foreach ($employees as $emp) {
        $att = $attLookup[$emp['id']] ?? null;
        $isOnLeave = false;
        
        if (!$att) {
            $onLeave = db_select_one('SELECT 1 FROM leave_applications WHERE employee_id = ? AND status = "approved" AND ? BETWEEN start_date AND end_date', [$emp['id'], $date]);
            $isOnLeave = (bool) $onLeave;
        }
        
        $row = [
            $date,
            $emp['employee_id'],
            $emp['first_name'] . ' ' . $emp['last_name'],
            $emp['department_name'] ?? '',
        ];
        
        if ($att) {
            $row[] = $att['check_in'] ? date('H:i', strtotime($att['check_in'])) : '';
            $row[] = $att['check_out'] ? date('H:i', strtotime($att['check_out'])) : '';
            $row[] = ($att['check_in'] && $att['check_out']) ? calculate_hours_worked($att['check_in'], $att['check_out']) : '';
            $row[] = ucfirst(str_replace('_', ' ', $att['status']));
            $row[] = ($att['status'] === 'late' && $att['check_in']) ? calculate_late_minutes($att['check_in']) : '';
            $row[] = $att['notes'] ?? '';
        } elseif ($isOnLeave) {
            $row = array_merge($row, ['', '', '', 'On Leave', '', 'Approved Leave']);
        } elseif ($isFutureDate) {
            $row = array_merge($row, ['', '', '', 'Upcoming', '', 'Date has not occurred yet']);
        } else {
            $row = array_merge($row, ['', '', '', 'Absent', '', 'No check-in record']);
        }
        
        safe_fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

function exportMonthly() {
    $month = input_int('month', date('m'));
    $year = input_int('year', date('Y'));
    $departmentFilter = input_int('department', 0);
    $search = trim(input('search', ''));
    $statusFilter = input('status', '');
    
    if ($month < 1 || $month > 12) $month = date('m');
    if ($year < 2020 || $year > 2030) $year = date('Y');
    
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    $monthStart = sprintf('%04d-%02d-01', $year, $month);
    
    // Get employees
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
    
    // Get attendance for month
    $attParams = array_merge($params, [$month, $year]);
    $attendance = db_select("SELECT a.* FROM attendance a JOIN employees e ON a.employee_id = e.id {$where} AND MONTH(a.attendance_date) = ? AND YEAR(a.attendance_date) = ?", $attParams);
    
    $attLookup = [];
    foreach ($attendance as $att) {
        if (!isset($attLookup[$att['employee_id']])) $attLookup[$att['employee_id']] = [];
        $attLookup[$att['employee_id']][$att['attendance_date']] = $att;
    }
    
    // Generate CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_monthly_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers
    $headers = ['Employee ID', 'Name', 'Department', 'Working Days', 'Present', 'Late', 'Half Day', 'Absent', 'On Leave', 'Attendance %'];
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $headers[] = date('D', mktime(0,0,0,$month,$day,$year)) . ' ' . $day;
    }
    safe_fputcsv($output, $headers);
    
    foreach ($employees as $emp) {
        $empAtt = $attLookup[$emp['id']] ?? [];
        $employeeAttendancePeriod = attendance_work_period_for_month($month, $year, (int) $emp['id']);
        $employeeHolidayNames = holiday_names_between($monthStart, date('Y-m-t', strtotime($monthStart)), (int) $emp['id']);
        
        $summary = ['present' => 0, 'late' => 0, 'half_day' => 0, 'absent' => 0, 'on_leave' => 0, 'working_days' => 0];
        $dailyStatuses = [];
        
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $dayOfWeek = date('N', strtotime($date));
            
            if ($dayOfWeek >= 6) {
                $dailyStatuses[] = date('l', strtotime($date));
                continue;
            }

            if (isset($employeeHolidayNames[$date])) {
                $dailyStatuses[] = $employeeHolidayNames[$date];
                continue;
            }

            if ($date > $employeeAttendancePeriod['end_date']) {
                $dailyStatuses[] = 'Upcoming';
                continue;
            }
            
            $summary['working_days']++;
            $att = $empAtt[$date] ?? null;
            $onLeave = db_select_one('SELECT total_days, start_date, end_date FROM leave_applications WHERE employee_id = ? AND status = "approved" AND ? BETWEEN start_date AND end_date ORDER BY id DESC LIMIT 1', [$emp['id'], $date]);

            if ($onLeave) {
                $leaveDays = ($onLeave['start_date'] === $onLeave['end_date'] && (float) $onLeave['total_days'] < 1)
                    ? (float) $onLeave['total_days'] : 1.0;
                $summary['on_leave'] += $leaveDays;
                $dailyStatuses[] = 'On Leave';
            } elseif ($att) {
                $summary[$att['status']] = ($summary[$att['status']] ?? 0) + 1;
                $dailyStatuses[] = ucfirst(str_replace('_', ' ', $att['status']));
            } else {
                $summary['absent']++;
                $dailyStatuses[] = 'Absent';
            }
        }
        
        $attendancePct = $summary['working_days'] > 0
            ? min(100, round((($summary['present'] + $summary['late'] + ($summary['half_day'] * 0.5) + $summary['on_leave']) / $summary['working_days']) * 100, 1))
            : 0;
        
        $row = [
            $emp['employee_id'],
            $emp['first_name'] . ' ' . $emp['last_name'],
            $emp['department_name'] ?? '',
            $summary['working_days'],
            $summary['present'],
            $summary['late'],
            $summary['half_day'],
            $summary['absent'],
            $summary['on_leave'],
            $attendancePct . '%',
        ];
        
        $row = array_merge($row, $dailyStatuses);
        safe_fputcsv($output, $row);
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
    
    $employee = db_select_one('SELECT * FROM employees WHERE id = ?', [$employeeId]);
    if (!$employee) {
        http_response_code(404);
        echo 'Employee not found';
        exit;
    }
    
    if ($month < 1 || $month > 12) $month = date('m');
    if ($year < 2020 || $year > 2030) $year = date('Y');
    
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    $monthStart = sprintf('%04d-%02d-01', $year, $month);
    $monthEnd = date('Y-m-t', strtotime($monthStart));
    $monthHolidayNames = holiday_names_between($monthStart, $monthEnd, $employeeId);
    
    // Get attendance
    $attendance = db_select('SELECT * FROM attendance WHERE employee_id = ? AND MONTH(attendance_date) = ? AND YEAR(attendance_date) = ? ORDER BY attendance_date', [$employeeId, $month, $year]);
    $attLookup = [];
    foreach ($attendance as $att) {
        $attLookup[$att['attendance_date']] = $att;
    }
    
    // Get leaves
    $leaves = db_select('SELECT la.*, lt.name as leave_type_name FROM leave_applications la JOIN leave_types lt ON la.leave_type_id = lt.id WHERE la.employee_id = ? AND la.status = "approved" AND ((MONTH(la.start_date) = ? AND YEAR(la.start_date) = ?) OR (MONTH(la.end_date) = ? AND YEAR(la.end_date) = ?) OR (la.start_date <= ? AND la.end_date >= ?))', [$employeeId, $month, $year, $month, $year, $monthEnd, $monthStart]);
    
    $leaveLookup = [];
    foreach ($leaves as $leave) {
        $start = max($leave['start_date'], date('Y-m-d', mktime(0,0,0,$month,1,$year)));
        $end = min($leave['end_date'], date('Y-m-d', mktime(0,0,0,$month,$daysInMonth,$year)));
        $current = $start;
        while ($current <= $end) {
            $leaveLookup[$current] = $leave;
            $current = date('Y-m-d', strtotime($current . ' +1 day'));
        }
    }
    
    // Generate CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_' . $employee['employee_id'] . '_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    safe_fputcsv($output, ['Employee ID', 'Name', 'Department', 'Month', 'Year']);
    safe_fputcsv($output, [$employee['employee_id'], $employee['first_name'] . ' ' . $employee['last_name'], '', date('F', mktime(0,0,0,$month,1,$year)), $year]);
    safe_fputcsv($output, []);
    safe_fputcsv($output, ['Date', 'Day', 'Status', 'Check In', 'Check Out', 'Hours', 'Remarks']);
    
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $dayOfWeek = date('N', strtotime($date));
        $dayName = date('D', strtotime($date));
        $isWeekend = $dayOfWeek >= 6;
        
        $att = $attLookup[$date] ?? null;
        $leave = $leaveLookup[$date] ?? null;
        
        $nonWorkingLabel = attendance_non_working_label($date, $monthHolidayNames);
        if ($nonWorkingLabel !== null) {
            safe_fputcsv($output, [$date, $dayName, $nonWorkingLabel, '', '', '', '']);
            continue;
        }

        if ($date > date('Y-m-d')) {
            safe_fputcsv($output, [$date, $dayName, 'Upcoming', '', '', '', 'Date has not occurred yet']);
            continue;
        }
        
        if ($att) {
            $hours = ($att['check_in'] && $att['check_out']) ? calculate_hours_worked($att['check_in'], $att['check_out']) : '';
            safe_fputcsv($output, [
                $date, $dayName, ucfirst(str_replace('_', ' ', $att['status'])),
                $att['check_in'] ? date('H:i', strtotime($att['check_in'])) : '',
                $att['check_out'] ? date('H:i', strtotime($att['check_out'])) : '',
                $hours,
                $att['notes'] ?? ''
            ]);
        } elseif ($leave) {
            safe_fputcsv($output, [$date, $dayName, 'On Leave', '', '', '', $leave['leave_type_name']]);
        } else {
            safe_fputcsv($output, [$date, $dayName, 'Absent', '', '', '', 'No record']);
        }
    }
    
    fclose($output);
    exit;
}

function exportMonthlyPDF() {
    // Redirect to monthly view with print parameter
    $month = input_int('month', date('m'));
    $year = input_int('year', date('Y'));
    header('Location: ' . APP_URL . '/attendance/monthly.php?month=' . $month . '&year=' . $year . '&print=1');
    exit;
}
