<?php
/**
 * Database Connection
 * 
 * Establishes connection to MySQL database and handles remember-me authentication.
 * Database credentials are loaded from environment variables via config.php.
 */

// Load configuration if not already loaded
if (!defined('DB_HOST')) {
    require_once __DIR__ . '/config.php';
}

// Database connection using environment variables
$servername = DB_HOST;
$username = DB_USER;
$password = DB_PASS;
$dbname = DB_NAME;

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // Log error but don't expose details to users
    error_log("Database connection failed: " . $conn->connect_error);
    
    if (defined('APP_DEBUG') && APP_DEBUG) {
        die("Connection failed: " . $conn->connect_error);
    } else {
        die("A database error occurred. Please try again later.");
    }
}

// Set charset to utf8mb4 for proper unicode support
$conn->set_charset("utf8mb4");

// Handle remember-me cookie for auto-login
// Only process if session is not already logged in
if (session_status() === PHP_SESSION_NONE) {
    // Session not started yet, will be handled by the calling script
} elseif (empty($_SESSION["loggedin"]) && isset($_COOKIE['remember_me'])) {
    $token = $_COOKIE['remember_me'];
    $token_hash = hash('sha256', $token);

    $sql = "SELECT id, username, Fullname, Email, User_Type FROM users WHERE remember_token = ? AND remember_token_expiry > NOW()";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $token_hash);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $row = $result->fetch_assoc()) {
            $_SESSION["loggedin"] = true;
            $_SESSION["id"] = $row['id'];
            $_SESSION["User_ID"] = $row['id'];
            $_SESSION["username"] = $row['username'];
            $_SESSION["Fullname"] = $row['Fullname'];
            $_SESSION["Email"] = $row['Email'];
            $_SESSION["User_Type"] = $row['User_Type'];
        }
        $stmt->close();
    }
}
