<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['faculty']);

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
<div id="bookingModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg sm:max-w-xl p-4 sm:p-6 relative transition-all duration-200 ease-in-out select-none">

    <!-- Drag Handle -->
    <div id="dragHandle" class="absolute top-0 left-0 w-full h-8 cursor-move"></div>

    <h2 class="text-xl font-bold mb-4">
      New Booking <span id="bookingFor" class="text-green-700"></span>
    </h2>

    <input type="hidden" id="facilityId">

    <label class="block font-medium mb-1">From Date</label>
    <input type="text" id="fromDate" readonly 
           class="w-full border px-3 py-2 rounded-lg mb-4 cursor-pointer"
           placeholder="Select a booking date">

    <label class="block font-medium mb-1">Booking Type</label>
    <select id="bookingType" class="w-full border px-3 py-2 rounded-lg mb-4">
      <option value="">Select Type</option>
      <option value="single">Within the Day</option>
      <option value="range">Multiple Days</option>
    </select>

    <div id="timeGroup" class="hidden mb-4">
      <label class="block font-medium mb-1">Start Time</label>
      <input type="time" id="startTime" class="w-full border px-3 py-2 rounded-lg mb-2">

      <label class="block font-medium mb-1">End Time</label>
      <input type="time" id="endTime" class="w-full border px-3 py-2 rounded-lg">
    </div>

    <div id="dateReturnGroup" class="mb-4">
      <label class="block font-medium mb-1">To Date</label>
      <input type="date" id="toDate" class="w-full border px-3 py-2 rounded-lg">
    </div>

    <label class="block font-medium mb-1">Purpose / Reason</label>
    <textarea id="purpose" class="w-full border px-3 py-2 rounded-lg mb-4" rows="3" placeholder="Enter purpose..."></textarea>

    <div class="flex justify-end gap-3">
      <button id="closeModal" class="px-4 py-2 bg-gray-300 rounded-lg">Cancel</button>
      <button id="saveBooking" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">Submit</button>
    </div>
  </div>
</div>

    <!-- Calendar inside modal -->
    <div id="calendarModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4 sm:p-0">
      <div id="calendarContainer" 
           class="bg-white rounded-2xl shadow-2xl w-auto max-w-md sm:max-w-lg p-4 sm:p-6 relative transition-all duration-200 ease-in-out select-none position-centered">
        <!-- Drag Handle -->
        <div id="calendarDragHandle" class="absolute top-0 left-0 w-full h-8 cursor-move"></div>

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
        <div id="calendarGrid" class="grid grid-cols-7 gap-1 sm:gap-2 text-sm sm:text-base"></div>
      </div>
    </div>
  </div>
</div>

<!-- Admin-style Slot Picker Modal (facility - faculty) -->
<div id="slotPickerModalFacF" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50">
	<div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 relative">
		<button onclick="closeSlotPickerFacF()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
			<i data-lucide="x" class="w-6 h-6"></i>
		</button>
		<div class="mb-4">
			<h2 class="text-xl font-bold text-gray-800">Select Time Slot</h2>
			<p id="slotItemNameFacF" class="text-gray-600 text-sm"></p>
		</div>
		<div class="mb-4">
			<label class="block text-sm font-semibold text-gray-700 mb-2">Select a Date</label>
			<input type="date" id="slotDatePickerFacF" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
		</div>
		<div class="mb-2">
			<div class="flex items-center justify-between mb-2">
				<h3 class="text-sm font-semibold text-gray-700">Available Time Slots (7:30 AM – 5:30 PM)</h3>
				<button id="refreshSlotsBtnFacF" class="text-green-700 text-xs font-semibold">Refresh</button>
			</div>
			<div id="slotGridFacF" class="grid grid-cols-4 gap-1.5 max-h-64 overflow-y-auto"></div>
		</div>
		<div id="noBookingsFacF" class="text-xs text-gray-500 mt-2 hidden">No upcoming bookings for this date.</div>
	</div>
</div>

<!-- Confirm Reservation Modal (facility - faculty) -->
<div id="confirmModalFacF" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4 overflow-y-auto">
  <div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
    <h2 class="text-xl font-bold mb-4 text-gray-800">Confirm Reservation</h2>
    <div class="space-y-2 text-sm text-gray-700 mb-4">
      <div class="flex justify-between"><span>Facility</span><span id="confItemNameFacF"></span></div>
      <div class="flex justify-between"><span>Date</span><span id="confDateFacF"></span></div>
      <div class="flex justify-between"><span>Time</span><span><span id="confStartFacF"></span> – <span id="confEndFacF"></span></span></div>
    </div>
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Purpose / Reason</label>
      <textarea id="purposeFacF" class="w-full border px-3 py-2 rounded-lg mb-4" rows="3" placeholder="Enter purpose..."></textarea>
    </div>
    <div class="flex justify-end gap-3">
      <button id="closeConfirmFacF" class="px-4 py-2 bg-gray-300 rounded-lg">Cancel</button>
      <button id="saveBookingConfirmFacF" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">Submit</button>
    </div>
  </div>
  <input type="hidden" id="confDateValFacF">
  <input type="hidden" id="confStartValFacF">
  <input type="hidden" id="confEndValFacF">
  <input type="hidden" id="confFacilityIdFacF">
</div>

<script>
lucide.createIcons();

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
maxDate.setDate(today.getDate() + 14); // faculty facilities: 14-day advance window

// Inputs
const fromDateInput = document.getElementById('fromDate');
const returnDateInput = document.getElementById('toDate');
const bookingTypeSelect = document.getElementById('bookingType');
const dateReturnGroup = document.getElementById('dateReturnGroup');
const timeGroup = document.getElementById('timeGroup');
const bookingModalEl = document.getElementById("bookingModal");
const purposeInput = document.getElementById("purpose");
const saveBookingBtn = document.getElementById("saveBooking");

// =====================
// Fetch Booked Dates
// =====================
async function fetchBookedDatesForFacility(facilityId){
    if(!facilityId){ bookedDatesArray=[]; activeFacilityId=null; return []; }
    activeFacilityId = facilityId;

    try{
        const res = await fetch(`functions/get_facility_booked_dates.php?facility_id=${facilityId}`);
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

/** ---------- Draggable Calendar Modal ---------- **/
const calendarContainer = document.getElementById("calendarContainer");
const dragHandle = document.getElementById("dragHandle");
let isDragging = false, offsetX, offsetY;

if (dragHandle) {
  dragHandle.addEventListener("mousedown", startDrag);
  dragHandle.addEventListener("touchstart", startDrag);
}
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
  calendarContainer.style.top  = `${y}px`;
}
function stopDrag() {
  isDragging = false;
  document.removeEventListener("mousemove", drag);
  document.removeEventListener("mouseup", stopDrag);
  document.removeEventListener("touchmove", drag);
  document.removeEventListener("touchend", stopDrag);
}

// =====================
// Open Booking Modal
// =====================
// Open slot picker first for faculty facility
document.querySelectorAll('.bookNowBtn').forEach(btn => {
	btn.addEventListener('click', async function(e){
		e.preventDefault();
		const facilityId = this.dataset.facilityId;
		const facilityName = this.dataset.facilityName;
		document.getElementById('facilityId').value = facilityId;
		document.getElementById('bookingFor').textContent = facilityName;
		openSlotPickerFacF(facilityId, 'facility', facilityName);
	});
});

// Close Booking Modal
document.getElementById('closeModal').addEventListener('click', () => {
    bookingModalEl.classList.add('hidden');
    bookingModalEl.classList.remove('flex');
});

// =====================
// Calendar Rendering
// =====================
fromDateInput.addEventListener('click', () => {
    currentMonth = today.getMonth();
    currentYear = today.getFullYear();
    renderCalendar();
    document.getElementById('calendarModal').classList.remove('hidden');
});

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
            dayDiv.addEventListener('click', () => selectDate(dateStr));
        } else {
            dayDiv.className = "py-2 rounded-lg text-center bg-green-100 text-green-700 hover:bg-green-200 cursor-pointer";
            dayDiv.title = "Available";
            dayDiv.addEventListener('click', () => selectDate(dateStr));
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
// Save Booking with Loading
// =====================
saveBookingBtn.addEventListener("click", () => {
    const type = bookingTypeSelect.value;
    const facility_id = document.getElementById("facilityId").value;
    const purpose = purposeInput.value.trim();

    if(!facility_id) return Swal.fire("Error","Missing facility id.","error");
    if(!type) return Swal.fire("Hold up","Please select a booking type.","warning");
    if(!purpose) return Swal.fire("Hold up","Please enter the purpose.","warning");

    let payload = { facility_id, type, purpose };

    if(type==='single'){
        payload.from_date = fromDateInput.value;
        payload.start_time = document.getElementById("confStartValFacF").value || document.getElementById("startTime").value;
        payload.end_time = document.getElementById("confEndValFacF").value || document.getElementById("endTime").value;

        if(!payload.from_date) return Swal.fire("Incomplete","Please select booking date.","warning");
        if(!payload.start_time || !payload.end_time) return Swal.fire("Incomplete","Please select start and end time.","warning");

        const start = new Date(`1970-01-01T${payload.start_time}:00`);
        const end = new Date(`1970-01-01T${payload.end_time}:00`);
        const diffHrs = (end - start)/(1000*60*60);

        if(diffHrs<=0) return Swal.fire("Invalid","End time must be after start time.","error");
        if(diffHrs>8) return Swal.fire("Invalid","Maximum booking is 8 hours.","error");
        const toM = t => { const [h,m]=t.split(":").map(Number); return h*60+m; };
        if (toM(payload.start_time) < 7*60+30 || toM(payload.end_time) > 17*60+30) return Swal.fire("Not allowed","Bookings allowed 7:30 AM–5:30 PM.","error");
    } else if(type==='range'){
        payload.from_date = fromDateInput.value;
        payload.to = returnDateInput.value;

        if(!payload.from_date || !payload.to) return Swal.fire("Incomplete","Select start and end dates.","warning");

        if(payload.to<payload.from_date) return Swal.fire("Invalid dates","Return date cannot be earlier.","error");

        const fromDate = new Date(payload.from_date);
        const toDate = new Date(payload.to);
        const diffDays = (toDate-fromDate)/(1000*60*60*24)+1;
        if(diffDays>3) return Swal.fire("Limit Exceeded","You can only book up to 3 consecutive days.","error");
    }

    // === Disable button & show processing ===
    const originalText = saveBookingBtn.innerHTML;
    saveBookingBtn.disabled = true;
    saveBookingBtn.innerHTML = `<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full mr-2"></span>Processing...`;

    fetch("functions/save_facility.php",{
        method:"POST",
        headers:{"Content-Type":"application/json"},
        body: JSON.stringify(payload)
    }).then(res=>res.json())
    .then(data=>{
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;

        if(data.success){
            Swal.fire({icon:"success",title:data.message||"Booking saved!",timer:1400,showConfirmButton:false});
            bookingModalEl.classList.add("hidden");
            setTimeout(()=>location.reload(),1500);
        }else{
            Swal.fire("Error",data.message||"Failed to save booking.","error");
        }
    }).catch(err=>{
        console.error(err);
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        Swal.fire("Error","Request failed. Please try again.","error");
    });
});

// ========== Faculty Facility Slot Picker Logic ==========
let slotPickerStateFacF = { itemId: null, type: 'facility' };

function openSlotPickerFacF(itemId, type, name){
	slotPickerStateFacF = { itemId, type };
	document.getElementById('slotItemNameFacF').textContent = name ? name : '';
	const input = document.getElementById('slotDatePickerFacF');
	input.value = new Date().toISOString().split('T')[0];
	document.getElementById('slotPickerModalFacF').classList.remove('hidden');
	renderSlotsFacF();
}
function closeSlotPickerFacF(){ document.getElementById('slotPickerModalFacF').classList.add('hidden'); }
document.getElementById('refreshSlotsBtnFacF').addEventListener('click', renderSlotsFacF);
document.getElementById('slotDatePickerFacF').addEventListener('change', renderSlotsFacF);

async function renderSlotsFacF(){
	const date = document.getElementById('slotDatePickerFacF').value;
	const grid = document.getElementById('slotGridFacF');
	const empty = document.getElementById('noBookingsFacF');
	grid.innerHTML=''; empty.classList.add('hidden');
	const times = ['07:30','08:00','08:30','09:00','09:30','10:00','10:30','11:00','11:30','12:00','12:30','13:00','13:30','14:00','14:30','15:00','15:30','16:00','16:30','17:00','17:30'];
	let booked = [];
	try{
		const res = await fetch(`../admin/functions/get_booked_slots.php?date=${date}&item_id=${slotPickerStateFacF.itemId}&type=${slotPickerStateFacF.type}`);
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
            document.getElementById('confDateValFacF').value = date;
            document.getElementById('confStartValFacF').value = t;
            document.getElementById('confEndValFacF').value = endStr;
            document.getElementById('confFacilityIdFacF').value = document.getElementById('facilityId').value;
            document.getElementById('confItemNameFacF').textContent = document.getElementById('bookingFor').textContent;
            document.getElementById('confDateFacF').textContent = date;
            document.getElementById('confStartFacF').textContent = label(t);
            document.getElementById('confEndFacF').textContent = label(endStr);
            closeSlotPickerFacF();
            document.getElementById('confirmModalFacF').classList.remove('hidden');
            document.getElementById('confirmModalFacF').classList.add('flex');
        });
    }
		grid.appendChild(div);
	});
}

// Confirm modal actions (faculty facility)
document.getElementById('closeConfirmFacF').addEventListener('click', ()=>{
  document.getElementById('confirmModalFacF').classList.add('hidden');
  document.getElementById('confirmModalFacF').classList.remove('flex');
});

document.getElementById('saveBookingConfirmFacF').addEventListener('click', ()=>{
  const facility_id = document.getElementById('confFacilityIdFacF').value || document.getElementById('facilityId').value;
  const purpose = (document.getElementById('purposeFacF').value||'').trim();
  const from_date = document.getElementById('confDateValFacF').value;
  const start_time = document.getElementById('confStartValFacF').value;
  const end_time = document.getElementById('confEndValFacF').value;
  if (!facility_id) return Swal.fire('Error','Missing facility id.','error');
  if (!purpose) return Swal.fire('Hold up','Please enter the purpose.','warning');
  const toM = t => { const [h,m]=t.split(":").map(Number); return h*60+m; };
  if (toM(start_time) < 7*60+30 || toM(end_time) > 17*60+30) return Swal.fire('Not allowed','Bookings allowed 7:30 AM–5:30 PM.','error');
  const btn = document.getElementById('saveBookingConfirmFacF'); const original=btn.innerHTML; btn.disabled=true; btn.innerHTML='<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full mr-2"></span>Processing...';
  fetch('functions/save_facility.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({facility_id,type:'single',purpose,from_date,start_time,end_time})})
    .then(r=>r.json()).then(data=>{btn.disabled=false;btn.innerHTML=original; if(data.success){Swal.fire({icon:'success',title:data.message||'Booking saved!',timer:1400,showConfirmButton:false}); document.getElementById('confirmModalFacF').classList.add('hidden'); setTimeout(()=>location.reload(),1500);} else { Swal.fire('Error', data.message||'Failed to save booking.','error'); }})
    .catch(err=>{btn.disabled=false;btn.innerHTML=original; console.error(err); Swal.fire('Error','Request failed. Please try again.','error');});
});

</script>


</body>
</html>
