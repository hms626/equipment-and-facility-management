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
    eb.start_time,
    eb.end_time,
    eb.return_date,
    eb.return_time,
    DATE_FORMAT(eb.approved_at, '%h:%i %p') AS approved_time,
    eb.status AS final_status,
    eb.equipment_status,
    eb.quantity,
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
    <!-- Header Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-green-700">Equipment Bookings</h1>
                <p class="text-gray-600 text-sm mt-1">Manage equipment reservations and approvals</p>
            </div>
            <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                Refresh
            </button>
        </div>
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
                    <th class="p-3 text-left">Due</th>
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
                            <td class="p-3">
                                <?php if ($booking['final_status'] === 'Approved'): ?>
                                  <?php 
                                    $dueDate = !empty($booking['to_date']) && $booking['to_date'] !== '0000-00-00' ? $booking['to_date'] : $booking['from_date'];
                                    $dueTime = !empty($booking['end_time']) ? $booking['end_time'] : ($booking['return_time'] ?? null);
                                    $dueTs   = $dueDate ? strtotime($dueDate . ' ' . ($dueTime ?: '23:59:59')) : null;
                                    $isOver  = $dueTs ? ($dueTs < time()) : false;
                                  ?>
                                  <?php if ($dueTs): ?>
                                    <span class="inline-flex items-center gap-1 text-xs px-2 py-1 rounded-full <?= $isOver ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' ?>">
                                      <?= date('M d, Y', strtotime($dueDate)) ?><?= $dueTime ? (', ' . date('g:i A', strtotime($dueTime))) : '' ?>
                                      <?php if ($isOver): ?><span class="ml-1">(Overdue)</span><?php else: ?><span class="ml-1">(On time)</span><?php endif; ?>
                                    </span>
                                  <?php else: ?>
                                    —
                                  <?php endif; ?>
                                <?php else: ?>
                                  —
                                <?php endif; ?>
                            </td>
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
                                        <?php if ($active_tab == 'approved'): ?>
                                          <?php $canReturn = ($booking['equipment_status'] === 'Borrowed' && (int)$booking['quantity'] > 0); ?>
                                          <div class="relative inline-block text-left">
                                            <button class="p-2 rounded text-white <?= $canReturn ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-gray-300 cursor-not-allowed' ?> return-menu-btn" <?= $canReturn ? '' : 'disabled' ?>>
                                              <i data-lucide="undo-2" class="w-4 h-4"></i>
                                            </button>
                                            <?php if ($canReturn): ?>
                                            <div class="hidden absolute right-0 mt-2 w-44 bg-white border border-gray-200 rounded-md shadow-lg z-20 py-1 return-menu">
                                              <button class="w-full text-left px-3 py-2 text-sm hover:bg-gray-100 return-btn" data-id="<?= $booking['id'] ?>" data-qty="<?= (int)$booking['quantity'] ?>" data-status="Returned">Returned</button>
                                              <button class="w-full text-left px-3 py-2 text-sm hover:bg-gray-100 return-btn" data-id="<?= $booking['id'] ?>" data-qty="<?= (int)$booking['quantity'] ?>" data-status="Damaged">Damaged</button>
                                              <button class="w-full text-left px-3 py-2 text-sm hover:bg-gray-100 return-btn" data-id="<?= $booking['id'] ?>" data-qty="<?= (int)$booking['quantity'] ?>" data-status="Lost">Lost</button>
                                            </div>
                                            <?php endif; ?>
                                          </div>
                                        <?php endif; ?>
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

// Return booking
// Toggle return menu
document.querySelectorAll('.return-menu-btn').forEach(btn => {
  btn.addEventListener('click', function(e){
    e.stopPropagation();
    const menu = this.parentElement.querySelector('.return-menu');
    document.querySelectorAll('.return-menu').forEach(m => { if (m!==menu) m.classList.add('hidden'); });
    if (menu) menu.classList.toggle('hidden');
  });
});
document.addEventListener('click', ()=>{
  document.querySelectorAll('.return-menu').forEach(m => m.classList.add('hidden'));
});

// Handle return actions (Returned/Damaged/Lost)
document.querySelectorAll('.return-btn').forEach(btn => {
  btn.addEventListener('click', function(){
    const bookingId = this.getAttribute('data-id');
    const qty = parseInt(this.getAttribute('data-qty')||'0');
    const markStatus = this.getAttribute('data-status') || 'Returned';
    if (!bookingId || qty <= 0) return;

    Swal.fire({
      title: `Mark as ${markStatus}?`,
      text: 'Confirm quantity to apply.',
      icon: 'question',
      input: 'number',
      inputAttributes: { min: 1, max: qty, step: 1 },
      inputValue: qty,
      showCancelButton: true,
      confirmButtonColor: '#16a34a',
      cancelButtonColor: '#6b7280',
      confirmButtonText: 'Confirm',
      preConfirm: (val) => {
        const v = parseInt(val);
        if (!v || v < 1 || v > qty) {
          Swal.showValidationMessage('Enter a valid quantity between 1 and ' + qty);
          return false;
        }
        return v;
      }
    }).then(res => {
      if (!res.isConfirmed) return;
      const returnQty = res.value;
      fetch('../process_return.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ booking_id: bookingId, return_qty: returnQty, mark_status: markStatus })
      })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          Swal.fire('Done', `${markStatus} recorded.`, 'success').then(()=>location.reload());
        } else {
          Swal.fire('Error', data.message || 'Unable to process.', 'error');
        }
      })
      .catch(err => Swal.fire('Error', String(err), 'error'));
    });
  });
});
</script>

</body>
</html>
