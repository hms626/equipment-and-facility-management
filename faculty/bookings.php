<?php
session_start();
require '../db_connect.php';

// Redirect if not logged in or not a faculty
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login.php");
    exit();
}

include 'sidebar.php'; 

$username = $_SESSION['username'];

// Pagination settings
$limit = 10; // 10 bookings per page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Count total bookings for this user
$countSql = "
    SELECT COUNT(*) as total FROM (
        SELECT b.booking_date
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        JOIN users u ON b.user_id = u.id
        WHERE u.username = ?
        UNION ALL
        SELECT b.booking_date
        FROM facility_bookings b
        JOIN facilities f ON b.facility_id = f.id
        JOIN users u ON b.user_id = u.id
        WHERE u.username = ?
    ) AS all_bookings
";

$countStmt = $conn->prepare($countSql);
if (!$countStmt) {
    die("Count prepare failed: " . $conn->error);
}
$countStmt->bind_param("ss", $username, $username);
$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();
$totalBookings = $countResult['total'];
$totalPages = ceil($totalBookings / $limit);
$countStmt->close();

// Fetch bookings with pagination (columns aligned in both SELECTs)
$sql = "
    SELECT * FROM (
        SELECT 
            'Equipment' AS booking_type, 
            e.name AS item_name, 
            b.booking_date,
            b.from_date,
            b.status,
            b.purpose,
            b.quantity,
            b.cancellation_reason
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        JOIN users u ON b.user_id = u.id
        WHERE u.username = ?
        
        UNION ALL
        
        SELECT 
            'Facility' AS booking_type, 
            f.name AS item_name, 
            b.booking_date,
            b.from_date,
            b.status,
            b.purpose,
            NULL AS quantity,
            b.cancellation_reason
        FROM facility_bookings b
        JOIN facilities f ON b.facility_id = f.id
        JOIN users u ON b.user_id = u.id
        WHERE u.username = ?
    ) AS all_bookings
    ORDER BY booking_date DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Fetch prepare failed: " . $conn->error);
}
$stmt->bind_param("ssii", $username, $username, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

$bookingsData = [];
while ($row = $result->fetch_assoc()) {
    $bookingsData[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your Bookings | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style> 
body { 
    font-family: 'Poppins', sans-serif; 
    margin: 0; 
    padding: 0; 
    height: auto !important; 
} 
html { 
    height: auto !important; 
}
/* FORCE the left margin to be much smaller */
@media (min-width: 768px) {
    .md\:ml-64 {
        margin-left: 180px !important;
    }
}
main.md\:ml-64 {
    margin-left: 180px !important;
}
/* Additional overrides */
main {
    max-width: none !important;
    padding-right: 1rem !important;
}
</style>
</head>
<body class="bg-gray-50 flex">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 p-5 md:ml-64 transition-all">

  <!-- Mobile Top Bar -->
  <div class="flex items-center justify-between p-4 bg-white shadow md:hidden sticky top-0 z-30">
    <button onclick="toggleSidebar()" class="text-green-700 focus:outline-none">
      <i data-lucide="menu" class="w-6 h-6"></i>
    </button>
    <span class="font-semibold text-lg text-green-700">Menu</span>
  </div>

  <div class="bg-white rounded-xl shadow p-5 overflow-x-auto w-full max-w-none">
    <div class="w-full">
      <table class="w-full table-auto border-collapse">
        <thead>
          <tr class="bg-green-100 text-left">
            <th class="p-3">#</th>
            <th class="p-3">Booking Type</th>
            <th class="p-3">Item / Facility</th>
            <th class="p-3">Booked Date</th>
            <th class="p-3">Purpose</th>
            <th class="p-3">Status / Action</th>
          </tr>
        </thead>
<tbody>
  <?php $count = $offset + 1; foreach($bookingsData as $row): 
      $status = $row['status'];
      $statusClass = 'bg-gray-200 text-gray-700';

      if($status == 'Approved') $statusClass = 'bg-green-100 text-green-700';
      if($status == 'Pending')  $statusClass = 'bg-yellow-100 text-yellow-700';
      if($status == 'Rejected') $statusClass = 'bg-red-100 text-red-700';
      if($status == 'Cancelled') $statusClass = 'bg-red-200 text-red-800';
  ?>
  <tr class="border-b hover:bg-gray-50">
    <td class="p-3"><?= $count++ ?></td>
    
    <!-- Booking Type -->
    <td class="p-3"><?= htmlspecialchars($row['booking_type']) ?></td>
    
    <!-- Item / Facility -->
    <td class="p-3"><?= htmlspecialchars($row['item_name']) ?></td>
    
    <!-- Booking Date -->
    <td class="p-3"><?= date("F j, Y", strtotime($row['from_date'])) ?></td>
    
    <!-- Purpose -->
    <td class="p-3"><?= htmlspecialchars($row['purpose']) ?></td>
    
    <!-- Status + Cancel button + Reason -->
    <td class="p-3">
      <span class="px-3 py-1 rounded-full font-medium <?= $statusClass ?>">
        <?= $status ?>
      </span>

      <?php if($status === 'Pending'): ?>
          <!-- Show cancel button if still pending -->
          <button 
              class="cancelBookingBtn ml-2 px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
              data-type="<?= htmlspecialchars($row['booking_type']) ?>"
              data-date="<?= $row['from_date'] ?>"
          >Cancel</button>
      <?php endif; ?>

      <?php if($status === 'Cancelled' && !empty($row['cancellation_reason'])): ?>
          <!-- Show cancellation reason -->
          <div class="text-sm text-gray-500 mt-1">
            Reason: <?= htmlspecialchars($row['cancellation_reason']) ?>
          </div>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>

  <?php if(count($bookingsData) === 0): ?>
  <tr>
    <td colspan="6" class="text-center p-4 text-gray-500">No bookings found.</td>
  </tr>
  <?php endif; ?>
</tbody>

      </table>
    </div>

    <!-- Pagination -->
    <div class="flex justify-between mt-4 items-center">
      <a href="?page=<?= max($page-1,1) ?>" class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 <?= $page==1?'opacity-50 pointer-events-none':'' ?>">Previous</a>
      <span class="px-4 py-2 text-gray-700"><?= "Page $page of $totalPages" ?></span>
      <a href="?page=<?= min($page+1,$totalPages) ?>" class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 <?= $page==$totalPages?'opacity-50 pointer-events-none':'' ?>">Next</a>
    </div>
  </div>

</main>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>

<script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.querySelectorAll('.cancelBookingBtn').forEach(btn => {
    btn.addEventListener('click', async function() {
        const bookingType = this.dataset.type;
        const bookingDate = this.dataset.date;

        const { value: reason } = await Swal.fire({
            title: 'Cancel Booking',
            input: 'text',
            inputLabel: 'Reason for cancellation',
            inputPlaceholder: 'Enter your reason here...',
            showCancelButton: true,
            inputValidator: (value) => {
                if (!value) return 'You need to provide a reason!';
            }
        });

        if(reason){
            try{
                const formData = new FormData();
                formData.append('booking_type', bookingType);
                formData.append('from_date', bookingDate);
                formData.append('reason', reason);

                const res = await fetch('functions/cancel_booking.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await res.json();
                if(data.success){
                    Swal.fire('Cancelled!', data.message, 'success').then(()=> location.reload());
                } else {
                    Swal.fire('Error', data.message || 'Failed to cancel booking', 'error');
                }
            } catch(err){
                Swal.fire('Error', err.message, 'error');
            }
        }
    });
});
</script>

</body>
</html>