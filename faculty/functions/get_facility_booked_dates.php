<?php
require '../../db_connect.php';

$facility_id = intval($_GET['facility_id']);

// Include both Approved and Pending bookings
$sql = "SELECT from_date, to_date, start_time, end_time 
        FROM facility_bookings 
        WHERE facility_id = $facility_id 
          AND status IN ('Approved','Pending')";
$result = $conn->query($sql);

$bookedDates = [];

while($row = $result->fetch_assoc()) {
    $from_date  = $row['from_date']; // e.g. "2025-08-28"
    $to_date    = $row['to_date'] ?? $from_date; // if NULL, single day
    $start_time = $row['start_time'];
    $end_time   = $row['end_time'];

    $currentDate = strtotime($from_date);
    $endDate     = strtotime($to_date);

    while ($currentDate <= $endDate) {
        $dateStr = date('Y-m-d', $currentDate);
        $found = false;

        // Adjust start/end for first/last day
        if ($currentDate == strtotime($from_date)) {
            $sTime = $start_time;
        } else {
            $sTime = '00:00:00';
        }

        if ($currentDate == strtotime($to_date)) {
            $eTime = $end_time;
        } else {
            $eTime = '23:59:00';
        }

        // Check if date already exists in array
        foreach($bookedDates as &$d) {
            if($d['date'] === $dateStr) {
                $d['booked_hours'][] = ['start' => $sTime, 'end' => $eTime];
                $found = true;
                break;
            }
        }

        // If not found, add new record
        if(!$found){
            $bookedDates[] = [
                'date' => $dateStr,
                'booked_hours' => [['start' => $sTime, 'end' => $eTime]]
            ];
        }

        $currentDate = strtotime('+1 day', $currentDate);
    }
}

echo json_encode($bookedDates);
?>
