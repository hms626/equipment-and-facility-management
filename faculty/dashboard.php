<?php
session_start();
date_default_timezone_set('Asia/Manila'); // Set PH time
require '../db_connect.php';

// Redirect if not logged in or not a faculty
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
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

// Get latest booking
$latestBookingStmt = $conn->prepare("
    SELECT status, booking_date, 'Equipment' AS type FROM equipment_bookings WHERE user_id = ? 
    UNION ALL
    SELECT status, booking_date, 'Facility' AS type FROM facility_bookings WHERE user_id = ? 
    ORDER BY booking_date DESC LIMIT 1
");
$latestBookingStmt->bind_param("ii", $user_id, $user_id);
$latestBookingStmt->execute();
$latestBookingResult = $latestBookingStmt->get_result();
$latestBooking = $latestBookingResult->fetch_assoc();
$latestBookingStmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Faculty Dashboard | FEU Roosevelt Marikina</title>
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
<?php
$hour = (int)date('H'); // PH time
if ($hour >= 5 && $hour < 12) {
    $greeting = "Good Morning";
} elseif ($hour >= 12 && $hour < 17) {
    $greeting = "Good Afternoon";
} else {
    $greeting = "Good Evening";
}
?>
<h1 class="text-3xl font-bold text-green-700">
  <?= htmlspecialchars($greeting) ?> Teacher, <?= htmlspecialchars($_SESSION['fname'] ?? $fname) ?>!
</h1>
<p id="datetime" class="text-gray-600 mt-1"></p>
</div>

  <!-- Notification -->
  <?php if ($latestBooking): ?>
    <div class="bg-blue-50 border-l-4 border-blue-500 text-blue-700 p-4 rounded-xl shadow flex items-center gap-3 mb-6 hover:shadow-lg transition transform hover:-translate-y-1 fade-in">
      <i class="lucide-info w-6 h-6 animate-pulse"></i>
      <?php if ($latestBooking['status'] === 'Pending'): ?>
        <p>Reminder: Your latest <?= htmlspecialchars($latestBooking['type']) ?> booking on <?= htmlspecialchars($latestBooking['booking_date']) ?> is pending approval ⏳</p>
      <?php elseif ($latestBooking['status'] === 'Approved'): ?>
        <p>Good news! Your latest <?= htmlspecialchars($latestBooking['type']) ?> booking on <?= htmlspecialchars($latestBooking['booking_date']) ?> has been approved ✅</p>
      <?php else: ?>
        <p>Your latest <?= htmlspecialchars($latestBooking['type']) ?> booking on <?= htmlspecialchars($latestBooking['booking_date']) ?> was rejected ❌</p>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-xl shadow flex items-center gap-3 mb-6 fade-in">
      <i class="lucide-check-circle w-6 h-6 animate-pulse"></i>
      <p>You have no bookings yet. Start making a booking now! 📝</p>
    </div>
  <?php endif; ?>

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
