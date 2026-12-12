/**
 * Leaves Module JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
});

// Calculate working days for leave application
function calculateWorkingDays(startDate, endDate) {
    if (!startDate || !endDate) return 0;
    
    const start = new Date(startDate);
    const end = new Date(endDate);
    
    if (start > end) return 0;
    
    let count = 0;
    const current = new Date(start);
    while (current <= end) {
        const dayOfWeek = current.getDay();
        if (dayOfWeek !== 0 && dayOfWeek !== 6) {
            count++;
        }
        current.setDate(current.getDate() + 1);
    }
    
    return count;
}

// Update working days display
function updateWorkingDays() {
    const startInput = document.getElementById('start_date');
    const endInput = document.getElementById('end_date');
    const display = document.getElementById('workingDays');
    
    if (startInput && endInput && display) {
        const days = calculateWorkingDays(startInput.value, endInput.value);
        display.value = days;
    }
}

// Export leave data
function exportLeaves(type, params = {}) {
    const query = new URLSearchParams({ type, ...params }).toString();
    window.location.href = HRMS.baseUrl + '/leaves/export.php?' + query;
}

// Print leave application
function printLeaveApplication(applicationId) {
    const printWindow = window.open(HRMS.baseUrl + '/leaves/view.php?id=' + applicationId + '&print=1', '_blank');
    printWindow.onload = function() {
        printWindow.print();
    };
}

// Initialize leave balances
function initializeBalances(year, departmentId = 0) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = HRMS.baseUrl + '/leaves/balance-init.php';
    
    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = 'csrf_token';
    csrf.value = HRMS.csrfToken;
    form.appendChild(csrf);
    
    const yearInput = document.createElement('input');
    yearInput.type = 'hidden';
    yearInput.name = 'year';
    yearInput.value = year;
    form.appendChild(yearInput);
    
    if (departmentId) {
        const deptInput = document.createElement('input');
        deptInput.type = 'hidden';
        deptInput.name = 'department_id';
        deptInput.value = departmentId;
        form.appendChild(deptInput);
    }
    
    document.body.appendChild(form);
    form.submit();
}