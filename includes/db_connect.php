<?php
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "booking_system_db";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    // Log and exit with JSON
    error_log("Database connection failed: " . $conn->connect_error);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}
error_log("Connected to $dbname successfully");
?>
