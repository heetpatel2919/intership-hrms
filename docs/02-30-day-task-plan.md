# HRMS - 30 Working Day Task Plan

**Start Date:** 10 December 2026 (Thursday)  
**Working Days:** Mon-Fri  
**Holidays:** Sat-Sun

## Calendar Overview

| Week | Dates | Working Days | Focus |
|------|-------|--------------|-------|
| 1 | Dec 10-11, Dec 14-16 | 5 | Phase 1-2: Planning, Environment, Architecture |
| 2 | Dec 17-18, Dec 21-23 | 5 | Phase 3: Database Development |
| 3 | Dec 24-25*, Dec 28-30 | 4* | Phase 4: Frontend Development |
| 4 | Dec 31, Jan 4-6 | 4* | Phase 5: Backend Development (Auth, Employee, Dept, Designation) |
| 5 | Jan 7-10 | 4 | Phase 5 cont. + Phase 6: Attendance & Leave |
| 6 | Jan 11-14 | 4 | Phase 6 cont. + Phase 7: Payroll & Reports |
| 7 | Jan 15-17, Jan 19-20 | 5 | Phase 7 cont. + Phase 8: Integration & Testing |
| 8 | Jan 21-23 | 3 | Phase 8 cont. + Phase 9: Documentation & Delivery |

*Note: Dec 25 (Christmas) and Jan 1 (New Year) may be holidays - buffer days included*

---

## Day-by-Day Breakdown

### WEEK 1: Planning & Environment Setup (Days 1-5)

#### Day 1 - Thu Dec 10: Project Kickoff & Requirements
- [ ] Review project requirements document
- [ ] Define user roles and permissions matrix
- [ ] Create module specifications
- [ ] Define acceptance criteria for each module
- [ ] Set up Git repository
- [ ] Create project folder structure

#### Day 2 - Fri Dec 11: Environment Verification
- [ ] Verify WAMP installation (Apache, MySQL, PHP versions)
- [ ] Configure phpMyAdmin access
- [ ] Create project directory in www root
- [ ] Test Apache virtual host (optional)
- [ ] Create database connection config template
- [ ] Document environment setup

#### Day 3 - Mon Dec 14: Database Design
- [ ] Design ER diagram
- [ ] Define all table schemas with columns, types, constraints
- [ ] Define relationships and foreign keys
- [ ] Plan indexes for performance
- [ ] Document database design decisions
- [ ] Create database.sql structure

#### Day 4 - Tue Dec 15: Database Implementation
- [ ] Create hrms_db database
- [ ] Execute table creation scripts
- [ ] Add foreign key constraints
- [ ] Add indexes
- [ ] Insert reference data (leave_types, default admin)
- [ ] Test database connectivity with PDO

#### Day 5 - Wed Dec 16: Sample Data & Architecture
- [ ] Insert sample development data
- [ ] Create database relationship documentation
- [ ] Finalize folder structure
- [ ] Create config/database.php with PDO connection
- [ ] Create includes/functions.php with helpers
- [ ] Set up autoloader (if needed) or include strategy

---

### WEEK 2: Frontend Foundation (Days 6-10)

#### Day 6 - Thu Dec 17: Login & Layout Foundation
- [ ] Create login.php with professional design
- [ ] Implement login backend (auth.php)
- [ ] Create dashboard layout (header, sidebar, footer)
- [ ] Build responsive sidebar with navigation
- [ ] Create top navbar with user dropdown
- [ ] Implement session-based auth protection

#### Day 7 - Fri Dec 18: Dashboard UI
- [ ] Build dashboard statistics cards
- [ ] Create chart placeholders (Chart.js integration)
- [ ] Build recent activities feed
- [ ] Create quick action buttons
- [ ] Ensure responsive behavior

#### Day 8 - Mon Dec 21: Reusable Components
- [ ] Create reusable table component (sortable, searchable, paginated)
- [ ] Create reusable form components (input, select, date, textarea)
- [ ] Build modal system for confirmations
- [ ] Create toast notification system
- [ ] Build loading/empty states

#### Day 9 - Tue Dec 22: Employee Management UI
- [ ] Employee listing page with search/filter
- [ ] Add employee modal/form
- [ ] Employee profile view (tabs: Personal, Contact, Employment)
- [ ] Edit employee form
- [ ] Delete/deactivate confirmation

#### Day 10 - Wed Dec 23: Department & Designation UI
- [ ] Department listing with employee count
- [ ] Add/Edit department modal
- [ ] Designation listing linked to department
- [ ] Add/Edit designation modal
- [ ] Department-wise employee report view

---

### WEEK 3: Backend Core Modules (Days 11-15)

#### Day 11 - Thu Dec 24: Authentication Backend
- [ ] Complete login/logout logic
- [ ] Implement password hashing/verification
- [ ] Session management (timeout, regeneration)
- [ ] Role-based middleware/guards
- [ ] CSRF token generation/validation
- [ ] Secure password change functionality

#### Day 12 - Mon Dec 28: Employee CRUD Backend
- [ ] Employee create (with unique ID generation)
- [ ] Employee read (list with pagination, single view)
- [ ] Employee update
- [ ] Employee delete/soft delete
- [ ] Search and filter backend
- [ ] Server-side validation

#### Day 13 - Tue Dec 29: Department & Designation CRUD
- [ ] Department CRUD operations
- [ ] Designation CRUD operations
- [ ] Department-employee relationship handling
- [ ] Designation-department linking
- [ ] Soft delete protection

#### Day 14 - Wed Dec 30: Dashboard Data APIs
- [ ] Statistics API endpoints
- [ ] Chart data endpoints
- [ ] Recent activities API
- [ ] Attendance today calculation
- [ ] Pending leaves count

#### Day 15 - Thu Dec 31: Integration Testing (Week 3)
- [ ] Connect frontend to backend for all modules so far
- [ ] Test auth flows
- [ ] Test employee CRUD end-to-end
- [ ] Test department/designation CRUD
- [ ] Fix bugs and validation issues

---

### WEEK 4: Attendance & Leave (Days 16-20)

#### Day 16 - Mon Jan 4: Attendance Backend
- [ ] Check-in/Check-out logic
- [ ] Daily attendance recording
- [ ] Status calculation (Present, Late, Half-day, Absent)
- [ ] Late threshold configuration
- [ ] Attendance history with filters

#### Day 17 - Tue Jan 5: Attendance Frontend
- [ ] Employee check-in/out interface
- [ ] Admin/HR attendance management view
- [ ] Daily attendance report
- [ ] Monthly attendance report per employee
- [ ] Date range filtering

#### Day 18 - Wed Jan 6: Leave Types & Balance
- [ ] Leave types management (CRUD)
- [ ] Leave balance initialization for employees
- [ ] Leave balance calculation logic
- [ ] Carry-forward logic (if applicable)

#### Day 19 - Thu Jan 7: Leave Application Flow
- [ ] Leave application form (employee)
- [ ] Leave application listing (HR/Admin)
- [ ] Approve/Reject workflow
- [ ] Leave balance deduction on approval
- [ ] Notifications (toast/email placeholder)

#### Day 20 - Fri Jan 8: Leave History & Reports
- [ ] Employee leave history
- [ ] HR leave report with filters
- [ ] Leave balance report
- [ ] Integration testing for attendance + leave

---

### WEEK 5: Payroll & Reports (Days 21-25)

#### Day 21 - Mon Jan 11: Salary Structure
- [ ] Salary structure CRUD (per designation/employee)
- [ ] Components: Basic, Allowances, Deductions
- [ ] Configurable calculation rules documentation
- [ ] Gross/Net calculation logic

#### Day 22 - Tue Jan 12: Payroll Generation
- [ ] Monthly payroll generation process
- [ ] Bulk payroll creation for all active employees
- [ ] Payment status management
- [ ] Payroll listing with filters

#### Day 23 - Wed Jan 13: Salary Slip
- [ ] Salary slip template (printable)
- [ ] Individual salary slip generation
- [ ] Bulk salary slip generation
- [ ] PDF generation (dompdf or print CSS)

#### Day 24 - Thu Jan 14: Reports Module
- [ ] Employee report with CSV export
- [ ] Department report
- [ ] Attendance report (daily/monthly)
- [ ] Leave report
- [ ] Payroll report
- [ ] Date-wise filtering on all reports

#### Day 25 - Fri Jan 15: Reports Polish & Export
- [ ] Print-friendly CSS for all reports
- [ ] CSV export functionality
- [ ] Report pagination
- [ ] Test all report combinations

---

### WEEK 6: Settings & Polish (Days 26-28)

#### Day 26 - Mon Jan 18: Admin & Settings
- [ ] Manage admin users (CRUD)
- [ ] Manage HR users (CRUD)
- [ ] Profile update (own)
- [ ] Change password
- [ ] Organization information
- [ ] System settings (late threshold, working hours)

#### Day 27 - Tue Jan 19: Activity Logs & Audit
- [ ] Activity logging for key actions
- [ ] Activity log viewer (admin only)
- [ ] Audit trail for payroll/leave approvals

#### Day 28 - Wed Jan 20: UI/UX Polish
- [ ] Consistent spacing, typography
- [ ] Mobile responsiveness testing
- [ ] Cross-browser testing
- [ ] Accessibility basics (labels, contrast, focus states)
- [ ] Loading states everywhere
- [ ] Empty states everywhere
- [ ] Toast notifications for all actions

---

### WEEK 7: Integration Testing & Bug Fixes (Days 29-30)

#### Day 29 - Thu Jan 21: Full Integration Testing
- [ ] Test all user flows (Admin + HR)
- [ ] Test permissions (role-based access)
- [ ] Test validation (client + server)
- [ ] Test edge cases (empty data, duplicates, deleted refs)
- [ ] Database connection failure handling
- [ ] Security testing (SQLi, XSS, CSRF)

#### Day 30 - Fri Jan 22: Final Bug Fixes & Prep
- [ ] Fix all critical/high bugs
- [ ] Performance check (slow queries)
- [ ] Prepare database export
- [ ] Prepare installation guide
- [ ] Capture screenshots for documentation
- [ ] Final code review

---

### WEEK 8: Documentation & Delivery (Days 31-33 - Buffer)

#### Day 31 - Mon Jan 25: Documentation
- [ ] Complete project documentation
- [ ] Database schema documentation
- [ ] API/endpoint documentation
- [ ] User guide (Admin & HR)

#### Day 32 - Tue Jan 26: Test Report
- [ ] Compile test report (Test Case ID, Module, Scenario, Expected, Actual, Status, Remarks)
- [ ] Document known issues/limitations
- [ ] Create demonstration checklist

#### Day 33 - Wed Jan 27: Final Delivery
- [ ] Final Git commit and push
- [ ] Package deliverables
- [ ] Final project report
- [ ] Demo preparation

---

## Acceptance Criteria Summary

| Module | Must Have |
|--------|-----------|
| Auth | Login/logout, roles, sessions, CSRF, password hash |
| Dashboard | Stats, charts, activities, responsive |
| Employee | Full CRUD, search, profile, unique ID |
| Department | CRUD, employee count, safe delete |
| Designation | CRUD, dept link, safe delete |
| Attendance | Check-in/out, status calc, reports |
| Leave | Types, apply, approve/reject, balance, history |
| Payroll | Structure, generation, slips, print |
| Reports | All 5 reports, filters, CSV, print |
| Settings | User mgmt, profile, org info, system settings |

---

## Risk Mitigation

| Risk | Mitigation |
|------|------------|
| WAMP issues | Document exact versions, have XAMPP backup |
| Scope creep | Strict adherence to modules listed |
| Database changes | Finalize schema in Week 1, migrations after |
| Time overflow | Buffer days in Week 8, prioritize core features |
| Integration bugs | Test each module immediately after build |

---

## Daily Standup Template (for tracking)

```
Date: YYYY-MM-DD
Completed: [what was done]
In Progress: [current task]
Blockers: [any issues]
Next: [tomorrow's focus]
```

---

## Git Workflow

- `main` - production ready
- `develop` - integration branch
- Feature branches: `feature/module-name`
- Commit message format: `type(scope): message`
  - Types: feat, fix, docs, style, refactor, test, chore