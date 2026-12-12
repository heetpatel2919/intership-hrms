/**
 * HRMS Application JavaScript
 * Human Resource Management System
 */

// Global configuration
const HRMS = {
    baseUrl: document.querySelector('meta[name="app-url"]')?.content || window.location.origin,
    csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',
    
    // API endpoints
    endpoints: {
        checkIn: '/attendance/api/checkin.php',
        checkOut: '/attendance/api/checkout.php',
        todayAttendance: '/attendance/api/today.php',
    }
};

// ========================================
// Utility Functions
// ========================================

/**
 * Show toast notification
 */
function showToast(message, type = 'success', duration = 5000) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    
    const icons = {
        success: 'bi-check-circle-fill text-success',
        error: 'bi-x-circle-fill text-danger',
        warning: 'bi-exclamation-triangle-fill text-warning',
        info: 'bi-info-circle-fill text-info'
    };
    
    const bgClass = {
        success: 'bg-success text-white',
        error: 'bg-danger text-white',
        warning: 'bg-warning text-dark',
        info: 'bg-info text-white'
    };
    
    const toast = document.createElement('div');
    toast.className = `toast ${bgClass[type]} align-items-center border-0`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body d-flex align-items-center gap-2">
                <i class="bi ${icons[type]} fs-5"></i>
                <span>${escapeHtml(message)}</span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;
    
    container.appendChild(toast);
    
    const bsToast = new bootstrap.Toast(toast, { delay: duration });
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
}

/**
 * Escape HTML
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Make AJAX request
 */
async function apiRequest(url, options = {}) {
    const defaultOptions = {
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': HRMS.csrfToken,
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin'
    };
    
    const mergedOptions = {
        ...defaultOptions,
        ...options,
        headers: {
            ...defaultOptions.headers,
            ...(options.headers || {})
        }
    };
    
    try {
        const response = await fetch(HRMS.baseUrl + url, mergedOptions);
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.message || 'Request failed');
        }
        
        return data;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

/**
 * Confirm dialog
 */
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

/**
 * Format currency
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        minimumFractionDigits: 2
    }).format(amount);
}

/**
 * Format date
 */
function formatDate(dateStr, options = {}) {
    if (!dateStr) return '-';
    const defaultOptions = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateStr).toLocaleDateString('en-IN', { ...defaultOptions, ...options });
}

/**
 * Format datetime
 */
function formatDateTime(dateStr) {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleString('en-IN', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

/**
 * Debounce function
 */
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

// ========================================
// Sidebar Functionality
// ========================================

function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const mainWrapper = document.querySelector('.main-wrapper');
    
    // Desktop toggle (collapse/expand)
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            mainWrapper.classList.toggle('expanded');
            
            // Save preference
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });
    }
    
    // Mobile toggle (show/hide)
    if (mobileSidebarToggle) {
        mobileSidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            sidebarOverlay.classList.toggle('show');
            document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
        });
    }
    
    // Close on overlay click
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }
    
    // Restore collapsed state
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        sidebar.classList.add('collapsed');
        mainWrapper.classList.add('expanded');
    }
    
    // Close mobile sidebar on link click
    sidebar.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 992) {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });
    
    // Handle resize
    window.addEventListener('resize', debounce(() => {
        if (window.innerWidth >= 992) {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    }, 250));
}

// ========================================
// Form Handling
// ========================================

function initForms() {
    // Auto-submit forms with data-auto-submit
    document.querySelectorAll('form[data-auto-submit]').forEach(form => {
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('change', debounce(() => {
                if (form.checkValidity()) {
                    form.submit();
                }
            }, 300));
        });
    });
    
    // Confirm delete buttons
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const message = btn.dataset.confirm || 'Are you sure?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
    
    // Toggle password visibility
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.target;
            const input = document.getElementById(targetId);
            if (input) {
                input.type = input.type === 'password' ? 'text' : 'password';
                btn.innerHTML = input.type === 'password' 
                    ? '<i class="bi bi-eye"></i>' 
                    : '<i class="bi bi-eye-slash"></i>';
            }
        });
    });
}

// ========================================
// Table Enhancements
// ========================================

function initTables() {
    // Sortable tables
    document.querySelectorAll('.table-sortable th[data-sort]').forEach(th => {
        th.style.cursor = 'pointer';
        th.addEventListener('click', () => {
            const table = th.closest('table');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const column = th.cellIndex;
            const isAsc = th.classList.contains('sort-asc');
            
            // Update headers
            table.querySelectorAll('th').forEach(h => {
                h.classList.remove('sort-asc', 'sort-desc');
                h.querySelector('.sort-icon')?.remove();
            });
            
            th.classList.add(isAsc ? 'sort-desc' : 'sort-asc');
            const icon = document.createElement('i');
            icon.className = `sort-icon bi bi-chevron-${isAsc ? 'down' : 'up'} ms-1`;
            th.appendChild(icon);
            
            // Sort rows
            rows.sort((a, b) => {
                const aVal = a.cells[column].textContent.trim();
                const bVal = b.cells[column].textContent.trim();
                
                // Try numeric comparison
                const aNum = parseFloat(aVal.replace(/[^\d.-]/g, ''));
                const bNum = parseFloat(bVal.replace(/[^\d.-]/g, ''));
                
                if (!isNaN(aNum) && !isNaN(bNum)) {
                    return isAsc ? bNum - aNum : aNum - bNum;
                }
                
                return isAsc 
                    ? bVal.localeCompare(aVal) 
                    : aVal.localeCompare(bVal);
            });
            
            rows.forEach(row => tbody.appendChild(row));
        });
    });
    
    // Row click navigation
    document.querySelectorAll('table[data-row-link] tbody tr').forEach(row => {
        row.style.cursor = 'pointer';
        row.addEventListener('click', (e) => {
            // Don't navigate if clicking on button/link
            if (e.target.closest('a, button, .btn, input, select')) return;
            
            const url = row.dataset.href;
            if (url) {
                window.location.href = url;
            }
        });
    });
}

// ========================================
// Modal Helpers
// ========================================

function showModal(modalId, data = {}) {
    const modalEl = document.getElementById(modalId);
    if (!modalEl) return;
    
    // Populate data attributes
    Object.entries(data).forEach(([key, value]) => {
        const input = modalEl.querySelector(`[name="${key}"]`);
        if (input) {
            if (input.type === 'checkbox' || input.type === 'radio') {
                input.checked = input.value == value;
            } else {
                input.value = value;
            }
        }
    });
    
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
    
    return modal;
}

function hideModal(modalId) {
    const modalEl = document.getElementById(modalId);
    if (modalEl) {
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
    }
}

// ========================================
// Attendance Check-in/out
// ========================================

async function handleCheckIn() {
    const btn = document.getElementById('checkInBtn');
    if (!btn) return;
    
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Checking in...';
    
    try {
        const result = await apiRequest(HRMS.endpoints.checkIn, { method: 'POST' });
        showToast(result.message || 'Checked in successfully', 'success');
        
        // Update UI
        updateAttendanceUI(result.data);
    } catch (error) {
        showToast(error.message || 'Check-in failed', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-box-arrow-in-right me-1"></i> Check In';
    }
}

async function handleCheckOut() {
    const btn = document.getElementById('checkOutBtn');
    if (!btn) return;
    
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Checking out...';
    
    try {
        const result = await apiRequest(HRMS.endpoints.checkOut, { method: 'POST' });
        showToast(result.message || 'Checked out successfully', 'success');
        
        // Update UI
        updateAttendanceUI(result.data);
    } catch (error) {
        showToast(error.message || 'Check-out failed', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-box-arrow-right me-1"></i> Check Out';
    }
}

function updateAttendanceUI(data) {
    // Update status badge
    const statusEl = document.getElementById('attendanceStatus');
    if (statusEl && data.status) {
        statusEl.innerHTML = getStatusBadge(data.status);
    }
    
    // Update check-in/out times
    if (data.check_in) {
        const el = document.getElementById('checkInTime');
        if (el) el.textContent = formatDateTime(data.check_in);
    }
    
    if (data.check_out) {
        const el = document.getElementById('checkOutTime');
        if (el) el.textContent = formatDateTime(data.check_out);
    }
    
    // Toggle buttons
    const checkInBtn = document.getElementById('checkInBtn');
    const checkOutBtn = document.getElementById('checkOutBtn');
    
    if (data.status === 'present' || data.status === 'late') {
        if (checkInBtn) checkInBtn.style.display = 'none';
        if (checkOutBtn) checkOutBtn.style.display = 'inline-block';
    } else if (data.check_out) {
        if (checkInBtn) checkInBtn.style.display = 'none';
        if (checkOutBtn) checkOutBtn.style.display = 'none';
    }
}

function getStatusBadge(status) {
    const badges = {
        present: '<span class="badge bg-success">Present</span>',
        absent: '<span class="badge bg-danger">Absent</span>',
        late: '<span class="badge bg-warning text-dark">Late</span>',
        half_day: '<span class="badge bg-info">Half Day</span>',
        on_leave: '<span class="badge bg-primary">On Leave</span>'
    };
    return badges[status] || `<span class="badge bg-secondary">${status}</span>`;
}

// ========================================
// Data Tables (Simple Client-side)
// ========================================

function initDataTable(tableId, options = {}) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const tbody = table.querySelector('tbody');
    const searchInput = document.getElementById(options.searchInput || `${tableId}Search`);
    const filterSelects = document.querySelectorAll(`[data-filter-for="${tableId}"]`);
    const paginationContainer = document.getElementById(options.pagination || `${tableId}Pagination`);
    const perPage = options.perPage || 10;
    
    let currentPage = 1;
    let filteredRows = Array.from(tbody.querySelectorAll('tr'));
    
    function filter() {
        const searchTerm = searchInput?.value.toLowerCase() || '';
        const filters = {};
        
        filterSelects.forEach(select => {
            if (select.value) {
                filters[select.dataset.filterColumn] = select.value;
            }
        });
        
        filteredRows = Array.from(tbody.querySelectorAll('tr')).filter(row => {
            // Search filter
            if (searchTerm) {
                const text = row.textContent.toLowerCase();
                if (!text.includes(searchTerm)) return false;
            }
            
            // Column filters
            for (const [col, value] of Object.entries(filters)) {
                const cell = row.cells[col];
                if (cell && cell.textContent.trim() !== value) return false;
            }
            
            return true;
        });
        
        currentPage = 1;
        render();
    }
    
    function render() {
        const start = (currentPage - 1) * perPage;
        const end = start + perPage;
        const rows = filteredRows;
        
        tbody.querySelectorAll('tr').forEach((row, index) => {
            row.style.display = (index >= start && index < end) ? '' : 'none';
        });
        
        renderPagination(rows.length);
    }
    
    function renderPagination(total) {
        if (!paginationContainer) return;
        
        const totalPages = Math.ceil(total / perPage);
        if (totalPages <= 1) {
            paginationContainer.innerHTML = '';
            return;
        }
        
        let html = '<nav><ul class="pagination pagination-sm justify-content-center">';
        
        // Previous
        html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${currentPage - 1}">&laquo;</a>
        </li>`;
        
        // Pages
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
                html += `<li class="page-item ${i === currentPage ? 'active' : ''}">
                    <a class="page-link" href="#" data-page="${i}">${i}</a>
                </li>`;
            } else if (i === currentPage - 2 || i === currentPage + 2) {
                html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }
        
        // Next
        html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${currentPage + 1}">&raquo;</a>
        </li>`;
        
        html += '</ul></nav>';
        paginationContainer.innerHTML = html;
        
        // Add click handlers
        paginationContainer.querySelectorAll('.page-link[data-page]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = parseInt(link.dataset.page);
                if (page >= 1 && page <= totalPages && page !== currentPage) {
                    currentPage = page;
                    render();
                }
            });
        });
    }
    
    // Event listeners
    if (searchInput) {
        searchInput.addEventListener('input', debounce(filter, 300));
    }
    
    filterSelects.forEach(select => {
        select.addEventListener('change', filter);
    });
    
    // Initial render
    render();
}

// ========================================
// Print Functionality
// ========================================

function printReport(title = 'Report') {
    const printContent = document.getElementById('printContent');
    if (!printContent) {
        window.print();
        return;
    }
    
    const originalContent = document.body.innerHTML;
    const printWindow = window.open('', '_blank');
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>${escapeHtml(title)}</title>
            <link href="${HRMS.baseUrl}/assets/css/app.css" rel="stylesheet">
            <style>
                @media print {
                    .no-print { display: none !important; }
                    .card { border: 1px solid #dee2e6; }
                    .table { font-size: 11px; }
                }
            </style>
        </head>
        <body onload="window.print(); window.close();">
            ${printContent.outerHTML}
        </body>
        </html>
    `);
    
    printWindow.document.close();
}

// ========================================
// Export to CSV
// ========================================

function exportTableToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const rows = table.querySelectorAll('tr');
    const csv = [];
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        const rowData = [];
        cols.forEach((col, index) => {
            // Skip action columns
            if (col.classList.contains('no-export')) return;
            let text = col.textContent.trim();
            // Escape quotes
            text = text.replace(/"/g, '""');
            // Wrap in quotes if contains comma or newline
            if (text.includes(',') || text.includes('\n') || text.includes('"')) {
                text = `"${text}"`;
            }
            rowData.push(text);
        });
        csv.push(rowData.join(','));
    });
    
    const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
    URL.revokeObjectURL(link.href);
}

// ========================================
// Initialize on DOM Ready
// ========================================

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initForms();
    initTables();

    const appBackButton = document.getElementById('appBackButton');
    const hasPageSpecificBackLink = Array.from(document.querySelectorAll('.page-content a')).some(link =>
        link.querySelector('.bi-arrow-left') && /\bback\b/i.test(link.textContent)
    );
    if (appBackButton && hasPageSpecificBackLink) {
        appBackButton.hidden = true;
    }
    appBackButton?.addEventListener('click', () => {
        let canGoBackWithinApp = false;
        if (document.referrer) {
            try {
                canGoBackWithinApp = new URL(document.referrer).origin === window.location.origin;
            } catch (error) {
                canGoBackWithinApp = false;
            }
        }
        if (canGoBackWithinApp && window.history.length > 1) {
            window.history.back();
        } else {
            window.location.assign(`${HRMS.baseUrl}/dashboard.php`);
        }
    });
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(el => new bootstrap.Tooltip(el));
    
    // Initialize popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(el => new bootstrap.Popover(el));
    
    // Auto-hide alerts after 5 seconds
    document.querySelectorAll('.alert-dismissible').forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        }, 5000);
    });
    
    // Handle AJAX forms
    document.querySelectorAll('form[data-ajax]').forEach(form => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn?.innerHTML;
            
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
            }
            
            try {
                const formData = new FormData(form);
                formData.append('csrf_token', HRMS.csrfToken);
                
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast(data.message || 'Saved successfully', 'success');
                    
                    if (data.redirect) {
                        setTimeout(() => window.location.href = data.redirect, 1000);
                    } else if (form.dataset.reload === 'true') {
                        setTimeout(() => window.location.reload(), 1000);
                    }
                    
                    const modal = bootstrap.Modal.getInstance(form.closest('.modal'));
                    if (modal) modal.hide();
                } else {
                    showToast(data.message || 'Operation failed', 'error');
                    
                    if (data.errors) {
                        Object.entries(data.errors).forEach(([field, message]) => {
                            const input = form.querySelector(`[name="${field}"]`);
                            if (input) {
                                input.classList.add('is-invalid');
                                let feedback = input.parentNode.querySelector('.invalid-feedback');
                                if (!feedback) {
                                    feedback = document.createElement('div');
                                    feedback.className = 'invalid-feedback';
                                    input.parentNode.appendChild(feedback);
                                }
                                feedback.textContent = message;
                            }
                        });
                    }
                }
            } catch (error) {
                showToast('An error occurred. Please try again.', 'error');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            }
        });
    });
    
    // Clear validation on input
    document.querySelectorAll('.form-control, .form-select').forEach(input => {
        input.addEventListener('input', () => {
            input.classList.remove('is-invalid');
            const feedback = input.parentNode.querySelector('.invalid-feedback');
            if (feedback) feedback.remove();
        });
    });
});

// ========================================
// Export for use in other scripts
// ========================================
window.HRMS = HRMS;
window.showToast = showToast;
window.apiRequest = apiRequest;
window.confirmAction = confirmAction;
window.formatCurrency = formatCurrency;
window.formatDate = formatDate;
window.formatDateTime = formatDateTime;
window.showModal = showModal;
window.hideModal = hideModal;
window.printReport = printReport;
window.exportTableToCSV = exportTableToCSV;
window.handleCheckIn = handleCheckIn;
window.handleCheckOut = handleCheckOut;
