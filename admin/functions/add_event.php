<?php
session_start();
require '../../db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $duration    = $_POST['duration'] ?? 'one-day';
    $date        = $_POST['date'] ?? null;
    $date_from   = $_POST['date_from'] ?? null;
    $date_to     = $_POST['date_to'] ?? null;
    $start_time  = $_POST['start_time'] ?? null;
    $grade_level = $_POST['grade_level'] ?? '';
    $event_type  = $_POST['event_type'] ?? '';
    $image       = null;

    // --- Upload image ---
    if (!empty($_FILES['image']['name'])) {
        $targetDir  = "../../uploads/events/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        $fileName   = time() . "_" . basename($_FILES['image']['name']);
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            $image = "../uploads/events/" . $fileName; // save relative path
        }
    }

    // --- Prepare SQL ---
    if ($duration === "one-day") {
        $sql = "INSERT INTO event 
                (name, description, date, start_time, grade_level, event_type, image) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssss",
            $name,
            $description,
            $date,
            $start_time,
            $grade_level,
            $event_type,
            $image
        );
    } else {
        $sql = "INSERT INTO event 
                (name, description, date_from, date_to, start_time, grade_level, event_type, image) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssssss",
            $name,
            $description,
            $date_from,
            $date_to,
            $start_time,
            $grade_level,
            $event_type,
            $image
        );
    }

    if ($stmt->execute()) {
        $_SESSION['success'] = "Event added successfully!";

        // --- Add log for this action ---
        $action = "Added event: " . $name;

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
        $_SESSION['error'] = "Error adding event: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();

    header("Location: ../event.php");
    exit();
}
?>
