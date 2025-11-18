<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit();
}

$booking_id = intval($_GET['id']);

// Fetch facility booking details
$sql = "
    SELECT fb.*,
           CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester,
           u.role,
           u.department,
           f.name AS item_name
    FROM facility_bookings fb
    JOIN users u ON fb.user_id = u.id
    JOIN facilities f ON fb.facility_id = f.id
    WHERE fb.id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
    exit();
}

$booking = $result->fetch_assoc();
$stmt->close();

// Return the booking data
echo json_encode([
    'success' => true,
    'booking' => $booking
]);
?>
