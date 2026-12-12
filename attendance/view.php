<?php
/**
 * View/Edit Attendance Record
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_hr();

$pageTitle = 'Attendance Record';
$pageScripts = ['attendance-form'];

$attendanceId = input_int('id');
$date = input('date', date('Y-m-d'));

if (!validate_date($date)) $date = date('Y-m-d');

$attendance = null;
$employee = null;

if ($attendanceId) {
    $attendance = db_select_one(
        'SELECT a.*, e.*, d.name as department_name, dg.name as designation_name
         FROM attendance a
         JOIN employees e ON a.employee_id = e.id
         LEFT JOIN departments d ON e.department_id = d.id
         LEFT JOIN designations dg ON e.designation_id = dg.id
         WHERE a.id = ?',
        [$attendanceId]
    );
    
    if ($attendance) {
        $employee = $attendance;
        $date = $attendance['attendance_date'];
    }
} else {
    // Try to find by employee_id and date
    $employeeId = input_int('employee_id');
    if ($employeeId) {
        $attendance = db_select_one(
            'SELECT a.*, e.*, d.name as department_name, dg.name as designation_name
             FROM attendance a
             JOIN employees e ON a.employee_id = e.id
             LEFT JOIN departments d ON e.department_id = d.id
             LEFT JOIN designations dg ON e.designation_id = dg.id
             WHERE a.employee_id = ? AND a.attendance_date = ?',
            [$employeeId, $date]
        );
        
        if (!$attendance) {
            // Create new record for this employee/date
            $employee = db_select_one(
                'SELECT e.*, d.name as department_name, dg.name as designation_name
                 FROM employees e
                 LEFT JOIN departments d ON e.department_id = d.id
                 LEFT JOIN designations dg ON e.designation_id = dg.id
                 WHERE e.id = ?',
                [$employeeId]
            );
        } else {
            $employee = $attendance;
        }
    }
}

if (!$employee) {
    redirect(APP_URL . '/attendance/daily.php?date=' . $date, 'Employee or attendance record not found', 'error');
}

$isNew = !$attendanceId && !$attendance;
$employeeId = $employee['id'];

$errors = [];
$formData = [
    'attendance_date' => $date,
    'check_in' => $attendance['check_in'] ?? '',
    'check_out' => $attendance['check_out'] ?? '',
    'status' => $attendance['status'] ?? 'absent',
    'notes' => $attendance['notes'] ?? '',
];

if (is_post()) {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $formData = [
            'attendance_date' => input('attendance_date'),
            'check_in' => input('check_in'),
            'check_out' => input('check_out'),
            'status' => input('status'),
            'notes' => trim(input('notes')),
        ];
        
        if (!validate_date($formData['attendance_date'])) {
            $errors['attendance_date'] = 'Invalid date';
        }
        
        if ($formData['check_in'] && !validate_date($formData['check_in'], 'Y-m-d H:i:s')) {
            $errors['check_in'] = 'Invalid check-in datetime';
        }
        
        if ($formData['check_out'] && !validate_date($formData['check_out'], 'Y-m-d H:i:s')) {
            $errors['check_out'] = 'Invalid check-out datetime';
        }
        
        if ($formData['check_in'] && $formData['check_out'] && strtotime($formData['check_out']) < strtotime($formData['check_in'])) {
            $errors['check_out'] = 'Check-out must be after check-in';
        }
        
        $validStatuses = ['present', 'absent', 'half_day', 'late', 'on_leave'];
        if (!in_array($formData['status'], $validStatuses)) {
            $errors['status'] = 'Invalid status';
        }
        
        // Derive status from recorded times so existing labels cannot contradict the punch times.
        if (!$errors) {
            $formData['status'] = get_attendance_status_for_times(
                $formData['check_in'] ?: null,
                $formData['check_out'] ?: null,
                $formData['status']
            );
        }
        
        if (empty($errors)) {
            $data = [
                'employee_id' => $employeeId,
                'attendance_date' => $formData['attendance_date'],
                'check_in' => $formData['check_in'] ?: null,
                'check_out' => $formData['check_out'] ?: null,
                'status' => $formData['status'],
                'notes' => $formData['notes'] ?: null,
            ];
            
            if ($isNew) {
                // Check if record already exists
                $existing = db_select_one('SELECT id FROM attendance WHERE employee_id = ? AND attendance_date = ?', [$employeeId, $formData['attendance_date']]);
                if ($existing) {
                    $errors['duplicate'] = 'Attendance record already exists for this date';
                } else {
                    $attendanceId = db_insert('attendance', $data);
                    log_activity('attendance_create', "Created attendance record for {$employee['employee_id']} on {$formData['attendance_date']}");
                    redirect(APP_URL . '/attendance/view.php?id=' . $attendanceId, 'Attendance record created successfully', 'success');
                }
            } else {
                db_update('attendance', $data, 'id = ?', [$attendanceId]);
                log_activity('attendance_update', "Updated attendance record for {$employee['employee_id']} on {$formData['attendance_date']}");
                redirect(APP_URL . '/attendance/view.php?id=' . $attendanceId, 'Attendance record updated successfully', 'success');
            }
        }
    }
}

// Determine default check-in/check-out times for new records
if ($isNew) {
    $formData['check_in'] = $date . ' ' . WORKING_HOURS_START;
    $formData['check_out'] = $date . ' ' . WORKING_HOURS_END;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1"><?= $isNew ? 'Add' : 'Edit' ?> Attendance Record</h1>
        <p class="text-muted mb-0"><?= e($employee['first_name'] . ' ' . $employee['last_name']) ?> • <?= e($employee['employee_id']) ?> • <?= format_date($date) ?></p>
    </div>
    <a href="<?= APP_URL ?>/attendance/daily.php?date=<?= $date ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i> Back
    </a>
</div>

<?php if (!empty($errors['duplicate'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= e($errors['duplicate']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="attendance_date" value="<?= e($formData['attendance_date']) ?>">
    
    <div class="row g-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-clock me-2"></i>Attendance Details</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="check_in" class="form-label">Check In <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control <?= isset($errors['check_in']) ? 'is-invalid' : '' ?>" id="check_in" name="check_in" value="<?= e($formData['check_in'] ? date('Y-m-d\TH:i', strtotime($formData['check_in'])) : '') ?>">
                            <?php if (isset($errors['check_in'])): ?>
                                <div class="invalid-feedback"><?= e($errors['check_in']) ?></div>
                            <?php endif; ?>
                            <div class="form-text">Leave empty if absent</div>
                        </div>
                        <div class="col-md-6">
                            <label for="check_out" class="form-label">Check Out</label>
                            <input type="datetime-local" class="form-control <?= isset($errors['check_out']) ? 'is-invalid' : '' ?>" id="check_out" name="check_out" value="<?= e($formData['check_out'] ? date('Y-m-d\TH:i', strtotime($formData['check_out'])) : '') ?>">
                            <?php if (isset($errors['check_out'])): ?>
                                <div class="invalid-feedback"><?= e($errors['check_out']) ?></div>
                            <?php endif; ?>
                            <div class="form-text">Leave empty if not checked out</div>
                        </div>
                        <div class="col-md-6">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="present" <?= $formData['status'] === 'present' ? 'selected' : '' ?>>Present</option>
                                <option value="late" <?= $formData['status'] === 'late' ? 'selected' : '' ?>>Late</option>
                                <option value="half_day" <?= $formData['status'] === 'half_day' ? 'selected' : '' ?>>Half Day</option>
                                <option value="absent" <?= $formData['status'] === 'absent' ? 'selected' : '' ?>>Absent</option>
                                <option value="on_leave" <?= $formData['status'] === 'on_leave' ? 'selected' : '' ?>>On Leave</option>
                            </select>
                            <div class="form-text">Auto-calculated based on check-in time</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Late Threshold</label>
                            <input type="text" class="form-control" value="<?= e(get_app_setting('attendance_late_threshold', substr(LATE_THRESHOLD, 0, 5))) ?>" readonly>
            <div class="form-text">Check-ins by this time are on time; later check-ins are marked Late</div>
                        </div>
                        <div class="col-12">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"><?= e($formData['notes']) ?></textarea>
                        </div>
                    </div>
                    
                    <!-- Calculated Fields Preview -->
                    <div class="mt-4 p-3 bg-light rounded">
                        <h6 class="mb-3">Calculated Values</h6>
                        <div class="row g-2" id="calculatedValues">
                            <div class="col-md-4">
                                <label class="form-label small text-muted">Hours Worked</label>
                                <div class="fw-medium" id="hoursWorked">--</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-muted">Late Minutes</label>
                                <div class="fw-medium text-warning" id="lateMinutes">--</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-muted">Calculated Status</label>
                                <div class="fw-medium" id="calcStatus"><?= status_badge($formData['status']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-person me-2"></i>Employee Info</h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <?php if ($employee['profile_photo']): ?>
                            <img src="<?= APP_URL ?>/uploads/profiles/<?= e($employee['profile_photo']) ?>" alt="" class="avatar avatar-lg">
                        <?php else: ?>
                            <div class="avatar avatar-lg bg-primary-light mx-auto">
                                <span class="avatar-text"><?= e(strtoupper($employee['first_name'][0] . $employee['last_name'][0])) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="text-center mb-3">
                        <h5><?= e($employee['first_name'] . ' ' . $employee['last_name']) ?></h5>
                        <div class="text-muted"><?= e($employee['employee_id']) ?></div>
                    </div>
                    <div class="mb-2">
                        <strong>Department:</strong> <?= e($employee['department_name'] ?? '-') ?>
                    </div>
                    <div class="mb-2">
                        <strong>Designation:</strong> <?= e($employee['designation_name'] ?? '-') ?>
                    </div>
                    <div class="mb-2">
                        <strong>Joined:</strong> <?= format_date($employee['date_of_joining']) ?>
                    </div>
                    <hr>
                    <div class="d-grid">
                        <a href="<?= APP_URL ?>/employees/view.php?id=<?= $employeeId ?>" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-eye me-2"></i> View Full Profile
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <?php if ($isNew): ?>
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-save me-2"></i> Create Record
                            </button>
                        <?php else: ?>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i> Save Changes
                            </button>
                        <?php endif; ?>
                        <a href="<?= APP_URL ?>/attendance/daily.php?date=<?= $date ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-x-circle me-2"></i> Cancel
                        </a>
                        <?php if (!$isNew && $attendance): ?>
                            <form action="<?= APP_URL ?>/attendance/delete.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this attendance record?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $attendance['id'] ?>">
                                <input type="hidden" name="redirect" value="<?= APP_URL ?>/attendance/daily.php?date=<?= $date ?>">
                                <button type="submit" class="btn btn-outline-danger">
                                    <i class="bi bi-trash me-2"></i> Delete Record
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
// Auto-calculate hours, late minutes, and status
const configuredLateThreshold = <?= json_encode(get_app_setting('attendance_late_threshold', '09:30')) ?>.split(':').map(Number);
const configuredHalfDayHours = Number(<?= json_encode(get_app_setting('attendance_half_day_threshold', '4')) ?>);
function calculateValues() {
    const checkIn = document.getElementById('check_in').value;
    const checkOut = document.getElementById('check_out').value;
    const statusSelect = document.getElementById('status');
    
    const hoursEl = document.getElementById('hoursWorked');
    const lateEl = document.getElementById('lateMinutes');
    const statusEl = document.getElementById('calcStatus');
    
    if (!checkIn) {
        hoursEl.textContent = '--';
        lateEl.textContent = '--';
        statusEl.innerHTML = '<?= status_badge('absent') ?>';
        return;
    }
    
    const inTime = new Date(checkIn);
    const lateThreshold = new Date(inTime);
    lateThreshold.setHours(configuredLateThreshold[0] || 9, configuredLateThreshold[1] || 0, 0, 0);
    
    let lateMinutes = 0;
    if (inTime > lateThreshold) {
        lateMinutes = Math.round((inTime - lateThreshold) / 60000);
    }
    lateEl.textContent = lateMinutes > 0 ? lateMinutes + ' min' : 'On time';
    
    if (checkOut) {
        const outTime = new Date(checkOut);
        const hours = ((outTime - inTime) / 3600000).toFixed(2);
        hoursEl.textContent = hours + ' hrs';
        
        // Determine status
        let status = 'present';
        if (lateMinutes > 0) status = 'late';
        if (Number(hours) <= configuredHalfDayHours) status = 'half_day';
        
        statusEl.innerHTML = '<?= status_badge('present') ?>'.replace('Present', status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' '));
    } else {
        hoursEl.textContent = 'In progress';
        let status = lateMinutes > 0 ? 'late' : 'present';
        statusEl.innerHTML = '<?= status_badge('present') ?>'.replace('Present', status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' '));
    }
    
    // Auto-update status select if not manually changed
    if (checkIn && !statusSelect.dataset.manual) {
        let status = 'present';
        if (lateMinutes > 0) status = 'late';
        if (checkOut) {
            const outTime = new Date(checkOut);
            const hours = ((outTime - inTime) / 3600000);
            if (hours <= configuredHalfDayHours) status = 'half_day';
        }
        statusSelect.value = status;
    }
}

document.getElementById('check_in')?.addEventListener('change', calculateValues);
document.getElementById('check_out')?.addEventListener('change', calculateValues);
document.getElementById('status')?.addEventListener('change', function() {
    this.dataset.manual = 'true';
});

// Initialize
calculateValues();
</script>
