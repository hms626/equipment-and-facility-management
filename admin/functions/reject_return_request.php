<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$booking_id = isset($input['booking_id']) ? intval($input['booking_id']) : 0;
$booking_source = isset($input['booking_source']) ? $input['booking_source'] : 'regular'; // 'regular' or 'walkin'
$reason = isset($input['reason']) ? trim($input['reason']) : '';

if ($booking_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit();
}

try {
    if ($booking_source === 'walkin') {
        // Update walk-in booking to reject return request
        // Set equipment_status to 'Borrowed' and clear return_time
        $stmt = $conn->prepare("UPDATE walkin_bookings SET equipment_status = 'Borrowed', return_time = NULL WHERE id = ? AND booking_type = 'equipment'");
        $stmt->bind_param('i', $booking_id);
    } else {
        // Update regular booking to reject return request
        // Set equipment_status to 'Borrowed' and returnStatus to 'rejected'
        $check = $conn->query("SHOW COLUMNS FROM equipment_bookings LIKE 'rejection_reason'");
        
        if ($check && $check->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE equipment_bookings SET equipment_status = 'Borrowed', updated_at = NOW(), rejection_reason = ?, returnStatus = 'rejected' WHERE id = ?");
            $stmt->bind_param('si', $reason, $booking_id);
        } else {
            $stmt = $conn->prepare("UPDATE equipment_bookings SET equipment_status = 'Borrowed', updated_at = NOW(), returnStatus = 'rejected' WHERE id = ?");
            $stmt->bind_param('i', $booking_id);
        }
    }
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Return request rejected successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to reject return request: ' . $stmt->error
        ]);
    }
    
    $stmt->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>

