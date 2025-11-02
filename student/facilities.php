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

// Function to get facilities with latest booking info
function getFacilities($conn, $search = null) {
    $sql = "
        SELECT 
            f.id,
            f.name,
            f.description,
            f.capacity,
            f.type AS facility_type,
            f.image,
            f.floor,
            COALESCE(COUNT(b.id), 0) AS booked_count,
            MAX(CASE WHEN b.from_date IS NOT NULL THEN b.from_date ELSE b.booking_date END) AS latest_booking_date
        FROM facilities f
        LEFT JOIN facility_bookings b ON f.id = b.facility_id AND b.status='Approved'
    ";

    // Add search filter
    if (!empty($search)) {
        $sql .= " WHERE f.name LIKE ? OR f.description LIKE ? ";
    }

    $sql .= " GROUP BY f.id, f.name, f.description, f.capacity, f.image, f.floor
              ORDER BY f.name ASC";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("SQL prepare failed: " . $conn->error);
    }

    if (!empty($search)) {
        $searchParam = "%$search%";
        $stmt->bind_param("ss", $searchParam, $searchParam);
    }

    $stmt->execute();
    return $stmt->get_result();
}

// Get search term from GET parameter
$searchTerm = $_GET['search'] ?? '';

// Fetch facilities
$result = getFacilities($conn, $searchTerm);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Facilities | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">
  <!-- Top Bar -->
  <div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-green-700">Facilities</h1>
  </div>

  <!-- Search Bar -->
  <div class="p-5">
    <form method="GET" class="flex flex-col sm:flex-row gap-3">
      <input type="text" name="search" placeholder="Search facilities..." 
        class="flex-1 px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500 focus:outline-none"
        value="<?= htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES) ?>">
      <button type="submit" 
        class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition flex items-center gap-2">
        <i data-lucide="search" class="w-5 h-5"></i> Search
      </button>
    </form>
  </div>

<!-- Facilities List -->
<div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
<?php while($row = $result->fetch_assoc()): 
    $available = max(0, (int)$row['capacity'] - (int)$row['booked_count']);
    $displayDate = !empty($row['latest_booking_date']) 
        ? date("F j, Y", strtotime($row['latest_booking_date'])) 
        : "No bookings yet";

    switch(strtolower($row['facility_type'])) {
        case 'sports':
            $typeBg = 'bg-blue-100 text-blue-800';
            $typeIcon = '<i data-lucide="activity" class="w-3 h-3 inline-block mr-1"></i>';
            break;
        case 'classroom':
            $typeBg = 'bg-green-100 text-green-800';
            $typeIcon = '<i data-lucide="book" class="w-3 h-3 inline-block mr-1"></i>';
            break;
        case 'laboratory':
            $typeBg = 'bg-purple-100 text-purple-800';
            $typeIcon = '<i data-lucide="cpu" class="w-3 h-3 inline-block mr-1"></i>';
            break;
        default:
            $typeBg = 'bg-gray-100 text-gray-800';
            $typeIcon = '<i data-lucide="home" class="w-3 h-3 inline-block mr-1"></i>';
    }

    if ($available == 0) {
        $availBg = 'bg-red-100 text-red-800';
    } elseif ($available <= 5) {
        $availBg = 'bg-yellow-100 text-yellow-800';
    } else {
        $availBg = 'bg-green-100 text-green-800';
    }
?>
    <div class="bg-white rounded-2xl shadow-md hover:shadow-xl transform hover:-translate-y-1 transition flex flex-col overflow-hidden border border-gray-200">
        <div class="relative w-full h-56 sm:h-52 overflow-hidden rounded-t-2xl bg-gray-50 flex items-center justify-center">
        <img src="../admin/uploads/<?= htmlspecialchars($row['image']) ?>" 
            alt="<?= htmlspecialchars($row['name']) ?>" 
            class="max-h-full max-w-full object-contain p-4">

        <span class="absolute top-3 left-3 inline-flex items-center <?= $typeBg ?> text-xs font-semibold px-2 py-1 rounded-full shadow">
            <?= $typeIcon ?> <?= ucfirst(htmlspecialchars($row['facility_type'])) ?>
        </span>
        
        <span class="absolute top-3 right-3 bg-gray-100 text-gray-700 text-xs px-2 py-1 rounded-full">
            Floor: <?= htmlspecialchars($row['floor']) ?>
        </span>
    </div>

        <div class="p-4 flex-1 flex flex-col justify-between">
            <div>
                <h2 class="text-lg font-bold text-green-700 flex items-center gap-1">
                    <?= $typeIcon ?> <?= htmlspecialchars($row['name']) ?>
                </h2>
                <p class="text-gray-600 text-sm mt-1 line-clamp-3"><?= htmlspecialchars($row['description']) ?></p>
                <?php 
                  $latest = !empty($row['latest_booking_date']) ? strtotime($row['latest_booking_date']) : null;
                  $isPast = $latest && $latest < strtotime(date('Y-m-d'));
                ?>
                <p class="text-sm mt-2 <?= $isPast ? 'text-gray-400 line-through' : 'text-gray-500' ?>">Latest Booking: <?= $displayDate ?></p>
            </div>
            <div class="flex justify-between items-center mt-4">
                <span class="text-sm font-semibold px-2 py-1 rounded-full shadow bg-green-100 text-green-700">
                    Capacity: <?= (int)$row['capacity'] ?> pax
                </span>

                <a href="#" 
                   class="bookNowBtn bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-xl text-sm font-medium transition shadow-sm"
                   data-facility-id="<?= (int)$row['id'] ?>"
                   data-facility-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>">
                  + New Booking
                </a>
            </div>
        </div>
    </div>
<?php endwhile; ?>
</div>

<!-- Booking Modal -->
<div id="bookingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4 overflow-y-auto">
  <div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
    
    <p class="text-center text-gray-600 mb-3 font-medium">Fill out the booking form</p>

    <h2 class="text-xl font-bold mb-4 text-gray-800">
      New Booking <span id="bookingFor" class="text-green-700"></span>
    </h2>
    <input type="hidden" id="facilityId">

  <!-- Booking Type -->
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Booking Type</label>
      <select id="bookingType" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
        <option value="">Select Type</option>
        <option value="single">Within the Day</option>
        <option value="range">Multiple Days</option>
      </select>
    </div>

  <!-- Dates (Start / End) -->
    <div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-3">
      <div class="space-y-1">
        <label class="block font-medium mb-1 text-gray-700">Start Date</label>
        <div class="relative">
          <input type="text" id="start_date_display" readonly class="w-full border border-gray-300 px-3 py-2 rounded-lg cursor-pointer text-gray-400" placeholder="Select a date" onclick="openCalendar('start_date')">
          <input type="hidden" id="start_date_hidden" name="start_date">
        </div>
      </div>
      <div class="space-y-1">
        <label class="block font-medium mb-1 text-gray-700">End Date</label>
        <div class="relative">
          <input type="text" id="end_date_display" readonly class="w-full border border-gray-300 px-3 py-2 rounded-lg text-gray-400 bg-gray-100 cursor-not-allowed" placeholder="Same as start date" disabled>
          <input type="hidden" id="end_date_hidden" name="end_date">
        </div>
      </div>
    </div>

    <!-- Time (single/range use same picker) -->
    <div id="timeGroup" class="hidden mb-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div>
        <label id="timeLabelStart" class="block font-medium mb-1 text-gray-700">Start Time</label>
        <input type="text" id="start_time_display" readonly class="w-full border border-gray-300 px-3 py-2 rounded-lg cursor-pointer bg-gray-50" placeholder="--:-- --" onclick="openTimeRangePicker('start')">
        <input type="hidden" id="start_time_hidden">
      </div>
      <div>
        <label id="timeLabelEnd" class="block font-medium mb-1 text-gray-700">End Time</label>
        <input type="text" id="end_time_display" readonly class="w-full border border-gray-300 px-3 py-2 rounded-lg cursor-pointer bg-gray-50" placeholder="--:-- --" onclick="openTimeRangePicker('end')">
        <input type="hidden" id="end_time_hidden">
      </div>
      <p class="sm:col-span-2 text-xs text-blue-600">
        <i data-lucide="info" class="w-3 h-3 inline mr-1"></i>
        <strong>Student Booking Rules:</strong> Time: 7:30 AM–5:30 PM • Advance: Up to 3 days • Notice: 30 min for same-day • Duration: Max 3 days • Max: 4 hours per booking
      </p>
    </div>

    <!-- Purpose -->
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Purpose / Reason</label>
      <textarea id="purpose" name="purpose" rows="3" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Enter purpose..."></textarea>
    </div>

    <!-- Faculty Approval (required for all facilities since they are advanced) -->
    <div class="mb-4">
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
      <p class="text-xs text-gray-500 mt-1">Required for facility bookings</p>
    </div>

    <!-- Actions -->
    <div class="flex justify-end gap-3 mt-2">
      <button id="closeModal" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded-lg transition">Cancel</button>
      <button id="saveBooking" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition">Submit</button>
    </div>
  </div>
</div>


    <!-- Calendar inside modal -->
    <div id="calendarModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4 sm:p-0">
       <div id="calendarContainer" 
        class="bg-white rounded-2xl shadow-2xl w-auto max-w-md sm:max-w-lg p-4 sm:p-6 relative transition-all duration-200 ease-in-out select-none">
        <button onclick="closeCalendar()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 transition-colors">
        <!-- Drag Handle (better UX) -->
        <div id="dragHandle" class="absolute top-0 left-0 w-full h-8 cursor-move"></div>

        <!-- Close Button -->
        <button onclick="closeCalendar()" 
                class="absolute top-3 right-3 text-white-400 hover:text-white-600 transition-colors">
          <i data-lucide="" class="w-6 h-6"></i>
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
        <div id="calendarGrid" class="grid grid-cols-7 gap-1 sm:gap-2 text-sm sm:text-base"></div>
      </div>
    </div>
  </div>
</div>

<!-- Admin-style Slot Picker Modal (facility) -->
<div id="slotPickerModalFac" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50">
	<div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 relative">
		<button onclick="closeSlotPickerFac()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
			<i data-lucide="x" class="w-6 h-6"></i>
		</button>
		<div class="mb-4">
			<h2 class="text-xl font-bold text-gray-800">Select Time Slot</h2>
			<p id="slotItemNameFac" class="text-gray-600 text-sm"></p>
		</div>
		<div class="mb-4">
			<label class="block text-sm font-semibold text-gray-700 mb-2">Select a Date</label>
			<input type="date" id="slotDatePickerFac" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
		</div>
		<div class="mb-2">
			<div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold text-gray-700" id="slotHeader">Available Time Slots (7:30 AM – 5:30 PM)</h3>
				<button id="refreshSlotsBtnFac" class="text-green-700 text-xs font-semibold">Refresh</button>
			</div>
			<div id="slotGridFac" class="grid grid-cols-4 gap-1.5 max-h-64 overflow-y-auto"></div>
		</div>
		<div id="noBookingsFac" class="text-xs text-gray-500 mt-2 hidden">No upcoming bookings for this date.</div>
	</div>
</div>

<!-- Confirm Reservation Modal (facility - student) -->
<div id="confirmModalFacS" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4 overflow-y-auto">
	<div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
		<h2 class="text-xl font-bold mb-4 text-gray-800">Confirm Reservation</h2>
		<div class="space-y-2 text-sm text-gray-700 mb-4">
			<div class="flex justify-between"><span>Facility</span><span id="confItemNameFacS"></span></div>
			<div class="flex justify-between"><span>Date</span><span id="confDateFacS"></span></div>
			<div class="flex justify-between"><span>Time</span><span><span id="confStartFacS"></span> – <span id="confEndFacS"></span></span></div>
		</div>
		<div class="mb-4">
			<label class="block font-medium mb-1 text-gray-700">Purpose / Reason</label>
			<textarea id="purposeFacS" rows="3" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Enter purpose..."></textarea>
		</div>
		<div class="flex justify-end gap-3 mt-2">
			<button id="closeConfirmFacS" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded-lg transition">Cancel</button>
			<button id="saveBookingConfirmFacS" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition">Submit</button>
		</div>
	</div>
	<input type="hidden" id="confDateValFacS">
	<input type="hidden" id="confStartValFacS">
	<input type="hidden" id="confEndValFacS">
	<input type="hidden" id="confFacilityIdFacS">
</div>

<!-- Time Range Picker Modal (for student facilities) -->
<div id="timeRangeModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center p-4 sm:p-0" style="z-index:9999;">
  <div class="bg-white rounded-2xl shadow-2xl w-auto max-w-sm p-6 sm:p-8 relative">
    <button onclick="closeTimeRangePicker()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
      <i data-lucide="x" class="w-5 h-5"></i>
    </button>

    <h3 class="text-lg font-bold text-gray-800 mb-4 text-center">Select Time Range</h3>

    <div class="space-y-3">
      <div class="flex items-center gap-3">
        <div class="flex-1">
          <label class="block text-sm font-semibold text-gray-600 mb-1">From</label>
          <div class="relative">
            <input type="text" id="startTimeInput" class="w-full border rounded-lg px-3 py-2 bg-gray-50 cursor-pointer" placeholder="7:30 AM" readonly onclick="openTimeDropdown('start')">
            <div id="startTimeDropdown" class="absolute z-10 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow hidden max-h-56 overflow-y-auto"></div>
          </div>
        </div>

        <div class="text-gray-500 font-semibold">to</div>

        <div class="flex-1">
          <label class="block text-sm font-semibold text-gray-600 mb-1">To</label>
          <div class="relative">
            <input type="text" id="endTimeInput" class="w-full border rounded-lg px-3 py-2 bg-gray-50 cursor-pointer" placeholder="5:30 PM" readonly onclick="openTimeDropdown('end')">
            <div id="endTimeDropdown" class="absolute z-10 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow hidden max-h-56 overflow-y-auto"></div>
          </div>
        </div>
      </div>
    </div>

    <div class="flex justify-end gap-3 mt-4">
      <button onclick="closeTimeRangePicker()" class="px-4 py-2 border rounded-lg">Cancel</button>
      <button onclick="confirmTimeRange()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Confirm</button>
    </div>
  </div>
</div>

<script>
lucide.createIcons();

// Expose whether current user is admin to client-side scripts
const isAdmin = <?= (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'true' : 'false' ?>;

// =====================
// Calendar & Booking Data
// =====================
let bookedDatesArray = []; // JSON from PHP
let activeFacilityId = null;
let currentMonth, currentYear;
const today = new Date();
const startMonth = today.getMonth();
const startYear = today.getFullYear();
let maxDate = new Date(today);
maxDate.setDate(today.getDate() + 14);

// Inputs
const bookingTypeSelect = document.getElementById('bookingType');
const timeGroup = document.getElementById('timeGroup');
const bookingModalEl = document.getElementById("bookingModal");
const purposeInput = document.getElementById("purpose");
const saveBookingBtn = document.getElementById("saveBooking");
const startDateDisplay = document.getElementById("start_date_display");
const startDateHidden = document.getElementById("start_date_hidden");
const endDateDisplay = document.getElementById("end_date_display");
const endDateHidden = document.getElementById("end_date_hidden");
const startTimeDisplay = document.getElementById("start_time_display");
const startTimeHidden = document.getElementById("start_time_hidden");
const endTimeDisplay = document.getElementById("end_time_display");
const endTimeHidden = document.getElementById("end_time_hidden");

// =====================
// Fetch Booked Dates
// =====================
async function fetchBookedDatesForFacility(facilityId){
    if(!facilityId){ bookedDatesArray=[]; activeFacilityId=null; return []; }
    activeFacilityId = facilityId;

    try{
        const res = await fetch(`get_facility_booked_dates.php?facility_id=${facilityId}`);
        if(!res.ok) throw new Error(await res.text());
        const data = await res.json();
        bookedDatesArray = Array.isArray(data) ? data.map(d => ({
            date: d.date,
            booked_hours: Array.isArray(d.booked_hours) ? d.booked_hours : []
        })) : [];
        return bookedDatesArray;
    } catch(err){
        console.error("Error fetching booked dates:", err);
        bookedDatesArray = [];
        return [];
    }
}

// =====================
// Open Booking Modal
// =====================
// Open booking modal directly for facility bookings
document.querySelectorAll('.bookNowBtn').forEach(btn => {
	btn.addEventListener('click', function(e){
		e.preventDefault();
		const facilityId = this.dataset.facilityId;
		const facilityName = this.dataset.facilityName;
		document.getElementById('facilityId').value = facilityId;
		document.getElementById('bookingFor').textContent = facilityName;
		
		// Reset form
		bookingTypeSelect.value = 'single';
		timeGroup.classList.remove('hidden');
		
		// Open modal
		bookingModalEl.classList.remove('hidden');
		bookingModalEl.classList.add('flex');
	});
});


// Close Booking Modal
document.getElementById('closeModal').addEventListener('click', () => {
    bookingModalEl.classList.add('hidden');
    bookingModalEl.classList.remove('flex');
});

// Track which date field is being edited
let currentDateField = 'start_date';

// =====================
// Calendar Rendering
// =====================
function openCalendar(field) {
    currentDateField = field || 'start_date';
    currentMonth = today.getMonth();
    currentYear = today.getFullYear();
    renderCalendar();
    document.getElementById('calendarModal').classList.remove('hidden');
}

function closeCalendar() {
    document.getElementById('calendarModal').classList.add('hidden');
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

function renderCalendar() {
    const title = document.getElementById('calendarTitle');
    const grid = document.getElementById('calendarGrid');
    grid.innerHTML = '';
    title.textContent = `${new Date(currentYear, currentMonth).toLocaleString('default',{month:'long'})} ${currentYear}`;

    const firstDay = new Date(currentYear, currentMonth, 1).getDay();
    const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

    for (let i = 0; i < firstDay; i++) grid.appendChild(document.createElement('div'));

    for (let day = 1; day <= daysInMonth; day++) {
        const dayDiv = document.createElement('div');
        dayDiv.textContent = day;

        const monthStr = String(currentMonth + 1).padStart(2, '0');
        const dayStr = String(day).padStart(2, '0');
        const dateStr = `${currentYear}-${monthStr}-${dayStr}`;
        const thisDate = new Date(currentYear, currentMonth, day);

        let totalHours = 0;
        let tooltipRanges = [];

        bookedDatesArray
            .filter(d => d.date === dateStr)
            .forEach(d => {
                tooltipRanges.push(`${d.from_date} → ${d.to_date}`);
                if (Array.isArray(d.booked_hours)) {
                    d.booked_hours.forEach(slot => {
                        const [sh, sm, ss] = slot.start.split(':').map(Number);
                        const [eh, em, es] = slot.end.split(':').map(Number);
                        const startDate = new Date(currentYear, currentMonth, day, sh, sm, ss);
                        const endDate = new Date(currentYear, currentMonth, day, eh, em, es);
                        totalHours += (endDate - startDate) / (1000 * 60 * 60);
                    });
                }
            });

        const isPast = thisDate < new Date(today.getFullYear(), today.getMonth(), today.getDate());
        const isBeyondLimit = thisDate > maxDate;

        if (isPast || isBeyondLimit) {
            dayDiv.className = "py-2 rounded-lg text-center text-gray-300 cursor-not-allowed";
        } else if (totalHours >= 8) {
            dayDiv.className = "py-2 rounded-lg text-center bg-red-500 text-white cursor-not-allowed";
            dayDiv.title = `Fully booked (${totalHours.toFixed(1)}h) ${tooltipRanges.join(', ')}`;
        } else if (totalHours > 0) {
            dayDiv.className = "py-2 rounded-lg text-center bg-yellow-300 text-gray-800 hover:bg-yellow-400 cursor-pointer";
            dayDiv.title = `Booked: ${totalHours.toFixed(1)}h, Remaining: ${(8 - totalHours).toFixed(1)}h (${tooltipRanges.join(', ')})`;
            dayDiv.addEventListener('click', () => {
                const dateParts = dateStr.split('-');
                const formattedDate = `${dateParts[2]}/${dateParts[1]}/${dateParts[0]}`;
                
                if (currentDateField === 'end_date') {
                    endDateHidden.value = dateStr;
                    endDateDisplay.value = formattedDate;
                } else {
                    startDateHidden.value = dateStr;
                    startDateDisplay.value = formattedDate;
                    if (bookingTypeSelect && bookingTypeSelect.value === 'single') {
                        endDateHidden.value = dateStr;
                        endDateDisplay.value = formattedDate;
                    }
                }
                closeCalendar();
            });
        } else {
            dayDiv.className = "py-2 rounded-lg text-center bg-green-100 text-green-700 hover:bg-green-200 cursor-pointer";
            dayDiv.title = "Available";
            dayDiv.addEventListener('click', () => {
                const dateParts = dateStr.split('-');
                const formattedDate = `${dateParts[2]}/${dateParts[1]}/${dateParts[0]}`;
                
                if (currentDateField === 'end_date') {
                    endDateHidden.value = dateStr;
                    endDateDisplay.value = formattedDate;
                } else {
                    startDateHidden.value = dateStr;
                    startDateDisplay.value = formattedDate;
                    if (bookingTypeSelect && bookingTypeSelect.value === 'single') {
                        endDateHidden.value = dateStr;
                        endDateDisplay.value = formattedDate;
                    }
                }
                closeCalendar();
            });
        }

        if (day === today.getDate() && currentMonth === today.getMonth() && currentYear === today.getFullYear()) {
            dayDiv.classList.add("ring-2", "ring-yellow-400", "font-bold");
        }

        grid.appendChild(dayDiv);
    }
}


function selectDate(dateStr){
    fromDateInput.value = dateStr;
    if(bookingTypeSelect.value==='range') returnDateInput.setAttribute('min', dateStr);

    if(bookingTypeSelect.value==='single'){
        timeGroup.classList.remove('hidden');
        const startInput = document.getElementById('startTime');
        const endInput = document.getElementById('endTime');
        startInput.value = '';
        endInput.value = '';

        let bookingForDay = bookedDatesArray.find(d=>d.date===dateStr);
        let freeSlots = [{start:'00:00',end:'23:59'}];

        if(bookingForDay){
            bookingForDay.booked_hours.forEach(slot=>{
                const [sh,sm] = slot.start.split(':').map(Number);
                const [eh,em] = slot.end.split(':').map(Number);
                const slotStartMin = sh*60+sm;
                const slotEndMin = eh*60+em;
                let newFree = [];
                freeSlots.forEach(f=>{
                    const [fsH, fsM] = f.start.split(':').map(Number);
                    const [feH, feM] = f.end.split(':').map(Number);
                    const fStartMin = fsH*60+fsM;
                    const fEndMin = feH*60+feM;

                    if(slotEndMin <= fStartMin || slotStartMin >= fEndMin){
                        newFree.push(f);
                    } else {
                        if(fStartMin < slotStartMin){
                            newFree.push({start: f.start, end: `${String(Math.floor(slotStartMin/60)).padStart(2,'0')}:${String(slotStartMin%60).padStart(2,'0')}`});
                        }
                        if(fEndMin > slotEndMin){
                            newFree.push({start: `${String(Math.floor(slotEndMin/60)).padStart(2,'0')}:${String(slotEndMin%60).padStart(2,'0')}`, end: f.end});
                        }
                    }
                });
                freeSlots = newFree;
            });
        }

        // Restrict start/end dynamically
        startInput.addEventListener('input', ()=>{
            const val = startInput.value;
            if(!val) return;
            const [h,m] = val.split(':').map(Number);
            const minutes = h*60+m;
            const slot = freeSlots.find(f=>{
                const [fsH, fsM] = f.start.split(':').map(Number);
                const [feH, feM] = f.end.split(':').map(Number);
                const fStartMin = fsH*60+fsM;
                const fEndMin = feH*60+feM;
                return minutes >= fStartMin && minutes < fEndMin;
            });
            if(!slot){
                Swal.fire("Invalid","This time is already booked.","error");
                startInput.value = '';
                endInput.value = '';
                return;
            }
            endInput.setAttribute('min', val);
            endInput.setAttribute('max', slot.end);
        });
    }

    closeCalendar();
}

function prevMonth(){ if(currentYear>startYear||(currentYear===startYear && currentMonth>startMonth)){ currentMonth--; if(currentMonth<0){currentMonth=11;currentYear--;} renderCalendar(); } }
function nextMonth(){ currentMonth++; if(currentMonth>11){currentMonth=0;currentYear++;} renderCalendar(); }
function closeCalendar(){ document.getElementById('calendarModal').classList.add('hidden'); }

// =====================
// Booking Type Toggle
// =====================
bookingTypeSelect.addEventListener('change', function(){
    dateReturnGroup.classList.toggle('hidden', this.value!=='range');
    timeGroup.classList.remove('hidden');
    if(this.value==='range') returnDateInput.setAttribute('min', fromDateInput.value || today.toISOString().split('T')[0]);
});

// =====================
// Save Booking
// =====================
saveBookingBtn.addEventListener("click", () => {
    const type = bookingTypeSelect.value;
    const facility_id = document.getElementById("facilityId").value;
    const purpose = purposeInput.value.trim();
    const faculty_id = document.getElementById("facultyId").value;
    
    const startDateHidden = document.getElementById("start_date_hidden");
    const endDateHidden = document.getElementById("end_date_hidden");
    const startTimeHidden = document.getElementById("start_time_hidden");
    const endTimeHidden = document.getElementById("end_time_hidden");
    
    if (!facility_id) return Swal.fire("Error","Missing facility id.","error");
    if (!purpose) return Swal.fire("Hold up","Please enter the purpose.","warning");
    if (!type) return Swal.fire("Hold up","Please select a booking type.","warning");
    if (!faculty_id) return Swal.fire("Approval Needed","Please select a faculty for approval.","warning");
    
    if (type === "single") {
        const from_date = startDateHidden.value;
        const start_time = startTimeHidden.value;
        const end_time = endTimeHidden.value;
        
        if (!from_date) return Swal.fire("Incomplete","Please select booking date.","warning");
        if (!start_time || !end_time) return Swal.fire("Incomplete","Please select start and end time.","warning");
        
        // Time validation
        const toMinutes = (t) => {
            const [h, m] = (t || "").split(":");
            return isNaN(parseInt(h)) ? null : (parseInt(h) * 60 + parseInt(m || "0"));
        };
        
        const s = toMinutes(start_time);
        const e = toMinutes(end_time);
        
        if (s === null || e === null || e <= s) {
            return Swal.fire("Invalid", "End time must be after start time.", "error");
        }
        
        // Student restrictions: 4 hours max, 7:30-5:30 window
        const diffHrs = (e - s) / 60;
        if (diffHrs > 4) return Swal.fire("Invalid", "Students can book up to 4 hours maximum.", "error");
        if (s < 7*60+30 || e > 17*60+30) return Swal.fire("Not allowed", "Bookings allowed 7:30 AM–5:30 PM.", "error");
        
        const payload = {
            facility_id,
            faculty_id,
            type: "single",
            purpose,
            from_date,
            start_time,
            end_time
        };
        
        submitBooking(payload);
    } else if (type === "range") {
        const from_date = startDateHidden.value;
        const to_date = endDateHidden.value;
        const start_time = startTimeHidden.value;
        const end_time = endTimeHidden.value;
        
        if (!from_date || !to_date) return Swal.fire("Incomplete", "Please select both start and end dates.", "warning");
        if (to_date < from_date) return Swal.fire("Invalid dates", "End date cannot be earlier than start date.", "error");
        if (!start_time || !end_time) return Swal.fire("Incomplete", "Please set start and end times.", "warning");
        
        const fromDate = new Date(from_date);
        const toDate = new Date(to_date);
        const diffDays = (toDate - fromDate) / (1000 * 60 * 60 * 24);
        if (diffDays > 3) return Swal.fire("Invalid duration", "Students can book up to 3 days maximum.", "error");
        
        const payload = {
            facility_id,
            faculty_id,
            type: "range",
            purpose,
            from_date,
            to_date,
            start_time,
            end_time
        };
        
        submitBooking(payload);
    }
});

function submitBooking(payload) {
    // Disable button and show loading state
    saveBookingBtn.disabled = true;
    const originalText = saveBookingBtn.innerHTML;
    saveBookingBtn.innerHTML = `<span class="inline-block animate-spin h-4 w-4 border-2 border-white border-t-transparent rounded-full mr-2"></span>Processing...`;

    // Show loading overlay on modal
    const modalContent = bookingModalEl.querySelector('.bg-white');
    if (modalContent) {
        modalContent.style.opacity = '0.6';
        modalContent.style.pointerEvents = 'none';
    }

    fetch("functions/save_facility.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
    })
    .then(async (res) => {
        // Check if response is ok
        if (!res.ok) {
            throw new Error(`HTTP error! status: ${res.status}`);
        }
        
        const text = await res.text();
        let data;
        try { 
            data = JSON.parse(text);
        } catch (e) { 
            console.error('JSON Parse Error:', e, 'Response text:', text);
            // Try to extract error message from non-JSON response
            const errorMatch = text.match(/message["\s:]+([^"}\n]+)/i);
            throw new Error(errorMatch ? errorMatch[1] : 'Invalid server response. Please check the console.');
        }
        return data;
    })
    .then(data => {
        // Restore button state
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        
        // Restore modal
        if (modalContent) {
            modalContent.style.opacity = '1';
            modalContent.style.pointerEvents = 'auto';
        }

        if (data.success) {
            // Show success message
            Swal.fire({
                icon: "success",
                title: "Booking Submitted!",
                text: data.message || "Your booking has been submitted for approval.",
                confirmButtonText: "OK",
                confirmButtonColor: "#16a34a"
            }).then(() => {
                // Close modal
                bookingModalEl.classList.add("hidden");
                bookingModalEl.classList.remove("flex");
                
                // Reset form
                purposeInput.value = "";
                document.getElementById("facultyId").value = "";
                bookingTypeSelect.value = "";
                
                // Reload page to show updated bookings
                location.reload();
            });
        } else {
            Swal.fire({
                icon: "error",
                title: "Error",
                text: data.message || "Failed to save booking. Please try again.",
                confirmButtonText: "OK"
            });
        }
    })
    .catch(err => {
        // Restore button state
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        
        // Restore modal
        if (modalContent) {
            modalContent.style.opacity = '1';
            modalContent.style.pointerEvents = 'auto';
        }
        
        console.error('Booking submission error:', err);
        Swal.fire({
            icon: "error",
            title: "Error",
            text: err.message || "Something went wrong. Please try again.",
            confirmButtonText: "OK"
        });
    });
}


// ========== Facility Slot Picker Logic ==========
// Modal state and helpers
let slotPickerStateFac = { itemId: null, type: 'facility' };

function openSlotPickerFac(itemId, type, name){
	slotPickerStateFac = { itemId, type };
	document.getElementById('slotItemNameFac').textContent = name ? name : '';
	const input = document.getElementById('slotDatePickerFac');
	input.value = new Date().toISOString().split('T')[0];
	document.getElementById('slotPickerModalFac').classList.remove('hidden');
	renderSlotsFac();
}
function closeSlotPickerFac(){ document.getElementById('slotPickerModalFac').classList.add('hidden'); }
document.getElementById('refreshSlotsBtnFac').addEventListener('click', renderSlotsFac);
document.getElementById('slotDatePickerFac').addEventListener('change', renderSlotsFac);

async function renderSlotsFac(){
	const date = document.getElementById('slotDatePickerFac').value;
	const grid = document.getElementById('slotGridFac');
	const empty = document.getElementById('noBookingsFac');
	grid.innerHTML=''; empty.classList.add('hidden');
    // Build times; admins can see full 24h options while others have 7:30–17:30
    const times = [];
    if (isAdmin) {
        // every 30 minutes in 24 hours
        for (let h = 0; h < 24; h++) {
            times.push(`${String(h).padStart(2,'0')}:00`);
            times.push(`${String(h).padStart(2,'0')}:30`);
        }
    } else {
        // admin-range times 7:30–17:30 in 30-min steps for non-admins
        for (let m = 7*60+30; m <= 17*60+30; m += 30) {
            const hh = Math.floor(m/60), mm = m%60;
            times.push(`${String(hh).padStart(2,'0')}:${String(mm).padStart(2,'0')}`);
        }
    }
    // Update header to reflect allowed range
    const slotHeader = document.getElementById('slotHeader');
    if (slotHeader) slotHeader.textContent = isAdmin ? 'Available Time Slots (All day)' : 'Available Time Slots (7:30 AM – 5:30 PM)';
	let booked = [];
	try{
		const res = await fetch(`../admin/functions/get_booked_slots.php?date=${date}&item_id=${slotPickerStateFac.itemId}&type=${slotPickerStateFac.type}`);
		const data = await res.json();
		booked = Array.isArray(data.booked_slots) ? data.booked_slots : [];
		if (booked.length===0) empty.classList.remove('hidden');
	}catch(e){ console.error(e); }

	const label = (t)=>{ const [h,m] = t.split(':').map(Number); const ampm = h>=12?'PM':'AM'; const h12=((h+11)%12)+1; return `${h12}:${String(m).padStart(2,'0')} ${ampm}`; };

	times.forEach((t)=>{
		const div = document.createElement('div');
		const isBooked = booked.includes(label(t));
		div.textContent = isBooked ? `${label(t)} (Booked)` : `${label(t)} (Available)`;
		div.className = isBooked ? 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-red-200 text-red-700 cursor-not-allowed'
		                     : 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-green-100 text-green-700 border border-green-200 cursor-pointer';
    if (!isBooked){
		div.addEventListener('click', ()=>{
			const [hh,mm]=t.split(':').map(Number); const endMin = hh*60+mm+30; const eh = Math.floor(endMin/60), em=endMin%60;
			const endStr = `${String(eh).padStart(2,'0')}:${String(em).padStart(2,'0')}`;
			document.getElementById('confDateValFacS').value = date;
			document.getElementById('confStartValFacS').value = t;
			document.getElementById('confEndValFacS').value = endStr;
			document.getElementById('confFacilityIdFacS').value = document.getElementById('facilityId').value;
			document.getElementById('confItemNameFacS').textContent = document.getElementById('bookingFor').textContent;
			document.getElementById('confDateFacS').textContent = date;
			document.getElementById('confStartFacS').textContent = label(t);
			document.getElementById('confEndFacS').textContent = label(endStr);
			closeSlotPickerFac();
			document.getElementById('confirmModalFacS').classList.remove('hidden');
			document.getElementById('confirmModalFacS').classList.add('flex');
		});
    }
		grid.appendChild(div);
	});
}

// Confirm modal actions (student facility)
document.getElementById('closeConfirmFacS').addEventListener('click', ()=>{
	document.getElementById('confirmModalFacS').classList.add('hidden');
	document.getElementById('confirmModalFacS').classList.remove('flex');
});

document.getElementById('saveBookingConfirmFacS').addEventListener('click', ()=>{
	const facility_id = document.getElementById('confFacilityIdFacS').value || document.getElementById('facilityId').value;
	const purpose = (document.getElementById('purposeFacS').value || '').trim();
	const from_date = document.getElementById('confDateValFacS').value;
	const start_time = document.getElementById('confStartValFacS').value;
	const end_time = document.getElementById('confEndValFacS').value;
	if (!facility_id) return Swal.fire('Error','Missing facility id.','error');
	if (!purpose) return Swal.fire('Hold up','Please enter the purpose.','warning');
    const toM = t => { const [h,m]=t.split(":").map(Number); return h*60+m; };
    if (!isAdmin) {
        if (toM(start_time) < 7*60+30 || toM(end_time) > 17*60+30) return Swal.fire('Not allowed','Bookings allowed 7:30 AM–5:30 PM.','error');
    }
	const btn = document.getElementById('saveBookingConfirmFacS'); const original=btn.innerHTML; btn.disabled=true; btn.innerHTML='<span class="animate-spin h-5 w-5 mr-2 inline-block border-2 border-white border-t-transparent rounded-full"></span>Processing...';
	fetch('functions/save_facility.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({facility_id,faculty_id:document.getElementById('facultyId').value,type:'single',purpose,from_date,start_time,end_time})})
	.then(r=>r.json()).then(data=>{btn.disabled=false;btn.innerHTML=original; if(data.success){Swal.fire({icon:'success',title:data.message||'Booking saved!',timer:1400,showConfirmButton:false}); document.getElementById('confirmModalFacS').classList.add('hidden'); fetchBookedDatesForFacility(facility_id);} else { Swal.fire('Error', data.message||'Failed to save booking.','error'); }})
	.catch(err=>{btn.disabled=false;btn.innerHTML=original; console.error(err); Swal.fire('Error','Request failed. Please try again.','error');});
});

// Time Range Picker Functions
let selectedStartTime = null;
let selectedEndTime = null;
let currentTimeField = null;

function openTimeRangePicker(field) {
  currentTimeField = field || 'start';
  populateTimeDropdowns();
  
  // Prefill from existing values
  try {
    const hiddenStart = document.getElementById('start_time_hidden') ? document.getElementById('start_time_hidden').value : '';
    const hiddenEnd = document.getElementById('end_time_hidden') ? document.getElementById('end_time_hidden').value : '';
    let curStart = '';
    let curEnd = '';
    if (hiddenStart) curStart = convertTo12Hour(hiddenStart);
    if (hiddenEnd) curEnd = convertTo12Hour(hiddenEnd);
    
    if (!curStart && document.getElementById('start_time_display')) curStart = document.getElementById('start_time_display').value || '';
    if (!curEnd && document.getElementById('end_time_display')) curEnd = document.getElementById('end_time_display').value || '';
    
    selectedStartTime = curStart || null;
    selectedEndTime = curEnd || null;
    
    if (document.getElementById('startTimeInput')) document.getElementById('startTimeInput').value = curStart || '';
    if (document.getElementById('endTimeInput')) document.getElementById('endTimeInput').value = curEnd || '';
  } catch(e) {}
  
  document.getElementById('timeRangeModal').classList.remove('hidden');
  
  if (currentTimeField === 'start') {
    openTimeDropdown('start');
  }
}

function closeTimeRangePicker() {
  document.getElementById('timeRangeModal').classList.add('hidden');
  document.getElementById('startTimeDropdown').classList.add('hidden');
  document.getElementById('endTimeDropdown').classList.add('hidden');
  currentTimeField = null;
}

function populateTimeDropdowns() {
  const times = ['7:30 AM','8:00 AM','8:30 AM','9:00 AM','9:30 AM','10:00 AM','10:30 AM','11:00 AM','11:30 AM','12:00 PM','12:30 PM','1:00 PM','1:30 PM','2:00 PM','2:30 PM','3:00 PM','3:30 PM','4:00 PM','4:30 PM','5:00 PM','5:30 PM'];
  const startDropdown = document.getElementById('startTimeDropdown');
  const endDropdown = document.getElementById('endTimeDropdown');
  
  if (!startDropdown || !endDropdown) return;
  
  startDropdown.innerHTML = '';
  endDropdown.innerHTML = '';
  
  times.forEach(t => {
    const s = document.createElement('div');
    s.className = 'px-3 py-2 hover:bg-gray-100 cursor-pointer text-sm';
    s.textContent = t;
    s.onclick = () => selectTimeFromDropdown('start', t);
    startDropdown.appendChild(s);
    
    const e = document.createElement('div');
    e.className = 'px-3 py-2 hover:bg-gray-100 cursor-pointer text-sm';
    e.textContent = t;
    e.onclick = () => selectTimeFromDropdown('end', t);
    endDropdown.appendChild(e);
  });
}

function openTimeDropdown(type) {
  const dropdown = document.getElementById(type === 'start' ? 'startTimeDropdown' : 'endTimeDropdown');
  const other = document.getElementById(type === 'start' ? 'endTimeDropdown' : 'startTimeDropdown');
  if (!dropdown) return;
  
  try { other.classList.add('hidden'); } catch(e) {}
  dropdown.classList.toggle('hidden');
}

function selectTimeFromDropdown(type, time) {
  if (type === 'start') {
    selectedStartTime = time;
    document.getElementById('startTimeInput').value = time;
  } else {
    selectedEndTime = time;
    document.getElementById('endTimeInput').value = time;
  }
  
  document.getElementById(type === 'start' ? 'startTimeDropdown' : 'endTimeDropdown').classList.add('hidden');
}

function confirmTimeRange() {
  if (selectedStartTime && selectedEndTime) {
    // Convert to 24-hour format for hidden inputs
    const convertTo24Hour = (time12h) => {
      const [time, modifier] = time12h.split(' ');
      let [hours, minutes] = time.split(':');
      if (hours === '12') hours = '00';
      if (modifier === 'PM') hours = parseInt(hours, 10) + 12;
      return `${String(hours).padStart(2, '0')}:${minutes}`;
    };
    
    const start24 = convertTo24Hour(selectedStartTime);
    const end24 = convertTo24Hour(selectedEndTime);
    
    startTimeHidden.value = start24;
    startTimeDisplay.value = selectedStartTime;
    endTimeHidden.value = end24;
    endTimeDisplay.value = selectedEndTime;
    
    closeTimeRangePicker();
  } else {
    Swal.fire("Incomplete", "Please select both start and end times.", "warning");
  }
}

function convertTo12Hour(time24h) {
  if (!time24h) return '';
  const [hours, minutes] = time24h.split(':');
  const h = parseInt(hours, 10);
  const ampm = h >= 12 ? 'PM' : 'AM';
  const h12 = ((h + 11) % 12) + 1;
  return `${h12}:${minutes} ${ampm}`;
}

// Booking type change handler
bookingTypeSelect.addEventListener("change", function() {
  const type = this.value;
  const todayISO = new Date().toISOString().split('T')[0];
  const startDateVal = startDateHidden.value || todayISO;
  
  // Update labels and show/hide time group
  if (type === "single") {
    // For single day, sync end date with start date and disable it
    endDateHidden.value = startDateVal;
    endDateDisplay.value = startDateDisplay.value || "";
    endDateDisplay.disabled = true;
    endDateDisplay.classList.add("bg-gray-100", "cursor-not-allowed");
    timeGroup.classList.remove("hidden");
  } else if (type === "range") {
    // For multi-day, enable end date
    endDateDisplay.disabled = false;
    endDateDisplay.classList.remove("bg-gray-100", "cursor-not-allowed");
    timeGroup.classList.remove("hidden");
  } else {
    timeGroup.classList.add("hidden");
  }
});

</script>


</body>
</html>
