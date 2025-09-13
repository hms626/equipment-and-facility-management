<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized");
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=maintenance_logs.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID', 'Equipment ID', 'Admin ID', 'Action', 'Old Status', 'New Status', 'Notes', 'Created At']);

$result = $conn->query("SELECT * FROM maintenance_logs ORDER BY created_at DESC");
while ($row = $result->fetch_assoc()) {
    fputcsv($output, $row);
}
fclose($output);
exit();