<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/path_helpers.php';
date_default_timezone_set('Asia/Manila');

// Fetch all events
$events = $conn->query("SELECT * FROM event ORDER BY date DESC, date_from DESC");

// Build maps of facilities and equipment by event for display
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

// Fetch all facilities
$facilities = [];
$result = $conn->query("SELECT f.id, f.name, f.image, f.capacity, f.floor, f.type,
                               COALESCE(GROUP_CONCAT(DISTINCT DATE_FORMAT(b.booking_date, '%Y-%m-%d') SEPARATOR ','), '') AS booked_dates
                        FROM facilities f
                        LEFT JOIN facility_bookings b 
                          ON b.facility_id = f.id AND b.status = 'Approved'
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

// Fetch all equipment (availability = current stock)
$equipment = [];
$result = $conn->query("SELECT id, name, quantity as stock, image, equipment_type FROM equipment ORDER BY name ASC");
while ($row = $result->fetch_assoc()) {
    $equipment[$row['id']] = [
        'name' => $row['name'],
        'stock' => (int)$row['stock'],
        'available' => (int)$row['stock'],
        'image' => $row['image'],
        'type' => $row['equipment_type'],
    ];
}

// Fetch distinct values for Role, Grade Level, Program, and Department from Users table
$roles = $gradeLevels = $programs = $departments = [];

// Debugging: Add error handling for SQL queries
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
  </style>
</head>
<body class="flex bg-gray-100">

<?php include 'sidebar.php'; ?>

<main class="flex-1 p-6">
  <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between mb-6">
    <h1 class="text-2xl font-bold text-green-700">Manage Events</h1>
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
      <button onclick="openModal('add')" class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800">+ Add Event</button>
    </div>
  </div>

  <!-- Events Table -->
  <div class="bg-white rounded-xl shadow p-4 overflow-x-auto">
    <table class="w-full text-sm text-left border-collapse" id="eventsTable">
      <thead>
        <tr class="bg-gray-100 text-green-700">
          <th class="px-4 py-2">Title</th>
          <th class="px-4 py-2">Description</th>
          <th class="px-4 py-2">Date</th>
          <th class="px-4 py-2">Start Time</th>
          <th class="px-4 py-2">End Time</th>
          <th class="px-4 py-2">Grade Level</th>
          <th class="px-4 py-2">Event Type</th>
          <th class="px-4 py-2">Facilities</th>
          <th class="px-4 py-2">Equipment</th>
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
          $endTimeStr = !empty($row['end_time']) ? $row['end_time'] : ( !empty($row['start_time']) ? $row['start_time'] : '23:59:59');
          if (preg_match('/^\d{2}:\d{2}$/', $startTimeStr)) { $startTimeStr .= ':00'; }
          if (preg_match('/^\d{2}:\d{2}$/', $endTimeStr)) { $endTimeStr .= ':00'; }
          $startDt = $startDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $startDateStr.' '.$startTimeStr) : null;
          if(!$startDt && $startDateStr){ $startDt = DateTime::createFromFormat('Y-m-d', $startDateStr); if($startDt){ $startDt->setTime(0,0,0);} }
          $endDt = $endDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $endDateStr.' '.$endTimeStr) : null;
          if(!$endDt && $endDateStr){ $endDt = DateTime::createFromFormat('Y-m-d', $endDateStr); if($endDt){ $endDt->setTime(23,59,59);} }
          $computedStatus = 'Upcoming';
          if ($startDt && $endDt) {
            if ($now < $startDt) { $computedStatus = 'Upcoming'; }
            elseif ($now > $endDt) { $computedStatus = 'Ended'; }
            else { $computedStatus = 'Ongoing'; }
          }
        ?>
        <tr class="border-t" data-type="<?= htmlspecialchars($row['event_type']) ?>" data-grade="<?= htmlspecialchars($row['grade_level']) ?>" data-status="<?= htmlspecialchars($computedStatus) ?>" data-text="<?= htmlspecialchars(strtolower($row['name'] . ' ' . $row['description'])) ?>">
          <td class="px-4 py-2 font-medium text-gray-900"><?= htmlspecialchars($row['name']) ?></td>
          <td class="px-4 py-2 text-gray-600">
            <?php 
              $desc = htmlspecialchars($row['description']);
              echo mb_strlen($desc) > 80 ? mb_substr($desc, 0, 80) . '…' : $desc;
            ?>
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
          <td class="px-4 py-2"><?= $row['start_time'] ? date("h:i A", strtotime($row['start_time'])) : 'N/A' ?></td>
          <td class="px-4 py-2"><?= $row['end_time'] ? date("h:i A", strtotime($row['end_time'])) : 'N/A' ?></td>
          <td class="px-4 py-2"><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700"><?= htmlspecialchars($row['grade_level']) ?></span></td>
          <td class="px-4 py-2">
            <?php $type = htmlspecialchars($row['event_type']); $typeCls = $type==='Academic' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700'; ?>
            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold <?= $typeCls ?>"><?= $type ?></span>
          </td>
          <td class="px-4 py-2">
            <?php
              $facList = $eventFacilitiesMap[$row['id']] ?? [];
              if (!empty($facList)) {
                foreach ($facList as $f) {
                  echo '<span class="inline-block bg-gray-100 text-gray-700 text-xs px-2 py-1 mr-1 mb-1 rounded">' . htmlspecialchars($f) . '</span>';
                }
              } else {
                echo '—';
              }
            ?>
          </td>
          <td class="px-4 py-2">
            <?php
              $eqList = $eventEquipmentMap[$row['id']] ?? [];
              if (!empty($eqList)) {
                foreach ($eqList as $e) {
                  echo '<span class="inline-block bg-gray-100 text-gray-700 text-xs px-2 py-1 mr-1 mb-1 rounded">' . htmlspecialchars($e) . '</span>';
                }
              } else {
                echo '—';
              }
            ?>
          </td>
          <td class="px-4 py-2">
            <?php 
              $status = htmlspecialchars($computedStatus);
              $statusCls = $status==='Upcoming' ? 'bg-amber-100 text-amber-700' : ($status==='Ongoing' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700');
            ?>
            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold <?= $statusCls ?>"><?= $status ?></span>
          </td>
          
          <td class="px-4 py-2 space-x-2">
            <button onclick='openModal("edit", <?= json_encode($row) ?>)' class="text-blue-600">Edit</button>
            <button onclick="deleteEvent(<?= $row['id'] ?>)" class="text-red-600">Delete</button>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</main>

<!-- EFMS modal styles (inline fallback if style.css not loaded for admin) -->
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
<!-- Add/Edit Event Modal (EFMS style) -->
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
            <label class="block text-sm font-semibold">Date To</label>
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
          <div>
            <label class="block text-sm font-semibold">Grade Level</label>
            <select name="grade_level" id="grade_level" class="w-full border rounded-lg px-3 py-2">
              <option value="">Select program</option>
              <optgroup label="TED Programs">
                <option value="TED - BSIT">BSIT</option>
                <option value="TED - BSBA">BSBA</option>
                <option value="TED - BMMA">BMMA</option>
              </optgroup>
              <optgroup label="SHS Tracks">
                <option value="SHS - STEM">STEM</option>
                <option value="SHS - ABM">ABM</option>
                <option value="SHS - HUMSS">HUMSS</option>
                <option value="SHS - ICT">ICT</option>
                <option value="SHS - GAS">GAS</option>
              </optgroup>
              <optgroup label="Junior Highschool">
                <option value="JHS - Grade 7">Grade 7</option>
                <option value="JHS - Grade 8">Grade 8</option>
                <option value="JHS - Grade 9">Grade 9</option>
                <option value="JHS - Grade 10">Grade 10</option>
              </optgroup>
              <optgroup label="Elementary">
                <option value="Elementary - Grade 1">Grade 1</option>
                <option value="Elementary - Grade 2">Grade 2</option>
                <option value="Elementary - Grade 3">Grade 3</option>
                <option value="Elementary - Grade 4">Grade 4</option>
                <option value="Elementary - Grade 5">Grade 5</option>
                <option value="Elementary - Grade 6">Grade 6</option>
              </optgroup>
              <optgroup label="Kindergarten">
                <option value="Kindergarten">Kindergarten</option>
              </optgroup>
            </select>
          </div>
          <!-- Status removed: computed automatically on save -->
          <div class="md:col-span-2">
            <div class="flex items-center justify-between mb-2">
              <label class="block text-sm font-semibold">Facilities</label>
              <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" id="toggleFacilities" class="w-4 h-4">
                <span>Use Facilities</span>
              </label>
            </div>
            <input type="text" id="facilitySearch" class="w-full border rounded-lg px-3 py-2 mb-3" placeholder="Search facilities..." oninput="filterCards('facility')">
            <div id="facilityGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 opacity-50 pointer-events-none">
              <?php foreach($facilities as $id => $f): ?>
                <label class="block border rounded-xl overflow-hidden hover:shadow-md transition cursor-pointer facility-card border-gray-200" data-name="<?= htmlspecialchars(strtolower($f['name'])) ?>">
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

          <div class="md:col-span-2">
            <div class="flex items-center justify-between mb-2">
              <label class="block text-sm font-semibold">Equipment (with quantity)</label>
              <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" id="toggleEquipment" class="w-4 h-4">
                <span>Use Equipment</span>
              </label>
            </div>
            <input type="text" id="equipmentSearch" class="w-full border rounded-lg px-3 py-2 mb-3" placeholder="Search equipment..." oninput="filterCards('equipment')">
            <div id="equipmentGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 opacity-50 pointer-events-none">
              <?php foreach($equipment as $id => $e): ?>
                <div class="border rounded-xl overflow-hidden hover:shadow-md transition equipment-card border-gray-200" data-name="<?= htmlspecialchars(strtolower($e['name'])) ?>">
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
          <div class="md:col-span-2">
            <label class="block text-sm font-semibold">Image</label>
            <div class="flex items-center gap-3">
              <input type="file" name="image" id="image" class="border rounded-lg px-3 py-2 w-full" accept="image/*">
              <img id="imagePreview" src="" alt="Preview" class="h-16 w-24 object-cover rounded border hidden" />
            </div>
          </div>

          <!-- Card Settings -->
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

          <!-- Event Details -->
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

          <!-- New fields for Role, Grade Level, Program, and Department -->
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
                <label class="block text-sm font-semibold">Grade Level</label>
                <select name="grade_level" id="grade_level" class="w-full border rounded-lg px-3 py-2">
                  <option value="all">All</option>
                  <?php foreach ($gradeLevels as $gradeLevel): ?>
                      <option value="<?= htmlspecialchars($gradeLevel) ?>"><?= htmlspecialchars($gradeLevel) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="block text-sm font-semibold">Program</label>
                <select name="program" id="program" class="w-full border rounded-lg px-3 py-2">
                  <option value="all">All</option>
                  <?php foreach ($programs as $program): ?>
                      <option value="<?= htmlspecialchars($program) ?>"><?= htmlspecialchars($program) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="block text-sm font-semibold">Department</label>
                <select name="department" id="department" class="w-full border rounded-lg px-3 py-2">
                  <option value="all">All</option>
                  <?php foreach ($departments as $department): ?>
                      <option value="<?= htmlspecialchars($department) ?>"><?= htmlspecialchars($department) ?></option>
                  <?php endforeach; ?>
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
  // Equipment checkbox toggle
  document.querySelectorAll('.equipment-checkbox').forEach(chk => {
    chk.addEventListener('change', function() {
      const qtyInput = this.parentElement.querySelector('.equipment-qty');
      qtyInput.disabled = !this.checked;
      if (this.checked) {
        const maxAvail = parseInt(this.getAttribute('data-available') || '0', 10);
        qtyInput.max = String(maxAvail > 0 ? maxAvail : 1);
        if (parseInt(qtyInput.value || '1', 10) > maxAvail) qtyInput.value = Math.max(1, maxAvail);
      }
    });
  });

  // Card selection for facilities (toggle selected state and checkbox)
  document.querySelectorAll('#facilityGrid label').forEach(card => {
    card.addEventListener('click', function(e) {
      // Prevent native label-to-checkbox toggle so we control state
      e.preventDefault();
      e.stopPropagation();
      if (e.target.tagName.toLowerCase() === 'input') return; // direct checkbox click
      const checkbox = this.querySelector('input[type="checkbox"]');
      checkbox.checked = !checkbox.checked;
      this.classList.toggle('ring-2', checkbox.checked);
      this.classList.toggle('ring-green-500', checkbox.checked);
      this.classList.toggle('border-green-600', checkbox.checked);
      this.classList.toggle('border-gray-200', !checkbox.checked);
      const badge = this.querySelector('.select-badge');
      if (badge) badge.classList.toggle('hidden', !checkbox.checked);
      // Trigger change so any listeners stay in sync
      checkbox.dispatchEvent(new Event('change'));
    });
  });
  // Keep highlight in sync if checkbox changes programmatically
  document.querySelectorAll('#facilityGrid input[type="checkbox"]').forEach(cb => {
    cb.addEventListener('change', function() {
      const card = this.closest('label');
      if (!card) return;
      card.classList.toggle('ring-2', this.checked);
      card.classList.toggle('ring-green-500', this.checked);
    });
  });
  // Clear highlights on open add mode
  function clearFacilitySelection() {
    document.querySelectorAll('#facilityGrid label').forEach(card => {
      card.classList.remove('ring-2', 'ring-green-500', 'border-green-600');
      card.classList.add('border-gray-200');
      const cb = card.querySelector('input[type="checkbox"]');
      if (cb) cb.checked = false;
      const badge = card.querySelector('.select-badge');
      if (badge) badge.classList.add('hidden');
    });
  }

  // Filter cards by name
  function filterCards(kind) {
    const input = document.getElementById(kind === 'facility' ? 'facilitySearch' : 'equipmentSearch');
    const q = (input.value || '').trim().toLowerCase();
    const cards = document.querySelectorAll(kind === 'facility' ? '#facilityGrid .facility-card' : '#equipmentGrid .equipment-card');
    cards.forEach(c => {
      const name = c.getAttribute('data-name') || '';
      c.style.display = !q || name.includes(q) ? '' : 'none';
    });
  }

  // Removed booked-dates popup for facility cards to reduce confusion

  // Image preview
  const imageInput = document.getElementById('image');
  const imagePreview = document.getElementById('imagePreview');
  const cardImageInput = document.getElementById('card_image');
  const cardImagePreview = document.getElementById('cardImagePreview');
  const bannerImageInput = document.getElementById('banner_image');
  const bannerImagePreview = document.getElementById('bannerImagePreview');
  if (imageInput) {
    imageInput.addEventListener('change', function() {
      const file = this.files && this.files[0];
      if (file) {
        const url = URL.createObjectURL(file);
        imagePreview.src = url;
        imagePreview.classList.remove('hidden');
      } else {
        imagePreview.src = '';
        imagePreview.classList.add('hidden');
      }
    });
  }
  if (cardImageInput) {
    cardImageInput.addEventListener('change', function() {
      const file = this.files && this.files[0];
      if (file) { cardImagePreview.src = URL.createObjectURL(file); cardImagePreview.classList.remove('hidden'); }
      else { cardImagePreview.src=''; cardImagePreview.classList.add('hidden'); }
    });
  }
  if (bannerImageInput) {
    bannerImageInput.addEventListener('change', function() {
      const file = this.files && this.files[0];
      if (file) { bannerImagePreview.src = URL.createObjectURL(file); bannerImagePreview.classList.remove('hidden'); }
      else { bannerImagePreview.src=''; bannerImagePreview.classList.add('hidden'); }
    });
  }

  function openModal(mode, data=null) {
    const modal = document.getElementById('eventModal');
    modal.classList.remove('hidden');
    modal.classList.add('show');

    const form = document.getElementById('eventForm');
    const title = document.getElementById('modalTitle');

    if(mode === 'add') {
      title.innerText = 'Add Event';
      form.action = 'functions/add_event.php';
      form.reset();
      document.getElementById('event_id').value = '';
      document.querySelectorAll('.equipment-qty').forEach(input => input.disabled = true);
      document.querySelectorAll('.equipment-checkbox').forEach(chk => chk.checked = false);
      if (imagePreview) { imagePreview.src = ''; imagePreview.classList.add('hidden'); }
      clearFacilitySelection();
      if (cardImagePreview) { cardImagePreview.src = ''; cardImagePreview.classList.add('hidden'); }
      if (bannerImagePreview) { bannerImagePreview.src = ''; bannerImagePreview.classList.add('hidden'); }
    } else if(mode === 'edit') {
      title.innerText = 'Edit Event';
      form.action = 'functions/edit_event.php';

      document.getElementById('event_id').value = data.id;
      document.getElementById('title').value = data.name;
      document.getElementById('description').value = data.description;
      document.getElementById('date_from').value = data.date_from || '';
      document.getElementById('date_to').value = data.date_to || '';
      document.getElementById('time_start').value = data.start_time || '';
      document.getElementById('grade_level').value = data.grade_level;
      document.getElementById('event_type').value = data.event_type;
      document.getElementById('time_end').value = data.end_time || '';
      // status is auto-computed on backend; no input to set

      // Reset all equipment first
      document.querySelectorAll('.equipment-checkbox').forEach(chk => chk.checked = false);
      document.querySelectorAll('.equipment-qty').forEach(input => { input.disabled = true; input.value = 1; });

      // Prefill extra details via AJAX
      fetch(`functions/get_event.php?id=${data.id}`)
        .then(r => r.json())
        .then(res => {
          try {
            const extras = res.extras ? JSON.parse(res.extras) : null;
            if (extras) {
              document.getElementById('card_subtitle').value = extras.card_subtitle || '';
              document.getElementById('cta_text').value = extras.cta_text || '';
              document.getElementById('cta_link').value = extras.cta_link || '';
              document.getElementById('location').value = extras.location || '';
              document.getElementById('organizer').value = extras.organizer || '';
              document.getElementById('speakers').value = extras.speakers || '';
              document.getElementById('highlights').value = extras.highlights || '';
              if (cardImagePreview) {
                if (extras.card_image) { cardImagePreview.src = extras.card_image; cardImagePreview.classList.remove('hidden'); }
                else { cardImagePreview.src=''; cardImagePreview.classList.add('hidden'); }
              }
              if (bannerImagePreview) {
                if (extras.banner_image) { bannerImagePreview.src = extras.banner_image; bannerImagePreview.classList.remove('hidden'); }
                else { bannerImagePreview.src=''; bannerImagePreview.classList.add('hidden'); }
              }
            }
          } catch(e) {}
        });

      // Set preview if image exists
      if (imagePreview) {
        if (data.image) { imagePreview.src = data.image; imagePreview.classList.remove('hidden'); }
        else { imagePreview.src=''; imagePreview.classList.add('hidden'); }
      }
    }
  }

  function closeModal() {
    const modal = document.getElementById('eventModal');
    modal.classList.add('hidden');
    modal.classList.remove('show');
    // also clear facility selection highlights on close to avoid sticky state
    document.querySelectorAll('#facilityGrid label').forEach(card => {
      card.classList.remove('ring-2', 'ring-green-500');
      const cb = card.querySelector('input[type="checkbox"]');
      if (cb) cb.checked = false;
    });
  }

  // Simple client-side validation for date/time before submit
  document.getElementById('eventForm').addEventListener('submit', function(e) {
    const df = document.getElementById('date_from').value;
    const dt = document.getElementById('date_to').value;
    const ts = document.getElementById('time_start').value;
    const te = document.getElementById('time_end').value;

    if (df && dt && df > dt) {
      e.preventDefault();
      Swal.fire({ icon: 'error', title: 'Invalid dates', text: 'Date To should be the same or after Date From.' });
      return;
    }
    if (ts && te && ts >= te) {
      e.preventDefault();
      Swal.fire({ icon: 'error', title: 'Invalid time range', text: 'End Time must be after Start Time.' });
      return;
    }
  });

  // Filters
  function applyFilters() {
    const q = (document.getElementById('searchInput').value || '').trim().toLowerCase();
    const type = document.getElementById('filterType').value;
    const grade = document.getElementById('filterGrade').value;
    const status = document.getElementById('filterStatus').value;
    const rows = document.querySelectorAll('#eventsTable tbody tr');
    rows.forEach(row => {
      const rowText = row.getAttribute('data-text') || '';
      const rowType = row.getAttribute('data-type') || '';
      const rowGrade = row.getAttribute('data-grade') || '';
      const rowStatus = row.getAttribute('data-status') || '';
      const matchText = !q || rowText.includes(q);
      const matchType = !type || rowType === type;
      const matchGrade = !grade || rowGrade === grade;
      const matchStatus = !status || rowStatus === status;
      row.style.display = (matchText && matchType && matchGrade && matchStatus) ? '' : 'none';
    });
  }

  // Toggle enable/disable of Facilities and Equipment
  function toggleSection(toggleId, gridId, checkSelector, qtySelector) {
    const toggle = document.getElementById(toggleId);
    const grid = document.getElementById(gridId);
    const applyState = () => {
      const enabled = !!toggle.checked;
      grid.classList.toggle('opacity-50', !enabled);
      grid.classList.toggle('pointer-events-none', !enabled);
      if (!enabled) {
        // clear selections when disabled
        document.querySelectorAll(`#${gridId} ${checkSelector}`).forEach(cb => { cb.checked = false; cb.dispatchEvent(new Event('change')); });
        if (qtySelector) document.querySelectorAll(`#${gridId} ${qtySelector}`).forEach(q => { q.value = 1; q.disabled = true; });
      }
    };
    toggle.addEventListener('change', applyState);
    applyState();
  }
  toggleSection('toggleFacilities', 'facilityGrid', '.facility-cb');
  toggleSection('toggleEquipment', 'equipmentGrid', '.equipment-checkbox', '.equipment-qty');

  function deleteEvent(id) {
    Swal.fire({
      title: 'Are you sure?',
      text: "This will delete the event!",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
      if (result.isConfirmed) {
        window.location.href = 'functions/delete_event.php?id=' + id;
      }
    });
  }
</script>

<?php if(isset($_SESSION['success']) && $_SESSION['success']): ?>
<script>
  Swal.fire({
    icon: 'success',
    title: 'Success',
    text: <?= json_encode($_SESSION['success']) ?>
  });
</script>
<?php unset($_SESSION['success']); endif; ?>

<?php if(isset($_SESSION['error']) && $_SESSION['error']): ?>
<script>
  Swal.fire({
    icon: 'error',
    title: 'Action failed',
    text: <?= json_encode($_SESSION['error']) ?>
  });
</script>
<?php unset($_SESSION['error']); endif; ?>

</body>
</html>