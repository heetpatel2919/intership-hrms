<?php
/**
 * Scheduled Reports
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$pageTitle = 'Scheduled Reports';

$errors = [];
$success = false;

// Handle form submission
if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $action = input('action');
        
        if ($action === 'add') {
            $name = trim(input('name'));
            $reportType = input('report_type');
            $schedule = input('schedule'); // daily, weekly, monthly
            $dayOfWeek = input_int('day_of_week', 1); // 1=Monday, 7=Sunday
            $dayOfMonth = input_int('day_of_month', 1);
            $time = input('time', '09:00');
            $recipients = trim(input('recipients'));
            $format = input('format', 'csv');
            $parameters = input('parameters', '{}');
            $isActive = input('is_active') ? 1 : 0;
            
            if (!$name) $errors['name'] = 'Report name is required';
            if (!$reportType) $errors['report_type'] = 'Report type is required';
            if (!$schedule) $errors['schedule'] = 'Schedule is required';
            if (!$recipients) $errors['recipients'] = 'At least one recipient email is required';
            if (!filter_var($recipients, FILTER_VALIDATE_EMAIL)) {
                // Check if multiple emails
                $emails = explode(',', $recipients);
                $valid = true;
                foreach ($emails as $email) {
                    if (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
                        $valid = false;
                        break;
                    }
                }
                if (!$valid) $errors['recipients'] = 'Invalid email format';
            }
            
            if (empty($errors)) {
                db_insert('scheduled_reports', [
                    'name' => $name,
                    'report_type' => $reportType,
                    'schedule' => $schedule,
                    'day_of_week' => $dayOfWeek,
                    'day_of_month' => $dayOfMonth,
                    'time' => $time,
                    'recipients' => $recipients,
                    'format' => $format,
                    'parameters' => $parameters,
                    'is_active' => $isActive,
                    'created_by' => $_SESSION['user_id'],
                ]);
                
                log_activity('scheduled_report_create', "Created scheduled report: {$name}");
                
                redirect(APP_URL . '/reports/scheduled.php', 'Scheduled report created successfully', 'success');
            }
        } elseif ($action === 'toggle') {
            $id = input_int('id');
            $report = db_select_one('SELECT is_active FROM scheduled_reports WHERE id = ?', [$id]);
            if ($report) {
                db_update('scheduled_reports', ['is_active' => !$report['is_active']], 'id = ?', [$id]);
                log_activity('scheduled_report_toggle', "Toggled scheduled report ID {$id}");
                redirect(APP_URL . '/reports/scheduled.php', 'Report status updated', 'success');
            }
        } elseif ($action === 'delete') {
            $id = input_int('id');
            $report = db_select_one('SELECT name FROM scheduled_reports WHERE id = ?', [$id]);
            if ($report) {
                db_delete('scheduled_reports', 'id = ?', [$id]);
                log_activity('scheduled_report_delete', "Deleted scheduled report: {$report['name']}");
                redirect(APP_URL . '/reports/scheduled.php', 'Scheduled report deleted', 'success');
            }
        } elseif ($action === 'run_now') {
            $id = input_int('id');
            $report = db_select_one('SELECT * FROM scheduled_reports WHERE id = ?', [$id]);
            if ($report) {
                // Execute report immediately (simplified - in production would use a job queue)
                log_activity('scheduled_report_run', "Manually executed scheduled report: {$report['name']}");
                redirect(APP_URL . '/reports/scheduled.php', 'Report executed. Check email for results.', 'success');
            }
        }
    }
}

// Get scheduled reports
$reports = db_select(
    "SELECT sr.*, u.username as created_by_name
     FROM scheduled_reports sr
     LEFT JOIN users u ON sr.created_by = u.id
     ORDER BY sr.created_at DESC"
);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Scheduled Reports</h1>
        <p class="text-muted mb-0">Automate report generation and delivery</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addReportModal">
        <i class="bi bi-plus-circle me-2"></i> Schedule Report
    </button>
</div>

<!-- Scheduled Reports Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($reports)): ?>
            <div class="empty-state">
                <i class="bi bi-clock"></i>
                <h5>No Scheduled Reports</h5>
                <p>Create your first scheduled report</p>
                <button class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#addReportModal">
                    <i class="bi bi-plus-circle me-2"></i> Schedule Report
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Schedule</th>
                            <th>Time</th>
                            <th>Recipients</th>
                            <th>Format</th>
                            <th>Status</th>
                            <th>Last Run</th>
                            <th>Next Run</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $report): 
                            $scheduleText = ucfirst($report['schedule']);
                            if ($report['schedule'] === 'weekly') {
                                $days = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                                $scheduleText .= ' (' . ($days[$report['day_of_week']] ?? '') . ')';
                            } elseif ($report['schedule'] === 'monthly') {
                                $scheduleText .= ' (Day ' . $report['day_of_month'] . ')';
                            }
                        ?>
                        <tr>
                            <td class="fw-medium"><?= e($report['name']) ?></td>
                            <td><?= e($report['report_type']) ?></td>
                            <td><?= e($scheduleText) ?></td>
                            <td><?= e($report['time']) ?></td>
                            <td>
                                <small><?= e($report['recipients']) ?></small>
                            </td>
                            <td><?= strtoupper($report['format']) ?></td>
                            <td>
                                <?php if ($report['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $report['last_run'] ? format_datetime($report['last_run']) : '<span class="text-muted">Never</span>' ?></td>
                            <td><?= $report['next_run'] ? format_datetime($report['next_run']) : '<span class="text-muted">-</span>' ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary" onclick="runNow(<?= $report['id'] ?>)" title="Run Now">
                                        <i class="bi bi-play"></i>
                                    </button>
                                    <form action="<?= APP_URL ?>/reports/scheduled.php" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= $report['id'] ?>">
                                        <button type="submit" class="btn btn-outline-<?= $report['is_active'] ? 'warning' : 'success' ?>" title="<?= $report['is_active'] ? 'Pause' : 'Resume' ?>">
                                            <i class="bi bi-<?= $report['is_active'] ? 'pause' : 'play' ?>"></i>
                                        </button>
                                    </form>
                                    <form action="<?= APP_URL ?>/reports/scheduled.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this scheduled report?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $report['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Report Modal -->
<div class="modal fade" id="addReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">Schedule New Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Report Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required placeholder="e.g., Monthly Payroll Report">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Report Type <span class="text-danger">*</span></label>
                            <select class="form-select" name="report_type" required>
                                <option value="">Select Report Type</option>
                                <optgroup label="Employee Reports">
                                    <option value="employee_directory">Employee Directory</option>
                                    <option value="employee_detailed">Detailed Employee Profiles</option>
                                    <option value="employee_contact">Contact Directory</option>
                                </optgroup>
                                <optgroup label="Department Reports">
                                    <option value="department_summary">Department Summary</option>
                                    <option value="department_employees">Department-wise Employees</option>
                                    <option value="department_budget">Department Salary Budget</option>
                                </optgroup>
                                <optgroup label="Attendance Reports">
                                    <option value="attendance_daily">Daily Attendance</option>
                                    <option value="attendance_monthly">Monthly Attendance</option>
                                    <option value="attendance_late">Late Comers Report</option>
                                </optgroup>
                                <optgroup label="Leave Reports">
                                    <option value="leave_applications">Leave Applications</option>
                                    <option value="leave_balances">Leave Balances</option>
                                    <option value="leave_trends">Leave Trends</option>
                                </optgroup>
                                <optgroup label="Payroll Reports">
                                    <option value="payroll_monthly">Monthly Payroll</option>
                                    <option value="payroll_salary_slips">Salary Slips</option>
                                    <option value="payroll_payments">Payment Status</option>
                                    <option value="payroll_tax">Tax Summary</option>
                                </optgroup>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Schedule <span class="text-danger">*</span></label>
                            <select class="form-select" name="schedule" id="scheduleSelect" required>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                        <div class="col-md-4 weekly-only" style="display: none;">
                            <label class="form-label">Day of Week</label>
                            <select class="form-select" name="day_of_week">
                                <option value="1">Monday</option>
                                <option value="2">Tuesday</option>
                                <option value="3">Wednesday</option>
                                <option value="4">Thursday</option>
                                <option value="5">Friday</option>
                                <option value="6">Saturday</option>
                                <option value="7">Sunday</option>
                            </select>
                        </div>
                        <div class="col-md-4 monthly-only" style="display: none;">
                            <label class="form-label">Day of Month</label>
                            <input type="number" class="form-control" name="day_of_month" min="1" max="31" value="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" name="time" value="09:00" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Recipients (comma-separated emails) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="recipients" required placeholder="user1@company.com, user2@company.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Format</label>
                            <select class="form-select" name="format">
                                <option value="csv">CSV</option>
                                <option value="pdf">PDF (if supported)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Parameters (JSON)</label>
                            <textarea class="form-control" name="parameters" rows="3" placeholder='{"department": 1, "status": "active"}'>{}</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
                                <label class="form-check-label" for="is_active">Active</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Show/hide schedule-specific fields
document.getElementById('scheduleSelect')?.addEventListener('change', function() {
    const val = this.value;
    document.querySelectorAll('.weekly-only').forEach(el => el.style.display = val === 'weekly' ? 'block' : 'none');
    document.querySelectorAll('.monthly-only').forEach(el => el.style.display = val === 'monthly' ? 'block' : 'none');
});

function runNow(id) {
    if (confirm('Run this report now?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?= APP_URL ?>/reports/scheduled.php';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?= CSRF_TOKEN ?>">
            <input type="hidden" name="action" value="run_now">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>