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

    try {
        if ($type === 'equipment') {
            // Query regular equipment bookings, walk-in bookings, and events for the specific date
            $sql = "(SELECT start_time, end_time, status FROM equipment_bookings 
                    WHERE equipment_id = ? AND booking_date = ? 
                    AND status IN ('Approved', 'Pending', 'Ongoing'))
                    UNION ALL
                    (SELECT start_time, end_time, status FROM walkin_bookings 
                    WHERE item_id = ? AND booking_type = 'equipment' 
                    AND ? BETWEEN from_date AND to_date 
                    AND status = 'Walk-in')
                    UNION ALL
                    (SELECT e.start_time, e.end_time, CONCAT('Event:', e.status) as status FROM event e
                    JOIN event_equipment ee ON e.id = ee.event_id
                    WHERE ee.equipment_id = ? 
                    AND ? BETWEEN e.date_from AND e.date_to
                    AND e.status IN ('Upcoming', 'Ongoing'))
                    ORDER BY start_time";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isisis", $item_id, $date, $item_id, $date, $item_id, $date);
            
        } else if ($type === 'facility') {
            // Query regular facility bookings, walk-in bookings, and events for the specific date
            $sql = "(SELECT start_time, end_time, status FROM facility_bookings 
                    WHERE facility_id = ? AND booking_date = ? 
                    AND status IN ('Approved', 'Pending', 'Ongoing'))
                    UNION ALL
                    (SELECT start_time, end_time, status FROM walkin_bookings 
                    WHERE item_id = ? AND booking_type = 'facility' 
                    AND ? BETWEEN from_date AND to_date 
                    AND status = 'Walk-in')
                    UNION ALL
                    (SELECT e.start_time, e.end_time, CONCAT('Event:', e.status) as status FROM event e
                    JOIN event_facilities ef ON e.id = ef.event_id
                    WHERE ef.facility_id = ? 
                    AND ? BETWEEN e.date_from AND e.date_to
                    AND e.status IN ('Upcoming', 'Ongoing'))
                    ORDER BY start_time";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isisis", $item_id, $date, $item_id, $date, $item_id, $date);
        } else {
            echo json_encode(['error' => 'Invalid type', 'booked_slots' => []]);
            exit();
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $events = [];
        while ($row = $result->fetch_assoc()) {
            // Skip if start_time is null
            if (empty($row['start_time'])) {
                continue;
            }
            
            // For walk-in bookings without end_time, assume 1 hour duration
            $end_time_value = $row['end_time'];
            if (empty($end_time_value)) {
                $end_time_value = date('H:i:s', strtotime($row['start_time']) + 3600); // Add 1 hour
            }
            
            // Convert 24-hour time to 12-hour format for display
            $start_time = date('g:i A', strtotime($row['start_time']));
            $end_time = date('g:i A', strtotime($end_time_value));
            if (strpos($row['status'], 'Event:') === 0) {
                $events[] = [
                    'start' => $start_time,
                    'end' => $end_time,
                    'event_state' => trim(substr($row['status'], strlen('Event:')))
                ];
            }
            // Generate all 30-minute slots between start and end time
            $current_time = strtotime($row['start_time']);
            $end_timestamp = strtotime($end_time_value);
            
            while ($current_time < $end_timestamp) {
                $slot_time = date('g:i A', $current_time);
                if (!in_array($slot_time, $booked_slots)) {
                    $booked_slots[] = $slot_time;
                }
                $current_time += 1800; // Add 30 minutes
            }
            
            // Also include the end time slot if it's exactly on a 30-minute boundary
            $end_slot_time = date('g:i A', $end_timestamp);
            if (!in_array($end_slot_time, $booked_slots)) {
                $booked_slots[] = $end_slot_time;
            }
        }
        
        // Debug: Add some logging
        error_log("Debug - Date: $date, Item ID: $item_id, Type: $type");
        error_log("Debug - Booked slots: " . json_encode($booked_slots));
        echo json_encode(['booked_slots' => $booked_slots, 'events' => $events]);
        
    } catch (Exception $e) {
        error_log("Error in get_booked_slots.php: " . $e->getMessage());
        echo json_encode(['error' => 'Database error', 'booked_slots' => []]);
    }
    ?>
