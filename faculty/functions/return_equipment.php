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

if ($booking_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit();
}

try {
    // Verify booking belongs to this user and is returnable (approved and not already returned/pending)
    $stmt = $conn->prepare("
        SELECT b.id, b.user_id, b.equipment_id, b.quantity, b.status, b.equipment_status, u.username
        FROM equipment_bookings b
        JOIN users u ON b.user_id = u.id
        WHERE b.id = ? AND u.username = ? AND b.status = 'Approved' 
          AND (b.equipment_status = 'Borrowed' OR b.equipment_status IS NULL OR b.equipment_status = '')
          AND (b.returned_at IS NULL OR b.returned_at = '')
          AND (b.equipment_status != 'Pending Return')
        FOR UPDATE
    ");
    $stmt->bind_param('is', $booking_id, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        echo json_encode(['success' => false, 'message' => 'Booking not found or not returnable']);
        exit();
    }
    
    $booking = $result->fetch_assoc();
    $stmt->close();
    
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
    
    // Mark as Pending Return - waiting for admin verification
    $updateStmt = $conn->prepare("
        UPDATE equipment_bookings 
        SET equipment_status = 'Pending Return', 
            updated_at = NOW()
        WHERE id = ?
    ");
    $updateStmt->bind_param('i', $booking_id);
    
    if (!$updateStmt->execute()) {
        $error = $updateStmt->error;
        $updateStmt->close();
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
    
    echo json_encode([
        'success' => true, 
        'message' => 'Return request submitted. Waiting for admin verification.'
    ]);
    
} catch (Exception $e) {
    $errorMsg = $e->getMessage();
    if (strpos($errorMsg, 'enum') !== false || strpos($errorMsg, 'ENUM') !== false) {
        $errorMsg = 'Database schema needs update. Please contact administrator.';
    }
    echo json_encode(['success' => false, 'message' => $errorMsg]);
}
?>
