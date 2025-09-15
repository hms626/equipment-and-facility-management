<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    $conn->begin_transaction();

    // Ensure columns exist
    $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS damaged_count INT UNSIGNED NOT NULL DEFAULT 0");
    $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS lost_count INT UNSIGNED NOT NULL DEFAULT 0");

    // Backfill from current status for zeros
    $conn->query("UPDATE equipment SET damaged_count = 1 WHERE status = 'Damaged' AND COALESCE(damaged_count,0) = 0");
    $conn->query("UPDATE equipment SET lost_count = 1 WHERE status = 'Lost' AND COALESCE(lost_count,0) = 0");

    // Cap counters within quantity
    $conn->query("UPDATE equipment SET damaged_count = LEAST(COALESCE(damaged_count,0), GREATEST(0, quantity - COALESCE(lost_count,0)))");
    $conn->query("UPDATE equipment SET lost_count = LEAST(COALESCE(lost_count,0), GREATEST(0, quantity - COALESCE(damaged_count,0)))");

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Counters synchronized.']);
} catch (Throwable $t) {
    if ($conn && $conn->in_transaction) $conn->rollback();
    echo json_encode(['success' => false, 'message' => $t->getMessage()]);
}
?>

 