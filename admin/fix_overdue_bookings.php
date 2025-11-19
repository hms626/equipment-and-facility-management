<?php
/**
 * Fix Overdue Bookings
 * 
 * This script finds and fixes overdue bookings that were incorrectly reset to Pending
 * by the faculty approval handler. It moves them to the appropriate history status.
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
    <title>Fix Overdue Bookings</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: green; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px; margin: 10px 0; }
        .error { color: red; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; margin: 10px 0; }
        .info { color: blue; padding: 10px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 4px; margin: 10px 0; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Fix Overdue Bookings</h1>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fix_overdue'])) {
            echo "<div class='info'>Scanning for overdue bookings...</div>";
            
            $conditions = "TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(NULLIF(end_time,'00:00:00'), '23:59:59')) < NOW()";
            
            // Find overdue equipment bookings that are still Pending or empty
            $eqOverdue = $conn->query("
                SELECT id, status, from_date, to_date, end_time, faculty_approved
                FROM equipment_bookings
                WHERE ({$conditions})
                AND (LOWER(TRIM(COALESCE(status,''))) = 'pending' OR status = '' OR status IS NULL)
            ");
            
            $eqCount = 0;
            $eqFixed = [];
            if ($eqOverdue) {
                while ($row = $eqOverdue->fetch_assoc()) {
                    $eqCount++;
                    $id = $row['id'];
                    // Move to 'Admin did not Approved' if still pending/empty
                    $update = $conn->prepare("UPDATE equipment_bookings SET status = 'Admin did not Approved', updated_at = NOW() WHERE id = ?");
                    $update->bind_param("i", $id);
                    if ($update->execute()) {
                        $eqFixed[] = "ID {$id}: {$row['from_date']} - Status changed to 'Admin did not Approved'";
                    }
                    $update->close();
                }
            }
            
            // Find overdue facility bookings that are still Pending or empty
            $facOverdue = $conn->query("
                SELECT id, status, from_date, to_date, end_time, faculty_approved
                FROM facility_bookings
                WHERE ({$conditions})
                AND (LOWER(TRIM(COALESCE(status,''))) = 'pending' OR status = '' OR status IS NULL)
            ");
            
            $facCount = 0;
            $facFixed = [];
            if ($facOverdue) {
                while ($row = $facOverdue->fetch_assoc()) {
                    $facCount++;
                    $id = $row['id'];
                    // Move to 'Admin did not Approved' if still pending/empty
                    $update = $conn->prepare("UPDATE facility_bookings SET status = 'Admin did not Approved', updated_at = NOW() WHERE id = ?");
                    $update->bind_param("i", $id);
                    if ($update->execute()) {
                        $facFixed[] = "ID {$id}: {$row['from_date']} - Status changed to 'Admin did not Approved'";
                    }
                    $update->close();
                }
            }
            
            // Also fix overdue Approved bookings
            $eqApprovedOverdue = $conn->query("
                SELECT id, status, from_date, to_date, end_time
                FROM equipment_bookings
                WHERE ({$conditions})
                AND LOWER(TRIM(COALESCE(status,''))) = 'approved'
            ");
            
            $eqApprovedCount = 0;
            $eqApprovedFixed = [];
            if ($eqApprovedOverdue) {
                while ($row = $eqApprovedOverdue->fetch_assoc()) {
                    $eqApprovedCount++;
                    $id = $row['id'];
                    $update = $conn->prepare("UPDATE equipment_bookings SET status = 'Completed', updated_at = NOW() WHERE id = ?");
                    $update->bind_param("i", $id);
                    if ($update->execute()) {
                        $eqApprovedFixed[] = "ID {$id}: {$row['from_date']} - Status changed to 'Completed'";
                    }
                    $update->close();
                }
            }
            
            $facApprovedOverdue = $conn->query("
                SELECT id, status, from_date, to_date, end_time
                FROM facility_bookings
                WHERE ({$conditions})
                AND LOWER(TRIM(COALESCE(status,''))) = 'approved'
            ");
            
            $facApprovedCount = 0;
            $facApprovedFixed = [];
            if ($facApprovedOverdue) {
                while ($row = $facApprovedOverdue->fetch_assoc()) {
                    $facApprovedCount++;
                    $id = $row['id'];
                    $update = $conn->prepare("UPDATE facility_bookings SET status = 'Completed', updated_at = NOW() WHERE id = ?");
                    $update->bind_param("i", $id);
                    if ($update->execute()) {
                        $facApprovedFixed[] = "ID {$id}: {$row['from_date']} - Status changed to 'Completed'";
                    }
                    $update->close();
                }
            }
            
            // Display results
            echo "<div class='success'><h3>✓ Fix Complete!</h3>";
            echo "<p><strong>Equipment Bookings:</strong></p>";
            echo "<ul>";
            echo "<li>Found {$eqCount} overdue pending/empty bookings → Fixed</li>";
            echo "<li>Found {$eqApprovedCount} overdue approved bookings → Fixed</li>";
            echo "</ul>";
            echo "<p><strong>Facility Bookings:</strong></p>";
            echo "<ul>";
            echo "<li>Found {$facCount} overdue pending/empty bookings → Fixed</li>";
            echo "<li>Found {$facApprovedCount} overdue approved bookings → Fixed</li>";
            echo "</ul>";
            echo "</div>";
            
            if (!empty($eqFixed) || !empty($facFixed) || !empty($eqApprovedFixed) || !empty($facApprovedFixed)) {
                echo "<div class='info'><h4>Detailed Changes:</h4>";
                if (!empty($eqFixed)) {
                    echo "<p><strong>Equipment Pending/Empty → Admin did not Approved:</strong></p><ul>";
                    foreach ($eqFixed as $fix) {
                        echo "<li>{$fix}</li>";
                    }
                    echo "</ul>";
                }
                if (!empty($eqApprovedFixed)) {
                    echo "<p><strong>Equipment Approved → Completed:</strong></p><ul>";
                    foreach ($eqApprovedFixed as $fix) {
                        echo "<li>{$fix}</li>";
                    }
                    echo "</ul>";
                }
                if (!empty($facFixed)) {
                    echo "<p><strong>Facility Pending/Empty → Admin did not Approved:</strong></p><ul>";
                    foreach ($facFixed as $fix) {
                        echo "<li>{$fix}</li>";
                    }
                    echo "</ul>";
                }
                if (!empty($facApprovedFixed)) {
                    echo "<p><strong>Facility Approved → Completed:</strong></p><ul>";
                    foreach ($facApprovedFixed as $fix) {
                        echo "<li>{$fix}</li>";
                    }
                    echo "</ul>";
                }
                echo "</div>";
            }
            
            echo "<div class='info'><strong>Next Steps:</strong><br>";
            echo "1. Make sure you've run the ENUM fix script first (admin/fix_booking_status_enum.php)<br>";
            echo "2. Visit the admin booking pages to verify bookings are now in History tab<br>";
            echo "3. You can safely delete this file after verification</div>";
            
        } else {
            // Show preview
            $conditions = "TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(NULLIF(end_time,'00:00:00'), '23:59:59')) < NOW()";
            
            $eqPreview = $conn->query("
                SELECT COUNT(*) as count FROM equipment_bookings
                WHERE ({$conditions})
                AND (LOWER(TRIM(COALESCE(status,''))) = 'pending' OR status = '' OR status IS NULL)
            ");
            $eqPendingCount = $eqPreview ? $eqPreview->fetch_assoc()['count'] : 0;
            
            $eqApprovedPreview = $conn->query("
                SELECT COUNT(*) as count FROM equipment_bookings
                WHERE ({$conditions})
                AND LOWER(TRIM(COALESCE(status,''))) = 'approved'
            ");
            $eqApprovedCount = $eqApprovedPreview ? $eqApprovedPreview->fetch_assoc()['count'] : 0;
            
            $facPreview = $conn->query("
                SELECT COUNT(*) as count FROM facility_bookings
                WHERE ({$conditions})
                AND (LOWER(TRIM(COALESCE(status,''))) = 'pending' OR status = '' OR status IS NULL)
            ");
            $facPendingCount = $facPreview ? $facPreview->fetch_assoc()['count'] : 0;
            
            $facApprovedPreview = $conn->query("
                SELECT COUNT(*) as count FROM facility_bookings
                WHERE ({$conditions})
                AND LOWER(TRIM(COALESCE(status,''))) = 'approved'
            ");
            $facApprovedCount = $facApprovedPreview ? $facApprovedPreview->fetch_assoc()['count'] : 0;
            
            ?>
            <div class="info">
                <h3>What this script does:</h3>
                <ul>
                    <li>Finds overdue bookings that are still marked as Pending or empty status</li>
                    <li>Moves them to 'Admin did not Approved' status (History)</li>
                    <li>Finds overdue bookings that are still marked as Approved</li>
                    <li>Moves them to 'Completed' status (History)</li>
                </ul>
            </div>
            
            <div class="info">
                <h3>Preview - Overdue Bookings Found:</h3>
                <table>
                    <tr><th>Type</th><th>Status</th><th>Count</th></tr>
                    <tr><td>Equipment</td><td>Pending/Empty</td><td><?= $eqPendingCount ?></td></tr>
                    <tr><td>Equipment</td><td>Approved</td><td><?= $eqApprovedCount ?></td></tr>
                    <tr><td>Facility</td><td>Pending/Empty</td><td><?= $facPendingCount ?></td></tr>
                    <tr><td>Facility</td><td>Approved</td><td><?= $facApprovedCount ?></td></tr>
                </table>
            </div>
            
            <form method="POST">
                <button type="submit" name="fix_overdue" onclick="return confirm('This will update overdue bookings. Continue?')">
                    Fix Overdue Bookings
                </button>
            </form>
            <?php
        }
        ?>
    </div>
</body>
</html>

