<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

if (isset($_POST['edit_facility'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $capacity = intval($_POST['capacity']);
    $floor = trim($_POST['floor']);
    $facility_type = trim($_POST['facility_type']); // New field

    // Handle image upload
    if (!empty($_FILES['image']['name'])) {
        $image = time() . "_" . basename($_FILES['image']['name']);
        $target = "../uploads/" . $image;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $_SESSION['error'] = "Image upload failed.";
            header("Location: ../facilities.php");
            exit();
        }

        $stmt = $conn->prepare("UPDATE facilities SET name=?, description=?, capacity=?, floor=?, type=?, image=? WHERE id=?");
        $stmt->bind_param("ssisssi", $name, $description, $capacity, $floor, $facility_type, $image, $id);
    } else {
        $stmt = $conn->prepare("UPDATE facilities SET name=?, description=?, capacity=?, floor=?, type=? WHERE id=?");
        $stmt->bind_param("ssissi", $name, $description, $capacity, $floor, $facility_type, $id); // Fixed bind types
    }

    if ($stmt->execute()) {
        $_SESSION['success'] = "Facility updated successfully!";

        // --- Add log for this action ---
        $action = "Edited facility: " . $name;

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
        $_SESSION['error'] = "Failed to update facility!";
    }

    $stmt->close();
    $conn->close();
    header("Location: ../facilities.php");
    exit();
}
?>