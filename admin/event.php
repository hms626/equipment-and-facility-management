<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/path_helpers.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['admin','faculty']);
date_default_timezone_set('Asia/Manila');

$conn->query("ALTER TABLE event ADD COLUMN IF NOT EXISTS department VARCHAR(50) NULL");
$conn->query("ALTER TABLE event ADD COLUMN IF NOT EXISTS program VARCHAR(50) NULL");

$events = $conn->query("SELECT * FROM event ORDER BY date DESC, date_from DESC");

$eventFacilitiesMap = [];
$resFac = $conn->query("SELECT ef.event_id, f.name FROM event_facilities ef JOIN facilities f ON f.id = ef.facility_id ORDER BY f.name ASC");
if ($resFac) {
    while ($r = $resFac->fetch_assoc()) {
        $eventFacilitiesMap[$r['event_id']][] = $r['name'];
    }
}

$eventEquipmentMap = [];
$resEq = $conn->query("SELECT ee.event_id, e.name, ee.quantity FROM event_equipment ee JOIN equipment e ON e.id = ee.equipment_id ORDER BY e.name ASC");
if ($resEq) {
    while ($r = $resEq->fetch_assoc()) {
        $eventEquipmentMap[$r['event_id']][] = $r['name'] . ' (' . (int)$r['quantity'] . ')';
    }
}

$facilities = [];
    // Gather facility booked dates from approved facility_bookings (use from_date/to_date)
    $result = $conn->query("SELECT f.id, f.name, f.image, f.capacity, f.floor, f.type,
                               COALESCE(GROUP_CONCAT(DISTINCT CONCAT(DATE_FORMAT(b.from_date,'%Y-%m-%d'),
                                 IF(b.to_date IS NOT NULL AND b.to_date <> '0000-00-00' AND b.to_date <> b.from_date, CONCAT('|',DATE_FORMAT(b.to_date,'%Y-%m-%d')),'')) SEPARATOR ','), '') AS booked_dates
                        FROM facilities f
                        LEFT JOIN (
                          SELECT facility_id, from_date, to_date FROM facility_bookings WHERE status = 'Approved'
                          UNION ALL
                          SELECT item_id AS facility_id, from_date, to_date FROM walkin_bookings WHERE booking_type = 'facility' AND (status = 'Walk-in' OR status = 'Borrowed')
                        ) b
                          ON b.facility_id = f.id
                        GROUP BY f.id, f.name, f.image, f.capacity, f.floor, f.type
                        ORDER BY f.name ASC");
while ($row = $result->fetch_assoc()) {
    $facilities[$row['id']] = [
        'name' => $row['name'],
        'image' => $row['image'],
        'capacity' => $row['capacity'],
        'floor' => $row['floor'],
        'type' => $row['type'],
        'booked_dates' => $row['booked_dates'],
    ];
}

$equipment = [];
// Compute equipment availability by subtracting approved equipment_bookings and event allocations
$eqSql = "SELECT e.id, e.name, e.quantity AS stock, e.image, e.equipment_type,
      GREATEST(
        e.quantity
        - COALESCE((SELECT SUM(b.quantity) FROM equipment_bookings b WHERE b.equipment_id = e.id AND b.status = 'Approved'),0)
        - COALESCE((SELECT SUM(ee.quantity) FROM event_equipment ee JOIN event ev ON ev.id = ee.event_id WHERE ee.equipment_id = e.id AND ev.status IN ('Upcoming','Ongoing')),0)
        - COALESCE((SELECT SUM(w.quantity) FROM walkin_bookings w WHERE w.item_id = e.id AND w.booking_type = 'equipment' AND (w.status = 'Walk-in' OR (w.status = 'Borrowed' AND w.equipment_status = 'Borrowed'))),0)
        - COALESCE(e.damaged_count,0)
        - COALESCE(e.lost_count,0)
      ,0) AS available
      FROM equipment e ORDER BY e.name ASC";
$result = $conn->query($eqSql);
while ($row = $result->fetch_assoc()) {
  $equipment[$row['id']] = [
    'name' => $row['name'],
    'stock' => (int)$row['stock'],
    'available' => (int)$row['available'],
    'image' => $row['image'],
    'type' => $row['equipment_type'],
  ];
}

$roles = $gradeLevels = $programs = $departments = [];

function checkStmt($stmt, $query) {
    global $conn;
    if (!$stmt) {
        die("SQL Error: " . $query . " - " . $conn->error);
    }
}

$stmt = $conn->prepare("SELECT DISTINCT role FROM users");
checkStmt($stmt, "SELECT DISTINCT role FROM users");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $roles[] = $row['role'];
}
$stmt->close();

$stmt = $conn->prepare("SELECT DISTINCT grade_level FROM users");
checkStmt($stmt, "SELECT DISTINCT grade_level FROM users");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $gradeLevels[] = $row['grade_level'];
}
$stmt->close();

$stmt = $conn->prepare("SELECT DISTINCT program FROM users");
checkStmt($stmt, "SELECT DISTINCT program FROM users");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $programs[] = $row['program'];
}
$stmt->close();

$stmt = $conn->prepare("SELECT DISTINCT department FROM users");
checkStmt($stmt, "SELECT DISTINCT department FROM users");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $departments[] = $row['department'];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>EFMS | Admin Events</title>
  <link rel="icon" type="image/png" href="../assets/logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Poppins', sans-serif; }
    .modal-center { display: flex; align-items: center; justify-content: center; }
  /* Ensure full height and width layout */
html, body {
  height: 100%;
  width: 100%;
  margin: 0;
  padding: 0;
  overflow-x: hidden;
}

body { 
  display: block;
}

/* Main content fills remaining space */
main {
  min-height: 100vh;
  box-sizing: border-box;
  margin: 0;
}
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="bg-gray-100 min-h-screen p-6 w-full">
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">Manage Events</h1>
        <p class="text-gray-600 text-sm mt-1">Create, edit, and manage academic and non-academic events</p>
      </div>
      <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
        </svg>
        Refresh
      </button>
    </div>
  </div>

  <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between mb-6">
    <div class="flex flex-col md:flex-row gap-2 md:items-center w-full md:w-auto">
      <div class="flex items-center gap-2 w-full md:w-72">
        <input id="searchInput" type="text" placeholder="Search title or description" class="w-full border rounded-lg px-3 py-2" oninput="applyFilters()">
      </div>
      <select id="filterType" class="border rounded-lg px-3 py-2" onchange="applyFilters()">
        <option value="">All types</option>
        <option value="Academic">Academic</option>
        <option value="Non-academic">Non-academic</option>
      </select>
      <select id="filterGrade" class="border rounded-lg px-3 py-2" onchange="applyFilters()">
        <option value="">All levels</option>
        <option value="K-12">K-12</option>
        <option value="TED">TED</option>
        <option value="All">All</option>
      </select>
      <select id="filterStatus" class="border rounded-lg px-3 py-2" onchange="applyFilters()">
        <option value="">All status</option>
        <option value="Upcoming">Upcoming</option>
        <option value="Ongoing">Ongoing</option>
        <option value="Completed">Completed</option>
      </select>
    </div>
    <div class="flex items-center gap-2 mt-3 md:mt-0">
      <button onclick="filterByStatus('Upcoming')" id="btnUpcoming" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors bg-amber-100 text-amber-700 border border-amber-300 hover:bg-amber-200">Upcoming</button>
      <button onclick="filterByStatus('Ongoing')" id="btnOngoing" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors bg-green-100 text-green-700 border border-green-300 hover:bg-green-200">Ongoing</button>
      <button onclick="filterByStatus('Completed')" id="btnCompleted" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors bg-gray-100 text-gray-700 border border-gray-300 hover:bg-gray-200">Completed</button>
      <button onclick="filterByStatus('')" id="btnAll" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors bg-gray-200 text-gray-700 border border-gray-300 hover:bg-gray-300">All</button>
    </div>
  </div>

  <div class="bg-white rounded-xl shadow p-4 overflow-x-auto">
    <div class="sticky top-0 bg-white/90 backdrop-blur border-b px-2 py-2 flex items-center gap-2 z-10">
      <div class="ml-auto flex items-center gap-2 text-sm">
        <button onclick="location.reload()" class="px-3 py-1.5 rounded-lg bg-amber-500 text-white flex items-center gap-2"><i data-lucide="refresh-cw" class="w-4 h-4"></i>Refresh</button>
        <button onclick="openModal('add')" class="px-3 py-1.5 rounded-lg bg-green-600 text-white flex items-center gap-2"><i data-lucide="plus" class="w-4 h-4"></i>Add Event</button>
      </div>
    </div>
    <table class="w-full text-sm text-left border-collapse" id="eventsTable">
      <thead class="sticky top-[42px] bg-gray-100 z-10">
        <tr class="text-green-700">
          <th class="px-4 py-2">Event Name</th>
          <th class="px-4 py-2">Type</th>
          <th class="px-4 py-2">Date Range</th>
          <th class="px-4 py-2">Time Range</th>
          <th class="px-4 py-2">Status</th>
          <th class="px-4 py-2">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php while($row = $events->fetch_assoc()): ?>
        <?php
          $now = new DateTime('now');
          $startDateStr = (!empty($row['date']) && $row['date'] !== '0000-00-00') ? $row['date'] : ($row['date_from'] ?? null);
          $endDateStr = (!empty($row['date']) && $row['date'] !== '0000-00-00') ? $row['date'] : (!empty($row['date_to']) && $row['date_to'] !== '0000-00-00' ? $row['date_to'] : ($row['date_from'] ?? null));
          $startTimeStr = !empty($row['start_time']) ? $row['start_time'] : '00:00:00';
          $endTimeStr = !empty($row['end_time']) ? $row['end_time'] : (!empty($row['start_time']) ? $row['start_time'] : '23:59:59');
          if (preg_match('/^\d{2}:\d{2}$/', $startTimeStr)) { $startTimeStr .= ':00'; }
          if (preg_match('/^\d{2}:\d{2}$/', $endTimeStr)) { $endTimeStr .= ':00'; }
          $startDt = $startDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $startDateStr.' '.$startTimeStr) : null;
          if(!$startDt && $startDateStr){ $startDt = DateTime::createFromFormat('Y-m-d', $startDateStr); if($startDt){ $startDt->setTime(0,0,0);} }
          $endDt = $endDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $endDateStr.' '.$endTimeStr) : null;
          if(!$endDt && $endDateStr){ $endDt = DateTime::createFromFormat('Y-m-d', $endDateStr); if($endDt){ $endDt->setTime(23,59,59);} }
          $computedStatus = 'Upcoming';
          if ($startDt && $endDt) {
            if ($now < $startDt) { $computedStatus = 'Upcoming'; }
            elseif ($now > $endDt) { $computedStatus = 'Completed'; }
            else { $computedStatus = 'Ongoing'; }
          }
        ?>
        <tr class="border-t" data-type="<?= htmlspecialchars($row['event_type']) ?>" data-grade="<?= htmlspecialchars($row['grade_level']) ?>" data-status="<?= htmlspecialchars($computedStatus) ?>" data-text="<?= htmlspecialchars(strtolower($row['name'] . ' ' . ($row['department'] ?? '') . ' ' . ($row['program'] ?? ''))) ?>">
          <td class="px-4 py-2 font-semibold text-gray-800 truncate" title="<?= htmlspecialchars($row['name']) ?>"><?= htmlspecialchars($row['name']) ?></td>
          <td class="px-4 py-2">
            <?php $type = htmlspecialchars($row['event_type']); $typeCls = $type==='Academic' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700'; ?>
            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold <?= $typeCls ?>"><?= $type ?></span>
          </td>
          <td class="px-4 py-2">
            <?php
            if (!empty($row['date']) && $row['date'] != "0000-00-00") {
                echo date("M d, Y", strtotime($row['date']));
            } elseif (!empty($row['date_from']) && !empty($row['date_to'])) {
                echo date("M d, Y", strtotime($row['date_from'])) . " - " . date("M d, Y", strtotime($row['date_to']));
            } else {
                echo "N/A";
            }
            ?>
          </td>
          <td class="px-4 py-2" title="<?= htmlspecialchars(($row['start_time']?:'') . ' - ' . ($row['end_time']?:'')) ?>">
            <?php
              $st = $row['start_time'] ? date("h:i A", strtotime($row['start_time'])) : '';
              $et = $row['end_time'] ? date("h:i A", strtotime($row['end_time'])) : '';
              echo ($st || $et) ? trim($st . ($et ? ' - ' . $et : '')) : 'N/A';
            ?>
          </td>
          <td class="px-4 py-2">
            <?php 
              $status = htmlspecialchars($computedStatus);
              $statusCls = $status==='Upcoming' ? 'bg-amber-100 text-amber-700' : ($status==='Ongoing' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700');
            ?>
            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold <?= $statusCls ?>"><?= $status ?></span>
          </td>
          <td class="px-4 py-2 relative">
            <div class="flex items-center gap-2">
              <button type="button" onclick='viewEvent(<?= json_encode($row) ?>)' class="px-3 py-1.5 rounded-md bg-blue-600 text-white text-xs hover:bg-blue-700 transition flex items-center gap-1">
                <i data-lucide="eye" class="w-3 h-3"></i> View
              </button>
              <button type="button" onclick="toggleManageMenu(this)" class="px-3 py-1.5 rounded-md bg-green-600 text-white text-xs hover:bg-green-700 transition flex items-center gap-1">
                <i data-lucide="settings" class="w-3 h-3"></i> Manage
              </button>
              <div class="hidden absolute z-10 mt-8 right-0 w-44 bg-white border rounded shadow-lg manage-menu">
                <button class="w-full text-left px-3 py-2 hover:bg-gray-100 flex items-center gap-2" onclick='document.querySelectorAll(".manage-menu").forEach(m => m.classList.add("hidden")); openModal("edit", <?= json_encode($row) ?>)'>
                  <i data-lucide="edit" class="w-4 h-4"></i> Edit Event
                </button>
                <button class="w-full text-left px-3 py-2 hover:bg-gray-100 flex items-center gap-2" onclick='document.querySelectorAll(".manage-menu").forEach(m => m.classList.add("hidden")); deleteEvent(<?= (int)$row['id'] ?>)'>
                  <i data-lucide="trash-2" class="w-4 h-4"></i> Delete Event
                </button>
                <button class="w-full text-left px-3 py-2 hover:bg-gray-100 flex items-center gap-2" onclick='document.querySelectorAll(".manage-menu").forEach(m => m.classList.add("hidden")); window.location.href="generate_report.php?event_id=<?= (int)$row['id'] ?>"'>
                  <i data-lucide="download" class="w-4 h-4"></i> Export Info
                </button>
                <button class="w-full text-left px-3 py-2 hover:bg-gray-100 flex items-center gap-2" onclick='document.querySelectorAll(".manage-menu").forEach(m => m.classList.add("hidden")); window.location.href="add_event.php?duplicate_id=<?= (int)$row['id'] ?>"'>
                  <i data-lucide="copy" class="w-4 h-4"></i> Duplicate
                </button>
              </div>
            </div>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</main>

<style>
.efms-modal-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.55);display:none;align-items:center;justify-content:center;z-index:1050}
.efms-modal-backdrop.show{display:flex}
.efms-modal{background:#ffffff;border-radius:16px;width:96%;max-width:720px;box-shadow:0 20px 50px rgba(0,0,0,.25);overflow:hidden}
.efms-modal__header{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;background:linear-gradient(90deg,#117a37,#1f9d55);color:#fff}
.efms-modal__title{font-weight:600;font-size:18px}
.efms-modal__close{border:0;background:transparent;color:rgba(255,255,255,.9);font-size:20px;cursor:pointer}
.efms-modal__body{padding:18px}
.efms-modal__footer{display:flex;justify-content:flex-end;gap:10px;padding:12px 18px;background:#f5f7f9}
.btn{display:inline-flex;align-items:center;justify-content:center;border-radius:10px;padding:10px 14px;font-weight:600;border:0;cursor:pointer}
.btn-primary{background:#16a34a;color:#fff}
.btn-primary:hover{background:#15803d}
.btn-secondary{background:#e5e7eb;color:#111827}
.btn-secondary:hover{background:#d1d5db}
</style>
<script>
function toggleManageMenu(btn){
  const wrap = btn.parentElement;
  const menu = wrap.querySelector('.manage-menu');
  document.querySelectorAll('.manage-menu').forEach(m => { if (m !== menu) m.classList.add('hidden'); });
  menu.classList.toggle('hidden');
  function onDoc(e){ if(!e.target.closest('.manage-menu') && !e.target.closest('button')){ menu.classList.add('hidden'); document.removeEventListener('click', onDoc); } }
  setTimeout(()=>document.addEventListener('click', onDoc),0);
}

function filterByStatus(status){
  // Update filter dropdown
  const filterStatus = document.getElementById('filterStatus');
  if(filterStatus) filterStatus.value = status;
  
  // Update button states
  document.getElementById('btnUpcoming').classList.remove('bg-amber-600', 'text-white');
  document.getElementById('btnUpcoming').classList.add('bg-amber-100', 'text-amber-700', 'border-amber-300');
  document.getElementById('btnOngoing').classList.remove('bg-green-600', 'text-white');
  document.getElementById('btnOngoing').classList.add('bg-green-100', 'text-green-700', 'border-green-300');
  document.getElementById('btnCompleted').classList.remove('bg-gray-600', 'text-white');
  document.getElementById('btnCompleted').classList.add('bg-gray-100', 'text-gray-700', 'border-gray-300');
  document.getElementById('btnAll').classList.remove('bg-gray-600', 'text-white');
  document.getElementById('btnAll').classList.add('bg-gray-200', 'text-gray-700', 'border-gray-300');
  
  if(status === 'Upcoming'){
    document.getElementById('btnUpcoming').classList.remove('bg-amber-100', 'text-amber-700', 'border-amber-300');
    document.getElementById('btnUpcoming').classList.add('bg-amber-600', 'text-white');
  } else if(status === 'Ongoing'){
    document.getElementById('btnOngoing').classList.remove('bg-green-100', 'text-green-700', 'border-green-300');
    document.getElementById('btnOngoing').classList.add('bg-green-600', 'text-white');
  } else if(status === 'Completed'){
    document.getElementById('btnCompleted').classList.remove('bg-gray-100', 'text-gray-700', 'border-gray-300');
    document.getElementById('btnCompleted').classList.add('bg-gray-600', 'text-white');
  } else {
    document.getElementById('btnAll').classList.remove('bg-gray-200', 'text-gray-700', 'border-gray-300');
    document.getElementById('btnAll').classList.add('bg-gray-600', 'text-white');
  }
  
  // Apply filters
  applyFilters();
}
</script>

<div id="eventModal" class="efms-modal-backdrop hidden">
  <div class="efms-modal" style="max-width:1024px;width:96%">
    <div class="efms-modal__header">
      <div id="modalTitle" class="efms-modal__title">Add Event</div>
      <button type="button" onclick="closeModal()" class="efms-modal__close">✕</button>
    </div>
    <div class="efms-modal__body" style="max-height:70vh;overflow:auto">
      <form id="eventForm" action="functions/add_event.php" method="POST" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="id" id="event_id">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-semibold">Title</label>
            <input type="text" name="title" id="title" class="w-full border rounded-lg px-3 py-2" required>
          </div>
          <div>
            <label class="block text-sm font-semibold">Event Type</label>
            <select name="event_type" id="event_type" class="w-full border rounded-lg px-3 py-2" required>
              <option value="">-- Select --</option>
              <option value="Academic">Academic</option>
              <option value="Non-academic">Non-academic</option>
            </select>
          </div>
          <div class="md:col-span-2">
            <label class="block text-sm font-semibold">Description</label>
            <textarea name="description" id="description" rows="3" class="w-full border rounded-lg px-3 py-2" required></textarea>
          </div>
          <div>
            <label class="block text-sm font-semibold">Date From</label>
            <input type="date" name="date_from" id="date_from" class="w-full border rounded-lg px-3 py-2">
          </div>
          <div>
            <label class="block text-sm font-offsetof">Date To</label>
            <input type="date" name="date_to" id="date_to" class="w-full border rounded-lg px-3 py-2">
          </div>
          <div>
            <label class="block text-sm font-semibold">Start Time</label>
            <input type="time" name="time_start" id="time_start" class="w-full border rounded-lg px-3 py-2">
          </div>
          <div>
            <label class="block text-sm font-semibold">End Time</label>
            <input type="time" name="time_end" id="time_end" class="w-full border rounded-lg px-3 py-2">
          </div>
          <div class="md:col-span-2">
            <div class="flex items-center justify-between mb-2">
              <label class="block text-sm font-semibold">Facilities</label>
              <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" id="toggleFacilities" class="w-4 h-4">
                <span>Use Facilities</span>
              </label>
            </div>
            <div id="facilitySection" class="space-y-3 hidden">
              <input type="text" id="facilitySearch" class="w-full border rounded-lg px-3 py-2" placeholder="Search facilities..." oninput="filterCards('facility')">
              <div id="facilityGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <?php foreach($facilities as $id => $f): ?>
                  <label class="block border rounded-xl overflow-hidden hover:shadow-md transition cursor-pointer facility-card border-gray-200" data-name="<?= htmlspecialchars(strtolower($f['name'])) ?>" data-booked="<?= htmlspecialchars($f['booked_dates']) ?>">
                    <input type="checkbox" name="facility_id[]" value="<?= $id ?>" class="hidden facility-cb">
                    <div class="relative h-28 bg-gray-100">
                      <?php if(!empty($f['image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($f['image']) ?>" alt="<?= htmlspecialchars($f['name']) ?>" class="w-full h-full object-cover">
                      <?php endif; ?>
                      <span class="absolute top-2 left-2 text-[10px] px-2 py-1 rounded-full bg-white/80 text-gray-700 font-semibold">Cap: <?= (int)$f['capacity'] ?></span>
                      <span class="select-badge hidden absolute top-2 right-2 bg-green-600 text-white text-[10px] font-semibold px-2 py-1 rounded-full">Selected ✓</span>
                    </div>
                    <div class="p-3">
                      <div class="text-sm font-semibold text-gray-800 truncate"><?= htmlspecialchars($f['name']) ?></div>
                      <?php if(!empty($f['type'])): ?>
                        <div class="mt-1 text-[11px] inline-block px-2 py-0.5 rounded-full bg-blue-100 text-blue-700"><?= htmlspecialchars($f['type']) ?></div>
                      <?php endif; ?>
                    </div>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <div class="md:col-span-2">
            <div class="flex items-center justify-between mb-2">
              <label class="block text-sm font-semibold">Equipment (with quantity)</label>
              <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" id="toggleEquipment" class="w-4 h-4">
                <span>Use Equipment</span>
              </label>
            </div>
            <div id="equipmentSection" class="space-y-3 hidden">
              <input type="text" id="equipmentSearch" class="w-full border rounded-lg px-3 py-2" placeholder="Search equipment..." oninput="filterCards('equipment')">
              <div id="equipmentGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <?php foreach($equipment as $id => $e): ?>
                  <div class="border rounded-xl overflow-hidden hover:shadow-md transition equipment-card border-gray-200" data-name="<?= htmlspecialchars(strtolower($e['name'])) ?>" data-available="<?= (int)$e['available'] ?>">
                    <div class="relative h-28 bg-gray-100">
                      <?php if(!empty($e['image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($e['image']) ?>" alt="<?= htmlspecialchars($e['name']) ?>" class="w-full h-full object-cover">
                      <?php endif; ?>
                      <span class="absolute top-2 left-2 text-[10px] px-2 py-1 rounded-full bg-green-600 text-white font-semibold">Avail: <?= (int)$e['available'] ?></span>
                      <?php if(!empty($e['type'])): ?>
                        <span class="absolute top-2 right-2 text-[10px] px-2 py-1 rounded-full bg-orange-100 text-orange-700 font-semibold"><?= htmlspecialchars($e['type']) ?></span>
                      <?php endif; ?>
                    </div>
                    <div class="p-3 flex items-center gap-2">
                      <input type="checkbox" name="equipment_ids[]" value="<?= $id ?>" class="w-4 h-4 equipment-checkbox" data-available="<?= (int)$e['available'] ?>">
                      <div class="flex-1 text-sm font-semibold text-gray-800 truncate"><?= htmlspecialchars($e['name']) ?></div>
                      <input type="number" name="equipment_qty[<?= $id ?>]" min="1" value="1" class="w-20 border rounded px-2 py-1 equipment-qty" disabled>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <div class="md:col-span-2">
            <label class="block text-sm font-semibold">Image</label>
            <div class="flex items-center gap-3">
              <input type="file" name="image" id="image" class="border rounded-lg px-3 py-2 w-full" accept="image/*">
              <img id="imagePreview" src="" alt="Preview" class="h-16 w-24 object-cover rounded border hidden" />
            </div>
          </div>
          <div class="md:col-span-2">
            <h3 class="text-sm font-bold text-gray-700 mb-2">Card Settings</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold">Card Subtitle</label>
                <input type="text" name="card_subtitle" id="card_subtitle" class="w-full border rounded-lg px-3 py-2" placeholder="Short subtitle (optional)">
              </div>
              <div>
                <label class="block text-sm font-semibold">CTA Button Text</label>
                <input type="text" name="cta_text" id="cta_text" class="w-full border rounded-lg px-3 py-2" placeholder="e.g., Learn more">
              </div>
              <div class="md:col-span-2">
                <label class="block text-sm font-semibold">CTA Link (URL)</label>
                <input type="url" name="cta_link" id="cta_link" class="w-full border rounded-lg px-3 py-2" placeholder="https://">
              </div>
              <div class="md:col-span-2">
                <label class="block text-sm font-semibold">Card Image (optional)</label>
                <div class="flex items-center gap-3">
                  <input type="file" name="card_image" id="card_image" class="border rounded-lg px-3 py-2 w-full" accept="image/*">
                  <img id="cardImagePreview" src="" alt="Card Preview" class="h-16 w-24 object-cover rounded border hidden" />
                </div>
              </div>
            </div>
          </div>
          <div class="md:col-span-2">
            <h3 class="text-sm font-bold text-gray-700 mb-2">Event Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold">Location</label>
                <input type="text" name="location" id="location" class="w-full border rounded-lg px-3 py-2" placeholder="Venue / Address">
              </div>
              <div>
                <label class="block text-sm font-semibold">Organizer</label>
                <input type="text" name="organizer" id="organizer" class="w-full border rounded-lg px-3 py-2" placeholder="Department / Club / Office">
              </div>
              <div class="md:col-span-2">
                <label class="block text-sm font-semibold">Speakers / Guests</label>
                <textarea name="speakers" id="speakers" rows="2" class="w-full border rounded-lg px-3 py-2" placeholder="Comma-separated list"></textarea>
              </div>
              <div class="md:col-span-2">
                <label class="block text-sm font-semibold">Highlights / Notes</label>
                <textarea name="highlights" id="highlights" rows="3" class="w-full border rounded-lg px-3 py-2" placeholder="Bullet points or paragraph"></textarea>
              </div>
              <div class="md:col-span-2">
                <label class="block text-sm font-semibold">Banner Image (details view)</label>
                <div class="flex items-center gap-3">
                  <input type="file" name="banner_image" id="banner_image" class="border rounded-lg px-3 py-2 w-full" accept="image/*">
                  <img id="bannerImagePreview" src="" alt="Banner Preview" class="h-16 w-24 object-cover rounded border hidden" />
                </div>
              </div>
            </div>
          </div>
          <div class="md:col-span-2">
            <h3 class="text-sm font-bold text-gray-700 mb-2">Access Control</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
              <div>
                <label class="block text-sm font-semibold">Role</label>
                <select name="role" id="role" class="w-full border rounded-lg px-3 py-2">
                  <option value="all">All</option>
                  <?php foreach ($roles as $role): ?>
                      <option value="<?= htmlspecialchars($role) ?>"><?= htmlspecialchars($role) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="block text-sm font-semibold">Department</label>
                <select name="department" id="department" class="w-full border rounded-lg px-3 py-2">
                  <option value="all">All</option>
                  <option value="TED">TED</option>
                  <option value="SHS">SHS</option>
                  <option value="JHS">JHS</option>
                  <option value="Elementary">Elementary</option>
                  <option value="Pre-School">Pre-School</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-semibold">Program</label>
                <select name="program" id="program" class="w-full border rounded-lg px-3 py-2">
                  <option value="all">All</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-semibold">Grade Level</label>
                <select name="grade_level" id="grade_level" class="w-full border rounded-lg px-3 py-2">
                  <option value="all">All</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
    <div class="efms-modal__footer">
      <button type="button" onclick="closeModal()" class="btn btn-secondary">Cancel</button>
      <button type="submit" form="eventForm" class="btn btn-primary" id="saveBtn">Save</button>
    </div>
  </div>
</div>

<script>
const eventFacilitiesMap = <?= json_encode($eventFacilitiesMap) ?>;
const eventEquipmentMap = <?= json_encode($eventEquipmentMap) ?>;

const deptSel=document.getElementById('department');
const programSel=document.getElementById('program');
const gradeSel=document.getElementById('grade_level');

function setProgramOptions(deptVal){
  if(!programSel)return;
  programSel.innerHTML='';
  const mk=(v,t)=>{const o=document.createElement('option');o.value=v;o.textContent=t;return o;};
  programSel.appendChild(mk('all','All'));
  if(deptVal==='TED'){
    const tedGroup=document.createElement('optgroup');tedGroup.label='TED Programs';
    ['BSIT','BSBA','BMMA'].forEach(pr=>tedGroup.appendChild(mk(pr,pr)));
    programSel.appendChild(tedGroup);
  }else if(deptVal==='SHS'){
    const shsGroup=document.createElement('optgroup');shsGroup.label='SHS Tracks';
    ['STEM','ABM','HUMSS','ICT','GAS'].forEach(pr=>shsGroup.appendChild(mk(pr,pr)));
    programSel.appendChild(shsGroup);
  }
}

function setGradeOptions(programVal){
  if(!gradeSel)return;
  gradeSel.innerHTML='';
  const mk=(v,t)=>{const o=document.createElement('option');o.value=v;o.textContent=t;return o;};
  gradeSel.appendChild(mk('all','All'));
  if(['BSIT','BSBA','BMMA'].includes(programVal)){
    ['First Year','Second Year','Third Year','Fourth Year'].forEach(gl=>gradeSel.appendChild(mk(gl,gl)));
  }else if(['STEM','ABM','HUMSS','ICT','GAS'].includes(programVal)){
    ['Grade 11','Grade 12'].forEach(gl=>gradeSel.appendChild(mk(gl,gl)));
  }else if(programVal==='all'){
    ['First Year','Second Year','Third Year','Fourth Year','Grade 11','Grade 12','Grade 7','Grade 8','Grade 9','Grade 10','Grade 1','Grade 2','Grade 3','Grade 4','Grade 5','Grade 6','Kindergarten'].forEach(gl=>gradeSel.appendChild(mk(gl,gl)));
  }
}

function syncAccessControl(){
  const deptVal=deptSel.value;
  setProgramOptions(deptVal);
  setGradeOptions(programSel.value);
}

if(deptSel)deptSel.addEventListener('change',syncAccessControl);
if(programSel)programSel.addEventListener('change',function(){setGradeOptions(this.value);});
syncAccessControl();

document.querySelectorAll('.equipment-checkbox').forEach(chk=>{
  chk.addEventListener('change',function(){
    const qtyInput=this.parentElement.querySelector('.equipment-qty');
    qtyInput.disabled=!this.checked;
    if(this.checked){
      const maxAvail=parseInt(this.getAttribute('data-available')||'0',10);
      qtyInput.max=String(maxAvail>0?maxAvail:1);
      if(parseInt(qtyInput.value||'1',10)>maxAvail)qtyInput.value=Math.max(1,maxAvail);
    }
  });
});

document.querySelectorAll('#facilityGrid label').forEach(card=>{
  card.addEventListener('click',function(e){
    e.preventDefault();e.stopPropagation();
    if(e.target.tagName.toLowerCase()==='input')return;
    const checkbox=this.querySelector('input[type="checkbox"]');
    if(!checkbox || checkbox.disabled) return; // do not toggle disabled checkboxes
    checkbox.checked=!checkbox.checked;
    this.classList.toggle('ring-2',checkbox.checked);
    this.classList.toggle('ring-green-500',checkbox.checked);
    this.classList.toggle('border-green-600',checkbox.checked);
    this.classList.toggle('border-gray-200',!checkbox.checked);
    const badge=this.querySelector('.select-badge');
    if(badge)badge.classList.toggle('hidden',!checkbox.checked);
    checkbox.dispatchEvent(new Event('change'));
  });
});

document.querySelectorAll('#facilityGrid input[type="checkbox"]').forEach(cb=>{
  cb.addEventListener('change',function(){
    const card=this.closest('label');
    if(!card)return;
    card.classList.toggle('ring-2',this.checked);
    card.classList.toggle('ring-green-500',this.checked);
  });
});

function clearFacilitySelection(){
  document.querySelectorAll('#facilityGrid label').forEach(card=>{
    card.classList.remove('ring-2','ring-green-500','border-green-600');
    card.classList.add('border-gray-200');
    const cb=card.querySelector('input[type="checkbox"]');
    if(cb)cb.checked=false;
    const badge=card.querySelector('.select-badge');
    if(badge)badge.classList.add('hidden');
  });
}

function filterCards(kind){
  const input=document.getElementById(kind==='facility'?'facilitySearch':'equipmentSearch');
  const q=(input.value||'').trim().toLowerCase();
  const cards=document.querySelectorAll(kind==='facility'?'#facilityGrid .facility-card':'#equipmentGrid .equipment-card');
  cards.forEach(c=>{
    const name=c.getAttribute('data-name')||'';
    c.style.display=!q||name.includes(q)?'':'none';
  });
}

function parseBookedRanges(str){
  // str is like "2025-11-12|2025-11-13,2025-11-15"
  if(!str) return [];
  return str.split(',').map(s=>{
    const parts=s.split('|');
    const from=parts[0]||'';
    const to=parts[1]||parts[0]||'';
    return {from, to};
  }).filter(r=>r.from);
}

function datesOverlap(aStart,aEnd,bStart,bEnd){
  // compare YYYY-MM-DD strings
  if(!aStart||!bStart) return false;
  const Astart=new Date(aStart+'T00:00:00');
  const Aend=new Date((aEnd||aStart)+'T23:59:59');
  const Bstart=new Date(bStart+'T00:00:00');
  const Bend=new Date((bEnd||bStart)+'T23:59:59');
  return !(Aend < Bstart || Astart > Bend);
}

function updateFacilityAvailability(){
  const df=document.getElementById('date_from').value;
  const dt=document.getElementById('date_to').value;
  document.querySelectorAll('#facilityGrid .facility-card').forEach(card=>{
    const bookedStr=card.getAttribute('data-booked')||'';
    const ranges=parseBookedRanges(bookedStr);
    let isBooked=false;
    for(const r of ranges){
      if(datesOverlap(r.from,r.to, df||dt, dt||df)) { isBooked=true; break; }
    }
    const cb=card.querySelector('input[type="checkbox"]');
    if(isBooked){
      card.classList.add('opacity-60');
      if(cb){ cb.checked=false; cb.disabled=true; cb.dispatchEvent(new Event('change')); }
      const badge=card.querySelector('.select-badge'); if(badge) badge.classList.add('hidden');
    } else {
      card.classList.remove('opacity-60');
      if(cb){ cb.disabled=false; }
    }
  });
}

document.getElementById('date_from').addEventListener('change', updateFacilityAvailability);
document.getElementById('date_to').addEventListener('change', updateFacilityAvailability);

const imageInput=document.getElementById('image');
const imagePreview=document.getElementById('imagePreview');
const cardImageInput=document.getElementById('card_image');
const cardImagePreview=document.getElementById('cardImagePreview');
const bannerImageInput=document.getElementById('banner_image');
const bannerImagePreview=document.getElementById('bannerImagePreview');

function bindPreview(input,preview){
  if(!input||!preview)return;
  input.addEventListener('change',function(){
    const file=this.files&&this.files[0];
    if(file){
      preview.src=URL.createObjectURL(file);
      preview.classList.remove('hidden');
    }else{
      preview.src='';
      preview.classList.add('hidden');
    }
  });
}

bindPreview(imageInput,imagePreview);
bindPreview(cardImageInput,cardImagePreview);
bindPreview(bannerImageInput,bannerImagePreview);

function setToggleState(toggleId,checked){
  const toggle=document.getElementById(toggleId);
  if(!toggle)return;
  if(toggle.checked!==checked){
    toggle.checked=checked;
  }
  toggle.dispatchEvent(new Event('change'));
}

function toggleSection(toggleId,sectionId,checkSelector,qtySelector){
  const toggle=document.getElementById(toggleId);
  const section=document.getElementById(sectionId);
  if(!toggle||!section)return;
  const applyState=()=>{
    const enabled=!!toggle.checked;
    section.classList.toggle('hidden',!enabled);
    if(!enabled){
      if(checkSelector){
        document.querySelectorAll(`#${sectionId} ${checkSelector}`).forEach(cb=>{
          cb.checked=false;
          cb.dispatchEvent(new Event('change'));
        });
      }
      if(qtySelector){
        document.querySelectorAll(`#${sectionId} ${qtySelector}`).forEach(q=>{
          q.value=1;
          q.disabled=true;
        });
      }
    }
  };
  toggle.addEventListener('change',applyState);
  applyState();
}
toggleSection('toggleFacilities','facilitySection','.facility-cb');
toggleSection('toggleEquipment','equipmentSection','.equipment-checkbox','.equipment-qty');

function openModal(mode,data=null){
  const modal=document.getElementById('eventModal');
  modal.classList.remove('hidden');modal.classList.add('show');
  const form=document.getElementById('eventForm');
  const title=document.getElementById('modalTitle');
  if(mode==='add'){
    title.innerText='Add Event';
    form.action='functions/add_event.php';
    form.reset();
    document.getElementById('event_id').value='';
    document.querySelectorAll('.equipment-qty').forEach(input=>input.disabled=true);
    document.querySelectorAll('.equipment-checkbox').forEach(chk=>chk.checked=false);
    clearFacilitySelection();
    [imagePreview,cardImagePreview,bannerImagePreview].forEach(preview=>{
      if(preview){preview.src='';preview.classList.add('hidden');}
    });
    setToggleState('toggleFacilities',false);
    setToggleState('toggleEquipment',false);
  }else if(mode==='edit'){
    title.innerText='Edit Event';
    form.action='functions/edit_event.php';
    document.getElementById('event_id').value=data.id;
    document.getElementById('title').value=data.name;
    document.getElementById('description').value=data.description;
    document.getElementById('date_from').value=data.date_from||'';
    document.getElementById('date_to').value=data.date_to||'';
    document.getElementById('time_start').value=data.start_time||'';
    document.getElementById('grade_level').value=data.grade_level;
    document.getElementById('event_type').value=data.event_type;
    document.getElementById('time_end').value=data.end_time||'';
    document.getElementById('department').value=data.department||'all';
    document.getElementById('program').value=data.program||'all';
    syncAccessControl();

    document.querySelectorAll('.equipment-checkbox').forEach(chk=>chk.checked=false);
    document.querySelectorAll('.equipment-qty').forEach(input=>{input.disabled=true;input.value=1;});
    clearFacilitySelection();

    setToggleState('toggleFacilities',Array.isArray(eventFacilitiesMap[data.id])&&eventFacilitiesMap[data.id].length>0);
    setToggleState('toggleEquipment',Array.isArray(eventEquipmentMap[data.id])&&eventEquipmentMap[data.id].length>0);

    fetch(`functions/get_event.php?id=${data.id}`)
      .then(r=>r.json())
      .then(res=>{
        try{
          const extras=res.extras?JSON.parse(res.extras):null;
          if(extras){
            document.getElementById('card_subtitle').value=extras.card_subtitle||'';
            document.getElementById('cta_text').value=extras.cta_text||'';
            document.getElementById('cta_link').value=extras.cta_link||'';
            document.getElementById('location').value=extras.location||'';
            document.getElementById('organizer').value=extras.organizer||'';
            document.getElementById('speakers').value=extras.speakers||'';
            document.getElementById('highlights').value=extras.highlights||'';
            if(cardImagePreview){
              if(extras.card_image){cardImagePreview.src=extras.card_image;cardImagePreview.classList.remove('hidden');}
              else{cardImagePreview.src='';cardImagePreview.classList.add('hidden');}
            }
            if(bannerImagePreview){
              if(extras.banner_image){bannerImagePreview.src=extras.banner_image;bannerImagePreview.classList.remove('hidden');}
              else{bannerImagePreview.src='';bannerImagePreview.classList.add('hidden');}
            }
          }
          if(Array.isArray(res.facilities)){
            res.facilities.forEach(id=>{
              const cb=document.querySelector(`#facilityGrid input[type="checkbox"][value="${id}"]`);
              if(cb){
                cb.checked=true;
                cb.dispatchEvent(new Event('change'));
                const card=cb.closest('label');
                if(card){
                  card.classList.add('ring-2','ring-green-500','border-green-600');
                  card.classList.remove('border-gray-200');
                  const badge=card.querySelector('.select-badge');
                  if(badge)badge.classList.remove('hidden');
                }
              }
            });
            if(res.facilities.length>0)setToggleState('toggleFacilities',true);
          }
          if(res.equipment){
            Object.entries(res.equipment).forEach(([eqId,qty])=>{
              const cb=document.querySelector(`#equipmentGrid input[type="checkbox"][value="${eqId}"]`);
              if(cb){
                cb.checked=true;
                cb.dispatchEvent(new Event('change'));
                const qtyInput=document.querySelector(`#equipmentGrid input[name="equipment_qty[${eqId}]"]`);
                if(qtyInput){
                  qtyInput.disabled=false;
                  qtyInput.value=qty;
                }
              }
            });
            if(Object.keys(res.equipment).length>0)setToggleState('toggleEquipment',true);
          }
        }catch(e){}
      });

    if(imagePreview){
      if(data.image){imagePreview.src=data.image;imagePreview.classList.remove('hidden');}
      else{imagePreview.src='';imagePreview.classList.add('hidden');}
    }
  }
}

function closeModal(){
  const modal=document.getElementById('eventModal');
  modal.classList.add('hidden');modal.classList.remove('show');
  clearFacilitySelection();
  setToggleState('toggleFacilities',false);
  setToggleState('toggleEquipment',false);
}

document.getElementById('eventForm').addEventListener('submit',function(e){
  const df=document.getElementById('date_from').value;
  const dt=document.getElementById('date_to').value;
  const ts=document.getElementById('time_start').value;
  const te=document.getElementById('time_end').value;
  if(df && dt && df>dt){
    e.preventDefault();
    Swal.fire({icon:'error',title:'Invalid dates',text:'Date To should be the same or after Date From.'});
    return;
  }
  if(ts && te){
    // single-day event: require end>start
    if(!dt || dt==='' || df===dt){
      if(ts>=te){
        e.preventDefault();
        Swal.fire({icon:'error',title:'Invalid time range',text:'End Time must be after Start Time for single-day events.'});
        return;
      }
    }
  }
});

function applyFilters(){
  const q=(document.getElementById('searchInput').value||'').trim().toLowerCase();
  const type=document.getElementById('filterType').value;
  const grade=document.getElementById('filterGrade').value;
  const status=document.getElementById('filterStatus').value;
  document.querySelectorAll('#eventsTable tbody tr').forEach(row=>{
    const rowText=row.getAttribute('data-text')||'';
    const rowType=row.getAttribute('data-type')||'';
    const rowGrade=row.getAttribute('data-grade')||'';
    const rowStatus=row.getAttribute('data-status')||'';
    const matchText=!q||rowText.includes(q);
    const matchType=!type||rowType===type;
    const matchGrade=!grade||rowGrade===grade;
    const matchStatus=!status||rowStatus===status;
    row.style.display=(matchText&&matchType&&matchGrade&&matchStatus)?'':'none';
  });
}

// Initialize icons after page load - ensure sidebar icons are also initialized
function initializeAllIcons() {
  if (typeof lucide !== 'undefined' && lucide.createIcons) {
    lucide.createIcons();
    return true;
  }
  return false;
}

function ensureAllIconsInitialized() {
  let attempts = 0;
  const maxAttempts = 20; // Try for up to 2 seconds
  
  const tryInit = () => {
    if (initializeAllIcons() || attempts >= maxAttempts) {
      // Re-initialize after a short delay to catch sidebar icons
      setTimeout(() => {
        if (typeof lucide !== 'undefined' && lucide.createIcons) {
          lucide.createIcons();
        }
      }, 500);
      return;
    }
    attempts++;
    setTimeout(tryInit, 100);
  };
  
  tryInit();
}

document.addEventListener('DOMContentLoaded', function(){
  ensureAllIconsInitialized();
});

// Also initialize if DOM is already loaded
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', ensureAllIconsInitialized);
} else {
  ensureAllIconsInitialized();
}

function viewEvent(event){
  let extras={};
  if(event.extras){
    try{extras=JSON.parse(event.extras);}catch(e){extras={};}
  }
  let dateDisplay='';
  if(event.date && event.date!=='0000-00-00'){
    dateDisplay=new Date(event.date).toLocaleDateString();
  }else if(event.date_from){
    dateDisplay=new Date(event.date_from).toLocaleDateString();
    if(event.date_to && event.date_to!=='0000-00-00' && event.date_to!==event.date_from){
      dateDisplay+=' - '+new Date(event.date_to).toLocaleDateString();
    }
  }
  let timeDisplay='';
  if(event.start_time){
    timeDisplay=event.start_time.substring(0,5);
    if(event.end_time){timeDisplay+=' - '+event.end_time.substring(0,5);}
  }
  const facilities=eventFacilitiesMap[event.id]||[];
  const equipment=eventEquipmentMap[event.id]||[];
  let eventStatus='Upcoming';
  const now=new Date();
  if(event.date_from){
    const startDate=new Date(event.date_from);
    const endDate=event.date_to?new Date(event.date_to):startDate;
    if(now<startDate)eventStatus='Upcoming';
    else if(now>endDate)eventStatus='Completed';
    else eventStatus='Ongoing';
  }
  let content=`
      <div class="text-left space-y-6">
        <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
          <h3 class="text-xl font-bold text-green-800 mb-2">${event.name}</h3>
          <p class="text-green-700 text-sm">${event.description || 'No description provided'}</p>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
              <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
              </svg>
              Event Information
            </h4>
            <div class="space-y-3 text-sm">
              <div class="flex justify-between"><span class="font-medium text-gray-600">Event ID:</span><span class="text-gray-900">#${event.id}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Date:</span><span class="text-gray-900">${dateDisplay || 'Not specified'}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Time:</span><span class="text-gray-900">${timeDisplay || 'Not specified'}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Status:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${
                eventStatus === 'Upcoming' ? 'bg-blue-100 text-blue-700' :
                eventStatus === 'Ongoing' ? 'bg-green-100 text-green-700' :
                'bg-gray-100 text-gray-700'
              }">${eventStatus}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Event Type:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${
                event.event_type === 'Academic' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700'
              }">${event.event_type || 'Not specified'}</span></div>
            </div>
          </div>
          <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
              <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
              </svg>
              Access Control
            </h4>
            <div class="space-y-3 text-sm">
              <div class="flex justify-between"><span class="font-medium text-gray-600">Department:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">${event.department || 'All'}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Program:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">${event.program || 'All'}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Grade Level:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">${event.grade_level || 'All'}</span></div>
            </div>
          </div>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-4">
          <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            Additional Information
          </h4>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            ${extras.location ? `<div class="flex justify-between"><span class="font-medium text-gray-600">Location:</span><span class="text-gray-900">${extras.location}</span></div>` : ''}
            ${extras.organizer ? `<div class="flex justify-between"><span class="font-medium text-gray-600">Organizer:</span><span class="text-gray-900">${extras.organizer}</span></div>` : ''}
            ${extras.speakers ? `<div class="flex justify-between"><span class="font-medium text-gray-600">Speakers:</span><span class="text-gray-900">${extras.speakers}</span></div>` : ''}
            ${extras.cta_text ? `<div class="flex justify-between"><span class="font-medium text-gray-600">Call to Action:</span><span class="text-gray-900">${extras.cta_text}</span></div>` : ''}
          </div>
        </div>
        ${facilities.length > 0 ? `
          <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
              <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
              </svg>
              Reserved Facilities
            </h4>
            <div class="flex flex-wrap gap-2">
              ${facilities.map(facility => `<span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-sm font-medium">${facility}</span>`).join('')}
            </div>
          </div>
        ` : ''}
        ${equipment.length > 0 ? `
          <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
              <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
              </svg>
              Reserved Equipment
            </h4>
            <div class="flex flex-wrap gap-2">
              ${equipment.map(item => `<span class="bg-purple-100 text-purple-700 px-3 py-1 rounded-full text-sm font-medium">${item}</span>`).join('')}
            </div>
          </div>
        ` : ''}
        ${extras.highlights ? `
          <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
              <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.380-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
              </svg>
              Event Highlights
            </h4>
            <p class="text-sm text-gray-700 leading-relaxed">${extras.highlights}</p>
          </div>
        ` : ''}
      </div>
    `;
  Swal.fire({title:'Event Details',html:content,width:'900px',showCloseButton:true,showConfirmButton:false,customClass:{popup:'text-left'}});
}

function deleteEvent(id){
  Swal.fire({
    title:'Are you sure?',
    text:'This will delete the event!',
    icon:'warning',
    showCancelButton:true,
    confirmButtonColor:'#3085d6',
    cancelButtonColor:'#d33',
    confirmButtonText:'Yes, delete it!'
  }).then(result=>{
    if(result.isConfirmed){
      window.location.href='functions/delete_event.php?id='+id;
    }
  });
}
</script>

<?php if(isset($_SESSION['success']) && $_SESSION['success']): ?>
<script>
Swal.fire({icon:'success',title:'Success',text:<?= json_encode($_SESSION['success']) ?>});
</script>
<?php unset($_SESSION['success']); endif; ?>

<?php if(isset($_SESSION['error']) && $_SESSION['error']): ?>
<script>
Swal.fire({icon:'error',title:'Action failed',text:<?= json_encode($_SESSION['error']) ?>});
</script>
<?php unset($_SESSION['error']); endif; ?>

</main>
</div>
</body>
</html>