<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$adminUsername = trim((string) getenv('SETUP_ADMIN_USERNAME'));
$adminEmail = trim((string) getenv('SETUP_ADMIN_EMAIL'));
$adminPassword = getenv('SETUP_ADMIN_PASSWORD');

if ($adminUsername === '' || $adminEmail === '' || $adminPassword === false || $adminPassword === '') {
    fwrite(STDERR, "Set SETUP_ADMIN_USERNAME, SETUP_ADMIN_EMAIL, and SETUP_ADMIN_PASSWORD.\n");
    exit(1);
}

if (strlen($adminUsername) > 50 || strlen($adminEmail) > 100 || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Enter a username of up to 50 bytes and a valid email address of up to 100 bytes.\n");
    exit(1);
}

if (strlen($adminPassword) > 72) {
    fwrite(STDERR, "The password must be at most 72 bytes for bcrypt.\n");
    exit(1);
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require __DIR__ . '/../includes/db_connect.php';

    $hash = password_hash($adminPassword, PASSWORD_BCRYPT);
    $stmt = $conn->prepare(
        "INSERT INTO users (username, Fullname, Email, password_hash, User_Type)
         VALUES (?, ?, ?, ?, 'SuperAdmin')"
    );
    $stmt->bind_param('ssss', $adminUsername, $adminUsername, $adminEmail, $hash);
    $stmt->execute();
} catch (mysqli_sql_exception $error) {
    $message = $error->getCode() === 1062
        ? 'That username or email already exists.'
        : 'Could not create the administrator. Check the database settings and schema.';
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Administrator created.\n");
