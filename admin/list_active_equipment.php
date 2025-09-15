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

// Ensure columns exist for consistency
$conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS damaged_count INT UNSIGNED NOT NULL DEFAULT 0");
$conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS lost_count INT UNSIGNED NOT NULL DEFAULT 0");

$q = trim($_GET['q'] ?? '');
$type = trim($_GET['type'] ?? '');

$sql = "SELECT 
    e.id,
    e.name,
    e.image,
    e.equipment_type AS type,
    e.quantity,
    COALESCE(e.damaged_count,0) AS damaged_count,
    COALESCE(e.lost_count,0) AS lost_count,
    COALESCE(SUM(CASE WHEN b.status='Approved' AND b.equipment_status='Borrowed' AND b.quantity > 0 THEN b.quantity ELSE 0 END),0) AS active_bookings
FROM equipment e
LEFT JOIN equipment_bookings b ON b.equipment_id = e.id
WHERE 1=1";

if ($q !== '') {
    $qEsc = '%' . $conn->real_escape_string($q) . '%';
    $sql .= " AND (e.name LIKE '" . $qEsc . "' OR e.description LIKE '" . $qEsc . "')";
}
if ($type !== '') {
    $sql .= " AND e.equipment_type = '" . $conn->real_escape_string($type) . "'";
}

$sql .= " GROUP BY e.id
HAVING active_bookings > 0
ORDER BY e.name ASC";

$rows = [];
$res = $conn->query($sql);
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $r['available_total'] = max(0, intval($r['quantity']) - intval($r['damaged_count']) - intval($r['lost_count']) - intval($r['active_bookings']));
        $rows[] = $r;
    }
}

echo json_encode(['success' => true, 'items' => $rows]);
?>


