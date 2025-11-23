<?php
/**
 * Test script to verify log file creation and permissions
 */

$logFile = __DIR__ . '/bulk_update_equipment.log';
$testMessage = "Test log entry - " . date('Y-m-d H:i:s');

// Try to write to the log file
$result = @file_put_contents($logFile, "[{$testMessage}] Test message" . PHP_EOL, FILE_APPEND | LOCK_EX);

if ($result === false) {
    echo "❌ FAILED: Cannot write to log file: {$logFile}<br>";
    echo "Error: " . error_get_last()['message'] . "<br>";
    echo "Directory: " . __DIR__ . "<br>";
    echo "Directory writable: " . (is_writable(__DIR__) ? 'YES' : 'NO') . "<br>";
    echo "File exists: " . (file_exists($logFile) ? 'YES' : 'NO') . "<br>";
} else {
    echo "✅ SUCCESS: Log file created/written successfully!<br>";
    echo "Log file location: {$logFile}<br>";
    echo "Bytes written: {$result}<br>";
    
    if (file_exists($logFile)) {
        echo "File size: " . filesize($logFile) . " bytes<br>";
        echo "File permissions: " . substr(sprintf('%o', fileperms($logFile)), -4) . "<br>";
        echo "<br><strong>Log file contents:</strong><br>";
        echo "<pre>" . htmlspecialchars(file_get_contents($logFile)) . "</pre>";
    }
}

// Test facility log too
$facilityLogFile = __DIR__ . '/bulk_update_facility.log';
$result2 = @file_put_contents($facilityLogFile, "[{$testMessage}] Facility test message" . PHP_EOL, FILE_APPEND | LOCK_EX);

if ($result2 === false) {
    echo "<br>❌ FAILED: Cannot write to facility log file: {$facilityLogFile}<br>";
} else {
    echo "<br>✅ SUCCESS: Facility log file created/written successfully!<br>";
    echo "Facility log file location: {$facilityLogFile}<br>";
}
?>

