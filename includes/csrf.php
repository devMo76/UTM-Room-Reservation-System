<?php
/**
 * CSRF Protection Module
 * 
 * This module provides functions to generate and validate CSRF tokens
 * to protect forms against Cross-Site Request Forgery attacks.
 */

/**
 * Generate a CSRF token and store it in the session
 * 
 * @return string The generated CSRF token
 */
function csrf_generate_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Generate a new token if one doesn't exist or has expired
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_token_time']) || 
        (time() - $_SESSION['csrf_token_time']) > 3600) { // Token expires after 1 hour
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Get the current CSRF token (generates one if needed)
 * 
 * @return string The current CSRF token
 */
function csrf_get_token(): string {
    return csrf_generate_token();
}

/**
 * Generate a hidden input field with the CSRF token
 * 
 * @return string HTML hidden input with CSRF token
 */
function csrf_input_field(): string {
    $token = csrf_get_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Generate a meta tag with the CSRF token (for AJAX requests)
 * 
 * @return string HTML meta tag with CSRF token
 */
function csrf_meta_tag(): string {
    $token = csrf_get_token();
    return '<meta name="csrf-token" content="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validate a CSRF token
 * 
 * @param string|null $token The token to validate (defaults to $_POST['csrf_token'])
 * @return bool True if the token is valid, false otherwise
 */
function csrf_validate_token(?string $token = null): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Get token from POST if not provided
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }
    
    // Check if session token exists
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    
    // Check if token has expired (1 hour)
    if (empty($_SESSION['csrf_token_time']) || (time() - $_SESSION['csrf_token_time']) > 3600) {
        return false;
    }
    
    // Use hash_equals to prevent timing attacks
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Verify CSRF token and exit with error if invalid
 * Use this at the start of form processing scripts
 * 
 * @param string $error_message Custom error message (optional)
 * @return void
 */
function csrf_verify_or_die(string $error_message = 'Invalid security token. Please refresh the page and try again.'): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_validate_token()) {
        http_response_code(403);
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error_message]);
        } else {
            echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8');
        }
        exit;
    }
}

/**
 * Regenerate CSRF token (call after successful form submission for extra security)
 * 
 * @return string The new CSRF token
 */
function csrf_regenerate_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token_time'] = time();
    
    return $_SESSION['csrf_token'];
}
