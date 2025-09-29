<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = "Invalid request!";
    header("Location: ../equipment.php");
    exit();
}

$id   = intval($_POST['id']);
$name = $conn->real_escape_string($_POST['name']);
$desc = $conn->real_escape_string($_POST['description']);
$qty  = intval($_POST['quantity']);
$type = $conn->real_escape_string($_POST['type']);
// Validate equipment type strictly
if (!in_array($type, ['Basic','Advanced'], true)) {
    $_SESSION['error'] = "Invalid equipment type.";
    header("Location: ../equipment.php");
    exit();
}

// Update base fields
$sql = "UPDATE equipment SET 
            name='$name', 
            description='$desc', 
            quantity=$qty, 
            equipment_type='$type'
        WHERE id=$id";

if ($conn->query($sql)) {
    // If new image uploaded, handle it
    if (!empty($_FILES['image']['name'])) {
        $targetDir = "../uploads/";
        $fileName = time() . "_" . basename($_FILES['image']['name']);
        $targetFilePath = $targetDir . $fileName;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFilePath)) {
            $conn->query("UPDATE equipment SET image='$fileName' WHERE id=$id");
        }
    }

    $_SESSION['success'] = "Equipment updated successfully!";

    // --- Add log for this action ---
    $action = "Edited equipment: " . $name;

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
    $_SESSION['error'] = "Update failed: " . $conn->error;
}

$conn->close();
header("Location: ../equipment.php");
exit();
?>
