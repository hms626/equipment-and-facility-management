<?php
session_start();
require '../../db_connect.php';
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = intval($_SESSION['user_id']);

// Get POSTed JSON
$data = json_decode(file_get_contents("php://input"), true);

// Sanitize inputs
$facility_id = isset($data['facility_id']) ? intval($data['facility_id']) : 0;
$type        = $data['type'] ?? '';
$purpose     = trim($data['purpose'] ?? '');
$status      = "Pending";
$faculty_approved = "no"; // ADDED

if (!$facility_id || !$type) {
    echo json_encode(['success' => false, 'message' => 'Missing facility ID or booking type']);
    exit;
}

try {
    if ($type === 'single') {
        $from_date  = $data['from_date'] ?? '';
        $start_time = $data['start_time'] ?? '';
        $end_time   = $data['end_time'] ?? '';

        if (!$from_date) throw new Exception('Booking date is required');
        if (!$start_time || !$end_time) throw new Exception('Start and end time are required');

        // Check for overlapping bookings
        $sql = "SELECT start_time, end_time 
                FROM facility_bookings 
                WHERE facility_id = ? AND from_date = ? AND status='Approved'";
        $stmtCheck = $conn->prepare($sql);
        $stmtCheck->bind_param("is", $facility_id, $from_date);
        $stmtCheck->execute();
        $res = $stmtCheck->get_result();
        while ($row = $res->fetch_assoc()) {
            if (!(strtotime($end_time) <= strtotime($row['start_time']) || strtotime($start_time) >= strtotime($row['end_time']))) {
                throw new Exception("Selected time overlaps with an existing booking ({$row['start_time']} - {$row['end_time']})");
            }
        }

        // Save booking
        $stmt = $conn->prepare("
            INSERT INTO facility_bookings 
                (user_id, facility_id, from_date, to_date, start_time, end_time, purpose, status, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iisssssss", $user_id, $facility_id, $from_date, $from_date, $start_time, $end_time, $purpose, $status, $faculty_approved);

    } elseif ($type === 'range') {
        $from = $data['from_date'] ?? '';
        $to   = $data['to'] ?? '';
        if (!$from || !$to) throw new Exception('Both start and end dates are required');

        $start = new DateTime($from);
        $end   = new DateTime($to);
        if ($end < $start) throw new Exception('End date cannot be before start date');

        $stmt = $conn->prepare("
            INSERT INTO facility_bookings 
                (user_id, facility_id, from_date, to_date, purpose, status, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iisssss", $user_id, $facility_id, $from, $to, $purpose, $status, $faculty_approved);

    } else {
        throw new Exception('Invalid booking type');
    }

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Booking submitted! Our team will review it within 24 hours.'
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
