# HRMS - Project Requirements Document

## Project Overview
**Project Name:** Human Resource Management System (HRMS)  
**Duration:** 30 Working Days (Mon-Fri)  
**Joining Date:** 10 December 2026  
**Target Completion:** ~21 January 2027 (accounting for weekends)

## Technology Stack
| Layer | Technology |
|-------|------------|
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5, AJAX/Fetch API |
| Backend | Core PHP, PHP Sessions, PDO |
| Database | MySQL/MariaDB, phpMyAdmin |
| Server | WAMP Server (Apache + MySQL + PHP) |
| IDE | VS Code |
| Version Control | Git + GitHub |
| OS | Windows 11 |

## User Roles
| Role | Description | Permissions |
|------|-------------|-------------|
| **Admin** | System administrator | Full access to all modules, user management, system settings |
| **HR** | Human Resources staff | Employee management, attendance, leave, payroll, reports (no system settings) |

## Module Specifications

### Module 1: Authentication
- Admin login/logout
- HR login/logout
- Secure password hashing (password_hash/password_verify)
- Session management with timeout
- Role-based access control (RBAC)
- Protect all private pages
- Prevent unauthorized access
- CSRF protection on forms

### Module 2: Dashboard
- Statistics cards: Total employees, Active employees, Department count, Today's attendance, Pending leave requests, Monthly payroll summary
- Charts: Attendance trends, Leave status, Department distribution
- Recent activities feed
- Quick action buttons

### Module 3: Employee Management
- CRUD operations for employees
- Unique employee ID generation (format: EMP-YYYY-XXXX)
- Employee profile with tabs: Personal, Contact, Employment
- Department & designation assignment
- Search and filter (by name, department, designation, status)
- Employee status: Active, Inactive, On Leave, Terminated
- Profile photo upload (optional)

### Module 4: Department Management
- CRUD operations for departments
- Department list with employee count
- Soft delete (prevent if employees exist)
- Department-wise employee report

### Module 5: Designation Management
- CRUD operations for designations
- Link designation to department
- Soft delete (prevent if employees exist)

### Module 6: Attendance Management
- Check-in / Check-out functionality
- Daily attendance records
- Status types: Present, Absent, Half-Day, Late, On Leave
- Attendance history with date range filter
- Monthly attendance report per employee
- Late threshold configuration (e.g., after 9:15 AM)

### Module 7: Leave Management
- Leave types: Casual, Sick, Earned (configurable)
- Leave application with date range and reason
- Approve/Reject workflow
- Leave balance tracking per employee per type
- Leave history with status
- Carry-forward logic (optional)

### Module 8: Payroll Management
- Salary structure per employee/designation
- Components: Basic, Allowances (HRA, Transport, Medical), Deductions (PF, Tax, Other)
- Gross = Basic + Allowances
- Net = Gross - Deductions
- Monthly payroll generation
- Payment status: Pending, Paid, On Hold
- Salary slip generation (printable)
- Configurable calculation rules (documented assumptions)

### Module 9: Reports
- Employee report (filterable, exportable)
- Department report
- Attendance report (daily/monthly)
- Leave report
- Payroll report
- Date-wise filters
- Print-friendly layouts
- CSV export

### Module 10: Admin & Settings
- Manage admin users
- Manage HR users
- Update own profile
- Change password
- Organization information (name, address, logo)
- System settings (late threshold, working hours, leave policies)

## Database Requirements
- Database name: `hrms_db`
- Tables: users, employees, departments, designations, attendance, leave_types, leave_applications, leave_balances, salary_structures, payroll, activity_logs
- Proper normalization (3NF)
- Primary keys, Foreign keys, Unique constraints
- Indexes on frequently queried columns
- created_at, updated_at timestamps
- PDO prepared statements only
- No plain-text passwords

## Security Requirements
- PDO prepared statements for all queries
- password_hash() / password_verify()
- Session security (httponly, secure, samesite)
- Role-based authorization checks on every request
- CSRF tokens on all state-changing forms
- Server-side validation (never trust client-side)
- Output escaping with htmlspecialchars()
- File upload validation (type, size, extension)
- Safe error handling (no stack traces to user)
- SQL injection and XSS protection
- Secure logout (session destroy, regenerate ID)

## UI/UX Requirements
- Clean enterprise dashboard design
- Professional sidebar navigation (collapsible)
- Top navigation bar with user menu
- Responsive layout (mobile-first)
- Consistent typography (Inter or system fonts)
- Professional color palette (primary: #2563eb, secondary: #64748b)
- Cards for statistics, tables for data
- Search/filter on all listing pages
- Form validation (client + server)
- Confirmation dialogs for delete actions
- Toast notifications for feedback
- Loading states and empty states
- No excessive gradients, animations, or decorative elements

## Coding Standards
- Modular, reusable PHP code
- Separation of concerns (config, includes, modules)
- Consistent naming: snake_case for DB, camelCase for JS, PascalCase for PHP classes
- Comments for complex logic
- No duplicate code/files
- Test before claiming completion
- Update documentation after major changes