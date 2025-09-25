<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id'], $_GET['type'])) {
    die("Invalid request.");
}

$id   = intval($_GET['id']);
$type = $_GET['type'];

if (strtolower($type) === 'equipment') {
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
               b.from_date, b.to_date, b.quantity, b.purpose, b.note,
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
               b.booking_date, b.end_date, b.purpose, b.note,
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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Booking Details</title>
<link rel="icon" type="image/png" href="../../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-100 p-4 md:p-6">

<div class="max-w-5xl mx-auto space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-green-700 flex items-center gap-3">
            <i data-lucide="file-text" class="w-6 h-6 sm:w-7 sm:h-7"></i>
            Booking Details
        </h1>
        <a href="javascript:history.back()" 
        class="px-4 sm:px-5 py-2 bg-gray-600 text-white rounded-lg shadow hover:bg-gray-700 flex items-center gap-2 transition">
            <i data-lucide="arrow-left" class="w-4 h-4 sm:w-5 sm:h-5"></i> Back
        </a>
    </div>

    <!-- Requester Information Card -->
    <div class="bg-white rounded-2xl shadow-md p-4 sm:p-6 border border-gray-100">
        <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-4 flex items-center gap-2">
            <i data-lucide="user" class="w-5 h-5 sm:w-6 sm:h-6 text-green-600"></i> Requester Information
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-500">Requested By</label>
                <input type="text" value="<?= htmlspecialchars($booking['fullname']) ?> (<?= ucfirst($booking['role']) ?>)" readonly class="w-full mt-1 p-2 sm:p-3 border rounded-lg bg-gray-50 text-gray-800 font-medium">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-500">Booking ID</label>
                <input type="text" value="<?= $booking['id'] ?>" readonly class="w-full mt-1 p-2 sm:p-3 border rounded-lg bg-gray-50 text-gray-800 font-medium">
            </div>
        </div>
    </div>

    <!-- Booking Information Card -->
    <div class="bg-white shadow-lg rounded-2xl p-4 sm:p-6 border border-gray-100 overflow-x-auto">
        <h2 class="text-lg sm:text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
            <i data-lucide="calendar" class="w-5 h-5 sm:w-7 sm:h-7 text-green-600"></i> Booking Information
        </h2>

        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4 text-sm sm:text-base min-w-[300px]">

            <?php if (strtolower($type) === 'equipment'): ?>
                <div>
                    <dt class="font-semibold text-gray-600">Equipment</dt>
                    <dd class="mt-1 text-gray-800"><?= htmlspecialchars($booking['equipment_name']) ?></dd>
                </div>
                <?php if (!empty($booking['quantity'])): ?>
                <div>
                    <dt class="font-semibold text-gray-600">Quantity</dt>
                    <dd class="mt-1 text-gray-800"><?= $booking['quantity'] ?></dd>
                </div>
                <?php endif; ?>
                <?php if (!empty($booking['purpose'])): ?>
                <div class="md:col-span-2">
                    <dt class="font-semibold text-gray-600">Purpose</dt>
                    <dd class="mt-1 text-blue-700 font-medium"><?= htmlspecialchars($booking['purpose']) ?></dd>
                </div>
                <?php endif; ?>
                <?php if ($booking['booking_date'] !== '0000-00-00'): ?>
                <div>
                    <dt class="font-semibold text-gray-600">Booking Date</dt>
                    <dd class="mt-1 text-gray-800"><?= date("F j, Y", strtotime($booking['booking_date'])) ?></dd>
                </div>
                <?php endif; ?>
                <?php if ($booking['from_date'] !== '0000-00-00'): ?>
                <div>
                    <dt class="font-semibold text-gray-600">From Date</dt>
                    <dd class="mt-1 text-gray-800"><?= date("F j, Y", strtotime($booking['from_date'])) ?></dd>
                </div>
                <?php endif; ?>
                <?php if ($booking['to_date'] !== '0000-00-00'): ?>
                <div>
                    <dt class="font-semibold text-gray-600">To Date</dt>
                    <dd class="mt-1 text-gray-800"><?= date("F j, Y", strtotime($booking['to_date'])) ?></dd>
                </div>
                <?php endif; ?>
                <?php if ($booking['start_time'] !== '00:00:00'): ?>
                <div>
                    <dt class="font-semibold text-gray-600">Start Time</dt>
                    <dd class="mt-1 text-gray-800"><?= date("g:i A", strtotime($booking['start_time'])) ?></dd>
                </div>
                <?php endif; ?>
                <?php if ($booking['end_time'] !== '00:00:00'): ?>
                <div>
                    <dt class="font-semibold text-gray-600">End Time</dt>
                    <dd class="mt-1 text-gray-800"><?= date("g:i A", strtotime($booking['end_time'])) ?></dd>
                </div>
                <?php endif; ?>
                <?php if (!empty($booking['return_time']) && $booking['return_time'] !== '00:00:00'): ?>
                <div>
                    <dt class="font-semibold text-gray-600">Return Time</dt>
                    <dd class="mt-1 text-gray-800"><?= date("g:i A", strtotime($booking['return_time'])) ?></dd>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <?php if (isset($booking['facility_name'])): ?>
                <div>
                    <dt class="font-semibold text-gray-600">Facility</dt>
                    <dd class="mt-1 text-gray-800"><?= htmlspecialchars($booking['facility_name']) ?></dd>
                </div>
                <?php endif; ?>
                <?php if (isset($booking['booking_date']) && $booking['booking_date'] !== '0000-00-00'): ?>
                <div>
                    <dt class="font-semibold text-gray-600">Booking Date</dt>
                    <dd class="mt-1 text-gray-800"><?= date("F j, Y", strtotime($booking['booking_date'])) ?></dd>
                </div>
                <?php endif; ?>
                <?php if (isset($booking['end_date']) && $booking['end_date'] !== '0000-00-00'): ?>
                <div>
                    <dt class="font-semibold text-gray-600">End Date</dt>
                    <dd class="mt-1 text-gray-800"><?= date("F j, Y", strtotime($booking['end_date'])) ?></dd>
                </div>
                <?php endif; ?>
                <?php if (!empty($booking['purpose'])): ?>
                <div class="md:col-span-2">
                    <dt class="font-semibold text-gray-600">Purpose</dt>
                    <dd class="mt-1 text-blue-700 font-medium"><?= htmlspecialchars($booking['purpose']) ?></dd>
                </div>
                <?php endif; ?>
            <?php endif; ?>

            <div>
                <dt class="font-semibold text-gray-600">Status</dt>
                <dd class="mt-1">
                    <span class="px-4 py-1 rounded-full text-sm font-semibold
                        <?php if ($booking['status'] === 'Pending') echo 'bg-yellow-100 text-yellow-800';
                              elseif ($booking['status'] === 'Approved') echo 'bg-green-100 text-green-800';
                              elseif ($booking['status'] === 'Rejected') echo 'bg-red-100 text-red-800';
                              else echo 'bg-gray-100 text-gray-700'; ?>">
                        <?= ucfirst($booking['status']) ?>
                    </span>
                </dd>
            </div>

            <?php if ($booking['status'] === 'Rejected' && !empty($booking['note'])): ?>
            <div class="md:col-span-2">
                <dt class="font-semibold text-gray-600">Rejection Note</dt>
                <dd class="mt-1 text-red-600 font-medium"><?= htmlspecialchars($booking['note']) ?></dd>
            </div>
            <?php endif; ?>

        </dl>
    </div>
</div>

<script>
lucide.createIcons();
</script>
</body>
</html>

