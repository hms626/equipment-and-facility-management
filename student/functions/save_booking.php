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
$faculty_user_id = isset($data['faculty_id']) && $data['faculty_id'] !== '' ? intval($data['faculty_id']) : null;
$faculty_approved = "No"; // always default

// Validate
if ($quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Quantity must be at least 1.']);
    exit;
}
if (!$purpose) {
    echo json_encode(['success' => false, 'message' => 'Purpose is required.']);
    exit;
}

// If faculty selected, check if valid
if (!is_null($faculty_user_id)) {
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
        $from_date   = $data['from'] ?? '';
        $return_time = $data['time'] ?? '';

        if (!$from_date || !$return_time) throw new Exception('Please select from date and return time.');

        $stmt = $conn->prepare("
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, from_date, return_time, quantity, purpose, status, faculty_id, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "iississis",
            $equipment_id,
            $user_id,
            $from_date,
            $return_time,
            $quantity,
            $purpose,
            $status,
            $faculty_user_id,
            $faculty_approved
        );

    } elseif ($type === 'range') {
        $from_date = $data['from'] ?? '';
        $to_date   = $data['to'] ?? '';

        if (!$from_date || !$to_date) throw new Exception('Please select both start and end dates.');
        if ($to_date < $from_date) throw new Exception('End date cannot be earlier than start date.');

        $stmt = $conn->prepare("
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, from_date, to_date, quantity, purpose, status, faculty_id, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "iississis",
            $equipment_id,
            $user_id,
            $from_date,
            $to_date,
            $quantity,
            $purpose,
            $status,
            $faculty_user_id,
            $faculty_approved
        );

    } else {
        throw new Exception('Invalid booking type.');
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Booking saved! Wait for approval.']);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }

    $stmt->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>