<?php
require '../../db_connect.php';

if (!isset($_GET['equipment_id'])) {
    echo json_encode([]);
    exit;
}

$equipment_id = intval($_GET['equipment_id']);

// Fetch booked dates for this equipment
$stmt = $conn->prepare("SELECT booking_date, date_to FROM bookings WHERE equipment_id = ?");
$stmt->bind_param("i", $equipment_id);
$stmt->execute();
$result = $stmt->get_result();

$bookedDates = [];
while ($row = $result->fetch_assoc()) {
    $from = $row['booking_date'];
    $to = $row['date_to'] ?? $from; // If single-day booking
    $bookedDates[] = ['from' => $from, 'to' => $to];
}

echo json_encode($bookedDates);
