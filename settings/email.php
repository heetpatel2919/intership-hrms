<?php
/**
 * Email Settings
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();

$pageTitle = 'Email Settings';

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Email Settings</h1>
        <p class="text-muted mb-0">Configure email server and notification settings</p>
    </div>
</div>

<div class="row g-4">
    <!-- SMTP Settings -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-send me-2"></i>SMTP Configuration</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">SMTP Host</label>
                        <input type="text" class="form-control" name="smtp_host" value="smtp.gmail.com" placeholder="smtp.gmail.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">SMTP Port</label>
                        <input type="number" class="form-control" name="smtp_port" value="587" min="1" max="65535">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Encryption</label>
                        <select class="form-select" name="smtp_encryption">
                            <option value="tls">TLS</option>
                            <option value="ssl">SSL</option>
                            <option value="">None</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">SMTP Username</label>
                        <input type="text" class="form-control" name="smtp_username" placeholder="your_email@gmail.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">SMTP Password</label>
                        <input type="password" class="form-control" name="smtp_password" placeholder="App password or SMTP password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">From Email</label>
                        <input type="email" class="form-control" name="from_email" value="noreply@company.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">From Name</label>
                        <input type="text" class="form-control" name="from_name" value="HRMS">
                    </div>
                    <button type="submit" class="btn btn-primary">Save SMTP Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Email Notifications -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bell me-2"></i>Email Notifications</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">Enable Email Notifications</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="email_enabled" checked>
                            <label class="form-check-label" for="email_enabled">Enable email notifications</label>
                        </div>
                    </div>
                    
                    <h6 class="mt-3 mb-3">Notification Events</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_leave_applied" checked>
                                <label class="form-check-label">Leave Application Submitted</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_leave_approved" checked>
                                <label class="form-check-label">Leave Approved/Rejected</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_payroll_generated" checked>
                                <label class="form-check-label">Payroll Generated</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_payroll_paid" checked>
                                <label class="form-check-label">Salary Paid</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_attendance_late" checked>
                                <label class="form-check-label">Late Attendance Alert</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_attendance_absent" checked>
                                <label class="form-check-label">Absent Alert</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_employee_added" checked>
                                <label class="form-check-label">New Employee Added</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_birthday" checked>
                                <label class="form-check-label">Birthday Reminders</label>
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="mt-3 mb-3">Recipients</h6>
                    <div class="mb-3">
                        <label class="form-label">HR Email (for leave approvals)</label>
                        <input type="email" class="form-control" name="hr_email" value="hr@company.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payroll Email</label>
                        <input type="email" class="form-control" name="payroll_email" value="payroll@company.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Admin Email (system alerts)</label>
                        <input type="email" class="form-control" name="admin_email" value="admin@company.com">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Notification Settings</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Test Email -->
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-envelope-check me-2"></i>Test Email</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" onsubmit="event.preventDefault(); testEmail();">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Test Email To</label>
                            <input type="email" class="form-control" id="test_email" value="<?= current_user()['email'] ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-primary" onclick="testEmail()">
                                    <i class="bi bi-send me-1"></i> Send Test Email
                                </button>
                            </div>
                        </div>
                    </div>
                    <div id="test_result" class="mt-3"></div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
async function testEmail() {
    const email = document.getElementById('test_email').value;
    const resultDiv = document.getElementById('test_result');
    
    if (!email) {
        resultDiv.innerHTML = '<div class="alert alert-warning">Please enter an email address</div>';
        return;
    }
    
    resultDiv.innerHTML = '<div class="alert alert-info">Sending test email...</div>';
    
    try {
        const formData = new FormData();
        formData.append('action', 'test_email');
        formData.append('email', email);
        formData.append('csrf_token', '<?= CSRF_TOKEN ?>');
        
        const response = await fetch('<?= APP_URL ?>/settings/email-test.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        
        const data = await response.json();
        
        if (data.success) {
            resultDiv.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
        } else {
            resultDiv.innerHTML = '<div class="alert alert-danger">' + data.message + '</div>';
        }
    } catch (error) {
        resultDiv.innerHTML = '<div class="alert alert-danger">Error: ' + error.message + '</div>';
    }
}
</script>