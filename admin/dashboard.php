<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
date_default_timezone_set('Asia/Manila');

// Redirect if not logged in or not admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

// Fetch first name if not already in session
if (!isset($_SESSION['fname'])) {
    $stmt = $conn->prepare("SELECT fname FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($fname);
    $stmt->fetch();
    $_SESSION['fname'] = $fname ?? '';
    $stmt->close();
}

// Fetch user ID, fullname, email
$stmt = $conn->prepare("SELECT id, CONCAT(fname, ' ', mname, ' ', lname) AS fullname, email FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($user_id, $fullname, $email);
$stmt->fetch();
$_SESSION['user_id'] = $user_id ?? null;
$_SESSION['fullname'] = $fullname ?? '';
$_SESSION['email'] = $email ?? '';
$stmt->close();

// Fetch upcoming academic events
$today = date('Y-m-d');
$events = [];
$stmt = $conn->prepare("
    SELECT id, name, description, date, date_from, date_to, start_time, grade_level
    FROM event
    WHERE LOWER(event_type)='academic'
      AND (
        (date IS NOT NULL AND date <> '0000-00-00' AND date >= ?)
        OR (
          (date IS NULL OR date = '0000-00-00')
          AND COALESCE(NULLIF(date_to,'0000-00-00'), date_from) >= ?
        )
      )
    ORDER BY COALESCE(NULLIF(date,'0000-00-00'), date_from) ASC
");
$stmt->bind_param("ss", $today, $today);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $nowDt = new DateTime('now');
    while ($row = $result->fetch_assoc()) {
        // Determine end datetime (hide if already ended)
        $endDateStr = (!empty($row['date']) && $row['date'] !== '0000-00-00')
            ? $row['date']
            : ((!empty($row['date_to']) && $row['date_to'] !== '0000-00-00') ? $row['date_to'] : $row['date_from']);
        $endTimeStr = !empty($row['end_time']) ? $row['end_time'] : (!empty($row['start_time']) ? $row['start_time'] : '23:59:59');
        if (preg_match('/^\d{2}:\d{2}$/', $endTimeStr)) { $endTimeStr .= ':00'; }
        $endDt = DateTime::createFromFormat('Y-m-d H:i:s', trim(($endDateStr ?: '') . ' ' . $endTimeStr));
        if (!$endDt && $endDateStr) { $endDt = DateTime::createFromFormat('Y-m-d', $endDateStr); if ($endDt) { $endDt->setTime(23,59,59); } }
        if (!$endDt) { $endDt = new DateTime('1970-01-01 00:00:00'); }
        if ($endDt < $nowDt) { continue; }

        if ($row['date_to'] == '0000-00-00' || empty($row['date_to'])) {
            $row['date_to'] = $row['date_from'];
        }
        $events[] = $row;
    }
    // Sort by nearest upcoming start datetime
    usort($events, function($a, $b){
        $aDate = (!empty($a['date']) && $a['date'] !== '0000-00-00') ? $a['date'] : $a['date_from'];
        $bDate = (!empty($b['date']) && $b['date'] !== '0000-00-00') ? $b['date'] : $b['date_from'];
        $aTime = !empty($a['start_time']) ? $a['start_time'] : '00:00:00';
        $bTime = !empty($b['start_time']) ? $b['start_time'] : '00:00:00';
        return strcmp($aDate . ' ' . $aTime, $bDate . ' ' . $bTime);
    });
}
$stmt->close();

// Fetch upcoming non-academic events (info section)
$nonAcademic = [];
$stmt = $conn->prepare("
    SELECT name, description, date_from, date_to, start_time, image
    FROM event
    WHERE LOWER(event_type)='non-academic'
      AND status='Upcoming'
    ORDER BY COALESCE(NULLIF(date,'0000-00-00'), date_from) ASC
    LIMIT 6
");
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $nowDt = new DateTime('now');
    while ($row = $result->fetch_assoc()) {
        $endDateStr = (!empty($row['date']) && $row['date'] !== '0000-00-00')
            ? $row['date']
            : ((!empty($row['date_to']) && $row['date_to'] !== '0000-00-00') ? $row['date_to'] : $row['date_from']);
        $endTimeStr = !empty($row['end_time']) ? $row['end_time'] : (!empty($row['start_time']) ? $row['start_time'] : '23:59:59');
        if (preg_match('/^\d{2}:\d{2}$/', $endTimeStr)) { $endTimeStr .= ':00'; }
        $endDt = DateTime::createFromFormat('Y-m-d H:i:s', trim(($endDateStr ?: '') . ' ' . $endTimeStr));
        if (!$endDt && $endDateStr) { $endDt = DateTime::createFromFormat('Y-m-d', $endDateStr); if ($endDt) { $endDt->setTime(23,59,59); } }
        if (!$endDt) { $endDt = new DateTime('1970-01-01 00:00:00'); }
        if ($endDt < $nowDt) { continue; }

        if ($row['date_to'] == '0000-00-00' || empty($row['date_to'])) {
            $row['date_to'] = $row['date_from'];
        }
        $nonAcademic[] = $row;
    }
    usort($nonAcademic, function($a, $b){
        $aDate = (!empty($a['date']) && $a['date'] !== '0000-00-00') ? $a['date'] : $a['date_from'];
        $bDate = (!empty($b['date']) && $b['date'] !== '0000-00-00') ? $b['date'] : $b['date_from'];
        $aTime = !empty($a['start_time']) ? $a['start_time'] : '00:00:00';
        $bTime = !empty($b['start_time']) ? $b['start_time'] : '00:00:00';
        return strcmp($aDate . ' ' . $aTime, $bDate . ' ' . $bTime);
    });
}
$stmt->close();

// Fetch pending bookings
$pendingBookings = [];

// Equipment bookings
$eq = $conn->query("
    SELECT eb.id, CONCAT(u.fname, ' ', u.mname, ' ', u.lname) AS fullname, e.name AS item_name, eb.purpose, eb.quantity, eb.status, eb.created_at 
    FROM equipment_bookings eb
    JOIN users u ON eb.user_id = u.id
    JOIN equipment e ON eb.equipment_id = e.id
    WHERE eb.status = 'Pending'
    ORDER BY eb.created_at DESC
");
if ($eq) {
    while ($row = $eq->fetch_assoc()) {
        $row['type'] = 'Equipment';
        $pendingBookings[] = $row;
    }
}

// Facility bookings (fixed: removed fb.hours)
$fc = $conn->query("
    SELECT fb.id, CONCAT(u.fname, ' ', u.mname, ' ', u.lname) AS fullname, f.name AS item_name, fb.purpose, fb.status, fb.created_at 
    FROM facility_bookings fb
    JOIN users u ON fb.user_id = u.id
    JOIN facilities f ON fb.facility_id = f.id
    WHERE fb.status = 'Pending'
    ORDER BY fb.created_at DESC
");
if ($fc) {
    while ($row = $fc->fetch_assoc()) {
        $row['type'] = 'Facility';
        $pendingBookings[] = $row;
    }
}

$newBookingCount = count($pendingBookings);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; }
.fade-in { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s forwards; }
@keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }

/* Custom scrollbars */
.scrollbar-thin::-webkit-scrollbar { width: 6px; }
.scrollbar-thin::-webkit-scrollbar-track { background: #f3f4f6; border-radius: 6px; }
.scrollbar-thin::-webkit-scrollbar-thumb { background-color: #16a34a; border-radius: 6px; }

@keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.2); } }
.pulse-badge { animation: pulse 1.5s infinite; }
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">

<!-- Welcome + Notifications -->
<div class="mb-6 fade-in flex items-center justify-between">
  <div>
    <h1 class="text-3xl font-bold text-green-700">Welcome, Admin <?= htmlspecialchars($_SESSION['fname'] ?? '') ?>!</h1>
    <p id="datetime" class="text-gray-600 mt-1"></p>
  </div>

  <!-- Notification Bell -->
  <div class="relative">
    <button id="notifBell" class="relative focus:outline-none text-2xl">
      🔔
      <span id="notifCount" class="hidden absolute -top-2 -right-2 bg-red-600 text-white text-xs font-bold px-1.5 py-0.5 rounded-full">0</span>
    </button>
    <!-- Dropdown -->
    <div id="notifDropdown" class="hidden absolute right-0 mt-2 w-96 max-w-[90vw] bg-white border border-gray-200 rounded-lg shadow-lg z-[9999] max-h-96 overflow-y-auto">
      <ul id="notifList" class="divide-y divide-gray-200">
        <li class="p-3 text-gray-500 text-sm">No notifications</li>
      </ul>
    </div>
  </div>
</div>

  <!-- Dashboard Grid: Events Left / Bookings Right -->
  <div class="grid md:grid-cols-2 gap-6">

    <!-- Upcoming Events -->
    <div class="fade-in">
      <div class="mb-4 flex flex-col sm:flex-row gap-3">
        <input id="eventSearch" type="text" placeholder="Search events..." class="border rounded px-3 py-2 flex-1" />
        <select id="eventType" class="border rounded px-3 py-2">
          <option value="all" selected>All</option>
          <option value="academic">Academic</option>
          <option value="non-academic">Non-academic</option>
        </select>
      </div>
      <h2 class="text-2xl font-semibold text-gray-800 mb-6">Upcoming Academic Events</h2>
      <?php if(!empty($events)): ?>
      <div id="academicSection" class="space-y-4 max-h-[36rem] overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-green-600 scrollbar-track-gray-200 p-2">
        <?php foreach($events as $event): ?>
          <div class="flex flex-col md:flex-row bg-white rounded-xl shadow-md overflow-hidden hover:shadow-xl transition duration-300">
            <div class="bg-green-700 text-white px-4 py-4 flex flex-row md:flex-col items-center justify-center md:w-24 w-full">
              <span class="text-xl font-bold"><?= date('d', strtotime($event['date_from'])) ?></span>
              <span class="text-sm uppercase"><?= date('M', strtotime($event['date_from'])) ?></span>
            </div>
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

    <!-- Pending Bookings -->
    <div class="fade-in">
      <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
        New Bookings
        <?php if($newBookingCount > 0): ?>
          <span class="ml-2 inline-block bg-red-600 text-white text-xs font-bold px-2 py-1 rounded-full pulse-badge">
            <?= $newBookingCount ?>
          </span>
        <?php endif; ?>
      </h2>
      <?php if(!empty($pendingBookings)): ?>
      <div class="space-y-4 max-h-[36rem] overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-green-600 scrollbar-track-gray-200 p-2">
        <?php foreach($pendingBookings as $booking):
          $link = $booking['type']==='Equipment' ? "bookings/equipment_bookings.php" : "bookings/facility_bookings.php"; ?>
          <a href="<?= $link ?>" class="block">
            <div class="bg-white rounded-xl shadow p-4 flex items-start gap-3 border border-gray-200 hover:bg-gray-50 transition cursor-pointer">
              <div class="flex-shrink-0">
                <div class="w-10 h-10 rounded-full bg-green-600 text-white flex items-center justify-center font-bold">
                  <?= strtoupper(substr($booking['fullname'], 0, 1)) ?>
                </div>
              </div>
              <div class="flex-1">
                <p class="text-gray-800 text-sm">
                  <span class="font-semibold text-green-700"><?= htmlspecialchars($booking['fullname']) ?></span> 
                  requested to book <span class="font-medium"><?= htmlspecialchars($booking['item_name']) ?></span> 
                  (<?= $booking['type'] ?>)
                </p>
                <p class="text-gray-500 text-xs">Purpose: <?= htmlspecialchars($booking['purpose']) ?></p>
                <p class="text-gray-400 text-xs">Requested on: <?= date('M d, Y h:i A', strtotime($booking['created_at'])) ?></p>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
        <p class="text-gray-500">No pending bookings at the moment.</p>
      <?php endif; ?>
    </div>

  </div> <!-- end grid -->
  

</main>

<script>
function updateDateTime() {
  const now = new Date();
  const options = { weekday:'long', year:'numeric', month:'long', day:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit' };
  document.getElementById('datetime').textContent = now.toLocaleDateString('en-US', options);
}
updateDateTime();
setInterval(updateDateTime, 1000);

// ------------------ NOTIFICATIONS ------------------
function fetchNotifications() {
  fetch('fetch_notifications.php')
    .then(response => response.json())
    .then(data => {
      const notifList = document.getElementById('notifList');   // your UL inside dropdown
      const notifCount = document.getElementById('notifCount'); // the red badge
      
      notifList.innerHTML = ""; // clear old items

      if (data.length > 0) {
        notifCount.textContent = data.length;
        notifCount.classList.remove("hidden");
        
        data.forEach(n => {
          const li = document.createElement('li');
          li.className = "p-3 text-sm text-gray-700 hover:bg-gray-100 whitespace-normal break-words";
          const time = n.created_at ? new Date(n.created_at.replace(' ', 'T')).toLocaleString() : '';
          const title = n.title ? `<span class=\"font-semibold text-green-700\">${n.title}</span>` : '';
          li.innerHTML = `
            <div class=\"flex items-start gap-2\">
              <div class=\"mt-1 w-2 h-2 rounded-full bg-green-600 flex-shrink-0\"></div>
              <div class=\"flex-1 min-w-0\">
                <div class=\"text-gray-800\">${title}${title && n.message ? ': ' : ''}${(n.message||'')}</div>
                <div class=\"text-xs text-gray-400 mt-0.5\">${time}</div>
              </div>
            </div>`;
          notifList.appendChild(li);
        });
      } else {
        notifCount.classList.add("hidden");
        notifList.innerHTML = `<li class=\"p-3 text-gray-500 text-sm\">No new notifications</li>`;
      }
    })
    .catch(err => console.error("Error fetching notifications:", err));
}

// Auto-refresh every 10s
setInterval(fetchNotifications, 10000);
fetchNotifications();

// ------------------ DROPDOWN TOGGLE ------------------
const bellEl = document.getElementById('notifBell');
let dropdownEl = document.getElementById('notifDropdown');
let portalized = false;

bellEl.addEventListener('click', (e) => {
  e.stopPropagation();
  const rect = bellEl.getBoundingClientRect();

  // Move dropdown to body so it escapes any local stacking contexts/overflow
  if (!portalized) {
    dropdownEl.parentNode.removeChild(dropdownEl);
    document.body.appendChild(dropdownEl);
    portalized = true;
  }

  dropdownEl.style.position = 'fixed';
  dropdownEl.style.top = `${rect.bottom + 8}px`;
  const rightOffset = Math.max(8, window.innerWidth - rect.right);
  dropdownEl.style.right = `${rightOffset}px`;
  dropdownEl.style.left = 'auto';
  dropdownEl.style.zIndex = '2147483647';
  dropdownEl.style.pointerEvents = 'auto';
  dropdownEl.classList.toggle('hidden');
});

// Close when clicking outside
document.addEventListener('click', (e) => {
  if (!dropdownEl.classList.contains('hidden')) {
    if (!dropdownEl.contains(e.target) && e.target !== bellEl) {
      dropdownEl.classList.add('hidden');
    }
  }
});

// Keep dropdown aligned on resize/scroll when visible
function positionNotifDropdown(){
  if (dropdownEl.classList.contains('hidden')) return;
  const rect = bellEl.getBoundingClientRect();
  dropdownEl.style.top = `${rect.bottom + 8}px`;
  const rightOffset = Math.max(8, window.innerWidth - rect.right);
  dropdownEl.style.right = `${rightOffset}px`;
}
window.addEventListener('resize', positionNotifDropdown);
window.addEventListener('scroll', positionNotifDropdown, true);
</script>
<script>
  // Client-side filtering for events on admin dashboard
  const searchInput = document.getElementById('eventSearch');
  const typeSelect = document.getElementById('eventType');
  const academicSection = document.getElementById('academicSection');
  // Note: admin page currently lists only academic cards; keep type switch for consistency

  function filterLists() {
    const term = (searchInput.value || '').toLowerCase();
    document.querySelectorAll('#academicSection .flex').forEach(card => {
      const text = card.textContent.toLowerCase();
      card.style.display = text.includes(term) ? '' : 'none';
    });
  }
  if (searchInput) searchInput.addEventListener('input', filterLists);
  if (typeSelect) typeSelect.addEventListener('change', filterLists);
</script>
<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>
