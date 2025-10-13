<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['student']);

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

function getEquipment($conn, $search = null) {
    // Availability: quantity - damaged - lost - booked(Approved+Pending) - event allocations
    $baseSql = "
        SELECT 
            e.id,
            e.name,
            e.description,
            e.quantity,
            e.equipment_type,
            e.image,
            COALESCE(e.damaged_count,0) AS damaged_count,
            COALESCE(e.lost_count,0)     AS lost_count,
            (
                SELECT COALESCE(SUM(b.quantity),0)
                FROM equipment_bookings b
                WHERE b.equipment_id=e.id AND b.status IN ('Approved','Pending')
            ) AS booked_qty,
            (
                SELECT COALESCE(SUM(ee.quantity),0)
                FROM event_equipment ee JOIN event ev ON ev.id=ee.event_id
                WHERE ee.equipment_id=e.id AND ev.status IN ('Upcoming','Ongoing')
            ) AS event_qty
        FROM equipment e";

    if (!empty($search)) {
        $baseSql .= " WHERE e.name LIKE ? OR e.description LIKE ?";
    }
    $baseSql .= " ORDER BY e.name ASC";

    $stmt = $conn->prepare($baseSql);
    if (!empty($search)) {
        $param = "%$search%";
        $stmt->bind_param("ss", $param, $param);
    }
    $stmt->execute();
    $res = $stmt->get_result();

    $equipmentList = [];
    while ($row = $res->fetch_assoc()) {
        $damaged = intval($row['damaged_count'] ?? 0);
        $lost    = intval($row['lost_count'] ?? 0);
        $booked  = intval($row['booked_qty'] ?? 0);
        $event   = intval($row['event_qty'] ?? 0);
        $row['available'] = max(0, intval($row['quantity']) - $damaged - $lost - $booked - $event);
        $equipmentList[] = $row;
    }

    return $equipmentList;
}


$searchTerm = $_GET['search'] ?? '';
$equipmentList = getEquipment($conn, $searchTerm);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Equipments | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">
  <!-- Top Bar -->
  <div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-green-700">Equipments</h1>
  </div>

  <div class="p-5">
    <form method="GET" class="flex flex-col sm:flex-row gap-3">
      <input type="text" name="search" placeholder="Search equipment..." 
        class="flex-1 px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500 focus:outline-none"
        value="<?= htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES) ?>">
      <button type="submit" 
        class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition flex items-center gap-2">
        <i data-lucide="search" class="w-5 h-5"></i> Search
      </button>
    </form>
  </div>

<!-- Equipment List -->
<div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
<?php foreach($equipmentList as $row): 
    $available = $row['available'];
    $displayDate = !empty($row['from_date']) 
        ? date("F j, Y", strtotime($row['from_date'])) 
        : "No date set";

    // Badge color based on type
    switch(strtolower($row['equipment_type'])) {
        case 'advanced': $typeBg='bg-orange-100 text-orange-800'; $typeIcon='<i data-lucide="cpu" class="w-3 h-3 inline-block mr-1"></i>'; break;
        case 'basic': $typeBg='bg-blue-100 text-blue-800'; $typeIcon='<i data-lucide="hard-drive" class="w-3 h-3 inline-block mr-1"></i>'; break;
        case 'premium': $typeBg='bg-purple-100 text-purple-800'; $typeIcon='<i data-lucide="star" class="w-3 h-3 inline-block mr-1"></i>'; break;
        default: $typeBg='bg-gray-100 text-gray-800'; $typeIcon='<i data-lucide="tool" class="w-3 h-3 inline-block mr-1"></i>';
    }

    // Availability color
    if ($available == 0) $availBg='bg-red-100 text-red-800';
    elseif ($available <= 2) $availBg='bg-yellow-100 text-yellow-800';
    else $availBg='bg-green-100 text-green-800';
?>
    <div class="bg-white rounded-2xl shadow-md hover:shadow-xl transform hover:-translate-y-1 transition flex flex-col overflow-hidden border border-gray-200">
        <div class="relative w-full h-56 sm:h-52 overflow-hidden rounded-t-2xl bg-gray-50 flex items-center justify-center">
            <img src="../admin/uploads/<?= htmlspecialchars($row['image']) ?>" 
                 alt="<?= htmlspecialchars($row['name']) ?>" 
                 class="max-h-full max-w-full object-contain p-4">

            <span class="absolute top-3 left-3 inline-flex items-center <?= $typeBg ?> text-xs font-semibold px-2 py-1 rounded-full shadow">
                <?= $typeIcon ?> <?= ucfirst(htmlspecialchars($row['equipment_type'])) ?>
            </span>
        </div>

        <div class="p-4 flex-1 flex flex-col justify-between">
            <div>
                <h2 class="text-lg font-bold text-green-700 flex items-center gap-2">
                    <?= $typeIcon ?> <?= htmlspecialchars($row['name']) ?>
                </h2>
                <p class="text-gray-600 text-sm mt-1 line-clamp-3"><?= htmlspecialchars($row['description']) ?></p>
                <p class="text-sm text-gray-500 mt-2">Booking Date: <?= $displayDate ?></p>
            </div>
            <div class="flex justify-between items-center mt-4">
                <span class="text-sm font-semibold px-2 py-1 rounded-full shadow <?= $availBg ?>">
                    Available: <?= $available ?>
                </span>

                <a href="#"
                   class="bookNowBtn bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-xl text-sm font-medium transition shadow-sm"
                   data-equipment-id="<?= (int)$row['id'] ?>"
                   data-equipment-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"
                   data-equipment-type="<?= strtolower($row['equipment_type']) ?>"
                   data-available="<?= $available ?>">
                   + New Booking
                </a>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

</main>


<script>
  lucide.createIcons(); // Initialize Lucide icons
</script>


<!-- Booking Modal (single instance) -->
<div id="bookingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4 overflow-y-auto">
  <div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
    
    <!-- Top Instruction Text -->
    <p class="text-center text-gray-600 mb-3 font-medium">Fill out Booking Form</p>

    <h2 class="text-xl font-bold mb-4 text-gray-800">
      New Booking <span id="bookingFor" class="text-green-700"></span>
    </h2>

    <!-- Hidden: equipment id -->
    <input type="hidden" id="equipmentId">
    <input type="hidden" id="equipmentType"> <!-- store equipment type here -->

<!-- Borrow Date Picker (with custom calendar) -->
<div class="mb-4">
  <label class="block font-medium mb-1 text-gray-700">From Date</label>
  
  <!-- Readonly input that opens calendar -->
  <input 
    type="text" 
    id="bookingDate" 
    readonly
    placeholder="Select a date"
    class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 cursor-pointer"
    onclick="openCalendar()"
  >
  
  <p class="text-xs text-gray-500 mt-1">Max 2 weeks ahead</p>
</div>


    <!-- Booking Type -->
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Booking Type</label>
      <select id="bookingType" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
        <option value="">Select Type</option>
        <option value="single">Within the Day</option>
        <option value="range">Multiple Days</option>
      </select>
    </div>

    <!-- Quantity Field -->
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Quantity</label>
      <input type="number" id="quantity" min="1" value="1" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
      <input type="hidden" id="availableQuantity">
      <p class="text-xs text-gray-500 mt-1" id="quantityInfo"></p>
    </div>

    <!-- Start/End Time (for single-day) -->
    <div id="timeReturnGroup" class="hidden mb-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div>
        <label class="block font-medium mb-1 text-gray-700">Start Time</label>
        <input type="time" id="startTimeSingle" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
      </div>
      <div>
        <label class="block font-medium mb-1 text-gray-700">Time of Return</label>
        <input type="time" id="returnTime" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
      </div>
      <p class="sm:col-span-2 text-xs text-gray-500">Students/Faculty: 7:30 AM–5:00 PM only</p>
    </div>

<!-- To Date (for multi-day) -->
<div id="dateReturnGroup" class="hidden mb-4">
  <label class="block font-medium mb-1 text-gray-700">To Date</label>
  <input type="date" id="returnDate" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
  <p class="text-xs text-gray-500 mt-1">Max 3 days after from date</p>
</div>

<!-- Start/End Time for Multi-day -->
<div id="timeRangeGroup" class="hidden mb-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
  <div>
    <label class="block font-medium mb-1 text-gray-700">Start Time (First Day)</label>
    <input type="time" id="startTimeRange" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
  </div>
  <div>
    <label class="block font-medium mb-1 text-gray-700">End Time (Last Day)</label>
    <input type="time" id="endTimeRange" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
  </div>
  <p class="sm:col-span-2 text-xs text-gray-500">Students/Faculty: 7:30 AM–5:30 PM only</p>
</div>



    <!-- Purpose Field -->
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Purpose / Academic Justification</label>
      <textarea id="purpose" rows="3" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Explain your purpose for borrowing"></textarea>
    </div>

    <!-- Faculty Approval (only for advanced equipment) -->
    <div id="facultyApprovalGroup" class="hidden mb-4">
      <label class="block font-medium mb-1 text-gray-700">Request Faculty Approval</label>
      <select id="facultyId" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
        <option value="">Select Faculty</option>
        <?php
          // Use centralized connect already required at top
          // $conn is available; no second include
          $facultyQuery = $conn->query("SELECT id, fname, lname FROM users WHERE role = 'faculty'");
          while ($faculty = $facultyQuery->fetch_assoc()) {
              echo "<option value='{$faculty['id']}'>{$faculty['fname']} {$faculty['lname']}</option>";
          }
        ?>
      </select>
      <p class="text-xs text-gray-500 mt-1">Required for advanced equipment</p>
    </div>

    <!-- Actions -->
    <div class="flex justify-end gap-3 mt-2">
      <button id="closeModal" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded-lg transition">Cancel</button>
<button id="saveBooking" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition">
  <span id="btnText">Submit</span>
  <svg id="btnSpinner" class="hidden animate-spin h-5 w-5 ml-2 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
  </svg>
</button>
    </div>

  </div>
</div>

<!-- Calendar Modal (for selecting From Date) -->
<div id="calendarModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4 sm:p-0">
  <div id="calendarContainer" 
    class="bg-white rounded-2xl shadow-2xl w-auto max-w-md sm:max-w-lg p-4 sm:p-6 relative transition-all duration-200 ease-in-out select-none">
    <button onclick="closeCalendar()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 transition-colors">
    <!-- Drag Handle (better UX) -->
    <div id="dragHandle" class="absolute top-0 left-0 w-full h-8 cursor-move"></div>

    <!-- Close Button -->
    <button onclick="closeCalendar()" 
      class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 transition-colors">
      <i data-lucide="x" class="w-6 h-6"></i>
    </button>

<!-- Month Navigation -->
<div class="flex items-center justify-center gap-3 mb-4">
  <button id="prevMonthBtn" onclick="prevMonth()" 
    class="p-2 sm:p-3 bg-gray-100 rounded-full hover:bg-gray-200 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
    <i data-lucide="chevron-left" class="w-5 h-5 sm:w-6 sm:h-6"></i>
  </button>
  <h2 id="calendarTitle" class="text-lg sm:text-xl font-bold text-green-600 text-center min-w-[120px]"></h2>
  <button onclick="nextMonth()" 
    class="p-2 sm:p-3 bg-gray-100 rounded-full hover:bg-gray-200 transition-colors">
    <i data-lucide="chevron-right" class="w-5 h-5 sm:w-6 sm:h-6"></i>
  </button>
</div>


    <!-- Weekdays -->
    <div class="grid grid-cols-7 text-center font-semibold text-gray-500 mb-2 text-xs sm:text-sm">
      <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div>
      <div>Thu</div><div>Fri</div><div>Sat</div>
    </div>

    <!-- Dates -->
    <div id="calendarGrid" class="grid grid-cols-7 gap-1 sm:gap-2 text-sm sm:text-base">
      <!-- Dates go here -->
    </div>
  </div>
</div>

<!-- Admin-style Slot Picker Modal (equipment - student) -->
<div id="slotPickerModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 relative">
    <button onclick="closeSlotPicker()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
      <i data-lucide="x" class="w-6 h-6"></i>
    </button>
    <div class="mb-4">
      <h2 class="text-xl font-bold text-gray-800">Select Time Slot</h2>
      <p id="slotItemName" class="text-gray-600 text-sm"></p>
    </div>
    <div class="mb-4">
      <label class="block text-sm font-semibold text-gray-700 mb-2">Select a Date</label>
      <input type="date" id="slotDatePickerEq" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
    </div>
    <div class="mb-2">
      <div class="flex items-center justify-between mb-2">
        <h3 class="text-sm font-semibold text-gray-700">Available Time Slots (7:30 AM – 5:30 PM)</h3>
        <button id="refreshSlotsBtnEq" class="text-green-700 text-xs font-semibold">Refresh</button>
      </div>
      <div id="slotGridEq" class="grid grid-cols-4 gap-1.5 max-h-64 overflow-y-auto"></div>
    </div>
    <div id="noBookingsEq" class="text-xs text-gray-500 mt-2 hidden">No upcoming bookings for this date.</div>
  </div>
</div>

<!-- Confirm Reservation Modal (equipment - student) -->
<div id="confirmModalEqS" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4 overflow-y-auto">
	<div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
		<h2 class="text-xl font-bold mb-4 text-gray-800">Confirm Reservation</h2>
		<div class="mb-3">
			<label class="block font-medium mb-1 text-gray-700">Booking Type</label>
			<select id="confirmTypeEqS" class="w-full border px-3 py-2 rounded-lg">
				<option value="single" selected>Within the Day</option>
				<option value="range">Multiple Days</option>
			</select>
		</div>
		<div class="space-y-2 text-sm text-gray-700 mb-3">
			<div class="flex justify-between"><span>Item</span><span id="confItemNameEqS"></span></div>
			<div class="flex justify-between"><span>Date</span><span id="confDateEqS"></span></div>
			<div class="flex justify-between"><span>Start</span><span id="confStartEqS"></span></div>
			<div class="flex justify-between"><span>End</span><span><select id="confEndSelectEqS" class="border px-2 py-1 rounded text-sm"></select></span></div>
		</div>
		<div id="rangeGroupEqS" class="hidden mb-3">
			<label class="block font-medium mb-1 text-gray-700">To Date</label>
			<input type="date" id="confToDateEqS" class="w-full border px-3 py-2 rounded-lg">
		</div>
		<div class="mb-3">
			<label class="block font-medium mb-1 text-gray-700">Quantity</label>
			<input type="number" id="quantityConfirmEqS" min="1" value="1" class="w-full border px-3 py-2 rounded-lg">
			<p class="text-xs text-gray-500 mt-1" id="quantityInfoConfirmEqS"></p>
		</div>
		<div id="facultyConfirmEqS" class="hidden mb-3">
			<label class="block font-medium mb-1 text-gray-700">Select Faculty for Approval</label>
			<select id="facultyConfirmSelectEqS" class="w-full border px-3 py-2 rounded-lg">
				<option value="">Select Faculty</option>
				<?php $facultyQuery2 = $conn->query("SELECT id, fname, lname FROM users WHERE role = 'faculty'"); while ($f = $facultyQuery2->fetch_assoc()) { echo "<option value='{$f['id']}'>{$f['fname']} {$f['lname']}</option>"; } ?>
			</select>
			<p class="text-xs text-gray-500 mt-1">Required for advanced equipment</p>
		</div>
		<div class="mb-4">
			<label class="block font-medium mb-1 text-gray-700">Purpose / Academic Justification</label>
			<textarea id="purposeConfirmEqS" rows="3" class="w-full border px-3 py-2 rounded-lg" placeholder="Explain your purpose"></textarea>
		</div>
		<div class="flex justify-end gap-3">
			<button id="closeConfirmEqS" class="px-4 py-2 bg-gray-300 rounded-lg">Cancel</button>
			<button id="submitConfirmEqS" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">Submit</button>
		</div>
	</div>
	<input type="hidden" id="confDateValEqS">
	<input type="hidden" id="confStartValEqS">
	<input type="hidden" id="confEquipIdEqS">
</div>

<script>
let bookedDatesArray = []; // Will hold [{date, status}, ...]

let currentMonth, currentYear;
let today = new Date();
const startMonth = today.getMonth();
const startYear = today.getFullYear();

let maxDate = new Date(today);
maxDate.setDate(today.getDate() + 14);

// 🔹 Fetch booked dates for the selected equipment (Approved + Pending fill)
function refreshBookedDatesForSelectedEquipment(){
  const eqId = document.getElementById('equipmentId')?.value;
  if (!eqId) { bookedDatesArray = []; return Promise.resolve(bookedDatesArray); }
  return fetch(`get_booked_dates.php?equipment_id=${encodeURIComponent(eqId)}`)
    .then(res => res.json())
    .then(data => {
      // Endpoint returns a list of fully-booked date strings (Y-m-d)
      bookedDatesArray = Array.isArray(data) ? data.map(d=>({date:d, status:'Approved'})) : [];
      return bookedDatesArray;
    })
    .catch(err => { console.error("Error fetching booked dates:", err); bookedDatesArray = []; return bookedDatesArray; });
}

function openCalendar() {
  currentMonth = today.getMonth();
  currentYear = today.getFullYear();
  renderCalendar();
  document.getElementById('calendarModal').classList.remove('hidden');
}

function closeCalendar() {
  document.getElementById('calendarModal').classList.add('hidden');
}

function renderCalendar() {
  const title = document.getElementById('calendarTitle');
  const grid = document.getElementById('calendarGrid');
  grid.innerHTML = '';

  title.textContent = `${new Date(currentYear, currentMonth).toLocaleString('default', { month: 'long' })} ${currentYear}`;

  // Disable prev button before today
  const prevBtn = document.getElementById('prevMonthBtn');
  prevBtn.disabled = (currentYear < startYear || (currentYear === startYear && currentMonth <= startMonth));

  const firstDay = new Date(currentYear, currentMonth, 1).getDay();
  const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

  for (let i = 0; i < firstDay; i++) grid.appendChild(document.createElement('div'));

  for (let day = 1; day <= daysInMonth; day++) {
    const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
    const thisDate = new Date(currentYear, currentMonth, day);

    // 🔹 Find booking info for this date
    const bookedEntry = bookedDatesArray.find(b => b.date === dateStr);
    const isPast = thisDate < new Date(today.getFullYear(), today.getMonth(), today.getDate());
    const isBeyondLimit = thisDate > maxDate;

    const dayDiv = document.createElement('div');
    dayDiv.textContent = day;

    if (isPast || isBeyondLimit) {
      dayDiv.className = "py-2 rounded-lg text-center text-gray-300 cursor-not-allowed";
    } else if (bookedEntry) {
      if (bookedEntry.status === "Pending") {
        dayDiv.className = "py-2 rounded-lg text-center bg-yellow-400 text-white cursor-not-allowed"; // Pending
      } else {
        dayDiv.className = "py-2 rounded-lg text-center bg-red-500 text-white cursor-not-allowed"; // Approved
      }
    } else {
      dayDiv.className = "py-2 rounded-lg text-center bg-green-100 text-green-700 hover:bg-green-200 cursor-pointer";
      dayDiv.addEventListener('click', () => {
        document.getElementById('bookingDate').value = dateStr;
        closeCalendar();
      });
    }

    if (day === today.getDate() && currentMonth === today.getMonth() && currentYear === today.getFullYear()) {
      dayDiv.classList.add("ring-2", "ring-yellow-400", "font-bold");
    }

    grid.appendChild(dayDiv);
  }
}
function prevMonth() {
  if(currentYear > startYear || (currentYear === startYear && currentMonth > startMonth)){
    currentMonth--;
    if (currentMonth < 0) { currentMonth = 11; currentYear--; }
    renderCalendar();
  }
}
function nextMonth() {
  currentMonth++;
  if (currentMonth > 11) { currentMonth = 0; currentYear++; }
  renderCalendar();
}

// ===== Draggable Modal =====
const calendarContainer = document.getElementById("calendarContainer");
const dragHandle = document.getElementById("dragHandle");

let isDragging = false, offsetX, offsetY;

dragHandle.addEventListener("mousedown", startDrag);
dragHandle.addEventListener("touchstart", startDrag);

function startDrag(e) {
  isDragging = true;
  const rect = calendarContainer.getBoundingClientRect();
  offsetX = (e.touches ? e.touches[0].clientX : e.clientX) - rect.left;
  offsetY = (e.touches ? e.touches[0].clientY : e.clientY) - rect.top;

  document.addEventListener("mousemove", drag);
  document.addEventListener("mouseup", stopDrag);
  document.addEventListener("touchmove", drag);
  document.addEventListener("touchend", stopDrag);
}

function drag(e) {
  if (!isDragging) return;
  e.preventDefault();
  const x = (e.touches ? e.touches[0].clientX : e.clientX) - offsetX;
  const y = (e.touches ? e.touches[0].clientY : e.clientY) - offsetY;
  calendarContainer.style.position = "absolute";
  calendarContainer.style.left = `${x}px`;
  calendarContainer.style.top = `${y}px`;
}

function stopDrag() {
  isDragging = false;
  document.removeEventListener("mousemove", drag);
  document.removeEventListener("mouseup", stopDrag);
  document.removeEventListener("touchmove", drag);
  document.removeEventListener("touchend", stopDrag);
}

// ====== Booking Modal Logic (clean + no redeclarations) ======
const bookingModalEl = document.getElementById("bookingModal");
const bookingForEl = document.getElementById("bookingFor");
const equipmentIdInput = document.getElementById("equipmentId");
const equipmentTypeInput = document.getElementById("equipmentType"); // hidden input for type
const bookingDateInput = document.getElementById("bookingDate");
const bookingTypeSelect = document.getElementById("bookingType");
const timeReturnGroup = document.getElementById("timeReturnGroup");
const dateReturnGroup = document.getElementById("dateReturnGroup");
const startTimeSingleInput = document.getElementById("startTimeSingle");
const returnTimeInput = document.getElementById("returnTime");
const returnDateInput = document.getElementById("returnDate");
const timeRangeGroup = document.getElementById("timeRangeGroup");
const startTimeRangeInput = document.getElementById("startTimeRange");
const endTimeRangeInput = document.getElementById("endTimeRange");
const closeModalBtn = document.getElementById("closeModal");
const saveBookingBtn = document.getElementById("saveBooking");
const purposeInput = document.getElementById("purpose"); 
const quantityInput = document.getElementById("quantity"); 
const availableQuantityInput = document.getElementById("availableQuantity"); 
const quantityInfoEl = document.getElementById("quantityInfo"); 

// Faculty approval elements
const facultyApprovalGroup = document.getElementById("facultyApprovalGroup");
const facultyIdSelect = document.getElementById("facultyId");

// Optional UX: restrict past dates
const todayISO = new Date().toISOString().split('T')[0];
bookingDateInput.setAttribute('min', todayISO);
returnDateInput.setAttribute('min', todayISO);

// Set max borrow date (2 weeks ahead)
const maxBorrowDate = new Date();
maxBorrowDate.setDate(new Date().getDate() + 14);
bookingDateInput.setAttribute('max', maxBorrowDate.toISOString().split('T')[0]);

// Open modal for the clicked equipment (delegated to all buttons)
document.querySelectorAll(".bookNowBtn").forEach(btn => {
  btn.addEventListener("click", (e) => {
    e.preventDefault();
    const eqId = btn.getAttribute("data-equipment-id");
    const eqName = btn.getAttribute("data-equipment-name") || "";
    const eqType = btn.getAttribute("data-equipment-type") || ""; // <-- must exist in button dataset
    const available = parseInt(btn.getAttribute("data-available")) || 0;

    // Prepare form values; actual time will be selected via slot picker
    equipmentIdInput.value = eqId;
    equipmentTypeInput.value = eqType;
    bookingForEl.textContent = eqName ? `for ${eqName}` : "";
    availableQuantityInput.value = available;
    quantityInput.value = 1;
    quantityInfoEl.textContent = `Available: ${available}`;

    bookingDateInput.value = "";
    returnTimeInput.value = "";
    returnDateInput.value = "";
    bookingTypeSelect.value = "single";
    purposeInput.value = "";
    facultyIdSelect.value = "";
    timeReturnGroup.classList.remove("hidden");
    dateReturnGroup.classList.add("hidden");

    if (eqType.toLowerCase() === "advanced") { facultyApprovalGroup.classList.remove("hidden"); } else { facultyApprovalGroup.classList.add("hidden"); }

    openSlotPicker(eqId, 'equipment', eqName);
  });
});

// Close modal
closeModalBtn.addEventListener("click", () => {
  bookingModalEl.classList.add("hidden");
  bookingModalEl.classList.remove("flex");
});

// Toggle fields by type
bookingTypeSelect.addEventListener("change", function() {
  const type = this.value;
  const selectedDate = bookingDateInput.value || todayISO;
  returnDateInput.setAttribute('min', selectedDate);
  const maxReturn = new Date(selectedDate);
  maxReturn.setDate(maxReturn.getDate() + 3);
  returnDateInput.setAttribute('max', maxReturn.toISOString().split('T')[0]);
  timeReturnGroup.classList.toggle("hidden", type !== "single");
  dateReturnGroup.classList.toggle("hidden", type !== "range");
  timeRangeGroup.classList.toggle("hidden", type !== "range");
});

// Save booking
saveBookingBtn.addEventListener("click", (e) => {
  e.preventDefault(); // ✅ prevent form refresh

  const type = bookingTypeSelect.value;
  const equipment_id = equipmentIdInput.value;
  const equipment_type = equipmentTypeInput.value.toLowerCase();
  const purpose = purposeInput.value.trim();
  const quantity = parseInt(quantityInput.value);
  const available = parseInt(availableQuantityInput.value);

  // --- Validation checks ---
  if (!equipment_id) {
    Swal.fire("Error", "Missing equipment id.", "error");
    return;
  }
  if (!type) {
    Swal.fire("Hold up", "Please select a booking type.", "warning");
    return;
  }
  if (!purpose) {
    Swal.fire("Hold up", "Please provide a purpose/justification.", "warning");
    return;
  }
  if (!quantity || quantity < 1) {
    Swal.fire("Hold up", "Please enter a valid quantity.", "warning");
    return;
  }
  if (quantity > available) {
    Swal.fire("Unavailable", `Only ${available} item(s) available for this equipment.`, "error");
    return;
  }

  // Build payload
  let payload = { equipment_id, type, purpose, quantity };

  // Faculty required for advanced type
  if (equipment_type === "advanced") {
    const faculty_id = facultyIdSelect.value;
    if (!faculty_id) {
      Swal.fire("Approval Needed", "Please select a faculty for approval.", "warning");
      return;
    }
    payload.faculty_id = faculty_id;
  }

  // Date/time validation
  const toMinutes = (t) => {
    const [h, m] = (t || "").split(":");
    return isNaN(parseInt(h)) ? null : (parseInt(h) * 60 + parseInt(m || "0"));
  };

  const withinWindow = (mins) => mins !== null && mins >= 7*60+30 && mins <= 17*60+30; // 7:30–17:30

  if (type === "single") {
    payload.from = bookingDateInput.value;
    payload.start_time = startTimeSingleInput.value;
    payload.end_time = returnTimeInput.value;
    if (!payload.from || !payload.start_time || !payload.end_time) {
      Swal.fire("Incomplete", "Please select date, start time, and return time.", "warning");
      return;
    }
    const s = toMinutes(payload.start_time);
    const e = toMinutes(payload.end_time);
    if (s === null || e === null || e <= s) {
      Swal.fire("Invalid time", "Return time must be after start time.", "error");
      return;
    }
    if (!withinWindow(s) || !withinWindow(e)) {
      Swal.fire("Time not allowed", "Bookings allowed only from 7:30 AM to 5:30 PM.", "error");
      return;
    }

    // Overlap and lead-time checks are enforced on the server.
  } else if (type === "range") {
    payload.from = bookingDateInput.value;
    payload.to = returnDateInput.value;
    payload.start_time = startTimeRangeInput.value;
    payload.end_time = endTimeRangeInput.value;
    if (!payload.from || !payload.to) {
      Swal.fire("Incomplete", "Please select both start and end dates.", "warning");
      return;
    }
    if (payload.to < payload.from) {
      Swal.fire("Invalid dates", "Return date cannot be earlier than booking date.", "error");
      return;
    }
    if (!payload.start_time || !payload.end_time) {
      Swal.fire("Incomplete", "Please set start time and end time for the range.", "warning");
      return;
    }
    const s = toMinutes(payload.start_time);
    const e = toMinutes(payload.end_time);
    if (s === null || e === null) {
      Swal.fire("Invalid time", "Please provide valid times.", "error");
      return;
    }
    if (!withinWindow(s) || !withinWindow(e)) {
      Swal.fire("Time not allowed", "Bookings allowed only from 7:30 AM to 5:30 PM.", "error");
      return;
    }
    const fromDate = new Date(payload.from);
    const toDate = new Date(payload.to);
    const diffDays = (toDate - fromDate) / (1000 * 60 * 60 * 24);
    if (diffDays > 3) {
      Swal.fire("Invalid duration", "Booking cannot exceed 3 days.", "error");
      return;
    }
  }

  // --- UI: Disable button + show spinner ---
  saveBookingBtn.disabled = true;
  saveBookingBtn.innerHTML = `
    <svg class="animate-spin h-5 w-5 mr-2 inline-block text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
    </svg>
    Processing...
  `;

  // --- Send booking to backend ---
  fetch("functions/save_booking.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload)
  })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        Swal.fire({
          icon: "success",
          title: "Booking saved!",
          text: "Wait for the admin approval, it takes 1-3 days within business hours.",
          timer: 3000,
          showConfirmButton: false
        });

        // Close modal
        bookingModalEl.classList.add("hidden");
        bookingModalEl.classList.remove("flex");

        // ✅ Reset modal inputs
        bookingDateInput.value = "";
        returnTimeInput.value = "";
        returnDateInput.value = "";
        bookingTypeSelect.value = "";
        purposeInput.value = "";
        quantityInput.value = 1;
        facultyIdSelect.value = "";
        timeReturnGroup.classList.add("hidden");
        dateReturnGroup.classList.add("hidden");

        // ✅ Update availability on the fly (no refresh)
        const card = document.querySelector(`[data-equipment-id="${equipment_id}"]`)
          ?.closest(".bg-white");
        if (card) {
          const availSpan = card.querySelector("span");
          if (availSpan) {
            const newAvailable = available - quantity;
            availSpan.textContent = `Available: ${newAvailable}`;
            availSpan.className = "text-sm font-semibold px-2 py-1 rounded-full shadow " +
              (newAvailable <= 0 ? "bg-red-100 text-red-800" :
               newAvailable <= 2 ? "bg-yellow-100 text-yellow-800" :
                                   "bg-green-100 text-green-800");
          }
        }
      } else {
        Swal.fire("Error", data.message || "Failed to save booking.", "error");
      }
    })
    .catch(err => {
      console.error(err);
      Swal.fire("Error", "An unexpected error occurred.", "error");
    })
    .finally(() => {
      // --- Restore button ---
      saveBookingBtn.disabled = false;
      saveBookingBtn.innerHTML = "Submit";
    });
});

// Quantity input: prevent exceeding available stock
quantityInput.addEventListener("input", () => {
  const available = parseInt(availableQuantityInput.value) || 0;
  let qty = parseInt(quantityInput.value) || 1;

  if (qty > available) {
    qty = available; // reset to max available
    Swal.fire("Unavailable", `Only ${available} item(s) available.`, "warning");
  }

  if (qty < 1) qty = 1; // prevent negative or zero
  quantityInput.value = qty;
});

// ===== Slot Picker logic (equipment) =====
let slotPickerStateEq = { itemId: null, type: 'equipment' };

function openSlotPicker(itemId, type, name){
  slotPickerStateEq = { itemId, type };
  document.getElementById('slotItemName').textContent = name ? name : '';
  const input = document.getElementById('slotDatePickerEq');
  input.value = new Date().toISOString().split('T')[0];
  document.getElementById('slotPickerModal').classList.remove('hidden');
  renderSlotsEq();
}
function closeSlotPicker(){ document.getElementById('slotPickerModal').classList.add('hidden'); }
document.getElementById('refreshSlotsBtnEq').addEventListener('click', renderSlotsEq);
document.getElementById('slotDatePickerEq').addEventListener('change', renderSlotsEq);

async function renderSlotsEq(){
  const date = document.getElementById('slotDatePickerEq').value;
  const grid = document.getElementById('slotGridEq');
  const empty = document.getElementById('noBookingsEq');
  grid.innerHTML=''; empty.classList.add('hidden');
  const times = ['07:30','08:00','08:30','09:00','09:30','10:00','10:30','11:00','11:30','12:00','12:30','13:00','13:30','14:00','14:30','15:00','15:30','16:00','16:30','17:00','17:30'];
  let booked = [];
  try{
    const res = await fetch(`../admin/functions/get_booked_slots.php?date=${date}&item_id=${slotPickerStateEq.itemId}&type=${slotPickerStateEq.type}`);
    const data = await res.json();
    const slots = Array.isArray(data.slots)? data.slots:[];
    byTime = Object.fromEntries(slots.map(s=>[s.time,s]));
    if (slots.length===0) empty.classList.remove('hidden');
  }catch(e){ console.error(e); }

  const label = (t)=>{ const [h,m] = t.split(':').map(Number); const ampm = h>=12?'PM':'AM'; const h12=((h+11)%12)+1; return `${h12}:${String(m).padStart(2,'0')} ${ampm}`; };

  times.forEach((t)=>{
    const div = document.createElement('div');
    const info = (typeof byTime!=='undefined' && byTime[label(t)]) ? byTime[label(t)] : {available:0, stock:0, state:'available'};
    const isFull = info.state==='full' || info.available<=0;
    const isPartial = info.state==='partial';
    div.textContent = info.stock>0 ? `${label(t)} (${info.available}/${info.stock} available)` : `${label(t)} (Available)`;
    div.className = isFull ? 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-red-200 text-red-700 cursor-not-allowed'
                           : isPartial ? 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-yellow-100 text-yellow-700 cursor-pointer'
                                       : 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-green-100 text-green-700 border border-green-200 cursor-pointer';
    if (!isFull){
      div.addEventListener('click', ()=>{
        const [hh,mm]=t.split(':').map(Number); const endMin = hh*60+mm+30; const eh = Math.floor(endMin/60), em=endMin%60; 
        const endStr = `${String(eh).padStart(2,'0')}:${String(em).padStart(2,'0')}`;
        // Fill confirm details into the existing booking modal fields to reuse validators
        bookingDateInput.value = date;
        startTimeSingleInput.value = t;
        returnTimeInput.value = endStr;
        // Show a receipt-like summary using SweetAlert before final submit
        closeSlotPicker();
        Swal.fire({
          title: 'Confirm Reservation',
          html: `<div class="text-left text-sm">`
              + `<div class=\"flex justify-between\"><span>Item</span><span>${bookingForEl.textContent.replace(/^for\\s+/i,'')}</span></div>`
              + `<div class=\"flex justify-between\"><span>Date</span><span>${date}</span></div>`
              + `<div class=\"flex justify-between\"><span>Time</span><span>${label(t)} – ${label(endStr)}</span></div>`
              + `</div>`,
          showCancelButton: true,
          confirmButtonText: 'Continue',
          cancelButtonText: 'Cancel',
        }).then((res)=>{
          if(res.isConfirmed){
            bookingModalEl.classList.remove('hidden');
            bookingModalEl.classList.add('flex');
          }
        });
      });
    }
    grid.appendChild(div);
  });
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

<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
  lucide.createIcons(); // This makes all <i data-lucide> render properly
</script>

</body>
</html>
