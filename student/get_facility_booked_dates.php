<?php
require '../db_connect.php';

$facilityId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$dates = [];

if($facilityId){
    $sql = "SELECT from_date, end_date FROM facility_bookings WHERE facility_id = $facilityId";
    $res = $conn->query($sql);

    while($row = $res->fetch_assoc()){
        $start = new DateTime($row['from_date']);
        $end   = new DateTime($row['end_date']);

        // Loop through the range and add each date
        for($date = $start; $date <= $end; $date->modify('+1 day')){
            $dates[] = $date->format('Y-m-d');
        }
    }
}

echo json_encode($dates);
