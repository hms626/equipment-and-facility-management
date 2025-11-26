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
    header("Location: ../bookings/equipment_bookings.php");
    exit();
}

$booking_id = intval($_GET['id']);

// First, check if this booking requires faculty approval and if it has been approved by faculty
$check_stmt = $conn->prepare("
    SELECT eb.faculty_id, eb.faculty_approved, eb.status, e.equipment_type, e.name as equipment_name
    FROM equipment_bookings eb 
    JOIN equipment e ON eb.equipment_id = e.id 
    WHERE eb.id = ?
");
$check_stmt->bind_param("i", $booking_id);
$check_stmt->execute();
$booking_data = $check_stmt->get_result()->fetch_assoc();
$check_stmt->close();

if (!$booking_data) {
    $_SESSION['error'] = "Booking not found.";
    header("Location: ../bookings/equipment_bookings.php");
    exit();
}

// Check if booking is in pending status
if ($booking_data['status'] !== 'Pending') {
    $_SESSION['error'] = "This booking is not in pending status and cannot be approved.";
    header("Location: ../bookings/equipment_bookings.php");
    exit();
}

// Check if faculty approval is required and has been given
if ($booking_data['faculty_id'] !== null) {
    // This booking requires faculty approval
    if ($booking_data['faculty_approved'] !== 'Yes') {
        $_SESSION['error'] = "Cannot approve: Faculty approval is required first. This booking is awaiting faculty approval.";
        header("Location: ../bookings/equipment_bookings.php");
        exit();
    }
}

// Update booking status to Approved and set returnStatus to borrowed
$stmt = $conn->prepare("UPDATE equipment_bookings SET status = 'Approved', returnStatus = 'borrowed', approved_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $booking_id);

$nextTab = 'approved';
if (isset($_GET['next_tab'])) {
    $allowedTabs = ['pending', 'approved', 'rejected', 'history'];
    $candidate   = strtolower($_GET['next_tab']);
    if (in_array($candidate, $allowedTabs, true)) {
        $nextTab = $candidate;
    }
}

if ($stmt->execute()) {
    $_SESSION['success'] = "Booking has been approved successfully.";
    
    // Send email notification to user
    require_once __DIR__ . '/../../includes/email_functions.php';
    $userStmt = $conn->prepare("SELECT eb.user_id, eb.from_date, eb.to_date, e.name as equipment_name FROM equipment_bookings eb JOIN equipment e ON eb.equipment_id = e.id WHERE eb.id = ?");
    $userStmt->bind_param("i", $booking_id);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    if ($userRow = $userResult->fetch_assoc()) {
        $userInfo = getUserEmailInfo($conn, $userRow['user_id']);
        if ($userInfo && !empty($userInfo['email'])) {
            $toDate = $userRow['to_date'] && $userRow['to_date'] !== '0000-00-00' ? $userRow['to_date'] : null;
            $emailBody = getBookingApprovedEmailBody($userRow['equipment_name'], 'equipment', $booking_id, $userRow['from_date'], $toDate);
            sendEmailNotification($userInfo['email'], $userInfo['name'], "Booking Approved - #{$booking_id}", $emailBody);
        }
    }
    $userStmt->close();
} else {
    $_SESSION['error'] = "Failed to approve booking: " . $stmt->error;
}

header("Location: ../bookings/equipment_bookings.php?tab=" . urlencode($nextTab));
exit();