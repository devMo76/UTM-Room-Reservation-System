/**
 * Admin Dashboard JavaScript
 * UTM Room Booking System
 */

'use strict';

// ============================================
// CONSTANTS
// ============================================

const TIME_SLOTS = [
    "08:00-08:50", "09:00-09:50", "10:00-10:50", "11:00-11:50",
    "12:00-12:50", "13:00-13:50", "14:00-14:50", "15:00-15:50",
    "16:00-16:50", "17:00-17:50", "18:00-18:50", "19:00-19:50",
    "20:00-20:50", "21:00-21:50", "22:00-22:50", "23:00-23:50"
];

const DAYS_OF_WEEK = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

// ============================================
// NOTIFICATION BADGE UPDATER
// ============================================

/**
 * Load and update notification counts
 */
async function loadNotificationCount() {
    try {
        const response = await fetch('api/get_notifications.php');
        if (!response.ok) return;
        
        const data = await response.json();
        if (data.success) {
            updateBadge('pending-badge', data.pending_approvals);
            updateBadge('problems-badge', data.active_problems);
            updateBadge('tech-badge', data.tech_pending);
        }
    } catch (error) {
        console.log('Notification fetch skipped');
    }
}

/**
 * Update a notification badge
 * @param {string} badgeId - Badge element ID
 * @param {number} count - Count to display
 */
function updateBadge(badgeId, count) {
    const badge = document.getElementById(badgeId);
    if (badge) {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    }
}

// ============================================
// SIDEBAR NAVIGATION
// ============================================

/**
 * Initialize sidebar navigation highlighting
 */
function initSidebarNavigation() {
    const currentPage = window.location.pathname.split('/').pop() || 'index-admin.php';
    const navLinks = document.querySelectorAll('.sidebar-menu a');
    
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });
}

// ============================================
// TIMETABLE UTILITIES
// ============================================

/**
 * Get week dates from a given date
 * @param {Date|string} date - Reference date
 * @returns {object} Monday and Sunday dates
 */
function getWeekDates(date) {
    const dateObj = new Date(date);
    const day = dateObj.getDay();
    
    const monday = new Date(dateObj);
    monday.setDate(dateObj.getDate() - (day === 0 ? 6 : day - 1));
    
    const sunday = new Date(monday);
    sunday.setDate(monday.getDate() + 6);
    
    return {
        monday,
        sunday,
        mondayISO: monday.toISOString().split('T')[0],
        sundayISO: sunday.toISOString().split('T')[0]
    };
}

/**
 * Parse time slots string to array of objects
 * @param {string} slotsStr - Comma-separated time slots
 * @returns {Array} Array of {start, end} objects
 */
function parseTimeSlots(slotsStr) {
    if (!slotsStr) return [];
    
    return slotsStr.split(',').map(s => {
        const parts = s.trim().split('-');
        if (parts.length === 2) {
            return { start: parts[0], end: parts[1] };
        }
        return null;
    }).filter(Boolean);
}

/**
 * Check if a time slot is within a range
 * @param {string} slotStart - Slot start time
 * @param {string} rangeStart - Range start time
 * @param {string} rangeEnd - Range end time
 * @returns {boolean}
 */
function isSlotInRange(slotStart, rangeStart, rangeEnd) {
    return slotStart >= rangeStart && slotStart < rangeEnd;
}

// ============================================
// DATA TABLE PAGINATION
// ============================================

/**
 * Initialize pagination for a table
 * @param {string} tableSelector - Table selector
 * @param {string} paginationSelector - Pagination container selector
 * @param {number} rowsPerPage - Rows per page
 */
function initTablePagination(tableSelector, paginationSelector, rowsPerPage = 10) {
    const table = document.querySelector(tableSelector + ' tbody');
    if (!table) return;
    
    const rows = Array.from(table.querySelectorAll('tr'));
    const paginationContainer = document.querySelector(paginationSelector);
    
    if (rows.length === 0 || !paginationContainer) return;
    
    // Check for empty/loading state
    if (rows[0].querySelector('.loading-cell') || rows[0].querySelector('.empty-state')) {
        paginationContainer.style.display = 'none';
        return;
    }
    
    let currentPage = 1;
    const pageCount = Math.ceil(rows.length / rowsPerPage);
    
    function displayRows(page) {
        const start = (page - 1) * rowsPerPage;
        const end = start + rowsPerPage;
        
        rows.forEach((row, index) => {
            row.style.display = (index >= start && index < end) ? '' : 'none';
        });
    }
    
    function renderPagination() {
        if (pageCount <= 1) {
            paginationContainer.style.display = 'none';
            return;
        }
        
        paginationContainer.innerHTML = '';
        paginationContainer.style.display = 'flex';
        
        // Previous button
        const prevBtn = createPageButton('<i class="fa-solid fa-chevron-left"></i>', 
            currentPage > 1, 
            () => { currentPage--; update(); }
        );
        paginationContainer.appendChild(prevBtn);
        
        // Page numbers
        for (let i = 1; i <= pageCount; i++) {
            const btn = createPageButton(i, true, () => { currentPage = i; update(); });
            if (i === currentPage) btn.classList.add('active');
            paginationContainer.appendChild(btn);
        }
        
        // Next button
        const nextBtn = createPageButton('<i class="fa-solid fa-chevron-right"></i>',
            currentPage < pageCount,
            () => { currentPage++; update(); }
        );
        paginationContainer.appendChild(nextBtn);
    }
    
    function createPageButton(content, enabled, onClick) {
        const btn = document.createElement('button');
        btn.className = 'page-btn';
        btn.innerHTML = content;
        btn.disabled = !enabled;
        if (enabled) btn.onclick = onClick;
        return btn;
    }
    
    function update() {
        displayRows(currentPage);
        renderPagination();
    }
    
    update();
}

// ============================================
// FORM VALIDATION
// ============================================

/**
 * Validate required fields in a form
 * @param {HTMLFormElement} form - Form to validate
 * @returns {boolean} True if valid
 */
function validateForm(form) {
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            field.classList.add('error');
            
            // Remove error class on input
            field.addEventListener('input', function handler() {
                this.classList.remove('error');
                this.removeEventListener('input', handler);
            });
        }
    });
    
    return isValid;
}

// ============================================
// INITIALIZATION
// ============================================

document.addEventListener('DOMContentLoaded', () => {
    // Initialize sidebar
    initSidebarNavigation();
    
    // Load notifications (if available)
    if (typeof loadNotificationCount === 'function') {
        loadNotificationCount();
        // Refresh every 30 seconds
        setInterval(loadNotificationCount, 30000);
    }
    
    // Initialize any data tables with pagination
    const dataTables = document.querySelectorAll('[data-pagination]');
    dataTables.forEach(table => {
        const paginationContainer = table.dataset.pagination;
        const rowsPerPage = parseInt(table.dataset.rowsPerPage) || 10;
        initTablePagination('#' + table.id, paginationContainer, rowsPerPage);
    });
});

// ============================================
// EXPORT FOR MODULE USAGE
// ============================================

if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        TIME_SLOTS,
        DAYS_OF_WEEK,
        loadNotificationCount,
        updateBadge,
        initSidebarNavigation,
        getWeekDates,
        parseTimeSlots,
        isSlotInRange,
        initTablePagination,
        validateForm
    };
}
