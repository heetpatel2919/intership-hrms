<?php
/**
 * Holidays Management
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin();
ensure_holiday_employee_scope_column();

// Upgrade older installations to support the official public-holiday category.
$holidayTypeColumn = db_select_one("SHOW COLUMNS FROM holidays LIKE 'holiday_type'");
if ($holidayTypeColumn && !str_contains((string) $holidayTypeColumn['Type'], "'official'")) {
    db()->exec("ALTER TABLE holidays MODIFY holiday_type ENUM('national', 'official', 'religious', 'company') NOT NULL DEFAULT 'company'");
}

$pageTitle = 'Holidays';
$pageScripts = ['settings-holidays'];

// Persist holiday changes only through CSRF-protected POST requests.
if (is_post()) {
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }

    $action = input('action');
    if ($action === 'import_gujarat_2027') {
        $calendar = require __DIR__ . '/../includes/gujarat_holidays_2027.php';
        $added = 0;
        try {
            db()->beginTransaction();
            foreach ($calendar as $date => $name) {
                $existing = db_select_one('SELECT id FROM holidays WHERE holiday_date = ? AND name = ? AND employee_id IS NULL', [$date, $name]);
                if ($existing) continue;
                db_insert('holidays', [
                    'name' => $name, 'holiday_date' => $date, 'holiday_type' => 'official',
                    'is_recurring' => 0, 'description' => 'Gujarat GAD public holiday 2027',
                ]);
                $added++;
            }
            db()->commit();
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            redirect(APP_URL . '/settings/holidays.php', 'The calendar could not be imported.', 'error');
        }
        log_activity('holiday_calendar_import', "Imported Gujarat 2027 calendar: {$added} entries");
        redirect(APP_URL . '/settings/holidays.php', "Added {$added} Gujarat 2027 holidays. Existing entries were retained.", 'success');
    }
    if ($action === 'add') {
        $name = trim(input('name'));
        $holidayDate = input('date');
        $type = input('type');
        $description = trim(input('description'));
        $recurring = isset($_POST['is_recurring']) ? 1 : 0;
        if ($name === '' || strlen($name) > 100 || !validate_date($holidayDate)
            || !in_array($type, ['national', 'official', 'religious', 'company'], true)) {
            redirect(APP_URL . '/settings/holidays.php', 'Enter a valid holiday name, date and type', 'error');
        }
        try {
            db_insert('holidays', [
                'name' => $name,
                'holiday_date' => $holidayDate,
                'holiday_type' => $type,
                'is_recurring' => $recurring,
                'description' => $description ?: null,
            ]);
            log_activity('holiday_create', "Created holiday: {$name} on {$holidayDate}");
            redirect(APP_URL . '/settings/holidays.php', 'Holiday added successfully', 'success');
        } catch (PDOException $e) {
            redirect(APP_URL . '/settings/holidays.php', 'A holiday with that name and date already exists', 'error');
        }
    }

    if ($action === 'delete') {
        $id = input_int('id');
        if ($id < 1) {
            redirect(APP_URL . '/settings/holidays.php', 'Invalid holiday', 'error');
        }
        db_delete('holidays', 'id = ?', [$id]);
        log_activity('holiday_delete', "Deleted holiday ID {$id}");
        redirect(APP_URL . '/settings/holidays.php', 'Holiday deleted', 'success');
    }
    redirect(APP_URL . '/settings/holidays.php', 'Invalid request', 'error');
}

$holidays = db_select(
    'SELECT h.id, h.name, h.holiday_date AS date, h.holiday_type AS type,
            h.is_recurring AS recurring, h.description, h.employee_id,
            CONCAT(e.first_name, " ", e.last_name) AS employee_name
     FROM holidays h LEFT JOIN employees e ON e.id = h.employee_id
     ORDER BY h.holiday_date, h.name'
);
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Holidays</h1>
        <p class="text-muted mb-0">Manage company holidays and observances</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addHolidayModal">
        <i class="bi bi-plus-circle me-2"></i> Add Holiday
    </button>
</div>

<div class="card mb-4"><div class="card-body">
    <h2 class="h5">Gujarat public holidays for 2027</h2>
    <p class="text-muted">The state notification applies to government offices. Review the dates against your company calendar before importing. National holidays already recur in HRMS.</p>
    <details class="mb-3"><summary>Review the 16 state holiday dates</summary>
        <ul class="mt-2 mb-2"><?php foreach ((require __DIR__ . '/../includes/gujarat_holidays_2027.php') as $date => $name): ?>
            <li><?= e(format_date($date)) ?> · <?= e($name) ?></li>
        <?php endforeach; ?></ul>
    </details>
    <p><a href="https://gujaratgr.in/wp-content/uploads/2026/11/Holiday-Notification-2027_compressed-1.pdf" target="_blank" rel="noopener">Read the Gujarat GAD notification</a></p>
    <form method="POST" onsubmit="return confirm('Add these dates as official holidays for all employees?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="import_gujarat_2027">
        <button class="btn btn-outline-primary" type="submit">Import Gujarat 2027 calendar</button>
    </form>
</div></div>

<!-- Holidays Table -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($holidays)): ?>
            <div class="empty-state">
                <i class="bi bi-calendar-event"></i>
                <h5>No Holidays</h5>
                <p>Add your first holiday</p>
                <button class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#addHolidayModal">
                    <i class="bi bi-plus-circle me-2"></i> Add Holiday
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Name</th>
                            <th>Applies To</th>
                            <th>Type</th>
                            <th>Recurring</th>
                            <th>Description</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($holidays as $holiday): ?>
                        <tr>
                            <td class="fw-medium"><?= format_date($holiday['date']) ?></td>
                            <td><?= e($holiday['name']) ?></td>
                            <td><?= $holiday['employee_id'] ? e($holiday['employee_name']) : 'All employees' ?></td>
                            <td>
                                <?php
                                $typeColors = [
                                    'national' => 'bg-primary',
                                    'official' => 'bg-info text-dark',
                                    'religious' => 'bg-warning text-dark',
                                    'company' => 'bg-success',
                                ];
                                $color = $typeColors[$holiday['type']] ?? 'bg-secondary';
                                ?>
                                <span class="badge <?= $color ?>"><?= ucfirst($holiday['type']) ?></span>
                            </td>
                            <td class="text-center">
                                <?php if ($holiday['recurring']): ?>
                                    <span class="badge bg-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($holiday['description']) ?></td>
                            <td class="text-end">
                                <form action="<?= APP_URL ?>/settings/holidays.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this holiday?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $holiday['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Holiday Modal -->
<div class="modal fade" id="addHolidayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">Add Holiday</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Holiday Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required maxlength="100" placeholder="e.g., Independence Day">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="date" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <select class="form-select" name="type" required>
                            <option value="national">National Holiday</option>
                            <option value="official">Official Public Holiday</option>
                            <option value="religious">Religious Holiday</option>
                            <option value="company">Company Holiday</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Optional description"></textarea>
                    </div>
                    <div class="mb-3 form-check">
                        <input class="form-check-input" type="checkbox" name="is_recurring" id="is_recurring" checked>
                        <label class="form-check-label" for="is_recurring">Recurring annually</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Holiday</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
