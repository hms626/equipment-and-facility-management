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
$faculty_id  = isset($data['faculty_id']) ? intval($data['faculty_id']) : 0;
$purpose     = trim($data['purpose'] ?? '');
$from_date   = $data['from_date'] ?? '';
$start_time  = $data['start_time'] ?? '';
$end_time    = $data['end_time'] ?? '';

$status           = "Pending";
$faculty_approved = "no"; // default

if (!$facility_id || !$from_date || !$start_time || !$end_time) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    // Ensure end is after start
    $diffHrs = (strtotime($end_time) - strtotime($start_time)) / 3600;
    if ($diffHrs <= 0) throw new Exception("End time must be after start time");
    if ($diffHrs > 4) throw new Exception("You can only book up to 4 hours at a time.");

    // --- 1. Check total booked hours for this date (all users) ---
    $sqlDay = "SELECT start_time, end_time 
               FROM facility_bookings 
               WHERE facility_id = ? AND from_date = ? AND status='Approved'";
    $stmtDay = $conn->prepare($sqlDay);
    $stmtDay->bind_param("is", $facility_id, $from_date);
    $stmtDay->execute();
    $resDay = $stmtDay->get_result();

    $totalDayHours = $diffHrs;
    while ($row = $resDay->fetch_assoc()) {
        $s = strtotime($row['start_time']);
        $e = strtotime($row['end_time']);
        $totalDayHours += ($e - $s) / 3600;

        // Overlap check
        if (!(strtotime($end_time) <= $s || strtotime($start_time) >= $e)) {
            throw new Exception("Selected time overlaps with an existing booking ({$row['start_time']} - {$row['end_time']})");
        }
    }
    if ($totalDayHours > 8) {
        throw new Exception("This day already has bookings totaling 8 hours. No more slots available.");
    }

    // --- 2. Check this user's booked hours for the same date ---
    $sqlUser = "SELECT start_time, end_time 
                FROM facility_bookings 
                WHERE facility_id = ? AND from_date = ? AND user_id = ? AND status='Approved'";
    $stmtUser = $conn->prepare($sqlUser);
    $stmtUser->bind_param("isi", $facility_id, $from_date, $user_id);
    $stmtUser->execute();
    $resUser = $stmtUser->get_result();

    $userDayHours = $diffHrs;
    while ($row = $resUser->fetch_assoc()) {
        $s = strtotime($row['start_time']);
        $e = strtotime($row['end_time']);
        $userDayHours += ($e - $s) / 3600;
    }
    if ($userDayHours > 4) {
        throw new Exception("You can only book up to 4 hours in a single day.");
    }

    // --- Save booking (if checks passed) ---
    $stmt = $conn->prepare("
        INSERT INTO facility_bookings 
            (user_id, facility_id, faculty_id, from_date, to_date, start_time, end_time, purpose, status, faculty_approved) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "iiisssssss",
        $user_id,
        $facility_id,
        $faculty_id,
        $from_date,
        $from_date,
        $start_time,
        $end_time,
        $purpose,
        $status,
        $faculty_approved
    );

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Booking submitted! Please wait for approval (1-3 business days).'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }

    $stmt->close();
    $stmtDay->close();
    $stmtUser->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
