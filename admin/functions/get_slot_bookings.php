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

// Normalize time string to 24-hour format (HH:MM)
function normalizeTime($timeStr) {
    if (empty($timeStr)) return '';
    
    // If already in 24-hour format (HH:MM), return as is
    if (preg_match('/^\d{2}:\d{2}$/', $timeStr)) {
        return $timeStr;
    }
    
    // Try to parse "H:MM AM/PM" or "HH:MM AM/PM" format
    // Use strtotime which handles various time formats
    $timestamp = strtotime($timeStr);
    if ($timestamp === false) {
        // Fallback: try date_parse
        $parts = date_parse($timeStr);
        if ($parts === false || !isset($parts['hour']) || !isset($parts['minute'])) {
            return $timeStr; // Return original if can't parse
        }
        $hour = $parts['hour'];
        $minute = $parts['minute'];
        
        // Handle AM/PM
        if (isset($parts['am_pm'])) {
            if ($parts['am_pm'] == 'am' && $hour == 12) {
                $hour = 0;
            } elseif ($parts['am_pm'] == 'pm' && $hour != 12) {
                $hour += 12;
            }
        }
        
        return sprintf('%02d:%02d', $hour, $minute);
    }
    
    // Convert timestamp to HH:MM format
    return date('H:i', $timestamp);
}

$date = $_GET['date'] ?? '';
$item_id = intval($_GET['item_id'] ?? 0);
$type = strtolower($_GET['type'] ?? '');
$slot_time = $_GET['slot_time'] ?? ''; // e.g., "07:30" or "7:30 AM" or empty for all bookings
$get_all = isset($_GET['get_all']) && $_GET['get_all'] === '1'; // Flag to get all bookings for date

if (empty($date) || $item_id <= 0 || empty($type)) {
    echo json_encode(['error' => 'Invalid parameters', 'bookings' => []]);
    exit();
}

$slotStartTime = null;
$slotEndTime = null;
$normalizedSlotTime = null;

// If slot_time is provided and get_all is not set, process slot time
if (!empty($slot_time) && !$get_all) {
    // Normalize slot time to 24-hour format
    $normalizedSlotTime = normalizeTime($slot_time);
    if (empty($normalizedSlotTime)) {
        echo json_encode(['error' => 'Invalid slot time format', 'bookings' => []]);
        exit();
    }

    // Parse normalized time to get hour and minute
    $timeParts = explode(':', $normalizedSlotTime);
    if (count($timeParts) !== 2) {
        echo json_encode(['error' => 'Invalid slot time format', 'bookings' => []]);
        exit();
    }

    $hour = intval($timeParts[0]);
    $minute = intval($timeParts[1]);

    // Validate hour and minute
    if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59) {
        echo json_encode(['error' => 'Invalid slot time values', 'bookings' => []]);
        exit();
    }

    // Create timestamp for slot start (slot is 30 minutes)
    $slotStartTs = strtotime($date . ' ' . sprintf('%02d:%02d:00', $hour, $minute));
    if ($slotStartTs === false) {
        echo json_encode(['error' => 'Invalid date or time', 'bookings' => []]);
        exit();
    }

    $slotEndTs = $slotStartTs + 1800; // 30 minutes
    $slotStartTime = date('H:i:s', $slotStartTs);
    $slotEndTime = date('H:i:s', $slotEndTs);
}

$bookings = [];

try {
    if ($type === 'equipment') {
        // Build SQL query based on whether we're filtering by slot time or getting all bookings
        if ($slotStartTime && $slotEndTime) {
            // Get equipment bookings that overlap with this slot
            // Slot overlaps if: slot_start < booking_end AND slot_end > booking_start
            $sql = "(SELECT eb.id, eb.from_date, eb.to_date, eb.start_time, eb.end_time, eb.quantity, eb.status, eb.purpose,
                            CONCAT(u.fname, ' ', u.lname) as user_name, u.username, u.role, u.department,
                            e.name as item_name,
                            'Online' as booking_type, eb.user_id
                     FROM equipment_bookings eb
                     JOIN users u ON eb.user_id = u.id
                     JOIN equipment e ON eb.equipment_id = e.id
                     WHERE eb.equipment_id = ? 
                     AND eb.status IN ('Approved', 'Pending', 'Ongoing')
                     AND ? >= eb.from_date 
                     AND ? <= COALESCE(NULLIF(eb.to_date, '0000-00-00'), eb.from_date)
                     AND TIME(?) < TIME(eb.end_time)
                     AND TIME(?) > TIME(eb.start_time))
                     
                     UNION ALL
                     
                     (SELECT wb.id, wb.from_date, wb.to_date, wb.start_time, 
                             COALESCE(NULLIF(wb.end_time, ''), ADDTIME(wb.start_time, '01:00:00')) as end_time,
                             LEAST(COALESCE(wb.quantity, 1), 3) as quantity, wb.status, wb.purpose,
                             CONCAT(wb.fname, ' ', wb.lname) as user_name, '' as username,
                             wb.role, wb.department,
                             e.name as item_name,
                             'Walk-in' as booking_type, NULL as user_id
                      FROM walkin_bookings wb
                      JOIN equipment e ON wb.item_id = e.id
                      WHERE wb.booking_type = 'equipment' 
                      AND wb.item_id = ?
                      AND COALESCE(wb.status, '') IN ('Walk-in', 'Borrowed')
                      AND ? >= wb.from_date 
                      AND ? <= COALESCE(NULLIF(wb.to_date, '0000-00-00'), wb.from_date)
                      AND TIME(?) < TIME(COALESCE(NULLIF(wb.end_time, ''), ADDTIME(wb.start_time, '01:00:00')))
                      AND TIME(?) > TIME(wb.start_time)
                      AND NOT EXISTS (
                          SELECT 1 FROM equipment_bookings eb
                          JOIN users u ON eb.user_id = u.id
                          WHERE eb.equipment_id = wb.item_id
                          AND eb.from_date = wb.from_date
                          AND COALESCE(NULLIF(eb.to_date, '0000-00-00'), eb.from_date) = COALESCE(NULLIF(wb.to_date, '0000-00-00'), wb.from_date)
                          AND eb.start_time = wb.start_time
                          AND eb.end_time = COALESCE(NULLIF(wb.end_time, ''), ADDTIME(wb.start_time, '01:00:00'))
                          AND CONCAT(u.fname, ' ', u.lname) = CONCAT(wb.fname, ' ', wb.lname)
                          AND eb.status IN ('Approved', 'Pending', 'Ongoing')
                      ))";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('isssssssss', 
                $item_id, $date, $date, $slotStartTime, $slotEndTime,
                $item_id, $date, $date, $slotStartTime, $slotEndTime
            );
        } else {
            // Get all bookings for the date (no slot time filter)
            $sql = "(SELECT eb.id, eb.from_date, eb.to_date, eb.start_time, eb.end_time, eb.quantity, eb.status, eb.purpose,
                            CONCAT(u.fname, ' ', u.lname) as user_name, u.username, u.role, u.department,
                            e.name as item_name,
                            'Online' as booking_type, eb.user_id
                     FROM equipment_bookings eb
                     JOIN users u ON eb.user_id = u.id
                     JOIN equipment e ON eb.equipment_id = e.id
                     WHERE eb.equipment_id = ? 
                     AND eb.status IN ('Approved', 'Pending', 'Ongoing')
                     AND ? >= eb.from_date 
                     AND ? <= COALESCE(NULLIF(eb.to_date, '0000-00-00'), eb.from_date))
                     
                     UNION ALL
                     
                     (SELECT wb.id, wb.from_date, wb.to_date, wb.start_time, 
                             COALESCE(NULLIF(wb.end_time, ''), ADDTIME(wb.start_time, '01:00:00')) as end_time,
                             LEAST(COALESCE(wb.quantity, 1), 3) as quantity, wb.status, wb.purpose,
                             CONCAT(wb.fname, ' ', wb.lname) as user_name, '' as username,
                             wb.role, wb.department,
                             e.name as item_name,
                             'Walk-in' as booking_type, NULL as user_id
                      FROM walkin_bookings wb
                      JOIN equipment e ON wb.item_id = e.id
                      WHERE wb.booking_type = 'equipment' 
                      AND wb.item_id = ?
                      AND COALESCE(wb.status, '') IN ('Walk-in', 'Borrowed')
                      AND ? >= wb.from_date 
                      AND ? <= COALESCE(NULLIF(wb.to_date, '0000-00-00'), wb.from_date)
                      AND NOT EXISTS (
                          SELECT 1 FROM equipment_bookings eb
                          JOIN users u ON eb.user_id = u.id
                          WHERE eb.equipment_id = wb.item_id
                          AND eb.from_date = wb.from_date
                          AND COALESCE(NULLIF(eb.to_date, '0000-00-00'), eb.from_date) = COALESCE(NULLIF(wb.to_date, '0000-00-00'), wb.from_date)
                          AND eb.start_time = wb.start_time
                          AND eb.end_time = COALESCE(NULLIF(wb.end_time, ''), ADDTIME(wb.start_time, '01:00:00'))
                          AND CONCAT(u.fname, ' ', u.lname) = CONCAT(wb.fname, ' ', wb.lname)
                          AND eb.status IN ('Approved', 'Pending', 'Ongoing')
                      ))";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('isssss', 
                $item_id, $date, $date,
                $item_id, $date, $date
            );
        }
    } else {
        echo json_encode(['error' => 'Invalid type', 'bookings' => []]);
        exit();
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        // Use dates directly from database - they're already in YYYY-MM-DD format
        $fromDate = $row['from_date'];
        $toDate = ($row['to_date'] && $row['to_date'] !== '0000-00-00' && $row['to_date'] !== $fromDate) ? $row['to_date'] : $fromDate;
        
        // Ensure dates are in YYYY-MM-DD format (they should be from DATE columns)
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            // If not in correct format, try to parse
            $fromDate = date('Y-m-d', strtotime($fromDate));
        }
        if ($toDate !== $fromDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = date('Y-m-d', strtotime($toDate));
        }
        
        $dateRange = $fromDate;
        if ($toDate !== $fromDate) {
            $dateRange = $fromDate . ' to ' . $toDate;
        }
        
        $timeRange = date('g:i A', strtotime($row['start_time'])) . ' - ' . date('g:i A', strtotime($row['end_time']));
        
        // For walk-ins without user_id, use username as identifier
        $userId = $row['user_id'] ? (int)$row['user_id'] : ($row['username'] ? 'walkin_' . md5($row['username'] . $row['user_name']) : null);
        
        $bookings[] = [
            'user_name' => $row['user_name'],
            'username' => $row['username'],
            'user_id' => $userId,
            'role' => $row['role'] ?? '',
            'department' => $row['department'] ?? '',
            'quantity' => (int)$row['quantity'],
            'time_range' => $timeRange,
            'date_range' => $dateRange,
            'start_time' => date('g:i A', strtotime($row['start_time'])),
            'end_time' => date('g:i A', strtotime($row['end_time'])),
            'd1' => $fromDate,
            'd2' => $toDate,
            'booking_type' => $row['booking_type'],
            'status' => $row['status'],
            'purpose' => $row['purpose'] ?? '',
            'item_name' => $row['item_name'] ?? ''
        ];
    }
    
    $stmt->close();
    
    // Filter overlapping bookings: if walk-in bookings exist for this slot, show only walk-in bookings
    // This prevents double display of walk-in and approved bookings for the same time slot
    // Applies to all equipment types and IDs
    if (!empty($slot_time) && !$get_all && !empty($normalizedSlotTime)) {
        // First, filter bookings that overlap with the specific slot time and date range
        // Exclude "Returned" bookings as they are no longer active
        $slotBookings = array_filter($bookings, function($b) use ($normalizedSlotTime, $date) {
            // Normalize booking start and end times for comparison
            $bookingStartTime = normalizeTime($b['start_time']);
            $bookingEndTime = isset($b['end_time']) ? normalizeTime($b['end_time']) : '';

            // Convert to timestamps for the provided date so we can test overlap
            $slotTs = strtotime($date . ' ' . $normalizedSlotTime);
            $bStartTs = strtotime($date . ' ' . $bookingStartTime);
            if ($bStartTs === false) return false;

            if (empty($bookingEndTime)) {
                $bEndTs = $bStartTs + 3600; // assume 1 hour default if no end_time
            } else {
                $bEndTs = strtotime($date . ' ' . $bookingEndTime);
                if ($bEndTs === false) $bEndTs = $bStartTs + 3600;
            }

            // Slot overlaps booking if slot start is >= booking start and < booking end
            $overlaps = ($slotTs >= $bStartTs && $slotTs < $bEndTs);

            return $overlaps && $b['d1'] <= $date && $b['d2'] >= $date && $b['status'] !== 'Returned';
        });
        
        // Check if walk-in bookings exist in the filtered slot bookings
        $hasWalkIn = false;
        foreach ($slotBookings as $booking) {
            if ($booking['booking_type'] === 'Walk-in') {
                $hasWalkIn = true;
                break;
            }
        }
        
        // If walk-in bookings exist, filter to show only walk-in bookings for this slot
        if ($hasWalkIn) {
            $bookings = array_filter($slotBookings, function($b) {
                return $b['booking_type'] === 'Walk-in';
            });
            // Re-index array after filtering
            $bookings = array_values($bookings);
        } else {
            // If no walk-ins, use the slot-matched bookings (already filtered to exclude Returned)
            $bookings = array_values($slotBookings);
        }
    } else {
        // For get_all queries, also filter out Returned bookings
        $bookings = array_filter($bookings, function($b) {
            return $b['status'] !== 'Returned';
        });
        $bookings = array_values($bookings);
    }
    
    // Prepare debug information
    $debugInfo = [
        'received_slot' => $slot_time,
        'normalized_slot' => $normalizedSlotTime,
        'slot_start_time' => $slotStartTime,
        'slot_end_time' => $slotEndTime,
        'get_all' => $get_all,
        'matched_count' => count($bookings),
        'date' => $date,
        'item_id' => $item_id,
        'type' => $type
    ];
    
    echo json_encode([
        'debug' => $debugInfo,
        'bookings' => $bookings
    ]);
    
} catch (Exception $e) {
    error_log("Error in get_slot_bookings.php: " . $e->getMessage());
    echo json_encode([
        'error' => 'Database error',
        'debug' => [
            'error_message' => $e->getMessage(),
            'received_slot' => $slot_time ?? 'N/A',
            'normalized_slot' => $normalizedSlotTime ?? 'N/A'
        ],
        'bookings' => []
    ]);
}
?>

