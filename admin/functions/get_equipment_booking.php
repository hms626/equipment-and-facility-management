<?php
// FIX: Clear any previous output/whitespace to guarantee valid JSON
if (ob_get_level()) ob_clean();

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

// Fetch equipment booking details
$sql = "
    SELECT eb.*,
           CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester,
           u.role,
           u.department,
           u.grade_level,
           u.email,
           e.name AS item_name,
           e.description AS item_description,
           e.image AS item_image,
           e.quantity AS total_quantity,
           CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name
    FROM equipment_bookings eb
    JOIN users u ON eb.user_id = u.id
    JOIN equipment e ON eb.equipment_id = e.id
    LEFT JOIN users fu ON eb.faculty_id = fu.id
    WHERE eb.id = ?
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

// Ensure clean JSON output
echo json_encode([
    'success' => true,
    'booking' => $booking
]);
exit();
?>
