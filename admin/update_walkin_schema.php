<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Check admin access
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Update Walk-in Schema | EFMS</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-8">
<div class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg p-8">
    <h1 class="text-3xl font-bold text-green-700 mb-6">Update Walk-in Bookings Schema</h1>
    <p class="text-gray-600 mb-6">This script will update the walkin_bookings table to support returns management.</p>
    
    <div class="space-y-4">
<?php
$errors = [];
$success = [];

// 1. Add quantity column if it doesn't exist
$sql = "SHOW COLUMNS FROM walkin_bookings LIKE 'quantity'";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE walkin_bookings ADD COLUMN quantity INT(11) NOT NULL DEFAULT 1 AFTER item_id";
    if ($conn->query($sql) === TRUE) {
        $success[] = "✓ Column 'quantity' added successfully.";
    } else {
        $errors[] = "✗ Error adding 'quantity' column: " . $conn->error;
    }
} else {
    $success[] = "✓ Column 'quantity' already exists.";
}

// 2. Update status enum to include borrowed/returned states
$sql = "ALTER TABLE walkin_bookings MODIFY COLUMN status ENUM('Walk-in', 'Borrowed', 'Returned', 'Lost', 'Damaged', 'Completed', 'Canceled', 'Deleted') DEFAULT 'Walk-in'";
if ($conn->query($sql) === TRUE) {
    $success[] = "✓ Status enum updated successfully.";
} else {
    $errors[] = "✗ Error updating status enum: " . $conn->error;
}

// 3. Add equipment_status column for tracking borrowed items
$sql = "SHOW COLUMNS FROM walkin_bookings LIKE 'equipment_status'";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE walkin_bookings ADD COLUMN equipment_status ENUM('Borrowed', 'Returned', 'Lost', 'Damaged') DEFAULT NULL AFTER status";
    if ($conn->query($sql) === TRUE) {
        $success[] = "✓ Column 'equipment_status' added successfully.";
    } else {
        $errors[] = "✗ Error adding 'equipment_status' column: " . $conn->error;
    }
} else {
    $success[] = "✓ Column 'equipment_status' already exists.";
}

// 4. Set default quantity to 1 for existing records
$sql = "UPDATE walkin_bookings SET quantity = 1 WHERE quantity = 0 OR quantity IS NULL";
if ($conn->query($sql) === TRUE) {
    $success[] = "✓ Default quantity set for existing records (affected rows: " . $conn->affected_rows . ").";
} else {
    $errors[] = "✗ Error setting default quantity: " . $conn->error;
}

// 5. Set equipment_status to 'Borrowed' for active Walk-in bookings
$sql = "UPDATE walkin_bookings SET equipment_status = 'Borrowed' WHERE status = 'Walk-in' AND booking_type = 'equipment' AND equipment_status IS NULL";
if ($conn->query($sql) === TRUE) {
    $success[] = "✓ Equipment status set to 'Borrowed' for active walk-in bookings (affected rows: " . $conn->affected_rows . ").";
} else {
    $errors[] = "✗ Error setting equipment_status: " . $conn->error;
}

// Display results
foreach ($success as $msg) {
    echo "<div class='p-4 bg-green-50 border border-green-200 rounded-lg text-green-800'>{$msg}</div>";
}

foreach ($errors as $msg) {
    echo "<div class='p-4 bg-red-50 border border-red-200 rounded-lg text-red-800'>{$msg}</div>";
}

$conn->close();
?>
    </div>
    
    <?php if (empty($errors)): ?>
    <div class="mt-8 p-6 bg-green-100 border-2 border-green-500 rounded-xl">
        <h3 class="text-xl font-bold text-green-800 mb-2">✓ Schema Update Completed Successfully!</h3>
        <p class="text-green-700 mb-4">Walk-in bookings can now be managed in the Returns system.</p>
        <div class="flex gap-4">
            <a href="manage_returns.php" class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                Go to Manage Returns
            </a>
            <a href="bookings/walk-in_bookings.php" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                Go to Walk-in Bookings
            </a>
        </div>
    </div>
    <?php else: ?>
    <div class="mt-8 p-6 bg-red-100 border-2 border-red-500 rounded-xl">
        <h3 class="text-xl font-bold text-red-800 mb-2">⚠ Schema Update Completed with Errors</h3>
        <p class="text-red-700">Please review the errors above and try again.</p>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
