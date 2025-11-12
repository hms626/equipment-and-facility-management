<?php
// Setup strict error handling BEFORE including other files so any warnings/fatals are captured
@ini_set('display_errors', '0');
error_reporting(E_ALL);

// Buffer output so any stray HTML/warnings don't break JSON responses
ob_start();

set_error_handler(function($severity, $message, $file, $line) {
    $log = "[".date('Y-m-d H:i:s')."] PHP_WARNING: {$message} in {$file}:{$line}\n";
    @file_put_contents(__DIR__ . '/../debug_log.txt', $log, FILE_APPEND | LOCK_EX);
    // Continue with PHP internal handler as well
    return false;
});

register_shutdown_function(function() {
    $err = error_get_last();
    if ($err) {
        $log = "[".date('Y-m-d H:i:s')."] PHP_SHUTDOWN: {$err['message']} in {$err['file']}:{$err['line']}\n";
        @file_put_contents(__DIR__ . '/../debug_log.txt', $log, FILE_APPEND | LOCK_EX);
        // Clear any buffered output
        @ob_end_clean();
        if (!headers_sent()) header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Server error (see admin/debug_log.txt)']);
    }
});

session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
header('Content-Type: application/json');

// Log incoming request for diagnostics (don't log full session data)
@file_put_contents(__DIR__ . '/../debug_log.txt', "[".date('Y-m-d H:i:s')."] finish_facility_booking invoked; POST=".json_encode($_POST)."\n", FILE_APPEND | LOCK_EX);

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$booking_id = intval($_POST['booking_id'] ?? 0);
$return_time_raw = trim($_POST['return_time'] ?? '');
$admin_force = isset($_POST['admin_force']) && ($_POST['admin_force'] === '1' || $_POST['admin_force'] === 'true');

if ($booking_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking id']);
    exit();
}

$return_time = null;
if ($return_time_raw !== '') {
    $dt = date_create($return_time_raw);
    if ($dt) $return_time = $dt->format('Y-m-d H:i:s');
}

try {
    $conn->begin_transaction();
    // Lock the booking row
    $stmt = $conn->prepare("SELECT id, status FROM facility_bookings WHERE id = ? FOR UPDATE");
    if ($stmt === false) {
        $err = $conn->error;
        @file_put_contents(__DIR__ . '/../debug_log.txt', "[".date('Y-m-d H:i:s')."] finish_facility_booking: prepare SELECT failed: {$err}\n", FILE_APPEND | LOCK_EX);
        throw new Exception('Database error (prepare SELECT): ' . $err);
    }
    $stmt->bind_param('i', $booking_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!($res && $res->num_rows > 0)) {
        $stmt->close();
        throw new Exception('Facility booking not found');
    }
    $row = $res->fetch_assoc();
    $stmt->close();

    // If already in history, don't allow finish unless admin_force
    $currentStatus = strtolower(trim($row['status'] ?? ''));
    $historyStatuses = ['completed','deleted','canceled','cancelled','returned'];
    if (in_array($currentStatus, $historyStatuses, true) && !$admin_force) {
        throw new Exception('Booking already in history');
    }

    if ($return_time) {
        $u = $conn->prepare("UPDATE facility_bookings SET status = 'Completed', returned_at = ?, updated_at = NOW() WHERE id = ?");
        if ($u === false) {
            $err = $conn->error;
            @file_put_contents(__DIR__ . '/../debug_log.txt', "[".date('Y-m-d H:i:s')."] finish_facility_booking: prepare UPDATE(return_time) failed: {$err}\n", FILE_APPEND | LOCK_EX);
            throw new Exception('Database error (prepare UPDATE): ' . $err);
        }
        $u->bind_param('si', $return_time, $booking_id);
    } else {
        $u = $conn->prepare("UPDATE facility_bookings SET status = 'Completed', returned_at = NOW(), updated_at = NOW() WHERE id = ?");
        if ($u === false) {
            $err = $conn->error;
            @file_put_contents(__DIR__ . '/../debug_log.txt', "[".date('Y-m-d H:i:s')."] finish_facility_booking: prepare UPDATE(no return_time) failed: {$err}\n", FILE_APPEND | LOCK_EX);
            throw new Exception('Database error (prepare UPDATE): ' . $err);
        }
        $u->bind_param('i', $booking_id);
    }
    $u->execute();
    $affected = $u->affected_rows;
    $u->close();

    // Log for diagnostics
    @file_put_contents(__DIR__ . '/../debug_log.txt', "[".date('Y-m-d H:i:s')."] finish_facility_booking: id={$booking_id}; return_time={$return_time}; affected={$affected}\n", FILE_APPEND | LOCK_EX);

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Finished', 'affected' => $affected]);
} catch (Throwable $t) {
    if ($conn) $conn->rollback();
    echo json_encode(['success' => false, 'message' => $t->getMessage()]);
}

?>