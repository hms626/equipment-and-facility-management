<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/notification_functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $notification_id = (int)($data['notification_id'] ?? 0);
    $user_id = $_SESSION['user_id'] ?? 0;
    
    if ($notification_id > 0 && $user_id > 0) {
        markNotificationAsRead($conn, $notification_id, $user_id);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

