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
        // Query upcoming equipment bookings including walk-in bookings
        $sql = "SELECT booking_date, start_time, end_time, status, requester FROM (
                    SELECT eb.booking_date, eb.start_time, eb.end_time, eb.status,
                           CONCAT(u.fname, ' ', u.lname) as requester
                    FROM equipment_bookings eb
                    JOIN users u ON eb.user_id = u.id
                    WHERE eb.equipment_id = ? 
                    AND (eb.booking_date > ? OR (eb.booking_date = ? AND eb.end_time > ?))
                    AND eb.status IN ('Approved', 'Pending', 'Ongoing')
                    
                    UNION ALL
                    
                    SELECT wb.from_date as booking_date, wb.start_time, wb.end_time, wb.status,
                           CONCAT(wb.fname, ' ', wb.lname) as requester
                    FROM walkin_bookings wb
                    WHERE wb.item_id = ? AND wb.booking_type = 'equipment'
                    AND (wb.to_date > ? OR (wb.to_date = ? AND wb.end_time > ?))
                    AND wb.status = 'Walk-in'
                ) combined_bookings
                ORDER BY booking_date, start_time
                LIMIT 10";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssisss", $item_id, $current_date, $current_date, $current_time, $item_id, $current_date, $current_date, $current_time);
        
    } else if ($type === 'facility') {
        // Query upcoming facility bookings including walk-in bookings
        $sql = "SELECT booking_date, start_time, end_time, status, requester FROM (
                    SELECT fb.booking_date, fb.start_time, fb.end_time, fb.status,
                           CONCAT(u.fname, ' ', u.lname) as requester
                    FROM facility_bookings fb
                    JOIN users u ON fb.user_id = u.id
                    WHERE fb.facility_id = ? 
                    AND (fb.booking_date > ? OR (fb.booking_date = ? AND fb.end_time > ?))
                    AND fb.status IN ('Approved', 'Pending', 'Ongoing')
                    
                    UNION ALL
                    
                    SELECT wb.from_date as booking_date, wb.start_time, wb.end_time, wb.status,
                           CONCAT(wb.fname, ' ', wb.lname) as requester
                    FROM walkin_bookings wb
                    WHERE wb.item_id = ? AND wb.booking_type = 'facility'
                    AND (wb.to_date > ? OR (wb.to_date = ? AND wb.end_time > ?))
                    AND wb.status = 'Walk-in'
                ) combined_bookings
                ORDER BY booking_date, start_time
                LIMIT 10";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssisss", $item_id, $current_date, $current_date, $current_time, $item_id, $current_date, $current_date, $current_time);
    } else {
        echo json_encode(['error' => 'Invalid type', 'bookings' => []]);
        exit();
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        // For walk-in bookings, check if it's a date range
        $date_display = date('Y-m-d', strtotime($row['booking_date']));
        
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
                
                if ($from_date !== $to_date) {
                    $date_display = date('Y-m-d', strtotime($from_date)) . ' to ' . date('Y-m-d', strtotime($to_date));
                }
            }
            $walkin_stmt->close();
        }
        
        $bookings[] = [
            'date' => $date_display,
            'time' => date('g:i A', strtotime($row['start_time'])) . ' - ' . date('g:i A', strtotime($row['end_time'])),
            'status' => $row['status'],
            'requester' => $row['requester']
        ];
    }
    
    echo json_encode(['bookings' => $bookings]);
    
} catch (Exception $e) {
    error_log("Error in get_upcoming_bookings.php: " . $e->getMessage());
    echo json_encode(['error' => 'Database error', 'bookings' => []]);
}
?>
