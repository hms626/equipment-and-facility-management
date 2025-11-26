<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit();
}

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "No booking ID provided.";
    header("Location: ../bookings/facility_bookings.php");
    exit();
}

$booking_id = intval($_GET['id']);

// First, check if this booking requires faculty approval and if it has been approved by faculty
$check_stmt = $conn->prepare("
    SELECT fb.faculty_id, fb.faculty_approved, fb.status, fb.facility_id, fb.from_date, fb.to_date, fb.start_time, fb.end_time, f.name as facility_name
    FROM facility_bookings fb 
    JOIN facilities f ON fb.facility_id = f.id 
    WHERE fb.id = ?
");
$check_stmt->bind_param("i", $booking_id);
$check_stmt->execute();
$booking_data = $check_stmt->get_result()->fetch_assoc();
$check_stmt->close();

if (!$booking_data) {
    $_SESSION['error'] = "Booking not found.";
    header("Location: ../bookings/facility_bookings.php");
    exit();
}

// Check if booking is in pending status
if ($booking_data['status'] !== 'Pending') {
    $_SESSION['error'] = "This booking is not in pending status and cannot be approved.";
    header("Location: ../bookings/facility_bookings.php");
    exit();
}

// Check if faculty approval is required and has been given
if ($booking_data['faculty_id'] !== null) {
    // This booking requires faculty approval
    if ($booking_data['faculty_approved'] !== 'Yes') {
        $_SESSION['error'] = "Cannot approve: Faculty approval is required first. This booking is awaiting faculty approval.";
        header("Location: ../bookings/facility_bookings.php");
        exit();
    }
}

// Check for overlapping approved bookings before approving
$facility_id = $booking_data['facility_id'];
$from_date = $booking_data['from_date'];
$to_date = $booking_data['to_date'] ?: $from_date;
$start_time = $booking_data['start_time'] ?: '00:00:00';
$end_time = $booking_data['end_time'] ?: '23:59:59';

// Build datetime slots for overlap check
$slot_start = $from_date . ' ' . $start_time;
$slot_end = $to_date . ' ' . $end_time;

// Check for overlapping approved bookings (exclude this booking and pending bookings)
$overlap_check = $conn->prepare("
    SELECT id, from_date, to_date, start_time, end_time 
    FROM facility_bookings 
    WHERE facility_id = ? 
    AND id != ?
    AND status = 'Approved'
    AND NOT (
        TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(end_time,'23:59:59')) <= ? 
        OR TIMESTAMP(from_date, COALESCE(start_time,'00:00:00')) >= ?
    )
    LIMIT 1
");
$overlap_check->bind_param("iiss", $facility_id, $booking_id, $slot_start, $slot_end);
$overlap_check->execute();
$overlap_result = $overlap_check->get_result();

if ($overlap_result->num_rows > 0) {
    $overlap_booking = $overlap_result->fetch_assoc();
    $overlap_check->close();
    $_SESSION['error'] = "Cannot approve: This booking overlaps with an existing approved booking (ID: {$overlap_booking['id']}) for the same facility and time slot.";
    header("Location: ../bookings/facility_bookings.php");
    exit();
}
$overlap_check->close();

$nextTab = 'approved';
if (isset($_GET['next_tab'])) {
    $allowedTabs = ['pending', 'approved', 'rejected', 'history'];
    $candidate   = strtolower($_GET['next_tab']);
    if (in_array($candidate, $allowedTabs, true)) {
        $nextTab = $candidate;
    }
}

// Update booking status to Approved
$stmt = $conn->prepare("UPDATE facility_bookings SET status = 'Approved', approved_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $booking_id);

if ($stmt->execute()) {
    // After approving, automatically reject any overlapping pending bookings
    $rejectOverlapping = $conn->prepare("
        UPDATE facility_bookings 
        SET status = 'Rejected', 
            rejection_reason = CONCAT('Automatically rejected: overlaps with approved booking #', ?),
            updated_at = NOW()
        WHERE facility_id = ? 
        AND id != ?
        AND (status = 'Pending' OR LOWER(TRIM(COALESCE(status,''))) = 'pending')
        AND NOT (
            TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(end_time,'23:59:59')) <= ? 
            OR TIMESTAMP(from_date, COALESCE(start_time,'00:00:00')) >= ?
        )
    ");
    $rejectOverlapping->bind_param("iiiss", $booking_id, $facility_id, $booking_id, $slot_start, $slot_end);
    $rejectOverlapping->execute();
    $rejectedCount = $rejectOverlapping->affected_rows;
    $rejectOverlapping->close();
    
    if ($rejectedCount > 0) {
        $_SESSION['success'] = "Booking has been approved successfully. {$rejectedCount} overlapping pending booking(s) were automatically rejected.";
    } else {
        $_SESSION['success'] = "Booking has been approved successfully.";
    }
    
    // Send email notification to user
    require_once __DIR__ . '/../../includes/email_functions.php';
    $userStmt = $conn->prepare("SELECT fb.user_id, fb.from_date, fb.to_date, f.name as facility_name FROM facility_bookings fb JOIN facilities f ON fb.facility_id = f.id WHERE fb.id = ?");
    $userStmt->bind_param("i", $booking_id);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    if ($userRow = $userResult->fetch_assoc()) {
        $userInfo = getUserEmailInfo($conn, $userRow['user_id']);
        if ($userInfo && !empty($userInfo['email'])) {
            $toDate = $userRow['to_date'] && $userRow['to_date'] !== '0000-00-00' ? $userRow['to_date'] : null;
            $emailBody = getBookingApprovedEmailBody($userRow['facility_name'], 'facility', $booking_id, $userRow['from_date'], $toDate);
            sendEmailNotification($userInfo['email'], $userInfo['name'], "Booking Approved - #{$booking_id}", $emailBody);
        }
    }
    $userStmt->close();
} else {
    $_SESSION['error'] = "Failed to approve booking: " . $stmt->error;
}

header("Location: ../bookings/facility_bookings.php?tab=" . urlencode($nextTab));
exit();
