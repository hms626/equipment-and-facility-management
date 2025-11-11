<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Only allow admins to run this
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Simple helper to run the normalization update
function normalize_pending_facilities($conn) {
    // Compute 'end datetime' from to_date (preferred) or from_date, plus end_time or end-of-day
    // Only update rows where the computed end datetime is strictly less than NOW()
    $updateSql = "UPDATE facility_bookings SET status = 'Admin did not Approved', updated_at = NOW()
        WHERE (LOWER(TRIM(COALESCE(status,''))) = 'pending' OR status = '' OR status IS NULL)
        AND (
            STR_TO_DATE(
                CONCAT(
                    CASE WHEN to_date IS NOT NULL AND to_date <> '0000-00-00' THEN to_date ELSE from_date END,
                    ' ', COALESCE(NULLIF(end_time,'00:00:00'), '23:59:59')
                ), '%Y-%m-%d %H:%i:%s'
            ) < NOW()
        )";

    $res = $conn->query($updateSql);
    $moved = $res ? $conn->affected_rows : 0;

    // Additional safety: also move any pending rows whose to_date < CURDATE() even if end_time absent
    $updateSql2 = "UPDATE facility_bookings SET status = 'Admin did not Approved', updated_at = NOW()
        WHERE (LOWER(TRIM(COALESCE(status,''))) = 'pending' OR status = '' OR status IS NULL)
        AND (to_date IS NOT NULL AND to_date <> '0000-00-00' AND to_date < CURDATE())
        AND (
          STR_TO_DATE(CONCAT(to_date, ' ', COALESCE(NULLIF(end_time,'00:00:00'),'23:59:59')), '%Y-%m-%d %H:%i:%s') < NOW()
        )";
    $res2 = $conn->query($updateSql2);
    $moved2 = $res2 ? $conn->affected_rows : 0;

    // It is possible $res2 updates the same rows; compute max
    $totalMoved = max($moved, $moved2);
    return $totalMoved;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $moved = normalize_pending_facilities($conn);
    $ts = date('Y-m-d H:i:s');
    $log = "[$ts] normalize_facility_pending: moved={$moved}\n";
    @file_put_contents(__DIR__ . '/../debug_log.txt', $log, FILE_APPEND);
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'moved' => $moved]);
    exit();
}

// If GET, show a small admin-only form to trigger the POST
?><!doctype html>
<html><head><meta charset="utf-8"><title>Normalize Facility Pending</title></head><body style="font-family:sans-serif;padding:2rem;">
<h2>Normalize Facility Pending</h2>
<p>This will set expired/old <strong>Pending</strong> facility bookings to <em>Admin did not Approved</em> when their end datetime has already passed. Only admins can run this.</p>
<form method="post">
  <button type="submit" style="padding:0.6rem 1rem;background:#059669;color:#fff;border:none;border-radius:6px;">Run normalization now</button>
</form>
<p style="margin-top:1rem;color:#666;font-size:0.9rem">This action is safe for expired bookings. If you want a dry-run, open <code>admin/debug_log.txt</code> after running to inspect results.</p>
</body></html>
