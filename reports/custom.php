<?php
/**
 * Custom Report Builder
 * HRMS - Human Resource Management System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
require_admin(); // Only admins can build custom reports

$pageTitle = 'Custom Report Builder';

$tables = [
    'employees' => 'Employees',
    'departments' => 'Departments',
    'designations' => 'Designations',
    'attendance' => 'Attendance',
    'leave_applications' => 'Leave Applications',
    'leave_balances' => 'Leave Balances',
    'salary_structures' => 'Salary Structures',
    'payroll' => 'Payroll',
];

$tableColumns = [
    'employees' => [
        'id', 'employee_id', 'first_name', 'last_name', 'email', 'phone', 
        'department_id', 'designation_id', 'date_of_birth', 'gender', 
        'date_of_joining', 'status', 'address', 'profile_photo', 'created_at'
    ],
    'departments' => ['id', 'name', 'description', 'created_at'],
    'designations' => ['id', 'department_id', 'name', 'description', 'created_at'],
    'attendance' => ['id', 'employee_id', 'attendance_date', 'check_in', 'check_out', 'status', 'notes', 'created_at'],
    'leave_applications' => ['id', 'employee_id', 'leave_type_id', 'start_date', 'end_date', 'total_days', 'reason', 'status', 'approved_by', 'approved_at', 'reject_reason', 'created_at'],
    'leave_balances' => ['id', 'employee_id', 'leave_type_id', 'year', 'allocated_days', 'used_days', 'carried_forward', 'created_at'],
    'salary_structures' => ['id', 'employee_id', 'designation_id', 'basic_salary', 'hra', 'transport_allowance', 'medical_allowance', 'other_allowance', 'pf_deduction', 'tax_deduction', 'other_deduction', 'effective_from', 'created_at'],
    'payroll' => ['id', 'employee_id', 'month', 'year', 'basic_salary', 'hra', 'transport_allowance', 'medical_allowance', 'other_allowance', 'pf_deduction', 'tax_deduction', 'other_deduction', 'gross_salary', 'net_salary', 'status', 'generated_at', 'paid_at', 'created_at'],
];

// Get foreign key relationships
$fkColumns = [
    'employees' => [
        'department_id' => ['departments', 'id', 'name'],
        'designation_id' => ['designations', 'id', 'name'],
    ],
    'designations' => [
        'department_id' => ['departments', 'id', 'name'],
    ],
    'attendance' => [
        'employee_id' => ['employees', 'id', 'employee_id'],
    ],
    'leave_applications' => [
        'employee_id' => ['employees', 'id', 'employee_id'],
        'leave_type_id' => ['leave_types', 'id', 'name'],
        'approved_by' => ['users', 'id', 'username'],
    ],
    'leave_balances' => [
        'employee_id' => ['employees', 'id', 'employee_id'],
        'leave_type_id' => ['leave_types', 'id', 'name'],
    ],
    'salary_structures' => [
        'employee_id' => ['employees', 'id', 'employee_id'],
        'designation_id' => ['designations', 'id', 'name'],
    ],
    'payroll' => [
        'employee_id' => ['employees', 'id', 'employee_id'],
    ],
];

$selectedTable = input('table', 'employees');
if (!isset($tableColumns[$selectedTable])) {
    $selectedTable = 'employees';
}
$selectedColumns = input_array('columns');
$filters = input_array('filters');
$orderBy = input('order_by', '');
$orderDir = input('order_dir', 'ASC');
$limit = input_int('limit', 100);

if (!$selectedColumns) {
    $selectedColumns = array_slice($tableColumns[$selectedTable] ?? [], 0, 5);
}

$errors = [];
$data = [];
$totalRows = 0;

if (is_post() && input('action') === 'generate') {
    if (!verify_csrf()) {
        $errors['csrf'] = 'Invalid CSRF token';
    } else {
        $selectedTable = input('table');
        $selectedColumns = input_array('columns');
        $filters = input_array('filters');
        $orderBy = input('order_by');
        $orderDir = input('order_dir', 'ASC');
        $limit = input_int('limit', 100);
        
        if (empty($selectedColumns)) {
            $errors['columns'] = 'Please select at least one column';
        }

        if (!isset($tableColumns[$selectedTable])) {
            $errors['table'] = 'Invalid report table';
        } else {
            foreach ($selectedColumns as $column) {
                if (!is_string($column) || !in_array($column, $tableColumns[$selectedTable], true)) {
                    $errors['columns'] = 'One or more selected columns are invalid';
                    break;
                }
            }
            foreach ($filters as $filter) {
                if (!is_array($filter) || empty($filter['column']) || !in_array($filter['column'], $tableColumns[$selectedTable], true)) {
                    $errors['filters'] = 'One or more filter columns are invalid';
                    break;
                }
            }
        }
        
        if (empty($errors)) {
            // Build query
            $table = $selectedTable;
            $columns = implode(', ', array_map(fn($c) => "`$c`", $selectedColumns));
            
            $where = 'WHERE 1=1';
            $params = [];
            
            foreach ($filters as $filter) {
                if (!empty($filter['column']) && !empty($filter['operator']) && isset($filter['value'])) {
                    $col = $filter['column'];
                    $op = $filter['operator'];
                    $val = $filter['value'];
                    
                    switch ($op) {
                        case '=':
                        case '!=':
                        case '>':
                        case '<':
                        case '>=':
                        case '<=':
                            $where .= " AND `$col` $op ?";
                            $params[] = $val;
                            break;
                        case 'LIKE':
                            $where .= " AND `$col` LIKE ?";
                            $params[] = "%{$val}%";
                            break;
                        case 'NOT LIKE':
                            $where .= " AND `$col` NOT LIKE ?";
                            $params[] = "%{$val}%";
                            break;
                        case 'IN':
                            $vals = explode(',', $val);
                            $placeholders = implode(',', array_fill(0, count($vals), '?'));
                            $where .= " AND `$col` IN ($placeholders)";
                            $params = array_merge($params, $vals);
                            break;
                        case 'BETWEEN':
                            $range = explode(',', $val);
                            if (count($range) === 2) {
                                $where .= " AND `$col` BETWEEN ? AND ?";
                                $params[] = $range[0];
                                $params[] = $range[1];
                            }
                            break;
                    }
                }
            }
            
            $orderClause = '';
            if ($orderBy && in_array($orderBy, $tableColumns[$table] ?? [])) {
                $orderClause = " ORDER BY `$orderBy` " . ($orderDir === 'DESC' ? 'DESC' : 'ASC');
            }
            
            $limitClause = " LIMIT " . max(1, min($limit, 1000));
            
            $sql = "SELECT $columns FROM `$table` $where$orderClause$limitClause";
            
            try {
                $stmt = db()->prepare($sql);
                $stmt->execute($params);
                $data = $stmt->fetchAll();
                $totalRows = count($data);
            } catch (Exception $e) {
                $errors['query'] = 'Query error: ' . $e->getMessage();
            }
        }
    }
}

// Get column types for filter UI
$columnTypes = [];
if (isset($tableColumns[$selectedTable])) {
    foreach ($tableColumns[$selectedTable] as $col) {
        $columnTypes[$col] = 'text'; // default
        if (in_array($col, ['id', 'employee_id', 'department_id', 'designation_id', 'leave_type_id', 'month', 'year', 'allocated_days', 'used_days', 'carried_forward', 'total_days'])) {
            $columnTypes[$col] = 'number';
        } elseif (in_array($col, ['basic_salary', 'hra', 'transport_allowance', 'medical_allowance', 'other_allowance', 'pf_deduction', 'tax_deduction', 'other_deduction', 'gross_salary', 'net_salary', 'allocated_days', 'used_days', 'carried_forward'])) {
            $columnTypes[$col] = 'currency';
        } elseif (in_array($col, ['date_of_birth', 'date_of_joining', 'attendance_date', 'start_date', 'end_date', 'effective_from', 'created_at', 'approved_at', 'generated_at', 'paid_at'])) {
            $columnTypes[$col] = 'date';
        } elseif (in_array($col, ['check_in', 'check_out'])) {
            $columnTypes[$col] = 'datetime';
        } elseif (in_array($col, ['status', 'gender'])) {
            $columnTypes[$col] = 'select';
        }
    }
}

// Get filter options for select columns
$filterOptions = [];
if (isset($fkColumns[$selectedTable])) {
    foreach ($fkColumns[$selectedTable] as $col => $fk) {
        [$refTable, $refId, $refName] = $fk;
        $filterOptions[$col] = db_select("SELECT `$refId` as value, `$refName` as label FROM `$refTable` ORDER BY `$refName`");
    }
}

if (in_array('status', $tableColumns[$selectedTable] ?? [])) {
    $filterOptions['status'] = [
        ['value' => 'active', 'label' => 'Active'],
        ['value' => 'inactive', 'label' => 'Inactive'],
        ['value' => 'on_leave', 'label' => 'On Leave'],
        ['value' => 'terminated', 'label' => 'Terminated'],
        ['value' => 'pending', 'label' => 'Pending'],
        ['value' => 'approved', 'label' => 'Approved'],
        ['value' => 'rejected', 'label' => 'Rejected'],
        ['value' => 'cancelled', 'label' => 'Cancelled'],
        ['value' => 'paid', 'label' => 'Paid'],
        ['value' => 'on_hold', 'label' => 'On Hold'],
    ];
}

if (in_array('gender', $tableColumns[$selectedTable] ?? [])) {
    $filterOptions['gender'] = [
        ['value' => 'male', 'label' => 'Male'],
        ['value' => 'female', 'label' => 'Female'],
        ['value' => 'other', 'label' => 'Other'],
    ];
}

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1">Custom Report Builder</h1>
        <p class="text-muted mb-0">Build custom reports with flexible filters and columns</p>
    </div>
</div>

<?php if (!empty($errors['query'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= e($errors['query']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Report Builder Form -->
<form method="POST" action="" id="reportBuilderForm" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="generate">
    
    <div class="row g-4">
        <!-- Table Selection & Columns -->
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-table me-2"></i>Data Source</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Table <span class="text-danger">*</span></label>
                        <select class="form-select" name="table" id="tableSelect" required onchange="this.form.submit()">
                            <?php foreach ($tables as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $selectedTable === $key ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Columns <span class="text-danger">*</span></label>
                        <div class="border rounded p-2" style="max-height: 300px; overflow-y: auto;">
                            <?php foreach ($tableColumns[$selectedTable] ?? [] as $col): ?>
                            <div class="form-check form-check-sm">
                                <input class="form-check-input" type="checkbox" name="columns[]" value="<?= $col ?>" id="col_<?= $col ?>" <?= in_array($col, $selectedColumns) ? 'checked' : '' ?> onchange="this.form.submit()">
                                <label class="form-check-label small" for="col_<?= $col ?>"><?= ucfirst(str_replace('_', ' ', $col)) ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="form-text">Select columns to include in report</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Sort By</label>
                        <div class="row g-2">
                            <div class="col-8">
                                <select class="form-select" name="order_by" onchange="this.form.submit()">
                                    <option value="">No Sorting</option>
                                    <?php foreach ($tableColumns[$selectedTable] ?? [] as $col): ?>
                                    <option value="<?= $col ?>" <?= $orderBy === $col ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $col)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4">
                                <select class="form-select" name="order_dir" onchange="this.form.submit()">
                                    <option value="ASC" <?= $orderDir === 'ASC' ? 'selected' : '' ?>>ASC</option>
                                    <option value="DESC" <?= $orderDir === 'DESC' ? 'selected' : '' ?>>DESC</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Limit</label>
                        <input type="number" class="form-control" name="limit" value="<?= $limit ?>" min="1" max="1000" onchange="this.form.submit()">
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="card mt-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-funnel me-2"></i>Filters</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addFilter()">
                        <i class="bi bi-plus"></i> Add Filter
                    </button>
                </div>
                <div class="card-body">
                    <div id="filtersContainer">
                        <?php foreach ($filters as $index => $filter): ?>
                        <div class="filter-row row g-2 mb-2" data-index="<?= $index ?>">
                            <div class="col-md-4">
                                <select class="form-select form-select-sm" name="filters[<?= $index ?>][column]" required onchange="updateOperators(this)">
                                    <option value="">Select Column</option>
                                    <?php foreach ($tableColumns[$selectedTable] ?? [] as $col): ?>
                                    <option value="<?= $col ?>" <?= $filter['column'] === $col ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $col)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" name="filters[<?= $index ?>][operator]" required>
                                    <option value="=" <?= ($filter['operator'] ?? '') === '=' ? 'selected' : '' ?>=</option>
                                    <option value="!=" <?= ($filter['operator'] ?? '') === '!=' ? 'selected' : '' ?>>!=</option>
                                    <option value=">" <?= ($filter['operator'] ?? '') === '>' ? 'selected' : '' ?>>></option>
                                    <option value="<" <?= ($filter['operator'] ?? '') === '<' ? 'selected' : '' ?>><</option>
                                    <option value=">=" <?= ($filter['operator'] ?? '') === '>=' ? 'selected' : '' ?>>>=</option>
                                    <option value="<=" <?= ($filter['operator'] ?? '') === '<=' ? 'selected' : '' ?>><=</option>
                                    <option value="LIKE" <?= ($filter['operator'] ?? '') === 'LIKE' ? 'selected' : '' ?>>Contains</option>
                                    <option value="NOT LIKE" <?= ($filter['operator'] ?? '') === 'NOT LIKE' ? 'selected' : '' ?>>Not Contains</option>
                                    <option value="IN" <?= ($filter['operator'] ?? '') === 'IN' ? 'selected' : '' ?>>In List</option>
                                    <option value="BETWEEN" <?= ($filter['operator'] ?? '') === 'BETWEEN' ? 'selected' : '' ?>>Between</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <?php 
                                $col = $filter['column'] ?? '';
                                $op = $filter['operator'] ?? '';
                                $val = $filter['value'] ?? '';
                                $isSelect = isset($filterOptions[$col]);
                                $isBetween = $op === 'BETWEEN';
                                $isIn = $op === 'IN';
                            ?>
                                <?php if ($isSelect && !$isBetween && !$isIn): ?>
                                <select class="form-select form-select-sm" name="filters[<?= $index ?>][value]" required>
                                    <option value="">Select Value</option>
                                    <?php foreach ($filterOptions[$col] as $opt): ?>
                                    <option value="<?= $opt['value'] ?>" <?= $val === $opt['value'] ? 'selected' : '' ?>><?= $opt['label'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php elseif ($isBetween): ?>
                                <input type="text" class="form-control form-control-sm" name="filters[<?= $index ?>][value]" placeholder="Start,End" value="<?= e($val) ?>" required>
                                <?php elseif ($isIn): ?>
                                <input type="text" class="form-control form-control-sm" name="filters[<?= $index ?>][value]" placeholder="Comma separated values" value="<?= e($val) ?>" required>
                                <?php else: ?>
                                <input type="text" class="form-control form-control-sm" name="filters[<?= $index ?>][value]" value="<?= e($val) ?>" required placeholder="Value">
                                <?php endif; ?>
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeFilter(this)">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (empty($filters)): ?>
                    <p class="text-muted small text-center py-3">No filters added</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Results -->
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-table me-2"></i>Results</h5>
                    <div class="btn-group btn-group-sm">
                        <button type="submit" name="action" value="generate" class="btn btn-primary">
                            <i class="bi bi-play me-1"></i> Run Report
                        </button>
                        <a href="<?= APP_URL ?>/reports/export.php?type=custom&table=<?= $selectedTable ?>&columns=<?= implode(',', $selectedColumns) ?>&<?= http_build_query(['filters' => $filters, 'order_by' => $orderBy, 'order_dir' => $orderDir, 'limit' => $limit]) ?>" class="btn btn-success">
                            <i class="bi bi-download me-1"></i> Export CSV
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors['query'])): ?>
                        <div class="alert alert-danger"><?= e($errors['query']) ?></div>
                    <?php elseif ($totalRows > 0): ?>
                        <div class="alert alert-info mb-3">
                            <i class="bi bi-info-circle me-2"></i>
                            Found <strong><?= $totalRows ?></strong> record(s). Showing up to <?= $limit ?> rows.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <?php foreach ($selectedColumns as $col): ?>
                                        <th><?= ucfirst(str_replace('_', ' ', $col)) ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data as $row): ?>
                                    <tr>
                                        <?php foreach ($selectedColumns as $col): ?>
                                        <td><?= e($row[$col] ?? '') ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif (is_post()): ?>
                        <div class="empty-state">
                            <i class="bi bi-search"></i>
                            <h5>No Results</h5>
                            <p>Try adjusting your filters</p>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-play-circle"></i>
                            <h5>Ready to Build</h5>
                            <p>Select a table, choose columns, add filters, and click "Run Report"</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
function addFilter() {
    const container = document.getElementById('filtersContainer');
    const index = Date.now();
    
    const cols = <?php echo json_encode($tableColumns[$selectedTable] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const options = <?php echo json_encode($filterOptions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    
    let colOptions = '<option value="">Select Column</option>';
    cols.forEach(col => {
        colOptions += `<option value="${col}">${col.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}</option>`;
    });
    
    let opOptions = `
        <option value="=">=</option>
        <option value="!=">!=</option>
        <option value=">">></option>
        <option value="<"><</option>
        <option value=">=">>=</option>
        <option value="<="><=</option>
        <option value="LIKE">Contains</option>
        <option value="NOT LIKE">Not Contains</option>
        <option value="IN">In List</option>
        <option value="BETWEEN">Between</option>
    `;
    
    const div = document.createElement('div');
    div.className = 'filter-row row g-2 mb-2';
    div.dataset.index = index;
    div.innerHTML = `
        <div class="col-md-4">
            <select class="form-select form-select-sm" name="filters[${index}][column]" required onchange="updateOperators(this)">
                ${colOptions}
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select form-select-sm" name="filters[${index}][operator]" required>
                ${opOptions}
            </select>
        </div>
        <div class="col-md-4">
            <input type="text" class="form-control form-control-sm" name="filters[${index}][value]" required placeholder="Value">
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeFilter(this)">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(div);
    updateOperators(div.querySelector('select[name$="[column]"]'));
}

function removeFilter(btn) {
    btn.closest('.filter-row').remove();
}

function updateOperators(select) {
    const row = select.closest('.filter-row');
    const valueInput = row.querySelector('input[name$="[value]"], select[name$="[value]"]');
    const col = select.value;
    const options = <?php echo json_encode($filterOptions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const isSelect = options[col];
    
    if (isSelect) {
        const opSelect = row.querySelector('select[name$="[operator]"]');
        const op = opSelect.value;
        const isBetween = op === 'BETWEEN';
        const isIn = op === 'IN';
        
        if (!isBetween && !isIn) {
            // Replace input with select
            let newSelect = document.createElement('select');
            newSelect.name = valueInput.name;
            newSelect.className = valueInput.className;
            newSelect.required = true;
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = 'Select Value';
            newSelect.appendChild(placeholder);
            isSelect.forEach(opt => {
                const option = document.createElement('option');
                option.value = String(opt.value);
                option.textContent = String(opt.label);
                newSelect.appendChild(option);
            });
            valueInput.replaceWith(newSelect);
        } else {
            // Replace select with input
            let newInput = document.createElement('input');
            newInput.type = 'text';
            newInput.name = valueInput.name;
            newInput.className = valueInput.className;
            newInput.required = true;
            newInput.placeholder = isBetween ? 'Start,End' : 'Comma separated values';
            valueInput.replaceWith(newInput);
        }
    } else {
        // Replace with text input
        if (valueInput.tagName === 'SELECT') {
            let newInput = document.createElement('input');
            newInput.type = 'text';
            newInput.name = valueInput.name;
            newInput.className = valueInput.className;
            newInput.required = true;
            newInput.placeholder = 'Value';
            valueInput.replaceWith(newInput);
        }
    }
}

// Initialize operators for existing filters
document.querySelectorAll('.filter-row select[name$="[column]"]').forEach(updateOperators);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
