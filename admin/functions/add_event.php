<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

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

    // --- First insert event WITHOUT image ---
    if ($duration === "one-day") {
        $sql = "INSERT INTO event (name, description, date, start_time, grade_level, event_type) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssss", $name, $description, $date, $start_time, $grade_level, $event_type);
    } else {
        $sql = "INSERT INTO event (name, description, date_from, date_to, start_time, grade_level, event_type) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssss", $name, $description, $date_from, $date_to, $start_time, $grade_level, $event_type);
    }

    if ($stmt->execute()) {
        $eventId = $stmt->insert_id; // Get new event id

        // --- Upload image with ID-based name ---
        if (!empty($_FILES['image']['name'])) {
            $targetDir  = "../uploads/events/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $fileName   = $eventId . "." . $ext; // <-- force eventId as filename
            $targetFile = $targetDir . $fileName;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                // update DB with relative path
                $image = "../uploads/events/" . $fileName;
                $updateStmt = $conn->prepare("UPDATE event SET image = ? WHERE id = ?");
                $updateStmt->bind_param("si", $image, $eventId);
                $updateStmt->execute();
                $updateStmt->close();
            }
        }

        $_SESSION['success'] = "Event added successfully!";

        // --- Add log for this action ---
        $action = "Added event: " . $name;

        $userId = 0;
        $stmtUser = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmtUser->bind_param("s", $_SESSION['username']);
        $stmtUser->execute();
        $stmtUser->bind_result($userId);
        $stmtUser->fetch();
        $stmtUser->close();

        $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) 
                                   VALUES (?, ?, 'admin', ?, NOW())");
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