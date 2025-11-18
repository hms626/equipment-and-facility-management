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
$username = $_SESSION['username'];

// Get user ID
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit();
}

$userId = (int) $user['id'];

// Try to fetch from facility_bookings first (since facility bookings are less common)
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
           fb.faculty_id,
           fb.faculty_approved,
           CONCAT(
               fu.fname,
               ' ',
               IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname, 1), '. '), ''),
               fu.lname
           ) AS faculty_name,
           'Facility' AS booking_type
    FROM facility_bookings fb
    JOIN users u ON fb.user_id = u.id
    JOIN facilities f ON fb.facility_id = f.id
    LEFT JOIN users fu ON fb.faculty_id = fu.id
    WHERE fb.id = ? AND fb.user_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $booking_id, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $booking = $result->fetch_assoc();
    $stmt->close();

    $booking['faculty_status_label'] = buildFacultyStatusLabel($booking);
    echo json_encode([
        'success' => true,
        'booking' => $booking
    ]);
    exit();
}

$stmt->close();

// If not found in facility_bookings, try equipment_bookings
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
           eb.faculty_id,
           eb.faculty_approved,
           CONCAT(
               fu.fname,
               ' ',
               IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname, 1), '. '), ''),
               fu.lname
           ) AS faculty_name,
           'Equipment' AS booking_type
    FROM equipment_bookings eb
    JOIN users u ON eb.user_id = u.id
    JOIN equipment e ON eb.equipment_id = e.id
    LEFT JOIN users fu ON eb.faculty_id = fu.id
    WHERE eb.id = ? AND eb.user_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $booking_id, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $booking = $result->fetch_assoc();
    $stmt->close();

    $booking['faculty_status_label'] = buildFacultyStatusLabel($booking);
    echo json_encode([
        'success' => true,
        'booking' => $booking
    ]);
    exit();
}

$stmt->close();

// If not found in either table
http_response_code(404);
echo json_encode(['success' => false, 'message' => 'Booking not found']);

function buildFacultyStatusLabel(array $booking): array
{
    $requiresFaculty = !empty($booking['faculty_id']);
    $rawStatus = strtolower(trim($booking['faculty_approved'] ?? ''));
    $bookingStatus = strtolower(trim($booking['status'] ?? ''));
    $facultyName = trim($booking['faculty_name'] ?? '');
    $displayName = $facultyName !== '' ? $facultyName : 'Faculty';

    if (!$requiresFaculty) {
        return [
            'class' => 'bg-gray-100 text-gray-600',
            'label' => 'Faculty approval not required'
        ];
    }

    if ($rawStatus === 'yes') {
        return [
            'class' => 'bg-green-100 text-green-700',
            'label' => 'Faculty approved (' . $displayName . ')'
        ];
    }

    if ($rawStatus === 'no' && $bookingStatus === 'rejected') {
        return [
            'class' => 'bg-red-100 text-red-700',
            'label' => 'Faculty rejected (' . $displayName . ')'
        ];
    }

    return [
        'class' => 'bg-yellow-100 text-yellow-700',
        'label' => 'Pending faculty approval (' . $displayName . ')'
    ];
}
?>
