<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Debug logging
$debug_log = [
    'timestamp' => date('Y-m-d H:i:s'),
    'session_username' => $_SESSION['username'] ?? 'NOT_SET',
    'session_role' => $_SESSION['role'] ?? 'NOT_SET',
    'get_id' => $_GET['id'] ?? 'NOT_SET',
    'get_id_numeric' => isset($_GET['id']) ? is_numeric($_GET['id']) : false,
    'cookies' => array_keys($_COOKIE),
    'request_method' => $_SERVER['REQUEST_METHOD'],
    'http_host' => $_SERVER['HTTP_HOST'] ?? 'NOT_SET',
];
@error_log("GET_EQUIPMENT_BOOKING DEBUG: " . json_encode($debug_log));

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    @error_log("ERROR: No session username set. Session vars: " . json_encode($_SESSION));
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'message' => 'Unauthorized',
        'debug' => ['session_set' => false, 'all_session' => $_SESSION]
    ]);
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    @error_log("ERROR: Invalid or missing booking ID. GET: " . json_encode($_GET));
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid booking ID',
        'debug' => ['id_provided' => $_GET['id'] ?? 'NOT_SET']
    ]);
    exit();
}

$booking_id = intval($_GET['id']);
@error_log("Processing booking_id: " . $booking_id);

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
@error_log("Executing query with booking_id: " . $booking_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    @error_log("No booking found for id: " . $booking_id);
    http_response_code(404);
    echo json_encode([
        'success' => false, 
        'message' => 'Booking not found',
        'debug' => ['booking_id_searched' => $booking_id, 'result_rows' => $result->num_rows]
    ]);
    exit();
}

$booking = $result->fetch_assoc();
@error_log("Booking found: " . json_encode(['id' => $booking['id'], 'user_id' => $booking['user_id'], 'equipment_id' => $booking['equipment_id']]));
$stmt->close();

// Return the booking data
echo json_encode([
    'success' => true,
    'booking' => $booking
]);
?>
