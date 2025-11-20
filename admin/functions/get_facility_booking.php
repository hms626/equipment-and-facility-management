<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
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
           u.grade_level,
           u.email,
           f.name AS item_name,
           f.description AS item_description,
           f.image AS item_image,
           f.capacity,
           f.floor,
           CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name
    FROM facility_bookings fb
    JOIN users u ON fb.user_id = u.id
    JOIN facilities f ON fb.facility_id = f.id
    LEFT JOIN users fu ON fb.faculty_id = fu.id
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

