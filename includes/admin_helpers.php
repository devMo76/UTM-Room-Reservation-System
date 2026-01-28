<?php
/**
 * Admin Helper Functions
 * 
 * Contains shared functionality used across admin pages:
 * - Notification counters
 * - Admin role checks
 * - Common admin UI components
 */

/**
 * Get notification counts for admin dashboard
 * 
 * @param mysqli $conn Database connection
 * @param bool $isTechAdmin Whether current user is a Technical Admin
 * @return array ['tech_pending' => int, 'pending_approvals' => int, 'active_problems' => int]
 */
function get_admin_notification_counts(mysqli $conn, bool $isTechAdmin = false): array {
    $counts = [
        'tech_pending' => 0,
        'pending_approvals' => 0,
        'active_problems' => 0
    ];
    
    if ($isTechAdmin) {
        // Tech Admin: Count Pending Repair Sessions (Not Slots)
        $sql = "SELECT COUNT(DISTINCT COALESCE(linked_problem_id, session_id)) FROM bookings WHERE tech_token IS NOT NULL AND tech_status != 'Work Done'";
        $result = $conn->query($sql);
        if ($result) {
            $row = $result->fetch_row();
            $counts['tech_pending'] = intval($row[0]);
        }
    } else {
        // Admin: Count Pending Request Sessions
        $sql = "SELECT COUNT(DISTINCT session_id) FROM bookings WHERE status = 'pending'";
        $result = $conn->query($sql);
        if ($result) {
            $row = $result->fetch_row();
            $counts['pending_approvals'] = intval($row[0]);
        }
        
        // Admin: Count Active Problems
        $sql = "SELECT COUNT(*) FROM room_problems WHERE status != 'Resolved'";
        $result = $conn->query($sql);
        if ($result) {
            $row = $result->fetch_row();
            $counts['active_problems'] = intval($row[0]);
        }
    }
    
    return $counts;
}

/**
 * Get admin user details from session
 * 
 * @return array Admin details
 */
function get_admin_details(): array {
    $uType = trim($_SESSION['User_Type'] ?? '');
    $username = $_SESSION['username'] ?? '';
    
    return [
        'id' => $_SESSION['User_ID'] ?? $_SESSION['id'] ?? null,
        'name' => $_SESSION['Fullname'] ?? 'Admin',
        'email' => $_SESSION['Email'] ?? ($_SESSION['User_Type'] ?? 'Admin'),
        'username' => $username,
        'user_type' => $uType,
        'is_tech_admin' => (strcasecmp($uType, 'Technical Admin') === 0),
        'is_super_admin' => (strcasecmp($uType, 'SuperAdmin') === 0 || strtolower($username) === 'superadmin'),
        'initials' => strtoupper(substr($_SESSION['Fullname'] ?? 'A', 0, 1))
    ];
}

/**
 * Check if user has admin access
 * 
 * @return bool
 */
function check_admin_access(): bool {
    $uType = trim($_SESSION['User_Type'] ?? '');
    $allowed_types = ['Admin', 'Technical Admin', 'SuperAdmin'];
    
    foreach ($allowed_types as $type) {
        if (strcasecmp($uType, $type) === 0) {
            return true;
        }
    }
    
    return false;
}

/**
 * Render admin sidebar navigation
 * 
 * @param string $current_page The current page identifier
 * @param array $counts Notification counts
 * @param array $admin Admin details
 * @return string HTML for sidebar
 */
function render_admin_sidebar(string $current_page, array $counts, array $admin): string {
    $isTechAdmin = $admin['is_tech_admin'];
    $isSuperAdmin = $admin['is_super_admin'];
    
    $menu_items = [
        'dashboard' => ['icon' => 'fa-gauge-high', 'label' => 'Dashboard', 'href' => 'index-admin.php', 'badge' => null],
        'requests' => ['icon' => 'fa-inbox', 'label' => 'Requests', 'href' => 'reservation_request.php', 'badge' => $counts['pending_approvals'] ?: null, 'hide_for_tech' => true],
        'timetable' => ['icon' => 'fa-calendar-days', 'label' => 'Timetable', 'href' => 'admin_timetable.php', 'badge' => null],
        'recurring' => ['icon' => 'fa-rotate', 'label' => 'Recurring', 'href' => 'admin_recurring.php', 'badge' => null, 'hide_for_tech' => true],
        'logbook' => ['icon' => 'fa-book', 'label' => 'Logbook', 'href' => 'admin_logbook.php', 'badge' => null, 'hide_for_tech' => true],
        'reports' => ['icon' => 'fa-chart-pie', 'label' => 'Reports', 'href' => 'generate_reports.php', 'badge' => null],
        'problems' => ['icon' => 'fa-triangle-exclamation', 'label' => 'Problems', 'href' => 'admin_problems.php', 'badge' => $isTechAdmin ? ($counts['tech_pending'] ?: null) : ($counts['active_problems'] ?: null)],
        'users' => ['icon' => 'fa-users-gear', 'label' => 'Users', 'href' => 'manage_users.php', 'badge' => null, 'super_or_tech_only' => true]
    ];
    
    $html = '<ul class="sidebar-menu">';
    
    foreach ($menu_items as $key => $item) {
        // Skip items hidden for tech admins
        if ($isTechAdmin && !empty($item['hide_for_tech'])) continue;
        
        // Skip items only for super admin or tech admin
        if (!empty($item['super_or_tech_only']) && !$isSuperAdmin && !$isTechAdmin) continue;
        
        $active_class = ($current_page === $key) ? 'active' : '';
        $badge_html = $item['badge'] ? '<span class="nav-badge">' . intval($item['badge']) . '</span>' : '';
        
        $html .= sprintf(
            '<li><a href="%s" class="%s"><i class="fa-solid %s"></i> %s %s</a></li>',
            htmlspecialchars($item['href']),
            $active_class,
            htmlspecialchars($item['icon']),
            htmlspecialchars($item['label']),
            $badge_html
        );
    }
    
    $html .= '</ul>';
    
    return $html;
}

/**
 * Generate page loader HTML and JavaScript
 * 
 * @return string HTML/JS for page loader
 */
function render_page_loader(): string {
    return <<<'HTML'
<div id="page-loader" class="loader-overlay">
    <div class="spinner"></div>
</div>

<style>
.loader-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.8);
    z-index: 99999;
    display: flex;
    justify-content: center;
    align-items: center;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s ease;
}

.spinner {
    width: 50px;
    height: 50px;
    border: 5px solid #e5e7eb;
    border-top: 5px solid #800000;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.loader-overlay.active {
    opacity: 1;
    pointer-events: all;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const loader = document.getElementById('page-loader');
    
    setTimeout(() => {
        loader.classList.remove('active');
    }, 300);
    
    document.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            const target = this.getAttribute('target');
            
            if (!href || href.startsWith('#') || href.startsWith('javascript') || target === '_blank') return;
            
            loader.classList.add('active');
        });
    });
    
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function() {
            loader.classList.add('active');
        });
    });
});
</script>
HTML;
}

/**
 * Log admin action for audit trail
 * 
 * @param mysqli $conn Database connection
 * @param int $admin_id Admin user ID
 * @param string $action Action performed
 * @param string|null $target_type Type of target (booking, user, room, etc.)
 * @param int|null $target_id ID of target
 * @param string|null $details Additional details
 * @return bool Success status
 */
function log_admin_action(mysqli $conn, int $admin_id, string $action, ?string $target_type = null, ?int $target_id = null, ?string $details = null): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    
    $stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt) return false;
    
    $stmt->bind_param("ississ", $admin_id, $action, $target_type, $target_id, $details, $ip);
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}
