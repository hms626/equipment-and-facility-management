<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Get facility name before deletion for log
    $facilityName = '';
    $stmtName = $conn->prepare("SELECT name FROM facilities WHERE id=?");
    $stmtName->bind_param("i", $id);
    $stmtName->execute();
    $stmtName->bind_result($facilityName);
    $stmtName->fetch();
    $stmtName->close();

    // Delete related bookings first
    $stmtBookings = $conn->prepare("DELETE FROM facility_bookings WHERE facility_id=?");
    $stmtBookings->bind_param("i", $id);
    $stmtBookings->execute();
    $stmtBookings->close();

    // Delete facility
    $sql = "DELETE FROM facilities WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Facility deleted successfully!";

        // --- Add log for this action ---
        $action = "Deleted facility: " . $facilityName;
        $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, 'admin', ?, NOW())");

        // Get user id from username
        $userId = 0;
        $stmtUser = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmtUser->bind_param("s", $_SESSION['username']);
        $stmtUser->execute();
        $stmtUser->bind_result($userId);
        $stmtUser->fetch();
        $stmtUser->close();

        $logStmt->bind_param("iss", $userId, $_SESSION['username'], $action);
        $logStmt->execute();
        $logStmt->close();

    } else {
        $_SESSION['error'] = "Failed to delete facility!";
    }

    $stmt->close();
    $conn->close();
    header("Location: ../facilities.php");
    exit();
}
?>
