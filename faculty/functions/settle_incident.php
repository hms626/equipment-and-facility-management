<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/system_functions.php';
efms_require_login(['faculty']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$user_id = $_SESSION['user_id'];
$incident_id = isset($_POST['incident_id']) ? (int)$_POST['incident_id'] : 0;

if ($incident_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid incident ID']);
    exit;
}

// Verify incident belongs to user
$stmt = $conn->prepare("SELECT id, status FROM borrowing_incidents WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $incident_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$incident = $result->fetch_assoc();
$stmt->close();

if (!$incident) {
    echo json_encode(['success' => false, 'message' => 'Incident not found or access denied']);
    exit;
}

if ($incident['status'] === 'settled') {
    echo json_encode(['success' => false, 'message' => 'Incident is already settled']);
    exit;
}

// Update incident status to pending_settlement (admin will review)
$stmt = $conn->prepare("UPDATE borrowing_incidents SET status = 'pending_settlement', updated_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $incident_id);
$stmt->execute();
$stmt->close();

// Create notification for admins
$adminsQuery = $conn->query("SELECT id FROM users WHERE role = 'admin'");
if ($adminsQuery) {
    $userName = $_SESSION['fname'] . ' ' . $_SESSION['lname'];
    $title = "Incident Settlement Request";
    $message = "{$userName} has requested to mark incident #{$incident_id} as settled. Please review.";
    
    // Check if admin_notifications table exists
    $checkTable = $conn->query("SHOW TABLES LIKE 'admin_notifications'");
    if ($checkTable && $checkTable->num_rows > 0) {
        $notifStmt = $conn->prepare("INSERT INTO admin_notifications (equipment_id, user_id, notification_type, title, message, is_read, created_at) VALUES (0, ?, 'incident', ?, ?, 0, NOW())");
        while ($admin = $adminsQuery->fetch_assoc()) {
            $notifStmt->bind_param("iss", $admin['id'], $title, $message);
            $notifStmt->execute();
        }
        $notifStmt->close();
    }
}

// Create notification for user
require_once __DIR__ . '/../../includes/notification_functions.php';
if (function_exists('createUserNotification')) {
    createUserNotification(
        $conn,
        $user_id,
        'incident_updated',
        'Settlement Request Submitted',
        "Your request to settle incident #{$incident_id} has been submitted. Admin will review and confirm.",
        $incident_id,
        'incident'
    );
}

echo json_encode(['success' => true, 'message' => 'Settlement request submitted. Admin will review.']);

