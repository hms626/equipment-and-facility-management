<?php
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

// Count pending bookings
$result = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE status = 'Pending'");
$count = 0;
if ($result && $row = $result->fetch_assoc()) {
    $count = $row['total'];
}

echo json_encode(['count' => $count]);
