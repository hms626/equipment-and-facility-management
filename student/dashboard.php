<?php
session_start();
require '../db_connect.php';

// Redirect if not logged in or not a student
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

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

// Fetch user ID + fullname
$stmt = $conn->prepare("SELECT id, fullname FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($user_id, $fullname);
if ($stmt->fetch()) {
    $_SESSION['user_id'] = $user_id;
    $_SESSION['fullname'] = $fullname;
}
$stmt->close();

// Initialize booking counts
$pending = $approved = $rejected = 0;

// Function to sum bookings per status
function getBookingCounts($conn, $user_id, &$pending, &$approved, &$rejected, $table) {
    $stmt = $conn->prepare("SELECT status, COUNT(*) AS count FROM $table WHERE user_id = ? GROUP BY status");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        if ($row['status'] === 'Pending') $pending += $row['count'];
        if ($row['status'] === 'Approved') $approved += $row['count'];
        if ($row['status'] === 'Rejected') $rejected += $row['count'];
    }
    $stmt->close();
}

// Get counts from equipment and facility bookings
getBookingCounts($conn, $user_id, $pending, $approved, $rejected, 'equipment_bookings');
getBookingCounts($conn, $user_id, $pending, $approved, $rejected, 'facility_bookings');

// Fetch latest booking status (from either table)
$latestStatus = null;
$latestDate = null;

$query = "
    (SELECT 'equipment' AS type, id, status, created_at FROM equipment_bookings WHERE user_id = ?)
    UNION ALL
    (SELECT 'facility' AS type, id, status, created_at FROM facility_bookings WHERE user_id = ?)
    ORDER BY created_at DESC
    LIMIT 1
";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $latestStatus = $row['status'];
    $latestDate = $row['created_at'];
}
$stmt->close();

// Message based on latest booking status
$notifMessage = "No bookings yet.";
$notifColor = "blue";
$notifIcon = "info";

if ($latestStatus) {
    if ($latestStatus === 'Pending') {
        $notifMessage = "Your latest booking is pending approval ⏳ (submitted on " . date("M d, Y h:i A", strtotime($latestDate)) . ")";
        $notifColor = "blue";
        $notifIcon = "hourglass";
    } elseif ($latestStatus === 'Approved') {
        $notifMessage = "Great news! Your latest booking was approved ✅";
        $notifColor = "green";
        $notifIcon = "check-circle";
    } elseif ($latestStatus === 'Rejected') {
        $notifMessage = "Your latest booking was rejected ❌";
        $notifColor = "red";
        $notifIcon = "x-circle";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard | FEU Roosevelt Marikina</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; }
  .fade-in { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s forwards; }
  @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-6">

  <!-- Welcome & User Info -->
  <div class="mb-6 fade-in">
    <h1 class="text-3xl font-bold text-green-700">Welcome, <?= htmlspecialchars($_SESSION['fname'] ?? $fname) ?>!</h1>
    <!--<p class="text-gray-600 mt-1">User ID: <?= htmlspecialchars($_SESSION['user_id'] ?? 'N/A') ?></p>-->
    <p id="datetime" class="text-gray-600 mt-1"></p>
  </div>

<!-- Notification -->
<div id="notificationBox" class="relative bg-<?= $notifColor ?>-50 border-l-4 border-<?= $notifColor ?>-500 text-<?= $notifColor ?>-700 p-4 rounded-xl shadow flex items-center gap-3 mb-6 hover:shadow-lg transition transform hover:-translate-y-1 fade-in">
  <i data-lucide="<?= $notifIcon ?>" class="w-6 h-6 animate-pulse"></i>
  <p><?= htmlspecialchars($notifMessage) ?></p>
  <!-- Close Button -->
  <button onclick="document.getElementById('notificationBox').style.display='none'" 
          class="absolute top-2 right-2 text-<?= $notifColor ?>-700 hover:text-<?= $notifColor ?>-900">
    <i data-lucide="x" class="w-5 h-5"></i>
  </button>
</div>



  <!-- Quick Stats -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 fade-in">
    <div class="bg-white rounded-xl shadow p-5 flex items-center gap-4 hover:shadow-lg transition transform hover:scale-105">
      <div class="bg-blue-100 text-blue-700 p-3 rounded-full flex items-center justify-center">
        <i class="lucide-calendar w-6 h-6"></i>
      </div>
      <div>
        <h2 class="text-xl font-bold"><?= $pending ?></h2>
        <p class="text-gray-500 text-sm">Pending Bookings</p>
      </div>
    </div>

    <div class="bg-white rounded-xl shadow p-5 flex items-center gap-4 hover:shadow-lg transition transform hover:scale-105">
      <div class="bg-green-100 text-green-700 p-3 rounded-full flex items-center justify-center">
        <i class="lucide-check-square w-6 h-6"></i>
      </div>
      <div>
        <h2 class="text-xl font-bold"><?= $approved ?></h2>
        <p class="text-gray-500 text-sm">Approved Bookings</p>
      </div>
    </div>

    <div class="bg-white rounded-xl shadow p-5 flex items-center gap-4 hover:shadow-lg transition transform hover:scale-105">
      <div class="bg-yellow-100 text-yellow-700 p-3 rounded-full flex items-center justify-center">
        <i class="lucide-x-square w-6 h-6"></i>
      </div>
      <div>
        <h2 class="text-xl font-bold"><?= $rejected ?></h2>
        <p class="text-gray-500 text-sm">Rejected Bookings</p>
      </div>
    </div>
  </div>

</main>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
  lucide.createIcons();

  function updateDateTime() {
    const now = new Date();
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute:'2-digit', second:'2-digit' };
    document.getElementById('datetime').textContent = now.toLocaleDateString('en-US', options);
  }
  updateDateTime();
  setInterval(updateDateTime, 1000);
</script>

</body>
</html>
