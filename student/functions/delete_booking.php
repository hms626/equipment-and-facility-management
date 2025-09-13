<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if (isset($_GET['id'])) {
    $booking_id = intval($_GET['id']);

    // Only allow deleting own booking (optional, for security)
    $stmt = $conn->prepare("DELETE FROM facility_bookings WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Booking deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete booking.";
    }
    $stmt->close();
    header("Location: ../bookings.php");
    exit();
} else {
    $_SESSION['error'] = "Invalid booking ID.";
    header("Location: ../bookings.php");
    exit();
}
?>