<?php
require_once __DIR__ . '/../../includes/db_connect.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $sql = "
        SELECT w.*,
               CONCAT(w.fname, ' ', IF(w.mname IS NOT NULL AND w.mname != '', CONCAT(LEFT(w.mname,1),'. '), ''), w.lname) AS requester,
               COALESCE(e.name, f.name) AS item_name
        FROM walkin_bookings w
        LEFT JOIN equipment e ON w.item_id = e.id AND w.booking_type='Equipment'
        LEFT JOIN facilities f ON w.item_id = f.id AND w.booking_type='Facility'
        WHERE w.id = ? AND w.status='Walk-in'
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Fix purpose display - replace "0" with proper text
        if ($row['purpose'] === '0' || empty($row['purpose'])) {
            $row['purpose'] = 'Walk-in booking';
        }
        echo json_encode(['success' => true, 'booking' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
