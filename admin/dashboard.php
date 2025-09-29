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
$academicEvents = [];
$stmt = $conn->prepare("
    SELECT id, name, description, date, date_from, date_to, start_time, end_time, grade_level, event_type, image, extras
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
        $academicEvents[] = $row;
    }
    usort($academicEvents, function($a, $b){
        $aDate = (!empty($a['date']) && $a['date'] !== '0000-00-00') ? $a['date'] : $a['date_from'];
        $bDate = (!empty($b['date']) && $b['date'] !== '0000-00-00') ? $b['date'] : $b['date_from'];
        $aTime = !empty($a['start_time']) ? $a['start_time'] : '00:00:00';
        $bTime = !empty($b['start_time']) ? $b['start_time'] : '00:00:00';
        return strcmp($aDate . ' ' . $aTime, $bDate . ' ' . $bTime);
    });
}
$stmt->close();

// Fetch upcoming non-academic events
$nonAcademicEvents = [];
$stmt = $conn->prepare("
    SELECT id, name, description, date, date_from, date_to, start_time, end_time, event_type, image, extras
    FROM event
    WHERE LOWER(event_type)='non-academic'
      AND (
        (date IS NOT NULL AND date <> '0000-00-00' AND date >= ?)
        OR (
          (date IS NULL OR date = '0000-00-00')
          AND COALESCE(NULLIF(date_to,'0000-00-00'), date_from) >= ?
        )
      )
    ORDER BY COALESCE(NULLIF(date,'0000-00-00'), date_from) ASC
    LIMIT 6
");
$stmt->bind_param("ss", $today, $today);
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
        $nonAcademicEvents[] = $row;
    }
    usort($nonAcademicEvents, function($a, $b){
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

<!-- Header Bar -->
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6 fade-in">
  <div class="flex items-center justify-between">
  <div>
      <h1 class="text-2xl font-bold text-green-700">Admin Dashboard</h1>
      <p class="text-gray-600 text-sm mt-1">System overview, analytics, and administrative controls</p>
    </div>
    <div class="flex items-center gap-3">
      <p id="datetime" class="text-gray-600 text-sm"></p>
      <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
        </svg>
        Refresh
      </button>
    </div>
  </div>
</div>

<!-- Welcome Message -->
<div class="mb-6 fade-in">
  <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-xl p-4 border border-green-200">
    <h2 class="text-xl font-semibold text-green-800">Welcome back, <?= htmlspecialchars($_SESSION['fname'] ?? 'Admin') ?>!</h2>
    <p class="text-green-700 text-sm mt-1">Here's what's happening in your system today</p>
  </div>
  </div>

<!-- Replace the old notification bell section with this -->
<div class="fixed top-6 right-6 z-[9999]">
  <button id="notifPanelBtn" class="relative bg-white shadow-lg rounded-full p-3 border border-gray-200 hover:bg-green-50 transition focus:outline-none flex items-center gap-2">
    <svg class="w-6 h-6 text-green-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
    </svg>
    <span id="notifPanelCount" class="hidden absolute -top-2 -right-2 bg-red-600 text-white text-xs font-bold px-1.5 py-0.5 rounded-full">0</span>
  </button>
</div>
<div id="notifPanel" class="fixed top-0 right-0 h-full w-96 max-w-[90vw] bg-white border-l border-gray-200 shadow-2xl z-[99999] transition-transform duration-300 ease-in-out transform translate-x-full flex flex-col">
  <div class="flex items-center justify-between p-5 border-b border-gray-100">
    <h3 class="text-lg font-semibold text-green-700">Notifications</h3>
    <button onclick="closeNotifPanel()" class="text-gray-400 hover:text-green-700 transition">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <line x1="18" y1="6" x2="6" y2="18"></line>
        <line x1="6" y1="6" x2="18" y2="18"></line>
      </svg>
    </button>
  </div>
  <ul id="notifPanelList" class="flex-1 overflow-y-auto divide-y divide-gray-100 p-2">
    <li class="p-4 text-gray-500 text-sm">No notifications</li>
  </ul>
</div>
<div id="notifPanelOverlay" class="fixed inset-0 bg-black bg-opacity-30 z-[99998] hidden" onclick="closeNotifPanel()"></div>
<!-- End notification panel -->

<!-- ...existing code... -->

<script>
// --- Notification Panel Logic ---
const notifPanelBtn = document.getElementById('notifPanelBtn');
const notifPanel = document.getElementById('notifPanel');
const notifPanelOverlay = document.getElementById('notifPanelOverlay');
const notifPanelCount = document.getElementById('notifPanelCount');
const notifPanelList = document.getElementById('notifPanelList');

function openNotifPanel() {
  notifPanel.style.transform = 'translateX(0)';
  notifPanelOverlay.classList.remove('hidden');
  document.body.style.overflow = 'hidden';
}

function closeNotifPanel() {
  notifPanel.style.transform = 'translateX(100%)';
  notifPanelOverlay.classList.add('hidden');
  document.body.style.overflow = '';
}

if (notifPanelBtn) {
  notifPanelBtn.addEventListener('click', openNotifPanel);
}
if (notifPanelOverlay) {
  notifPanelOverlay.addEventListener('click', closeNotifPanel);
}

// Fetch notifications and update panel
function fetchNotificationsPanel() {
  fetch('fetch_notifications.php')
    .then(response => response.json())
    .then(data => {
      notifPanelList.innerHTML = "";
      if (data.length > 0) {
        notifPanelCount.textContent = data.length;
        notifPanelCount.classList.remove("hidden");
        data.forEach(n => {
          const li = document.createElement('li');
          li.className = "p-4 text-sm text-gray-700 hover:bg-green-50 transition flex flex-col gap-1";
          const time = n.created_at ? new Date(n.created_at.replace(' ', 'T')).toLocaleString() : '';
          const title = n.title ? `<span class='font-semibold text-green-700'>${n.title}</span>` : '';
          li.innerHTML = `
            <div class="flex items-center gap-2">
              <div class="w-2 h-2 rounded-full bg-green-600 flex-shrink-0"></div>
              <div class="flex-1 min-w-0">
                <div>${title}${title && n.message ? ': ' : ''}${(n.message||'')}</div>
                <div class="text-xs text-gray-400 mt-0.5">${time}</div>
              </div>
              <button class="ml-2 text-gray-400 hover:text-red-600 transition" title="Dismiss" onclick="this.parentElement.parentElement.remove();">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <line x1="18" y1="6" x2="6" y2="18"></line>
                  <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
              </button>
            </div>
          `;
          notifPanelList.appendChild(li);
        });
      } else {
        notifPanelCount.classList.add("hidden");
        notifPanelList.innerHTML = `<li class="p-4 text-gray-500 text-sm">No new notifications</li>`;
      }
    })
    .catch(err => console.error("Error fetching notifications:", err));
}

setInterval(fetchNotificationsPanel, 10000);
fetchNotificationsPanel();

// Close panel on Escape
document.addEventListener('keydown', function(e){
  if (e.key === 'Escape' && notifPanelOverlay && !notifPanelOverlay.classList.contains('hidden')) {
    closeNotifPanel();
  }
});
</script>

<!-- ...existing code... -->

  <!-- Dashboard Grid: Events Left / Bookings Right -->
  <div class="grid md:grid-cols-2 gap-6">

    <!-- Events Column -->
    <div>
      <!-- Upcoming Academic Events -->
      <div class="fade-in" id="academicSection">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-2xl font-semibold text-gray-800">Upcoming Academic Events</h2>
          <?php if (count($academicEvents) > 1): ?>
          <div class="flex gap-2">
            <button onclick="scrollCarousel('academic', -1)" class="p-2 rounded-full bg-green-100 hover:bg-green-200 transition text-green-700">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15,18 9,12 15,6"></polyline>
              </svg>
            </button>
            <button onclick="scrollCarousel('academic', 1)" class="p-2 rounded-full bg-green-100 hover:bg-green-200 transition text-green-700">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="9,6 15,12 9,18"></polyline>
              </svg>
            </button>
          </div>
          <?php endif; ?>
        </div>
        <?php if (!empty($academicEvents)): ?>
        <div class="relative overflow-hidden">
          <div id="academicCarousel" class="flex transition-transform duration-300 ease-in-out gap-4" style="transform: translateX(0px)">
            <?php foreach($academicEvents as $event): ?>
            <div class="flex-shrink-0 w-full bg-white rounded-xl shadow hover:shadow-lg transition overflow-hidden relative">
              <div class="h-36 bg-gray-100">
                <?php 
                  require_once __DIR__ . '/../includes/path_helpers.php';
                  $imgSrc = !empty($event['image']) ? event_image_src_from_db($event['image']) : null;
                  $imgFs  = $imgSrc ? event_image_filesystem_path($imgSrc) : null;
                ?>
                <?php if ($imgSrc && $imgFs && file_exists($imgFs)): ?>
                  <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Event" class="w-full h-full object-cover">
                <?php endif; ?>
              </div>
              <?php 
                $now = new DateTime('now');
                $startDateStr = (!empty($event['date']) && $event['date'] !== '0000-00-00') ? $event['date'] : ($event['date_from'] ?? null);
                $endDateStr = (!empty($event['date']) && $event['date'] !== '0000-00-00') ? $event['date'] : (!empty($event['date_to']) && $event['date_to'] !== '0000-00-00' ? $event['date_to'] : ($event['date_from'] ?? null));
                $startTimeStr = !empty($event['start_time']) ? $event['start_time'] : '00:00:00';
                $endTimeStr = !empty($event['end_time']) ? $event['end_time'] : ( !empty($event['start_time']) ? $event['start_time'] : '23:59:59');
                if (preg_match('/^\d{2}:\d{2}$/', $startTimeStr)) { $startTimeStr .= ':00'; }
                if (preg_match('/^\d{2}:\d{2}$/', $endTimeStr)) { $endTimeStr .= ':00'; }
                $sdt = $startDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $startDateStr.' '.$startTimeStr) : null;
                if(!$sdt && $startDateStr){ $sdt = DateTime::createFromFormat('Y-m-d', $startDateStr); if($sdt){ $sdt->setTime(0,0,0);} }
                $edt = $endDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $endDateStr.' '.$endTimeStr) : null;
                if(!$edt && $endDateStr){ $edt = DateTime::createFromFormat('Y-m-d', $endDateStr); if($edt){ $edt->setTime(23,59,59);} }
                $isOngoing = ($sdt && $edt && $now >= $sdt && $now <= $edt);
              ?>
              <?php if ($isOngoing): ?>
                <span class="absolute top-2 right-2 bg-emerald-600 text-white text-xs font-semibold px-2 py-0.5 rounded">Ongoing</span>
              <?php endif; ?>
              <div class="p-4">
                <div class="flex items-center justify-between mb-1">
                  <h3 class="text-md font-semibold text-gray-800 truncate">
                    <a href="javascript:void(0)" onclick="openEventModal(<?= (int)$event['id'] ?>)" class="hover:underline text-green-700" role="button">
                      <?= htmlspecialchars($event['name']) ?>
                    </a>
                  </h3>
                  <?php if(!empty($event['start_time'])): ?>
                    <span class="text-gray-500 text-xs ml-2 shrink-0"><?= date('h:i A', strtotime($event['start_time'])) ?></span>
                  <?php endif; ?>
                </div>
                <?php 
                  // Get card subtitle from extras, fallback to description
                  $cardSubtitle = '';
                  if (!empty($event['extras'])) {
                    $extras = json_decode($event['extras'], true);
                    $cardSubtitle = $extras['card_subtitle'] ?? '';
                  }
                  $displayText = !empty($cardSubtitle) ? $cardSubtitle : $event['description'];
                ?>
                <?php if (!empty($displayText)): ?>
                  <p class="text-gray-600 text-sm line-clamp-2"><?= htmlspecialchars($displayText) ?></p>
                <?php endif; ?>
                <?php if (!empty($event['grade_level'])): ?>
                  <p class="text-gray-500 text-xs mt-1">Grade Level: <?= htmlspecialchars($event['grade_level']) ?></p>
                <?php endif; ?>
                <div class="mt-3 flex justify-end">
                  <button onclick="openEventModal(<?= (int)$event['id'] ?>)" class="px-3 py-1.5 rounded-md bg-green-600 text-white text-xs font-semibold hover:bg-green-700 transition">
                    Learn more
                  </button>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php if (count($academicEvents) > 1): ?>
          <div class="flex justify-center mt-4 gap-2">
            <?php for($i = 0; $i < count($academicEvents); $i++): ?>
            <button onclick="goToSlide('academic', <?= $i ?>)" class="w-2 h-2 rounded-full bg-gray-300 hover:bg-green-500 transition academic-dot <?= $i === 0 ? 'bg-green-600' : '' ?>"></button>
            <?php endfor; ?>
          </div>
          <?php endif; ?>
        </div>
        <?php else: ?>
          <p class="text-gray-500">No upcoming academic events.</p>
        <?php endif; ?>
      </div>

      <!-- Campus Events (Non-academic) -->
      <div class="fade-in mt-10" id="nonAcademicSection">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-2xl font-semibold text-gray-800">Campus Events</h2>
          <?php if (count($nonAcademicEvents) > 1): ?>
          <div class="flex gap-2">
            <button onclick="scrollCarousel('nonacademic', -1)" class="p-2 rounded-full bg-green-100 hover:bg-green-200 transition text-green-700">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15,18 9,12 15,6"></polyline>
              </svg>
            </button>
            <button onclick="scrollCarousel('nonacademic', 1)" class="p-2 rounded-full bg-green-100 hover:bg-green-200 transition text-green-700">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="9,6 15,12 9,18"></polyline>
              </svg>
            </button>
          </div>
          <?php endif; ?>
        </div>
        <?php if (!empty($nonAcademicEvents)): ?>
        <div class="relative overflow-hidden">
          <div id="nonacademicCarousel" class="flex transition-transform duration-300 ease-in-out gap-4" style="transform: translateX(0px)">
            <?php foreach($nonAcademicEvents as $ev): ?>
            <div class="flex-shrink-0 w-full bg-white rounded-xl shadow hover:shadow-lg transition overflow-hidden relative">
              <div class="h-36 bg-gray-100">
                <?php 
                  require_once __DIR__ . '/../includes/path_helpers.php';
                  $imgSrc = !empty($ev['image']) ? event_image_src_from_db($ev['image']) : null;
                  $imgFs  = $imgSrc ? event_image_filesystem_path($imgSrc) : null;
                ?>
                <?php if ($imgSrc && $imgFs && file_exists($imgFs)): ?>
                  <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Event" class="w-full h-full object-cover">
                <?php endif; ?>
              </div>
              <?php 
                $now = new DateTime('now');
                $startDateStr = ($ev['date'] ?? '') && $ev['date'] !== '0000-00-00' ? $ev['date'] : ($ev['date_from'] ?? null);
                $endDateStr = ($ev['date'] ?? '') && $ev['date'] !== '0000-00-00' ? $ev['date'] : ((!empty($ev['date_to']) && $ev['date_to'] !== '0000-00-00') ? $ev['date_to'] : ($ev['date_from'] ?? null));
                $startTimeStr = !empty($ev['start_time']) ? $ev['start_time'] : '00:00:00';
                $endTimeStr = !empty($ev['end_time']) ? $ev['end_time'] : ( !empty($ev['start_time']) ? $ev['start_time'] : '23:59:59');
                if (preg_match('/^\d{2}:\d{2}$/', $startTimeStr)) { $startTimeStr .= ':00'; }
                if (preg_match('/^\d{2}:\d{2}$/', $endTimeStr)) { $endTimeStr .= ':00'; }
                $sdt = $startDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $startDateStr.' '.$startTimeStr) : null;
                if(!$sdt && $startDateStr){ $sdt = DateTime::createFromFormat('Y-m-d', $startDateStr); if($sdt){ $sdt->setTime(0,0,0);} }
                $edt = $endDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $endDateStr.' '.$endTimeStr) : null;
                if(!$edt && $endDateStr){ $edt = DateTime::createFromFormat('Y-m-d', $endDateStr); if($edt){ $edt->setTime(23,59,59);} }
                $isOngoing = ($sdt && $edt && $now >= $sdt && $now <= $edt);
              ?>
              <?php if ($isOngoing): ?>
                <span class="absolute top-2 right-2 bg-emerald-600 text-white text-xs font-semibold px-2 py-0.5 rounded">Ongoing</span>
              <?php endif; ?>
              <div class="p-4">
                <div class="flex items-center justify-between mb-1">
                  <h3 class="text-md font-semibold text-gray-800 truncate">
                    <a href="javascript:void(0)" onclick="openEventModal(<?= (int)$ev['id'] ?>)" class="hover:underline text-green-700" role="button">
                      <?= htmlspecialchars($ev['name']) ?>
                    </a>
                  </h3>
                  <?php if(!empty($ev['start_time'])): ?>
                    <span class="text-gray-500 text-xs ml-2 shrink-0"><?= date('h:i A', strtotime($ev['start_time'])) ?></span>
                  <?php endif; ?>
                </div>
                <?php 
                  // Get card subtitle from extras, fallback to description
                  $cardSubtitle = '';
                  if (!empty($ev['extras'])) {
                    $extras = json_decode($ev['extras'], true);
                    $cardSubtitle = $extras['card_subtitle'] ?? '';
                  }
                  $displayText = !empty($cardSubtitle) ? $cardSubtitle : $ev['description'];
                ?>
                <?php if (!empty($displayText)): ?>
                <p class="text-gray-600 text-sm line-clamp-2"><?= htmlspecialchars($displayText) ?></p>
                <?php endif; ?>
                <div class="mt-3 flex justify-end">
                  <button onclick="openEventModal(<?= (int)$ev['id'] ?>)" class="px-3 py-1.5 rounded-md bg-green-600 text-white text-xs font-semibold hover:bg-green-700 transition">Learn more</button>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php if (count($nonAcademicEvents) > 1): ?>
          <div class="flex justify-center mt-4 gap-2">
            <?php for($i = 0; $i < count($nonAcademicEvents); $i++): ?>
            <button onclick="goToSlide('nonacademic', <?= $i ?>)" class="w-2 h-2 rounded-full bg-gray-300 hover:bg-green-500 transition nonacademic-dot <?= $i === 0 ? 'bg-green-600' : '' ?>"></button>
            <?php endfor; ?>
          </div>
          <?php endif; ?>
        </div>
        <?php else: ?>
          <p class="text-gray-500">No campus events at this time.</p>
        <?php endif; ?>
      </div>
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

// ------------------ CAROUSEL FUNCTIONALITY ------------------
const carouselState = {
  academic: { currentIndex: 0, totalItems: <?= max(0, count($academicEvents)) ?> },
  nonacademic: { currentIndex: 0, totalItems: <?= max(0, count($nonAcademicEvents)) ?> }
};

function scrollCarousel(type, direction) {
  const carousel = document.getElementById(type + 'Carousel');
  const state = carouselState[type];
  
  if (!carousel || !state || state.totalItems <= 1) return;
  
  state.currentIndex += direction;
  
  // Loop around
  if (state.currentIndex >= state.totalItems) {
    state.currentIndex = 0;
  } else if (state.currentIndex < 0) {
    state.currentIndex = state.totalItems - 1;
  }
  
  updateCarouselPosition(type);
  updateDots(type);
}

function goToSlide(type, index) {
  const state = carouselState[type];
  if (!state) return;
  if (index >= 0 && index < state.totalItems) {
    state.currentIndex = index;
    updateCarouselPosition(type);
    updateDots(type);
  }
}

function updateCarouselPosition(type) {
  const carousel = document.getElementById(type + 'Carousel');
  const state = carouselState[type];
  if (!carousel || !state) return;
  const translateX = -state.currentIndex * 100;
  carousel.style.transform = `translateX(${translateX}%)`;
}

function updateDots(type) {
  const dots = document.querySelectorAll(`.${type}-dot`);
  const state = carouselState[type];
  if (!state) return;
  
  dots.forEach((dot, index) => {
    if (index === state.currentIndex) {
      dot.classList.remove('bg-gray-300');
      dot.classList.add('bg-green-600');
    } else {
      dot.classList.remove('bg-green-600');
      dot.classList.add('bg-gray-300');
    }
  });
}

// Auto-advance carousel every 5 seconds
function autoAdvanceCarousels() {
  if (carouselState.academic.totalItems > 1) {
    scrollCarousel('academic', 1);
  }
  if (carouselState.nonacademic.totalItems > 1) {
    scrollCarousel('nonacademic', 1);
  }
}

// Start auto-advance
let autoAdvanceInterval = setInterval(autoAdvanceCarousels, 5000);

// Pause auto-advance on hover
document.addEventListener('DOMContentLoaded', function() {
  const academicSection = document.getElementById('academicSection');
  const nonAcademicSection = document.getElementById('nonAcademicSection');
  
  [academicSection, nonAcademicSection].forEach(section => {
    if (section) {
      section.addEventListener('mouseenter', () => {
        clearInterval(autoAdvanceInterval);
      });
      
      section.addEventListener('mouseleave', () => {
        autoAdvanceInterval = setInterval(autoAdvanceCarousels, 5000);
      });
    }
  });
});

// Touch/swipe support for mobile
let touchStartX = 0;
let touchEndX = 0;

function handleTouchStart(e) {
  touchStartX = e.touches[0].clientX;
}

function handleTouchEnd(e, type) {
  touchEndX = e.changedTouches[0].clientX;
  const difference = touchStartX - touchEndX;
  
  if (Math.abs(difference) > 50) { // Minimum swipe distance
    if (difference > 0) {
      scrollCarousel(type, 1); // Swipe left - next slide
    } else {
      scrollCarousel(type, -1); // Swipe right - previous slide
    }
  }
}

// Add touch listeners when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
  const academicCarousel = document.getElementById('academicCarousel');
  const nonAcademicCarousel = document.getElementById('nonacademicCarousel');
  
  if (academicCarousel) {
    academicCarousel.addEventListener('touchstart', handleTouchStart, { passive: true });
    academicCarousel.addEventListener('touchend', (e) => handleTouchEnd(e, 'academic'), { passive: true });
  }
  
  if (nonAcademicCarousel) {
    nonAcademicCarousel.addEventListener('touchstart', handleTouchStart, { passive: true });
    nonAcademicCarousel.addEventListener('touchend', (e) => handleTouchEnd(e, 'nonacademic'), { passive: true });
  }
});

// ------------------ EVENT MODAL ------------------
async function openEventModal(id){
  try{
    let modal = document.getElementById('eventModalBackdrop');
    if(!modal){
      // Lazy-create modal if DOMContentLoaded hook didn't run yet
      modal = document.createElement('div');
      modal.id = 'eventModalBackdrop';
      modal.className = 'event-modal-backdrop';
      modal.innerHTML = '\
        <div class="event-modal">\
          <div class="modal-header">\
            <div class="modal-header-content">\
              <h4 class="modal-title" id="evTitle">Event Details</h4>\
              <button class="modal-close" onclick="closeEventModal()" aria-label="Close">\
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">\
                  <line x1="18" y1="6" x2="6" y2="18"></line>\
                  <line x1="6" y1="6" x2="18" y2="18"></line>\
                </svg>\
              </button>\
            </div>\
          </div>\
          <div class="modal-body" id="evBody">\
            <div class="text-center">\
              <div class="spinner"></div>\
              <p class="mt-2 text-gray-500">Loading event details...</p>\
            </div>\
          </div>\
        </div>';
      document.body.appendChild(modal);
      modal.addEventListener('click', function(e){ if(e.target === modal){ closeEventModal(); }});
      document.addEventListener('keydown', function(e){ if(e.key === 'Escape' && modal.style.display === 'flex'){ closeEventModal(); }});
    }
    const body = document.getElementById('evBody');
    const title = document.getElementById('evTitle');
    modal.style.display='flex';
    document.body.style.overflow='hidden';
    body.innerHTML = '<div class="text-center"><div class="spinner"></div><p class="mt-2 text-gray-500">Loading event details...</p></div>';
    const res = await fetch('../api/get_event.php?id='+encodeURIComponent(id), { credentials: 'same-origin' });
    let data = null;
    try { data = await res.json(); } catch(_) { data = null; }
    if(!res.ok || !data || data.success !== true){
      body.innerHTML = '<div class="text-center text-sm text-gray-600">Failed to load event details. Please refresh and try again.</div>';
      return;
    }
    const e = data.event;
    title.textContent = e.name;
    const dateRange = (e.date && e.date!=='0000-00-00')
      ? new Date(e.date).toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'})
      : (e.date_from
          ? new Date(e.date_from).toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'}) + ((e.date_to && e.date_to!=='0000-00-00') ? ' - ' + new Date(e.date_to).toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'}) : '')
          : 'Date to be announced');
    const time = e.start_time ? new Date('1970-01-01T'+e.start_time).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}) : '';
    const end  = e.end_time   ? new Date('1970-01-01T'+e.end_time).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}) : '';
    const img = e.extras.banner_image || e.image || e.extras.card_image;
    const imgHtml = img ? '<div class="event-image-container"><img src="'+img+'" class="event-modal-image" alt="Event Image"></div>' : '';
    const content = '\
      '+imgHtml+'\
      <div class="event-details">\
        <div class="event-meta mb-3">\
          <span class="event-type-badge">'+e.event_type+'</span>\
          '+(e.grade_level ? '<span class="grade-level-badge">'+e.grade_level+'</span>' : '')+'\
        </div>\
        <div class="event-datetime mb-3">\
          <div class="datetime-item">\
            <svg class="datetime-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>\
            <span class="fw-bold">'+dateRange+'</span>\
          </div>\
          '+(time ? '<div class="datetime-item">\
            <svg class="datetime-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12,6 12,12 16,14"></polyline></svg>\
            <span>'+time+(end ? ' - '+end : '')+'</span>\
          </div>' : '')+'\
        </div>\
        '+(e.description ? '<div class="event-description mb-4"><h6 class="section-title">Description</h6><p class="description-text">'+escapeHtml(e.description)+'</p></div>' : '')+'\
        <div class="event-info-grid">\
          '+(e.extras.location ? '<div class="info-card"><div class="info-icon">📍</div><div class="info-content"><h6>Location</h6><p>'+escapeHtml(e.extras.location)+'</p></div></div>' : '')+'\
          '+(e.extras.organizer ? '<div class="info-card"><div class="info-icon">👤</div><div class="info-content"><h6>Organizer</h6><p>'+escapeHtml(e.extras.organizer)+'</p></div></div>' : '')+'\
          '+(e.extras.speakers ? '<div class="info-card"><div class="info-icon">👥</div><div class="info-content"><h6>Speakers/Guests</h6><p>'+escapeHtml(e.extras.speakers)+'</p></div></div>' : '')+'\
          '+(e.extras.highlights ? '<div class="info-card full-width"><div class="info-icon">⭐</div><div class="info-content"><h6>Highlights</h6><div class="highlights-content">'+escapeHtml(e.extras.highlights).replace(/\n/g,'<br>')+'</div></div></div>' : '')+'\
        </div>\
        '+(e.extras.cta_text && e.extras.cta_link ? '<div class="event-cta mt-4"><a class="btn btn-success btn-lg px-4" href="'+e.extras.cta_link+'" target="_blank" rel="noopener">'+escapeHtml(e.extras.cta_text)+'</a></div>' : '')+'\
      </div>';
    body.innerHTML = content;
  }catch(err){ window.location.href = '../event_details.php?id='+id; }
}

function closeEventModal(){
  var el = document.getElementById('eventModalBackdrop');
  if(el){ el.style.display='none'; document.body.style.overflow='auto'; }
}

function escapeHtml(str){ 
  return (str||'').replace(/[&<>"']/g, s=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[s])); 
}

// Create modal on page load
document.addEventListener('DOMContentLoaded', function(){
  let div = document.getElementById('eventModalBackdrop');
  if(!div){
    div = document.createElement('div');
    div.id = 'eventModalBackdrop';
    div.className = 'event-modal-backdrop';
    div.innerHTML = '\
      <div class="event-modal">\
        <div class="modal-header">\
          <div class="modal-header-content">\
            <h4 class="modal-title" id="evTitle">Event Details</h4>\
            <button class="modal-close" onclick="closeEventModal()" aria-label="Close">\
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">\
                <line x1="18" y1="6" x2="6" y2="18"></line>\
                <line x1="6" y1="6" x2="18" y2="18"></line>\
              </svg>\
            </button>\
          </div>\
        </div>\
        <div class="modal-body" id="evBody">\
          <div class="text-center">\
            <div class="spinner"></div>\
            <p class="mt-2 text-gray-500">Loading event details...</p>\
          </div>\
        </div>\
      </div>';
    document.body.appendChild(div);
    div.addEventListener('click', function(e){ if(e.target === div){ closeEventModal(); }});
    document.addEventListener('keydown', function(e){ if(e.key === 'Escape' && div.style.display === 'flex'){ closeEventModal(); }});
  }
});
</script>

<!-- Enhanced shared modal styles -->
<style>
  .event-modal-backdrop{position:fixed;inset:0;background-color:rgba(0,0,0,.6);display:none;justify-content:center;align-items:center;z-index:9999;padding:20px;backdrop-filter:blur(4px)}
  .event-modal{background:#fff;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.3);max-width:800px;width:100%;max-height:90vh;overflow:hidden;position:relative;animation:modalSlideIn .3s ease-out}
  @keyframes modalSlideIn{from{opacity:0;transform:translateY(-50px) scale(.95)}to{opacity:1;transform:translateY(0) scale(1)}}
  .event-modal .modal-header{background:linear-gradient(135deg,#006747 0%,#004d36 100%);color:#fff;padding:0;border:none}
  .event-modal .modal-header-content{display:flex;justify-content:space-between;align-items:center;padding:20px 24px}
  .event-modal .modal-title{margin:0;font-size:1.5rem;font-weight:600;color:#fff}
  .event-modal .modal-close{background:none;border:none;color:#fff;cursor:pointer;padding:8px;border-radius:8px;transition:background-color .2s ease;display:flex;align-items:center;justify-content:center}
  .event-modal .modal-close:hover{background-color:rgba(255,255,255,.1)}
  .event-modal .modal-body{padding:24px;max-height:calc(90vh - 80px);overflow-y:auto}
  .event-image-container{margin-bottom:20px;border-radius:12px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,.1)}
  .event-modal-image{width:100%;height:250px;object-fit:cover;display:block}
  .event-meta{display:flex;gap:12px;flex-wrap:wrap}
  .event-type-badge{background:#e8f5e8;color:#006747;padding:6px 12px;border-radius:20px;font-size:.875rem;font-weight:500;border:1px solid #c3e6c3}
  .grade-level-badge{background:#f0f8ff;color:#0066cc;padding:6px 12px;border-radius:20px;font-size:.875rem;font-weight:500;border:1px solid #b3d9ff}
  .event-datetime{display:flex;flex-direction:column;gap:8px}
  .datetime-item{display:flex;align-items:center;gap:12px;color:#555}
  .datetime-icon{color:#006747;flex-shrink:0}
  .section-title{color:#006747;font-weight:600;margin-bottom:12px;font-size:1.1rem}
  .description-text{line-height:1.6;color:#555;margin:0}
  .event-info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-top:20px}
  .info-card{background:#f8f9fa;border:1px solid #e9ecef;border-radius:12px;padding:20px;display:flex;gap:16px;transition:all .2s ease}
  .info-card:hover{box-shadow:0 4px 12px rgba(0,103,71,.1);border-color:#c3e6c3}
  .info-card.full-width{grid-column:1 / -1}
  .info-icon{color:#006747;flex-shrink:0;margin-top:2px}
  .info-content h6{color:#006747;font-weight:600;margin:0 0 8px 0;font-size:.95rem}
  .info-content p{color:#555;margin:0;line-height:1.5}
  .highlights-content{line-height:1.6;color:#555}
  .event-cta{text-align:center;padding-top:20px;border-top:1px solid #e9ecef}
  .event-cta .btn{background:linear-gradient(135deg,#006747 0%,#004d36 100%);border:none;border-radius:8px;font-weight:500;transition:all .2s ease;color:white;text-decoration:none;padding:12px 24px;display:inline-block}
  .event-cta .btn:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,103,71,.3)}
  .spinner{width:32px;height:32px;border:3px solid #c3e6c3;border-top-color:#006747;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto}
  @keyframes spin{to{transform:rotate(360deg)}}
</style>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>
