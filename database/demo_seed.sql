-- Optional demo data for local development only.
-- Import only into a fresh database after hrms_db.sql. Contains fictional employee and payroll rows.
USE `hrms_db`;
START TRANSACTION;

-- Sample Departments
INSERT INTO `departments` (`name`, `description`) VALUES
('Human Resources', 'Manages employee relations, recruitment, and policies'),
('Information Technology', 'Software development, infrastructure, and support'),
('Finance & Accounting', 'Financial planning, accounting, and compliance'),
('Sales & Marketing', 'Business development and customer acquisition'),
('Operations', 'Day-to-day business operations and logistics');

-- Sample Designations
INSERT INTO `designations` (`department_id`, `name`, `description`) VALUES
(1, 'HR Manager', 'Leads HR department'),
(1, 'HR Executive', 'Handles HR operations'),
(2, 'CTO', 'Chief Technology Officer'),
(2, 'Senior Developer', 'Leads development projects'),
(2, 'Junior Developer', 'Entry-level development role'),
(3, 'Finance Manager', 'Manages finance operations'),
(3, 'Accountant', 'Handles accounting tasks'),
(4, 'Sales Manager', 'Leads sales team'),
(4, 'Marketing Executive', 'Executes marketing campaigns'),
(5, 'Operations Manager', 'Oversees daily operations');

-- Insert Employees
INSERT INTO `employees` (`employee_id`, `user_id`, `department_id`, `designation_id`, `first_name`, `last_name`, `email`, `phone`, `address`, `date_of_birth`, `gender`, `date_of_joining`, `status`) VALUES
('EMP-2026-0001', NULL, 1, 1, 'John', 'Doe', 'john.doe@company.com', '9876543210', '123 Main St, City', '1985-05-15', 'male', '2020-01-15', 'active'),
('EMP-2026-0002', NULL, 2, 4, 'Jane', 'Smith', 'jane.smith@company.com', '9876543211', '456 Oak Ave, City', '1990-08-22', 'female', '2021-03-10', 'active'),
('EMP-2026-0003', NULL, 2, 5, 'Mike', 'Wilson', 'mike.wilson@company.com', '9876543212', '789 Pine Rd, City', '1992-11-30', 'male', '2022-06-01', 'active'),
('EMP-2026-0004', NULL, 3, 7, 'Sarah', 'Jones', 'sarah.jones@company.com', '9876543213', '321 Elm St, City', '1988-03-18', 'female', '2020-09-20', 'active'),
('EMP-2026-0005', NULL, 4, 9, 'David', 'Brown', 'david.brown@company.com', '9876543214', '654 Maple Dr, City', '1995-07-25', 'male', '2023-02-15', 'active');

-- Leave Balances for 2026
INSERT INTO `leave_balances` (`employee_id`, `leave_type_id`, `year`, `allocated_days`, `used_days`, `carried_forward`)
SELECT e.id, lt.id, 2026, lt.default_days, 0, 0
FROM `employees` e
CROSS JOIN `leave_types` lt
WHERE lt.is_active = TRUE;

-- Sample Salary Structures
INSERT INTO `salary_structures` (`employee_id`, `designation_id`, `basic_salary`, `hra`, `transport_allowance`, `medical_allowance`, `other_allowance`, `pf_deduction`, `tax_deduction`, `other_deduction`, `effective_from`)
VALUES
(1, 1, 50000.00, 20000.00, 3000.00, 2000.00, 5000.00, 6000.00, 5000.00, 0.00, '2024-01-01'),
(2, 4, 60000.00, 24000.00, 4000.00, 2500.00, 5000.00, 7200.00, 6000.00, 0.00, '2024-01-01'),
(3, 5, 35000.00, 14000.00, 2000.00, 1500.00, 3000.00, 4200.00, 2000.00, 0.00, '2024-01-01'),
(4, 7, 45000.00, 18000.00, 3000.00, 2000.00, 4000.00, 5400.00, 4000.00, 0.00, '2024-01-01'),
(5, 9, 40000.00, 16000.00, 2500.00, 1500.00, 3500.00, 4800.00, 3000.00, 0.00, '2024-01-01');

-- Sample Attendance (last 30 days)

INSERT INTO `attendance`
(`employee_id`, `attendance_date`, `check_in`, `check_out`, `status`)

SELECT
    e.id,
    x.attendance_date,
    x.check_in,
    CASE
        WHEN x.is_absent = 1 THEN NULL
        ELSE x.attendance_date + INTERVAL (18 * 60 + FLOOR(RAND() * 30)) MINUTE
    END AS check_out,
    CASE
        WHEN x.is_absent = 1 THEN 'absent'
        WHEN TIME(x.check_in) > '09:30:00' THEN 'late'
        ELSE 'present'
    END AS status

FROM `employees` e

CROSS JOIN (
    SELECT
        d.day,
        DATE_SUB(CURDATE(), INTERVAL d.day DAY) AS attendance_date,
        CASE
            WHEN DAYOFWEEK(DATE_SUB(CURDATE(), INTERVAL d.day DAY)) IN (1,7)
                 OR RAND() < 0.05
            THEN 1
            ELSE 0
        END AS is_absent,
        TIMESTAMP(
            DATE_SUB(CURDATE(), INTERVAL d.day DAY),
            '09:00:00'
        ) + INTERVAL FLOOR(RAND() * 30) MINUTE AS check_in

    FROM (
        SELECT 0 AS day UNION SELECT 1 UNION SELECT 2
        UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
        UNION SELECT 6 UNION SELECT 7 UNION SELECT 8
        UNION SELECT 9 UNION SELECT 10 UNION SELECT 11
        UNION SELECT 12 UNION SELECT 13 UNION SELECT 14
        UNION SELECT 15 UNION SELECT 16 UNION SELECT 17
        UNION SELECT 18 UNION SELECT 19 UNION SELECT 20
        UNION SELECT 21 UNION SELECT 22 UNION SELECT 23
        UNION SELECT 24 UNION SELECT 25 UNION SELECT 26
        UNION SELECT 27 UNION SELECT 28 UNION SELECT 29
    ) d
) x

WHERE e.status = 'active';

-- Update attendance status based on check-in time
UPDATE `attendance` 
SET `status` = CASE
    WHEN `check_in` IS NULL THEN 'absent'
    WHEN TIME(`check_in`) > '09:30:00' THEN 'late'
    ELSE 'present'
END
WHERE `status` = 'absent' AND `check_in` IS NOT NULL;

-- Sample Leave Applications
INSERT INTO `leave_applications` (`employee_id`, `leave_type_id`, `start_date`, `end_date`, `total_days`, `reason`, `status`, `approved_by`, `approved_at`)
VALUES
(1, 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), 2.0, 'Family function', 'pending', NULL, NULL),
(2, 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 9 DAY), 2.0, 'Fever and cold', 'approved', NULL, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(3, 3, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 15 DAY), 6.0, 'Vacation', 'approved', NULL, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(4, 1, DATE_ADD(CURDATE(), INTERVAL 15 DAY), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 1.0, 'Personal work', 'pending', NULL, NULL),
(5, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY), 2.0, 'Doctor appointment', 'rejected', NULL, DATE_SUB(NOW(), INTERVAL 3 DAY));

-- Keep seeded balances in sync with approved sample leave applications.
UPDATE `leave_balances` lb
JOIN (
    SELECT `employee_id`, `leave_type_id`, YEAR(`start_date`) AS `leave_year`, SUM(`total_days`) AS `approved_days`
    FROM `leave_applications`
    WHERE `status` = 'approved'
    GROUP BY `employee_id`, `leave_type_id`, YEAR(`start_date`)
) approved ON approved.employee_id = lb.employee_id
    AND approved.leave_type_id = lb.leave_type_id
    AND approved.leave_year = lb.year
SET lb.used_days = approved.approved_days;

-- Sample Payroll (current month)
INSERT INTO `payroll` (`employee_id`, `month`, `year`, `basic_salary`, `hra`, `transport_allowance`, `medical_allowance`, `other_allowance`, `pf_deduction`, `tax_deduction`, `other_deduction`, `gross_salary`, `net_salary`, `status`)
SELECT 
    e.id,
    MONTH(CURDATE()),
    YEAR(CURDATE()),
    ss.basic_salary,
    ss.hra,
    ss.transport_allowance,
    ss.medical_allowance,
    ss.other_allowance,
    ss.pf_deduction,
    ss.tax_deduction,
    ss.other_deduction,
    (ss.basic_salary + ss.hra + ss.transport_allowance + ss.medical_allowance + ss.other_allowance),
    (ss.basic_salary + ss.hra + ss.transport_allowance + ss.medical_allowance + ss.other_allowance - ss.pf_deduction - ss.tax_deduction - ss.other_deduction),
    CASE WHEN RAND() < 0.7 THEN 'paid' ELSE 'pending' END
FROM `employees` e
JOIN `salary_structures` ss ON e.id = ss.employee_id
WHERE e.status = 'active'
AND ss.effective_from <= CURDATE()
ORDER BY ss.effective_from DESC
LIMIT 5;

-- Sample Activity Logs
INSERT INTO `activity_logs` (`user_id`, `action`, `description`, `ip_address`, `user_agent`)
VALUES
(NULL, 'login', 'Sample login activity', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(NULL, 'employee_create', 'Created sample employee: EMP-2026-0001 (John Doe)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(NULL, 'department_create', 'Created sample department: Human Resources', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(NULL, 'designation_create', 'Created sample designation: HR Manager', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'),
(NULL, 'payroll_generate', 'Sample payroll generation for January 2025', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

COMMIT;
