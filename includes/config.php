<?php
/**
 * Application Configuration
 * 
 * This file loads environment variables and defines application-wide constants.
 * Credentials are loaded from .env file for security.
 */

// Define the manual env loader first (needed before we try anything else)
function loadEnvManually(string $file): void {
    if (!file_exists($file)) return;
    
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) continue;
        
        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remove quotes if present
            if ((substr($value, 0, 1) === '"' && substr($value, -1) === '"') ||
                (substr($value, 0, 1) === "'" && substr($value, -1) === "'")) {
                $value = substr($value, 1, -1);
            }
            
            // Set as environment variable
            if (!empty($key)) {
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
}

// Load environment variables from .env file if available
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $dotenvLoaded = false;
    
    // Try to use Dotenv if available (via Composer)
    $autoloadFile = __DIR__ . '/../vendor/autoload.php';
    if (file_exists($autoloadFile)) {
        require_once $autoloadFile;
        
        // Check if Dotenv class exists before using it
        if (class_exists('Dotenv\\Dotenv')) {
            try {
                $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
                $dotenv->load();
                $dotenvLoaded = true;
            } catch (Exception $e) {
                // Error loading, will fall back to manual parsing
            }
        }
    }
    
    // Fall back to manual parsing if Dotenv not available or failed
    if (!$dotenvLoaded) {
        loadEnvManually($envFile);
    }
}

/**
 * Helper function to get environment variable with fallback
 */
function env(string $key, $default = null) {
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null) {
        return $default;
    }
    
    // Convert string booleans
    switch (strtolower($value)) {
        case 'true':
        case '(true)':
            return true;
        case 'false':
        case '(false)':
            return false;
        case 'null':
        case '(null)':
            return null;
    }
    
    return $value;
}

// Mail Configuration
define('MAIL_HOST', env('MAIL_HOST', 'smtp.gmail.com'));
define('MAIL_PORT', (int) env('MAIL_PORT', 587));
define('MAIL_USERNAME', env('MAIL_USERNAME', ''));
define('MAIL_PASSWORD', env('MAIL_PASSWORD', ''));
define('MAIL_FROM', env('MAIL_USERNAME', '')); // Usually same as username
define('MAIL_FROM_NAME', env('MAIL_FROM_NAME', 'UTM Room Booking'));
define('MAIL_ENCRYPTION', env('MAIL_ENCRYPTION', 'tls'));

// Database Configuration
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', 'room_reservation_db'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

// Application Settings
define('SITE_URL', env('SITE_URL', 'http://localhost/Roomreserve_New_Structure'));
define('BASE_URL', SITE_URL);
define('ADMIN_EMAIL', env('ADMIN_EMAIL', ''));

// Token expiration in seconds (default: 1 hour)
define('RESET_TOKEN_EXPIRY', 60 * 60);

// Debug flag
define('APP_DEBUG', env('APP_DEBUG', false));
define('MAIL_DEBUG', APP_DEBUG);

// Build dynamic site base URL (for email links, etc.)
if (!defined('SITE_BASE_URL')) {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('SITE_BASE_URL', $protocol . $host . dirname($_SERVER['PHP_SELF'] ?? ''));
}
