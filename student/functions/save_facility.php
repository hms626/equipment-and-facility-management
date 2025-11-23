<?php
session_start();
@ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$facility_id = isset($data['facility_id']) ? (int)$data['facility_id'] : 0;
$faculty_id  = isset($data['faculty_id']) ? (int)$data['faculty_id'] : 0;
$purpose     = trim($data['purpose'] ?? '');
$type        = $data['type'] ?? 'single';
$from_date   = $data['from_date'] ?? '';
$to_date     = $data['to'] ?? '';
$start_time  = $data['start_time'] ?? '';
$end_time    = $data['end_time'] ?? '';

// Basic validation
if ($facility_id <= 0 || $faculty_id <= 0 || !$purpose) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// For single-day bookings ensure times and from_date are present
if ($type === 'single') {
    if (!$from_date || !$start_time || !$end_time) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields for single-day booking']);
        exit;
    }
    $to_date = $from_date; // ensure to_date set for single
} else {
    // range booking: require both dates and times (times optional but recommended)
    if (!$from_date || !$to_date) {
        echo json_encode(['success' => false, 'message' => 'Both start and end dates are required for range bookings']);
        exit;
    }
}

// Validate faculty exists
$chk = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'faculty' LIMIT 1");
$chk->bind_param('i', $faculty_id);
$chk->execute();
$chk->store_result();
if ($chk->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid faculty selected']);
    exit;
}
$chk->close();

// Basic time sanity for cases where times are provided
if (!empty($start_time) && !empty($end_time) && strtotime($end_time) <= strtotime($start_time)) {
    echo json_encode(['success' => false, 'message' => 'End time must be after start time']);
    exit;
}

// Advance booking validation for students (7 days)
$maxAdvanceDays = 7;
if ($type === 'single' && $from_date) {
    $bookingDate = new DateTime($from_date);
    $todayDate = new DateTime('today');
    $maxAdvanceDate = (clone $todayDate)->add(new DateInterval('P' . $maxAdvanceDays . 'D'));
    if ($bookingDate > $maxAdvanceDate) {
        echo json_encode(['success' => false, 'message' => "Students can only book up to {$maxAdvanceDays} days in advance."]);
        exit;
    }
    
    // Advance notice: 60 minutes for same-day bookings
    if ($bookingDate->format('Y-m-d') === $todayDate->format('Y-m-d') && $start_time) {
        $bookingDateTime = new DateTime($from_date . ' ' . $start_time);
        $currentDateTime = new DateTime();
        $currentDateTime->add(new DateInterval('PT60M')); // Add 60 minutes
        if ($bookingDateTime <= $currentDateTime) {
            echo json_encode(['success' => false, 'message' => 'For same-day bookings, please book at least 60 minutes in advance.']);
            exit;
        }
    }
} elseif ($type === 'range' && $from_date) {
    $bookingDate = new DateTime($from_date);
    $todayDate = new DateTime('today');
    $maxAdvanceDate = (clone $todayDate)->add(new DateInterval('P' . $maxAdvanceDays . 'D'));
    if ($bookingDate > $maxAdvanceDate) {
        echo json_encode(['success' => false, 'message' => "Students can only book up to {$maxAdvanceDays} days in advance."]);
        exit;
    }
}

// Small duplicate guard: same user/facility/date/start/end within last 120 seconds
$dup = $conn->prepare("SELECT id FROM facility_bookings WHERE user_id=? AND facility_id=? AND from_date=? AND TIME_FORMAT(start_time,'%H:%i') = ? AND TIME_FORMAT(end_time,'%H:%i') = ? AND created_at >= (NOW() - INTERVAL 120 SECOND) LIMIT 1");
$s5 = substr($start_time,0,5); $e5 = substr($end_time,0,5);
$dup->bind_param('iisss', $user_id, $facility_id, $from_date, $s5, $e5);
$dup->execute();
$dupRes = $dup->get_result();
if ($r = $dupRes->fetch_assoc()) {
    echo json_encode(['success' => true, 'message' => 'Duplicate detected — existing booking used', 'booking_id' => (int)$r['id']]);
    exit;
}
$dup->close();

// ✅ For range bookings, create separate booking for each day
if ($type === 'range' && $from_date && $to_date) {
    $from_dt = new DateTime($from_date);
    $to_dt = new DateTime($to_date);
    $currentDate = clone $from_dt;
    
    $ins = $conn->prepare(
        "INSERT INTO facility_bookings (user_id, facility_id, faculty_id, from_date, to_date, start_time, end_time, purpose, status, faculty_approved, booking_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'No', NOW())"
    );
    
    while ($currentDate <= $to_dt) {
        $day_date = $currentDate->format('Y-m-d');
        
        // Check overlap for this specific day
        $slot_start = $day_date . ' ' . ($start_time ?: '00:00:00');
        $slot_end   = $day_date . ' ' . ($end_time   ?: '23:59:59');
        
        $over = $conn->prepare(
            "SELECT id FROM facility_bookings WHERE facility_id=? AND status='Approved' AND NOT (TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(end_time,'23:59:59')) <= ? OR TIMESTAMP(from_date, COALESCE(start_time,'00:00:00')) >= ?) LIMIT 1"
        );
        $over->bind_param('iss', $facility_id, $slot_start, $slot_end);
        $over->execute();
        $overRes = $over->get_result();
        if ($overRes->fetch_assoc()) {
            $over->close();
            echo json_encode(['success' => false, 'message' => 'Selected time overlaps with an existing approved booking on ' . $day_date]);
            exit;
        }
        $over->close();
        
        // Insert booking for this day (to_date same as from_date for single-day booking)
        $ins->bind_param('iiisssss', $user_id, $facility_id, $faculty_id, $day_date, $day_date, $start_time, $end_time, $purpose);
        if (!$ins->execute()) {
            echo json_encode(['success' => false, 'message' => 'Database error for ' . $day_date . ': ' . $ins->error]);
            exit;
        }
        
        $currentDate->add(new DateInterval('P1D')); // Move to next day
    }
    $ins->close();
    $newId = $conn->insert_id; // Get the last inserted ID
} else {
    // Single-day booking
    $over = $conn->prepare(
        "SELECT id FROM facility_bookings WHERE facility_id=? AND status='Approved' AND NOT (TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(end_time,'23:59:59')) <= ? OR TIMESTAMP(from_date, COALESCE(start_time,'00:00:00')) >= ?) LIMIT 1"
    );
    $slot_start = $from_date . ' ' . ($start_time ?: '00:00:00');
    $slot_end   = ($to_date ?: $from_date) . ' ' . ($end_time ?: '23:59:59');
    $over->bind_param('iss', $facility_id, $slot_start, $slot_end);
    $over->execute();
    $overRes = $over->get_result();
    if ($overRes->fetch_assoc()) {
        echo json_encode(['success' => false, 'message' => 'Selected time overlaps with an existing approved booking']);
        exit;
    }
    $over->close();

    // Insert booking
    $ins = $conn->prepare(
        "INSERT INTO facility_bookings (user_id, facility_id, faculty_id, from_date, to_date, start_time, end_time, purpose, status, faculty_approved, booking_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'No', NOW())"
    );
    $ins->bind_param('iiisssss', $user_id, $facility_id, $faculty_id, $from_date, $to_date, $start_time, $end_time, $purpose);
    if (!$ins->execute()) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $ins->error]);
        exit;
    }
    $newId = $conn->insert_id;
}

// Log minimal debug to admin debug_log
@file_put_contents(__DIR__ . '/../../admin/debug_log.txt', date('c') . " | facility_booking_inserted | id={$newId} | user={$user_id} | facility={$facility_id} | from={$from_date} {$start_time}-{$end_time} | status=Pending | faculty_id={$faculty_id}\n", FILE_APPEND);

echo json_encode(['success' => true, 'message' => 'Booking submitted', 'booking_id' => (int)$newId]);
exit;
