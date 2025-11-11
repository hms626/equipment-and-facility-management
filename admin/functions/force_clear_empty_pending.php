<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Only allow admins
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Perform the update: convert empty/NULL status to 'Admin did not Approved'
$updateSql = "UPDATE facility_bookings SET status = 'Admin did not Approved', updated_at = NOW() WHERE status = '' OR status IS NULL";
$res = $conn->query($updateSql);
$moved = $res ? $conn->affected_rows : 0;
$ts = date('Y-m-d H:i:s');
@file_put_contents(__DIR__ . '/../debug_log.txt', "[$ts] force_clear_empty_pending: moved={$moved}\n", FILE_APPEND);
header('Content-Type: application/json');
echo json_encode(['success' => true, 'moved' => $moved]);
