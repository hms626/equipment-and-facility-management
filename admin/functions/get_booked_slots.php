    <?php
    session_start();
    require_once __DIR__ . '/../../includes/db_connect.php';
    header('Content-Type: application/json');

    // Check if user is logged in
    if (!isset($_SESSION['username'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit();
    }

    $date = $_GET['date'] ?? '';
    $item_id = intval($_GET['item_id'] ?? 0);
    $type = strtolower($_GET['type'] ?? ''); // Convert to lowercase for consistency

    if (empty($date) || $item_id <= 0 || empty($type)) {
        echo json_encode(['error' => 'Invalid parameters', 'booked_slots' => []]);
        exit();
    }

    $booked_slots = [];
    $slot_details = [];

    try {
        if ($type === 'equipment') {
            // Compute per-slot counts vs stock for the day
            // 1) Fetch stock and maintenance counters
            $stock = 0; $damaged_count = 0; $lost_count = 0;
            $sStmt = $conn->prepare("SELECT quantity, COALESCE(damaged_count,0) AS damaged_count, COALESCE(lost_count,0) AS lost_count FROM equipment WHERE id=?");
            $sStmt->bind_param('i', $item_id);
            $sStmt->execute();
            $resS = $sStmt->get_result(); if ($resS && ($rs = $resS->fetch_assoc())) { $stock = (int)$rs['quantity']; $damaged_count = (int)$rs['damaged_count']; $lost_count = (int)$rs['lost_count']; }
            $sStmt->close();
            // Adjust usable stock by subtracting damaged and lost
            $stock = max(0, $stock - ($damaged_count + $lost_count));

            // 2) Fetch all overlapping reservations for the date
            $sql = "(SELECT from_date AS d1, COALESCE(NULLIF(to_date,'0000-00-00'), from_date) AS d2, start_time, end_time, quantity, status, 'booking' AS src
                     FROM equipment_bookings WHERE equipment_id=? AND status IN ('Approved','Pending'))
                    UNION ALL
                    (SELECT from_date AS d1, COALESCE(NULLIF(to_date,'0000-00-00'), from_date) AS d2, start_time, COALESCE(NULLIF(end_time,''), ADDTIME(start_time,'01:00:00')) AS end_time, COALESCE(quantity,1) AS quantity, status, 'walkin' AS src
                     FROM walkin_bookings WHERE booking_type='equipment' AND item_id=? AND COALESCE(status,'') IN ('Walk-in','Borrowed'))
                    UNION ALL
                    (SELECT e.date_from AS d1, COALESCE(NULLIF(e.date_to,'0000-00-00'), e.date_from) AS d2, e.start_time, e.end_time, ee.quantity, e.status, 'event' AS src
                     FROM event e JOIN event_equipment ee ON e.id=ee.event_id WHERE ee.equipment_id=?)";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iii', $item_id, $item_id, $item_id);
            
        } else if ($type === 'facility') {
            // Facilities are single-resource per slot; treat stock as 1
            $stock = 1;
            // Query regular facility bookings, walk-in bookings, and events for the specific date
            // Use from_date/to_date windows consistently and include a quantity=1 column
            $sql = "(SELECT from_date AS d1, COALESCE(NULLIF(to_date,'0000-00-00'), from_date) AS d2, start_time, end_time, 1 AS quantity, status 
                    FROM facility_bookings 
                    WHERE facility_id = ? AND status IN ('Approved', 'Pending', 'Ongoing'))
                    UNION ALL
                    (SELECT from_date AS d1, COALESCE(NULLIF(to_date,'0000-00-00'), from_date) AS d2, start_time, end_time, 1 AS quantity, status 
                    FROM walkin_bookings 
                    WHERE item_id = ? AND booking_type = 'facility' AND status = 'Walk-in')
                    UNION ALL
                    (SELECT e.date_from AS d1, COALESCE(NULLIF(e.date_to,'0000-00-00'), e.date_from) AS d2, e.start_time, e.end_time, 1 AS quantity, CONCAT('Event:', e.status) as status 
                    FROM event e
                    JOIN event_facilities ef ON e.id = ef.event_id
                    WHERE ef.facility_id = ?)
                    ORDER BY start_time";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iii", $item_id, $item_id, $item_id);
        } else {
            echo json_encode(['error' => 'Invalid type', 'booked_slots' => []]);
            exit();
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $events = [];
        // Prepare 30-min slots between 07:30 and 17:30
        $startDay = strtotime('07:30:00');
        $endDay   = strtotime('17:30:00');
        for ($t=$startDay; $t<=$endDay; $t+=1800) {
            $label = date('g:i A',$t);
            $slot_details[$label] = ['time'=>$label,'booked'=>0,'stock'=>max(0,(int)$stock)];
        }

        while ($row = $result->fetch_assoc()) {
            $d1 = $row['d1']; $d2 = $row['d2'];
            if ($date < $d1 || $date > $d2) continue; // not on this day
            if (empty($row['start_time'])) continue;
            $end_time_value = $row['end_time'];
            if (empty($end_time_value)) $end_time_value = date('H:i:s', strtotime($row['start_time']) + 3600);

            // For multi-day bookings we must compute the effective start/end for THIS day.
            // If this is the first day use the booking's start_time; if last day use the booking's end_time;
            // if middle day, treat as full-day (will be clipped to day window below).
            if ($date === $d1 && $date === $d2) {
                $cur = strtotime($row['start_time']);
                $end = strtotime($end_time_value);
            } elseif ($date === $d1) {
                $cur = strtotime($row['start_time']);
                $end = strtotime('23:59:59');
            } elseif ($date === $d2) {
                $cur = strtotime('00:00:00');
                $end = strtotime($end_time_value);
            } else {
                $cur = strtotime('00:00:00');
                $end = strtotime('23:59:59');
            }

            // Clip to day view window implicitly by only iterating slots between 07:30 and 17:30
            // Include the slot that starts exactly at the booking end time so an end_time of 9:00 highlights the 9:00 slot
            while ($cur <= $end) {
                $label = date('g:i A', $cur);
                if (isset($slot_details[$label])) {
                    $slot_details[$label]['booked'] += (int)$row['quantity'];
                    if ($slot_details[$label]['booked'] >= $slot_details[$label]['stock']) {
                        if (!in_array($label, $booked_slots)) $booked_slots[] = $label; // fully booked
                    }
                }
                $cur += 1800;
            }
        }

        // Shape response
        $slots = [];
        foreach ($slot_details as $s) {
            $available = max(0, $s['stock'] - $s['booked']);
            $state = $available <= 0 ? 'full' : ($s['booked']>0 ? 'partial' : 'available');
            $slots[] = ['time'=>$s['time'],'booked'=>$s['booked'],'stock'=>$s['stock'],'available'=>$available,'state'=>$state];
        }

        echo json_encode(['booked_slots' => $booked_slots, 'events' => $events, 'slots'=>$slots, 'stock'=>(int)$stock]);
        
    } catch (Exception $e) {
        error_log("Error in get_booked_slots.php: " . $e->getMessage());
        echo json_encode(['error' => 'Database error', 'booked_slots' => []]);
    }
    ?>
