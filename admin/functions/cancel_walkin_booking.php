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

// Admin can cancel any walk-in booking with status 'Walk-in'
// Note: walkin_bookings table doesn't have cancellation_reason column
$stmt = $conn->prepare("UPDATE walkin_bookings SET status='Canceled' WHERE id=? AND status='Walk-in'");

if(!$stmt){
    echo json_encode(['success'=>false,'message'=>'Prepare failed: '.$conn->error]);
    exit();
}

$stmt->bind_param("i", $bookingId);

if($stmt->execute() && $stmt->affected_rows > 0){
    echo json_encode(['success'=>true,'message'=>'Walk-in booking has been cancelled.']);
} else {
    echo json_encode(['success'=>false,'message'=>'Failed to cancel booking. It may not be active or does not exist.']);
}

$stmt->close();
$conn->close();
?>

