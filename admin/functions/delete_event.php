<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // --- Get event name for logging ---
    $eventName = '';
    $stmtName = $conn->prepare("SELECT name FROM event WHERE id=?");
    $stmtName->bind_param("i", $id);
    $stmtName->execute();
    $stmtName->bind_result($eventName);
    $stmtName->fetch();
    $stmtName->close();

    $sql = "DELETE FROM event WHERE id=?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $_SESSION['error'] = "SQL Error: " . $conn->error;
        header("Location: ../event.php");
        exit();
    }

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Event deleted successfully!";

        // --- Add log for this action ---
        $action = "Deleted event: " . $eventName;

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
        $_SESSION['error'] = "Error deleting event: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();

    header("Location: ../event.php");
    exit();
}
?>
