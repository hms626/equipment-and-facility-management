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

// Permissive parsing of equipment_id to handle arrays or non-numeric input from clients
// Start with the normal GET param
$rawEquipmentId = $_GET['equipment_id'] ?? null;

// Debug logging (remove in production if needed)
error_log("get_active_bookings.php: Raw GET equipment_id = " . var_export($rawEquipmentId, true));
error_log("get_active_bookings.php: Full GET = " . var_export($_GET, true));

// If PHP didn't populate GET (some server configs/proxies) try other sources
if (is_null($rawEquipmentId) || $rawEquipmentId === '') {
    if (isset($_REQUEST['equipment_id'])) {
        $rawEquipmentId = $_REQUEST['equipment_id'];
        error_log("get_active_bookings.php: Using REQUEST equipment_id = " . var_export($rawEquipmentId, true));
    } else {
        // attempt to parse from the REQUEST_URI query string
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $qs = $uri ? parse_url($uri, PHP_URL_QUERY) : '';
        if ($qs) {
            parse_str($qs, $qsArr);
            if (isset($qsArr['equipment_id'])) {
                $rawEquipmentId = $qsArr['equipment_id'];
                error_log("get_active_bookings.php: Parsed from URI query string = " . var_export($rawEquipmentId, true));
            }
        }
        // final fallback: regex-extract digits directly from the URI
        if ((is_null($rawEquipmentId) || $rawEquipmentId === '') && !empty($uri)) {
            if (preg_match('/equipment_id=([0-9]+)/', $uri, $m)) {
                $rawEquipmentId = $m[1];
                error_log("get_active_bookings.php: Extracted from URI regex = " . var_export($rawEquipmentId, true));
            }
        }
    }
}
if (is_array($rawEquipmentId)) {
    // Take the first element if an array is provided (e.g., equipment_id[]=19)
    $rawEquipmentId = reset($rawEquipmentId);
    error_log("get_active_bookings.php: Array detected, using first element = " . var_export($rawEquipmentId, true));
}
$rawEquipmentId = is_null($rawEquipmentId) ? '' : trim((string)$rawEquipmentId);
// Strip non-digit characters to tolerate values like '19 ' or '19\n' or accidental strings
$digitsOnly = preg_replace('/[^0-9]/', '', $rawEquipmentId);
$equipment_id = $digitsOnly === '' ? 0 : intval($digitsOnly);

error_log("get_active_bookings.php: Final parsed equipment_id = " . $equipment_id);

if ($equipment_id <= 0) {
    error_log("get_active_bookings.php: Invalid equipment_id - raw was: " . var_export($_GET['equipment_id'] ?? 'NOT SET', true));
    echo json_encode(['success' => false, 'message' => 'Invalid equipment id', 'debug' => ['raw' => $rawEquipmentId, 'parsed' => $equipment_id, 'get' => $_GET]]);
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


