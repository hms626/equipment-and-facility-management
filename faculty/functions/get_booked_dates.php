<?php
require '../../db_connect.php';

$dates = [];

// Get all equipment bookings
$sql1 = "SELECT from_date FROM equipment_bookings";
$result1 = $conn->query($sql1);
while ($row = $result1->fetch_assoc()) {
    $dates[] = $row['from_date'];
}

echo json_encode($dates);
