<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$rawDate = $_GET['date'] ?? '';
$item_id = intval($_GET['item_id'] ?? 0);
$type = strtolower($_GET['type'] ?? ''); // Convert to lowercase for consistency

$dateObj = DateTime::createFromFormat('Y-m-d', $rawDate);
if (!$dateObj) {
    echo json_encode(['error' => 'Invalid date', 'booked_slots' => []]);
    exit();
}

$date = $dateObj->format('Y-m-d');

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
        $sql = "(SELECT id, from_date AS d1, COALESCE(NULLIF(to_date,'0000-00-00'), from_date) AS d2, start_time, end_time, quantity, status, 'booking' AS src
                 FROM equipment_bookings WHERE equipment_id=? AND status IN ('Approved','Pending','Ongoing'))
                UNION ALL
                (SELECT id, from_date AS d1, COALESCE(NULLIF(to_date,'0000-00-00'), from_date) AS d2, start_time, COALESCE(NULLIF(end_time,''), ADDTIME(start_time,'01:00:00')) AS end_time, COALESCE(quantity,1) AS quantity, status, 'walkin' AS src
                 FROM walkin_bookings WHERE booking_type='equipment' AND item_id=? AND COALESCE(status,'') IN ('Walk-in','Borrowed'))
                UNION ALL
                (SELECT e.id, e.date_from AS d1, COALESCE(NULLIF(e.date_to,'0000-00-00'), e.date_from) AS d2, e.start_time, e.end_time, ee.quantity, e.status, 'event' AS src
                 FROM event e JOIN event_equipment ee ON e.id=ee.event_id WHERE ee.equipment_id=?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iii', $item_id, $item_id, $item_id);
        
    } else if ($type === 'facility') {
        // Facilities are single-resource per slot; treat stock as 1
        $stock = 1;
        // Query regular facility bookings, walk-in bookings, and events for the specific date
        // Use from_date/to_date windows consistently and include a quantity=1 column
        $sql = "(SELECT id, from_date AS d1, COALESCE(NULLIF(to_date,'0000-00-00'), from_date) AS d2, start_time, end_time, 1 AS quantity, status, 'booking' AS src 
                FROM facility_bookings 
                WHERE facility_id = ? AND status IN ('Approved', 'Pending', 'Ongoing'))
                UNION ALL
                (SELECT id, from_date AS d1, COALESCE(NULLIF(to_date,'0000-00-00'), from_date) AS d2, start_time, end_time, 1 AS quantity, status, 'walkin' AS src 
                FROM walkin_bookings 
                WHERE item_id = ? AND booking_type = 'facility' AND status IN ('Walk-in','Borrowed'))
                UNION ALL
                (SELECT e.id, e.date_from AS d1, COALESCE(NULLIF(e.date_to,'0000-00-00'), e.date_from) AS d2, e.start_time, e.end_time, 1 AS quantity, e.status as status, 'event' AS src 
                FROM event e
                JOIN event_facilities ef ON e.id = ef.event_id
                WHERE ef.facility_id = ? AND e.status IN ('Upcoming','Ongoing'))";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $item_id, $item_id, $item_id);
    } else {
        echo json_encode(['error' => 'Invalid type', 'booked_slots' => []]);
        exit();
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $events = [];
    // Prepare 30-min slots between 07:30 and 17:30 using the selected date
    $dayStartTs = strtotime($date . ' 07:30:00');
    $dayEndTs   = strtotime($date . ' 17:30:00');
    for ($t=$dayStartTs; $t<=$dayEndTs; $t+=1800) {
        $label = date('g:i A',$t);
        $slot_details[$label] = [
            'time'=>$label,
            'booked'=>0,  // Keep for backward compatibility (quantity total)
            'user_count'=>0,  // Number of distinct users/bookings
            'booking_ids'=>[],  // Track unique booking IDs
            'stock'=>max(0,(int)$stock)
        ];
    }

    while ($row = $result->fetch_assoc()) {
        $d1 = $row['d1']; $d2 = $row['d2'];
        // Strict date filtering: booking must include the selected date
        if ($date < $d1 || $date > $d2) continue; // not on this day
        
        // Only process bookings with valid start_time
        if (empty($row['start_time'])) continue;
        
        $end_time_value = $row['end_time'];
        if (empty($end_time_value)) {
            $end_time_value = date('H:i:s', strtotime($row['start_time']) + 3600);
        }

        // Determine effective time window for the selected date only
        // For multi-day bookings with time ranges: apply the SAME time range on EACH day within the booking period
        // Example: Nov 18-20, 07:30-09:00 AM should apply 07:30-09:00 AM on Nov 18, 19, and 20
        // Only apply the exact time range, not the full day
        if ($date >= $d1 && $date <= $d2) {
            // Apply the same time range on each day within the booking period
            $windowStart = strtotime($date . ' ' . $row['start_time']);
            $windowEnd   = strtotime($date . ' ' . $end_time_value);
        } else {
            // Date is outside booking period
            continue;
        }

        // Clip to modal viewing window (07:30 - 17:30)
        $windowStart = max($windowStart, $dayStartTs);
        $windowEnd   = min($windowEnd, $dayEndTs);

        if ($windowStart >= $windowEnd) {
            continue;
        }

        // Iterate through all slots and check if they overlap with the booking time range
        // A slot overlaps if: slot_start < booking_end AND slot_end > booking_start
        // This ensures slots are only marked when they actually intersect with the booking
        foreach ($slot_details as $label => $slotInfo) {
            // Parse slot start time from label (e.g., "7:30 AM")
            // strtotime can parse "7:30 AM" format when combined with date
            $slotStartTs = strtotime($date . ' ' . $label);
            if ($slotStartTs === false) continue; // Skip if parsing fails
            
            $slotEndTs = $slotStartTs + 1800; // Slot is 30 minutes (1800 seconds)
            
            // Check if slot overlaps with booking window
            // Slot overlaps if: slot starts at or before booking ends AND slot ends after booking starts
            // Include slots that start exactly at booking end time to show full visual coverage
            // This ensures:
            // - Booking 07:30-09:00 affects slots: 7:30 AM (7:30-8:00), 8:00 AM (8:00-8:30), 8:30 AM (8:30-9:00), 9:00 AM (9:00-9:30)
            // - The slot at the booking end time (09:00 AM) is included for visual consistency
            if ($slotStartTs <= $windowEnd && $slotEndTs > $windowStart) {
                // Track unique booking IDs to count distinct users
                $bookingId = $row['src'] . '_' . $row['id']; // Create unique ID per booking
                if (!in_array($bookingId, $slot_details[$label]['booking_ids'])) {
                    $slot_details[$label]['booking_ids'][] = $bookingId;
                    $slot_details[$label]['user_count']++;
                }
                // Also sum quantities for backward compatibility
                $slot_details[$label]['booked'] += (int)$row['quantity'];
                if ($slot_details[$label]['booked'] >= $slot_details[$label]['stock']) {
                    if (!in_array($label, $booked_slots)) $booked_slots[] = $label; // fully booked
                }
            }
        }

        if ($row['src'] === 'event') {
            $eventStartTs = strtotime($d1 . ' ' . ($row['start_time'] ?? '00:00:00'));
            $eventEndTs = strtotime($d2 . ' ' . ($row['end_time'] ?? '23:59:59'));
            $nowTs = time();
            $eventState = 'Scheduled';
            if ($nowTs < $eventStartTs) {
                $eventState = 'Upcoming';
            } elseif ($nowTs > $eventEndTs) {
                $eventState = 'Completed';
            } else {
                $eventState = 'Ongoing';
            }
            $events[] = [
                'date' => $date,
                'time' => date('g:i A', $windowStart) . ' - ' . date('g:i A', $windowEnd),
                'status' => $row['status'],
                'event_state' => $eventState
            ];
        }
    }

    // Shape response
    $slots = [];
    foreach ($slot_details as $s) {
        $available = max(0, $s['stock'] - $s['booked']);
        $state = $available <= 0 ? 'full' : ($s['booked']>0 ? 'partial' : 'available');
        $slots[] = [
            'time'=>$s['time'],
            'booked'=>$s['booked'],  // Quantity total (for backward compatibility)
            'user_count'=>$s['user_count'],  // Number of distinct users/bookings
            'stock'=>$s['stock'],
            'available'=>$available,
            'state'=>$state
        ];
    }

    echo json_encode(['booked_slots' => $booked_slots, 'events' => $events, 'slots'=>$slots, 'stock'=>(int)$stock]);
    
} catch (Exception $e) {
    error_log("Error in get_booked_slots.php: " . $e->getMessage());
    echo json_encode(['error' => 'Database error', 'booked_slots' => []]);
}
?>
