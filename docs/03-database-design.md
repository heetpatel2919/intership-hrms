# HRMS - Database Design Document

## Database Information
- **Database Name:** `hrms_db`
- **Engine:** InnoDB
- **Charset:** utf8mb4
- **Collation:** utf8mb4_unicode_ci

## Entity Relationship Diagram (Text Representation)

```
┌─────────────┐       ┌─────────────┐       ┌──────────────────┐
│  departments│       │ designations│       │   leave_types    │
├─────────────┤       ├─────────────┤       ├──────────────────┤
│ id (PK)     │◄──────│ department_id│      │ id (PK)          │
│ name        │       │ id (PK)     │       │ name             │
│ description │       │ name        │       │ description      │
│ created_at  │       │ description │       │ default_days     │
│ updated_at  │       │ created_at  │       │ is_active        │
└─────────────┘       │ updated_at  │       │ created_at       │
                      └──────┬──────┘       │ updated_at       │
                             │              └──────────────────┘
                             │
        ┌────────────────────┼────────────────────┐
        ▼                    ▼                    ▼
┌─────────────────┐ ┌─────────────────┐ ┌─────────────────┐
│   employees     │ │ salary_structures│ │ leave_balances  │
├─────────────────┤ ├─────────────────┤ ├─────────────────┤
│ id (PK)         │ │ id (PK)         │ │ id (PK)         │
│ employee_id(UQ) │ │ employee_id(FK) │ │ employee_id(FK) │
│ user_id(FK,UQ)  │ │ designation_id  │ │ leave_type_id   │
│ department_id   │ │ basic_salary    │ │ year            │
│ designation_id  │ │ hra             │ │ allocated_days  │
│ first_name      │ │ transport_allow │ │ used_days       │
│ last_name       │ │ medical_allow   │ │ carried_forward │
│ email (UQ)      │ │ other_allow     │ │ created_at      │
│ phone           │ │ pf_deduction    │ │ updated_at      │
│ address         │ │ tax_deduction   │ └─────────────────┘
│ date_of_birth   │ │ other_deduction │
│ gender          │ │ effective_from  │
│ date_of_joining │ │ created_at      │
│ status          │ │ updated_at      │
│ profile_photo   │ └─────────────────┘
│ created_at      │
│ updated_at      │
└────────┬────────┘
         │
    ┌────┴────┐
    ▼         ▼
┌─────────┐ ┌─────────────────┐
│attendance│ │leave_applications│
├─────────┤ ├─────────────────┤
│id (PK)  │ │ id (PK)         │
│employee_id│ │ employee_id   │
│date     │ │ leave_type_id   │
│check_in │ │ start_date      │
│check_out│ │ end_date        │
│status   │ │ total_days      │
│notes    │ │ reason          │
│created_at│ │ status          │
│updated_at│ │ approved_by     │
└─────────┘ │ approved_at     │
            │ reject_reason   │
            │ created_at      │
            │ updated_at      │
            └─────────────────┘

┌─────────────┐       ┌─────────────┐
│    users    │       │   payroll   │
├─────────┤       ├─────────────┤
│ id (PK)   │       │ id (PK)     │
│ username  │       │ employee_id │
│ email(UQ) │       │ month       │
│ password  │       │ year        │
│ role      │       │ basic_salary│
│ status    │       │ hra         │
│ last_login│       │ transport   │
│ created_at│       │ medical     │
│ updated_at│       │ other_allow │
└─────────┘       │ pf_deduction│
                  │ tax_deduction│
                  │ other_deduct│
                  │ gross_salary│
                  │ net_salary  │
                  │ status      │
                  │ generated_at│
                  │ paid_at     │
                  │ created_at  │
                  │ updated_at  │
                  └─────────────┘

┌─────────────────┐
│  activity_logs  │
├─────────────────┤
│ id (PK)         │
│ user_id (FK)    │
│ action          │
│ description     │
│ ip_address      │
│ user_agent      │
│ created_at      │
└─────────────────┘
```

---

## Table Schemas

### 1. users
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'hr') NOT NULL DEFAULT 'hr',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    last_login TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. departments
```sql
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 3. designations
```sql
CREATE TABLE designations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_department (department_id),
    UNIQUE KEY uk_dept_name (department_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 4. leave_types
```sql
CREATE TABLE leave_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    default_days INT NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 5. employees
```sql
CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NULL UNIQUE,
    department_id INT NOT NULL,
    designation_id INT NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    address TEXT,
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    date_of_joining DATE NOT NULL,
    status ENUM('active', 'inactive', 'on_leave', 'terminated') NOT NULL DEFAULT 'active',
    profile_photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (designation_id) REFERENCES designations(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_department (department_id),
    INDEX idx_designation (designation_id),
    INDEX idx_status (status),
    INDEX idx_employee_id (employee_id),
    INDEX idx_email (email),
    INDEX idx_joining_date (date_of_joining)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 6. attendance
```sql
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    check_in TIMESTAMP NULL DEFAULT NULL,
    check_out TIMESTAMP NULL DEFAULT NULL,
    status ENUM('present', 'absent', 'half_day', 'late', 'on_leave') NOT NULL DEFAULT 'absent',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY uk_emp_date (employee_id, attendance_date),
    INDEX idx_date (attendance_date),
    INDEX idx_status (status),
    INDEX idx_emp_status_date (employee_id, status, attendance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 7. leave_applications
```sql
CREATE TABLE leave_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    leave_type_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_days DECIMAL(4,1) NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    approved_by INT NULL,
    approved_at TIMESTAMP NULL DEFAULT NULL,
    reject_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (leave_type_id) REFERENCES leave_types(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_employee (employee_id),
    INDEX idx_status (status),
    INDEX idx_dates (start_date, end_date),
    INDEX idx_leave_type (leave_type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 8. leave_balances
```sql
CREATE TABLE leave_balances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    leave_type_id INT NOT NULL,
    year YEAR NOT NULL,
    allocated_days DECIMAL(4,1) NOT NULL DEFAULT 0,
    used_days DECIMAL(4,1) NOT NULL DEFAULT 0,
    carried_forward DECIMAL(4,1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (leave_type_id) REFERENCES leave_types(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    UNIQUE KEY uk_emp_type_year (employee_id, leave_type_id, year),
    INDEX idx_year (year),
    INDEX idx_employee (employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 9. salary_structures
```sql
CREATE TABLE salary_structures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    designation_id INT NULL,
    basic_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
    hra DECIMAL(12,2) NOT NULL DEFAULT 0,
    transport_allowance DECIMAL(12,2) NOT NULL DEFAULT 0,
    medical_allowance DECIMAL(12,2) NOT NULL DEFAULT 0,
    other_allowance DECIMAL(12,2) NOT NULL DEFAULT 0,
    pf_deduction DECIMAL(12,2) NOT NULL DEFAULT 0,
    tax_deduction DECIMAL(12,2) NOT NULL DEFAULT 0,
    other_deduction DECIMAL(12,2) NOT NULL DEFAULT 0,
    effective_from DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (designation_id) REFERENCES designations(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_employee (employee_id),
    INDEX idx_designation (designation_id),
    INDEX idx_effective (effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 10. payroll
```sql
CREATE TABLE payroll (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    month TINYINT NOT NULL,
    year YEAR NOT NULL,
    basic_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
    hra DECIMAL(12,2) NOT NULL DEFAULT 0,
    transport_allowance DECIMAL(12,2) NOT NULL DEFAULT 0,
    medical_allowance DECIMAL(12,2) NOT NULL DEFAULT 0,
    other_allowance DECIMAL(12,2) NOT NULL DEFAULT 0,
    pf_deduction DECIMAL(12,2) NOT NULL DEFAULT 0,
    tax_deduction DECIMAL(12,2) NOT NULL DEFAULT 0,
    other_deduction DECIMAL(12,2) NOT NULL DEFAULT 0,
    gross_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
    net_salary DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM('pending', 'paid', 'on_hold') NOT NULL DEFAULT 'pending',
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    paid_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY uk_emp_month_year (employee_id, month, year),
    INDEX idx_month_year (month, year),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 11. activity_logs
```sql
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## Reference Data (Seed Data)

### Default Leave Types
```sql
INSERT INTO leave_types (name, description, default_days, is_active) VALUES
('Casual Leave', 'Short-term leave for personal matters', 12, TRUE),
('Sick Leave', 'Medical leave for illness', 10, TRUE),
('Earned Leave', 'Accrued leave based on service', 18, TRUE),
('Maternity Leave', 'Leave for childbirth', 180, TRUE),
('Paternity Leave', 'Leave for new fathers', 15, TRUE),
('Compensatory Off', 'Leave for working on holidays', 0, TRUE);
```

### First Administrator
The database does not contain a default administrator credential. After importing the schema, open `setup.php` to create the first administrator with a unique password. The setup page redirects to login once any user exists.

### Sample Departments
```sql
INSERT INTO departments (name, description) VALUES
('Human Resources', 'Manages employee relations, recruitment, and policies'),
('Information Technology', 'Software development, infrastructure, and support'),
('Finance & Accounting', 'Financial planning, accounting, and compliance'),
('Sales & Marketing', 'Business development and customer acquisition'),
('Operations', 'Day-to-day business operations and logistics');
```

### Sample Designations
```sql
INSERT INTO designations (department_id, name, description) VALUES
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
```

---

## Index Strategy

| Table | Index | Purpose |
|-------|-------|---------|
| employees | idx_department | Filter by department |
| employees | idx_designation | Filter by designation |
| employees | idx_status | Filter active/inactive |
| employees | idx_employee_id | Quick lookup by employee ID |
| employees | idx_joining_date | Tenure reports |
| attendance | uk_emp_date | Prevent duplicate daily records |
| attendance | idx_date | Daily attendance reports |
| attendance | idx_emp_status_date | Employee attendance history |
| leave_applications | idx_employee | Employee leave history |
| leave_applications | idx_status | Pending approvals queue |
| leave_applications | idx_dates | Date range reports |
| leave_balances | uk_emp_type_year | One record per employee/type/year |
| salary_structures | idx_employee | Employee salary lookup |
| salary_structures | idx_effective | Historical salary tracking |
| payroll | uk_emp_month_year | One payroll per employee/month |
| payroll | idx_month_year | Monthly payroll batch |
| activity_logs | idx_user | User activity audit |
| activity_logs | idx_created | Time-based log queries |

---

## Calculated Fields (Not Stored)

| Field | Formula |
|-------|---------|
| Employee Full Name | CONCAT(first_name, ' ', last_name) |
| Employee Age | TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) |
| Tenure | TIMESTAMPDIFF(MONTH, date_of_joining, CURDATE()) |
| Attendance Rate | (Present + Half-Day) / Working Days * 100 |
| Leave Balance | allocated_days + carried_forward - used_days |
| Gross Salary | basic + hra + transport + medical + other_allowance |
| Total Deductions | pf + tax + other_deduction |
| Net Salary | gross_salary - total_deductions |

---

## Payroll Calculation Assumptions (Documented)

> **IMPORTANT:** These are configurable business rules, not statutory requirements. Actual statutory rates (PF, ESI, Professional Tax, TDS) vary by jurisdiction and must be configured per organization.

### Default Calculation Rules:
1. **Basic Salary:** 40-50% of CTC (configurable per employee)
2. **HRA:** 40% of Basic (metro) / 50% of Basic (non-metro) - configurable
3. **Transport Allowance:** Fixed amount or % of Basic
4. **Medical Allowance:** Fixed monthly amount
5. **Other Allowances:** Variable (special, food, etc.)
6. **PF Deduction:** 12% of Basic (employee contribution) - configurable
7. **Tax Deduction:** Based on income tax slabs - placeholder, requires tax engine
8. **Other Deductions:** Loan recovery, advances, etc.

### Monthly Payroll Process:
1. Get active employees with salary structures effective for the month
2. Calculate gross = basic + all allowances
3. Calculate deductions = pf + tax + other
4. Net = gross - deductions
5. Create payroll record with status 'pending'
6. On payment: update status to 'paid', set paid_at

### Leave Balance Calculation:
- **Annual Allocation:** Based on leave_type.default_days (pro-rated for joining date)
- **Carry Forward:** Max 50% of annual allocation (configurable)
- **Usage:** Deducted on approval, restored on rejection/cancellation
- **Half-day leaves:** Count as 0.5 days

---

## Database Setup Instructions (phpMyAdmin)

1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Import `database/hrms_all_in_one.sql`; it creates and selects `hrms_db`
3. This file includes fictional demo records; use it only for a fresh install and clean the demo records before using real company data
4. Verify the tables and foreign key constraints in Structure view
5. Create the first administrator at `http://localhost/hrms/setup.php`

---

## Migration Strategy (Future Changes)

For schema changes after initial deployment:
1. Create migration files in `database/migrations/`
2. Format: `YYYYMMDD_HHMMSS_description.sql`
3. Track applied migrations in a `migrations` table
4. Keep the fresh-install package `database/hrms_all_in_one.sql` synchronized with the current schema
