<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
date_default_timezone_set('Asia/Manila');

// Redirect if not logged in or not a student
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$bookingId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$type = isset($_GET['type']) ? $_GET['type'] : '';
$username = $_SESSION['username'];

// Get user ID
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$userId = $user['id'];
$stmt->close();

$bookingDetails = null;

if ($type === 'Equipment') {
    $stmt = $conn->prepare("
        SELECT eb.*, e.name as item_name, e.description, e.image, 
               u.fname, u.lname, u.email, u.department
        FROM equipment_bookings eb
        JOIN equipment e ON eb.equipment_id = e.id
        JOIN users u ON eb.user_id = u.id
        WHERE eb.id = ? AND eb.user_id = ?
    ");
    $stmt->bind_param("ii", $bookingId, $userId);
    $stmt->execute();
    $bookingDetails = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} elseif ($type === 'Facility') {
    $stmt = $conn->prepare("
        SELECT fb.*, f.name as item_name, f.description, f.capacity, f.floor, f.image,
               u.fname, u.lname, u.email, u.department
        FROM facility_bookings fb
        JOIN facilities f ON fb.facility_id = f.id
        JOIN users u ON fb.user_id = u.id
        WHERE fb.id = ? AND fb.user_id = ?
    ");
    $stmt->bind_param("ii", $bookingId, $userId);
    $stmt->execute();
    $bookingDetails = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$bookingDetails) {
    header("Location: bookings.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Booking Details | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; }
.detail-card {
    background: white;
    border-radius: 1rem;
    padding: 2rem;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">
    <div class="mb-6">
        <a href="bookings.php" class="text-green-700 hover:text-green-800 flex items-center gap-2">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
            Back to Bookings
        </a>
    </div>

    <h1 class="text-2xl font-bold text-green-700 mb-6"><?= $type ?> Booking Details</h1>

    <div class="detail-card">
        <div class="grid md:grid-cols-2 gap-6">
            <!-- Left Column - Booking Info -->
            <div>
                <h2 class="text-lg font-semibold mb-4 text-gray-800">Booking Information</h2>
                <div class="space-y-3">
                    <div>
                        <label class="text-sm text-gray-600">Booking ID</label>
                        <p class="font-medium">#<?= str_pad($bookingDetails['id'], 6, '0', STR_PAD_LEFT) ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Item Name</label>
                        <p class="font-medium"><?= htmlspecialchars($bookingDetails['item_name']) ?></p>
                    </div>
                    <?php if ($type === 'Equipment'): ?>
                    <div>
                        <label class="text-sm text-gray-600">Quantity</label>
                        <p class="font-medium"><?= $bookingDetails['quantity'] ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if ($type === 'Facility'): ?>
                    <div>
                        <label class="text-sm text-gray-600">Capacity</label>
                        <p class="font-medium"><?= $bookingDetails['capacity'] ?> people</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Floor</label>
                        <p class="font-medium">Floor <?= $bookingDetails['floor'] ?></p>
                    </div>
                    <?php endif; ?>
                    <div>
                        <label class="text-sm text-gray-600">Purpose</label>
                        <p class="font-medium"><?= htmlspecialchars($bookingDetails['purpose']) ?></p>
                    </div>
                    <?php $requesterName = trim(($bookingDetails['fname'] ?? '') . ' ' . ($bookingDetails['lname'] ?? '')); ?>
                    <div>
                        <label class="text-sm text-gray-600">Requested By</label>
                        <p class="font-medium"><?= $requesterName !== '' ? htmlspecialchars($requesterName) : '—'; ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Email</label>
                        <p class="font-medium"><?= !empty($bookingDetails['email']) ? htmlspecialchars($bookingDetails['email']) : '—'; ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Department</label>
                        <p class="font-medium"><?= !empty($bookingDetails['department']) ? htmlspecialchars($bookingDetails['department']) : '—'; ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Status</label>
                        <?php
                        $rawStatus = trim((string)$bookingDetails['status']);
                        $displayStatus = 'Booking - ' . $rawStatus;
                        if (strcasecmp($rawStatus, 'Approved') === 0) {
                            $displayStatus = 'Booking - Booked';
                        }
                        $statusClass = 'bg-gray-200 text-gray-700';
                        if (in_array(strtolower($rawStatus), ['approved','ongoing','pending','booked'], true)) {
                            $statusClass = 'bg-orange-100 text-orange-700';
                        } elseif (strcasecmp($rawStatus, 'Rejected') === 0) {
                            $statusClass = 'bg-red-100 text-red-700';
                        }
                        ?>
                        <span class="inline-block px-3 py-1 rounded-full text-sm font-medium <?= $statusClass ?>">
                            <?= htmlspecialchars($displayStatus) ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Right Column - Date/Time Info -->
            <div>
                <h2 class="text-lg font-semibold mb-4 text-gray-800">Schedule Details</h2>
                <div class="space-y-3">
                    <div>
                        <label class="text-sm text-gray-600">Request Date</label>
                        <p class="font-medium"><?= date('M d, Y h:i A', strtotime($bookingDetails['created_at'])) ?></p>
                    </div>
                    <?php if ($type === 'Equipment'): ?>
                    <div>
                        <label class="text-sm text-gray-600">Booking Period</label>
                        <p class="font-medium">
                            <?= date('M d, Y', strtotime($bookingDetails['from_date'])) ?> - 
                            <?= date('M d, Y', strtotime($bookingDetails['to_date'])) ?>
                        </p>
                    </div>
                    <?php else: ?>
                    <div>
                        <label class="text-sm text-gray-600">Booking Date</label>
                        <p class="font-medium"><?= date('M d, Y', strtotime($bookingDetails['booking_date'])) ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Time Slot</label>
                        <p class="font-medium">
                            <?= date('h:i A', strtotime($bookingDetails['start_time'])) ?> - 
                            <?= date('h:i A', strtotime($bookingDetails['end_time'])) ?>
                        </p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($bookingDetails['approved_at'])): ?>
                    <div>
                        <label class="text-sm text-gray-600">Approved At</label>
                        <p class="font-medium"><?= date('M d, Y h:i A', strtotime($bookingDetails['approved_at'])) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if ($type === 'Equipment' && !empty($bookingDetails['returned_at'])): ?>
                    <div>
                        <label class="text-sm text-gray-600">Returned At</label>
                        <p class="font-medium"><?= date('M d, Y h:i A', strtotime($bookingDetails['returned_at'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Item Image -->
        <?php if (!empty($bookingDetails['image'])): ?>
        <div class="mt-6 pt-6 border-t">
            <h2 class="text-lg font-semibold mb-4 text-gray-800">Item Image</h2>
            <img src="../admin/uploads/<?= htmlspecialchars($bookingDetails['image']) ?>" 
                 alt="<?= htmlspecialchars($bookingDetails['item_name']) ?>"
                 class="w-full max-w-md rounded-lg shadow-md">
        </div>
        <?php endif; ?>

        <!-- Actions -->
        <div class="mt-6 pt-6 border-t flex gap-3">
            <?php if ($bookingDetails['status'] === 'Pending'): ?>
            <a href="functions/cancel_booking.php?id=<?= $bookingId ?>&type=<?= $type ?>" 
               onclick="return confirm('Are you sure you want to cancel this booking?')"
               class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                Cancel Booking
            </a>
            <?php endif; ?>
            <button onclick="window.print()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                Print Details
            </button>
        </div>
        
        <!-- Available Time Slots -->
        <div class="mt-6 pt-6 border-t">
            <h2 class="text-lg font-semibold mb-4 text-gray-800">Available Time Slots</h2>
            <div class="flex items-center gap-3 mb-4">
                <label for="slotDatePicker" class="text-sm text-gray-600">Select Date</label>
                <input type="date" id="slotDatePicker" class="px-3 py-2 border rounded-md" />
            </div>
            <div id="timeSlotGrid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2"></div>
            <p id="slotEmptyState" class="text-sm text-gray-500 mt-2 hidden">No bookings found for this date. All slots are available.</p>
        </div>

        <script>
        (function(){
            const grid = document.getElementById('timeSlotGrid');
            const picker = document.getElementById('slotDatePicker');
            const emptyState = document.getElementById('slotEmptyState');

            // Determine item type and id from server-side data
            const itemType = '<?= strtolower($type) === 'facility' ? 'facility' : 'equipment' ?>';
            const itemId = <?php if ($type === 'Facility') { echo (int)$bookingDetails['facility_id']; } else { echo (int)$bookingDetails['equipment_id']; } ?>;

            // Default date: facility uses booking_date; equipment uses from_date
            const defaultDate = '<?= $type === 'Facility' ? date('Y-m-d', strtotime($bookingDetails['booking_date'])) : date('Y-m-d', strtotime($bookingDetails['from_date'])) ?>';
            if (picker) picker.value = defaultDate;

            const isAdmin = <?= (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'true' : 'false' ?>;
            const timeSlots = isAdmin ? [
                '12:00 AM','12:30 AM','1:00 AM','1:30 AM','2:00 AM','2:30 AM','3:00 AM','3:30 AM','4:00 AM','4:30 AM','5:00 AM','5:30 AM',
                '6:00 AM','6:30 AM','7:00 AM','7:30 AM','8:00 AM','8:30 AM','9:00 AM','9:30 AM','10:00 AM','10:30 AM','11:00 AM','11:30 AM',
                '12:00 PM','12:30 PM','1:00 PM','1:30 PM','2:00 PM','2:30 PM','3:00 PM','3:30 PM','4:00 PM','4:30 PM','5:00 PM','5:30 PM',
                '6:00 PM','6:30 PM','7:00 PM','7:30 PM','8:00 PM','8:30 PM','9:00 PM','9:30 PM','10:00 PM','10:30 PM','11:00 PM','11:30 PM'
            ] : [
                '7:30 AM','8:00 AM','8:30 AM','9:00 AM','9:30 AM','10:00 AM','10:30 AM','11:00 AM','11:30 AM',
                '12:00 PM','12:30 PM','1:00 PM','1:30 PM','2:00 PM','2:30 PM','3:00 PM','3:30 PM','4:00 PM','4:30 PM','5:00 PM','5:30 PM'
            ];

            async function fetchBookedSlotsForDate(date, itemId, itemType){
                const url = `../admin/functions/get_booked_slots.php?date=${encodeURIComponent(date)}&item_id=${encodeURIComponent(itemId)}&type=${encodeURIComponent(itemType)}`;
                const res = await fetch(url, { credentials: 'same-origin' });
                if (!res.ok) throw new Error('Failed to fetch slots');
                return await res.json();
            }

            async function renderSlots(){
                if (!grid) return;
                grid.innerHTML = '';
                if (emptyState) emptyState.classList.add('hidden');
                const date = picker?.value || defaultDate;
                try {
                    const data = await fetchBookedSlotsForDate(date, itemId, itemType);
                    const bookedSlots = Array.isArray(data.booked_slots) ? data.booked_slots : (Array.isArray(data) ? data : []);
                    const hasOngoingEvent = Array.isArray(data.events) ? data.events.some(e => e.event_state === 'Ongoing') : false;
                    if (bookedSlots.length === 0 && emptyState) emptyState.classList.remove('hidden');
                    timeSlots.forEach((time)=>{
                        const slotDiv = document.createElement('div');
                        const isBooked = bookedSlots.includes(time);
                        if (isBooked) {
                            slotDiv.className = 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-red-200 text-red-700 cursor-not-allowed';
                            slotDiv.textContent = time + ' (Booked)';
                        } else if (hasOngoingEvent) {
                            slotDiv.className = 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-orange-100 text-orange-700 cursor-not-allowed';
                            slotDiv.textContent = time + ' (Event Ongoing)';
                        } else {
                            slotDiv.className = 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-green-100 text-green-700 border border-green-200';
                            slotDiv.textContent = time + ' (Available)';
                        }
                        grid.appendChild(slotDiv);
                    });
                } catch (e) {
                    // Fallback: show all as available
                    timeSlots.forEach((time)=>{
                        const slotDiv = document.createElement('div');
                        slotDiv.className = 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-green-100 text-green-700 border border-green-200';
                        slotDiv.textContent = time + ' (Available)';
                        grid.appendChild(slotDiv);
                    });
                }
            }

            if (picker) picker.addEventListener('change', renderSlots);
            renderSlots();
        })();
        </script>
    </div>
</main>

</body>
</html>
