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
        SELECT 
            b.id,
            b.equipment_id,
            e.name AS item_name,
            e.description AS item_description,
            e.image AS item_image,
            b.user_id,
            u.fname,
            u.mname,
            u.lname,
            u.email,
            u.department,
            u.grade_level,
            u.role,
            b.booking_date,
            b.return_time,
            b.start_time,
            b.end_time,
            b.from_date,
            b.to_date,
            b.quantity,
            b.purpose,
            b.note,
            b.status,
            b.created_at,
            b.updated_at,
            b.approved_at,
            b.returned_at,
            b.equipment_status
        FROM equipment_bookings b
        JOIN users u ON b.user_id = u.id
        JOIN equipment e ON b.equipment_id = e.id
        WHERE b.id = ?
        LIMIT 1
    ";
} else {
    $sql = "
        SELECT 
            b.id,
            b.facility_id,
            f.name AS item_name,
            f.description AS item_description,
            f.image AS item_image,
            f.capacity,
            f.floor,
            b.user_id,
            u.fname,
            u.mname,
            u.lname,
            u.email,
            u.department,
            u.grade_level,
            u.role,
            b.booking_date,
            b.from_date,
            b.to_date,
            b.start_time,
            b.end_time,
            b.end_date,
            b.purpose,
            b.note,
            b.status,
            b.created_at,
            b.approved_at,
            b.returned_at,
            b.faculty_approved,
            b.rejection_reason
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

$requesterName = trim(($booking['fname'] ?? '') . ' ' . (!empty($booking['mname']) ? $booking['mname'] . ' ' : '') . ($booking['lname'] ?? ''));
$requesterRole = isset($booking['role']) ? ucfirst($booking['role']) : '';
$requesterEmail = $booking['email'] ?? '';
$requesterDepartment = $booking['department'] ?? '';
$requesterGrade = $booking['grade_level'] ?? '';
$bookingIdDisplay = '#' . str_pad($booking['id'], 6, '0', STR_PAD_LEFT);
$itemName = $booking['item_name'] ?? '';
$itemDescription = $booking['item_description'] ?? '';
$itemImage = $booking['item_image'] ?? '';
$isEquipment = strtolower($type) === 'equipment';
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

    <!-- Header Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-green-700">Booking Details</h1>
                <p class="text-gray-600 text-sm mt-1">View comprehensive booking information and status</p>
            </div>
            <a href="javascript:history.back()" 
               class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-md p-5 sm:p-7 border border-gray-100">
        <div class="grid md:grid-cols-2 gap-8">
            <div>
                <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i data-lucide="user" class="w-5 h-5 text-green-600"></i> Booking Information
                </h2>
                <div class="space-y-3">
                    <div>
                        <label class="text-sm text-gray-500">Booking ID</label>
                        <p class="font-semibold text-gray-900"><?= htmlspecialchars($bookingIdDisplay) ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Item Name</label>
                        <p class="font-semibold text-gray-900"><?= htmlspecialchars($itemName) ?></p>
                    </div>
                    <?php if ($isEquipment && !empty($booking['quantity'])): ?>
                    <div>
                        <label class="text-sm text-gray-500">Quantity</label>
                        <p class="font-medium text-gray-800"><?= (int)$booking['quantity'] ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!$isEquipment && !empty($booking['capacity'])): ?>
                    <div>
                        <label class="text-sm text-gray-500">Capacity</label>
                        <p class="font-medium text-gray-800"><?= (int)$booking['capacity'] ?> people</p>
                    </div>
                    <?php endif; ?>
                    <?php if (!$isEquipment && isset($booking['floor']) && $booking['floor'] !== ''): ?>
                    <div>
                        <label class="text-sm text-gray-500">Floor</label>
                        <p class="font-medium text-gray-800">Floor <?= htmlspecialchars($booking['floor']) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if ($isEquipment && !empty($booking['equipment_status'])): ?>
                    <div>
                        <label class="text-sm text-gray-500">Equipment Status</label>
                        <p class="font-medium text-gray-800"><?= htmlspecialchars($booking['equipment_status']) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($booking['purpose'])): ?>
                    <div>
                        <label class="text-sm text-gray-500">Purpose</label>
                        <p class="font-medium text-gray-900"><?= htmlspecialchars($booking['purpose']) ?></p>
                    </div>
                    <?php endif; ?>
                    <div>
                        <label class="text-sm text-gray-500">Status</label>
                        <?php
                            $statusClass = 'bg-gray-100 text-gray-700';
                            if ($booking['status'] === 'Approved') $statusClass = 'bg-green-100 text-green-700';
                            elseif ($booking['status'] === 'Pending') $statusClass = 'bg-yellow-100 text-yellow-700';
                            elseif ($booking['status'] === 'Rejected') $statusClass = 'bg-red-100 text-red-700';
                        ?>
                        <span class="inline-flex px-3 py-1 rounded-full text-sm font-semibold <?= $statusClass ?>">
                            <?= htmlspecialchars(ucfirst($booking['status'])) ?>
                        </span>
                    </div>
                    <?php if ($booking['status'] === 'Rejected' && !empty($booking['note'])): ?>
                    <div>
                        <label class="text-sm text-gray-500">Rejection Note</label>
                        <p class="font-medium text-red-600"><?= htmlspecialchars($booking['note']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i data-lucide="clock" class="w-5 h-5 text-green-600"></i> Schedule Details
                </h2>
                <div class="space-y-3">
                    <?php if (!empty($booking['created_at'])): ?>
                    <div>
                        <label class="text-sm text-gray-500">Request Date</label>
                        <p class="font-medium text-gray-800"><?= date('F j, Y g:i A', strtotime($booking['created_at'])) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if ($isEquipment && !empty($booking['from_date']) && $booking['from_date'] !== '0000-00-00'): ?>
                    <div>
                        <label class="text-sm text-gray-500">Booking Period</label>
                        <p class="font-medium text-gray-800">
                            <?= date('F j, Y', strtotime($booking['from_date'])) ?>
                            <?php if (!empty($booking['to_date']) && $booking['to_date'] !== '0000-00-00' && $booking['to_date'] !== $booking['from_date']): ?>
                                &ndash; <?= date('F j, Y', strtotime($booking['to_date'])) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php endif; ?>
                    <?php if (!$isEquipment && !empty($booking['booking_date']) && $booking['booking_date'] !== '0000-00-00'): ?>
                    <div>
                        <label class="text-sm text-gray-500">Booking Date</label>
                        <p class="font-medium text-gray-800"><?= date('F j, Y', strtotime($booking['booking_date'])) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!$isEquipment && !empty($booking['to_date']) && $booking['to_date'] !== '0000-00-00' && $booking['to_date'] !== $booking['from_date']): ?>
                    <div>
                        <label class="text-sm text-gray-500">End Date</label>
                        <p class="font-medium text-gray-800"><?= date('F j, Y', strtotime($booking['to_date'])) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($booking['start_time']) && $booking['start_time'] !== '00:00:00'): ?>
                    <div>
                        <label class="text-sm text-gray-500">Time Slot</label>
                        <p class="font-medium text-gray-800">
                            <?= date('g:i A', strtotime($booking['start_time'])) ?>
                            <?php if (!empty($booking['end_time']) && $booking['end_time'] !== '00:00:00'): ?>
                                &ndash; <?= date('g:i A', strtotime($booking['end_time'])) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($booking['return_time']) && $booking['return_time'] !== '00:00:00'): ?>
                    <div>
                        <label class="text-sm text-gray-500">Return Time</label>
                        <p class="font-medium text-gray-800"><?= date('g:i A', strtotime($booking['return_time'])) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($booking['approved_at']) && $booking['approved_at'] !== '0000-00-00 00:00:00'): ?>
                    <div>
                        <label class="text-sm text-gray-500">Approved At</label>
                        <p class="font-medium text-gray-800"><?= date('F j, Y g:i A', strtotime($booking['approved_at'])) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($booking['returned_at']) && $booking['returned_at'] !== '0000-00-00 00:00:00'): ?>
                    <div>
                        <label class="text-sm text-gray-500">Returned At</label>
                        <p class="font-medium text-gray-800"><?= date('F j, Y g:i A', strtotime($booking['returned_at'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="mt-8 grid md:grid-cols-2 gap-8">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 mb-3">Requester Details</h3>
                <div class="space-y-2 text-sm sm:text-base">
                    <div>
                        <span class="text-gray-500">Requested By:</span>
                        <p class="font-medium text-gray-900"><?= htmlspecialchars($requesterName !== '' ? $requesterName : 'N/A') ?><?= $requesterRole ? ' (' . htmlspecialchars($requesterRole) . ')' : '' ?></p>
                    </div>
                    <div>
                        <span class="text-gray-500">Email:</span>
                        <p class="font-medium text-gray-900"><?= $requesterEmail ? htmlspecialchars($requesterEmail) : 'N/A' ?></p>
                    </div>
                    <div>
                        <span class="text-gray-500">Department:</span>
                        <p class="font-medium text-gray-900"><?= $requesterDepartment ? htmlspecialchars($requesterDepartment) : 'N/A' ?></p>
                    </div>
                    <?php if ($requesterGrade): ?>
                    <div>
                        <span class="text-gray-500">Grade Level:</span>
                        <p class="font-medium text-gray-900"><?= htmlspecialchars($requesterGrade) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!empty($itemDescription)): ?>
            <div>
                <h3 class="text-lg font-semibold text-gray-800 mb-3">Item Description</h3>
                <p class="text-gray-700 leading-relaxed text-sm sm:text-base"><?= nl2br(htmlspecialchars($itemDescription)) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($itemImage)): ?>
    <div class="bg-white rounded-2xl shadow-md p-5 sm:p-7 border border-gray-100">
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Item Image</h2>
        <img src="../uploads/<?= htmlspecialchars($itemImage) ?>" alt="<?= htmlspecialchars($itemName) ?>" class="w-full max-w-xl rounded-xl shadow-md">
    </div>
    <?php endif; ?>
</div>

<script>
lucide.createIcons();
</script>
</body>
</html>

