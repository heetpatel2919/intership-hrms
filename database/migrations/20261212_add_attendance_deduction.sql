-- Run once on databases created before attendance-based payroll deductions.
ALTER TABLE `payroll`
    ADD COLUMN `attendance_deduction` DECIMAL(12,2) NOT NULL DEFAULT 0
    AFTER `other_deduction`;
