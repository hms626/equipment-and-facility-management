<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = $_POST['id'];
    $name        = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $duration    = $_POST['duration'] ?? 'one-day';
    $date        = $_POST['date'] ?? null;
    $date_from   = $_POST['date_from'] ?? null;
    $date_to     = $_POST['date_to'] ?? null;
    $start_time  = $_POST['start_time'] ?? null;
    $grade_level = $_POST['grade_level'] ?? '';
    $event_type  = $_POST['event_type'] ?? '';
    $status      = $_POST['status'] ?? 'Upcoming';

    // Handle file upload (image saved as event ID + extension)
    $image = null;
    if (!empty($_FILES['image']['name'])) {
        $targetDir = "../uploads/events/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $allowed)) {
            $targetFile = $targetDir . $id . "." . $ext;

            // Remove old images with same ID but different extension
            foreach ($allowed as $oldExt) {
                $oldFile = $targetDir . $id . "." . $oldExt;
                if (file_exists($oldFile)) unlink($oldFile);
            }

            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                $image = $id . "." . $ext; // ✅ only store filename, not full path
            }
        }
    }

    if ($duration === "one-day") {
        $sql = "UPDATE event 
                SET name=?, description=?, date=?, date_from=NULL, date_to=NULL, 
                    start_time=?, grade_level=?, event_type=?, status=?, image=IFNULL(?, image)
                WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssssssi", 
            $name, $description, $date, $start_time, 
            $grade_level, $event_type, $status, $image, $id
        );
    } else { // multi-day
        $sql = "UPDATE event 
                SET name=?, description=?, date=NULL, date_from=?, date_to=?, 
                    start_time=?, grade_level=?, event_type=?, status=?, image=IFNULL(?, image)
                WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssi", 
            $name, $description, $date_from, $date_to, $start_time, 
            $grade_level, $event_type, $status, $image, $id
        );
    }

    if ($stmt->execute()) {
        $_SESSION['success'] = "Event updated successfully!";

        // --- Add log for this action ---
        $action = "Edited event: " . $name;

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
        $_SESSION['error'] = "Error updating event: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();

    header("Location: ../event.php");
    exit();
}
?>
