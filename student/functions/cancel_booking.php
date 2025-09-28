<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit();
}

$username = $_SESSION['username'];

$bookingId   = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$bookingType = strtolower(trim($_POST['booking_type'] ?? ''));
$reason      = trim($_POST['reason'] ?? '');

if ($bookingId <= 0 || $bookingType === '') {
    echo json_encode(['success'=>false,'message'=>'Missing data']);
    exit();
}

if ($reason === '') {
    $reason = 'Cancelled by student';
}

// Determine table
if($bookingType === 'equipment'){
    $table = 'equipment_bookings';
} elseif($bookingType === 'facility'){
    $table = 'facility_bookings';
} else {
    echo json_encode(['success'=>false,'message'=>'Invalid booking type']);
    exit();
}

// Update the booking status and save the cancellation reason
$stmt = $conn->prepare("
    UPDATE $table b
    JOIN users u ON b.user_id = u.id
    SET b.status = 'Cancelled', b.cancellation_reason = ?
    WHERE u.username = ? AND b.id = ? AND b.status = 'Pending'
");

if(!$stmt){
    echo json_encode(['success'=>false,'message'=>'Prepare failed: '.$conn->error]);
    exit();
}

$stmt->bind_param("ssi", $reason, $username, $bookingId);

if($stmt->execute()){
    echo json_encode(['success'=>true,'message'=>'Booking has been cancelled.']);
} else {
    echo json_encode(['success'=>false,'message'=>'Failed to cancel booking.']);
}

$stmt->close();
$conn->close();
?>
