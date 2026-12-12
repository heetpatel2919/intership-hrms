/**
 * Payroll - Generate JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
    
    // Toggle select all checkboxes
    window.toggleAll = function(select) {
        document.querySelectorAll('.empCheckbox:not(:disabled)').forEach(cb => {
            cb.checked = select;
        });
        updateSelectedCount();
    };
    
    function updateSelectedCount() {
        const count = document.querySelectorAll('.empCheckbox:checked').length;
        const countEl = document.getElementById('selectedCount');
        const btn = document.getElementById('generateBtn');
        if (countEl) countEl.textContent = count;
        if (btn) btn.disabled = count === 0;
    }
    
    window.toggleCheckboxes = function(checked) {
        document.querySelectorAll('.empCheckbox:not(:disabled)').forEach(cb => {
            cb.checked = checked;
        });
        updateSelectedCount();
    };
    
    // Initialize
    updateSelectedCount();
});