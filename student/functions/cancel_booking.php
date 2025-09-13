<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit();
}

$username = $_SESSION['username'];

$bookingType = $_POST['booking_type'] ?? '';
$bookingDate = $_POST['from_date'] ?? '';
$reason = $_POST['reason'] ?? '';

if(!$bookingType || !$bookingDate || !$reason){
    echo json_encode(['success'=>false,'message'=>'Missing data']);
    exit();
}

// Determine table
if($bookingType === 'Equipment'){
    $table = 'equipment_bookings';
} elseif($bookingType === 'Facility'){
    $table = 'facility_bookings';
} else {
    echo json_encode(['success'=>false,'message'=>'Invalid booking type']);
    exit();
}

// Update the booking status and save the cancellation reason
$stmt = $conn->prepare("
    UPDATE $table b
    JOIN users u ON b.user_id=u.id
    SET b.status='Cancelled', b.cancellation_reason=?
    WHERE u.username=? AND b.from_date=? AND b.status='Pending'
");

if(!$stmt){
    echo json_encode(['success'=>false,'message'=>'Prepare failed: '.$conn->error]);
    exit();
}

$stmt->bind_param("sss", $reason, $username, $bookingDate);

if($stmt->execute()){
    echo json_encode(['success'=>true,'message'=>'Booking has been cancelled.']);
} else {
    echo json_encode(['success'=>false,'message'=>'Failed to cancel booking.']);
}

$stmt->close();
$conn->close();
?>
