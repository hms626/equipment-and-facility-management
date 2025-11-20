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
// If PHP didn't populate GET (some server configs/proxies) try other sources
if (is_null($rawEquipmentId) || $rawEquipmentId === '') {
    if (isset($_REQUEST['equipment_id'])) {
        $rawEquipmentId = $_REQUEST['equipment_id'];
    } else {
        // attempt to parse from the REQUEST_URI query string
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $qs = $uri ? parse_url($uri, PHP_URL_QUERY) : '';
        if ($qs) {
            parse_str($qs, $qsArr);
            if (isset($qsArr['equipment_id'])) $rawEquipmentId = $qsArr['equipment_id'];
        }
        // final fallback: regex-extract digits directly from the URI
        if ((is_null($rawEquipmentId) || $rawEquipmentId === '') && !empty($uri)) {
            if (preg_match('/equipment_id=([0-9]+)/', $uri, $m)) {
                $rawEquipmentId = $m[1];
            }
        }
    }
}
if (is_array($rawEquipmentId)) {
    // Take the first element if an array is provided (e.g., equipment_id[]=19)
    $rawEquipmentId = reset($rawEquipmentId);
}
$rawEquipmentId = is_null($rawEquipmentId) ? '' : trim((string)$rawEquipmentId);
// Strip non-digit characters to tolerate values like '19 ' or '19\n' or accidental strings
$digitsOnly = preg_replace('/[^0-9]/', '', $rawEquipmentId);
$equipment_id = $digitsOnly === '' ? 0 : intval($digitsOnly);

if ($equipment_id <= 0) {
    // Debug: return detailed information in the JSON response for troubleshooting
    $debugInfo = [
        'query_string' => $_SERVER['QUERY_STRING'] ?? '',
        'equipment_id_raw' => $_GET['equipment_id'] ?? null,
        'parsed_raw' => $rawEquipmentId,
        'digits_only' => $digitsOnly,
        'get' => $_GET,
        'session_user' => $_SESSION['username'] ?? null,
    ];
    // Also write to debug log for completeness
    $debugLog = __DIR__ . '/get_active_bookings_debug.log';
    $entry = "[".date('Y-m-d H:i:s')."] Invalid equipment_id detected. QUERY_STRING=" . ($debugInfo['query_string']) . " GET_equipment_id_raw=" . var_export($debugInfo['equipment_id_raw'], true) . " parsed_raw=" . var_export($debugInfo['parsed_raw'], true) . " digits_only=" . var_export($debugInfo['digits_only'], true) . " SESSION_user=" . ($debugInfo['session_user'] ?? 'N/A') . "\n";
    @file_put_contents($debugLog, $entry, FILE_APPEND | LOCK_EX);
    echo json_encode(['success' => false, 'message' => 'Invalid equipment id', 'debug' => $debugInfo]);
    exit();
}

$rows = [];

// Get regular equipment bookings
// Include bookings that are Approved or Ongoing, and consider bookings where equipment_status may be NULL/empty
$stmt = $conn->prepare("SELECT b.id, b.user_id, b.quantity, b.from_date, b.to_date, b.start_time, b.end_time, u.fname, u.lname, u.username,
    CASE WHEN (
        (b.to_date IS NOT NULL AND b.to_date <> '0000-00-00' AND b.to_date < CURDATE())
        OR ((b.to_date IS NULL OR b.to_date='0000-00-00') AND b.from_date < CURDATE() AND b.end_time < TIME(NOW()))
    ) THEN 1 ELSE 0 END AS is_overdue,
    CASE WHEN (b.to_date IS NOT NULL AND b.to_date <> '0000-00-00') THEN DATEDIFF(CURDATE(), b.to_date) ELSE NULL END AS days_overdue,
    'regular' AS booking_source
    FROM equipment_bookings b LEFT JOIN users u ON u.id=b.user_id WHERE b.equipment_id=? AND b.status IN ('Approved','Ongoing') AND (b.equipment_status='Borrowed' OR b.equipment_status IS NULL OR b.equipment_status = '') AND b.quantity > 0 ORDER BY b.from_date DESC, b.id DESC");
if ($stmt) {
    $stmt->bind_param('i', $equipment_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) { $rows[] = $r; }
    $stmt->close();
}

// Get walk-in bookings for equipment
$stmt2 = $conn->prepare("SELECT w.id, NULL AS user_id, COALESCE(w.quantity, 1) AS quantity, w.from_date, w.to_date, w.start_time, w.end_time, 
    w.fname, w.lname, CONCAT(w.fname, ' ', w.lname) AS username,
    CASE WHEN (
        (w.to_date IS NOT NULL AND w.to_date <> '0000-00-00' AND w.to_date < CURDATE())
        OR ((w.to_date IS NULL OR w.to_date='0000-00-00') AND w.from_date < CURDATE() AND w.end_time < TIME(NOW()))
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


