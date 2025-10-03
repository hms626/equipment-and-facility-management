<?php
require_once __DIR__ . '/../../includes/db_connect.php';

// Add user_id column to walkin_bookings table
$sql = "ALTER TABLE walkin_bookings ADD COLUMN user_id INT(11) NULL AFTER role";
if ($conn->query($sql) === TRUE) {
    echo "Column user_id added successfully to walkin_bookings table.<br>";
} else {
    echo "Error adding user_id column: " . $conn->error . "<br>";
}

// Add foreign key constraint
$sql = "ALTER TABLE walkin_bookings ADD CONSTRAINT fk_walkin_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL";
if ($conn->query($sql) === TRUE) {
    echo "Foreign key constraint added successfully.<br>";
} else {
    echo "Error adding foreign key: " . $conn->error . "<br>";
}

echo "Schema update completed.";
$conn->close();
?>
