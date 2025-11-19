<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit();
}

$username = $_SESSION['username'];

$bookingId   = $_POST['id'] ?? $_GET['id'] ?? null;
$bookingType = $_POST['booking_type'] ?? $_GET['type'] ?? '';
$reason      = trim($_POST['reason'] ?? '') ?: 'Cancelled by faculty';

if(!$bookingId || !$bookingType){
    echo json_encode(['success'=>false,'message'=>'Missing data']);
    exit();
}

$bookingId = (int) $bookingId;
if($bookingId <= 0){
    echo json_encode(['success'=>false,'message'=>'Invalid booking ID']);
    exit();
}

if($bookingType === 'equipment'){
    $table = 'equipment_bookings';
} elseif($bookingType === 'facility'){
    $table = 'facility_bookings';
} elseif($bookingType === 'Equipment'){
    $table = 'equipment_bookings';
} elseif($bookingType === 'Facility'){
    $table = 'facility_bookings';
} else {
    echo json_encode(['success'=>false,'message'=>'Invalid booking type']);
    exit();
}

$userStmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
$userStmt->bind_param("s", $username);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userRow = $userResult->fetch_assoc();
$userStmt->close();

if(!$userRow){
    echo json_encode(['success'=>false,'message'=>'User not found']);
    exit();
}

$userId = (int) $userRow['id'];

// Allow canceling both Pending and Approved bookings
$stmt = $conn->prepare("UPDATE $table SET status='Cancelled', cancellation_reason=? WHERE id=? AND user_id=? AND status IN ('Pending', 'Approved')");

if(!$stmt){
    echo json_encode(['success'=>false,'message'=>'Prepare failed: '.$conn->error]);
    exit();
}

$stmt->bind_param("sii", $reason, $bookingId, $userId);

if($stmt->execute() && $stmt->affected_rows > 0){
    echo json_encode(['success'=>true,'message'=>'Booking has been cancelled.']);
} else {
    echo json_encode(['success'=>false,'message'=>'Failed to cancel booking.']);
}

$stmt->close();
$conn->close();
?>
