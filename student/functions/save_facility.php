<?php
session_start();
@ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$facility_id = isset($data['facility_id']) ? (int)$data['facility_id'] : 0;
$faculty_id  = isset($data['faculty_id']) ? (int)$data['faculty_id'] : 0;
$purpose     = trim($data['purpose'] ?? '');
$from_date   = $data['from_date'] ?? '';
$start_time  = $data['start_time'] ?? '';
$end_time    = $data['end_time'] ?? '';

// Basic validation
if ($facility_id <= 0 || $faculty_id <= 0 || !$from_date || !$start_time || !$end_time || !$purpose) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate faculty exists
$chk = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'faculty' LIMIT 1");
$chk->bind_param('i', $faculty_id);
$chk->execute();
$chk->store_result();
if ($chk->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid faculty selected']);
    exit;
}
$chk->close();

// Basic time sanity
if (strtotime($end_time) <= strtotime($start_time)) {
    echo json_encode(['success' => false, 'message' => 'End time must be after start time']);
    exit;
}

// Small duplicate guard: same user/facility/date/start/end within last 120 seconds
$dup = $conn->prepare("SELECT id FROM facility_bookings WHERE user_id=? AND facility_id=? AND from_date=? AND TIME_FORMAT(start_time,'%H:%i') = ? AND TIME_FORMAT(end_time,'%H:%i') = ? AND created_at >= (NOW() - INTERVAL 120 SECOND) LIMIT 1");
$s5 = substr($start_time,0,5); $e5 = substr($end_time,0,5);
$dup->bind_param('iisss', $user_id, $facility_id, $from_date, $s5, $e5);
$dup->execute();
$dupRes = $dup->get_result();
if ($r = $dupRes->fetch_assoc()) {
    echo json_encode(['success' => true, 'message' => 'Duplicate detected — existing booking used', 'booking_id' => (int)$r['id']]);
    exit;
}
$dup->close();

// Simple overlap check against Approved bookings
$over = $conn->prepare("SELECT id FROM facility_bookings WHERE facility_id=? AND status='Approved' AND NOT (COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ? OR from_date > ?) AND NOT (TIME_TO_SEC(end_time) <= TIME_TO_SEC(?) OR TIME_TO_SEC(start_time) >= TIME_TO_SEC(?)) LIMIT 1");
$over->bind_param('issss', $facility_id, $from_date, $from_date, $start_time, $end_time);
$over->execute();
$overRes = $over->get_result();
if ($overRes->fetch_assoc()) {
    echo json_encode(['success' => false, 'message' => 'Selected time overlaps with an existing approved booking']);
    exit;
}
$over->close();

// Insert booking
$ins = $conn->prepare("INSERT INTO facility_bookings (user_id, facility_id, faculty_id, from_date, to_date, start_time, end_time, purpose, status, faculty_approved, booking_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'No', NOW())");
$ins->bind_param('iiisssss', $user_id, $facility_id, $faculty_id, $from_date, $from_date, $start_time, $end_time, $purpose);
if (!$ins->execute()) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $ins->error]);
    exit;
}
$newId = $conn->insert_id;

// Log minimal debug to admin debug_log
@file_put_contents(__DIR__ . '/../../admin/debug_log.txt', date('c') . " | facility_booking_inserted | id={$newId} | user={$user_id} | facility={$facility_id} | from={$from_date} {$start_time}-{$end_time} | status=Pending | faculty_id={$faculty_id}\n", FILE_APPEND);

echo json_encode(['success' => true, 'message' => 'Booking submitted', 'booking_id' => (int)$newId]);
exit;
