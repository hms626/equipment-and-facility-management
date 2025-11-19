<?php
/**
 * Fix Booking Status ENUM Issue
 * 
 * This script modifies the equipment_bookings and facility_bookings tables
 * to change the status column from ENUM to VARCHAR to support all status values.
 * 
 * Run this ONCE to fix the database schema issue.
 */

session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Only allow admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized - Admin access required");
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Booking Status ENUM</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: green; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px; margin: 10px 0; }
        .error { color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; margin: 10px 0; }
        .info { color: blue; padding: 10px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 4px; margin: 10px 0; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Fix Booking Status ENUM Issue</h1>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fix_enum'])) {
            echo "<div class='info'>Starting database schema fix...</div>";
            
            $errors = [];
            $success = [];
            
            // Fix equipment_bookings table
            try {
                $sql1 = "ALTER TABLE `equipment_bookings` MODIFY COLUMN `status` VARCHAR(50) DEFAULT 'Pending'";
                if ($conn->query($sql1)) {
                    $success[] = "✓ equipment_bookings.status changed from ENUM to VARCHAR";
                } else {
                    $errors[] = "✗ Failed to modify equipment_bookings.status: " . $conn->error;
                }
            } catch (Exception $e) {
                $errors[] = "✗ Error modifying equipment_bookings: " . $e->getMessage();
            }
            
            // Fix facility_bookings table
            try {
                $sql2 = "ALTER TABLE `facility_bookings` MODIFY COLUMN `status` VARCHAR(50) DEFAULT 'Pending'";
                if ($conn->query($sql2)) {
                    $success[] = "✓ facility_bookings.status changed from ENUM to VARCHAR";
                } else {
                    $errors[] = "✗ Failed to modify facility_bookings.status: " . $conn->error;
                }
            } catch (Exception $e) {
                $errors[] = "✗ Error modifying facility_bookings: " . $e->getMessage();
            }
            
            // Clean up empty status values
            try {
                $sql3 = "UPDATE equipment_bookings SET status = 'Pending' WHERE status = '' OR status IS NULL";
                $result3 = $conn->query($sql3);
                if ($result3) {
                    $count3 = $conn->affected_rows;
                    $success[] = "✓ Fixed {$count3} equipment bookings with empty/NULL status";
                }
            } catch (Exception $e) {
                $errors[] = "✗ Error cleaning equipment_bookings: " . $e->getMessage();
            }
            
            try {
                $sql4 = "UPDATE facility_bookings SET status = 'Pending' WHERE status = '' OR status IS NULL";
                $result4 = $conn->query($sql4);
                if ($result4) {
                    $count4 = $conn->affected_rows;
                    $success[] = "✓ Fixed {$count4} facility bookings with empty/NULL status";
                }
            } catch (Exception $e) {
                $errors[] = "✗ Error cleaning facility_bookings: " . $e->getMessage();
            }
            
            // Display results
            if (!empty($success)) {
                echo "<div class='success'><strong>Success:</strong><ul>";
                foreach ($success as $msg) {
                    echo "<li>{$msg}</li>";
                }
                echo "</ul></div>";
            }
            
            if (!empty($errors)) {
                echo "<div class='error'><strong>Errors:</strong><ul>";
                foreach ($errors as $msg) {
                    echo "<li>{$msg}</li>";
                }
                echo "</ul></div>";
            }
            
            if (empty($errors)) {
                echo "<div class='success'><strong>✓ Database schema fixed successfully!</strong><br>";
                echo "You can now safely delete this file (admin/fix_booking_status_enum.php)</div>";
            }
        } else {
            ?>
            <div class="info">
                <h3>What this script does:</h3>
                <ul>
                    <li>Changes <code>equipment_bookings.status</code> from ENUM to VARCHAR(50)</li>
                    <li>Changes <code>facility_bookings.status</code> from ENUM to VARCHAR(50)</li>
                    <li>Fixes bookings with empty/NULL status values</li>
                </ul>
                <p><strong>Why this is needed:</strong></p>
                <p>The database ENUM only allows: 'Pending','Approved','Rejected','Cancelled'<br>
                But the code needs: 'Completed', 'Admin did not Approved', 'Deleted', etc.</p>
                <p><strong>This will allow all status values to work properly.</strong></p>
            </div>
            
            <form method="POST">
                <button type="submit" name="fix_enum" onclick="return confirm('This will modify the database schema. Continue?')">
                    Fix Database Schema
                </button>
            </form>
            <?php
        }
        ?>
    </div>
</body>
</html>

