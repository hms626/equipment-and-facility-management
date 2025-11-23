<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$equipment_id = intval($_POST['equipment_id'] ?? 0);
if ($equipment_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid equipment id']);
    exit();
}

try {
    $conn->begin_transaction();

    // Update equipment_bookings: set equipment_status to Returned for active borrowed & approved
    $stmt = $conn->prepare("UPDATE equipment_bookings SET equipment_status='Returned', updated_at = NOW() WHERE equipment_id=? AND status='Approved' AND equipment_status='Borrowed'");
    if (!$stmt) {
        error_log('admin/return_equipment.php prepare failed: ' . $conn->error);
        if ($conn && $conn->in_transaction) $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Database error preparing statement: ' . $conn->error]);
        exit();
    }
    $stmt->bind_param('i', $equipment_id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    // Optionally, bump equipment updated_at
    $conn->query("UPDATE equipment SET updated_at = NOW() WHERE id = " . intval($equipment_id));

    if ($affected <= 0) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'No borrowed bookings found to return for this equipment.']);
        exit();
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => (string)$affected . ' booking(s) marked Returned']);
} catch (Throwable $t) {
    if ($conn && $conn->in_transaction) $conn->rollback();
    echo json_encode(['success' => false, 'message' => $t->getMessage()]);
}
?>


