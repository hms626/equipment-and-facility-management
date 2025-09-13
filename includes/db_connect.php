<?php
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "booking_system_db";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
