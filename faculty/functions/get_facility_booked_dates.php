<?php
require_once __DIR__ . '/../../includes/db_connect.php';

$facility_id = intval($_GET['facility_id']);

$sql = "(SELECT from_date, to_date, start_time, end_time 
        FROM facility_bookings 
        WHERE facility_id = $facility_id 
          AND status = 'Approved')
        UNION ALL
        (SELECT wb.from_date, wb.to_date, wb.start_time, wb.end_time
        FROM walkin_bookings wb
        WHERE wb.item_id = $facility_id 
          AND wb.booking_type = 'facility'
          AND wb.status = 'Walk-in')
        UNION ALL
        (SELECT e.date_from as from_date, e.date_to as to_date, e.start_time, e.end_time
        FROM event e
        JOIN event_facilities ef ON e.id = ef.event_id
        WHERE ef.facility_id = $facility_id
          AND e.status IN ('Upcoming', 'Ongoing'))";
$result = $conn->query($sql);

$bookedDates = [];

while($row = $result->fetch_assoc()) {
    $from_date  = $row['from_date'];
    $to_date    = $row['to_date'] ?? $from_date;
    $start_time = $row['start_time'];
    $end_time   = $row['end_time'];

    $currentDate = strtotime($from_date);
    $endDate     = strtotime($to_date);

    while ($currentDate <= $endDate) {
        $dateStr = date('Y-m-d', $currentDate);

        $sTime = ($dateStr === $from_date) ? $start_time : '00:00:00';
        $eTime = ($dateStr === $to_date) ? $end_time : '23:59:59';

        $bookedDates[] = [
            'date' => $dateStr,
            'from_date' => $from_date,
            'to_date' => $to_date,
            'booked_hours' => [['start' => $sTime, 'end' => $eTime]]
        ];

        $currentDate = strtotime('+1 day', $currentDate);
    }
}

echo json_encode($bookedDates);
?>
