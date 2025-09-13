<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "Invalid request!";
    header("Location: ../booking.php");
    exit();
}

$id = intval($_GET['id']);

// Get equipment name before deletion for logging
$equipmentName = '';
$stmtName = $conn->prepare("SELECT name FROM equipment WHERE id = ?");
$stmtName->bind_param("i", $id);
$stmtName->execute();
$stmtName->bind_result($equipmentName);
$stmtName->fetch();
$stmtName->close();

// Perform deletion
if ($conn->query("DELETE FROM equipment WHERE id = $id")) {
    $_SESSION['success'] = "Equipment deleted successfully!";

    // --- Add log for this action ---
    $action = "Deleted equipment: " . $equipmentName;

    // Get user id from username
    $userId = 0;
    $stmtUser = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmtUser->bind_param("s", $_SESSION['username']);
    $stmtUser->execute();
    $stmtUser->bind_result($userId);
    $stmtUser->fetch();
    $stmtUser->close();

    $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, 'admin', ?, NOW())");
    $logStmt->bind_param("iss", $userId, $_SESSION['username'], $action);
    $logStmt->execute();
    $logStmt->close();

} else {
    $_SESSION['error'] = "Delete failed: " . $conn->error;
}

$conn->close();
header("Location: ../equipment.php");
exit();
?>
