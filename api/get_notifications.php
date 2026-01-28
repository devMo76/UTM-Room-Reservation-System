<?php
// get_notifications.php
// Returns the count of unread notifications for the logged-in user
// Used to populate the notification badge

header('Content-Type: application/json; charset=utf-8');
error_reporting(0);
session_start();

// If user is not logged in, return zero notifications
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => true, 'count' => 0]);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Include database connection
$dbfile = __DIR__ . '/../includes/db_connect.php';
if (!file_exists($dbfile)) {
    echo json_encode(['success' => false, 'count' => 0, 'msg' => 'Server configuration missing']);
    exit;
}
require_once $dbfile;

if (!isset($conn) || !($conn instanceof mysqli)) {
    echo json_encode(['success' => false, 'count' => 0, 'msg' => 'Database connection not available']);
    exit;
}

// Count notifications for this user
// This includes: pending bookings status changes, approved/rejected bookings, etc.
$count = 0;

// Count recently updated bookings (last 7 days) where user hasn't seen the status change
// For now, we'll count pending bookings that have been updated
$sql = "SELECT COUNT(*) as cnt 
        FROM bookings 
        WHERE user_id = ? 
        AND status IN ('booked', 'rejected') 
        AND updated_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
        AND updated_at > created_at";

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $count = (int)$row['cnt'];
    }
    $stmt->close();
}

$conn->close();

echo json_encode(['success' => true, 'count' => $count]);
exit;
