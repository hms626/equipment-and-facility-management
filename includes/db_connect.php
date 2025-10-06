<?php
/**
 * Database Connection Handler
 * Uses environment variables for secure credential management
 */

// Load credentials from environment variables
$servername = getenv('DB_HOST') ?: 'localhost';
$dbusername = getenv('DB_USERNAME');
$dbpassword = getenv('DB_PASSWORD');
$dbname = getenv('DB_NAME');
$app_env = getenv('APP_ENV') ?: 'production';

// Create connection
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    header('Content-Type: application/json');
    
    // Show detailed errors only in development
    if ($app_env === 'development') {
        echo json_encode([
            'success' => false,
            'error' => 'Database connection failed: ' . $conn->connect_error
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Database connection failed. Please try again later.'
        ]);
    }
    exit();
}

// Set charset to UTF-8 for proper character handling
$conn->set_charset("utf8mb4");

error_log("Successfully connected to database: $dbname (Environment: $app_env)");
?>