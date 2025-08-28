<?php
require '../db_connect.php';

$facility_id = intval($_GET['facility_id']);

$sql = "
    SELECT from_date, to_date, start_time, end_time
    FROM facility_bookings
    WHERE facility_id = $facility_id
      AND status IN ('Approved', 'Pending')
";
$result = $conn->query($sql);

$bookedDates = [];

while ($row = $result->fetch_assoc()) {
    $from_date  = $row['from_date'];
    $to_date    = $row['to_date'] ?: $from_date;
    $start_time = $row['start_time'] ?: '00:00:00';
    $end_time   = $row['end_time'] ?: '23:59:59';

    $period = new DatePeriod(
        new DateTime($from_date),
        new DateInterval('P1D'),
        (new DateTime($to_date))->modify('+1 day') // inclusive
    );

    foreach ($period as $date) {
        $dateStr = $date->format('Y-m-d');

        // Merge if already exists
        $found = false;
        foreach ($bookedDates as &$d) {
            if ($d['date'] === $dateStr) {
                $d['booked_hours'][] = ['start' => $start_time, 'end' => $end_time];
                $found = true;
                break;
            }
        }

        if (!$found) {
            $bookedDates[] = [
                'date' => $dateStr,
                'booked_hours' => [['start' => $start_time, 'end' => $end_time]]
            ];
        }
    }
}

echo json_encode($bookedDates);
?>
