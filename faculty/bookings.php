<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
date_default_timezone_set('Asia/Manila');

// Redirect if not logged in or not a student
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login.php");
    exit();
}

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

// Fetch bookings with pagination, including purpose and quantity
$sql = "
    SELECT * FROM (
        SELECT 
            'Equipment' AS booking_type, 
            e.name AS item_name, 
            b.booking_date, 
            b.status,
            b.purpose,
            b.quantity,
            b.from_date,
            b.cancellation_reason,
            b.id AS booking_id
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        JOIN users u ON b.user_id = u.id
        WHERE u.username = ?
        
        UNION ALL
        
        SELECT 
            'Facility' AS booking_type, 
            f.name AS item_name, 
            b.booking_date, 
            b.status,
            b.purpose,
            NULL AS quantity,
            b.from_date,
            b.cancellation_reason,
            b.id AS booking_id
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

$bookingsUpcoming = [];
$bookingsHistory = [];
while ($row = $result->fetch_assoc()) {
    $fromDateStr = !empty($row['from_date']) ? $row['from_date'] : null;
    $endDt = $fromDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $fromDateStr . ' 23:59:59') : null;
    if (!$endDt && $fromDateStr) { $endDt = DateTime::createFromFormat('Y-m-d', $fromDateStr); if ($endDt) { $endDt->setTime(23,59,59); } }
    if ($endDt && $endDt < new DateTime('now')) { $bookingsHistory[] = $row; } else { $bookingsUpcoming[] = $row; }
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
<style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">

  <?php if (isset($_SESSION['success'])): ?>
    <div class="bg-green-100 text-green-700 px-4 py-2 rounded mb-4">
      <?= $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
  <?php endif; ?>
  <?php if (isset($_SESSION['error'])): ?>
    <div class="bg-red-100 text-red-700 px-4 py-2 rounded mb-4">
      <?= $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
  <?php endif; ?>

  <!-- Top Bar -->
  <div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-green-700">Your Bookings</h1>
  </div>

  <div class="bg-white rounded-xl shadow p-5 overflow-x-auto">
    <div class="min-w-[700px]">
      <div class="mb-3">
        <button onclick="switchTab('upcoming')" id="tab-upcoming" class="px-3 py-1 rounded bg-green-700 text-white mr-2">Upcoming</button>
        <button onclick="switchTab('history')" id="tab-history" class="px-3 py-1 rounded bg-gray-200 text-gray-700">History</button>
      </div>
      <div id="table-upcoming">
      <table class="w-full table-auto border-collapse">
        <thead>
          <tr class="bg-green-100 text-left">
            <th class="p-3">#</th>
            <th class="p-3">Booking Type</th>
            <th class="p-3">Item / Facility</th>
            <th class="p-3">Booked Date</th>
            <th class="p-3">Purpose</th>
            <th class="p-3">Approval Time</th>
            <th class="p-3">Date Returned</th>
            <th class="p-3">Time Returned</th>
            <th class="p-3">Status / Action</th>
          </tr>
        </thead>
<tbody>
  <?php $count = $offset + 1; foreach($bookingsUpcoming as $row): 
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
    
    <td class="p-3"><?php echo !empty($row['approved_at']) ? date('M j, Y g:i A', strtotime($row['approved_at'])) : '—'; ?></td>
    <td class="p-3"><?php echo !empty($row['returned_at']) ? date('M j, Y', strtotime($row['returned_at'])) : '—'; ?></td>
    <td class="p-3"><?php echo !empty($row['returned_at']) ? date('g:i A', strtotime($row['returned_at'])) : '—'; ?></td>
    <!-- Status + Delete button + Reason -->
    <td class="p-3">
      <span class="px-3 py-1 rounded-full font-medium <?= $statusClass ?>">
        <?= $status ?>
      </span>

      <!-- Show delete button for all bookings -->
      <a href="functions/delete_booking.php?id=<?= (int)$row['booking_id'] ?>"
         onclick="return confirm('Are you sure you want to delete this booking?');"
         class="ml-2 px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm">
         Delete
      </a>

      <?php if($status === 'Cancelled' && !empty($row['cancellation_reason'])): ?>
          <!-- Show cancellation reason -->
          <div class="text-sm text-gray-500 mt-1">
            Reason: <?= htmlspecialchars($row['cancellation_reason']) ?>
          </div>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>

  <?php if(count($bookingsUpcoming) === 0): ?>
  <tr>
    <td colspan="6" class="text-center p-4 text-gray-500">No bookings found.</td>
  </tr>
  <?php endif; ?>
</tbody>

      </table>
      </div>

      <div id="table-history" style="display:none;">
      <table class="w-full table-auto border-collapse">
        <thead>
          <tr class="bg-green-100 text-left">
            <th class="p-3">#</th>
            <th class="p-3">Booking Type</th>
            <th class="p-3">Item / Facility</th>
            <th class="p-3">Booked Date</th>
            <th class="p-3">Purpose</th>
            <th class="p-3">Final Status</th>
          </tr>
        </thead>
<tbody>
  <?php $count = $offset + 1; foreach($bookingsHistory as $row): ?>
  <tr class="border-b hover:bg-gray-50">
    <td class="p-3"><?= $count++ ?></td>
    <td class="p-3"><?= htmlspecialchars($row['booking_type']) ?></td>
    <td class="p-3"><?= htmlspecialchars($row['item_name']) ?></td>
    <td class="p-3"><?= date("F j, Y", strtotime($row['from_date'])) ?></td>
    <td class="p-3"><?= htmlspecialchars($row['purpose']) ?></td>
    <td class="p-3"><span class="px-3 py-1 rounded-full text-xs font-medium bg-gray-200 text-gray-700">Ended</span></td>
  </tr>
  <?php endforeach; ?>

  <?php if(count($bookingsHistory) === 0): ?>
  <tr>
    <td colspan="6" class="text-center p-4 text-gray-500">No history yet.</td>
  </tr>
  <?php endif; ?>
</tbody>

      </table>
      </div>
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
<script>
function switchTab(which){
  const up = document.getElementById('table-upcoming');
  const hi = document.getElementById('table-history');
  const tu = document.getElementById('tab-upcoming');
  const th = document.getElementById('tab-history');
  const showUpcoming = which==='upcoming';
  if (up) up.style.display = showUpcoming ? '' : 'none';
  if (hi) hi.style.display = showUpcoming ? 'none' : '';
  if (tu && th){
    if (showUpcoming){
      tu.classList.add('bg-green-700','text-white');
      tu.classList.remove('bg-gray-200','text-gray-700');
      th.classList.remove('bg-green-700','text-white');
      th.classList.add('bg-gray-200','text-gray-700');
    } else {
      th.classList.add('bg-green-700','text-white');
      th.classList.remove('bg-gray-200','text-gray-700');
      tu.classList.remove('bg-green-700','text-white');
      tu.classList.add('bg-gray-200','text-gray-700');
    }
  }
}
</script>
</body>
</html>