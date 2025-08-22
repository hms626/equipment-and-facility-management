<?php
session_start();
require '../../db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id'], $_GET['type'])) {
    die("Invalid request.");
}

$id = intval($_GET['id']);
$type = $_GET['type'];

if ($type === 'Equipment') {
    $sql = "
        SELECT b.id, b.equipment_id, e.name AS equipment_name, 
               b.user_id,
               CONCAT(
                   u.fname, ' ',
                   IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname, 1), '. '), ''),
                   u.lname
               ) AS fullname,
               u.role, 
               b.booking_date, b.return_time, b.start_time, b.end_time, 
               b.from_date, b.to_date, b.quantity, b.purpose, 
               b.status, b.created_at, b.updated_at
        FROM equipment_bookings b
        JOIN users u ON b.user_id = u.id
        JOIN equipment e ON b.equipment_id = e.id
        WHERE b.id = ?
        LIMIT 1
    ";
} else {
    $sql = "
        SELECT b.id, b.facility_id, f.name AS facility_name,
               b.user_id,
               CONCAT(
                   u.fname, ' ',
                   IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname, 1), '. '), ''),
                   u.lname
               ) AS fullname,
               u.role,
               b.booking_date, b.end_date, 
               b.status, b.created_at
        FROM facility_bookings b
        JOIN users u ON b.user_id = u.id
        JOIN facilities f ON b.facility_id = f.id
        WHERE b.id = ?
        LIMIT 1
    ";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();
$stmt->close();

if (!$booking) {
    die("Booking not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Booking Details</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-100 p-6">

<div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-lg p-8">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-green-700 flex items-center gap-2">
            <i data-lucide="file-text" class="w-6 h-6"></i>
            Booking Details
        </h1>
        <div class="flex gap-2">
            <a href="../booking.php" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 flex items-center gap-2">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Back
            </a>
        </div>
    </div>

    <!-- Requester Info -->
    <div class="mb-6">
        <h2 class="text-lg font-semibold text-gray-700 mb-3 flex items-center gap-2">
            <i data-lucide="user" class="w-5 h-5 text-green-600"></i> Requester Information
        </h2>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600">Requested By</label>
                <input type="text" value="<?= htmlspecialchars($booking['fullname']) ?> (<?= ucfirst($booking['role']) ?>)" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600">Booking ID</label>
                <input type="text" value="<?= $booking['id'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
            </div>
        </div>
    </div>

    <!-- Booking Info -->
    <div>
        <h2 class="text-lg font-semibold text-gray-700 mb-3 flex items-center gap-2">
            <i data-lucide="calendar" class="w-5 h-5 text-green-600"></i> Booking Information
        </h2>
        <div class="grid grid-cols-2 gap-4">

            <?php if ($type === 'Equipment'): ?>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Equipment</label>
                    <input type="text" value="<?= htmlspecialchars($booking['equipment_name']) ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Quantity</label>
                    <input type="text" value="<?= $booking['quantity'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Purpose</label>
                    <input type="text" value="<?= htmlspecialchars($booking['purpose']) ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Booking Date</label>
                    <input type="text" value="<?= $booking['booking_date'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">From Date</label>
                    <input type="text" value="<?= $booking['from_date'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">To Date</label>
                    <input type="text" value="<?= $booking['to_date'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Start Time</label>
                    <input type="text" value="<?= $booking['start_time'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">End Time</label>
                    <input type="text" value="<?= $booking['end_time'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Return Time</label>
                    <input type="text" value="<?= $booking['return_time'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Status</label>
                    <input type="text" value="<?= ucfirst($booking['status']) ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Created At</label>
                    <input type="text" value="<?= $booking['created_at'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Updated At</label>
                    <input type="text" value="<?= $booking['updated_at'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>

            <?php else: ?>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Facility</label>
                    <input type="text" value="<?= htmlspecialchars($booking['facility_name']) ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Booking Date</label>
                    <input type="text" value="<?= $booking['booking_date'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">End Date</label>
                    <input type="text" value="<?= $booking['end_date'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Status</label>
                    <input type="text" value="<?= ucfirst($booking['status']) ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600">Created At</label>
                    <input type="text" value="<?= $booking['created_at'] ?>" readonly class="w-full mt-1 p-2 border rounded-lg bg-gray-50">
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
lucide.createIcons();
</script>
</body>
</html>
