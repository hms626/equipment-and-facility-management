<?php
session_start();
require '../../db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

if (isset($_POST['add_facility'])) {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $capacity = intval($_POST['capacity']);
    $floor = $_POST['floor']; // <-- New floor field

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . "." . $ext;
        $uploadDir = "../uploads/";
        $uploadPath = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
            // Insert into DB (added floor column)
            $stmt = $conn->prepare("INSERT INTO facilities (name, description, capacity, floor, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiss", $name, $description, $capacity, $floor, $filename);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Facility added successfully!";

                // --- Add log for this action ---
                $action = "Added facility: " . $name;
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
