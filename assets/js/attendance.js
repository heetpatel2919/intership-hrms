/**
 * Attendance Module JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
    
    // Auto-refresh today's attendance every 30 seconds
    if (document.getElementById('attendanceTable')) {
        setInterval(() => {
            // Only refresh if page is visible
            if (!document.hidden) {
                // Could implement AJAX refresh here
            }
        }, 30000);
    }
});

// Handle check-in/check-out from daily view
async function handleAttendanceAction(employeeId, action) {
    const endpoint = action === 'checkin' 
        ? '/attendance/api/checkin.php' 
        : '/attendance/api/checkout.php';
    
    try {
        const response = await fetch(HRMS.baseUrl + endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': HRMS.csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'employee_id=' + employeeId,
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

// Export attendance report
function exportAttendance(type, params = {}) {
    const query = new URLSearchParams({ type, ...params }).toString();
    window.location.href = HRMS.baseUrl + '/attendance/export.php?' + query;
}

// Print monthly attendance
function printMonthlyAttendance(month, year) {
    const printWindow = window.open(HRMS.baseUrl + '/attendance/monthly.php?month=' + month + '&year=' + year + '&print=1', '_blank');
    printWindow.onload = function() {
        printWindow.print();
    };
}