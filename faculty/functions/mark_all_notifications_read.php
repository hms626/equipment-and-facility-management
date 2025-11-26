<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/notification_functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'] ?? 0;
    
    if ($user_id > 0) {
        markAllNotificationsAsRead($conn, $user_id);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

