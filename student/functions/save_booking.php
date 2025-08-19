<?php
session_start();
require '../../db_connect.php';
header('Content-Type: application/json');

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get logged-in user ID
$user_id = intval($_SESSION['user_id']);

// Get POSTed JSON data
$data = json_decode(file_get_contents("php://input"), true);

// Sanitize equipment ID
$equipment_id = isset($data['equipment_id']) ? intval($data['equipment_id']) : 0;
if (!$equipment_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid equipment ID']);
    exit;
}

// Get type, quantity, purpose
$type = $data['type'] ?? '';
$quantity = isset($data['quantity']) ? intval($data['quantity']) : 1;
$purpose = trim($data['purpose'] ?? '');
$status = "Pending";

// Validate quantity and purpose
if ($quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Quantity must be at least 1.']);
    exit;
}
if (!$purpose) {
    echo json_encode(['success' => false, 'message' => 'Purpose is required.']);
    exit;
}

try {
    if ($type === 'single') {
        // Single-day booking
        $booking_date = $data['date'] ?? '';
        $return_time = $data['time'] ?? ''; // <-- return_time
        if (!$booking_date || !$return_time) throw new Exception('Please select booking date and return time.');

        $stmt = $conn->prepare("
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, booking_date, return_time, quantity, purpose, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iississ", $equipment_id, $user_id, $booking_date, $return_time, $quantity, $purpose, $status);

    } elseif ($type === 'range') {
        // Multi-day booking
        $from = $data['from'] ?? '';
        $to   = $data['to'] ?? '';

        if (!$from || !$to) throw new Exception('Please select both start and end dates.');
        if ($to < $from) throw new Exception('End date cannot be earlier than start date.');

        $stmt = $conn->prepare("
            INSERT INTO equipment_bookings (equipment_id, user_id, booking_date, from_date, to_date, quantity, purpose, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        // For display purposes, booking_date = from_date
        $stmt->bind_param("iississs", $equipment_id, $user_id, $from, $from, $to, $quantity, $purpose, $status);

    } else {
        throw new Exception('Invalid booking type.');
    }

    if ($stmt->execute()) {
        // <-- Custom success message included here
        echo json_encode([
            'success' => true,
            'message' => 'Booking saved! Wait for the admin approval. It takes 1-3 days within business time.'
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
