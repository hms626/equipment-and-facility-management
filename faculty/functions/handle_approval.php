<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Only faculty allowed
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId    = (int)($_POST['booking_id'] ?? 0);
    $action       = $_POST['action'] ?? '';
    $reason       = $_POST['rejection_reason'] ?? null;
    $page         = isset($_POST['page']) ? (int)$_POST['page'] : 1;
    $bookingType  = $_POST['booking_type'] ?? 'equipment'; // default
    $category     = isset($_POST['category']) ? $_POST['category'] : 'all';

    if ($bookingId <= 0 || !in_array($action, ['approve', 'reject'])) {
        header("Location: ../approval_requests.php?category=$category&page=$page&msg=Invalid+request&type=error");
        exit();
    }

    // Choose correct table
    $table = ($bookingType === "facility") ? "facility_bookings" : "equipment_bookings";

    if ($action === "approve") {
        $stmt = $conn->prepare("
            UPDATE $table
            SET faculty_approved = 'yes', status = 'Pending', rejection_reason = NULL
            WHERE id = ?
        ");
        $stmt->bind_param("i", $bookingId);
        $success = $stmt->execute();
        $stmt->close();

        if ($success) {
            header("Location: ../approval_requests.php?category=$category&page=$page&msg=Booking+approved!+Awaiting+admin+approval.&type=success");
        } else {
            header("Location: ../approval_requests.php?category=$category&page=$page&msg=Failed+to+approve&type=error");
        }

    } elseif ($action === "reject") {
        if (empty($reason)) {
            header("Location: ../approval_requests.php?category=$category&page=$page&msg=Rejection+reason+is+required&type=error");
            exit();
        }

        $stmt = $conn->prepare("
            UPDATE $table
            SET faculty_approved = 'no', status = 'Rejected', rejection_reason = ?
            WHERE id = ?
        ");
        $stmt->bind_param("si", $reason, $bookingId);
        $success = $stmt->execute();
        $stmt->close();

        if ($success) {
            header("Location: ../approval_requests.php?category=$category&page=$page&msg=Booking+rejected.&type=success");
        } else {
            header("Location: ../approval_requests.php?category=$category&page=$page&msg=Failed+to+reject&type=error");
        }
    }
} else {
    header("Location: ../approval_requests.php?category=all&msg=Invalid+request&type=error");
}
