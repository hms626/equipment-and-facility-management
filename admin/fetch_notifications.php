<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT id, equipment_id, notification_type, title, message, created_at 
    FROM admin_notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$admin_notifications = [];
while ($row = $result->fetch_assoc()) {
    $admin_notifications[] = $row;
}

echo json_encode($admin_notifications);
