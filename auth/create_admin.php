<?php
/**
 * Create Admin User Script
 * WARNING: This file should be removed after initial setup or protected
 */
require __DIR__ . '/../includes/db_connect.php';

$username = 'superadmin';
$email = 'superadmin@utm.my';
$password = 'Admin123*';
$hashed_password = password_hash($password, PASSWORD_BCRYPT);
$User_Type = 'Admin';

// Use prepared statement to prevent SQL injection
$stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, User_Type) VALUES (?, ?, ?, ?)");
if ($stmt) {
    $stmt->bind_param("ssss", $username, $email, $hashed_password, $User_Type);
    
    if ($stmt->execute()) {
        echo "Admin user created successfully!";
    } else {
        error_log("Create admin error: " . $stmt->error);
        echo "Error creating admin user.";
    }
    $stmt->close();
} else {
    error_log("Prepare statement error: " . $conn->error);
    echo "Database error occurred.";
}

$conn->close();
?>
