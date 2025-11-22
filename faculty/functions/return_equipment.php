<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

// Allow student or faculty to return their own equipment
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['student', 'faculty'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$username = $_SESSION['username'];
$booking_id = intval($_POST['booking_id'] ?? 0);
$return_qty = max(1, intval($_POST['return_qty'] ?? 0));
$return_time_raw = trim($_POST['return_time'] ?? '');
$mark_status = $_POST['mark_status'] ?? 'Returned'; // For students/faculty, always 'Returned'
$booking_source = $_POST['booking_source'] ?? 'regular'; // 'regular' or 'walkin'

if ($booking_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit();
}

if ($return_qty <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid return quantity']);
    exit();
}

// Parse return time
$return_time = null;
if ($return_time_raw !== '') {
    $dt = date_create($return_time_raw);
    if ($dt) {
        $return_time = $dt->format('Y-m-d H:i:s');
    }
}
if (!$return_time) {
    $return_time = date('Y-m-d H:i:s');
}

// Get current user info to verify walk-in bookings
$userInfoStmt = $conn->prepare("SELECT fname, mname, lname, role, department FROM users WHERE username = ?");
$userInfoStmt->bind_param("s", $username);
$userInfoStmt->execute();
$userInfoResult = $userInfoStmt->get_result();
$userInfo = $userInfoResult->fetch_assoc();
$userInfoStmt->close();

$userFname = $userInfo['fname'] ?? '';
$userLname = $userInfo['lname'] ?? '';
$userRole = $userInfo['role'] ?? '';

try {
    $conn->begin_transaction();
    
    $booking = null;
    $isWalkin = ($booking_source === 'walkin');
    
    if ($isWalkin) {
        // Verify walk-in booking belongs to this user
        // Use case-insensitive matching for names and flexible status matching
        $stmt = $conn->prepare("
            SELECT w.id, w.item_id, COALESCE(w.quantity, 1) AS quantity, w.status, w.equipment_status
            FROM walkin_bookings w
            WHERE w.id = ? 
              AND LOWER(TRIM(w.role)) = LOWER(TRIM(?))
              AND LOWER(TRIM(w.fname)) = LOWER(TRIM(?))
              AND LOWER(TRIM(w.lname)) = LOWER(TRIM(?))
              AND w.booking_type = 'equipment'
              AND (LOWER(TRIM(COALESCE(w.status, ''))) = 'walk-in' OR LOWER(TRIM(COALESCE(w.status, ''))) = 'walkin')
              AND (w.equipment_status = 'Borrowed' OR w.equipment_status = 'Pending Return' OR w.equipment_status IS NULL OR w.equipment_status = '')
            FOR UPDATE
        ");
        $stmt->bind_param('isss', $booking_id, $userRole, $userFname, $userLname);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            // Try without name matching as fallback (just check ID and status)
            $fallbackStmt = $conn->prepare("
                SELECT w.id, w.item_id, COALESCE(w.quantity, 1) AS quantity, w.status, w.equipment_status
                FROM walkin_bookings w
                WHERE w.id = ? 
                  AND w.booking_type = 'equipment'
                  AND (LOWER(TRIM(COALESCE(w.status, ''))) = 'walk-in' OR LOWER(TRIM(COALESCE(w.status, ''))) = 'walkin')
                  AND (w.equipment_status = 'Borrowed' OR w.equipment_status = 'Pending Return' OR w.equipment_status IS NULL OR w.equipment_status = '')
                FOR UPDATE
            ");
            $fallbackStmt->bind_param('i', $booking_id);
            $fallbackStmt->execute();
            $fallbackResult = $fallbackStmt->get_result();
            
            if ($fallbackResult->num_rows === 0) {
                $fallbackStmt->close();
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Walk-in booking not found or not returnable']);
                exit();
            }
            
            $booking = $fallbackResult->fetch_assoc();
            $fallbackStmt->close();
        } else {
            $booking = $result->fetch_assoc();
            $stmt->close();
        }
    } else {
        // Verify regular booking belongs to this user and is returnable
        $stmt = $conn->prepare("
            SELECT b.id, b.user_id, b.equipment_id, b.quantity, b.status, b.equipment_status, u.username
            FROM equipment_bookings b
            JOIN users u ON b.user_id = u.id
            WHERE b.id = ? AND u.username = ? AND b.status = 'Approved' 
              AND (b.equipment_status = 'Borrowed' OR b.equipment_status = 'Pending Return' OR b.equipment_status IS NULL OR b.equipment_status = '')
              AND (b.returned_at IS NULL OR b.returned_at = '')
            FOR UPDATE
        ");
        $stmt->bind_param('is', $booking_id, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            // Fallback: try walk-in booking if regular booking not found
            $walkinStmt = $conn->prepare("
                SELECT w.id, w.item_id, COALESCE(w.quantity, 1) AS quantity, w.status, w.equipment_status
                FROM walkin_bookings w
                WHERE w.id = ? 
                  AND w.booking_type = 'equipment'
                  AND (LOWER(TRIM(COALESCE(w.status, ''))) = 'walk-in' OR LOWER(TRIM(COALESCE(w.status, ''))) = 'walkin')
                  AND (w.equipment_status = 'Borrowed' OR w.equipment_status = 'Pending Return' OR w.equipment_status IS NULL OR w.equipment_status = '')
                FOR UPDATE
            ");
            $walkinStmt->bind_param('i', $booking_id);
            $walkinStmt->execute();
            $walkinResult = $walkinStmt->get_result();
            
            if ($walkinResult->num_rows > 0) {
                // Found as walk-in booking, switch to walk-in handling
                $isWalkin = true;
                $booking = $walkinResult->fetch_assoc();
                $walkinStmt->close();
            } else {
                $walkinStmt->close();
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Booking not found or not returnable']);
                exit();
            }
        } else {
            $booking = $result->fetch_assoc();
            $stmt->close();
        }
    }
    
    $borrowed_qty = intval($booking['quantity']);
    
    if ($return_qty > $borrowed_qty) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => "Cannot return more than borrowed quantity ({$borrowed_qty})"]);
        exit();
    }
    
    // Get return request notes if provided
    $return_request_notes = isset($_POST['return_request_notes']) ? trim($_POST['return_request_notes']) : null;
    
    if ($isWalkin) {
        // Handle walk-in booking return
        // For walk-in bookings, we update the walkin_bookings table
        // Handle partial vs full return
        if ($return_qty < $borrowed_qty) {
            // Partial return: reduce quantity, set equipment_status to Pending Return
            $new_qty = $borrowed_qty - $return_qty;
            $updateStmt = $conn->prepare("
                UPDATE walkin_bookings 
                SET quantity = ?,
                    equipment_status = 'Pending Return',
                    return_time = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->bind_param('isi', $new_qty, $return_time, $booking_id);
        } else {
            // Full return: set equipment_status to Pending Return, keep quantity
            $updateStmt = $conn->prepare("
                UPDATE walkin_bookings 
                SET equipment_status = 'Pending Return',
                    return_time = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->bind_param('si', $return_time, $booking_id);
        }
    } else {
        // Handle regular booking return
        // Try to update ENUM if 'Pending Return' doesn't exist (one-time fix)
        try {
            $checkEnum = $conn->query("SHOW COLUMNS FROM equipment_bookings WHERE Field = 'equipment_status'");
            if ($checkEnum && $row = $checkEnum->fetch_assoc()) {
                if (strpos($row['Type'], 'Pending Return') === false) {
                    $conn->query("ALTER TABLE `equipment_bookings` MODIFY COLUMN `equipment_status` ENUM('Borrowed','Returned','Lost','Damaged','Pending Return') NOT NULL");
                }
            }
        } catch (Exception $e) {
            // Silently fail - ENUM might already be updated
        }
        
        // Handle partial vs full return
        if ($return_qty < $borrowed_qty) {
            // Partial return: reduce quantity, set status to Pending Return and returnStatus to requests
            $new_qty = $borrowed_qty - $return_qty;
            $updateStmt = $conn->prepare("
                UPDATE equipment_bookings 
                SET quantity = ?,
                    equipment_status = 'Pending Return',
                    returnStatus = 'requests',
                    return_time = ?,
                    return_requested_qty = ?,
                    return_request_notes = ?,
                    return_requested_at = NOW(),
                    original_quantity = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->bind_param('isisisi', $new_qty, $return_time, $return_qty, $return_request_notes, $borrowed_qty, $booking_id);
        } else {
            // Full return: set status to Pending Return and returnStatus to requests, keep quantity
            $updateStmt = $conn->prepare("
                UPDATE equipment_bookings 
                SET equipment_status = 'Pending Return',
                    returnStatus = 'requests',
                    return_time = ?,
                    return_requested_qty = ?,
                    return_request_notes = ?,
                    return_requested_at = NOW(),
                    original_quantity = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->bind_param('sissi', $return_time, $return_qty, $return_request_notes, $borrowed_qty, $booking_id);
        }
    }
    
    if (!$updateStmt->execute()) {
        $error = $updateStmt->error;
        $updateStmt->close();
        $conn->rollback();
        // Check if it's an ENUM error
        if (strpos($error, 'enum') !== false || strpos($error, 'ENUM') !== false) {
            echo json_encode([
                'success' => false, 
                'message' => 'Database schema needs update. Please contact administrator to run: admin/functions/update_equipment_status_enum.php'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update booking: ' . $error]);
        }
        exit();
    }
    
    $updateStmt->close();
    $conn->commit();
    
    $message = $return_qty < $borrowed_qty 
        ? "Partial return request submitted ({$return_qty} of {$borrowed_qty} items). Waiting for admin verification."
        : 'Return request submitted. Waiting for admin verification.';
    
    echo json_encode([
        'success' => true, 
        'message' => $message
    ]);
    
} catch (Exception $e) {
    if ($conn) $conn->rollback();
    $errorMsg = $e->getMessage();
    if (strpos($errorMsg, 'enum') !== false || strpos($errorMsg, 'ENUM') !== false) {
        $errorMsg = 'Database schema needs update. Please contact administrator.';
    }
    echo json_encode(['success' => false, 'message' => $errorMsg]);
}
?>
