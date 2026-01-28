<?php
/**
 * Create User Script
 * WARNING: This file should be removed after initial setup or protected
 */
require __DIR__ . '/../includes/db_connect.php';

$username = 'user';
$password = 'user1234';
$hashed_password = password_hash($password, PASSWORD_BCRYPT);

// Use prepared statement to prevent SQL injection
$stmt = $conn->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
if ($stmt) {
    $stmt->bind_param("ss", $username, $hashed_password);
    
    if ($stmt->execute()) {
        echo "User created successfully!";
    } else {
        error_log("Create user error: " . $stmt->error);
        echo "Error creating user.";
    }
    $stmt->close();
} else {
    error_log("Prepare statement error: " . $conn->error);
    echo "Database error occurred.";
}

$conn->close();
?>
