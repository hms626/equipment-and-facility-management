<?php
// Dedicated availability endpoint for Add Booking form
error_reporting(E_ALL);
@ini_set('display_errors', 0);
@ini_set('log_errors', 1);
if (ob_get_level()) { @ob_clean(); }
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

require_once __DIR__ . '/../../includes/db_connect.php';

// Allow unauthenticated access for availability checks
$item = isset($_GET['item']) ? intval($_GET['item']) : 0;
$from = $_GET['from'] ?? null;
$to = $_GET['to'] ?? $from;
$start_time = $_GET['start_time'] ?? null;
$end_time = $_GET['end_time'] ?? null;

// Log request for debugging
error_log("availability.php called - Item: $item, From: $from, To: $to, Start: $start_time, End: $end_time");

// Server-side debug
try {
    $dbg = [
        'ts' => date('c'),
        'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
        'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? '',
        'get' => $_GET,
        'cookie' => isset($_COOKIE) ? array_intersect_key($_COOKIE, array_flip(['PHPSESSID'])) : []
    ];
    @file_put_contents(__DIR__ . '/availability_debug.log', json_encode($dbg) . "\n", FILE_APPEND | LOCK_EX);
} catch (Exception $e) {
    // ignore
}

// Validate required parameters
if (!$item || !$from) {
    error_log("availability.php - Missing required parameters: item=$item, from=$from");
    echo json_encode(['success' => false, 'message' => 'Missing required parameters', 'debug' => ['item' => $item, 'from' => $from]]);
    exit;
}

// Use default times if not provided (same as JavaScript defaults)
if (empty($start_time)) {
    $start_time = '09:00';
}
if (empty($end_time)) {
    $end_time = '17:00';
}

$stock = 0; $damaged_count = 0; $lost_count = 0;
$st = $conn->prepare("SELECT quantity, COALESCE(damaged_count,0) AS damaged_count, COALESCE(lost_count,0) AS lost_count FROM equipment WHERE id=? LIMIT 1");
$st->bind_param('i', $item);
$st->execute();
$resst = $st->get_result(); if ($resst && ($r_stt = $resst->fetch_assoc())) { $stock = (int)$r_stt['quantity']; $damaged_count = (int)$r_stt['damaged_count']; $lost_count = (int)$r_stt['lost_count']; }
$st->close();

$date_from = $from; $date_to = $to;
$time_start = $start_time; $time_end = $end_time;
// treat requested interval as continuous datetime range
$slot_start = $date_from . ' ' . $time_start;
$slot_end   = $date_to   . ' ' . $time_end;

// sum events
$eventSum = 0;
$sqlEvents = "SELECT COALESCE(SUM(ee.quantity),0) AS total FROM event_equipment ee JOIN event e ON e.id=ee.event_id
    WHERE ee.equipment_id=? AND NOT (TIMESTAMP(COALESCE(NULLIF(e.date_to,'0000-00-00'), e.date_from), COALESCE(e.end_time,'23:59:59')) <= ? OR TIMESTAMP(e.date_from, COALESCE(e.start_time,'00:00:00')) >= ?)";
$se = $conn->prepare($sqlEvents); $se->bind_param('iss',$item,$slot_start,$slot_end); $se->execute();
$re = $se->get_result(); if ($re && ($r=$re->fetch_assoc())) $eventSum = (int)$r['total']; $se->close();

// bookings - ONLY count 'Approved' bookings (Pending bookings haven't been approved yet, so don't reduce availability)
// Also exclude event-related bookings (they're already counted in eventSum via event_equipment)
$bookSum = 0;
$sqlBk = "SELECT COALESCE(SUM(quantity),0) AS total FROM equipment_bookings b 
    WHERE b.equipment_id=? 
    AND b.status = 'Approved' 
    AND (b.purpose IS NULL OR b.purpose NOT LIKE 'Event:%')
    AND NOT (TIMESTAMP(COALESCE(NULLIF(b.to_date,'0000-00-00'), b.from_date), COALESCE(b.end_time,'23:59:59')) <= ? OR TIMESTAMP(b.from_date, COALESCE(b.start_time,'00:00:00')) >= ?)";
$sb = $conn->prepare($sqlBk); $sb->bind_param('iss',$item,$slot_start,$slot_end); $sb->execute();
$rb = $sb->get_result(); if ($rb && ($r2=$rb->fetch_assoc())) $bookSum = (int)$r2['total']; $sb->close();

// walk-ins existing
$wiSum = 0;
$sqlWi = "SELECT COALESCE(SUM(COALESCE(quantity,1)),0) AS total FROM walkin_bookings w WHERE w.booking_type='equipment' AND w.item_id=?
    AND COALESCE(w.status,'') IN ('Walk-in','Borrowed') AND NOT (TIMESTAMP(COALESCE(NULLIF(w.to_date,'0000-00-00'), w.from_date), COALESCE(w.end_time,'23:59:59')) <= ? OR TIMESTAMP(w.from_date, COALESCE(w.start_time,'00:00:00')) >= ?)";
$sw = $conn->prepare($sqlWi); $sw->bind_param('iss',$item,$slot_start,$slot_end); $sw->execute();
$rw = $sw->get_result(); if ($rw && ($r3=$rw->fetch_assoc())) $wiSum = (int)$r3['total']; $sw->close();

// Subtract damaged and lost counts from stock when reporting availability
$available = max(0, (int)$stock - ($damaged_count + $lost_count) - ($eventSum + $bookSum + $wiSum));

// tier cap
$tierCap = 1; if ($stock >= 10) $tierCap = 3; elseif ($stock >= 6) $tierCap = 2;
$max_allowed = min($tierCap, $available);

$result = ['success'=>true,'stock'=>$stock,'damaged_count'=>$damaged_count,'lost_count'=>$lost_count,'available'=>$available,'tierCap'=>$tierCap,'max_allowed'=>$max_allowed];
error_log("availability.php - Result: " . json_encode($result));
echo json_encode($result);
exit;
