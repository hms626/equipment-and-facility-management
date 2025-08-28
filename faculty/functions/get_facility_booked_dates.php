<?php
require '../../db_connect.php';

$facility_id = intval($_GET['facility_id']);

// Fetch both Approved and Pending bookings
$sql = "SELECT from_date, 
               COALESCE(to_date, from_date) AS to_date, 
               start_time, 
               end_time 
        FROM facility_bookings 
        WHERE facility_id = ? 
          AND status IN ('Approved', 'Pending')";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $facility_id);
$stmt->execute();
$result = $stmt->get_result();

$bookedDates = [];

while ($row = $result->fetch_assoc()) {
    $from_date  = $row['from_date'];
    $to_date    = $row['to_date'];
    $start_time = $row['start_time'];
    $end_time   = $row['end_time'];

    $currentDate = strtotime($from_date);
    $endDate     = strtotime($to_date);

    while ($currentDate <= $endDate) {
        $dateStr = date('Y-m-d', $currentDate);
        $found = false;

        // If date already exists in bookedDates, append hours
        foreach ($bookedDates as &$d) {
            if ($d['date'] === $dateStr) {
                $d['booked_hours'][] = [
                    'start' => $start_time,
                    'end'   => $end_time
                ];
                $found = true;
                break;
            }
        }

        // If not found, create new date record
        if (!$found) {
            $bookedDates[] = [
                'date'         => $dateStr,
                'booked_hours' => [
                    ['start' => $start_time, 'end' => $end_time]
                ]
            ];
        }

        $currentDate = strtotime('+1 day', $currentDate);
    }
}

echo json_encode($bookedDates);
?>
