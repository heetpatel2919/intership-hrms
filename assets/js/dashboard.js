/**
 * Dashboard JavaScript
 * HRMS - Human Resource Management System
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
    
    // Auto-refresh dashboard stats every 60 seconds
    setInterval(() => {
        if (!document.hidden) {
            refreshDashboardStats();
        }
    }, 60000);
});

async function refreshDashboardStats() {
    try {
        const response = await fetch(HRMS.baseUrl + '/dashboard.php?ajax=stats', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });
        
        if (response.ok) {
            const data = await response.json();
            if (data.success && data.stats) {
                updateStatCards(data.stats);
            }
        }
    } catch (error) {
        console.warn('Failed to refresh dashboard stats:', error);
    }
}

function updateStatCards(stats) {
    // Update stat cards if they exist
    Object.entries(stats).forEach(([key, value]) => {
        const el = document.getElementById('stat-' + key);
        if (el) {
            el.textContent = value;
        }
    });
}

// Handle print report
function printReport() {
    window.print();
}