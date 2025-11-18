<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Only allow admin access
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die('Unauthorized access');
}

// Check if confirmation is provided
$confirm = isset($_POST['confirm']) && $_POST['confirm'] === 'yes';
$backup = isset($_POST['backup']) && $_POST['backup'] === 'yes';

if (!$confirm) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cleanup Active Bookings - EFMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full bg-white rounded-2xl shadow-xl p-8">
        <div class="text-center mb-6">
            <div class="w-20 h-20 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Clear Active Bookings</h1>
            <p class="text-gray-600">This will clear all non-history bookings from the system</p>
        </div>

        <?php
        // Show current counts
        // Use exact same queries as the booking pages to ensure accurate counts
        $equipPendingCount = $conn->query("SELECT COUNT(*) as c FROM equipment_bookings WHERE TRIM(LOWER(status)) = 'pending'")->fetch_assoc()['c'];
        $equipApprovedCount = $conn->query("SELECT COUNT(*) as c FROM equipment_bookings WHERE TRIM(LOWER(status)) = 'approved'")->fetch_assoc()['c'];
        $equipRejectedCount = $conn->query("SELECT COUNT(*) as c FROM equipment_bookings WHERE TRIM(LOWER(status)) = 'rejected'")->fetch_assoc()['c'];
        $equipHistoryCount = $conn->query("SELECT COUNT(*) as c FROM equipment_bookings WHERE TRIM(LOWER(status)) NOT IN ('pending', 'approved', 'rejected', '')")->fetch_assoc()['c'];
        
        // Facility bookings use REGEXP for pending (to catch 'Faculty approval required (Pending)' etc)
        $facPendingCount = $conn->query("SELECT COUNT(*) as c FROM facility_bookings WHERE (LOWER(TRIM(COALESCE(status,''))) REGEXP '(^|[^a-z0-9])pending([^a-z0-9]|$)' OR status = '' OR status IS NULL) AND LOWER(TRIM(COALESCE(status,''))) NOT IN ('completed','returned','deleted','admin cleared','admin did not approved')")->fetch_assoc()['c'];
        $facApprovedCount = $conn->query("SELECT COUNT(*) as c FROM facility_bookings WHERE LOWER(TRIM(COALESCE(status,''))) = 'approved'")->fetch_assoc()['c'];
        $facRejectedCount = $conn->query("SELECT COUNT(*) as c FROM facility_bookings WHERE LOWER(TRIM(COALESCE(status,''))) IN ('rejected', 'declined')")->fetch_assoc()['c'];
        $facHistoryCount = $conn->query("SELECT COUNT(*) as c FROM facility_bookings WHERE LOWER(TRIM(COALESCE(status,''))) IN ('completed','returned','deleted','admin cleared','admin did not approved') OR (TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(NULLIF(end_time,'00:00:00'), '23:59:59')) < NOW())")->fetch_assoc()['c'];
        
        $totalToClear = $equipPendingCount + $equipApprovedCount + $equipRejectedCount + $facPendingCount + $facApprovedCount + $facRejectedCount;
        $totalToKeep = $equipHistoryCount + $facHistoryCount;
        ?>

        <div class="bg-yellow-50 border-2 border-yellow-200 rounded-xl p-6 mb-6">
            <h2 class="font-bold text-lg text-yellow-900 mb-4">⚠️ What will happen:</h2>
            
            <div class="space-y-4">
                <div>
                    <h3 class="font-semibold text-yellow-900 mb-2">Equipment Bookings:</h3>
                    <ul class="text-sm text-yellow-800 space-y-1 ml-4">
                        <li>• Pending: <span class="font-bold"><?= $equipPendingCount ?></span> bookings → will be cleared</li>
                        <li>• Approved: <span class="font-bold"><?= $equipApprovedCount ?></span> bookings → will be cleared</li>
                        <li>• Rejected: <span class="font-bold"><?= $equipRejectedCount ?></span> bookings → will be cleared</li>
                        <li class="text-green-700">• History: <span class="font-bold"><?= $equipHistoryCount ?></span> bookings → will be kept ✓</li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="font-semibold text-yellow-900 mb-2">Facility Bookings:</h3>
                    <ul class="text-sm text-yellow-800 space-y-1 ml-4">
                        <li>• Pending: <span class="font-bold"><?= $facPendingCount ?></span> bookings → will be cleared</li>
                        <li>• Approved: <span class="font-bold"><?= $facApprovedCount ?></span> bookings → will be cleared</li>
                        <li>• Rejected: <span class="font-bold"><?= $facRejectedCount ?></span> bookings → will be cleared</li>
                        <li class="text-green-700">• History: <span class="font-bold"><?= $facHistoryCount ?></span> bookings → will be kept ✓</li>
                    </ul>
                </div>
                
                <div class="border-t-2 border-yellow-300 pt-4 mt-4">
                    <div class="flex justify-between text-lg font-bold">
                        <span class="text-red-700">Total to Clear:</span>
                        <span class="text-red-700"><?= $totalToClear ?> bookings</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold mt-2">
                        <span class="text-green-700">Total to Keep:</span>
                        <span class="text-green-700"><?= $totalToKeep ?> bookings</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-blue-50 border-2 border-blue-200 rounded-xl p-4 mb-6">
            <p class="text-sm text-blue-800">
                <strong>Note:</strong> Cleared bookings will be moved to history with status "Admin Cleared" 
                instead of being permanently deleted. They can still be viewed in the History tab.
            </p>
        </div>

        <form method="POST" action="" id="cleanupForm">
            <div class="mb-4">
                <label class="flex items-center space-x-3 cursor-pointer">
                    <input type="checkbox" name="backup" value="yes" checked 
                           class="w-5 h-5 text-green-600 rounded focus:ring-2 focus:ring-green-500">
                    <span class="text-gray-700">Create backup SQL file before clearing (Recommended)</span>
                </label>
            </div>

            <div class="mb-6">
                <label class="flex items-center space-x-3 cursor-pointer">
                    <input type="checkbox" name="confirm" value="yes" required 
                           class="w-5 h-5 text-red-600 rounded focus:ring-2 focus:ring-red-500">
                    <span class="text-gray-700">I understand this will clear <strong><?= $totalToClear ?></strong> active bookings</span>
                </label>
            </div>

            <div class="flex gap-3">
                <a href="dashboard.php" class="flex-1 bg-gray-200 text-gray-700 py-3 px-6 rounded-xl hover:bg-gray-300 transition text-center font-semibold">
                    Cancel
                </a>
                <button type="submit" class="flex-1 bg-red-600 text-white py-3 px-6 rounded-xl hover:bg-red-700 transition font-semibold">
                    Clear Active Bookings
                </button>
            </div>
        </form>
    </div>
</body>
</html>
<?php
    exit();
}

// Perform cleanup
$results = [
    'equipment_cleared' => 0,
    'facility_cleared' => 0,
    'errors' => []
];

// Create backup if requested
if ($backup) {
    $backupFile = __DIR__ . '/backups/bookings_backup_' . date('Y-m-d_His') . '.sql';
    $backupDir = __DIR__ . '/backups';
    
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }
    
    try {
        $backupContent = "-- Bookings Backup " . date('Y-m-d H:i:s') . "\n\n";
        
        // Backup equipment bookings (all non-history)
        $result = $conn->query("SELECT * FROM equipment_bookings WHERE TRIM(LOWER(status)) NOT IN ('completed', 'returned', 'cancelled', 'admin cleared', 'deleted', 'admin did not approved', 'lost', 'damaged') OR status = '' OR status IS NULL");
        if ($result && $result->num_rows > 0) {
            $backupContent .= "-- Equipment Bookings (Active)\n";
            while ($row = $result->fetch_assoc()) {
                $values = array_map(function($val) use ($conn) {
                    return $val === null ? 'NULL' : "'" . $conn->real_escape_string($val) . "'";
                }, array_values($row));
                $backupContent .= "INSERT INTO equipment_bookings VALUES (" . implode(', ', $values) . ");\n";
            }
        }
        
        // Backup facility bookings (all non-history, including those with REGEXP pending pattern)
        $result = $conn->query("SELECT * FROM facility_bookings WHERE (LOWER(TRIM(COALESCE(status,''))) REGEXP '(^|[^a-z0-9])pending([^a-z0-9]|$)' OR LOWER(TRIM(COALESCE(status,''))) = 'approved' OR LOWER(TRIM(COALESCE(status,''))) IN ('rejected','declined') OR status = '' OR status IS NULL) AND LOWER(TRIM(COALESCE(status,''))) NOT IN ('completed','returned','deleted','admin cleared','admin did not approved')");
        if ($result && $result->num_rows > 0) {
            $backupContent .= "\n-- Facility Bookings (Active)\n";
            while ($row = $result->fetch_assoc()) {
                $values = array_map(function($val) use ($conn) {
                    return $val === null ? 'NULL' : "'" . $conn->real_escape_string($val) . "'";
                }, array_values($row));
                $backupContent .= "INSERT INTO facility_bookings VALUES (" . implode(', ', $values) . ");\n";
            }
        }
        
        file_put_contents($backupFile, $backupContent);
        $results['backup_file'] = basename($backupFile);
    } catch (Exception $e) {
        $results['errors'][] = "Backup failed: " . $e->getMessage();
    }
}

// Clear equipment bookings (soft delete - move to history)
// Match the exact logic from equipment_bookings.php for counting
$equipQuery = "UPDATE equipment_bookings SET status = 'Admin Cleared', updated_at = NOW() 
               WHERE TRIM(LOWER(status)) NOT IN ('completed', 'returned', 'cancelled', 'admin cleared', 'deleted', 'admin did not approved', 'lost', 'damaged')
               OR status = '' OR status IS NULL";
$equipResult = $conn->query($equipQuery);
if ($equipResult) {
    $results['equipment_cleared'] = $conn->affected_rows;
}

// Clear facility bookings (soft delete - move to history)
// Match the exact logic from facility_bookings.php for counting - includes REGEXP pattern
$facQuery = "UPDATE facility_bookings SET status = 'Admin Cleared', updated_at = NOW() 
             WHERE (
                 LOWER(TRIM(COALESCE(status,''))) REGEXP '(^|[^a-z0-9])pending([^a-z0-9]|$)' 
                 OR LOWER(TRIM(COALESCE(status,''))) = 'approved'
                 OR LOWER(TRIM(COALESCE(status,''))) IN ('rejected','declined')
                 OR status = '' 
                 OR status IS NULL
             )
             AND LOWER(TRIM(COALESCE(status,''))) NOT IN ('completed','returned','deleted','admin cleared','admin did not approved')";
$facResult = $conn->query($facQuery);
if ($facResult) {
    $results['facility_cleared'] = $conn->affected_rows;
}

// Log the cleanup
$admin_username = $_SESSION['username'] ?? 'Unknown';
$log_message = "Admin cleared bookings: Equipment ({$results['equipment_cleared']}), Facility ({$results['facility_cleared']})";
$conn->query("INSERT INTO user_logs (username, role, action, created_at) VALUES ('$admin_username', 'admin', '$log_message', NOW())");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cleanup Complete - EFMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full bg-white rounded-2xl shadow-xl p-8">
        <div class="text-center mb-6">
            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-10 h-10 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Cleanup Complete!</h1>
            <p class="text-gray-600">Active bookings have been successfully cleared</p>
        </div>

        <div class="bg-green-50 border-2 border-green-200 rounded-xl p-6 mb-6">
            <h2 class="font-bold text-lg text-green-900 mb-4">✓ Results:</h2>
            <div class="space-y-2 text-green-800">
                <p>• Equipment Bookings Cleared: <strong><?= $results['equipment_cleared'] ?></strong></p>
                <p>• Facility Bookings Cleared: <strong><?= $results['facility_cleared'] ?></strong></p>
                <p>• Total Cleared: <strong><?= $results['equipment_cleared'] + $results['facility_cleared'] ?></strong></p>
                <?php if (isset($results['backup_file'])): ?>
                <p class="text-blue-800">• Backup Created: <strong><?= htmlspecialchars($results['backup_file']) ?></strong></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($results['errors'])): ?>
        <div class="bg-red-50 border-2 border-red-200 rounded-xl p-4 mb-6">
            <h3 class="font-bold text-red-900 mb-2">Warnings:</h3>
            <ul class="text-sm text-red-800 list-disc list-inside">
                <?php foreach ($results['errors'] as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="bg-blue-50 border-2 border-blue-200 rounded-xl p-4 mb-6">
            <p class="text-sm text-blue-800">
                <strong>Note:</strong> All cleared bookings have been moved to the History tab with status "Admin Cleared". 
                They are not permanently deleted and can still be viewed for records.
            </p>
        </div>

        <div class="flex gap-3">
            <a href="bookings/equipment_bookings.php" class="flex-1 bg-green-600 text-white py-3 px-6 rounded-xl hover:bg-green-700 transition text-center font-semibold">
                View Equipment Bookings
            </a>
            <a href="bookings/facility_bookings.php" class="flex-1 bg-blue-600 text-white py-3 px-6 rounded-xl hover:bg-blue-700 transition text-center font-semibold">
                View Facility Bookings
            </a>
        </div>

        <div class="mt-4">
            <a href="dashboard.php" class="block w-full bg-gray-200 text-gray-700 py-3 px-6 rounded-xl hover:bg-gray-300 transition text-center font-semibold">
                Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>
<?php
?>

