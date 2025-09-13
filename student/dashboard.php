<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Redirect if not logged in or not a student
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

// Fetch first name if not already in session
if (!isset($_SESSION['fname'])) {
    $stmt = $conn->prepare("SELECT fname FROM users WHERE username = ?");
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    $stmt->bind_result($fname);
    if ($stmt->fetch()) {
        $_SESSION['fname'] = $fname;
    } else {
        $_SESSION['fname'] = '';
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

// Fetch upcoming academic events
$today = date('Y-m-d');
$events = [];
$stmt = $conn->prepare("
    SELECT name, description, date_from, date_to, start_time, grade_level 
    FROM event 
    WHERE LOWER(event_type)='academic' 
      AND (date_to >= ? OR date_to = '0000-00-00') 
    ORDER BY date_from ASC
");
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Fix date_to if it's 0000-00-00 or empty
        if ($row['date_to'] == '0000-00-00' || empty($row['date_to'])) {
            $row['date_to'] = $row['date_from'];
        }
        $events[] = $row;
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">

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

<main class="flex-1 bg-gray-100 min-h-screen p-5">

  <!-- Welcome & User Info -->
  <div class="mb-6 fade-in">
    <h1 class="text-3xl font-bold text-green-700">Welcome, <?= htmlspecialchars($_SESSION['fname'] ?? $fname) ?>!</h1>
    <p id="datetime" class="text-gray-600 mt-1"></p>
  </div>

  <!-- Upcoming Academic Events -->
  <div class="fade-in">
    <h2 class="text-2xl font-semibold text-gray-800 mb-6">Upcoming Academic Events</h2>
    <?php if (!empty($events)): ?>
    <div class="space-y-4">
      <?php foreach($events as $event): ?>
      <div class="flex flex-col md:flex-row bg-white rounded-xl shadow-md overflow-hidden hover:shadow-xl transition duration-300">
        
        <!-- Date section -->
        <div class="bg-green-700 text-white px-4 py-4 flex flex-row md:flex-col items-center justify-center md:w-24 w-full">
          <span class="text-xl font-bold md:text-xl mr-2 md:mr-0"><?= date('d', strtotime($event['date_from'])) ?></span>
          <span class="text-sm uppercase"><?= date('M', strtotime($event['date_from'])) ?></span>
        </div>
        
        <!-- Event details -->
        <div class="flex-1 p-4">
          <div class="flex items-center justify-between mb-1 flex-col sm:flex-row">
            <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($event['name']) ?></h3>
            <span class="text-gray-500 text-sm mt-1 sm:mt-0"><?= date('h:i A', strtotime($event['start_time'])) ?></span>
          </div>
          <p class="text-gray-600 text-sm mb-2"><?= htmlspecialchars($event['description']) ?></p>
          <span class="text-gray-500 text-xs">Grade Level: <?= htmlspecialchars($event['grade_level']) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="text-gray-500">No upcoming academic events.</p>
    <?php endif; ?>
  </div>

</main>

<script>
  function updateDateTime() {
    const now = new Date();
    const options = { 
      weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', 
      hour: '2-digit', minute:'2-digit', second:'2-digit' 
    };
    document.getElementById('datetime').textContent = now.toLocaleDateString('en-US', options);
  }
  updateDateTime();
  setInterval(updateDateTime, 1000);
</script>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>
