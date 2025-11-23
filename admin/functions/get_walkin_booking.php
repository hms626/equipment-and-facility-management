<?php
require_once __DIR__ . '/../../includes/db_connect.php';

@error_log("GET_WALKIN_BOOKING: Received request with GET: " . json_encode($_GET));

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    @error_log("Processing walkin booking id: " . $id);
    $sql = "
        SELECT w.*,
               CONCAT(w.fname, ' ', IF(w.mname IS NOT NULL AND w.mname != '', CONCAT(LEFT(w.mname,1),'. '), ''), w.lname) AS requester,
               COALESCE(e.name, f.name) AS item_name
        FROM walkin_bookings w
        LEFT JOIN equipment e ON w.item_id = e.id AND LOWER(TRIM(w.booking_type))='equipment'
        LEFT JOIN facilities f ON w.item_id = f.id AND LOWER(TRIM(w.booking_type))='facility'
    WHERE w.id = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    @error_log("Executing walkin query with id: " . $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        @error_log("Walkin booking found: " . json_encode(['id' => $row['id'], 'item_id' => $row['item_id']]));
        // Fix purpose display - replace "0" with proper text
        if ($row['purpose'] === '0' || empty($row['purpose'])) {
            $row['purpose'] = 'Walk-in booking';
        }
        echo json_encode(['success' => true, 'booking' => $row]);
    } else {
        @error_log("No walkin booking found for id: " . $id);
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
    }
    $stmt->close();
} else {
    @error_log("GET_WALKIN_BOOKING: No ID provided");
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
