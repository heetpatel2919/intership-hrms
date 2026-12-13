-- HRMS all-in-one fresh installation
-- Import this file into MySQL/phpMyAdmin to create the hrms_db database, current schema,
-- official holiday and leave-type records, and fictional demo data.
-- Use only for a fresh installation. Existing databases should use the application migrations.
-- The current schema already includes the changes from the older migration files:
-- profile names, attendance payroll deductions, app_settings/holidays, and employee-scoped holidays.
-- Demo users and employees are fictional; create the first administrator through the setup page.
-- HRMS Database Schema
-- Human Resource Management System
-- Generated: 2026-12-11

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+05:30";

-- Create database
CREATE DATABASE IF NOT EXISTS `hrms_db`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `hrms_db`;

-- ========================================
-- Table: users
-- ========================================
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `first_name` VARCHAR(100) NULL DEFAULT NULL,
    `last_name` VARCHAR(100) NULL DEFAULT NULL,
    `phone` VARCHAR(20) NULL DEFAULT NULL,
    `address` TEXT NULL,
    `profile_photo` VARCHAR(255) NULL DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'hr', 'employee') NOT NULL DEFAULT 'hr',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
    `last_login` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_role` (`role`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: departments
-- ========================================
CREATE TABLE `departments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: designations
-- ========================================
CREATE TABLE `designations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `department_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_department` (`department_id`),
    UNIQUE KEY `uk_dept_name` (`department_id`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: leave_types
-- ========================================
CREATE TABLE `leave_types` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `description` TEXT,
    `default_days` INT NOT NULL DEFAULT 0,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: employees
-- ========================================
CREATE TABLE `employees` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employee_id` VARCHAR(20) NOT NULL UNIQUE,
    `user_id` INT NULL UNIQUE,
    `employee_user_id` INT NULL UNIQUE,
    `department_id` INT NOT NULL,
    `designation_id` INT NOT NULL,
    `first_name` VARCHAR(50) NOT NULL,
    `last_name` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(20),
    `address` TEXT,
    `date_of_birth` DATE,
    `gender` ENUM('male', 'female', 'other'),
    `date_of_joining` DATE NOT NULL,
    `status` ENUM('active', 'inactive', 'on_leave', 'terminated') NOT NULL DEFAULT 'active',
    `profile_photo` VARCHAR(255),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_employee_login_user` FOREIGN KEY (`employee_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`designation_id`) REFERENCES `designations`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_department` (`department_id`),
    INDEX `idx_designation` (`designation_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_employee_id` (`employee_id`),
    INDEX `idx_email` (`email`),
    INDEX `idx_joining_date` (`date_of_joining`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: attendance
-- ========================================
CREATE TABLE `attendance` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employee_id` INT NOT NULL,
    `attendance_date` DATE NOT NULL,
    `check_in` TIMESTAMP NULL DEFAULT NULL,
    `check_out` TIMESTAMP NULL DEFAULT NULL,
    `status` ENUM('present', 'absent', 'half_day', 'late', 'on_leave') NOT NULL DEFAULT 'absent',
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY `uk_emp_date` (`employee_id`, `attendance_date`),
    INDEX `idx_date` (`attendance_date`),
    INDEX `idx_status` (`status`),
    INDEX `idx_emp_status_date` (`employee_id`, `status`, `attendance_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: leave_applications
-- ========================================
CREATE TABLE `leave_applications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employee_id` INT NOT NULL,
    `leave_type_id` INT NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `total_days` DECIMAL(4,1) NOT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    `approved_by` INT NULL,
    `approved_at` TIMESTAMP NULL DEFAULT NULL,
    `reject_reason` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_employee` (`employee_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_dates` (`start_date`, `end_date`),
    INDEX `idx_leave_type` (`leave_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: leave_balances
-- ========================================
CREATE TABLE `leave_balances` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employee_id` INT NOT NULL,
    `leave_type_id` INT NOT NULL,
    `year` YEAR NOT NULL,
    `allocated_days` DECIMAL(4,1) NOT NULL DEFAULT 0,
    `used_days` DECIMAL(4,1) NOT NULL DEFAULT 0,
    `carried_forward` DECIMAL(4,1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    UNIQUE KEY `uk_emp_type_year` (`employee_id`, `leave_type_id`, `year`),
    INDEX `idx_year` (`year`),
    INDEX `idx_employee` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: salary_structures
-- ========================================
CREATE TABLE `salary_structures` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employee_id` INT NOT NULL,
    `designation_id` INT NULL,
    `basic_salary` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `hra` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `transport_allowance` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `medical_allowance` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `other_allowance` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `pf_deduction` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `tax_deduction` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `other_deduction` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `effective_from` DATE NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`designation_id`) REFERENCES `designations`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_employee` (`employee_id`),
    INDEX `idx_designation` (`designation_id`),
    INDEX `idx_effective` (`effective_from`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: payroll
-- ========================================
CREATE TABLE `payroll` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employee_id` INT NOT NULL,
    `month` TINYINT NOT NULL,
    `year` YEAR NOT NULL,
    `basic_salary` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `hra` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `transport_allowance` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `medical_allowance` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `other_allowance` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `increment_amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `pf_deduction` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `tax_deduction` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `other_deduction` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `attendance_deduction` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `gross_salary` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `net_salary` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `status` ENUM('pending', 'paid', 'on_hold') NOT NULL DEFAULT 'pending',
    `generated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `paid_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY `uk_emp_month_year` (`employee_id`, `month`, `year`),
    INDEX `idx_month_year` (`month`, `year`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: scheduled_reports
-- ========================================
CREATE TABLE `scheduled_reports` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `report_type` VARCHAR(50) NOT NULL,
    `schedule` ENUM('daily', 'weekly', 'monthly') NOT NULL,
    `day_of_week` TINYINT NULL,
    `day_of_month` TINYINT NULL,
    `time` TIME NOT NULL,
    `recipients` TEXT NOT NULL,
    `format` ENUM('csv', 'pdf') NOT NULL DEFAULT 'csv',
    `parameters` JSON,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `last_run` TIMESTAMP NULL DEFAULT NULL,
    `next_run` TIMESTAMP NULL DEFAULT NULL,
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_schedule` (`schedule`, `is_active`),
    INDEX `idx_next_run` (`next_run`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: activity_logs
-- ========================================
CREATE TABLE `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `action` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `ip_address` VARCHAR(45),
    `user_agent` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: app_settings
-- ========================================
CREATE TABLE `app_settings` (
    `setting_key` VARCHAR(100) NOT NULL PRIMARY KEY,
    `setting_value` LONGTEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: holidays
-- ========================================
CREATE TABLE `holidays` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `employee_id` INT NULL,
    `name` VARCHAR(100) NOT NULL,
    `holiday_date` DATE NOT NULL,
    `holiday_type` ENUM('national', 'official', 'religious', 'company') NOT NULL DEFAULT 'company',
    `is_recurring` BOOLEAN NOT NULL DEFAULT FALSE,
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_holiday_name_date_scope` (`name`, `holiday_date`, `employee_id`),
    INDEX `idx_holiday_date` (`holiday_date`),
    INDEX `idx_holiday_employee_date` (`employee_id`, `holiday_date`),
    CONSTRAINT `fk_holidays_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- HR-approved weekend/optional-holiday dates that count as working days.
-- National holidays are blocked by application rules and cannot be overridden.
CREATE TABLE `attendance_working_day_overrides` (
    `work_date` DATE PRIMARY KEY,
    `created_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Seed Data
-- ========================================

-- Fixed Indian national holidays; recurring entries are visible in Settings > Holidays.
INSERT IGNORE INTO `holidays` (`name`, `holiday_date`, `holiday_type`, `is_recurring`, `description`) VALUES
('Republic Day', '2026-01-26', 'national', TRUE, 'India national holiday'),
('Independence Day', '2026-08-15', 'national', TRUE, 'India national holiday'),
('Gandhi Jayanti', '2026-10-02', 'national', TRUE, 'India national holiday');

-- Gujarat Government Gazette, Notification GS/22/2025/JSR/2025/509/GH, Part I (2026).
-- These are dated state public holidays, not annual recurring dates.
INSERT IGNORE INTO `holidays` (`name`, `holiday_date`, `holiday_type`, `is_recurring`, `description`) VALUES
('Makar Sankranti', '2026-01-14', 'official', FALSE, 'Gujarat public holiday 2026'),
('Holi 2nd Day - Dhuleti', '2026-03-04', 'official', FALSE, 'Gujarat public holiday 2026'),
('Chetichand', '2026-03-19', 'official', FALSE, 'Gujarat public holiday 2026'),
('Ramjan-Eid (Eid-Ul-Fitra)', '2026-03-21', 'official', FALSE, 'Gujarat public holiday 2026'),
('Shree Ram Navmi', '2026-03-26', 'official', FALSE, 'Gujarat public holiday 2026'),
('Mahavir Janma Kalyanak', '2026-03-31', 'official', FALSE, 'Gujarat public holiday 2026'),
('Good Friday', '2026-04-03', 'official', FALSE, 'Gujarat public holiday 2026'),
('Dr. Baba Saheb Ambedkar Birthday', '2026-04-14', 'official', FALSE, 'Gujarat public holiday 2026'),
('Eid-Ul-Adha (Bakri-Eid)', '2026-05-27', 'official', FALSE, 'Gujarat public holiday 2026'),
('Muharram (Ashoora)', '2026-06-26', 'official', FALSE, 'Gujarat public holiday 2026'),
('Eid-e-Meeladunnabi (Bara Vafat)', '2026-08-26', 'official', FALSE, 'Gujarat public holiday 2026'),
('Raksha Bandhan', '2026-08-28', 'official', FALSE, 'Gujarat public holiday 2026'),
('Janmashtami (Shravan Vad-8)', '2026-09-04', 'official', FALSE, 'Gujarat public holiday 2026'),
('Samvatsari (Chaturthi Paksha)', '2026-09-15', 'official', FALSE, 'Gujarat public holiday 2026'),
('Dusshera (Vijaya Dashmi)', '2026-10-20', 'official', FALSE, 'Gujarat public holiday 2026'),
('Sardar Vallabhbhai Patel Birthday', '2026-10-31', 'official', FALSE, 'Gujarat public holiday 2026'),
('Vikram Samvant New Year Day', '2026-11-10', 'official', FALSE, 'Gujarat public holiday 2026'),
('Bhai Bij', '2026-11-11', 'official', FALSE, 'Gujarat public holiday 2026'),
('Guru Nanak Birthday', '2026-11-24', 'official', FALSE, 'Gujarat public holiday 2026'),
('Christmas', '2026-12-25', 'official', FALSE, 'Gujarat public holiday 2026');

-- Default Leave Types
INSERT INTO `leave_types` (`name`, `description`, `default_days`, `is_active`) VALUES
('Casual Leave', 'Short-term leave for personal matters', 12, TRUE),
('Sick Leave', 'Medical leave for illness', 10, TRUE),
('Earned Leave', 'Accrued leave based on service', 18, TRUE),
('Maternity Leave', 'Leave for childbirth', 180, TRUE),
('Paternity Leave', 'Leave for new fathers', 15, TRUE),
('Compensatory Off', 'Leave for working on holidays', 0, TRUE);

-- Create the first administrator through the one-time setup page.

COMMIT;

-- ========================================
-- Verification Queries
-- ========================================

-- Verify tables
-- SHOW TABLES;

-- Verify row counts
-- SELECT 'users' as table_name, COUNT(*) as count FROM users
-- UNION ALL SELECT 'departments', COUNT(*) FROM departments
-- UNION ALL SELECT 'designations', COUNT(*) FROM designations
-- UNION ALL SELECT 'leave_types', COUNT(*) FROM leave_types
-- UNION ALL SELECT 'employees', COUNT(*) FROM employees
-- UNION ALL SELECT 'attendance', COUNT(*) FROM attendance
-- UNION ALL SELECT 'leave_applications', COUNT(*) FROM leave_applications
-- UNION ALL SELECT 'leave_balances', COUNT(*) FROM leave_balances
-- UNION ALL SELECT 'salary_structures', COUNT(*) FROM salary_structures
-- UNION ALL SELECT 'payroll', COUNT(*) FROM payroll
-- UNION ALL SELECT 'activity_logs', COUNT(*) FROM activity_logs;

-- Test login
-- SELECT * FROM users WHERE username = 'admin';


-- ========================================
-- Optional local demo seed (included for a ready-to-preview install)
-- ========================================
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
