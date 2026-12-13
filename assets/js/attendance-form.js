/**
 * Attendance Form JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
    
    // Auto-calculate hours, late minutes, and status
    function calculateValues() {
        const checkInInput = document.getElementById('check_in');
        const checkIn = checkInInput.value;
        const checkOut = document.getElementById('check_out').value;
        const statusSelect = document.getElementById('status');
        const thresholdParts = (checkInInput.dataset.lateThreshold || '09:30').split(':').map(Number);
        const halfDayHours = Number(checkInInput.dataset.halfDayHours || 4);
        
        const hoursEl = document.getElementById('hoursWorked');
        const lateEl = document.getElementById('lateMinutes');
        const statusEl = document.getElementById('calcStatus');
        
        if (!checkIn) {
            hoursEl.textContent = '--';
            lateEl.textContent = '--';
            statusEl.innerHTML = '<span class="badge bg-secondary">Absent</span>';
            return;
        }
        
        const inTime = new Date(checkIn);
        const lateThreshold = new Date(inTime);
        lateThreshold.setHours(thresholdParts[0], thresholdParts[1], 0, 0);
        
        let lateMinutes = 0;
        if (inTime > lateThreshold) {
            lateMinutes = Math.floor((inTime - lateThreshold) / 60000);
        }
        lateEl.textContent = lateMinutes > 0 ? lateMinutes + ' min' : 'On time';
        
        if (checkOut) {
            const outTime = new Date(checkOut);
            const hours = ((outTime - inTime) / 3600000).toFixed(2);
            hoursEl.textContent = hours + ' hrs';
            
            // Determine status
            let status = 'present';
            if (lateMinutes > 0) status = 'late';
            if (Number(hours) > 0 && Number(hours) <= halfDayHours) status = 'half_day';
            
            statusEl.innerHTML = '<span class="badge ' + 
                (status === 'present' ? 'bg-success' : (status === 'late' ? 'bg-warning text-dark' : 'bg-info')) + 
                '">' + status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ') + '</span>';
        } else {
            hoursEl.textContent = 'In progress';
            let status = lateMinutes > 0 ? 'late' : 'present';
            statusEl.innerHTML = '<span class="badge ' + 
                (status === 'present' ? 'bg-success' : 'bg-warning text-dark') + 
                '">' + status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ') + '</span>';
        }
        
        // Auto-update status select if not manually changed
        if (checkIn && !statusSelect.dataset.manual) {
            let status = 'present';
            if (lateMinutes > 0) status = 'late';
            if (checkOut) {
                const outTime = new Date(checkOut);
                const hours = ((outTime - inTime) / 3600000);
                if (hours > 0 && hours <= halfDayHours) status = 'half_day';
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
});
