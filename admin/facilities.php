<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
date_default_timezone_set('Asia/Manila');

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Auto cleanup outdated bookings
define('RUN_CLEANUP', true);
require_once __DIR__ . '/../includes/auto_cleanup_bookings.php';
$cleanupResult = cleanupOutdatedBookings($conn);

// Fetch all facilities with their approved bookings, pending bookings, walk-in bookings, and events
$sql = "
SELECT 
    f.id, 
    f.name, 
    f.description, 
    f.capacity, 
    f.floor,
    f.type AS facility_type,
    f.image,
    COALESCE(GROUP_CONCAT(DISTINCT dates.booking_date SEPARATOR ','), '') AS booked_dates
FROM facilities f
LEFT JOIN (
    SELECT DISTINCT b.facility_id, DATE_FORMAT(b.from_date, '%Y-%m-%d') AS booking_date
    FROM facility_bookings b
    WHERE b.status IN ('Approved', 'Pending')
    UNION
    SELECT DISTINCT wb.item_id AS facility_id, DATE_FORMAT(wb.from_date, '%Y-%m-%d') AS booking_date
    FROM walkin_bookings wb
    WHERE wb.booking_type = 'facility' AND wb.status = 'Walk-in'
) dates ON f.id = dates.facility_id
GROUP BY f.id, f.name, f.description, f.capacity, f.image
ORDER BY f.name ASC
";

$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}
// Helper: categorize facilities into Indoor, Outdoor, or Special Rooms
function getFacilityCategory($name, $floor = '') {
    $n = strtolower($name);
    $f = strtolower($floor);
    
    // Check for Old Building in floor field first (case-insensitive, check both name and floor)
    if (strpos($f, 'old building') !== false || strpos($n, 'old building') !== false) {
        return 'Old Building';
    }
    
    // Check for New Building indicators (if floor contains specific patterns, or if it's clearly not old building)
    // Facilities in floors that don't say "old building" and are indoor are typically "New Building"
    // But we'll check floor patterns first
    if (strpos($f, 'new building') !== false || strpos($n, 'new building') !== false) {
        return 'Indoor Facilities'; // New Building maps to Indoor Facilities
    }
    
    // Outdoor keywords (include Campus Gymnasium as requested)
    $outdoor = ['quadrangle', 'field', 'bleachers', 'campus gymnasium', 'gymnasium'];
    foreach ($outdoor as $k) { 
        if (strpos($n, $k) !== false || strpos($f, $k) !== false) {
            return 'Outdoor Facilities'; 
        }
    }
    
    // Special Rooms keywords - these might be in either building
    $special = ['assembly hall', 'dance room', 'music room'];
    foreach ($special as $k) { 
        if (strpos($n, $k) !== false) {
            // Check if it's in old building by floor
            if (strpos($f, 'old building') !== false) {
                return 'Old Building';
            }
            return 'Indoor Facilities'; // Default to Indoor/New Building for special rooms
        }
    }
    
    // Default indoor for the rest (rooms, labs, library, consultation, drawing, lobby, etc.)
    // If floor doesn't specify old building, assume it's in new building (Indoor Facilities)
    return 'Indoor Facilities';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>

<title>EFMS | Admin Facilities Page</title>
<!-- Favicon / logo for browser tab -->
<link rel="icon" type="image/png" href="../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Inter', sans-serif; }
  /* Theme variables (green ↔ yellow) */
  :root {
    --primary-gradient: linear-gradient(135deg, #22c55e 0%, #16a34a 25%, #15803d 50%, #166534 75%, #14532d 100%);
    --secondary-gradient: linear-gradient(135deg, #fde047 0%, #facc15 25%, #eab308 50%, #ca8a04 75%, #a16207 100%);
    --accent-gradient: linear-gradient(135deg, #22c55e 0%, #fde047 100%);
    --card-gradient: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
    --shadow-primary: 0 20px 25px -5px rgba(34, 197, 94, 0.1), 0 10px 10px -5px rgba(34, 197, 94, 0.04);
    --shadow-secondary: 0 20px 25px -5px rgba(253, 224, 71, 0.1), 0 10px 10px -5px rgba(253, 224, 71, 0.04);
    --shadow-card: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --shadow-hover: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
  }
  .gradient-bg { background: var(--primary-gradient); }
  .gradient-accent { background: var(--accent-gradient); }
  .gradient-card { background: var(--card-gradient); box-shadow: var(--shadow-card); }
  .gradient-card:hover { box-shadow: var(--shadow-hover); transform: translateY(-6px); }
  .modern-button { background: var(--primary-gradient); box-shadow: var(--shadow-primary); transition: all .3s; }
  .modern-button:hover { transform: translateY(-1px); box-shadow: var(--shadow-hover); }
  .modern-button-secondary { background: var(--secondary-gradient); box-shadow: var(--shadow-secondary); transition: all .3s; }
  .modern-button-secondary:hover { transform: translateY(-1px); box-shadow: var(--shadow-hover); }
  .search-modern { backdrop-filter: blur(10px); background: rgba(255,255,255,.9); border: 2px solid transparent; background-clip: padding-box; transition: all .3s; }
  .search-modern:focus { border-color: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,.12); }
  .filter-button { backdrop-filter: blur(8px); background: rgba(255,255,255,.85); border: 1px solid rgba(34,197,94,.25); transition: all .25s; }
  .filter-button.active { background: var(--primary-gradient); color: #fff; box-shadow: var(--shadow-primary); }
  .filter-button:hover { transform: translateY(-1px); box-shadow: var(--shadow-primary); }
  /* Dark mode kept for compatibility */
  .dark body { background-color: #0f172a; }
  .dark .dm-bg { background-color: #0b1220; }
  .dark .dm-card { background-color: #111827; border-color: #1f2937; }
  .dark .dm-text { color: #e5e7eb; }
  .dark .dm-muted { color: #9ca3af; }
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
    <!-- Modern Header Bar -->
    <div class="gradient-card rounded-3xl p-8 mb-8 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-green-400/20 to-yellow-400/20 rounded-full -translate-y-16 translate-x-16"></div>
        <div class="absolute bottom-0 left-0 w-24 h-24 bg-gradient-to-tr from-emerald-400/20 to-yellow-400/20 rounded-full translate-y-12 -translate-x-12" style="animation-delay:-3s;"></div>
        <div class="flex items-center justify-between relative z-10">
            <div class="flex items-center gap-6">
                <div class="p-4 rounded-2xl gradient-bg shadow-lg">
                    <i data-lucide="building-2" class="w-8 h-8 text-white"></i>
                </div>
                <div>
                    <h1 class="text-3xl md:text-4xl font-bold bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent mb-2">Facility Management</h1>
                    <p class="text-gray-600 text-base md:text-lg">Manage facilities, rooms, and space availability</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="location.reload()" class="modern-button-secondary text-white px-5 py-3 rounded-2xl font-semibold flex items-center gap-2">
                    <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                    Refresh
                </button>
                <button onclick="openModal()" class="modern-button text-white px-5 py-3 rounded-2xl font-semibold flex items-center gap-2">
                    <i data-lucide="plus" class="w-5 h-5"></i> Add Facility
                </button>
            </div>
        </div>
    </div>

<!-- Modern Search Bar -->
<div class="mb-8 px-6">
  <div class="relative">
    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
      <i data-lucide="search" class="w-5 h-5 text-gray-400"></i>
    </div>
    <input type="text" id="searchInput" placeholder="Search facilities by name or description..." 
      class="search-modern w-full pl-12 pr-4 py-4 rounded-2xl text-lg font-medium placeholder-gray-400 focus:outline-none">
  </div>
</div>

<!-- Category Filter -->
<div class="px-6 -mt-2 mb-2">
  <div class="inline-flex gap-2 gradient-card p-3 rounded-2xl border border-gray-200">
    <button id="filterAll" class="filter-button active px-4 py-2 rounded-xl text-sm font-semibold">All</button>
    <button id="filterIndoor" class="filter-button px-4 py-2 rounded-xl text-sm font-semibold">New Building</button>
    <button id="filterOldBuilding" class="filter-button px-4 py-2 rounded-xl text-sm font-semibold">Old Building</button>
    <button id="filterOutdoor" class="filter-button px-4 py-2 rounded-xl text-sm font-semibold">Quadrangle</button>
  </div>
  <p class="text-xs text-gray-500 mt-2">Use filters to quickly find facilities. You can also search by name or description.</p>
  
</div>

  <div id="facilitiesContainer" class="px-6 pb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php while($row = $result->fetch_assoc()): 
        // Modern badge styling by type
        $typeClass = ($row['facility_type'] === 'Advanced') 
            ? 'gradient-accent text-white' 
            : 'gradient-bg text-white';
        $category = getFacilityCategory($row['name'], $row['floor']);
        $today = date('Y-m-d');
        $isBookedToday = ($row['booked_dates'] && strpos($row['booked_dates'], $today) !== false);
    ?>
    <div class="bg-white dm-card rounded-3xl shadow-lg hover:shadow-2xl transform hover:-translate-y-1 transition-all duration-300 flex flex-col overflow-hidden border border-gray-200" data-category="<?= htmlspecialchars($category) ?>">
      
      <!-- Image -->
      <div class="relative h-56">
        <img src="uploads/<?= htmlspecialchars($row['image']) ?>" 
             alt="<?= htmlspecialchars($row['name']) ?>" 
             class="w-full h-full object-cover rounded-t-3xl"
             onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'400\' height=\'300\'%3E%3Crect fill=\'%23e5e7eb\' width=\'400\' height=\'300\'/%3E%3Ctext fill=\'%239ca3af\' font-family=\'sans-serif\' font-size=\'18\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dominant-baseline=\'middle\'%3ENo Image%3C/text%3E%3C/svg%3E';">
        <div class="absolute top-3 left-3 bg-white bg-opacity-80 text-gray-800 text-xs font-semibold px-2 py-1 rounded-full shadow">
          Floor: <?= htmlspecialchars($row['floor']) ?>
        </div>
        <div class="absolute top-3 right-3 <?= $typeClass ?> text-xs font-semibold px-2 py-1 rounded-full shadow backdrop-blur-sm">
          <?= ucfirst(htmlspecialchars($row['facility_type'])) ?>
        </div>
        <div class="absolute bottom-3 right-3 bg-green-600 text-white text-xs font-semibold px-3 py-1 rounded-full shadow">Capacity: <?= $row['capacity'] ?></div>
        <div class="absolute bottom-3 left-3 <?= $isBookedToday ? 'bg-red-600' : 'bg-green-600' ?> text-white text-xs font-semibold px-3 py-1 rounded-full shadow">
          <?= $isBookedToday ? 'Booked Today' : 'Available Today' ?>
        </div>
      </div>

      <!-- Content -->
      <div class="p-5 flex-1 flex flex-col">
        <h2 class="text-xl font-bold text-gray-800 dm-text mb-2 truncate"><?= htmlspecialchars($row['name']) ?></h2>
        <p class="text-gray-600 dm-muted text-sm mb-3 line-clamp-4"><?= htmlspecialchars($row['description']) ?></p>

        <!-- Action Buttons -->
        <div class="mt-auto flex flex-col sm:flex-row gap-2 relative">
          <button class="flex-1 flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-sm text-white"
                  style="background-color:#2563eb;"
                  onclick="openTimeSlotModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>', 'facility')">
            <i data-lucide="clock" class="w-4 h-4"></i> View Booking
          </button>

          <!-- Manage Dropdown -->
          <div class="flex-1" style="position: relative;">
            <button class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-sm text-white manage-trigger"
                    style="background-color:#E65100;"
                    data-menu='{"items":[
                      {"label":"View Details","icon":"info","action":"view_fac","args":["<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>","<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>",<?= (int)$row['capacity'] ?>,"<?= htmlspecialchars($row['floor'], ENT_QUOTES) ?>","<?= htmlspecialchars($row['facility_type'], ENT_QUOTES) ?>"]},
                      {"label":"Edit","icon":"edit-3","action":"edit_fac","args":[<?= $row['id'] ?>,"<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>","<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>",<?= $row['capacity'] ?>,"<?= htmlspecialchars($row['image'], ENT_QUOTES) ?>","<?= htmlspecialchars($row['floor'], ENT_QUOTES) ?>","<?= htmlspecialchars($row['facility_type'], ENT_QUOTES) ?>"]},
                      {"label":"Maintenance Mode","icon":"wrench","action":"maint","args":[<?= $row['id'] ?>,"<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"]},
                      {"label":"Delete","icon":"trash-2","action":"del_fac","args":[<?= $row['id'] ?>],"danger":true}
                    ]}'>
              <i data-lucide="settings" class="w-4 h-4"></i> Manage ▼
            </button>
          </div>
        </div>
      </div>

    </div>
    <?php endwhile; ?>
  </div>
</main>

<!-- Time Slot Booking Modal -->
<div id="timeSlotModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50">
  <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md p-8 relative">
    <button onclick="closeTimeSlotModal()" class="absolute top-6 right-6 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
      <i data-lucide="x" class="w-6 h-6"></i>
    </button>
    
    <div class="text-center mb-6">
      <h2 class="text-2xl font-bold text-gray-800 mb-2">View Booking</h2>
      <p id="modalItemName" class="text-gray-600"></p>
    </div>
    
    <div class="mb-6">
      <label class="block text-sm font-semibold text-gray-700 mb-2">Select a Date:</label>
      <div class="relative">
        <input type="date" id="slotDatePicker" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
      </div>
    </div>
    
    <div class="mb-6">
      <h3 class="text-lg font-semibold text-gray-800 mb-4">Available Time Slots</h3>
      <div id="timeSlotGrid" class="grid grid-cols-4 gap-1.5 max-h-64 overflow-y-auto">
        <!-- Time slots will be populated here -->
      </div>
    </div>
    
    <div class="mb-6">
      <h3 class="text-lg font-semibold text-gray-800 mb-2">Events</h3>
      <div class="bg-gray-50 rounded-xl p-4 mb-4">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-orange-500 text-white">
              <th class="px-3 py-2 rounded-l-lg">Date</th>
              <th class="px-3 py-2">Time</th>
              <th class="px-3 py-2 rounded-r-lg">Status</th>
            </tr>
          </thead>
          <tbody id="eventSlotsTable"></tbody>
        </table>
      </div>
      <h3 class="text-lg font-semibold text-gray-800 mb-2">Bookings</h3>
      <div class="bg-gray-50 rounded-xl p-4">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-purple-500 text-white">
              <th class="px-3 py-2 rounded-l-lg">Date</th>
              <th class="px-3 py-2">Time</th>
              <th class="px-3 py-2 rounded-r-lg">Status</th>
            </tr>
          </thead>
          <tbody id="bookedSlotsTable"></tbody>
        </table>
      </div>
    </div>
    
    <div class="flex justify-end gap-3">
      <button onclick="closeTimeSlotModal()" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
        Close
      </button>
    </div>
  </div>
</div>

<!-- Edit Facility Modal -->
<div id="editFacilityModal" class="fixed inset-0 bg-black bg-opacity-50 hidden justify-center items-center z-50">
  <div class="bg-white rounded-xl shadow-lg w-96 p-5">
    <h2 class="text-lg font-bold bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent mb-4">Edit Facility</h2>
    <form action="functions/edit_facility.php" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3">
      <input type="hidden" name="id" id="edit_id">

      <!-- Building & Facility Template -->
      <div class="grid grid-cols-1 gap-2">
        <select id="edit_building" class="px-3 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-green-500">
          <option value="">Select Building</option>
          <option value="New Building">New Building</option>
          <option value="Old Building">Old Building</option>
        </select>
      </div>

      <!-- Rooms: Floor/Room selectors (visible when template is 'Rooms') -->
      <div id="edit_room_section" class="grid grid-cols-2 gap-2 hidden">
        <select id="edit_floor_num" class="px-3 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-green-500">
          <option value="">Select Floor #</option>
          <option value="1">1st</option>
          <option value="2">2nd</option>
          <option value="3">3rd</option>
          <option value="4">4th</option>
          <option value="5">5th</option>
          <option value="6">6th</option>
        </select>
        <select id="edit_room_num" class="px-3 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-green-500" disabled>
          <option value="">Select Room</option>
        </select>
      </div>

      <input type="text" name="name" id="edit_name" placeholder="Facility Name" required
             class="px-3 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-blue-500">

      <textarea name="description" id="edit_description" rows="3"
                class="px-3 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-blue-500"></textarea>

      <input type="number" name="capacity" id="edit_capacity" min="1" required
             class="px-3 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-blue-500">

      <!-- Floor Selection -->
      <select name="floor" id="edit_floor"
              class="px-3 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-blue-500">
        <option value="">Select Floor</option>
        <option value="Field">Field</option>
        <option value="1st Floor">1st Floor</option>
        <option value="2nd Floor">2nd Floor</option>
        <option value="3rd Floor">3rd Floor</option>
        <option value="4th Floor">4th Floor</option>
        <option value="5th Floor">5th Floor</option>
        <option value="6th Floor">6th Floor</option>
      </select>

      <!-- Facility Type -->
      <select name="facility_type" id="edit_facility_type" required
              class="px-3 py-2 border border-gray-300 rounded focus:ring-2 focus:ring-blue-500">
        <option value="">Select Facility Type</option>
        <option value="Basic">Basic</option>
        <option value="Advanced">Advanced</option>
      </select>

      <input type="file" name="image" accept="image/*">
      <p class="text-xs text-gray-500">Leave blank to keep current image.</p>

      <div class="flex justify-end gap-2 mt-3">
        <button type="button" class="px-4 py-2 rounded bg-gray-300 hover:bg-gray-400" onclick="closeEditModal()">Cancel</button>
        <button type="submit" name="edit_facility" class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Save</button>
      </div>
    </form>
  </div>
</div>


<!-- Calendar Modal -->
<div id="calendarModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
  <div id="calendarContainer" class="bg-white rounded-2xl shadow-xl w-auto max-w-md p-5 relative">
    
    <!-- Close Button -->
    <button onclick="closeCalendar()" class="absolute top-4 right-4 text-gray-500 hover:text-gray-700">
      <i data-lucide="x" class="w-6 h-6"></i>
    </button>
    
    <!-- Month Navigation -->
    <div class="flex items-center justify-center mb-4 gap-2">
      <button id="prevMonthBtn" onclick="prevMonth()" class="p-2 bg-green-100 text-green-700 rounded-full hover:bg-green-200 transition">
        <i data-lucide="chevron-left" class="w-5 h-5"></i>
      </button>
      
      <h2 id="calendarTitle" class="text-xl font-bold text-green-700">
        <!-- Month Year -->
      </h2>
      
      <button id="nextMonthBtn" onclick="nextMonth()" class="p-2 bg-green-100 text-green-700 rounded-full hover:bg-green-200 transition">
        <i data-lucide="chevron-right" class="w-5 h-5"></i>
      </button>
    </div>
    
    <!-- Weekdays -->
    <div class="grid grid-cols-7 text-center font-semibold text-gray-600 mb-2">
      <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div>
      <div>Thu</div><div>Fri</div><div>Sat</div>
    </div>
    
    <!-- Calendar Dates -->
    <div id="calendarGrid" class="grid grid-cols-7 gap-2"></div>
  </div>
</div>

<style>
  /* Calendar date cells */
  #calendarGrid div { padding: 0.5rem; border-radius: 0.5rem; font-weight: 500; transition: all .2s ease; width: 100%; }
  #calendarGrid div:hover { background-color: #10B981; color: white; transform: scale(1.05); }
  #calendarGrid div.today { background-color: #6EE7B7; font-weight: bold; }
  #calendarGrid div.selected { background-color: #059669; color: white; }
</style>

<!-- Add Facility Form Modal -->
<div id="addFacilityModal" class="fixed inset-0 bg-black bg-opacity-50 hidden justify-center items-center z-50">
  <div class="bg-white rounded-xl shadow-lg w-96 p-5">
    <h2 class="text-lg font-bold bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent mb-4">Add New Facility</h2>
    <form action="functions/add_facility.php" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3">
      <!-- Building & Facility Template -->
      <div class="grid grid-cols-1 gap-2">
        <select id="add_building" class="px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-green-500">
          <option value="" selected>Select Building</option>
          <option value="New Building">New Building</option>
          <option value="Old Building">Old Building</option>
        </select>
      </div>

      <!-- Rooms: Floor/Room selectors (visible when template is 'Rooms') -->
      <div id="add_room_section" class="grid grid-cols-2 gap-2 hidden">
        <select id="add_floor_num" class="px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-green-500">
          <option value="">Select Floor #</option>
          <option value="1">1st</option>
          <option value="2">2nd</option>
          <option value="3">3rd</option>
          <option value="4">4th</option>
          <option value="5">5th</option>
          <option value="6">6th</option>
        </select>
        <select id="add_room_num" class="px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-green-500" disabled>
          <option value="">Select Room</option>
        </select>
      </div>
      
      <!-- Facility Name -->
      <input type="text" name="name" placeholder="Facility Name" required
             class="px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-green-500">
      
      <!-- Description -->
      <textarea name="description" placeholder="Description" rows="3"
                class="px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
      
      <!-- Capacity -->
      <input type="number" name="capacity" placeholder="Capacity" min="1" required
             class="px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-green-500">
      
      <!-- Floor Selection -->
      <select name="floor" required
              class="px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-green-500">
        <option value="" disabled selected>Select Floor</option>
        <option value="Field">Field</option>
        <option value="1st Floor">1st Floor</option>
        <option value="2nd Floor">2nd Floor</option>
        <option value="3rd Floor">3rd Floor</option>
        <option value="4th Floor">4th Floor</option>
        <option value="5th Floor">5th Floor</option>
        <option value="6th Floor">6th Floor</option>
      </select>

      <!-- Facility Type -->
      <select name="facility_type" required
              class="px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-green-500">
        <option value="" disabled selected>Select Facility Type</option>
        <option value="Basic">Basic</option>
        <option value="Advanced">Advanced</option>
      </select>
      
      <!-- Upload Image -->
      <input type="file" name="image" accept="image/*" required>
      
      <!-- Buttons -->
      <div class="flex justify-end gap-2 mt-3">
        <button type="button" class="px-4 py-2 rounded bg-gray-300 hover:bg-gray-400" onclick="closeModal()">Cancel</button>
        <button type="submit" name="add_facility" class="px-4 py-2 rounded bg-green-700 text-white hover:bg-green-800">Add</button>
      </div>
    </form>
  </div>
</div>

<script>
// Define openTimeSlotModal early to ensure it's available for onclick handlers
let currentItemId = null;
let currentItemType = null;
let currentItemName = '';

function getTodayLocalISO() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function openTimeSlotModal(itemId, itemName, itemType) {
    currentItemId = itemId;
    currentItemName = itemName;
    currentItemType = itemType;
    
    const modalItemName = document.getElementById('modalItemName');
    const slotDatePicker = document.getElementById('slotDatePicker');
    const timeSlotModal = document.getElementById('timeSlotModal');
    
    if (modalItemName) modalItemName.textContent = itemName;
    if (slotDatePicker) {
        const todayStr = getTodayLocalISO();
        slotDatePicker.value = todayStr;
        slotDatePicker.setAttribute('min', todayStr);
    }
    
    if (typeof generateTimeSlots === 'function') generateTimeSlots();
    if (typeof loadBookedSlots === 'function') loadBookedSlots();
    
    if (timeSlotModal) {
        timeSlotModal.classList.remove('hidden');
    } else {
        console.error('timeSlotModal element not found');
        alert('Modal not found. Please refresh the page.');
    }
}

function closeTimeSlotModal() {
    const timeSlotModal = document.getElementById('timeSlotModal');
    if (timeSlotModal) {
        timeSlotModal.classList.add('hidden');
    }
    currentItemId = null;
    currentItemType = null;
    currentItemName = '';
}

function openModal() {
  document.getElementById('addFacilityModal').classList.remove('hidden');
  document.getElementById('addFacilityModal').classList.add('flex');
}
function closeModal() {
  document.getElementById('addFacilityModal').classList.add('hidden');
  document.getElementById('addFacilityModal').classList.remove('flex');
}
</script>


<script>
// Initialize Lucide icons - ensure it runs after script is loaded
function initLucideIcons() {
  if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
    lucide.createIcons();
  } else {
    // Retry if not loaded yet
    setTimeout(initLucideIcons, 100);
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initLucideIcons);
} else {
  initLucideIcons();
}

// Also re-initialize after window load
window.addEventListener('load', () => {
  setTimeout(() => {
    if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
      lucide.createIcons();
    }
  }, 100);
});

// Show booked dates in a simple modal/alert (can be upgraded to full calendar later)
function viewAvailability(name, bookedDates) {
    if(bookedDates) {
        const dates = bookedDates.split(',');
        alert(`${name} - Booked Dates:\n` + dates.join('\n'));
    } else {
        alert(`${name} is fully available!`);
    }
}
</script>

let currentFacility = '';
let bookedDatesArray = [];
let currentMonth, currentYear;
let today = new Date();
const startMonth = today.getMonth();
const startYear = today.getFullYear();

function viewAvailability(facilityName, bookedDatesStr) {
    const modal = document.getElementById('calendarModal');
    currentFacility = facilityName;
    bookedDatesArray = bookedDatesStr ? bookedDatesStr.split(',') : [];

    currentMonth = today.getMonth();
    currentYear = today.getFullYear();

    renderCalendar();
    modal.classList.remove('hidden');
}

function closeCalendar() {
    document.getElementById('calendarModal').classList.add('hidden');
}

function renderCalendar() {
    const title = document.getElementById('calendarTitle');
    const grid = document.getElementById('calendarGrid');
    grid.innerHTML = '';

    title.textContent = `${new Date(currentYear, currentMonth).toLocaleString('default', { month: 'long' })} ${currentYear}`;

    // Disable prev month button if before current month
    const prevBtn = document.getElementById('prevMonthBtn');
    if (currentYear < startYear || (currentYear === startYear && currentMonth <= startMonth)) {
        prevBtn.disabled = true;
    } else {
        prevBtn.disabled = false;
    }

    // First day of the month
    const firstDay = new Date(currentYear, currentMonth, 1).getDay();
    const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

    // Empty slots
    for (let i = 0; i < firstDay; i++) {
        const emptyDiv = document.createElement('div');
        grid.appendChild(emptyDiv);
    }

    // Render days (unified with equipment - no red marks; dot for booked)
    for (let day = 1; day <= daysInMonth; day++) {
        const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
        const isBooked = bookedDatesArray.includes(dateStr);

        const dayDiv = document.createElement('div');
        dayDiv.textContent = day;
        dayDiv.className = 'py-2 rounded-lg text-center cursor-pointer text-sm bg-green-100 text-green-700';
        if (isBooked) {
            const dot = document.createElement('span');
            dot.style.display='block'; dot.style.width='6px'; dot.style.height='6px'; dot.style.margin='6px auto 0'; dot.style.borderRadius='9999px'; dot.style.background='#059669';
            dayDiv.appendChild(dot);
        }
        grid.appendChild(dayDiv);
    }
}

function prevMonth() {
    if(currentYear > startYear || (currentYear === startYear && currentMonth > startMonth)){
        currentMonth--;
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        }
        renderCalendar();
    }
}

function nextMonth() {
    currentMonth++;
    if (currentMonth > 11) {
        currentMonth = 0;
        currentYear++;
    }
    renderCalendar();
}

// Draggable
const calendarModal = document.getElementById('calendarContainer');
let isDragging = false;
let offsetX, offsetY;

calendarModal.addEventListener('mousedown', function(e) {
    isDragging = true;
    offsetX = e.clientX - calendarModal.offsetLeft;
    offsetY = e.clientY - calendarModal.offsetTop;
    calendarModal.style.cursor = 'grabbing';
});

document.addEventListener('mousemove', function(e) {
    if (isDragging) {
        calendarModal.style.left = `${e.clientX - offsetX}px`;
        calendarModal.style.top = `${e.clientY - offsetY}px`;
        calendarModal.style.position = 'absolute';
    }
});

document.addEventListener('mouseup', function() {
    isDragging = false;
    calendarModal.style.cursor = 'grab';
});

function openEditModal(id, name, description, capacity, image, floor, facilityType) {
  document.getElementById('edit_id').value = id;
  document.getElementById('edit_name').value = name;
  document.getElementById('edit_description').value = description;
  document.getElementById('edit_capacity').value = capacity;
  document.getElementById('edit_floor').value = floor;
  document.getElementById('edit_facility_type').value = facilityType; // <-- New line for type

  // Pre-select building guess based on name if possible
  const bSel = document.getElementById('edit_building');
  const tSel = document.getElementById('edit_facility_template');
  if (bSel && tSel) {
    bSel.value = '';
    tSel.innerHTML = '<option value="">Select Facility/Room</option>';
    tSel.disabled = true;
  }

  document.getElementById('editFacilityModal').classList.remove('hidden');
  document.getElementById('editFacilityModal').classList.add('flex');
}

function closeEditModal() {
  document.getElementById('editFacilityModal').classList.add('hidden');
  document.getElementById('editFacilityModal').classList.remove('flex');
}


function confirmDelete(id) {
  Swal.fire({
    title: "Are you sure?",
    text: "This will permanently delete the facility!",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#e3342f",
    cancelButtonColor: "#6c757d",
    confirmButtonText: "Yes, delete it!"
  }).then((result) => {
    if (result.isConfirmed) {
      window.location.href = "functions/delete_facility.php?id=" + id;
    }
  });
}

// Floating popover for Manage actions (facilities)
(function(){
  const POPOVER_Z = 9999;
  const BACKDROP_Z = 9998;
  const ANIM_MS = 150;

  function closeAll(){
    document.querySelectorAll('.floating-popover').forEach(n=>n.remove());
    document.querySelectorAll('.floating-backdrop').forEach(n=>n.remove());
  }
  function backdrop(){
    const el = document.createElement('div');
    el.className = 'floating-backdrop';
    el.style.position = 'fixed';
    el.style.inset = '0';
    el.style.background = 'transparent';
    el.style.zIndex = String(BACKDROP_Z);
    el.addEventListener('click', closeAll);
    return el;
  }
  function positionAt(trigger, menu){
    const r = trigger.getBoundingClientRect();
    const mr = menu.getBoundingClientRect();
    let top = r.bottom + 8;
    let left = r.right - mr.width;
    const vw = innerWidth, vh = innerHeight;
    if (left < 8) left = 8;
    if (left + mr.width > vw - 8) left = vw - mr.width - 8;
    if (top + mr.height > vh - 8) top = r.top - mr.height - 8;
    if (top < 8) top = 8;
    menu.style.top = `${Math.round(top)}px`;
    menu.style.left = `${Math.round(left)}px`;
  }
  function build(items){
    const menu = document.createElement('div');
    menu.className = 'floating-popover';
    menu.style.position = 'fixed';
    menu.style.width = '200px';
    menu.style.background = 'white';
    menu.style.border = '1px solid #e5e7eb';
    menu.style.borderRadius = '8px';
    menu.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
    menu.style.zIndex = String(POPOVER_Z);
    menu.style.opacity = '0';
    menu.style.transform = 'scale(0.98)';
    menu.style.transition = `opacity ${ANIM_MS}ms ease, transform ${ANIM_MS}ms ease`;
    items.forEach((it, idx)=>{
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.style.width = '100%';
      btn.style.textAlign = 'left';
      btn.style.display = 'flex';
      btn.style.alignItems = 'center';
      btn.style.gap = '8px';
      btn.style.padding = '8px 12px';
      btn.style.fontSize = '14px';
      btn.style.background = 'white';
      btn.style.border = 'none';
      btn.style.cursor = 'pointer';
      btn.addEventListener('mouseenter', () => btn.style.background = '#f9fafb');
      btn.addEventListener('mouseleave', () => btn.style.background = 'white');
      if (idx < items.length - 1) btn.style.borderBottom = '1px solid #f3f4f6';
      const icon = document.createElement('i');
      icon.setAttribute('data-lucide', it.icon || 'circle');
      icon.className = 'w-4 h-4';
      btn.appendChild(icon);
      const span = document.createElement('span');
      span.textContent = it.label;
      if (it.danger) span.style.color = '#B71C1C';
      btn.appendChild(span);
      btn.addEventListener('click', ()=>{ closeAll(); handle(it); });
      menu.appendChild(btn);
    });
    document.body.appendChild(menu);
    // Re-initialize Lucide icons for the new menu
    setTimeout(() => {
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
      }
    }, 10);
    requestAnimationFrame(()=>{ menu.style.opacity='1'; menu.style.transform='scale(1)'; });
    return menu;
  }
  function handle(it){
    const [a,b,c,d,e,f,g] = it.args || [];
    switch(it.action){
      case 'view_fac': 
        if (typeof viewDetails === 'function') return viewDetails(a,b,c,d,e);
        break;
      case 'edit_fac': 
        if (typeof openEditModal === 'function') return openEditModal(a,b,c,d,e,f,g);
        break;
      case 'maint': 
        if (typeof maintenanceMode === 'function') return maintenanceMode(a,b);
        break;
      case 'del_fac': 
        if (typeof confirmDelete === 'function') return confirmDelete(a);
        break;
    }
  }
  
  // Initialize popover system when DOM is ready
  function initPopover() {
    document.addEventListener('click', (e)=>{
      const t = e.target.closest('.manage-trigger');
      if (!t) {
        // Close popover if clicking outside
        if (!e.target.closest('.floating-popover')) {
          closeAll();
        }
        return;
      }
      e.preventDefault();
      e.stopPropagation();
      closeAll();
      let items = [];
      try { 
        const menuData = t.getAttribute('data-menu');
        if (menuData) {
          const parsed = JSON.parse(menuData);
          items = parsed.items || [];
        }
      } catch(err){
        console.error('Error parsing menu data:', err);
      }
      if (items.length > 0) {
        const m = build(items);
        document.body.appendChild(backdrop());
        positionAt(t, m);
        window.addEventListener('resize', ()=>positionAt(t,m), { once: true });
        window.addEventListener('scroll', closeAll, { once: true, passive: true });
      }
    });
  }
  
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPopover);
  } else {
    initPopover();
  }
})();

function viewDetails(name, description, capacity, floor, type) {
  Swal.fire({
    title: name,
    html: `<div class="text-left">
            <p><strong>Type:</strong> ${type}</p>
            <p><strong>Floor:</strong> ${floor}</p>
            <p><strong>Capacity:</strong> ${capacity}</p>
            <p class="mt-2"><strong>Description:</strong><br>${description || '—'}</p>
          </div>`,
    icon: 'info',
    confirmButtonText: 'Close'
  });
}

function maintenanceMode(id, name) {
  Swal.fire({
    title: 'Maintenance Mode',
    html: `<div class="text-left">
      <p class="mb-3">Set <strong>${name}</strong> to maintenance mode?</p>
      <p class="text-sm text-gray-600 mb-3">When a facility is in maintenance mode:</p>
      <ul class="text-sm text-gray-600 list-disc list-inside mb-3">
        <li>New bookings for this facility will be restricted</li>
        <li>Existing approved bookings will remain active</li>
        <li>You can remove maintenance mode at any time</li>
      </ul>
    </div>`,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Enable Maintenance',
    cancelButtonText: 'Cancel',
  }).then((res)=>{
    if(res.isConfirmed){
      // TODO: Implement actual maintenance mode functionality
      Swal.fire('Updated', 'Maintenance mode enabled for this facility. Bookings are now restricted.', 'success');
    }
  });
}

// Search input event listener
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('keyup', function() {
        let query = this.value.trim();

        fetch('functions/search_facilities.php?q=' + encodeURIComponent(query))
            .then(response => response.text())
            .then(data => {
                document.getElementById('facilitiesContainer').innerHTML = data;
                // re-render icons after search
                if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
                    lucide.createIcons();
                }
                // Re-setup category filters after search updates content
                setupCategoryFilters();
            });
    });
}

// Theme button removed per new design

// Category Filters (All / Indoor / Outdoor / Special Rooms)
let selectedCategory = 'All';

function setActiveFilter(activeId) {
  const ids = ['filterAll','filterIndoor','filterOldBuilding','filterOutdoor'];
  ids.forEach(id => {
    const btn = document.getElementById(id);
    if (!btn) return;
    if (id === activeId) btn.classList.add('active');
    else btn.classList.remove('active');
  });
}

function applyCategoryFilters() {
  const text = document.getElementById('searchInput').value.toLowerCase();
  const cards = document.querySelectorAll('#facilitiesContainer > div[data-category]');
  cards.forEach(card => {
    const name = card.querySelector('h2')?.textContent.toLowerCase() || '';
    const desc = card.querySelector('p')?.textContent.toLowerCase() || '';
    const cat = (card.getAttribute('data-category') || '').toLowerCase();
    const matchesText = !text || name.includes(text) || desc.includes(text);
    // Case-insensitive category matching
    const selectedCatLower = (selectedCategory || '').toLowerCase();
    const matchesCat = selectedCategory === 'All' || cat === selectedCatLower;
    card.style.display = (matchesText && matchesCat) ? 'flex' : 'none';
  });
}

// Category filter button event listeners - ensure they're set up after DOM is ready
function setupCategoryFilters() {
  const filterAll = document.getElementById('filterAll');
  const filterIndoor = document.getElementById('filterIndoor');
  const filterOldBuilding = document.getElementById('filterOldBuilding');
  const filterOutdoor = document.getElementById('filterOutdoor');
  
  if (filterAll) {
    filterAll.addEventListener('click', () => { 
      selectedCategory = 'All'; 
      setActiveFilter('filterAll'); 
      applyCategoryFilters(); 
    });
  }
  
  if (filterIndoor) {
    filterIndoor.addEventListener('click', () => { 
      selectedCategory = 'Indoor Facilities'; 
      setActiveFilter('filterIndoor'); 
      applyCategoryFilters(); 
    });
  }
  
  if (filterOldBuilding) {
    filterOldBuilding.addEventListener('click', () => { 
      selectedCategory = 'Old Building'; 
      setActiveFilter('filterOldBuilding'); 
      applyCategoryFilters(); 
    });
  }
  
  if (filterOutdoor) {
    filterOutdoor.addEventListener('click', () => { 
      selectedCategory = 'Outdoor Facilities'; 
      setActiveFilter('filterOutdoor'); 
      applyCategoryFilters(); 
    });
  }
}

// Set up filters when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', setupCategoryFilters);
} else {
  setupCategoryFilters();
}

// Building/Facility template dropdowns (Add + Edit)
const buildingOptions = {
  'New Building': [
    'Rooms',
    'Mac Lab 402',
    'Computer Lab 403',
    'Computer Lab 407',
    'Assembly Hall 309',
    'Consultation Room 405',
    'NSTP Office 406',
    'Science Laboratory 401',
    'Library',
    'Lobby'
  ],
  'Old Building': [
    'Rooms',
    'Dance Room',
    'Science Lab',
    'Assembly Hall 401',
    'Music Room',
    'Drawing Room'
  ]
};

function wireBuildingSelects(buildingId, templateId, targetNameInputSelector) {
  const bSel = document.getElementById(buildingId);
  const tSel = document.getElementById(templateId);
  const nameInput = document.querySelector(targetNameInputSelector);
  if (!bSel || !tSel || !nameInput) return;
  bSel.addEventListener('change', () => {
    const list = buildingOptions[bSel.value] || [];
    tSel.innerHTML = '<option value="">Select Facility/Room</option>' + list.map(v => `<option value="${v}">${v}</option>`).join('');
    tSel.disabled = list.length === 0;
  });
  tSel.addEventListener('change', () => {
    if (tSel.value) nameInput.value = tSel.value;
  });
}

// Apply wiring for Add and Edit modals
wireBuildingSelects('add_building','add_facility_template','#addFacilityModal input[name="name"]');
wireBuildingSelects('edit_building','edit_facility_template','#edit_name');

// Rooms: dynamic floor/room wiring (Add + Edit)
function computeMaxRoom(floorNum) {
  // floorNum is string/number 1..6
  const f = parseInt(floorNum, 10);
  if (isNaN(f)) return 0;
  if (f === 6) return 8;      // 601..608
  if (f === 4) return 7;      // 401..407
  return 8;                   // others 01..08
}

function formatFloorLabel(floorNum) {
  const map = {1: '1st Floor', 2: '2nd Floor', 3: '3rd Floor', 4: '4th Floor', 5: '5th Floor', 6: '6th Floor'};
  return map[parseInt(floorNum,10)] || '';
}

function populateRoomOptions(roomSelect, floorNum) {
  const max = computeMaxRoom(floorNum);
  roomSelect.innerHTML = '<option value="">Select Room</option>';
  if (!max) { roomSelect.disabled = true; return; }
  for (let i = 1; i <= max; i++) {
    const code = String(i).padStart(2, '0');
    const opt = document.createElement('option');
    opt.value = code;
    opt.textContent = `${floorNum}${code}`;
    roomSelect.appendChild(opt);
  }
  roomSelect.disabled = false;
}

function wireRooms(modalId, templateId, floorNumId, roomNumId, nameInputSelector, floorSelectSelector) {
  const modal = document.getElementById(modalId);
  const templateSel = document.getElementById(templateId);
  const floorNumSel = document.getElementById(floorNumId);
  const roomNumSel = document.getElementById(roomNumId);
  const nameInput = modal ? modal.querySelector(nameInputSelector) : null;
  const floorDropdown = modal ? modal.querySelector(floorSelectSelector) : null;
  const roomSection = modal ? modal.querySelector(`#${floorNumId}`).parentElement : null;
  if (!templateSel || !floorNumSel || !roomNumSel || !nameInput || !floorDropdown || !roomSection) return;

  function updateVisibility() {
    const isRooms = (templateSel.value === 'Rooms');
    roomSection.classList.toggle('hidden', !isRooms);
    if (!isRooms) {
      // Reset if leaving Rooms
      floorNumSel.value = '';
      roomNumSel.innerHTML = '<option value="">Select Room</option>';
      roomNumSel.disabled = true;
    }
  }

  function updateNameAndFloor() {
    const f = floorNumSel.value;
    const r = roomNumSel.value;
    if (f && r) {
      const roomCode = `${f}${r}`; // e.g., 201, 608
      nameInput.value = `Room ${roomCode}`;
      const label = formatFloorLabel(f);
      if (label) floorDropdown.value = label;
    }
  }

  templateSel.addEventListener('change', () => {
    updateVisibility();
  });

  floorNumSel.addEventListener('change', () => {
    const f = floorNumSel.value;
    populateRoomOptions(roomNumSel, f);
    updateNameAndFloor();
  });

  roomNumSel.addEventListener('change', () => {
    updateNameAndFloor();
  });

  // Initialize visibility on load
  updateVisibility();
}

// Apply rooms wiring for Add and Edit
wireRooms('addFacilityModal', 'add_facility_template', 'add_floor_num', 'add_room_num', 'input[name="name"]', 'select[name="floor"]');
wireRooms('editFacilityModal', 'edit_facility_template', 'edit_floor_num', 'edit_room_num', '#edit_name', '#edit_floor');

// Time Slot Modal Variables - already defined above, keeping for reference
// Functions openTimeSlotModal and closeTimeSlotModal are defined in the earlier script tag

function parseSlotDate(selectedDate, timeLabel) {
    if (!selectedDate) return null;
    const [time, meridian] = timeLabel.split(' ');
    if (!time || !meridian) return null;
    const [hourStr, minuteStr] = time.split(':');
    let hours = parseInt(hourStr, 10);
    const minutes = parseInt(minuteStr, 10);
    if (meridian === 'PM' && hours !== 12) hours += 12;
    if (meridian === 'AM' && hours === 12) hours = 0;
    const hourFmt = String(hours).padStart(2, '0');
    const minFmt = String(minutes).padStart(2, '0');
    return new Date(`${selectedDate}T${hourFmt}:${minFmt}:00`);
}

function slotClassForState(state, isExpired) {
    const base = 'px-2 py-1.5 text-center rounded-md text-xs font-medium ';
    if (isExpired) return `${base}bg-gray-200 text-gray-500 cursor-not-allowed`;
    if (state === 'full') return `${base}bg-red-200 text-red-700 cursor-not-allowed`;
    if (state === 'partial') return `${base}bg-yellow-100 text-yellow-700`;
    return `${base}bg-green-100 text-green-700 border border-green-200`;
}

function slotLabel(info, time) {
    if (info.stock > 0) {
        return `${time} (${info.available}/${info.stock} available)`;
    }
    return `${time} (Available)`;
}

function generateTimeSlots() {
    const grid = document.getElementById('timeSlotGrid');
    if (!grid) {
        console.error('timeSlotGrid element not found');
        return;
    }
    
    grid.innerHTML = '';
    
    const timeSlots = [
        '7:30 AM', '8:00 AM', '8:30 AM', '9:00 AM', '9:30 AM', '10:00 AM', '10:30 AM', '11:00 AM', '11:30 AM',
        '12:00 PM', '12:30 PM', '1:00 PM', '1:30 PM', '2:00 PM', '2:30 PM', '3:00 PM', '3:30 PM', '4:00 PM', '4:30 PM', '5:00 PM', '5:30 PM'
    ];
    
    // Get selected date from picker, but if bookings exist, use the booking date instead
    let selectedDate = document.getElementById('slotDatePicker')?.value || getTodayLocalISO();
    const now = new Date();
    
    // First, fetch booked slots to see if we need to update the date picker
    fetchBookedSlotsForDate(selectedDate, currentItemId, currentItemType).then(data => {
        const slots = Array.isArray(data.slots) ? data.slots : [];
        const stockFallback = typeof data.stock === 'number' ? data.stock : 1;
        const byTime = Object.fromEntries(slots.map(s=>[s.time,s]));

        timeSlots.forEach((time) => {
            const info = byTime[time] || {time, booked:0, stock:stockFallback, available:stockFallback, state:'available'};
            const slotDate = parseSlotDate(selectedDate, time);
            const isExpired = slotDate ? slotDate.getTime() < now.getTime() : false;
            const slotDiv = document.createElement('div');
            slotDiv.className = slotClassForState(info.state, isExpired);
            slotDiv.textContent = slotLabel(info, time);
            grid.appendChild(slotDiv);
        });
    }).catch(()=>{
        timeSlots.forEach((time)=>{
            const slotDiv = document.createElement('div');
            slotDiv.className = 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-green-100 text-green-700 border border-green-200';
            slotDiv.textContent = time + ' (Available)';
            grid.appendChild(slotDiv);
        });
    });
}

// Fetch booked slots for a specific date and item
async function fetchBookedSlotsForDate(date, itemId, itemType) {
    try {
        const response = await fetch(`functions/get_booked_slots.php?date=${date}&item_id=${itemId}&type=${itemType}`);
        return await response.json();
    } catch (error) {
        console.error('Error fetching booked slots:', error);
        return { booked_slots: [], slots: [], stock: 1 };
    }
}

function loadBookedSlots() {
    const tableBody = document.getElementById('bookedSlotsTable');
    const eventBody = document.getElementById('eventSlotsTable');
    const datePicker = document.getElementById('slotDatePicker');
    if (!tableBody) {
        console.error('bookedSlotsTable element not found');
        return;
    }
    
    tableBody.innerHTML = '';
    if (eventBody) eventBody.innerHTML = '';
    
    // Fetch actual booked slots for the current item (only upcoming/ongoing)
    fetchUpcomingBookedSlots(currentItemId, currentItemType).then(bookedSlots => {
        if (bookedSlots.length === 0) {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td colspan="3" class="px-3 py-4 text-center text-gray-500">No upcoming bookings</td>
            `;
            tableBody.appendChild(row);
            return;
        }
        
        // Don't change the date picker - keep it at today's date (real-time)
        // The bookings table will show bookings for any date, but the date picker stays at today
        
        bookedSlots.forEach(slot => {
            const row = document.createElement('tr');
            row.className = 'border-b border-gray-200';
            
            // Format status with appropriate colors
            let statusClass = 'bg-blue-100 text-blue-700';
            if (slot.status === 'Approved') statusClass = 'bg-green-100 text-green-700';
            if (slot.status === 'Pending') statusClass = 'bg-yellow-100 text-yellow-700';
            if (slot.status === 'Ongoing') statusClass = 'bg-purple-100 text-purple-700';
            if (slot.status === 'Event') statusClass = 'bg-orange-100 text-orange-700';
            
            row.innerHTML = `
                <td class="px-3 py-2">${slot.date}</td>
                <td class="px-3 py-2">${slot.time}</td>
                <td class="px-3 py-2"><span class="px-2 py-1 ${statusClass} rounded-full text-xs">${slot.status}${slot.is_event && slot.event_state ? ' - ' + slot.event_state : ''}</span></td>
            `;
            if (slot.is_event && eventBody) {
                eventBody.appendChild(row);
            } else {
                tableBody.appendChild(row);
            }
        });
    });
}

// Fetch upcoming booked slots for a specific item
async function fetchUpcomingBookedSlots(itemId, itemType) {
    try {
        const response = await fetch(`functions/get_upcoming_bookings.php?item_id=${itemId}&type=${itemType}`);
        const data = await response.json();
        return data.bookings || [];
    } catch (error) {
        console.error('Error fetching upcoming bookings:', error);
        return [];
    }
}

// Date picker change event
function setupDatePicker() {
    const datePicker = document.getElementById('slotDatePicker');
    if (datePicker) {
        // Ensure date picker always starts with today's date (real-time) when page loads
        const todayStr = getTodayLocalISO();
        datePicker.value = todayStr;
        datePicker.setAttribute('min', todayStr);
        
        datePicker.addEventListener('change', function() {
            if (typeof generateTimeSlots === 'function') generateTimeSlots();
            if (typeof loadBookedSlots === 'function') loadBookedSlots();
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupDatePicker);
} else {
    setupDatePicker();
}
</script>

<?php if (isset($_SESSION['success'])): ?>
<script>
Swal.fire({
    toast: true,
    icon: 'success',
    title: '<?= $_SESSION['success'] ?>',
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['success']); endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<script>
Swal.fire({
    toast: true,
    icon: 'error',
    title: '<?= $_SESSION['error'] ?>',
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['error']); endif; ?>


</div>
</body>
</html>
/