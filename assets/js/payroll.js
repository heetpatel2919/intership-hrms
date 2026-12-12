/**
 * Payroll Module JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
});

// Export payroll
function exportPayroll(type, params = {}) {
    const query = new URLSearchParams({ type, ...params }).toString();
    window.location.href = HRMS.baseUrl + '/payroll/export.php?' + query;
}

// Print salary slip
function printSalarySlip(payrollId) {
    window.open(HRMS.baseUrl + '/payroll/slip.php?id=' + payrollId + '&print=1', '_blank');
}

// Mark payroll as paid
async function markPayrollPaid(payrollId) {
    if (!confirm('Mark this payroll as paid?')) return;
    
    try {
        const response = await fetch(HRMS.baseUrl + '/payroll/payment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': HRMS.csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'id=' + payrollId + '&action=mark_paid',
            credentials: 'same-origin'
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        showToast('An error occurred', 'error');
    }
}