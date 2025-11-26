<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
// Minimal, robust student facility booking page (clean replacement)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Load facilities
$facilities = [];
$res = $conn->query("SELECT id, name, description, capacity, image FROM facilities ORDER BY name ASC");
if ($res) while ($r = $res->fetch_assoc()) $facilities[] = $r;

// Load faculty approvers
$approvers = [];
$fq = $conn->query("SELECT id, fname, lname FROM users WHERE role='faculty' ORDER BY lname, fname");
if ($fq) while ($a = $fq->fetch_assoc()) $approvers[] = $a;
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Facilities — EFMS</title>
  <link rel="icon" href="../assets/logo.png" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>body{font-family:'Poppins',sans-serif}</style>
</head>
<body class="bg-gray-50 min-h-screen flex">
<?php include 'sidebar.php'; ?>
<main class="flex-1 p-6">
  <div class="mb-6 bg-white p-6 rounded-xl shadow-sm border">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">Facilities</h1>
        <p class="text-sm text-gray-600">Select a facility to book — simple flow</p>
      </div>
    </div>
  </div>

  <!-- Search Bar -->
  <div class="p-4 mb-4">
    <form method="GET" class="flex gap-3">
      <input type="text" name="search" placeholder="Search facilities..." class="flex-1 px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500 focus:outline-none" value="<?= htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES) ?>">
      <button type="submit" class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition flex items-center gap-2"><i data-lucide="search" class="w-5 h-5"></i> Search</button>
    </form>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 p-4">
    <?php foreach ($facilities as $f): ?>
      <div class="bg-white rounded-xl p-4 shadow border">
        <div class="h-40 flex items-center justify-center bg-gray-50 rounded">
          <?php if (!empty($f['image'])): ?>
            <img src="../admin/uploads/<?= htmlspecialchars($f['image']) ?>" alt="<?= htmlspecialchars($f['name']) ?>" class="max-h-full max-w-full" />
          <?php else: ?>
            <div class="text-gray-400">No image</div>
          <?php endif; ?>
        </div>
        <h2 class="mt-3 text-lg font-semibold text-green-700"><?= htmlspecialchars($f['name']) ?></h2>
        <p class="text-sm text-gray-600 mt-1 line-clamp-3"><?= htmlspecialchars($f['description']) ?></p>
        <div class="mt-4 flex items-center justify-between">
          <span class="text-sm font-medium text-gray-700">Capacity: <?= (int)$f['capacity'] ?></span>
          <a href="#" data-fid="<?= (int)$f['id'] ?>" data-name="<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>" class="openBooking bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded">+ New Booking</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Booking Modal (match faculty modal) -->
  <div id="bookingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4 overflow-y-auto">
    <div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
      <p class="text-center text-gray-600 mb-3 font-medium">Fill out the booking form</p>
      <h2 class="text-xl font-bold mb-4 text-gray-800">New Booking <span id="bookingFor" class="text-green-700"></span></h2>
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

      <!-- Dates -->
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
            <input type="text" id="end_date_display" readonly onclick="openCalendar('end_date')" class="w-full border border-gray-300 px-3 py-2 rounded-lg text-gray-400 bg-gray-100 cursor-not-allowed" placeholder="Same as start date" disabled>
            <input type="hidden" id="end_date_hidden" name="end_date">
          </div>
        </div>
      </div>

      <!-- Time -->
      <div id="timeGroup" class="hidden mb-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label id="timeLabelStart" class="block font-medium mb-1 text-gray-700">Start Time</label>
          <input type="text" id="start_time_display" readonly class="w-full border border-gray-300 px-3 py-2 rounded-lg cursor-pointer bg-gray-50" placeholder="--:-- --" onclick="openTimeRangePicker('start')">
          <input type="hidden" id="start_time_hidden">
        </div>
        <div>
          <label id="timeLabelEnd" class="block font-medium mb-1 text-gray-700">End Time</label>
          <input type="text" id="end_time_display" readonly class="w-full border border-gray-300 px-3 py-2 rounded-lg cursor-pointer bg_gray-50" placeholder="--:-- --" onclick="openTimeRangePicker('end')">
          <input type="hidden" id="end_time_hidden">
        </div>
        <p class="sm:col-span-2 text-xs text-blue-600"><i data-lucide="info" class="w-3 h-3 inline mr-1"></i><strong>Student Booking Rules:</strong> Time: 7:30 AM–5:30 PM • Advance: Up to 7 days • Notice: 60 min for same-day • Duration: Max 4 hours</p>
      </div>

      <!-- Purpose -->
      <div class="mb-4">
        <label class="block font-medium mb-1 text-gray-700">Purpose / Reason</label>
        <textarea id="purpose" name="purpose" rows="3" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Enter purpose..."></textarea>
      </div>

      <!-- Faculty Approver (retain for students) -->
      <div class="mb-4">
        <label class="block font-medium mb-1 text-gray-700">Faculty Approver</label>
        <select id="facultyId" class="w-full border border-gray-300 px-3 py-2 rounded-lg">
          <option value="">Select faculty</option>
          <?php foreach ($approvers as $ap): ?>
            <option value="<?= (int)$ap['id'] ?>"><?= htmlspecialchars($ap['fname'].' '.$ap['lname']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Terms and Conditions -->
      <div class="mb-4 border-t pt-4">
        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-3">
          <h4 class="font-semibold text-gray-800 mb-2">Borrowing Terms and Conditions</h4>
          <div class="text-sm text-gray-700 max-h-40 overflow-y-auto space-y-2">
            <p><strong>1. Responsibility:</strong> You are responsible for the equipment/facility during the booking period. Any damage or loss will be recorded as an incident.</p>
            <p><strong>2. Return Policy:</strong> Equipment must be returned on or before the due date. Late returns may result in restrictions.</p>
            <p><strong>3. Damage/Loss:</strong> If equipment is damaged or lost, you must coordinate with the office immediately. Incidents may result in borrowing restrictions.</p>
            <p><strong>4. Usage:</strong> Equipment must be used only for the stated purpose. Misuse may result in account restrictions.</p>
            <p><strong>5. Approval:</strong> All bookings require admin approval. Approval typically takes 1-3 business days.</p>
            <p><strong>6. Cancellation:</strong> You may cancel bookings before approval. Once approved, coordinate with the office for cancellation.</p>
          </div>
        </div>
        <label class="flex items-start gap-2 cursor-pointer">
          <input type="checkbox" id="acceptTerms" class="mt-1 w-4 h-4 text-green-600 border-gray-300 rounded focus:ring-green-500">
          <span class="text-sm text-gray-700">
            I have read and agree to the <strong>Borrowing Terms and Conditions</strong> above.
            <span id="termsRemembered" class="text-green-600 text-xs ml-1 hidden">✓ Previously accepted</span>
          </span>
        </label>
      </div>

      <!-- Actions -->
      <div class="flex justify-end gap-3 mt-2">
        <button id="closeModal" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded-lg transition">Cancel</button>
        <button id="saveBooking" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition">Submit</button>
      </div>
    </div>
  </div>

  <!-- Calendar modal (copied from faculty) -->
  <div id="calendarModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4 sm:p-0">
    <div id="calendarContainer" class="bg-white rounded-2xl shadow-2xl w-auto max-w-md sm:max-w-lg p-4 sm:p-6 relative select-none">
      <button onclick="closeCalendar()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 transition-colors"><i data-lucide="x" class="w-6 h-6"></i></button>
      <div class="flex items-center justify-center gap-3 mb-4">
        <button id="prevMonthBtn" onclick="prevMonth()" class="p-2 sm:p-3 bg-gray-100 rounded-full hover:bg-gray-200"><i data-lucide="chevron-left" class="w-5 h-5"></i></button>
        <h2 id="calendarTitle" class="text-lg sm:text-xl font-bold text-green-600 text-center min-w-[120px]"></h2>
        <button onclick="nextMonth()" class="p-2 sm:p-3 bg-gray-100 rounded-full hover:bg-gray-200"><i data-lucide="chevron-right" class="w-5 h-5"></i></button>
      </div>
      <div class="grid grid-cols-7 text-center font-semibold text-gray-500 mb-2 text-xs sm:text-sm"><div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div></div>
      <div id="calendarGrid" class="grid grid-cols-7 gap-1 sm:gap-2 text-sm sm:text-base"></div>
      
      <!-- Events and Bookings Tables -->
      <div class="mt-4 pt-3 border-t border-gray-200">
        <h3 class="text-sm font-semibold text-gray-800 mb-2">Events</h3>
        <div class="bg-gray-50 rounded-xl p-3 mb-3 max-h-32 overflow-y-auto">
          <table class="w-full text-xs">
            <thead>
              <tr class="bg-orange-500 text-white">
                <th class="px-2 py-1 rounded-l-lg text-left">Date</th>
                <th class="px-2 py-1">Time</th>
                <th class="px-2 py-1 rounded-r-lg">Status</th>
              </tr>
            </thead>
            <tbody id="eventSlotsTable">
              <tr><td colspan="3" class="px-2 py-2 text-center text-gray-500 text-xs">No events</td></tr>
            </tbody>
          </table>
        </div>
        <h3 class="text-sm font-semibold text-gray-800 mb-2">Bookings</h3>
        <div class="bg-gray-50 rounded-xl p-3 max-h-32 overflow-y-auto">
          <table class="w-full text-xs">
            <thead>
              <tr class="bg-purple-500 text-white">
                <th class="px-2 py-1 rounded-l-lg text-left">Date</th>
                <th class="px-2 py-1">Time</th>
                <th class="px-2 py-1 rounded-r-lg">Status</th>
              </tr>
            </thead>
            <tbody id="bookedSlotsTable">
              <tr><td colspan="3" class="px-2 py-2 text-center text-gray-500 text-xs">No bookings</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      
      <!-- Booked Dates Legend -->
      <div class="mt-3 pt-3 border-t border-gray-200 flex items-center justify-center gap-3 text-xs flex-wrap">
        <div class="flex items-center gap-1">
          <span class="inline-block w-2 h-2 rounded-full bg-green-100 border border-green-600"></span>
          <span class="text-gray-600">Available</span>
        </div>
        <div class="flex items-center gap-1">
          <span class="inline-block w-2 h-2 rounded-full bg-yellow-300"></span>
          <span class="text-gray-600">Partially Booked</span>
        </div>
        <div class="flex items-center gap-1">
          <span class="inline-block w-2 h-2 rounded-full bg-red-500"></span>
          <span class="text-gray-600">Fully Booked</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Time Range Picker Modal -->
  <div id="timeRangeModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4 sm:p-0">
    <div class="bg-white rounded-2xl shadow-2xl w-auto max-w-sm p-6 sm:p-8 relative">
      <button onclick="closeTimeRangePicker()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100"><i data-lucide="x" class="w-5 h-5"></i></button>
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
              <input type="text" id="endTimeInput" class="w-full border rounded-lg px-3 py-2 bg-gray-50 cursor-pointer" placeholder="2:00 PM" readonly onclick="openTimeDropdown('end')">
              <div id="endTimeDropdown" class="absolute z-10 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow hidden max-h-56 overflow-y-auto"></div>
            </div>
          </div>
        </div>
      </div>
      <div class="flex justify-end gap-3 mt-4"><button onclick="closeTimeRangePicker()" class="px-4 py-2 border rounded-lg">Cancel</button><button onclick="confirmTimeRange()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Confirm</button></div>
    </div>
  </div>

</main>

<script>
lucide.createIcons();

// =====================
// Calendar & Booking Data
// =====================
let bookedDatesArray = [];
let activeFacilityId = null;
let currentMonth, currentYear;
let currentDateField = null;
const today = new Date();
const startMonth = today.getMonth();
const startYear = today.getFullYear();
let maxDate = new Date(today);
maxDate.setDate(today.getDate() + 7); // Students can book up to 7 days in advance

const startDateDisplay = document.getElementById('start_date_display');
const startDateHidden  = document.getElementById('start_date_hidden');
const endDateDisplay   = document.getElementById('end_date_display');
const endDateHidden    = document.getElementById('end_date_hidden');
const startTimeDisplay = document.getElementById('start_time_display');
const startTimeHidden  = document.getElementById('start_time_hidden');
const endTimeDisplay   = document.getElementById('end_time_display');
const endTimeHidden    = document.getElementById('end_time_hidden');

const bookingTypeSelect = document.getElementById('bookingType');
const dateReturnGroup = document.getElementById('dateReturnGroup');
const timeGroup = document.getElementById('timeGroup');
const bookingModalEl = document.getElementById('bookingModal');
const purposeInput = document.getElementById('purpose');
const saveBookingBtn = document.getElementById('saveBooking');

// Modal helpers
function showBookingModal(){ 
  if(bookingModalEl){ 
    bookingModalEl.classList.remove('hidden'); 
    bookingModalEl.classList.add('flex'); 
    
    // Check if user has already accepted terms
    fetch('functions/check_terms_acceptance.php')
      .then(res => res.json())
      .then(data => {
        const acceptTermsCheckbox = document.getElementById('acceptTerms');
        const termsRemembered = document.getElementById('termsRemembered');
        if (acceptTermsCheckbox && data.accepted) {
          acceptTermsCheckbox.checked = true;
          if (termsRemembered) termsRemembered.classList.remove('hidden');
        } else if (acceptTermsCheckbox) {
          acceptTermsCheckbox.checked = false;
          if (termsRemembered) termsRemembered.classList.add('hidden');
        }
      });
  } 
}
function hideBookingModal(){ if(bookingModalEl){ bookingModalEl.classList.remove('flex'); bookingModalEl.classList.add('hidden'); } }

// Attach booking buttons (use faculty helper if available, otherwise open local modal)
document.querySelectorAll('.openBooking').forEach(btn => {
  btn.addEventListener('click', async (e) => {
    e.preventDefault();
    const fid = btn.dataset.fid;
    const name = btn.dataset.name || '';
    try{
      if (typeof openSlotPickerFacF === 'function') {
        openSlotPickerFacF(parseInt(fid,10), 'facility', name);
        return;
      }
    }catch(err){}

    if(document.getElementById('facilityId')) document.getElementById('facilityId').value = fid;
    if(document.getElementById('bookingFor')) document.getElementById('bookingFor').textContent = name;
    if(bookingTypeSelect) bookingTypeSelect.value = 'single';
    const d = today.toISOString().split('T')[0];
    if(startDateHidden) startDateHidden.value = d;
    if(startDateDisplay) startDateDisplay.value = d;
    if(endDateHidden) endDateHidden.value = d;
    if(endDateDisplay) endDateDisplay.value = d;
    if(timeGroup) timeGroup.classList.remove('hidden');
    await fetchBookedDatesForFacility(fid);
    if(bookingModalEl) showBookingModal();
  });
});

// Cancel / close modal button
const closeModalBtn = document.getElementById('closeModal');
if(closeModalBtn) closeModalBtn.addEventListener('click', (e)=>{ e.preventDefault(); hideBookingModal(); });

async function fetchBookedDatesForFacility(facilityId){
    if(!facilityId){ bookedDatesArray=[]; activeFacilityId=null; return []; }
    activeFacilityId = facilityId;
    try{
    // try local student endpoint first (this file lives in student/)
    let res = await fetch(`get_facility_booked_dates.php?facility_id=${facilityId}`);
    if (!res.ok) {
      // fallback to functions/ path (in case of different deployments)
      res = await fetch(`functions/get_facility_booked_dates.php?facility_id=${facilityId}`);
    }
        if(!res.ok) throw new Error(await res.text());
        const data = await res.json();
        bookedDatesArray = Array.isArray(data) ? data.map(d => ({ date: d.date, booked_hours: Array.isArray(d.booked_hours) ? d.booked_hours : [] })) : [];
        // Load booked slots tables
        loadBookedSlots(facilityId);
        return bookedDatesArray;
    } catch(err){ console.error('Error fetching booked dates:', err); bookedDatesArray = []; return []; }
}

// Load booked slots into Events and Bookings tables
async function loadBookedSlots(facilityId) {
    const tableBody = document.getElementById('bookedSlotsTable');
    const eventBody = document.getElementById('eventSlotsTable');
    if (!tableBody || !eventBody) return;
    
    tableBody.innerHTML = '<tr><td colspan="3" class="px-2 py-2 text-center text-gray-500 text-xs">Loading...</td></tr>';
    eventBody.innerHTML = '<tr><td colspan="3" class="px-2 py-2 text-center text-gray-500 text-xs">Loading...</td></tr>';
    
    try {
        const response = await fetch(`functions/get_upcoming_bookings.php?item_id=${facilityId}&type=facility`);
        const data = await response.json();
        const bookings = data.bookings || [];
        
        tableBody.innerHTML = '';
        eventBody.innerHTML = '';
        
        if (bookings.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="3" class="px-2 py-2 text-center text-gray-500 text-xs">No bookings</td></tr>';
            eventBody.innerHTML = '<tr><td colspan="3" class="px-2 py-2 text-center text-gray-500 text-xs">No events</td></tr>';
            return;
        }
        
        let hasEvents = false;
        let hasBookings = false;
        
        bookings.forEach(slot => {
            const row = document.createElement('tr');
            row.className = 'border-b border-gray-200';
            
            // Format status with appropriate colors
            let statusClass = 'bg-blue-100 text-blue-700';
            if (slot.status === 'Approved') statusClass = 'bg-green-100 text-green-700';
            if (slot.status === 'Pending') statusClass = 'bg-yellow-100 text-yellow-700';
            if (slot.status === 'Walk-in') statusClass = 'bg-blue-100 text-blue-700';
            if (slot.status === 'Event') statusClass = 'bg-orange-100 text-orange-700';
            
            const statusText = slot.is_event && slot.event_state ? `${slot.status} - ${slot.event_state}` : slot.status;
            
            row.innerHTML = `
                <td class="px-2 py-1 text-xs">${slot.date}</td>
                <td class="px-2 py-1 text-xs">${slot.time}</td>
                <td class="px-2 py-1"><span class="px-2 py-0.5 ${statusClass} rounded-full text-xs">${statusText}</span></td>
            `;
            
            if (slot.is_event) {
                eventBody.appendChild(row);
                hasEvents = true;
            } else {
                tableBody.appendChild(row);
                hasBookings = true;
            }
        });
        
        if (!hasEvents) {
            eventBody.innerHTML = '<tr><td colspan="3" class="px-2 py-2 text-center text-gray-500 text-xs">No events</td></tr>';
        }
        if (!hasBookings) {
            tableBody.innerHTML = '<tr><td colspan="3" class="px-2 py-2 text-center text-gray-500 text-xs">No bookings</td></tr>';
        }
    } catch (error) {
        console.error('Error fetching booked slots:', error);
        tableBody.innerHTML = '<tr><td colspan="3" class="px-2 py-2 text-center text-red-500 text-xs">Error loading data</td></tr>';
        eventBody.innerHTML = '<tr><td colspan="3" class="px-2 py-2 text-center text-red-500 text-xs">Error loading data</td></tr>';
    }
}

// Drag/drop not required here; implement calendar render and controls
function renderCalendar(){
    const title = document.getElementById('calendarTitle');
    const grid = document.getElementById('calendarGrid');
    grid.innerHTML = '';
    title.textContent = `${new Date(currentYear, currentMonth).toLocaleString('default',{month:'long'})} ${currentYear}`;
    const firstDay = new Date(currentYear, currentMonth, 1).getDay();
    const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
    for (let i = 0; i < firstDay; i++) grid.appendChild(document.createElement('div'));
    for (let day = 1; day <= daysInMonth; day++){
        const dayDiv = document.createElement('div'); dayDiv.textContent = day;
        const monthStr = String(currentMonth + 1).padStart(2,'0'); const dayStr = String(day).padStart(2,'0'); const dateStr = `${currentYear}-${monthStr}-${dayStr}`;
        const thisDate = new Date(currentYear, currentMonth, day);
        let totalHours = 0; let tooltipRanges = [];
        bookedDatesArray.filter(d=>d.date===dateStr).forEach(d=>{ tooltipRanges.push(`${d.from_date} → ${d.to_date}`); if(Array.isArray(d.booked_hours)) d.booked_hours.forEach(slot=>{ const [sh,sm,ss]=slot.start.split(':').map(Number); const [eh,em,es]=slot.end.split(':').map(Number); const startDate = new Date(currentYear,currentMonth,day,sh,sm,ss); const endDate = new Date(currentYear,currentMonth,day,eh,em,es); totalHours += (endDate-startDate)/(1000*60*60); }); });
        const isPast = thisDate < new Date(today.getFullYear(), today.getMonth(), today.getDate()); const isBeyondLimit = thisDate > maxDate;
        if(isPast || isBeyondLimit){ dayDiv.className = 'py-2 rounded-lg text-center text-gray-300 cursor-not-allowed'; }
        else if(totalHours>=8){ dayDiv.className='py-2 rounded-lg text-center bg-red-500 text-white cursor-not-allowed'; dayDiv.title = `Fully booked (${totalHours.toFixed(1)}h) ${tooltipRanges.join(', ')}`; }
        else if(totalHours>0){ dayDiv.className='py-2 rounded-lg text-center bg-yellow-300 text-gray-800 hover:bg-yellow-400 cursor-pointer'; dayDiv.title=`Booked: ${totalHours.toFixed(1)}h, Remaining: ${(8-totalHours).toFixed(1)}h (${tooltipRanges.join(', ')})`; dayDiv.addEventListener('click', ()=>selectDate(dateStr)); }
        else { dayDiv.className='py-2 rounded-lg text-center bg-green-100 text-green-700 hover:bg-green-200 cursor-pointer'; dayDiv.title='Available'; dayDiv.addEventListener('click', ()=>selectDate(dateStr)); }
        if(day===today.getDate() && currentMonth===today.getMonth() && currentYear===today.getFullYear()) dayDiv.classList.add('ring-2','ring-yellow-400','font-bold');
        grid.appendChild(dayDiv);
    }
}

function openCalendar(field){ 
    currentDateField = field || 'start_date'; 
    currentMonth = today.getMonth(); 
    currentYear = today.getFullYear(); 
    renderCalendar(); 
    // Load booked slots if facility is selected
    if (activeFacilityId) {
        loadBookedSlots(activeFacilityId);
    }
    document.getElementById('calendarModal').classList.remove('hidden'); 
}
function closeCalendar(){ document.getElementById('calendarModal').classList.add('hidden'); }
function prevMonth(){ if(currentYear>startYear||(currentYear===startYear && currentMonth>startMonth)){ currentMonth--; if(currentMonth<0){currentMonth=11;currentYear--;} renderCalendar(); } }
function nextMonth(){ currentMonth++; if(currentMonth>11){currentMonth=0;currentYear++;} renderCalendar(); }

function selectDate(dateStr){ if(currentDateField==='end_date'){ if(endDateDisplay) endDateDisplay.value=dateStr; if(endDateHidden) endDateHidden.value=dateStr; } else { if(startDateDisplay) startDateDisplay.value=dateStr; if(startDateHidden) startDateHidden.value=dateStr; if(bookingTypeSelect && bookingTypeSelect.value!=='range'){ if(endDateDisplay) endDateDisplay.value=dateStr; if(endDateHidden) endDateHidden.value=dateStr; } else { if(document.getElementById('toDate')) document.getElementById('toDate').setAttribute('min', dateStr); } }
    if(bookingTypeSelect && bookingTypeSelect.value==='single'){ timeGroup.classList.remove('hidden'); }
    closeCalendar();
}

// Time range picker helpers
let selectedStartTime=null, selectedEndTime=null;
function openTimeRangePicker(type){ currentTimeRangeType = type||'start'; populateTimeDropdowns(); document.getElementById('timeRangeModal').classList.remove('hidden'); }
function closeTimeRangePicker(){ try{ document.getElementById('timeRangeModal').classList.add('hidden'); }catch(e){} try{ document.getElementById('startTimeDropdown').classList.add('hidden'); }catch(e){} try{ document.getElementById('endTimeDropdown').classList.add('hidden'); }catch(e){} }
function populateTimeDropdowns(){ const times=['7:30 AM','8:00 AM','8:30 AM','9:00 AM','9:30 AM','10:00 AM','10:30 AM','11:00 AM','11:30 AM','12:00 PM','12:30 PM','1:00 PM','1:30 PM','2:00 PM','2:30 PM','3:00 PM','3:30 PM','4:00 PM','4:30 PM','5:00 PM','5:30 PM']; const startDropdown=document.getElementById('startTimeDropdown'); const endDropdown=document.getElementById('endTimeDropdown'); if(!startDropdown||!endDropdown)return; startDropdown.innerHTML=''; endDropdown.innerHTML=''; times.forEach(t=>{ const s=document.createElement('div'); s.className='px-3 py-2 hover:bg-gray-100 cursor-pointer text-sm'; s.textContent=t; s.onclick=()=>selectTimeFromDropdown('start',t); startDropdown.appendChild(s); const e=document.createElement('div'); e.className='px-3 py-2 hover:bg-gray-100 cursor-pointer text-sm'; e.textContent=t; e.onclick=()=>selectTimeFromDropdown('end',t); endDropdown.appendChild(e); }); }
function openTimeDropdown(type){ const dropdown=document.getElementById(type==='start'?'startTimeDropdown':'endTimeDropdown'); const other=document.getElementById(type==='start'?'endTimeDropdown':'startTimeDropdown'); if(!dropdown) return; try{ other.classList.add('hidden'); }catch(e){} dropdown.classList.toggle('hidden'); }
function selectTimeFromDropdown(type,time){ if(type==='start'){ selectedStartTime=time; try{ document.getElementById('startTimeInput').value=time;}catch(e){} } else { selectedEndTime=time; try{ document.getElementById('endTimeInput').value=time;}catch(e){} } try{ document.getElementById(type==='start'?'startTimeDropdown':'endTimeDropdown').classList.add('hidden'); }catch(e){} }
function convertTo24Hour(time12h){ if(!time12h) return ''; const parts=time12h.split(' '); const hm=parts[0]; const modifier=parts[1]||''; let [hh,mm]=hm.split(':'); hh=parseInt(hh,10); if(modifier.toUpperCase()==='PM'&&hh!==12) hh+=12; if(modifier.toUpperCase()==='AM'&&hh===12) hh=0; return `${String(hh).padStart(2,'0')}:${String(mm).padStart(2,'0')}`; }
function confirmTimeRange(){ if(selectedStartTime && selectedEndTime){ const s24=convertTo24Hour(selectedStartTime); const e24=convertTo24Hour(selectedEndTime); try{ document.getElementById('start_time_display').value=selectedStartTime; }catch(e){} try{ document.getElementById('end_time_display').value=selectedEndTime; }catch(e){} try{ document.getElementById('start_time_hidden').value=s24; }catch(e){} try{ document.getElementById('end_time_hidden').value=e24; }catch(e){} closeTimeRangePicker(); } else { Swal.fire('Error','Please select both start and end times','error'); } }

// Booking type toggle
if(bookingTypeSelect) bookingTypeSelect.addEventListener('change', function(){ const startDateVal = startDateHidden.value || today.toISOString().split('T')[0]; try{ dateReturnGroup && dateReturnGroup.classList.remove('hidden'); }catch(e){} timeGroup && timeGroup.classList.remove('hidden'); if(this.value==='single'){ try{ const s = startDateHidden.value || ''; if(s){ endDateHidden.value=s; endDateDisplay.value = startDateDisplay.value || s; endDateDisplay.disabled=true; endDateDisplay.classList.add('bg-gray-100','cursor-not-allowed'); } }catch(e){} } else if(this.value==='range'){ try{ endDateDisplay.disabled=false; endDateDisplay.classList.remove('bg-gray-100','cursor-not-allowed'); }catch(e){} } if(activeFacilityId) fetchBookedDatesForFacility(activeFacilityId).then(()=>renderCalendar()); });

// Save booking handler (posts to functions/save_facility.php)
if(saveBookingBtn) saveBookingBtn.addEventListener('click', ()=>{
    const type = bookingTypeSelect ? bookingTypeSelect.value : 'single';
    const facility_id = document.getElementById('facilityId').value;
    const purpose = purposeInput ? purposeInput.value.trim() : '';
    const faculty_id = document.getElementById('facultyId') ? document.getElementById('facultyId').value : '';
    if(!facility_id) return Swal.fire('Error','Missing facility id.','error');
    if(!purpose) return Swal.fire('Hold up','Please enter the purpose.','warning');
    if(!faculty_id) return Swal.fire('Approval Needed','Please select a faculty for approval.','warning');
    let payload = { facility_id, purpose, faculty_id, type };
    if(type==='single'){
        payload.from_date = startDateHidden.value;
        payload.start_time = document.getElementById('start_time_hidden') ? document.getElementById('start_time_hidden').value : '';
        payload.end_time = document.getElementById('end_time_hidden') ? document.getElementById('end_time_hidden').value : '';
        if(!payload.from_date) return Swal.fire('Incomplete','Please select booking date.','warning');
        if(!payload.start_time || !payload.end_time) return Swal.fire('Incomplete','Please select start and end time.','warning');
    } else {
        payload.from_date = startDateHidden.value; payload.to = endDateHidden.value; payload.start_time = document.getElementById('start_time_hidden') ? document.getElementById('start_time_hidden').value : ''; payload.end_time = document.getElementById('end_time_hidden') ? document.getElementById('end_time_hidden').value : '';
        if(!payload.from_date || !payload.to) return Swal.fire('Incomplete','Select start and end dates.','warning');
    }
    const orig = saveBookingBtn.innerHTML; saveBookingBtn.disabled=true; saveBookingBtn.innerHTML = `<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full mr-2"></span>Processing...`;
  fetch('functions/save_facility.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}).then(r=>r.json()).then(data=>{ saveBookingBtn.disabled=false; saveBookingBtn.innerHTML=orig; if(data.success){ Swal.fire({icon:'success',title:data.message||'Booking saved!',timer:1400,showConfirmButton:false}); hideBookingModal(); setTimeout(()=>location.reload(),1200); } else { Swal.fire('Error',data.message||'Failed to save booking.','error'); } }).catch(err=>{ console.error(err); saveBookingBtn.disabled=false; saveBookingBtn.innerHTML=orig; Swal.fire('Error','Request failed. Please try again.','error'); });
});

</script>
</body>
</html>
