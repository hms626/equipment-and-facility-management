<?php
session_start();
require '../../db_connect.php';
header('Content-Type: application/json');

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = intval($_SESSION['user_id']);

// Get POSTed JSON data
$data = json_decode(file_get_contents("php://input"), true);

$equipment_id = isset($data['equipment_id']) ? intval($data['equipment_id']) : 0;
if (!$equipment_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid equipment ID']);
    exit;
}

$type     = $data['type'] ?? '';
$quantity = isset($data['quantity']) ? intval($data['quantity']) : 1;
$purpose  = trim($data['purpose'] ?? '');
$status   = "Pending";
$faculty_user_id = isset($data['faculty_id']) ? intval($data['faculty_id']) : null; // <-- selected faculty user ID

// Faculty approval defaults to "No" until the faculty approves
$faculty_approved = "No";

// Validate quantity and purpose
if ($quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Quantity must be at least 1.']);
    exit;
}
if (!$purpose) {
    echo json_encode(['success' => false, 'message' => 'Purpose is required.']);
    exit;
}

// Validate selected faculty user_id
if (!empty($faculty_user_id)) {
    $checkFaculty = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'faculty' LIMIT 1");
    $checkFaculty->bind_param("i", $faculty_user_id);
    $checkFaculty->execute();
    $checkFaculty->store_result();
    if ($checkFaculty->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid faculty selected.']);
        exit;
    }
    $checkFaculty->close();
}

try {
    if ($type === 'single') {
        $booking_date = $data['date'] ?? '';
        $return_time  = $data['time'] ?? '';
        if (!$booking_date || !$return_time) throw new Exception('Please select booking date and return time.');

        $stmt = $conn->prepare("
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, booking_date, return_time, quantity, purpose, status, faculty_id, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iississis", $equipment_id, $user_id, $booking_date, $return_time, $quantity, $purpose, $status, $faculty_user_id, $faculty_approved);

    } elseif ($type === 'range') {
        $from = $data['from'] ?? '';
        $to   = $data['to'] ?? '';
        if (!$from || !$to) throw new Exception('Please select both start and end dates.');
        if ($to < $from) throw new Exception('End date cannot be earlier than start date.');

        $stmt = $conn->prepare("
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, booking_date, from_date, to_date, quantity, purpose, status, faculty_id, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iissississ", $equipment_id, $user_id, $from, $from, $to, $quantity, $purpose, $status, $faculty_user_id, $faculty_approved);

    } else {
        throw new Exception('Invalid booking type.');
    }

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Booking saved! Wait for faculty and admin approval.'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }

    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
