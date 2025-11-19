<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit();
}

$bookingId   = $_POST['id'] ?? $_GET['id'] ?? null;
$bookingType = $_POST['booking_type'] ?? $_GET['type'] ?? '';
$reason      = trim($_POST['reason'] ?? '') ?: 'Cancelled by admin';

if(!$bookingId || !$bookingType){
    echo json_encode(['success'=>false,'message'=>'Missing data']);
    exit();
}

$bookingId = (int) $bookingId;
if($bookingId <= 0){
    echo json_encode(['success'=>false,'message'=>'Invalid booking ID']);
    exit();
}

if($bookingType === 'equipment' || $bookingType === 'Equipment'){
    $table = 'equipment_bookings';
} elseif($bookingType === 'facility' || $bookingType === 'Facility'){
    $table = 'facility_bookings';
} else {
    echo json_encode(['success'=>false,'message'=>'Invalid booking type']);
    exit();
}

// Admin can cancel any pending or approved booking, no user_id check needed
$stmt = $conn->prepare("UPDATE $table SET status='Cancelled', cancellation_reason=? WHERE id=? AND status IN ('Pending', 'Approved')");

if(!$stmt){
    echo json_encode(['success'=>false,'message'=>'Prepare failed: '.$conn->error]);
    exit();
}

$stmt->bind_param("si", $reason, $bookingId);

if($stmt->execute() && $stmt->affected_rows > 0){
    echo json_encode(['success'=>true,'message'=>'Booking has been cancelled.']);
} else {
    echo json_encode(['success'=>false,'message'=>'Failed to cancel booking. It may not be pending.']);
}

$stmt->close();
$conn->close();
?>

