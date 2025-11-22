<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Simplified equipment_id parsing
$equipment_id = 0;

// Try GET first
if (isset($_GET['equipment_id'])) {
    $raw = $_GET['equipment_id'];
    if (is_array($raw)) {
        $raw = reset($raw);
    }
    $equipment_id = intval($raw);
}

// If still 0, try REQUEST
if ($equipment_id <= 0 && isset($_REQUEST['equipment_id'])) {
    $raw = $_REQUEST['equipment_id'];
    if (is_array($raw)) {
        $raw = reset($raw);
    }
    $equipment_id = intval($raw);
}

// Final validation
if ($equipment_id <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid equipment id. Please provide a valid equipment ID.',
        'debug' => [
            'get' => $_GET['equipment_id'] ?? 'not set',
            'request' => $_REQUEST['equipment_id'] ?? 'not set',
            'parsed' => $equipment_id
        ]
    ]);
    exit();
}

$rows = [];

// Get regular equipment bookings
// Include bookings that are Approved or Ongoing, and consider bookings where equipment_status may be NULL/empty or Pending Return
// Overdue logic: 20-minute grace period after end_time or to_date
$stmt = $conn->prepare("SELECT b.id, b.user_id, b.quantity, b.from_date, b.to_date, b.start_time, b.end_time, b.equipment_status, u.fname, u.lname, u.username,
    CASE WHEN (
        (b.to_date IS NOT NULL AND b.to_date <> '0000-00-00' AND b.to_date < CURDATE())
        OR ((b.to_date IS NULL OR b.to_date='0000-00-00') AND b.from_date < CURDATE() AND ADDTIME(COALESCE(b.end_time, '23:59:59'), '00:20:00') < TIME(NOW()))
        OR (b.to_date IS NOT NULL AND b.to_date <> '0000-00-00' AND b.to_date = CURDATE() AND ADDTIME(COALESCE(b.end_time, '23:59:59'), '00:20:00') < TIME(NOW()))
    ) THEN 1 ELSE 0 END AS is_overdue,
    CASE WHEN (b.to_date IS NOT NULL AND b.to_date <> '0000-00-00') THEN DATEDIFF(CURDATE(), b.to_date) ELSE NULL END AS days_overdue,
    'regular' AS booking_source
    FROM equipment_bookings b LEFT JOIN users u ON u.id=b.user_id WHERE b.equipment_id=? AND b.status IN ('Approved','Ongoing') AND (b.equipment_status='Borrowed' OR b.equipment_status='Pending Return' OR b.equipment_status IS NULL OR b.equipment_status = '') AND b.quantity > 0 ORDER BY b.from_date DESC, b.id DESC");
if ($stmt) {
    $stmt->bind_param('i', $equipment_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) { $rows[] = $r; }
    $stmt->close();
}

// Get walk-in bookings for equipment
// Overdue logic: 20-minute grace period after end_time or to_date
$stmt2 = $conn->prepare("SELECT w.id, NULL AS user_id, COALESCE(w.quantity, 1) AS quantity, w.from_date, w.to_date, w.start_time, w.end_time, 
    w.fname, w.lname, CONCAT(w.fname, ' ', w.lname) AS username,
    CASE WHEN (
        (w.to_date IS NOT NULL AND w.to_date <> '0000-00-00' AND w.to_date < CURDATE())
        OR ((w.to_date IS NULL OR w.to_date='0000-00-00') AND w.from_date < CURDATE() AND ADDTIME(COALESCE(w.end_time, '23:59:59'), '00:20:00') < TIME(NOW()))
        OR (w.to_date IS NOT NULL AND w.to_date <> '0000-00-00' AND w.to_date = CURDATE() AND ADDTIME(COALESCE(w.end_time, '23:59:59'), '00:20:00') < TIME(NOW()))
    ) THEN 1 ELSE 0 END AS is_overdue,
    CASE WHEN (w.to_date IS NOT NULL AND w.to_date <> '0000-00-00') THEN DATEDIFF(CURDATE(), w.to_date) ELSE NULL END AS days_overdue,
    'walkin' AS booking_source
    FROM walkin_bookings w 
    WHERE w.item_id=? AND w.booking_type='equipment' 
    AND (w.status='Walk-in' OR (w.status IN ('Borrowed') AND w.equipment_status='Borrowed'))
    AND COALESCE(w.quantity, 1) > 0 
    ORDER BY w.from_date DESC, w.id DESC");
if ($stmt2) {
    $stmt2->bind_param('i', $equipment_id);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    while ($r = $res2->fetch_assoc()) { $rows[] = $r; }
    $stmt2->close();
}

// Sort all bookings by date
usort($rows, function($a, $b) {
    $dateA = $a['from_date'] ?? '0000-00-00';
    $dateB = $b['from_date'] ?? '0000-00-00';
    if ($dateA === $dateB) return ($b['id'] ?? 0) - ($a['id'] ?? 0);
    return strcmp($dateB, $dateA);
});

echo json_encode(['success' => true, 'bookings' => $rows]);
?>


