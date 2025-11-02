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
    // Verify booking belongs to this user and is returnable (approved and not already returned)
    $stmt = $conn->prepare("
        SELECT b.id, b.user_id, b.equipment_id, b.quantity, b.status, b.equipment_status, u.username
        FROM equipment_bookings b
        JOIN users u ON b.user_id = u.id
        WHERE b.id = ? AND u.username = ? AND b.status = 'Approved' 
          AND (b.equipment_status = 'Borrowed' OR b.equipment_status IS NULL OR b.equipment_status = '')
          AND (b.returned_at IS NULL OR b.returned_at = '')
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
    
    // Mark as returned (if equipment_status was NULL, it means it was approved but not yet marked as borrowed, so we set it to Returned)
    $updateStmt = $conn->prepare("
        UPDATE equipment_bookings 
        SET equipment_status = 'Returned', 
            returned_at = NOW(),
            updated_at = NOW()
        WHERE id = ?
    ");
    $updateStmt->bind_param('i', $booking_id);
    $updateStmt->execute();
    $updateStmt->close();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Equipment returned successfully'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
