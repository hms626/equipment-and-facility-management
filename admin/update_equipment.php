<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$admin_id = $_SESSION['user_id']; // assuming you store this in session

// Single update
if (isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $new_status = $_POST['status'] ?? '';
    $notes = $_POST['notes'] ?? '';

    // Get old status
    $old_status = '';
    $stmt = $conn->prepare("SELECT status FROM equipment WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($old_status);
    $stmt->fetch();
    $stmt->close();

    // Update equipment
    $stmt = $conn->prepare("UPDATE equipment SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $new_status, $id);
    $stmt->execute();
    $stmt->close();

    // Log maintenance
    $stmt = $conn->prepare("INSERT INTO maintenance_logs (equipment_id, admin_id, action, old_status, new_status, notes) VALUES (?, ?, 'Status Update', ?, ?, ?)");
    $stmt->bind_param("iisss", $id, $admin_id, $old_status, $new_status, $notes);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success' => true]);
    exit();
}

// Bulk update (update all equipment with a certain filter, or all)
if (isset($_POST['new_status'])) {
    $new_status = $_POST['new_status'];
    $notes = $_POST['notes'] ?? '';

    // Example: update all equipment
    $result = $conn->query("SELECT id, status FROM equipment");
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        $old_status = $row['status'];

        $stmt = $conn->prepare("UPDATE equipment SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $new_status, $id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO maintenance_logs (equipment_id, admin_id, action, old_status, new_status, notes) VALUES (?, ?, 'Bulk Status Update', ?, ?, ?)");
        $stmt->bind_param("iisss", $id, $admin_id, $old_status, $new_status, $notes);
        $stmt->execute();
        $stmt->close();
    }

    echo json_encode(['success' => true]);
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);