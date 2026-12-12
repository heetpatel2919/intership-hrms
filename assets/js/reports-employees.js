/**
 * Reports - Employees JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
    
    // Print report
    window.printReport = function() {
        window.print();
    };
    
    // Export to CSV
    window.exportReport = function(type) {
        window.location.href = '<?= APP_URL ?>/reports/export.php?type=employee&type2=' + type;
    };
});