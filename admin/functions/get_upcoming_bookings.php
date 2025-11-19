<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
header('Content-Type: application/json');

// Ensure correct timezone for datetime comparisons
date_default_timezone_set('Asia/Manila');

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$item_id = intval($_GET['item_id'] ?? 0);
$type = $_GET['type'] ?? '';

if ($item_id <= 0 || empty($type)) {
    echo json_encode(['error' => 'Invalid parameters', 'bookings' => []]);
    exit();
}

$bookings = [];

try {
    $current_date = date('Y-m-d');
    $current_time = date('H:i:s');
    
    if ($type === 'equipment') {
        // Query upcoming equipment bookings including walk-in bookings and events
        // Use from_date (scheduled date) instead of booking_date (creation timestamp)
        $sql = "SELECT booking_date, start_time, end_time, status, requester, to_date, event_status FROM (
                    SELECT eb.from_date as booking_date, eb.start_time, eb.end_time, eb.status,
                           CONCAT(u.fname, ' ', u.lname) as requester,
                           eb.to_date as to_date,
                           NULL as event_status
                    FROM equipment_bookings eb
                    JOIN users u ON eb.user_id = u.id
                    WHERE eb.equipment_id = ? 
                    AND (eb.from_date > ? OR (eb.from_date = ? AND COALESCE(eb.end_time, '23:59:59') > ?))
                    AND eb.status IN ('Approved', 'Pending', 'Ongoing')
                    
                    UNION ALL
                    
                    SELECT wb.from_date as booking_date, wb.start_time, wb.end_time, wb.status,
                           CONCAT(wb.fname, ' ', wb.lname) as requester,
                           wb.to_date as to_date,
                           NULL as event_status
                    FROM walkin_bookings wb
                    WHERE wb.item_id = ? AND wb.booking_type = 'equipment'
                    AND (wb.to_date > ? OR (wb.to_date = ? AND COALESCE(wb.end_time, '23:59:59') > ?))
                    AND wb.status = 'Walk-in'
                    
                    UNION ALL
                    
                    SELECT e.date_from as booking_date, e.start_time, e.end_time, 'Event' as status,
                           e.name as requester,
                           e.date_to as to_date,
                           e.status as event_status
                    FROM event e
                    JOIN event_equipment ee ON e.id = ee.event_id
                    WHERE ee.equipment_id = ?
                    AND (e.date_to > ? OR (e.date_to = ? AND COALESCE(e.end_time, '23:59:59') > ?))
                    AND e.status IN ('Upcoming', 'Ongoing')
                ) combined_bookings
                ORDER BY booking_date, start_time
                LIMIT 10";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssisssisss", $item_id, $current_date, $current_date, $current_time, $item_id, $current_date, $current_date, $current_time, $item_id, $current_date, $current_date, $current_time);
        
    } else if ($type === 'facility') {
        // Query upcoming facility bookings including walk-in bookings and events
        $sql = "SELECT booking_date, start_time, end_time, status, requester, to_date, event_status FROM (
                    SELECT fb.from_date as booking_date, fb.start_time, fb.end_time, fb.status,
                           CONCAT(u.fname, ' ', u.lname) as requester,
                           fb.to_date as to_date,
                           NULL as event_status
                    FROM facility_bookings fb
                    JOIN users u ON fb.user_id = u.id
                    WHERE fb.facility_id = ? 
                    AND (fb.from_date > ? OR (fb.from_date = ? AND COALESCE(fb.end_time, '23:59:59') > ?))
                    AND fb.status IN ('Approved', 'Pending')
                    
                    UNION ALL
                    
                    SELECT wb.from_date as booking_date, wb.start_time, wb.end_time, wb.status,
                           CONCAT(wb.fname, ' ', wb.lname) as requester,
                           wb.to_date as to_date,
                           NULL as event_status
                    FROM walkin_bookings wb
                    WHERE wb.item_id = ? AND wb.booking_type = 'facility'
                    AND (wb.to_date > ? OR (wb.to_date = ? AND COALESCE(wb.end_time, '23:59:59') > ?))
                    AND wb.status = 'Walk-in'
                    
                    UNION ALL
                    
                    SELECT e.date_from as booking_date, e.start_time, e.end_time, 'Event' as status,
                           e.name as requester,
                           e.date_to as to_date,
                           e.status as event_status
                    FROM event e
                    JOIN event_facilities ef ON e.id = ef.event_id
                    WHERE ef.facility_id = ?
                    AND (e.date_to > ? OR (e.date_to = ? AND COALESCE(e.end_time, '23:59:59') > ?))
                    AND e.status IN ('Upcoming', 'Ongoing')
                ) combined_bookings
                ORDER BY booking_date, start_time
                LIMIT 10";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssisssisss", $item_id, $current_date, $current_date, $current_time, $item_id, $current_date, $current_date, $current_time, $item_id, $current_date, $current_date, $current_time);
    } else {
        echo json_encode(['error' => 'Invalid type', 'bookings' => []]);
        exit();
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        // Use the booking_date directly from database - it's already in YYYY-MM-DD format
        // Only format if it's not already in the correct format
        $booking_date_raw = $row['booking_date'];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date_raw)) {
            // Already in YYYY-MM-DD format, use directly
            $date_display = $booking_date_raw;
        } else {
            // Try to parse and format
            $date_display = date('Y-m-d', strtotime($booking_date_raw));
        }
        
        // If this is a walk-in booking, we need to get the date range
        if ($row['status'] === 'Walk-in') {
            // Query to get the full date range for this walk-in booking
            $walkin_sql = "SELECT from_date, to_date FROM walkin_bookings 
                          WHERE item_id = ? AND booking_type = ? 
                          AND start_time = ? AND status = 'Walk-in' 
                          LIMIT 1";
            $walkin_stmt = $conn->prepare($walkin_sql);
            $walkin_stmt->bind_param("iss", $item_id, $type, $row['start_time']);
            $walkin_stmt->execute();
            $walkin_result = $walkin_stmt->get_result();
            
            if ($walkin_row = $walkin_result->fetch_assoc()) {
                $from_date = $walkin_row['from_date'];
                $to_date = $walkin_row['to_date'];
                
                // Use dates directly if already in YYYY-MM-DD format
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
                    $from_formatted = $from_date;
                } else {
                    $from_formatted = date('Y-m-d', strtotime($from_date));
                }
                
                if ($from_date !== $to_date) {
                    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
                        $to_formatted = $to_date;
                    } else {
                        $to_formatted = date('Y-m-d', strtotime($to_date));
                    }
                    $date_display = $from_formatted . ' to ' . $to_formatted;
                } else {
                    $date_display = $from_formatted;
                }
            }
            $walkin_stmt->close();
        }
        
        $isEvent = ($row['status'] === 'Event');
        $eventState = null;
        if ($isEvent) {
            // Prefer DB status if provided
            if (!empty($row['event_status'])) {
                $eventState = $row['event_status'];
            }
            // Compute precise state based on full datetime window as fallback
            if ($eventState === null || $eventState === '') {
                $fromDate = $row['booking_date'];
                $toDate   = $row['to_date'] ?? $row['booking_date'];
                $startTs = strtotime($fromDate . ' ' . ($row['start_time'] ?: '00:00:00'));
                $endTs   = strtotime($toDate . ' ' . ($row['end_time'] ?: '23:59:59'));
                $nowTs   = time();
                if ($nowTs < $startTs) {
                    $eventState = 'Upcoming';
                } elseif ($nowTs > $endTs) {
                    $eventState = 'Completed';
                } else {
                    $eventState = 'Ongoing';
                }
            }
        }

        $bookings[] = [
            'date' => $date_display,
            'time' => date('g:i A', strtotime($row['start_time'])) . ' - ' . date('g:i A', strtotime($row['end_time'])),
            'status' => $row['status'],
            'requester' => $row['requester'],
            'is_event' => $isEvent,
            'event_state' => $eventState
        ];
    }
    
    echo json_encode(['bookings' => $bookings]);
    
} catch (Exception $e) {
    error_log("Error in get_upcoming_bookings.php: " . $e->getMessage());
    echo json_encode(['error' => 'Database error', 'bookings' => []]);
}
?>
