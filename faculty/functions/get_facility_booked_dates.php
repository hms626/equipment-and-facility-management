<?php
require '../../db_connect.php';

$facility_id = intval($_GET['facility_id']);

$sql = "SELECT from_date, to_date, start_time, end_time 
        FROM facility_bookings 
        WHERE facility_id = $facility_id AND status='Approved'";
$result = $conn->query($sql);

$bookedDates = [];

while($row = $result->fetch_assoc()) {
    $from_date = $row['from_date']; // e.g. "2025-08-28"
    $to_date   = $row['to_date'] ?? $from_date; // if NULL, single day
    $start_time = $row['start_time'];
    $end_time   = $row['end_time'];

    $currentDate = strtotime($from_date);
    $endDate = strtotime($to_date);

    while ($currentDate <= $endDate) {
        $dateStr = date('Y-m-d', $currentDate);
        $found = false;

        // Check if date already exists
        foreach($bookedDates as &$d) {
            if($d['date'] === $dateStr) {
                $d['booked_hours'][] = ['start'=>$start_time,'end'=>$end_time];
                $found = true;
                break;
            }
        }

        if(!$found){
            $bookedDates[] = [
                'date'=>$dateStr,
                'booked_hours'=>[['start'=>$start_time,'end'=>$end_time]]
            ];
        }

        $currentDate = strtotime('+1 day', $currentDate);
    }
}

echo json_encode($bookedDates);
?>
