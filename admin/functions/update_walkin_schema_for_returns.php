<?php
require_once __DIR__ . '/../../includes/db_connect.php';

echo "<h2>Updating walkin_bookings schema for returns management...</h2>";

// 1. Add quantity column if it doesn't exist
$sql = "ALTER TABLE walkin_bookings ADD COLUMN IF NOT EXISTS quantity INT(11) NOT NULL DEFAULT 1 AFTER item_id";
if ($conn->query($sql) === TRUE) {
    echo "✓ Column 'quantity' added successfully.<br>";
} else {
    if (strpos($conn->error, 'Duplicate column') !== false) {
        echo "✓ Column 'quantity' already exists.<br>";
    } else {
        echo "✗ Error adding 'quantity' column: " . $conn->error . "<br>";
    }
}

// 2. Update status enum to include borrowed/returned states
$sql = "ALTER TABLE walkin_bookings MODIFY COLUMN status ENUM('Walk-in', 'Borrowed', 'Returned', 'Lost', 'Damaged', 'Completed', 'Canceled', 'Deleted') DEFAULT 'Walk-in'";
if ($conn->query($sql) === TRUE) {
    echo "✓ Status enum updated successfully.<br>";
} else {
    echo "✗ Error updating status enum: " . $conn->error . "<br>";
}

// 3. Add equipment_status column for tracking borrowed items
$sql = "ALTER TABLE walkin_bookings ADD COLUMN IF NOT EXISTS equipment_status ENUM('Borrowed', 'Returned', 'Lost', 'Damaged') DEFAULT NULL AFTER status";
if ($conn->query($sql) === TRUE) {
    echo "✓ Column 'equipment_status' added successfully.<br>";
} else {
    if (strpos($conn->error, 'Duplicate column') !== false) {
        echo "✓ Column 'equipment_status' already exists.<br>";
    } else {
        echo "✗ Error adding 'equipment_status' column: " . $conn->error . "<br>";
    }
}

// 4. Set default quantity to 1 for existing records
$sql = "UPDATE walkin_bookings SET quantity = 1 WHERE quantity = 0 OR quantity IS NULL";
if ($conn->query($sql) === TRUE) {
    echo "✓ Default quantity set for existing records (affected rows: " . $conn->affected_rows . ").<br>";
} else {
    echo "✗ Error setting default quantity: " . $conn->error . "<br>";
}

// 5. Set equipment_status to 'Borrowed' for active Walk-in bookings
$sql = "UPDATE walkin_bookings SET equipment_status = 'Borrowed' WHERE status = 'Walk-in' AND booking_type = 'equipment' AND equipment_status IS NULL";
if ($conn->query($sql) === TRUE) {
    echo "✓ Equipment status set to 'Borrowed' for active walk-in bookings (affected rows: " . $conn->affected_rows . ").<br>";
} else {
    echo "✗ Error setting equipment_status: " . $conn->error . "<br>";
}

echo "<br><h3 style='color: green;'>Schema update completed!</h3>";
echo "<p><a href='../bookings/walk-in_bookings.php'>← Back to Walk-in Bookings</a></p>";

$conn->close();
?>
