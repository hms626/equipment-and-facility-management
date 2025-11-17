<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

// Inputs: eqId, date_from, date_to, time_start, time_end, exclude_event_id (optional)
$eqId        = isset($_GET['eqId']) ? (int)$_GET['eqId'] : 0;
$date_from   = $_GET['date_from'] ?? null;
$date_to     = $_GET['date_to'] ?? null;
$time_start  = $_GET['time_start'] ?? null;
$time_end    = $_GET['time_end'] ?? null;
$excludeId   = isset($_GET['exclude_event_id']) ? (int)$_GET['exclude_event_id'] : null;

if ($eqId <= 0 || empty($date_from)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

// Normalize end date
if (empty($date_to)) { $date_to = $date_from; }

// 1) Get base stock
$stock = 0;
$stmt = $conn->prepare("SELECT quantity FROM equipment WHERE id = ?");
$stmt->bind_param('i', $eqId);
$stmt->execute();
$stmt->bind_result($stock);
$stmt->fetch();
$stmt->close();

// 2) Sum overlapping event reservations
$eventSum = 0;
$sqlEvents = "
    SELECT COALESCE(SUM(ee.quantity), 0) AS total
    FROM event_equipment ee
    JOIN event ev ON ev.id = ee.event_id
    WHERE ee.equipment_id = ?
      " . ($excludeId ? "AND ev.id <> ?" : "") . "
      AND NOT (
        COALESCE(NULLIF(ev.date_to,'0000-00-00'), ev.date_from) < ?
        OR ev.date_from > ?
      )
      AND (
        ((? IS NOT NULL AND ? IS NOT NULL) AND (ev.start_time IS NOT NULL AND ev.end_time IS NOT NULL) AND NOT (ev.end_time <= ? OR ev.start_time >= ?))
        OR (? IS NULL OR ? IS NULL OR ev.start_time IS NULL OR ev.end_time IS NULL)
      )
";

if ($excludeId) {
    $stmtEv = $conn->prepare($sqlEvents);
    $stmtEv->bind_param(
        'iissssssss',
        $eqId, $excludeId,
        $date_from, $date_to,
        $time_start, $time_end,
        $time_start, $time_end,
        $time_start, $time_end
    );
} else {
    $stmtEv = $conn->prepare($sqlEvents);
    $stmtEv->bind_param(
        'issssssss',
        $eqId,
        $date_from, $date_to,
        $time_start, $time_end,
        $time_start, $time_end,
        $time_start, $time_end
    );
}
$stmtEv->execute();
$resEv = $stmtEv->get_result();
if ($resEv && $row = $resEv->fetch_assoc()) { $eventSum = (int)$row['total']; }
$stmtEv->close();

// 3) Sum overlapping equipment_bookings - ONLY 'Approved' (Pending bookings don't reduce availability yet)
// Also exclude event-related bookings (they're counted via event_equipment)
$bookSum = 0;
$sqlBk = "
    SELECT COALESCE(SUM(b.quantity), 0) AS total
    FROM equipment_bookings b
    WHERE b.equipment_id = ?
      AND b.status = 'Approved'
      AND (b.purpose IS NULL OR b.purpose NOT LIKE 'Event:%')
      AND NOT (
        COALESCE(NULLIF(b.return_date,'0000-00-00'), b.booking_date) < ?
        OR b.booking_date > ?
      )
";
$stmtBk = $conn->prepare($sqlBk);
$stmtBk->bind_param('iss', $eqId, $date_from, $date_to);
$stmtBk->execute();
$resBk = $stmtBk->get_result();
if ($resBk && $row2 = $resBk->fetch_assoc()) { $bookSum = (int)$row2['total']; }
$stmtBk->close();

$available = max(0, (int)$stock - $eventSum - $bookSum);
echo json_encode(['equipment_id' => $eqId, 'available' => $available]);
exit;
?>
