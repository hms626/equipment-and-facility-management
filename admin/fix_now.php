<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized");
}

// Fix all approved bookings to have equipment_status='Borrowed'
$sql = "UPDATE equipment_bookings 
        SET equipment_status = 'Borrowed' 
        WHERE status = 'Approved' 
          AND (equipment_status IS NULL OR equipment_status = '' OR equipment_status != 'Borrowed')";

$conn->query($sql);
$fixed = $conn->affected_rows;

$_SESSION['success'] = "✅ Fixed! Updated $fixed approved booking(s) to show in Active Bookings.";
header("Location: maintenance.php");
exit();
?>
