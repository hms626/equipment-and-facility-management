<?php
session_start();
date_default_timezone_set('Asia/Manila'); // PH Timezone
require '../db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Fetch fname from database if not already in session
if (!isset($_SESSION['fname'])) {
    $stmt = $conn->prepare("SELECT fname FROM users WHERE username = ?");
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    $stmt->bind_result($fname);
    if ($stmt->fetch()) {
        $_SESSION['fname'] = $fname;
    } else {
        $_SESSION['fname'] = ''; // fallback
    }
    $stmt->close();
}

// --- Fetch Stats ---
// Total Bookings
$totalBookingsResult = $conn->query("
    SELECT COUNT(*) AS total 
    FROM (
        SELECT id FROM equipment_bookings
        UNION ALL
        SELECT id FROM facility_bookings
    ) AS all_bookings
");
$totalBookings = $totalBookingsResult->fetch_assoc()['total'] ?? 0;

// Pending Requests
$pendingResult = $conn->query("
    SELECT COUNT(*) AS pending 
    FROM (
        SELECT id, status FROM equipment_bookings
        UNION ALL
        SELECT id, status FROM facility_bookings
    ) AS all_bookings
    WHERE status='Pending'
");
$pendingRequests = $pendingResult->fetch_assoc()['pending'] ?? 0;

// Total Facilities
$facilitiesResult = $conn->query("SELECT COUNT(*) AS total FROM facilities");
$totalFacilities = $facilitiesResult->fetch_assoc()['total'] ?? 0;

// Total Equipment
$equipmentResult = $conn->query("SELECT COUNT(*) AS total FROM equipment");
$totalEquipment = $equipmentResult->fetch_assoc()['total'] ?? 0;

// Recent Bookings (latest 5)
$recentBookingsResult = $conn->query("
    SELECT * FROM (
        SELECT b.booking_date AS date, e.name AS item,
            CONCAT(
                u.fname, ' ',
                IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1), '. '), ''),
                u.lname
            ) AS user,
            b.status
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        JOIN users u ON b.user_id = u.id

        UNION ALL

        SELECT b.booking_date AS date, f.name AS item,
            CONCAT(
                u.fname, ' ',
                IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1), '. '), ''),
                u.lname
            ) AS user,
            b.status
        FROM facility_bookings b
        JOIN facilities f ON b.facility_id = f.id
        JOIN users u ON b.user_id = u.id
    ) AS all_bookings
    ORDER BY date DESC
    LIMIT 5
") or die("Recent bookings query failed: " . $conn->error);

?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>EFMS | Admin Dashboard</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; }
  .table-container { overflow-x: auto; -webkit-overflow-scrolling: touch; }
</style>
</head>
<body class="bg-gray-50 flex h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 overflow-y-auto p-6">

<div class="flex flex-col sm:flex-row items-center justify-between mb-6 gap-4">
  <!-- Welcome & User Info -->
  <div class="mb-6 fade-in">
<?php
$hour = (int)date('H'); // PH Time
if ($hour >= 5 && $hour < 12) {
    $greeting = "Good Morning";
} elseif ($hour >= 12 && $hour < 17) {
    $greeting = "Good Afternoon";
} else {
    $greeting = "Good Evening";
}
?>
<h1 class="text-3xl font-bold text-green-700">
  <?= htmlspecialchars($greeting) ?> admin, <?= htmlspecialchars($_SESSION['fname']) ?>!
</h1>
<p id="datetime" class="text-gray-600 mt-1"></p>
</div>

<!-- Notification Bell -->
<div class="relative">
  <button class="relative p-2 rounded-full bg-white shadow hover:bg-gray-100 transition">
    <i data-lucide="bell" class="w-6 h-6 text-green-800"></i>
    <span class="absolute -top-1 -right-1 bg-red-600 text-white text-xs font-bold px-1.5 py-0.5 rounded-full">
      <?= $pendingRequests ?>
    </span>
  </button>
</div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
  <!-- Total Bookings -->
  <div class="bg-white p-6 rounded-xl shadow hover:shadow-2xl transition relative overflow-hidden">
    <div class="absolute -top-6 -right-6 w-20 h-20 bg-green-100 rounded-full opacity-50"></div>
    <div class="flex items-center gap-3">
      <i data-lucide="calendar" class="w-10 h-10 text-green-700"></i>
      <div>
        <p class="text-gray-600">Total Bookings</p>
        <h2 class="text-3xl font-bold text-green-700"><?= $totalBookings ?></h2>
      </div>
    </div>
  </div>

  <!-- Pending Requests -->
  <div class="bg-white p-6 rounded-xl shadow hover:shadow-2xl transition relative overflow-hidden">
    <div class="absolute -top-6 -right-6 w-20 h-20 bg-yellow-100 rounded-full opacity-50"></div>
    <div class="flex items-center gap-3">
      <i data-lucide="clock" class="w-10 h-10 text-yellow-500"></i>
      <div>
        <p class="text-gray-600">Pending Requests</p>
        <h2 class="text-3xl font-bold text-yellow-500"><?= $pendingRequests ?></h2>
      </div>
    </div>
  </div>

  <!-- Facilities -->
  <div class="bg-white p-6 rounded-xl shadow hover:shadow-2xl transition relative overflow-hidden">
    <div class="absolute -top-6 -right-6 w-20 h-20 bg-green-100 rounded-full opacity-50"></div>
    <div class="flex items-center gap-3">
      <i data-lucide="building-2" class="w-10 h-10 text-green-700"></i>
      <div>
        <p class="text-gray-600">Facilities</p>
        <h2 class="text-3xl font-bold text-green-700"><?= $totalFacilities ?></h2>
      </div>
    </div>
  </div>

  <!-- Equipment -->
  <div class="bg-white p-6 rounded-xl shadow hover:shadow-2xl transition relative overflow-hidden">
    <div class="absolute -top-6 -right-6 w-20 h-20 bg-green-100 rounded-full opacity-50"></div>
    <div class="flex items-center gap-3">
      <i data-lucide="wrench" class="w-10 h-10 text-green-700"></i>
      <div>
        <p class="text-gray-600">Equipment</p>
        <h2 class="text-3xl font-bold text-green-700"><?= $totalEquipment ?></h2>
      </div>
    </div>
  </div>
</div>

<!-- Recent Activity -->
<div class="bg-white rounded-xl shadow p-6">
<h3 class="text-lg font-bold text-green-700 mb-4">Recent Bookings</h3>
<div class="table-container">
<table class="w-full border-collapse min-w-[600px]">
<thead>
<tr class="bg-green-100 text-left">
<th class="p-3">Booking Date</th>
<th class="p-3">Item</th>
<th class="p-3">Requester</th>
<th class="p-3">Status</th>
</tr>
</thead>
<tbody>
<?php while($row = $recentBookingsResult->fetch_assoc()):
$statusClass = 'text-gray-700 bg-gray-100';
if($row['status'] == 'Pending') $statusClass = 'text-yellow-700 bg-yellow-100 font-semibold';
if($row['status'] == 'Approved') $statusClass = 'text-green-700 bg-green-100 font-semibold';
if($row['status'] == 'Rejected') $statusClass = 'text-red-600 bg-red-100 font-semibold';
?>
<tr class="border-b hover:bg-gray-50">
<td class="p-2"><?= htmlspecialchars($row['date']) ?></td>
<td class="p-2"><?= htmlspecialchars($row['item']) ?></td>
<td class="p-2"><?= htmlspecialchars($row['user']) ?></td>
<td class="p-2">
<span class="px-2 py-1 rounded-full text-sm <?= $statusClass ?>"><?= htmlspecialchars($row['status']) ?></span>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
</div>

</main>

<script src="https://unpkg.com/lucide@latest"></script>
<script> lucide.createIcons(); </script>

<!-- Live Date & Time -->
<script>
function updateDateTime() {
  const now = new Date();
  const options = {
    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric',
    hour: '2-digit', minute:'2-digit', second:'2-digit', hour12: false, timeZone: 'Asia/Manila'
  };
  document.getElementById('datetime').textContent = now.toLocaleString('en-US', options);
}
updateDateTime();
setInterval(updateDateTime, 1000);
</script>

</body>
</html>
