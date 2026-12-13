/**
 * Attendance - Daily JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));

    const allEmployees = document.getElementById('holidayScopeAll');
    const employeeChoices = document.querySelectorAll('.holiday-employee-choice');
    if (allEmployees) {
        allEmployees.addEventListener('change', function() {
            if (this.checked) employeeChoices.forEach(choice => { choice.checked = false; });
        });
        employeeChoices.forEach(choice => {
            choice.addEventListener('change', function() {
                if (this.checked) allEmployees.checked = false;
            });
        });
    }
});
