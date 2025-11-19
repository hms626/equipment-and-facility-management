<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get action and IDs
$action = $_POST['action'] ?? '';
$ids_str = $_POST['ids'] ?? '';

if (empty($action) || empty($ids_str)) {
    echo json_encode(['success' => false, 'message' => 'Missing action or IDs']);
    exit();
}

if (!in_array($action, ['approve', 'reject', 'cancel'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

// Parse IDs
$ids = array_filter(array_map('intval', explode(',', $ids_str)));
if (empty($ids)) {
    echo json_encode(['success' => false, 'message' => 'No valid IDs provided']);
    exit();
}

$successCount = 0;
$failCount = 0;
$errors = [];

foreach ($ids as $booking_id) {
    // Check booking exists and get its data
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
        $failCount++;
        $errors[] = "Booking #{$booking_id} not found";
        continue;
    }

    // Validate status based on action
    if ($action === 'approve') {
        // Check if booking is in pending status
        if ($booking_data['status'] !== 'Pending') {
            $failCount++;
            $errors[] = "Booking #{$booking_id} is not in pending status";
            continue;
        }

        // Check if faculty approval is required and has been given (case-insensitive)
        if ($booking_data['faculty_id'] !== null) {
            $facultyApproved = strtolower(trim($booking_data['faculty_approved'] ?? ''));
            if ($facultyApproved !== 'yes') {
                $failCount++;
                $errors[] = "Booking #{$booking_id} requires faculty approval first";
                continue;
            }
        }

        // Update to Approved
        $stmt = $conn->prepare("UPDATE equipment_bookings SET status = 'Approved', approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $booking_id);
        
        if ($stmt->execute()) {
            $successCount++;
        } else {
            $failCount++;
            $errors[] = "Booking #{$booking_id}: " . $stmt->error;
        }
        $stmt->close();

    } elseif ($action === 'reject') {
        // Check if booking is in pending status
        if ($booking_data['status'] !== 'Pending') {
            $failCount++;
            $errors[] = "Booking #{$booking_id} is not in pending status";
            continue;
        }

        // Update to Rejected
        $stmt = $conn->prepare("UPDATE equipment_bookings SET status = 'Rejected' WHERE id = ?");
        $stmt->bind_param("i", $booking_id);
        
        if ($stmt->execute()) {
            $successCount++;
        } else {
            $failCount++;
            $errors[] = "Booking #{$booking_id}: " . $stmt->error;
        }
        $stmt->close();

    } elseif ($action === 'cancel') {
        // Can cancel pending or approved bookings
        if (!in_array($booking_data['status'], ['Pending', 'Approved'], true)) {
            $failCount++;
            $errors[] = "Booking #{$booking_id} cannot be cancelled (status: {$booking_data['status']})";
            continue;
        }

        // Update to Cancelled
        $stmt = $conn->prepare("UPDATE equipment_bookings SET status = 'Cancelled', cancellation_reason = 'Cancelled by admin (bulk action)' WHERE id = ?");
        $stmt->bind_param("i", $booking_id);
        
        if ($stmt->execute()) {
            $successCount++;
        } else {
            $failCount++;
            $errors[] = "Booking #{$booking_id}: " . $stmt->error;
        }
        $stmt->close();
    }
}

$message = "Processed {$successCount} booking(s) successfully";
if ($failCount > 0) {
    $message .= ", {$failCount} failed";
    if (!empty($errors)) {
        $message .= ": " . implode(', ', array_slice($errors, 0, 5));
        if (count($errors) > 5) {
            $message .= " and " . (count($errors) - 5) . " more";
        }
    }
}

echo json_encode([
    'success' => $successCount > 0,
    'message' => $message,
    'successCount' => $successCount,
    'failCount' => $failCount
]);

