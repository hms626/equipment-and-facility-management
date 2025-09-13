<?php
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_GET['equipment_id'])) {
    echo json_encode(['success' => false, 'booked_dates' => []]);
    exit;
}

$equipment_id = intval($_GET['equipment_id']);

// Only get approved bookings
$stmt = $conn->prepare("
    SELECT booking_date 
    FROM bookings 
    WHERE equipment_id = ? AND status = 'Approved'
");
$stmt->bind_param("i", $equipment_id);
$stmt->execute();
$result = $stmt->get_result();

$bookedDates = [];
while ($row = $result->fetch_assoc()) {
    $bookedDates[] = $row['booking_date'];
}

echo json_encode(['success' => true, 'booked_dates' => $bookedDates]);
