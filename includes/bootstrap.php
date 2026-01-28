<?php
/**
 * Bootstrap File
 * 
 * This file handles all common initialization tasks:
 * - Session management
 * - Loading configuration
 * - Database connection
 * - Common includes
 * - Error handling setup
 * 
 * Include this file at the top of all PHP pages instead of individual includes.
 */

// Prevent direct access
if (basename($_SERVER['PHP_SELF']) === 'bootstrap.php') {
    http_response_code(403);
    exit('Direct access not allowed');
}

// Start output buffering
ob_start();

// Set error reporting based on environment
// Will be properly configured after loading config
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Set timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Configure session settings for security
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    
    // Use secure cookies if on HTTPS
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', 1);
    }
    
    session_start();
}

// Regenerate session ID periodically to prevent session fixation
if (!isset($_SESSION['_last_regeneration'])) {
    $_SESSION['_last_regeneration'] = time();
} elseif (time() - $_SESSION['_last_regeneration'] > 1800) { // 30 minutes
    session_regenerate_id(true);
    $_SESSION['_last_regeneration'] = time();
}

// Load configuration (includes environment loading)
require_once __DIR__ . '/config.php';

// Update error display based on debug mode
if (defined('APP_DEBUG') && APP_DEBUG) {
    ini_set('display_errors', 1);
}

// Load database connection
require_once __DIR__ . '/db_connect.php';

// Load helper functions
require_once __DIR__ . '/functions.php';

// Load CSRF protection
require_once __DIR__ . '/csrf.php';

// Load admin helpers if in admin context
if (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
    require_once __DIR__ . '/admin_helpers.php';
}

/**
 * Check if user is logged in
 * 
 * @return bool
 */
function is_logged_in(): bool {
    return !empty($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
}

/**
 * Check if current user is an admin
 * 
 * @return bool
 */
function is_admin(): bool {
    if (!is_logged_in()) return false;
    $userType = strtolower(trim($_SESSION['User_Type'] ?? ''));
    return in_array($userType, ['admin', 'superadmin', 'technical admin']);
}

/**
 * Check if current user is a super admin
 * 
 * @return bool
 */
function is_super_admin(): bool {
    if (!is_logged_in()) return false;
    $userType = strtolower(trim($_SESSION['User_Type'] ?? ''));
    $username = strtolower(trim($_SESSION['username'] ?? ''));
    return $userType === 'superadmin' || $username === 'superadmin';
}

/**
 * Check if current user is a technical admin
 * 
 * @return bool
 */
function is_tech_admin(): bool {
    if (!is_logged_in()) return false;
    $userType = strtolower(trim($_SESSION['User_Type'] ?? ''));
    return $userType === 'technical admin';
}

/**
 * Require user to be logged in, redirect to login if not
 * 
 * @param string $redirect_url URL to redirect to after login
 */
function require_login(string $redirect_url = '../loginterface.html'): void {
    if (!is_logged_in()) {
        header("Location: $redirect_url");
        exit;
    }
}

/**
 * Require user to be an admin, redirect if not
 * 
 * @param string $redirect_url URL to redirect to if not admin
 */
function require_admin(string $redirect_url = '../loginterface.html'): void {
    if (!is_admin()) {
        header("Location: $redirect_url");
        exit;
    }
}

/**
 * Get current user ID
 * 
 * @return int|null
 */
function get_user_id(): ?int {
    return $_SESSION['User_ID'] ?? $_SESSION['id'] ?? null;
}

/**
 * Get current user's full name
 * 
 * @return string
 */
function get_user_name(): string {
    return $_SESSION['Fullname'] ?? $_SESSION['username'] ?? 'User';
}

/**
 * Get current user's email
 * 
 * @return string
 */
function get_user_email(): string {
    return $_SESSION['Email'] ?? '';
}

/**
 * Get current user's type
 * 
 * @return string
 */
function get_user_type(): string {
    return $_SESSION['User_Type'] ?? 'Student';
}

/**
 * Flash message helper - set a message to display on next page load
 * 
 * @param string $message
 * @param string $type success|error|warning|info
 */
function flash(string $message, string $type = 'info'): void {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

/**
 * Get and clear flash message
 * 
 * @return array|null ['message' => string, 'type' => string] or null
 */
function get_flash(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $flash = [
            'message' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'info'
        ];
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        return $flash;
    }
    return null;
}

/**
 * Sanitize output for HTML display
 * 
 * @param string|null $string
 * @return string
 */
function h(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generate a URL relative to site root
 * 
 * @param string $path
 * @return string
 */
function url(string $path = ''): string {
    return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
}
