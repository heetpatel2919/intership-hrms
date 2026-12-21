<?php
/**
 * Approve or reject a leave application.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

require_login();
require_hr();

$applicationId = input_int('id');
$action = input('action');
if (!$applicationId || !in_array($action, ['approve', 'reject'], true)) {
    redirect(APP_URL . '/leaves/applications.php', 'Invalid request', 'error');
}

$application = db_select_one(
    'SELECT la.*, e.employee_id AS employee_code, e.first_name, e.last_name, e.gender, e.email AS employee_email, lt.name AS leave_type_name
     FROM leave_applications la
     JOIN employees e ON e.id = la.employee_id
     JOIN leave_types lt ON lt.id = la.leave_type_id
     WHERE la.id = ?',
    [$applicationId]
);
if (!$application) {
    redirect(APP_URL . '/leaves/applications.php', 'Leave application not found', 'error');
}
if ($application['status'] !== 'pending') {
    redirect(APP_URL . '/leaves/applications.php', 'This application has already been processed', 'warning');
}
if ($action === 'approve' && strcasecmp($application['leave_type_name'], 'Maternity Leave') === 0
    && strtolower((string) ($application['gender'] ?? '')) !== 'female') {
    redirect(APP_URL . '/leaves/applications.php', 'Maternity leave is available only to female employees', 'error');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }

    if ($action === 'reject') {
        $reason = trim(input('reject_reason'));
        if ($reason === '') {
            redirect(APP_URL . '/leaves/approve.php?id=' . $applicationId . '&action=reject', 'A rejection reason is required', 'error');
        }
        $changed = db_update('leave_applications', [
            'status' => 'rejected',
            'approved_by' => $_SESSION['user_id'],
            'approved_at' => date('Y-m-d H:i:s'),
            'reject_reason' => $reason,
        ], 'id = ? AND status = ?', [$applicationId, 'pending']);
        if ($changed !== 1) {
            redirect(APP_URL . '/leaves/applications.php', 'This application has already been processed', 'warning');
        }
        log_activity('leave_reject', "Rejected leave application #{$applicationId}");
        hrms_notify('leave_decision', (string) $application['employee_email'], 'Leave request rejected', 'Your leave request was rejected. Please see the details in HRMS.');
        redirect(APP_URL . '/leaves/applications.php', 'Leave application rejected', 'success');
    }

    db()->beginTransaction();
    try {
        $year = leave_year_for_date($application['start_date']);
        $balance = db_select_one(
            'SELECT id, allocated_days, carried_forward, used_days
             FROM leave_balances
             WHERE employee_id = ? AND leave_type_id = ? AND year = ?
             FOR UPDATE',
            [$application['employee_id'], $application['leave_type_id'], $year]
        );
        if (!$balance) {
            throw new RuntimeException('No leave balance exists for this employee and leave year.');
        }
        $available = (float) $balance['allocated_days'] + (float) $balance['carried_forward'] - (float) $balance['used_days'];
        $allowNegativeBalance = get_app_setting('leave_allow_negative_balance', '0') === '1';
        if (!$allowNegativeBalance && (float) $application['total_days'] > $available) {
            throw new RuntimeException('The employee no longer has enough leave balance.');
        }
        $changed = db_update('leave_applications', [
            'status' => 'approved',
            'approved_by' => $_SESSION['user_id'],
            'approved_at' => date('Y-m-d H:i:s'),
        ], 'id = ? AND status = ?', [$applicationId, 'pending']);
        if ($changed !== 1) {
            throw new RuntimeException('This application has already been processed.');
        }
        $stmt = db()->prepare('UPDATE leave_balances SET used_days = used_days + ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([(float) $application['total_days'], $balance['id']]);
        db()->commit();
        log_activity('leave_approve', "Approved leave application #{$applicationId}");
        hrms_notify('leave_decision', (string) $application['employee_email'], 'Leave request approved', 'Your leave request was approved. Please see the details in HRMS.');
        redirect(APP_URL . '/leaves/applications.php', 'Leave application approved successfully', 'success');
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        $message = $e instanceof RuntimeException ? $e->getMessage() : 'The leave application could not be approved.';
        redirect(APP_URL . '/leaves/applications.php', $message, 'error');
    }
}

$pageTitle = $action === 'approve' ? 'Approve Leave Application' : 'Reject Leave Application';
include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card">
            <div class="card-header"><h1 class="h5 mb-0"><?= e($pageTitle) ?></h1></div>
            <div class="card-body">
                <p>Request from <strong><?= e($application['first_name'] . ' ' . $application['last_name']) ?></strong>
                    (<?= e($application['employee_code']) ?>) for <?= e($application['leave_type_name']) ?>,
                    <?= e(format_date($application['start_date'])) ?> to <?= e(format_date($application['end_date'])) ?>
                    (<?= e((string) $application['total_days']) ?> days).</p>
                <form method="POST" action="<?= APP_URL ?>/leaves/approve.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $applicationId ?>">
                    <input type="hidden" name="action" value="<?= e($action) ?>">
                    <?php if ($action === 'reject'): ?>
                        <div class="mb-3">
                            <label class="form-label" for="reject_reason">Reason for rejection</label>
                            <textarea class="form-control" id="reject_reason" name="reject_reason" rows="4" required></textarea>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-end gap-2">
                        <a class="btn btn-secondary" href="<?= APP_URL ?>/leaves/applications.php">Cancel</a>
                        <button class="btn btn-<?= $action === 'approve' ? 'success' : 'danger' ?>" type="submit">
                            <?= $action === 'approve' ? 'Approve request' : 'Reject request' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
