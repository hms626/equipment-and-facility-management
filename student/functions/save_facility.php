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

// 🔒 Check for active borrowing restrictions before allowing new booking
$restrictStmt = $conn->prepare("SELECT id, reason FROM user_restrictions WHERE user_id = ? AND active = 1 AND restrict_bookings = 1 LIMIT 1");
if ($restrictStmt) {
    $restrictStmt->bind_param("i", $user_id);
    $restrictStmt->execute();
    $resRestrict = $restrictStmt->get_result();
    if ($resRestrict && $resRestrict->fetch_assoc()) {
        echo json_encode(['success' => false, 'message' => 'You currently have a borrowing restriction. Please coordinate with the office before making new bookings.']);
        exit;
    }
    $restrictStmt->close();
}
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
// Terms & Conditions – must be accepted before saving
$accepted_terms = !empty($data['accepted_terms']);
if (!$accepted_terms) {
    echo json_encode(['success' => false, 'message' => 'You must accept the borrowing terms and conditions before submitting.']);
    exit;
}
$terms_accepted    = 1;
$terms_version     = 'v1.0';
$terms_accepted_at = date('Y-m-d H:i:s');

// Save terms acceptance to user record (remember for future bookings)
$updateUserTerms = $conn->prepare("UPDATE users SET terms_accepted = 1, terms_version = ?, terms_accepted_at = ? WHERE id = ?");
$updateUserTerms->bind_param("ssi", $terms_version, $terms_accepted_at, $user_id);
$updateUserTerms->execute();
$updateUserTerms->close();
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

// Duplicate guard: same user/facility/date/start/end within last 120 seconds
// Handle both single and range bookings
if ($type === 'single') {
    $dup = $conn->prepare("SELECT id FROM facility_bookings WHERE user_id=? AND facility_id=? AND from_date=? AND to_date=? AND TIME_FORMAT(start_time,'%H:%i') = ? AND TIME_FORMAT(end_time,'%H:%i') = ? AND created_at >= (NOW() - INTERVAL 120 SECOND) LIMIT 1");
    $s5 = substr($start_time,0,5); $e5 = substr($end_time,0,5);
    $dup->bind_param('iissss', $user_id, $facility_id, $from_date, $to_date, $s5, $e5);
} else {
    // Range booking duplicate check
    $dup = $conn->prepare("SELECT id FROM facility_bookings WHERE user_id=? AND facility_id=? AND from_date=? AND to_date=? AND TIME_FORMAT(start_time,'%H:%i') = ? AND TIME_FORMAT(end_time,'%H:%i') = ? AND created_at >= (NOW() - INTERVAL 120 SECOND) LIMIT 1");
    $s5 = substr($start_time,0,5); $e5 = substr($end_time,0,5);
    $dup->bind_param('iissss', $user_id, $facility_id, $from_date, $to_date, $s5, $e5);
}
$dup->execute();
$dupRes = $dup->get_result();
if ($r = $dupRes->fetch_assoc()) {
    echo json_encode(['success' => true, 'message' => 'Duplicate detected — existing booking used', 'booking_id' => (int)$r['id']]);
    exit;
}
$dup->close();

// Overlap check using continuous datetime interval semantics so multi-day ranges behave like continuous bookings
$slot_start = $from_date . ' ' . ($start_time ?: '00:00:00');
$slot_end   = $to_date   . ' ' . ($end_time   ?: '23:59:59');

$over = $conn->prepare(
    "SELECT id FROM facility_bookings WHERE facility_id=? AND status='Approved' AND NOT (TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(end_time,'23:59:59')) <= ? OR TIMESTAMP(from_date, COALESCE(start_time,'00:00:00')) >= ?) LIMIT 1"
);
$over->bind_param('iss', $facility_id, $slot_start, $slot_end);
$over->execute();
$overRes = $over->get_result();
if ($overRes->fetch_assoc()) {
    echo json_encode(['success' => false, 'message' => 'Selected time overlaps with an existing approved booking']);
    exit;
}
$over->close();

// Insert booking (supporting multi-day to_date) + T&C
$ins = $conn->prepare(
    "INSERT INTO facility_bookings 
        (user_id, facility_id, faculty_id, from_date, to_date, start_time, end_time, purpose, terms_accepted, terms_version, terms_accepted_at, status, faculty_approved, booking_date) 
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'No', NOW())"
);
$ins->bind_param(
    'iiissssissss',
    $user_id,
    $facility_id,
    $faculty_id,
    $from_date,
    $to_date,
    $start_time,
    $end_time,
    $purpose,
    $terms_accepted,
    $terms_version,
    $terms_accepted_at
);
if (!$ins->execute()) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $ins->error]);
    exit;
}
$newId = $conn->insert_id;

// Create admin notifications for new booking
$checkTable = $conn->query("SHOW TABLES LIKE 'admin_notifications'");
if ($checkTable && $checkTable->num_rows > 0) {
    $adminsQuery = $conn->query("SELECT id FROM users WHERE role = 'admin'");
    if ($adminsQuery) {
        $userName = $_SESSION['fname'] . ' ' . $_SESSION['lname'];
        $facilityName = '';
        $facilityQuery = $conn->prepare("SELECT name FROM facilities WHERE id = ?");
        $facilityQuery->bind_param("i", $facility_id);
        $facilityQuery->execute();
        $facilityResult = $facilityQuery->get_result();
        if ($facilityRow = $facilityResult->fetch_assoc()) {
            $facilityName = $facilityRow['name'];
        }
        $facilityQuery->close();
        
        $title = "New Facility Booking Request";
        $message = "{$userName} has submitted a new facility booking request for {$facilityName}.";
        
        $notifStmt = $conn->prepare("INSERT INTO admin_notifications (equipment_id, user_id, notification_type, title, message, is_read, created_at) VALUES (0, ?, 'booking', ?, ?, 0, NOW())");
        while ($admin = $adminsQuery->fetch_assoc()) {
            $notifStmt->bind_param("iss", $admin['id'], $title, $message);
            $notifStmt->execute();
        }
        $notifStmt->close();
    }
}

// Send email to admins for new booking request
require_once __DIR__ . '/../../includes/email_functions.php';
$facilityName = '';
$facilityQuery = $conn->prepare("SELECT name FROM facilities WHERE id = ?");
$facilityQuery->bind_param("i", $facility_id);
$facilityQuery->execute();
$facilityResult = $facilityQuery->get_result();
if ($facilityRow = $facilityResult->fetch_assoc()) {
    $facilityName = $facilityRow['name'];
}
$facilityQuery->close();

$userName = $_SESSION['fname'] . ' ' . $_SESSION['lname'];
$toDate = $type === 'range' ? ($to_date ?? null) : null;
$adminEmailBody = getNewBookingRequestEmailBody($userName, $facilityName, 'facility', 1, $newId, $from_date, $toDate);
sendEmailToAdmins($conn, "New Facility Booking Request - #{$newId}", $adminEmailBody);

// Log minimal debug to admin debug_log
@file_put_contents(__DIR__ . '/../../admin/debug_log.txt', date('c') . " | facility_booking_inserted | id={$newId} | user={$user_id} | facility={$facility_id} | from={$from_date} {$start_time}-{$end_time} | status=Pending | faculty_id={$faculty_id}\n", FILE_APPEND);

echo json_encode(['success' => true, 'message' => 'Booking submitted', 'booking_id' => (int)$newId]);
exit;
