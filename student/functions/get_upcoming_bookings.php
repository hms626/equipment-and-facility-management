<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
header('Content-Type: application/json');

// Ensure correct timezone for datetime comparisons
date_default_timezone_set('Asia/Manila');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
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
    
    if ($type === 'facility') {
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
                    AND fb.status = 'Approved'
                    
                    UNION ALL
                    
                    SELECT wb.from_date as booking_date, wb.start_time, wb.end_time, wb.status,
                           CONCAT(wb.fname, ' ', wb.lname) as requester,
                           wb.to_date as to_date,
                           NULL as event_status
                    FROM walkin_bookings wb
                    WHERE wb.item_id = ? AND wb.booking_type = 'facility'
                    AND (wb.from_date > ? OR (wb.from_date = ? AND COALESCE(wb.end_time, '23:59:59') > ?))
                    AND wb.status = 'Walk-in'
                    
                    UNION ALL
                    
                    SELECT e.date_from as booking_date, e.start_time, e.end_time, 'Event' as status,
                           e.name as requester,
                           e.date_to as to_date,
                           e.status as event_status
                    FROM event e
                    JOIN event_facilities ef ON e.id = ef.event_id
                    WHERE ef.facility_id = ?
                    AND (e.date_from > ? OR (e.date_from = ? AND COALESCE(e.end_time, '23:59:59') > ?))
                    AND e.status IN ('Upcoming', 'Ongoing')
                ) combined_bookings
                ORDER BY booking_date, start_time
                LIMIT 20";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssisssisss", $item_id, $current_date, $current_date, $current_time, $item_id, $current_date, $current_date, $current_time, $item_id, $current_date, $current_date, $current_time);
    } else {
        echo json_encode(['error' => 'Invalid type', 'bookings' => []]);
        exit();
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $date_display = date('Y-m-d', strtotime($row['booking_date']));
        
        // If this is a walk-in booking, check for date range
        if ($row['status'] === 'Walk-in' && !empty($row['to_date']) && $row['to_date'] !== $row['booking_date']) {
            $date_display = date('Y-m-d', strtotime($row['booking_date'])) . ' to ' . date('Y-m-d', strtotime($row['to_date']));
        }
        
        $isEvent = ($row['status'] === 'Event');
        $eventState = null;
        if ($isEvent) {
            if (!empty($row['event_status'])) {
                $eventState = $row['event_status'];
            } else {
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

