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
        // Check if booking is overdue before approving
        // If overdue, don't reset to Pending - keep current status or set to appropriate history status
        $checkOverdue = $conn->prepare("
            SELECT 
                id,
                status,
                from_date,
                to_date,
                end_time,
                TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(NULLIF(end_time,'00:00:00'), '23:59:59')) < NOW() AS is_overdue
            FROM $table
            WHERE id = ?
        ");
        $checkOverdue->bind_param("i", $bookingId);
        $checkOverdue->execute();
        $overdueResult = $checkOverdue->get_result();
        $bookingData = $overdueResult->fetch_assoc();
        $checkOverdue->close();
        
        if ($bookingData && $bookingData['is_overdue']) {
            // Booking is overdue - don't reset to Pending, just update faculty_approved
            $stmt = $conn->prepare("
                UPDATE $table
                SET faculty_approved = 'yes', rejection_reason = NULL
                WHERE id = ?
            ");
        } else {
            // Booking is not overdue - can safely set to Pending
            $stmt = $conn->prepare("
                UPDATE $table
                SET faculty_approved = 'yes', status = 'Pending', rejection_reason = NULL
                WHERE id = ?
            ");
        }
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
