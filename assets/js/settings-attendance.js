/**
 * Settings - Attendance JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
    
    // Show/hide office coordinates based on GPS requirement
    const requireLocation = document.querySelector('input[name="require_location"]');
    const officeCoords = document.querySelectorAll('[name="office_lat"], [name="office_lng"]');
    
    function toggleOfficeCoords() {
        officeCoords.forEach(input => {
            input.closest('.col-md-6').style.display = requireLocation.checked ? 'block' : 'none';
        });
    }
    
    requireLocation?.addEventListener('change', toggleOfficeCoords);
    toggleOfficeCoords();
});

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}