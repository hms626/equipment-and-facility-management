<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$booking_id = intval($_POST['booking_id'] ?? 0);
$return_qty = max(0, intval($_POST['return_qty'] ?? 0));
$mark_status = $_POST['mark_status'] ?? 'Returned'; // Returned | Lost | Damaged

if ($booking_id <= 0 || $return_qty <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking or quantity']);
    exit();
}

try {
    $conn->begin_transaction();

    // Load booking
    $stmt = $conn->prepare("SELECT equipment_id, quantity, equipment_status FROM equipment_bookings WHERE id=? AND status='Approved' AND equipment_status='Borrowed' FOR UPDATE");
    $stmt->bind_param('i', $booking_id);
    $stmt->execute();
    $stmt->bind_result($equipment_id, $qty, $equip_status);
    if (!$stmt->fetch()) {
        $stmt->close();
        throw new Exception('Return not allowed: booking is not currently borrowed.');
    }
    $stmt->close();

    $apply_qty = min($qty, $return_qty);

    // Adjust equipment counters if Lost/Damaged
    if (in_array($mark_status, ['Lost', 'Damaged'])) {
        $col = $mark_status === 'Lost' ? 'lost_count' : 'damaged_count';
        $conn->query("UPDATE equipment SET {$col} = {$col} + " . intval($apply_qty) . ", updated_at = NOW() WHERE id = " . intval($equipment_id));
    }

    // Reduce booking quantity or mark returned
    if ($apply_qty < $qty) {
        // Partial return: reduce quantity; keep remaining borrowed
        $stmt2 = $conn->prepare("UPDATE equipment_bookings SET quantity = quantity - ?, updated_at = NOW() WHERE id = ?");
        $stmt2->bind_param('ii', $apply_qty, $booking_id);
        $stmt2->execute();
        $stmt2->close();

        // Create a new booking row snapshot with returned/lost/damaged quantity for history (optional skip)
    } else {
        // Full return/lost/damaged
        $stmt3 = $conn->prepare("UPDATE equipment_bookings SET equipment_status = 'Returned', quantity = 0, returned_at = NOW(), updated_at = NOW() WHERE id = ?");
        if ($mark_status !== 'Returned') {
            // keep history via notes
            // (you can extend schema later)
        }
        $stmt3->bind_param('i', $booking_id);
        $stmt3->execute();
        $stmt3->close();
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Processed', 'applied' => $apply_qty]);
} catch (Throwable $t) {
    if ($conn && $conn->in_transaction) $conn->rollback();
    echo json_encode(['success' => false, 'message' => $t->getMessage()]);
}
?>


