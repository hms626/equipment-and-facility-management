<?php
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_GET['equipment_id'])) {
    echo json_encode([]);
    exit;
}

$equipmentId = intval($_GET['equipment_id']);

// 1. Get total stock for this equipment
$totalStmt = $conn->prepare("SELECT quantity FROM equipment WHERE id = ?");
$totalStmt->bind_param("i", $equipmentId);
$totalStmt->execute();
$totalResult = $totalStmt->get_result();
$totalRow = $totalResult->fetch_assoc();
$totalQuantity = $totalRow ? (int)$totalRow['quantity'] : 0;

// 2. Get all approved or pending bookings for this equipment including events
$stmt = $conn->prepare("
    (SELECT from_date, to_date, quantity 
    FROM equipment_bookings 
    WHERE equipment_id = ? AND status IN ('Approved', 'Pending'))
    UNION ALL
    (SELECT e.date_from as from_date, e.date_to as to_date, ee.quantity
    FROM event e
    JOIN event_equipment ee ON e.id = ee.event_id
    WHERE ee.equipment_id = ? AND e.status IN ('Upcoming', 'Ongoing'))
");
$stmt->bind_param("ii", $equipmentId, $equipmentId);
$stmt->execute();
$result = $stmt->get_result();

$booked = [];

while ($row = $result->fetch_assoc()) {
    $from = $row['from_date'];
    $to   = $row['to_date'];

    // Handle invalid or empty to_date
    if ($to === "0000-00-00" || empty($to)) {
        $to = $from;
    }

    $start = new DateTime($from);
    $end   = new DateTime($to);

    while ($start <= $end) {
        $day = $start->format("Y-m-d");

        if (!isset($booked[$day])) {
            $booked[$day] = 0;
        }

        $booked[$day] += (int)$row['quantity'];
        $start->modify("+1 day");
    }
}

// 3. Return only the dates that are FULLY BOOKED
$fullyBookedDates = [];
foreach ($booked as $date => $count) {
    if ($count >= $totalQuantity) {
        $fullyBookedDates[] = $date;
    }
}

echo json_encode($fullyBookedDates);
