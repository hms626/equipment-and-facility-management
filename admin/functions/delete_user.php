<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Get user full name and username before deletion for log
    $usernameToDelete = '';
    $fname = $mname = $lname = '';
    $stmtName = $conn->prepare("SELECT username, fname, mname, lname FROM users WHERE id=?");
    $stmtName->bind_param("i", $id);
    $stmtName->execute();
    $stmtName->bind_result($usernameToDelete, $fname, $mname, $lname);
    $stmtName->fetch();
    $stmtName->close();

    // Delete user
    $sql = "DELETE FROM users WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['user_success'] = "User deleted successfully!";

        // --- Add log for this action ---
        $fullName = trim("$fname $mname $lname");
        $action = "Deleted user: $fullName ($usernameToDelete)";
        $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, 'admin', ?, NOW())");

        // Get user id from session username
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
        $_SESSION['user_error'] = "Failed to delete user!";
    }

    $stmt->close();
    $conn->close();
    header("Location: ../users.php");
    exit();
}
?>
