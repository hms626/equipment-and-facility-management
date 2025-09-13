<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

if (isset($_POST['add_facility'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $capacity = intval($_POST['capacity']);
    $floor = $_POST['floor'];
    $facility_type = $_POST['facility_type']; // ENUM: 'Basic' or 'Advanced'

    // Validate facility_type
    if (!in_array($facility_type, ['Basic', 'Advanced'])) {
        $_SESSION['error'] = "Invalid facility type selected.";
        header("Location: ../facilities.php");
        exit();
    }

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . "." . $ext;
        $uploadDir = "../uploads/";
        $uploadPath = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
            // Insert into DB
            $stmt = $conn->prepare("INSERT INTO facilities (name, description, capacity, floor, type, image) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssisss", $name, $description, $capacity, $floor, $facility_type, $filename);

            if ($stmt->execute()) {
                $_SESSION['success'] = "Facility added successfully!";

                // --- Add log for this action ---
                $action = "Added facility: $name (Type: $facility_type)";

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
                $_SESSION['error'] = "Database error: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "Failed to upload image.";
        }
    } else {
        $_SESSION['error'] = "Please select an image.";
    }

    header("Location: ../facilities.php");
    exit();
}
?>
