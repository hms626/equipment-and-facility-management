<?php
// Auto cleanup for outdated bookings
require_once __DIR__ . '/db_connect.php';
date_default_timezone_set('Asia/Manila');

function cleanupOutdatedBookings($conn) {
    $today = date('Y-m-d');
    $currentTime = date('H:i:s');
    
    // Remove outdated facility bookings
    $facilityCleanup = "
        UPDATE facility_bookings 
        SET status = 'Expired' 
        WHERE status IN ('Pending', 'Approved') 
        AND (
            booking_date < ? 
            OR (booking_date = ? AND end_time < ?)
        )
    ";
    
    $stmt = $conn->prepare($facilityCleanup);
    $stmt->bind_param("sss", $today, $today, $currentTime);
    $stmt->execute();
    $facilityCount = $stmt->affected_rows;
    $stmt->close();
    
    // Remove outdated equipment bookings
    $equipmentCleanup = "
        UPDATE equipment_bookings 
        SET status = 'Expired' 
        WHERE status IN ('Pending', 'Approved') 
        AND to_date < ?
    ";
    
    $stmt = $conn->prepare($equipmentCleanup);
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $equipmentCount = $stmt->affected_rows;
    $stmt->close();
    
    return [
        'facilities' => $facilityCount,
        'equipment' => $equipmentCount,
        'total' => $facilityCount + $equipmentCount
    ];
}

// Run cleanup if called directly or included
if (basename($_SERVER['PHP_SELF']) == 'auto_cleanup_bookings.php' || defined('RUN_CLEANUP')) {
    $result = cleanupOutdatedBookings($conn);
    if (basename($_SERVER['PHP_SELF']) == 'auto_cleanup_bookings.php') {
        echo json_encode([
            'success' => true,
            'message' => "Cleanup completed: {$result['total']} bookings updated",
            'details' => $result
        ]);
    }
}
?>
