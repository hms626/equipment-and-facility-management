<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
date_default_timezone_set('Asia/Manila');

// Redirect if not logged in or not admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit();
}

$username = $_SESSION['username'];

// Get active tab from URL parameter or default to 'pending'
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';

// Fetch equipment bookings based on active tab
$status_filter = '';
switch ($active_tab) {
    case 'approved':
        $status_filter = "WHERE eb.status = 'Approved'";
        break;
    case 'rejected':
        $status_filter = "WHERE eb.status = 'Rejected'";
        break;
    case 'history':
        $status_filter = "WHERE eb.status IN ('Ended', 'Expired', 'Auto-Rejected')";
        break;
    default: // pending
        $status_filter = "WHERE eb.status = 'Pending'";
        break;
}

// Fetch equipment bookings with user details
$sql = "SELECT 
    eb.id,
    u.username AS requester,
    CONCAT(u.fname, ' ', u.lname) AS fullname,
    u.role,
    'Equipment' AS type,
    e.name AS item,
    e.equipment_type,
    eb.purpose,
    eb.created_at AS request_date,
    eb.from_date AS scheduled_date,
    DATE_FORMAT(eb.to_date, '%h:%i %p') AS time_returned,
    DATE_FORMAT(eb.approved_at, '%h:%i %p') AS approved_time,
    eb.status AS final_status,
    eb.from_date,
    eb.to_date,
    eb.faculty_id,
    eb.faculty_approved,
    CONCAT(f.fname, ' ', f.lname) AS faculty_name
FROM equipment_bookings eb
JOIN users u ON eb.user_id = u.id
JOIN equipment e ON eb.equipment_id = e.id
LEFT JOIN users f ON eb.faculty_id = f.id
$status_filter
ORDER BY eb.created_at DESC";

$result = $conn->query($sql);
if (!$result) {
    die("Query failed: " . $conn->error);
}

$bookings = [];
while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EFMS | Equipment Bookings</title>
    <link rel="icon" type="image/png" href="../../assets/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        .tab-active { 
            background-color: #16a34a; 
            color: white; 
            border-radius: 0.5rem;
        }
        .tab-inactive { 
            background-color: #e5e7eb; 
            color: #6b7280; 
            border-radius: 0.5rem;
        }
    </style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include '../sidebar.php'; ?>

<main class="flex-1 p-6">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-3xl font-bold text-green-700">Equipment Bookings</h1>
    </div>
    
    <!-- Tabs -->
    <div class="flex space-x-3 mb-6">
        <a href="?tab=pending" class="px-4 py-2 rounded-lg text-sm font-semibold transition <?= $active_tab == 'pending' ? 'tab-active' : 'tab-inactive' ?>">
            Pending
        </a>
        <a href="?tab=approved" class="px-4 py-2 rounded-lg text-sm font-semibold transition <?= $active_tab == 'approved' ? 'tab-active' : 'tab-inactive' ?>">
            Approved
        </a>
        <a href="?tab=rejected" class="px-4 py-2 rounded-lg text-sm font-semibold transition <?= $active_tab == 'rejected' ? 'tab-active' : 'tab-inactive' ?>">
            Rejected
        </a>
        <a href="?tab=history" class="px-4 py-2 rounded-lg text-sm font-semibold transition <?= $active_tab == 'history' ? 'tab-active' : 'tab-inactive' ?>">
            History
        </a>
    </div>
        
    <!-- Bookings Table -->
    <div class="overflow-x-auto bg-white rounded-lg shadow max-h-[600px]">
        <table class="w-full border-collapse">
            <thead class="bg-green-700 text-white sticky top-0">
                <tr>
                    <th class="p-3 text-left">#</th>
                    <th class="p-3 text-left">Requester</th>
                    <th class="p-3 text-left">Role</th>
                    <th class="p-3 text-left">Type</th>
                    <th class="p-3 text-left">Item</th>
                    <th class="p-3 text-left">Purpose</th>
                    <th class="p-3 text-left">Request Date</th>
                    <th class="p-3 text-left">Scheduled Date</th>
                    <th class="p-3 text-left">Time Returned</th>
                    <th class="p-3 text-left">Faculty Approval</th>
                    <th class="p-3 text-left">Approved Time</th>
                    <th class="p-3 text-left">Final Status</th>
                    <th class="p-3 text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($bookings) > 0): ?>
                    <?php foreach ($bookings as $index => $booking): ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-3"><?= $index + 1 ?></td>
                            <td class="p-3">
                                <?= htmlspecialchars($booking['requester']) ?><br>
                                <span class="text-sm text-gray-500"><?= htmlspecialchars($booking['fullname']) ?></span>
                            </td>
                            <td class="p-3"><?= ucfirst(htmlspecialchars($booking['role'])) ?></td>
                            <td class="p-3"><?= htmlspecialchars($booking['type']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($booking['item']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($booking['purpose']) ?></td>
                            <td class="p-3"><?= date('M d, Y', strtotime($booking['request_date'])) ?></td>
                            <td class="p-3"><?= date('M d, Y', strtotime($booking['scheduled_date'])) ?></td>
                            <td class="p-3"><?= $booking['time_returned'] ?? '—' ?></td>
                            <td class="p-3">
                                <?php if ($booking['faculty_id'] !== null): ?>
                                    <?php if ($booking['faculty_approved'] === 'Yes'): ?>
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">✓ Faculty Approved</span>
                                        <br><span class="text-xs text-gray-500">by <?= htmlspecialchars($booking['faculty_name']) ?></span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 bg-amber-100 text-amber-800 rounded-full text-xs">Pending Faculty Approval</span>
                                        <br><span class="text-xs text-gray-500"><?= htmlspecialchars($booking['faculty_name']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded-full text-xs">Not Required</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-3"><?= $booking['approved_time'] ?? '—' ?></td>
                            <td class="p-3">
                                <?php if ($booking['final_status'] == 'Approved'): ?>
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">Approved</span>
                                <?php elseif ($booking['final_status'] == 'Pending'): ?>
                                    <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs">Pending</span>
                                <?php elseif ($booking['final_status'] == 'Rejected'): ?>
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs">Rejected</span>
                                <?php elseif ($booking['final_status'] == 'Ended'): ?>
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs">Ended</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs"><?= htmlspecialchars($booking['final_status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="p-3 text-center">
                                <div class="flex justify-center gap-2">
                                    <a href="view-booking.php?id=<?= $booking['id'] ?>&type=equipment" 
                                       class="p-2 rounded text-white bg-blue-500 hover:bg-blue-600" title="View">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                    <?php if ($booking['final_status'] == 'Pending'): ?>
                                        <?php 
                                        // Check if faculty approval is required and given
                                        $canApprove = true;
                                        $approveTitle = "Approve";
                                        $approveClass = "p-2 rounded text-white bg-green-500 hover:bg-green-600 approve-btn";
                                        
                                        if ($booking['faculty_id'] !== null && $booking['faculty_approved'] !== 'Yes') {
                                            $canApprove = false;
                                            $approveTitle = "Faculty approval required first";
                                            $approveClass = "p-2 rounded text-white bg-gray-300 cursor-not-allowed";
                                        }
                                        ?>
                                        <button class="<?= $approveClass ?>" 
                                                data-id="<?= $booking['id'] ?>" 
                                                title="<?= $approveTitle ?>"
                                                <?= !$canApprove ? 'disabled' : '' ?>>
                                            <i data-lucide="check" class="w-4 h-4"></i>
                                        </button>
                                        <button class="p-2 rounded text-white bg-red-500 hover:bg-red-600 reject-btn" 
                                                data-id="<?= $booking['id'] ?>" title="Reject">
                                            <i data-lucide="x" class="w-4 h-4"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="p-2 rounded text-white bg-gray-300 cursor-not-allowed" title="Approve Disabled" disabled>
                                            <i data-lucide="check" class="w-4 h-4"></i>
                                        </button>
                                        <button class="p-2 rounded text-white bg-gray-300 cursor-not-allowed" title="Reject Disabled" disabled>
                                            <i data-lucide="x" class="w-4 h-4"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="13" class="py-8 text-center text-gray-500">No bookings found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
            </table>
        </div>
    </div>
</main>

<script>
// Initialize Lucide icons
lucide.createIcons();

// Approve booking
document.querySelectorAll('.approve-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        // Check if button is disabled
        if (this.disabled) {
            Swal.fire({
                title: 'Cannot Approve',
                text: 'Faculty approval is required first before admin can approve this booking.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return;
        }
        
        const bookingId = this.getAttribute('data-id');
        Swal.fire({
            title: 'Approve Booking?',
            text: 'Are you sure you want to approve this booking?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, approve it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `../functions/approve_equipment_booking.php?id=${bookingId}`;
            }
        });
    });
});

// Reject booking
document.querySelectorAll('.reject-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const bookingId = this.getAttribute('data-id');
        Swal.fire({
            title: 'Reject Booking?',
            text: 'Are you sure you want to reject this booking?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, reject it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `../functions/reject_equipment_booking.php?id=${bookingId}`;
            }
        });
    });
});
</script>

</body>
</html>
