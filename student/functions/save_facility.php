<?php
session_start();
require '../../db_connect.php';
header('Content-Type: application/json');

// Use the correct session key for user ID
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = intval($_SESSION['user_id']);

// Get POSTed JSON
$data = json_decode(file_get_contents("php://input"), true);

// Sanitize facility ID
$facility_id = isset($data['facility_id']) ? intval($data['facility_id']) : 0;
$type        = $data['type'] ?? '';
$faculty_id  = isset($data['faculty_id']) ? intval($data['faculty_id']) : 0;
$purpose     = isset($data['purpose']) ? trim($data['purpose']) : '';
$status      = "Pending";

if (!$facility_id || !$type) {
    echo json_encode(['success' => false, 'message' => 'Missing facility ID or booking type']);
    exit;
}

try {
    if ($type === 'single') {
        // Single-day booking
        $booking_date = $data['from_date'] ?? '';
        $start_time   = $data['start_time'] ?? '';
        $end_time     = $data['end_time'] ?? '';

        if (!$booking_date) throw new Exception('Booking date is required');
        if (!$start_time || !$end_time) throw new Exception('Start and end time are required');

        $end_date = $booking_date; // same day

        $stmt = $conn->prepare("
            INSERT INTO facility_bookings 
                (user_id, facility_id, faculty_id, purpose, from_date, end_date, start_time, end_time, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "iiissssss", 
            $user_id, 
            $facility_id, 
            $faculty_id, 
            $purpose, 
            $booking_date, 
            $end_date, 
            $start_time, 
            $end_time, 
            $status
        );

    } elseif ($type === 'range') {
        // Multi-day booking
        $from = $data['from_date'] ?? $data['from'] ?? '';
        $to   = $data['to_date'] ?? $data['to'] ?? '';

        if (!$from || !$to) throw new Exception('Both start and end dates are required');

        $start = new DateTime($from);
        $end   = new DateTime($to);
        if ($end < $start) throw new Exception('End date cannot be before start date');

        $stmt = $conn->prepare("
            INSERT INTO facility_bookings 
                (user_id, facility_id, faculty_id, purpose, from_date, end_date, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iiissss", $user_id, $facility_id, $faculty_id, $purpose, $from, $to, $status);

    } else {
        throw new Exception('Invalid booking type');
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }

    $stmt->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
