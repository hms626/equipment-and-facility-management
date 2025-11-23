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
$tab = trim($_GET['tab'] ?? 'all');

$sql = "SELECT 
    e.id,
    e.name,
    e.image,
    e.equipment_type AS type,
    e.quantity,
    COALESCE(e.damaged_count,0) AS damaged_count,
    COALESCE(e.lost_count,0) AS lost_count,
    (
        COALESCE(SUM(CASE WHEN b.status='Approved' AND (b.equipment_status='Borrowed' OR b.equipment_status='Pending Return') AND b.quantity > 0 THEN b.quantity ELSE 0 END),0) +
        COALESCE((SELECT SUM(COALESCE(w.quantity, 1)) FROM walkin_bookings w 
            WHERE w.item_id = e.id AND w.booking_type='equipment' 
            AND (w.status='Walk-in' OR (w.status IN ('Borrowed') AND w.equipment_status='Borrowed'))
            AND COALESCE(w.quantity, 1) > 0), 0)
    ) AS active_bookings,
    (
        COALESCE(SUM(CASE WHEN b.status='Approved' AND b.equipment_status='Pending Return' AND b.quantity > 0 THEN b.quantity ELSE 0 END),0)
    ) AS pending_return_count,
    (
        (SELECT COUNT(*) FROM equipment_bookings ob 
        WHERE ob.equipment_id = e.id AND ob.status='Approved' AND (ob.equipment_status='Borrowed' OR ob.equipment_status='Pending Return') AND ob.quantity>0 AND (
            (ob.to_date IS NOT NULL AND ob.to_date <> '0000-00-00' AND ob.to_date < CURDATE())
            OR ((ob.to_date IS NULL OR ob.to_date='0000-00-00') AND ob.from_date < CURDATE() AND ADDTIME(ob.end_time, '00:20:00') < TIME(NOW()))
            OR (ob.to_date IS NOT NULL AND ob.to_date <> '0000-00-00' AND ob.to_date = CURDATE() AND ADDTIME(COALESCE(ob.end_time, '23:59:59'), '00:20:00') < TIME(NOW()))
        )) +
        (SELECT COUNT(*) FROM walkin_bookings ow 
        WHERE ow.item_id = e.id AND ow.booking_type='equipment' 
        AND (ow.status='Walk-in' OR (ow.status IN ('Borrowed') AND ow.equipment_status='Borrowed'))
        AND COALESCE(ow.quantity, 1) > 0 AND (
            (ow.to_date IS NOT NULL AND ow.to_date <> '0000-00-00' AND ow.to_date < CURDATE())
            OR ((ow.to_date IS NULL OR ow.to_date='0000-00-00') AND ow.from_date < CURDATE() AND ADDTIME(ow.end_time, '00:20:00') < TIME(NOW()))
            OR (ow.to_date IS NOT NULL AND ow.to_date <> '0000-00-00' AND ow.to_date = CURDATE() AND ADDTIME(COALESCE(ow.end_time, '23:59:59'), '00:20:00') < TIME(NOW()))
        ))
    ) AS overdue_count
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

$sql .= " GROUP BY e.id";
if ($tab === 'overdue') {
    $sql .= " HAVING overdue_count > 0";
} else {
    $sql .= " HAVING active_bookings > 0";
}
$sql .= " ORDER BY e.name ASC";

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


