<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$equipment_id = intval($_GET['equipment_id'] ?? 0);
if ($equipment_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid equipment id']);
    exit();
}

$rows = [];
$stmt = $conn->prepare("SELECT b.id, b.user_id, b.quantity, b.from_date, b.to_date, b.start_time, b.end_time, u.fname, u.lname, u.username FROM equipment_bookings b LEFT JOIN users u ON u.id=b.user_id WHERE b.equipment_id=? AND b.status='Approved' AND b.equipment_status='Borrowed' AND b.quantity > 0 ORDER BY b.from_date DESC, b.id DESC");
if ($stmt) {
    $stmt->bind_param('i', $equipment_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) { $rows[] = $r; }
    $stmt->close();
}

echo json_encode(['success' => true, 'bookings' => $rows]);
?>


