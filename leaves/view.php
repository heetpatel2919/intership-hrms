<?php
/**
 * View Leave Application
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$pageTitle = 'Leave Application Details';

$applicationId = input_int('id');
if (!$applicationId) {
    redirect(APP_URL . '/leaves/applications.php', 'Invalid application ID', 'error');
}

$application = db_select_one(
    'SELECT la.*, e.employee_user_id, e.employee_id AS employee_code, e.first_name, e.last_name, e.email, e.phone, e.department_id, e.designation_id, d.name as department_name, dg.name as designation_name, lt.name as leave_type_name, u.username as approved_by_name
     FROM leave_applications la
     JOIN employees e ON la.employee_id = e.id
     LEFT JOIN departments d ON e.department_id = d.id
     LEFT JOIN designations dg ON e.designation_id = dg.id
     JOIN leave_types lt ON la.leave_type_id = lt.id
     LEFT JOIN users u ON la.approved_by = u.id
     WHERE la.id = ?',
    [$applicationId]
);

if (!$application) {
    redirect(APP_URL . '/leaves/applications.php', 'Leave application not found', 'error');
}

$user = current_user();
if ($user['role'] === 'employee' && (int) $application['employee_user_id'] !== (int) $user['id']) {
    redirect(APP_URL . '/leaves/applications.php', 'You can only view your own leave requests.', 'error');
}
$isAdminOrHR = is_admin() || is_hr();
$canApprove = $isAdminOrHR && $application['status'] === 'pending';

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Leave Application Details</h1>
        <p class="text-muted mb-0">#<?= $application['id'] ?> • <?= e($application['first_name'] . ' ' . $application['last_name']) ?></p>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/leaves/applications.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i> Back
        </a>
        <?php if ($canApprove): ?>
        <a href="<?= APP_URL ?>/leaves/approve.php?id=<?= $application['id'] ?>&action=approve" class="btn btn-success" data-confirm="Approve this leave request?">
            <i class="bi bi-check me-2"></i> Approve
        </a>
        <a href="<?= APP_URL ?>/leaves/approve.php?id=<?= $application['id'] ?>&action=reject" class="btn btn-danger">
            <i class="bi bi-x me-2"></i> Reject
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <!-- Application Details -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-file-text me-2"></i>Application Details</h5>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Leave Type</label>
                        <div class="fw-medium">
                            <span class="badge" style="background-color: <?= $application['leave_type_color'] ?? '#2563eb' ?>20; color: <?= $application['leave_type_color'] ?? '#2563eb' ?>">
                                <?= e($application['leave_type_name']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Total Days</label>
                        <div class="fw-medium"><?= $application['total_days'] ?> day(s)</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Start Date</label>
                        <div class="fw-medium"><?= format_date($application['start_date']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">End Date</label>
                        <div class="fw-medium"><?= format_date($application['end_date']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Status</label>
                        <div><?= status_badge($application['status']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Applied On</label>
                        <div class="fw-medium"><?= format_datetime($application['created_at']) ?></div>
                    </div>
                </div>
                
                <hr>
                
                <div class="mb-3">
                    <label class="form-label text-muted small">Reason</label>
                    <div class="p-3 bg-light rounded"><?= e($application['reason']) ?></div>
                </div>
                
                <?php if ($application['status'] !== 'pending'): ?>
                <div class="mb-3">
                    <label class="form-label text-muted small">Reviewed By</label>
                    <div class="fw-medium"><?= e($application['approved_by_name'] ?? 'System') ?></div>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small">Reviewed On</label>
                    <div class="fw-medium"><?= format_datetime($application['approved_at']) ?></div>
                </div>
                <?php endif; ?>
                
                <?php if ($application['reject_reason']): ?>
                <div class="alert alert-danger">
                    <strong>Rejection Reason:</strong>
                    <div class="mt-2"><?= e($application['reject_reason']) ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Timeline -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Timeline</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-marker bg-primary"></div>
                        <div class="timeline-content">
                            <h6 class="mb-1">Application Submitted</h6>
                            <p class="mb-1"><?= e($application['reason']) ?></p>
                            <small class="text-muted"><?= format_datetime($application['created_at']) ?></small>
                        </div>
                    </div>
                    <?php if ($application['status'] !== 'pending'): ?>
                    <div class="timeline-item">
                        <div class="timeline-marker <?= $application['status'] === 'approved' ? 'bg-success' : 'bg-danger' ?>"></div>
                        <div class="timeline-content">
                            <h6 class="mb-1"><?= ucfirst($application['status']) ?></h6>
                            <p class="mb-1">By <?= e($application['approved_by_name'] ?? 'System') ?></p>
                            <small class="text-muted"><?= format_datetime($application['approved_at']) ?></small>
                            <?php if ($application['reject_reason']): ?>
                                <div class="text-danger small">Reason: <?= e($application['reject_reason']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4">
        <!-- Employee Info -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person me-2"></i>Employee Information</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <?php if (isset($application['profile_photo']) && $application['profile_photo']): ?>
                        <img src="<?= APP_URL ?>/uploads/profiles/<?= e($application['profile_photo']) ?>" alt="" class="avatar avatar-lg">
                    <?php else: ?>
                        <div class="avatar avatar-lg bg-primary-light mx-auto">
                            <span class="avatar-text"><?= e(strtoupper($application['first_name'][0] . $application['last_name'][0])) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="text-center mb-3">
                    <h5><?= e($application['first_name'] . ' ' . $application['last_name']) ?></h5>
                    <div class="text-muted"><?= e($application['employee_code']) ?></div>
                </div>
                <div class="mb-2"><strong>Email:</strong> <?= e($application['email']) ?></div>
                <?php if ($application['phone']): ?>
                <div class="mb-2"><strong>Phone:</strong> <?= e($application['phone']) ?></div>
                <?php endif; ?>
                <div class="mb-2"><strong>Department:</strong> <?= e($application['department_name'] ?? '-') ?></div>
                <div class="mb-2"><strong>Designation:</strong> <?= e($application['designation_name'] ?? '-') ?></div>
            </div>
        </div>
        
        <!-- Leave Balance Impact -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calculator me-2"></i>Balance Impact</h5>
            </div>
            <div class="card-body">
                <?php
                $balance = db_select_one(
                    'SELECT lb.*, lt.name as leave_type_name FROM leave_balances lb JOIN leave_types lt ON lb.leave_type_id = lt.id WHERE lb.employee_id = ? AND lb.leave_type_id = ? AND lb.year = ?',
                    [$application['employee_id'], $application['leave_type_id'], leave_year_for_date($application['start_date'])]
                );
                ?>
                <?php if ($balance): ?>
                    <?php 
                    $currentBalance = $balance['allocated_days'] + $balance['carried_forward'] - $balance['used_days'];
                    $newBalance = $currentBalance - $application['total_days'];
                    ?>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Leave Type</label>
                        <div class="fw-medium"><?= e($balance['leave_type_name']) ?></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4 text-center">
                            <div class="fw-bold"><?= $balance['allocated_days'] ?></div>
                            <small class="text-muted">Allocated</small>
                        </div>
                        <div class="col-4 text-center">
                            <div class="fw-bold"><?= $balance['carried_forward'] ?></div>
                            <small class="text-muted">Carried</small>
                        </div>
                        <div class="col-4 text-center">
                            <div class="fw-bold"><?= $balance['used_days'] ?></div>
                            <small class="text-muted">Used</small>
                        </div>
                    </div>
                    <hr>
                    <div class="row g-2">
                        <div class="col-6 text-center">
                            <div class="fw-bold text-primary"><?= $currentBalance ?></div>
                            <small class="text-muted">Current Balance</small>
                        </div>
                        <div class="col-6 text-center">
                            <div class="fw-bold <?= $newBalance < 0 ? 'text-danger' : 'text-success' ?>"><?= $newBalance ?></div>
                            <small class="text-muted">After Approval</small>
                        </div>
                    </div>
                    <?php if ($newBalance < 0): ?>
                    <div class="alert alert-warning mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        Insufficient balance after approval
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-3">
                        <i class="bi bi-info-circle"></i>
                        <p class="mb-0">No balance record found for this year</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}
.timeline::before {
    content: '';
    position: absolute;
    left: 10px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e2e8f0;
}
.timeline-item {
    position: relative;
    padding-bottom: 24px;
}
.timeline-item:last-child {
    padding-bottom: 0;
}
.timeline-marker {
    position: absolute;
    left: -24px;
    top: 0;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    border: 3px solid white;
    box-shadow: 0 0 0 2px currentColor;
    z-index: 1;
}
.timeline-content {
    background: #f8fafc;
    border-radius: 8px;
    padding: 12px 16px;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
