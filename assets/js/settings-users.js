/**
 * Settings - Users JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
});

function editUser(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_status').checked = user.status === 'active';
    
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}

function resetPassword(userId) {
    if (confirm('Reset password for this user? A temporary password will be generated and displayed.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?= APP_URL ?>/settings/user-reset-password.php';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?= CSRF_TOKEN ?>">
            <input type="hidden" name="id" value="${userId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}