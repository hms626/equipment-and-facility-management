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

// First, check if this booking exists and its current status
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
    $_SESSION['error'] = "This booking is not in pending status and cannot be rejected.";
    header("Location: ../bookings/equipment_bookings.php");
    exit();
}

// Update booking status to Rejected
$stmt = $conn->prepare("UPDATE equipment_bookings SET status = 'Rejected', rejected_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $booking_id);

if ($stmt->execute()) {
    $_SESSION['success'] = "Booking has been rejected successfully.";
} else {
    $_SESSION['error'] = "Failed to reject booking: " . $stmt->error;
}

// Redirect back to equipment bookings page
header("Location: ../bookings/equipment_bookings.php?tab=rejected");
exit();