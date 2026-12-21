# HRMS - Human Resource Management System

A professional Human Resource Management System built with Core PHP, MySQL, and Bootstrap 5.

## Features

- **Authentication**: Secure login/logout with role-based access (Admin/HR), CSRF protection, session management
- **Dashboard**: Real-time statistics, Chart.js charts (attendance trends, department distribution, leave status), recent activities, quick actions
- **Employee Management**: Complete CRUD with profiles, photo upload, search/filter/pagination, unique ID generation (EMP-YYYY-XXXX), department/designation assignment
- **Department Management**: Departments with employee counts, safe deletion protection, department-wise reports
- **Designation Management**: Job titles linked to departments, employee counts, safe deletion protection
- **Attendance Management**: 
  - AJAX-based check-in/check-out with real-time updates
  - Daily attendance view with filtering and inline actions
  - Monthly attendance summaries with statistics
  - Employee attendance history with leave integration
  - Late threshold configuration, grace periods
- **Leave Management**: 
  - Leave types with configurable default days
  - Leave application with date validation, policy-based working days and half-day support
  - HR/Admin approval workflow with balance validation and overlap checks
  - Leave balance tracking and approval-time deductions
- **Payroll Management**: 
  - Salary structures with earnings (Basic, HRA, Transport, Medical, Other) and deductions (PF, Tax, Other)
  - Monthly payroll generation for all employees
  - Printable salary slips with earnings/deductions breakdown
  - Payment status tracking (Pending/Paid/On Hold)
  - Tax summary reports
- **Reports**: 
  - Employee, Department, Attendance, Leave, Payroll reports
  - Custom report builder with flexible filters and column selection
  - Scheduled CSV report delivery through the PHP mail service
  - CSV export for all reports
  - Print-friendly layouts
- **Settings**: 
  - User management (Admin/HR roles, password reset, activation)
  - Profile management with photo upload
  - Persisted organization information
  - Session timeout, maintenance mode, password policy and upload limits
  - Persisted attendance and leave policy settings
  - Email notifications and test messages through the server's PHP mail service
  - Holiday records (national, religious, company)
  - Backup and restore tools
  - Activity logs with filtering

## Technology Stack

| Layer | Technology |
|-------|------------|
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5, Chart.js |
| Backend | Core PHP 8+, PDO, PHP Sessions |
| Database | MySQL/MariaDB |
| Server | WAMP Server (Apache + MySQL + PHP) |

## Requirements

- PHP 8.0 or higher for local development; production requires PHP 8.3.37 or newer
- MySQL 5.7+ / MariaDB 10.3+
- Apache 2.4+ (via WAMP/XAMPP)
- PDO MySQL extension enabled
- mod_rewrite enabled (optional)

## Installation

### 1. Clone/Download Project
Place the project in your WAMP/www directory:
```
C:\wamp64\www\hrms\
```

### 2. Create Database
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Import `database/hrms_all_in_one.sql` (it creates and selects `hrms_db`)

The all-in-one file includes the current schema, default leave types and holiday records. It contains no demo employees, attendance, leave applications or payroll records. Import it only into a fresh database.

Do not import this file over an existing HRMS database; it is a fresh-install package.

### Launch preparation

1. Confirm the holiday calendar and attendance rules with HR. Fresh installs include Gujarat state office dates for 2026 and 2027. Existing installations can review and import the 2027 dates under Settings > Holidays. The [Gujarat GAD notification](https://gujaratgr.in/wp-content/uploads/2026/11/Holiday-Notification-2027_compressed-1.pdf) covers state government offices. Confirm which dates your company observes.
2. Review salary structures, service increments, deductions and leave balances with payroll staff before generating a real payroll. The application treats missing attendance on completed working days as absence for deductions.
3. Deactivate departing employees to retain their history. Permanent deletion is available after downloading the employee archive and removes linked records.
4. Configure the hosting server's PHP mail service, then enter the sender and HR addresses under Settings > Email. Send a test message and confirm receipt before enabling notifications.
5. For scheduled CSV reports, run `tasks/run_scheduled_reports.php` with PHP CLI from the operating system scheduler every five minutes. Reports use the saved recipients and filters. Check scheduler output for failures. Existing PDF schedules require replacement with CSV schedules.
6. Run a pilot with HR and a few employees. Compare attendance, leave balances, payroll and employee dashboards against the expected results.

For local checks, run `php tasks/check_launch_readiness.php` from the project directory. It reads the current database and reports counts of blockers and warnings. The check identifies the bundled sample employee records and does not remove them.

To verify the fresh installation and payroll calculations in isolation, run `php tasks/verify_fresh_install.php --run` on a local development server. It creates a uniquely named temporary database, installs the SQL, runs sample calculations and report queries, then removes that database. This command requires permission to create and remove the temporary database. It does not change the configured HRMS database.

### 3. Configure Database Connection
Local WAMP development defaults to `localhost`, database `hrms_db`, and the WAMP `root` account. These defaults are for local development only. Production refuses the root account and an empty password.

### 4. Start WAMP Server
- Start Apache and MySQL services
- Ensure both are green in WAMP tray icon

### 5. Access Application
Open browser: http://localhost/hrms/

### 6. Create the Administrator Account
Open `http://localhost/hrms/setup.php` and create the first administrator. Use a unique password of at least 12 characters with upper and lower case letters, a number and a symbol. Setup closes automatically after the first user is created.

### Production Environment
Before a public deployment, configure these environment variables in the web-server process (do not commit secrets or put backups in the document root):

```text
HRMS_ENV=production
HRMS_APP_URL=https://hrms.example.com
HRMS_DB_HOST=127.0.0.1
HRMS_DB_NAME=hrms_db
HRMS_DB_USER=hrms_app
HRMS_DB_PASSWORD=<strong unique secret>
HRMS_BACKUP_DIR=<private path outside the web root>
HRMS_SETUP_TOKEN=<at least 32 random characters for first-admin setup>
```

Use a database account limited to the HRMS database, run a supported current PHP security release (production startup requires PHP 8.3.37 or newer), and configure Apache to allow the project `.htaccess` rules. The first administrator wizard also requires the one-time setup token in production. If TLS ends at a reverse proxy, set `HRMS_TRUSTED_TLS_PROXY=1` only when that trusted proxy enforces HTTPS. Backups default to the operating system temporary directory; production should set a private persistent backup path and protect it with host-level permissions.

### Automatic Database Backups

The Backup & Restore page stores the enabled flag, daily run time, and retention period. To run it automatically, configure the operating system scheduler to call `tasks/run_scheduled_backup.php` every five minutes. The script creates no more than one compressed full backup per day, at or shortly after the saved time, and removes HRMS backup files older than the selected retention period. Times use `Asia/Kolkata`.

On Windows Task Scheduler, create a task that runs daily and repeats every 5 minutes for 1 day. Set **Program/script** to the PHP CLI executable (for example `C:\\wamp64\\bin\\php\\php8.4.x\\php.exe`), **Add arguments** to `C:\\wamp64\\www\\hrms\\tasks\\run_scheduled_backup.php`, and **Start in** to `C:\\wamp64\\www\\hrms`. Run it under an account that can access the database and private backup directory. Ensure the task process receives the same `HRMS_*` production environment variables as Apache. Run the script manually once from the command line and verify a backup and restore before enabling it for production use.

## Project Structure

```
hrms/
├── assets/
│   ├── css/app.css          # Main stylesheet (design system, responsive)
│   ├── js/app.js            # Main JavaScript (sidebar, forms, tables, AJAX)
│   ├── js/attendance.js     # Attendance module JS
│   ├── js/leaves.js         # Leave management JS
│   ├── js/payroll.js        # Payroll module JS
│   ├── js/dashboard.js      # Dashboard charts JS
│   ├── js/employee-form.js  # Employee form validation & preview
│   ├── js/attendance-form.js # Attendance form auto-calculation
│   └── images/              # Image assets
├── config/
│   ├── config.php           # Main configuration (constants, session, CSRF)
│   └── database.php         # Database configuration (PDO)
├── includes/
│   ├── header.php           # Header template (sidebar, topbar, user menu)
│   ├── footer.php           # Footer template
│   ├── functions.php        # 100+ helper functions (DB, validation, formatting)
│   └── auth.php             # Authentication functions (login, logout, RBAC)
├── admin/                   # Admin-only pages (future expansion)
├── employees/               # Employee management (CRUD, view, profile photo)
├── departments/             # Department management (CRUD, employee counts)
├── designations/            # Designation management (CRUD, dept linking)
├── attendance/              # Attendance management
│   ├── api/                 # AJAX endpoints (checkin, checkout)
│   ├── daily.php            # Daily attendance view
│   ├── monthly.php          # Monthly summary report
│   ├── employee.php         # Employee attendance history
│   └── export.php           # CSV export
├── leaves/                  # Leave management
│   ├── applications.php     # Leave applications list
│   ├── apply.php            # Apply for leave
│   ├── approve.php          # Approve/reject workflow
│   ├── balances.php         # Leave balances
│   ├── balance-edit.php     # Edit leave balances
│   ├── balance-init.php     # Initialize balances
│   ├── types.php            # Leave types management
│   ├── view.php             # View application details
│   └── export.php           # CSV export
├── payroll/                 # Payroll management
│   ├── structure.php        # Salary structures list
│   ├── structure-add.php    # Add salary structure
│   ├── structure-edit.php   # Edit salary structure
│   ├── structure-view.php   # View structure details
│   ├── generate.php         # Monthly payroll generation
│   ├── view.php             # View payroll record
│   ├── slip.php             # Printable salary slip
│   ├── payment.php          # Mark paid/pending
│   └── export.php           # CSV/Excel export
├── reports/                 # Reports module
│   ├── employees.php        # Employee directory/detailed/contact
│   ├── departments.php      # Dept summary/employees/budget
│   ├── attendance.php       # Daily/monthly/employee/late reports
│   ├── leaves.php           # Applications/balances/trends/pending
│   ├── payroll.php          # Monthly/salary slips/payments/tax
│   ├── custom.php           # Custom report builder
│   ├── scheduled.php        # Scheduled reports
│   └── export.php           # Unified export handler
├── settings/                # System settings
│   ├── users.php            # User management (CRUD, roles, passwords)
│   ├── profile.php          # My profile with photo upload
│   ├── change-password.php  # Change password
│   ├── activity-logs.php    # Activity logs with filters
│   ├── organization.php     # Company info, legal, working hours
│   ├── branding.php         # Logo, favicon, themes, login page, emails
│   ├── system.php           # General, uploads, security, display
│   ├── email.php            # SMTP, notifications, test email
│   ├── backup.php           # Backup/restore with scheduling
│   ├── attendance.php       # Attendance rules, weekends, GPS
│   ├── holidays.php         # Holiday management
│   └── leave.php            # Leave policies, workflows, encashment
├── database/
│   └── hrms_all_in_one.sql  # Current schema and reference data; fresh installs
├── uploads/
│   ├── profiles/            # Employee profile photos
│   └── documents/           # Document uploads
├── logs/                    # PHP error logs
├── docs/                    # Documentation (requirements, plan, DB design)
├── index.php                # Entry point (redirects to setup, login or dashboard)
├── setup.php                # One-time first administrator setup
├── login.php                # Professional login page
├── logout.php               # Secure logout handler
├── dashboard.php            # Main dashboard with charts
└── README.md                # This file
```

## Default Leave Types

| Leave Type | Default Days |
|------------|--------------|
| Casual Leave | 12 |
| Sick Leave | 10 |
| Earned Leave | 18 |
| Maternity Leave | 180 |
| Paternity Leave | 15 |
| Compensatory Off | 0 |

## Employee ID Format

Employees are assigned unique IDs in format: `EMP-YYYY-XXXX`
- Example: `EMP-2026-0001`

## Payroll Calculation

**Gross Salary** = Basic + HRA + Transport + Medical + Other Allowances + service increment

**Net Salary** = Gross - (PF + Tax + Other Deductions + attendance deduction), with a minimum of zero.

> **Note**: Calculation rules are configurable in salary structures. Statutory rates (PF, ESI, Professional Tax, TDS) vary by jurisdiction and must be configured per organization.

## Security Features

- PDO Prepared Statements (SQL Injection prevention)
- Password Hashing (bcrypt via `password_hash()`)
- CSRF Protection on all state-changing forms
- Session Security (HttpOnly, SameSite, and Secure on HTTPS production deployments)
- Failed-login throttling and one-way attempt logging
- HTTPS enforcement in production and private backup storage
- CSV formula neutralization and response security headers
- Role-Based Access Control
- Input Validation & Output Escaping
- File Upload Validation

## Development

### Coding Standards
- PSR-12 coding style
- Modular, reusable PHP code
- Separation of concerns
- Consistent naming conventions

### Adding New Modules
1. Create directory under `hrms/` (e.g., `hrms/newmodule/`)
2. Create `index.php`, `add.php`, `edit.php`, `view.php`, `delete.php`
3. Follow existing patterns for CRUD operations
4. Add navigation to `includes/header.php`
5. Update documentation

## Testing

Run through all modules:
1. Login as Admin and HR
2. Test all CRUD operations
3. Test search/filter/pagination
4. Test validation (empty, duplicate, invalid)
5. Test permissions (Admin vs HR)
6. Test responsive design
7. Test print/export functionality

## Database Design

The database follows 3NF normalization with 11 core tables:

| Table | Purpose | Key Relationships |
|-------|---------|-------------------|
| `users` | Authentication & roles | 1:1 with employees (optional) |
| `departments` | Organizational units | 1:N with employees, designations |
| `designations` | Job titles | N:1 with departments, 1:N with employees |
| `employees` | Core employee data | N:1 with users, departments, designations |
| `attendance` | Daily check-in/out | N:1 with employees |
| `leave_types` | Leave categories | 1:N with leave_applications, leave_balances |
| `leave_applications` | Leave requests | N:1 with employees, leave_types, users (approver) |
| `leave_balances` | Leave quotas per year | N:1 with employees, leave_types |
| `salary_structures` | Compensation components | N:1 with employees, designations |
| `payroll` | Monthly payroll records | N:1 with employees |
| `activity_logs` | Audit trail | N:1 with users |
| `scheduled_reports` | Automated reports | N:1 with users |

**Key Features:**
- UUID-style employee IDs: `EMP-YYYY-XXXX`
- Soft deletes for employees (status = inactive)
- Unique constraints prevent duplicate attendance per day
- Leave balances auto-initialized per employee per year
- Payroll calculations stored for audit trail
- Foreign keys with appropriate CASCADE/RESTRICT rules

## Key Implementation Details

### Security
- **Password Hashing**: bcrypt via `password_hash()` / `password_verify()`
- **CSRF Protection**: Token on all state-changing forms
- **SQL Injection Prevention**: PDO prepared statements exclusively
- **XSS Prevention**: `htmlspecialchars()` on all output
- **Session Security**: HttpOnly, Secure, SameSite=Strict cookies
- **Role-Based Access**: Middleware functions (`require_admin()`, `require_hr()`)

### AJAX & Real-time
- Attendance check-in/out via Fetch API
- Leave approval/rejection via AJAX
- Report filtering without page reload
- Toast notifications for user feedback

### Export & Print
- CSV export with proper UTF-8 BOM
- Print-optimized CSS for salary slips and reports
- UTF-8 encoding for international character support

### Code Quality
- **100+ reusable helper functions** in `includes/functions.php`
- **Consistent naming**: snake_case (DB), camelCase (JS), PascalCase (PHP classes)
- **Separation of concerns**: Config, includes, modules, assets
- **No external PHP dependencies** - pure Core PHP
- **Bootstrap 5** via CDN for UI components
- **Chart.js** via CDN for dashboard analytics

## License

This project is developed for internship/educational purposes.

## Support

For issues or questions, refer to the documentation in `docs/` or check the code comments.
