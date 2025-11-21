<?php
/**
 * Migration script to add 'Pending Return' to equipment_status ENUM
 * Run this once to update the database schema
 */

session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die('Unauthorized. Admin access required.');
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Update Equipment Status ENUM</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .success { color: green; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px; margin: 10px 0; }
        .error { color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; margin: 10px 0; }
        .info { color: #0c5460; padding: 10px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 4px; margin: 10px 0; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Update Equipment Status ENUM</h1>
        <p>This script will add 'Pending Return' to the equipment_status ENUM column.</p>
        
        <?php
        try {
            // Check current ENUM values
            $checkStmt = $conn->query("SHOW COLUMNS FROM equipment_bookings WHERE Field = 'equipment_status'");
            $columnInfo = $checkStmt->fetch_assoc();
            $currentEnum = $columnInfo['Type'];
            
            echo "<div class='info'><strong>Current ENUM definition:</strong><br><pre>{$currentEnum}</pre></div>";
            
            // Check if 'Pending Return' already exists
            if (strpos($currentEnum, 'Pending Return') !== false) {
                echo "<div class='success'><strong>✓ Success:</strong> 'Pending Return' is already in the ENUM. No changes needed.</div>";
            } else {
                // Modify the ENUM to include 'Pending Return'
                $sql = "ALTER TABLE `equipment_bookings` 
                        MODIFY COLUMN `equipment_status` 
                        ENUM('Borrowed','Returned','Lost','Damaged','Pending Return') 
                        NOT NULL";
                
                if ($conn->query($sql)) {
                    echo "<div class='success'><strong>✓ Success:</strong> ENUM updated successfully! 'Pending Return' has been added.</div>";
                    
                    // Verify the change
                    $verifyStmt = $conn->query("SHOW COLUMNS FROM equipment_bookings WHERE Field = 'equipment_status'");
                    $verifyInfo = $verifyStmt->fetch_assoc();
                    echo "<div class='info'><strong>Updated ENUM definition:</strong><br><pre>{$verifyInfo['Type']}</pre></div>";
                } else {
                    throw new Exception("Failed to update ENUM: " . $conn->error);
                }
            }
            
            // Also check walkin_bookings if it has equipment_status
            $checkWalkin = $conn->query("SHOW COLUMNS FROM walkin_bookings WHERE Field = 'equipment_status'");
            if ($checkWalkin && $checkWalkin->num_rows > 0) {
                $walkinInfo = $checkWalkin->fetch_assoc();
                $walkinEnum = $walkinInfo['Type'];
                
                echo "<div class='info'><strong>Walk-in Bookings equipment_status:</strong><br><pre>{$walkinEnum}</pre></div>";
                
                if (strpos($walkinEnum, 'Pending Return') === false) {
                    $walkinSql = "ALTER TABLE `walkin_bookings` 
                                  MODIFY COLUMN `equipment_status` 
                                  ENUM('Borrowed','Returned','Lost','Damaged','Pending Return') 
                                  DEFAULT NULL";
                    
                    if ($conn->query($walkinSql)) {
                        echo "<div class='success'><strong>✓ Success:</strong> Walk-in bookings ENUM updated successfully!</div>";
                    } else {
                        echo "<div class='error'><strong>Warning:</strong> Failed to update walk-in bookings ENUM: " . $conn->error . "</div>";
                    }
                } else {
                    echo "<div class='success'><strong>✓ Success:</strong> Walk-in bookings ENUM already includes 'Pending Return'.</div>";
                }
            }
            
        } catch (Exception $e) {
            echo "<div class='error'><strong>✗ Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        ?>
        
        <p><a href="../manage_returns.php">← Back to Manage Returns</a></p>
    </div>
</body>
</html>

