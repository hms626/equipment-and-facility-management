<?php
/**
 * Cleanup Duplicate Bookings Script
 * 
 * This script finds and automatically rejects duplicate bookings (same user, 
 * same item, same date/time) keeping only the first approved or oldest pending booking.
 * 
 * Run this script manually from admin panel or via command line to clean up existing duplicates.
 */

session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Check if user is logged in and is admin (if accessed via web)
$isWebRequest = php_sapi_name() !== 'cli';
if ($isWebRequest) {
    if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
        header("Location: ../login.php");
        exit();
    }
    // Suppress output for web requests - we'll redirect after
    ob_start();
}

$results = [
    'equipment' => ['found' => 0, 'rejected' => 0],
    'facility' => ['found' => 0, 'rejected' => 0]
];

if (!$isWebRequest) {
    echo "Starting duplicate booking cleanup...\n\n";
}

// ========== EQUIPMENT BOOKINGS ==========
if (!$isWebRequest) {
    echo "Checking equipment bookings...\n";
}

// Find duplicate equipment bookings
// Group by user_id, equipment_id, from_date, to_date, start_time, end_time
// Keep the first approved booking, or if none approved, keep the oldest pending booking
$equip_dup_query = "
    SELECT 
        user_id,
        equipment_id,
        from_date,
        to_date,
        start_time,
        end_time,
        COUNT(*) as dup_count
    FROM equipment_bookings
    WHERE status IN ('Pending', 'Approved')
    GROUP BY user_id, equipment_id, from_date, to_date, start_time, end_time
    HAVING dup_count > 1
";

$equip_result = $conn->query($equip_dup_query);

if (!$equip_result) {
    if (!$isWebRequest) {
        echo "Error finding equipment duplicates: " . $conn->error . "\n";
    }
} else {
    while ($row = $equip_result->fetch_assoc()) {
        // Find all duplicates in this group
        $group_query = $conn->prepare("
            SELECT id, status, created_at, approved_at
            FROM equipment_bookings
            WHERE user_id = ? 
            AND equipment_id = ? 
            AND from_date = ? 
            AND to_date = ? 
            AND start_time = ? 
            AND end_time = ? 
            AND status IN ('Pending', 'Approved')
            ORDER BY 
                CASE WHEN status = 'Approved' THEN 0 ELSE 1 END,
                COALESCE(approved_at, created_at) ASC
        ");
        $group_query->bind_param("iissss", 
            $row['user_id'], 
            $row['equipment_id'], 
            $row['from_date'], 
            $row['to_date'], 
            $row['start_time'], 
            $row['end_time']
        );
        $group_query->execute();
        $group_result = $group_query->get_result();
        
        $group_bookings = [];
        while ($grow = $group_result->fetch_assoc()) {
            $group_bookings[] = $grow;
        }
        $group_query->close();
        
        if (count($group_bookings) > 1) {
            $results['equipment']['found'] += count($group_bookings) - 1;
            
            // Keep the first one (approved or oldest pending), reject the rest
            $keep_id = $group_bookings[0]['id'];
            
            for ($i = 1; $i < count($group_bookings); $i++) {
                $reject_id = $group_bookings[$i]['id'];
                $reject_reason = "Automatically rejected: Duplicate booking detected during cleanup. Keeping booking #{$keep_id}";
                $reject_stmt = $conn->prepare("
                    UPDATE equipment_bookings 
                    SET status = 'Rejected', 
                        rejection_reason = ?
                    WHERE id = ?
                ");
                $reject_stmt->bind_param("si", $reject_reason, $reject_id);
                if ($reject_stmt->execute()) {
                    $results['equipment']['rejected']++;
                    if (!$isWebRequest) {
                        echo "  Rejected equipment booking #{$reject_id} (duplicate of #{$keep_id})\n";
                    }
                }
                $reject_stmt->close();
            }
        }
    }
    $equip_result->free();
}

// ========== FACILITY BOOKINGS ==========
if (!$isWebRequest) {
    echo "\nChecking facility bookings...\n";
}

// Find duplicate facility bookings
// Note: For single-day bookings, to_date should equal from_date, but we check both to be safe
$facility_dup_query = "
    SELECT 
        user_id,
        facility_id,
        from_date,
        to_date,
        start_time,
        end_time,
        COUNT(*) as dup_count
    FROM facility_bookings
    WHERE status IN ('Pending', 'Approved')
    AND start_time IS NOT NULL 
    AND end_time IS NOT NULL
    AND start_time != '00:00:00'
    AND end_time != '00:00:00'
    GROUP BY user_id, facility_id, from_date, to_date, start_time, end_time
    HAVING dup_count > 1
";

$facility_result = $conn->query($facility_dup_query);

if (!$facility_result) {
    if (!$isWebRequest) {
        echo "Error finding facility duplicates: " . $conn->error . "\n";
    }
} else {
    while ($row = $facility_result->fetch_assoc()) {
        // Find all duplicates in this group
        $group_query = $conn->prepare("
            SELECT id, status, created_at, approved_at
            FROM facility_bookings
            WHERE user_id = ? 
            AND facility_id = ? 
            AND from_date = ? 
            AND to_date = ? 
            AND start_time = ? 
            AND end_time = ? 
            AND status IN ('Pending', 'Approved')
            ORDER BY 
                CASE WHEN status = 'Approved' THEN 0 ELSE 1 END,
                COALESCE(approved_at, created_at) ASC
        ");
        $group_query->bind_param("iissss", 
            $row['user_id'], 
            $row['facility_id'], 
            $row['from_date'], 
            $row['to_date'],
            $row['start_time'], 
            $row['end_time']
        );
        $group_query->execute();
        $group_result = $group_query->get_result();
        
        $group_bookings = [];
        while ($grow = $group_result->fetch_assoc()) {
            $group_bookings[] = $grow;
        }
        $group_query->close();
        
        if (count($group_bookings) > 1) {
            $results['facility']['found'] += count($group_bookings) - 1;
            
            // Keep the first one (approved or oldest pending), reject the rest
            $keep_id = $group_bookings[0]['id'];
            
            for ($i = 1; $i < count($group_bookings); $i++) {
                $reject_id = $group_bookings[$i]['id'];
                $reject_reason = "Automatically rejected: Duplicate booking detected during cleanup. Keeping booking #{$keep_id}";
                $reject_stmt = $conn->prepare("
                    UPDATE facility_bookings 
                    SET status = 'Rejected', 
                        rejection_reason = ?
                    WHERE id = ?
                ");
                $reject_stmt->bind_param("si", $reject_reason, $reject_id);
                if ($reject_stmt->execute()) {
                    $results['facility']['rejected']++;
                    if (!$isWebRequest) {
                        echo "  Rejected facility booking #{$reject_id} (duplicate of #{$keep_id})\n";
                    }
                }
                $reject_stmt->close();
            }
        }
    }
    $facility_result->free();
}

// ========== SUMMARY ==========
if (!$isWebRequest) {
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "Cleanup Summary:\n";
    echo str_repeat("=", 50) . "\n";
    echo "Equipment Bookings:\n";
    echo "  - Duplicates found: {$results['equipment']['found']}\n";
    echo "  - Rejected: {$results['equipment']['rejected']}\n";
    echo "\nFacility Bookings:\n";
    echo "  - Duplicates found: {$results['facility']['found']}\n";
    echo "  - Rejected: {$results['facility']['rejected']}\n";
    echo "\nCleanup completed!\n";
}

// If accessed via web, redirect back
if ($isWebRequest) {
    ob_end_clean(); // Clear any output
    $totalRejected = $results['equipment']['rejected'] + $results['facility']['rejected'];
    if ($totalRejected > 0) {
        $_SESSION['success'] = "Duplicate cleanup completed! Equipment: {$results['equipment']['rejected']} rejected, Facility: {$results['facility']['rejected']} rejected. Total: {$totalRejected} duplicates removed.";
    } else {
        $_SESSION['success'] = "No duplicates found. All bookings are unique.";
    }
    // Determine the correct redirect path
    $redirectPage = $_SESSION['cleanup_redirect'] ?? 'facility_bookings.php';
    unset($_SESSION['cleanup_redirect']);
    
    // Build the redirect path dynamically
    // Get the base path from the current script location
    $basePath = dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $redirectPath = $basePath . '/bookings/' . $redirectPage;
    
    // Remove any double slashes and ensure it starts with /
    $redirectPath = '/' . ltrim(str_replace('//', '/', $redirectPath), '/');
    
    header("Location: " . $redirectPath);
    exit();
}

$conn->close();
?>

