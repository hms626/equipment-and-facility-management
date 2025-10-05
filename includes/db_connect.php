<?php
/**
 * Database Connection Handler
 * Auto-detects environment (local/production) and sets appropriate credentials
 */

// Determine if we're in a local development environment
$isLocal = (
    $_SERVER['HTTP_HOST'] === 'localhost' ||
    $_SERVER['HTTP_HOST'] === '127.0.0.1' ||
    strpos($_SERVER['HTTP_HOST'], 'localhost:') === 0 ||
    strpos($_SERVER['HTTP_HOST'], '127.0.0.1:') === 0 ||
    $_SERVER['SERVER_ADDR'] === '127.0.0.1' ||
    $_SERVER['SERVER_ADDR'] === '::1'
);

if ($isLocal) {
    // Local XAMPP/Development environment
    $servername = "localhost";
    $dbusername = "root";
    $dbpassword = "";
    $dbname = "booking_system_db";
    error_log("Connecting to LOCAL database: $dbname");
} else {
    // Production environment
    $servername = "localhost";
    $dbusername = "u820160382_grone";
    $dbpassword = "H778si0069";
    $dbname = "u820160382_grone";
    error_log("Connecting to PRODUCTION database: $dbname");
}

// Create connection
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'error' => 'Database connection failed. Please try again later.'
    ]);
    exit();
}

// Set charset to UTF-8 for proper character handling
$conn->set_charset("utf8mb4");

error_log("Successfully connected to database: $dbname");
?>