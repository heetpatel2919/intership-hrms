/**
 * Employee Form JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
    
    // Update initials preview
    const firstNameInput = document.getElementById('first_name');
    const lastNameInput = document.getElementById('last_name');
    const initialsPreview = document.getElementById('previewInitials');
    
    function updateInitials() {
        if (!initialsPreview) return;
        const first = firstNameInput?.value || '';
        const last = lastNameInput?.value || '';
        const initials = (first[0] || '') + (last[0] || '');
        initialsPreview.textContent = initials.toUpperCase() || '?';
    }
    
    firstNameInput?.addEventListener('input', updateInitials);
    lastNameInput?.addEventListener('input', updateInitials);
    
    // Photo preview
    const photoInput = document.getElementById('profile_photo');
    const photoPreview = document.getElementById('photoPreview');
    
    photoInput?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file && photoPreview) {
            const reader = new FileReader();
            reader.onload = function(e) {
                photoPreview.style.backgroundImage = `url(${e.target.result})`;
                photoPreview.innerHTML = '';
            };
            reader.readAsDataURL(file);
        }
    });
    
    // Filter designations by department
    const departmentSelect = document.getElementById('department_id');
    const designationSelect = document.getElementById('designation_id');
    
    function filterDesignations() {
        if (!departmentSelect || !designationSelect) return;
        
        const deptId = departmentSelect.value;
        
        Array.from(designationSelect.options).forEach(option => {
            if (option.value === '') return;
            const optionDept = option.dataset.department;
            option.style.display = !deptId || optionDept == deptId ? '' : 'none';
            
            // Auto-select first visible option if current is hidden
            if (!deptId || optionDept == deptId) {
                if (!designationSelect.value || designationSelect.options[designationSelect.selectedIndex].style.display === 'none') {
                    designationSelect.value = option.value;
                }
            }
        });
        
        // Reset if current selection is hidden
        if (designationSelect.value && designationSelect.options[designationSelect.selectedIndex].style.display === 'none') {
            designationSelect.value = '';
        }
    }
    
    departmentSelect?.addEventListener('change', filterDesignations);
    filterDesignations();
});