<?php
session_start();
require '../../db_connect.php';
header('Content-Type: application/json');

// Check if logged in
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id   = intval($_SESSION['user_id']);
$user_role = $_SESSION['role']; // faculty or student
$data      = json_decode(file_get_contents("php://input"), true);

// Validate equipment ID
$equipment_id = isset($data['equipment_id']) ? intval($data['equipment_id']) : 0;
if (!$equipment_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid equipment ID']);
    exit;
}

$type     = $data['type'] ?? '';
$quantity = isset($data['quantity']) ? intval($data['quantity']) : 1;
$purpose  = trim($data['purpose'] ?? '');
$status   = "Pending";       // default
$faculty_user_id = isset($data['faculty_id']) && $data['faculty_id'] !== '' ? intval($data['faculty_id']) : null;
$faculty_approved = "No";    // default

// Get equipment type
$eqTypeStmt = $conn->prepare("SELECT equipment_type FROM equipment WHERE id = ? LIMIT 1");
$eqTypeStmt->bind_param("i", $equipment_id);
$eqTypeStmt->execute();
$eqTypeStmt->bind_result($equipment_type);
$eqTypeStmt->fetch();
$eqTypeStmt->close();

// Auto-approve logic: basic equipment booked by faculty
if (strtolower($equipment_type) === 'basic' && strtolower($user_role) === 'faculty') {
    $status = "Approved";
    $faculty_approved = "Yes";
}

// Validate quantity and purpose
if ($quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Quantity must be at least 1.']);
    exit;
}
if (!$purpose) {
    echo json_encode(['success' => false, 'message' => 'Purpose is required.']);
    exit;
}

// Validate faculty if selected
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

// Prepare booking insert
if ($type === 'single') {
    $from_date   = $data['from'] ?? '';
    $return_time = $data['time'] ?? '';

    if (!$from_date || !$return_time) {
        echo json_encode(['success' => false, 'message' => 'Please select from date and return time.']);
        exit;
    }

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

    if (!$from_date || !$to_date) {
        echo json_encode(['success' => false, 'message' => 'Please select both start and end dates.']);
        exit;
    }

    if ($to_date < $from_date) {
        echo json_encode(['success' => false, 'message' => 'End date cannot be earlier than start date.']);
        exit;
    }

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
    echo json_encode(['success' => false, 'message' => 'Invalid booking type.']);
    exit;
}

// Execute booking
if ($stmt->execute()) {
    $msg = ($status === "Approved") 
        ? 'Booking saved and automatically approved!' 
        : 'Booking saved! Wait for approval.';
    echo json_encode(['success' => true, 'message' => $msg]);
} else {
    echo json_encode(['success' => false, 'message' => $stmt->error]);
}

$stmt->close();
$conn->close();
?>
