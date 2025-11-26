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
                                                                             onclick="(function(){ try{ openSlotPickerFacF(<?= (int)$row['id'] ?>, 'facility', <?= json_encode($row['name']) ?>); }catch(e){ try{ document.getElementById('facilityId').value=<?= (int)$row['id'] ?>; document.getElementById('facilityNameDisplay').textContent=<?= json_encode($row['name']) ?>; document.getElementById('bookingModal').classList.remove('hidden'); document.getElementById('bookingModal').classList.add('flex'); }catch(e2){} } })(); return false;"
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
        <strong>Faculty Booking Rules:</strong> Time: 7:30 AM–5:30 PM • Advance: Up to 14 days • Notice: 30 min for same-day • Duration: Max 7 days • Max: 8 hours per booking
      </p>
    </div>

    <!-- Purpose -->
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Purpose / Reason</label>
      <textarea id="purpose" name="purpose" rows="3" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Enter purpose..."></textarea>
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
  </div>
</div>

<!-- Slot picker removed — faculty facilities now use the walk-in booking modal flow -->

<!-- Time Range Picker Modal (copied/compatible with admin walk-in UI) -->
<div id="timeRangeModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4 sm:p-0">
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
                        <input type="text" id="startTimeInput" class="w-full border rounded-lg px-3 py-2 bg-gray-50 cursor-pointer" placeholder="1:00 AM" readonly onclick="openTimeDropdown('start')">
                        <div id="startTimeDropdown" class="absolute z-10 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow hidden max-h-56 overflow-y-auto"></div>
                    </div>
                </div>

                <div class="text-gray-500 font-semibold">to</div>

                <div class="flex-1">
                    <label class="block text-sm font-semibold text-gray-600 mb-1">To</label>
                    <div class="relative">
                        <input type="text" id="endTimeInput" class="w-full border rounded-lg px-3 py-2 bg-gray-50 cursor-pointer" placeholder="2:00 AM" readonly onclick="openTimeDropdown('end')">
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

// =====================
// Calendar & Booking Data
// =====================
let bookedDatesArray = []; // JSON from PHP
let activeFacilityId = null;
let currentMonth, currentYear;
let currentDateField = null; // which date field opened the calendar (start_date or end_date)
const today = new Date();
const startMonth = today.getMonth();
const startYear = today.getFullYear();
let maxDate = new Date(today);
maxDate.setDate(today.getDate() + 14); // faculty facilities: 14-day advance window (updated)

// Time picker state (used by time range picker)

// Define actual inputs present on this page
const startDateDisplay = document.getElementById('start_date_display');
const startDateHidden  = document.getElementById('start_date_hidden');
const endDateDisplay   = document.getElementById('end_date_display');
const endDateHidden    = document.getElementById('end_date_hidden');
const startTimeDisplay = document.getElementById('start_time_display');
const startTimeHidden  = document.getElementById('start_time_hidden');
const endTimeDisplay   = document.getElementById('end_time_display');
const endTimeHidden    = document.getElementById('end_time_hidden');

// Optional compatibility handles (not strictly used by this UI)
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
        // Load booked slots tables
        loadBookedSlots(facilityId);
        return bookedDatesArray;
    } catch(err){
        console.error("Error fetching booked dates:", err);
        bookedDatesArray = [];
        return [];
    }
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

        // Reset form and open modal
        bookingTypeSelect.value = 'single';
        timeGroup.classList.remove('hidden');

        // fetch booked dates for this facility so calendar shows availability colors
        try{
            activeFacilityId = facilityId;
            await fetchBookedDatesForFacility(facilityId);
        }catch(e){ console.warn('fetchBookedDatesForFacility failed', e); }

        // show modal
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
// Open calendar when clicking the visible start date field
if (startDateDisplay) {
    startDateDisplay.addEventListener('click', () => {
        currentDateField = 'start_date';
        currentMonth = today.getMonth();
        currentYear = today.getFullYear();
        renderCalendar();
        document.getElementById('calendarModal').classList.remove('hidden');
    });
}

// allow clicking end date field to open calendar as well
if (endDateDisplay) {
    endDateDisplay.addEventListener('click', () => {
        currentDateField = 'end_date';
        currentMonth = today.getMonth();
        currentYear = today.getFullYear();
        renderCalendar();
        document.getElementById('calendarModal').classList.remove('hidden');
    });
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
    // set only the field that triggered calendar (start_date or end_date)
    const startDisplay = document.getElementById('start_date_display');
    const startHidden = document.getElementById('start_date_hidden');
    const endDisplay = document.getElementById('end_date_display');
    const endHidden = document.getElementById('end_date_hidden');

    if(currentDateField === 'end_date'){
        if (endDisplay) endDisplay.value = dateStr;
        if (endHidden) endHidden.value = dateStr;
        if (bookingTypeSelect.value==='range' && returnDateInput) returnDateInput.value = dateStr;
        // ensure end date is not less than start date
        try{
            if(startHidden && startHidden.value && endHidden && endHidden.value && endHidden.value < startHidden.value){
                Swal.fire('Invalid dates','End date cannot be earlier than start date.','error');
                // don't set invalid end date
                if (endDisplay) endDisplay.value = '';
                if (endHidden) endHidden.value = '';
                closeCalendar();
                return;
            }
        }catch(e){}
    } else {
        // default to start_date
        if (startDisplay) startDisplay.value = dateStr;
        if (startHidden) startHidden.value = dateStr;
        if (fromDateInput) fromDateInput.value = dateStr;
        // when booking type is single, keep end date same; when range, do NOT auto-set end date
        if(bookingTypeSelect.value !== 'range'){
            if (endDisplay) endDisplay.value = dateStr;
            if (endHidden) endHidden.value = dateStr;
            if (returnDateInput) returnDateInput.value = dateStr;
        } else {
            // when switching to range, set min on return input
            if (returnDateInput) returnDateInput.setAttribute('min', dateStr);
        }
    }

    // legacy fields expected by other JS
    // if booking type is single, show time selector and restrict slots
    if(bookingTypeSelect.value==='single'){
        timeGroup.classList.remove('hidden');
        const startInput = document.getElementById('startTime');
        const endInput = document.getElementById('endTime');
        if(startInput) startInput.value = '';
        if(endInput) endInput.value = '';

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
        if(startInput) startInput.addEventListener('input', ()=>{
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
                if(endInput) endInput.value = '';
                return;
            }
            if(endInput){
                endInput.setAttribute('min', val);
                endInput.setAttribute('max', slot.end);
            }
        });
    }

    closeCalendar();
    // Refresh slot grid if slot picker is open for this facility
    if (document.getElementById('slotPickerModalFacF') && !document.getElementById('slotPickerModalFacF').classList.contains('hidden')) {
        renderSlotsFacF();
    }
}

function prevMonth(){ if(currentYear>startYear||(currentYear===startYear && currentMonth>startMonth)){ currentMonth--; if(currentMonth<0){currentMonth=11;currentYear--;} renderCalendar(); } }
function nextMonth(){ currentMonth++; if(currentMonth>11){currentMonth=0;currentYear++;} renderCalendar(); }
function closeCalendar(){ document.getElementById('calendarModal').classList.add('hidden'); }

// Compatibility: openCalendar used by inline onclicks in markup
function openCalendar(fieldName){
    // optional fieldName retained for compatibility with other pages
    try{ currentDateField = fieldName || 'start_date'; }catch(e){}
    try{ currentMonth = today.getMonth(); currentYear = today.getFullYear(); }catch(e){}
    try{ renderCalendar(); }catch(e){}
    // Load booked slots if facility is selected
    if (activeFacilityId) {
        loadBookedSlots(activeFacilityId);
    }
    try{ document.getElementById('calendarModal').classList.remove('hidden'); }catch(e){}
}

// -----------------------------
// Time Range Picker (facility page)
// -----------------------------
let selectedStartTime = null;
let selectedEndTime = null;
let currentTimeRangeType = null;

function openTimeRangePicker(type){
    currentTimeRangeType = type || 'start';
    populateTimeDropdowns();
    try{ document.getElementById('timeRangeModal').classList.remove('hidden'); }catch(e){}
}

function closeTimeRangePicker(){
    try{ document.getElementById('timeRangeModal').classList.add('hidden'); }catch(e){}
    try{ document.getElementById('startTimeDropdown').classList.add('hidden'); }catch(e){}
    try{ document.getElementById('endTimeDropdown').classList.add('hidden'); }catch(e){}
    currentTimeRangeType = null;
}

function populateTimeDropdowns(){
    const times = ['7:30 AM','8:00 AM','8:30 AM','9:00 AM','9:30 AM','10:00 AM','10:30 AM','11:00 AM','11:30 AM','12:00 PM','12:30 PM','1:00 PM','1:30 PM','2:00 PM','2:30 PM','3:00 PM','3:30 PM','4:00 PM','4:30 PM','5:00 PM','5:30 PM'];
    const startDropdown = document.getElementById('startTimeDropdown');
    const endDropdown = document.getElementById('endTimeDropdown');
    if(!startDropdown || !endDropdown) return;
    startDropdown.innerHTML = '';
    endDropdown.innerHTML = '';
    times.forEach(t=>{
        const s = document.createElement('div'); s.className='px-3 py-2 hover:bg-gray-100 cursor-pointer text-sm'; s.textContent=t; s.onclick=()=>selectTimeFromDropdown('start',t); startDropdown.appendChild(s);
        const e = document.createElement('div'); e.className='px-3 py-2 hover:bg-gray-100 cursor-pointer text-sm'; e.textContent=t; e.onclick=()=>selectTimeFromDropdown('end',t); endDropdown.appendChild(e);
    });
}

function openTimeDropdown(type){
    const dropdown = document.getElementById(type==='start' ? 'startTimeDropdown' : 'endTimeDropdown');
    const other = document.getElementById(type==='start' ? 'endTimeDropdown' : 'startTimeDropdown');
    if(!dropdown) return;
    try{ other.classList.add('hidden'); }catch(e){}
    dropdown.classList.toggle('hidden');
}

function selectTimeFromDropdown(type, time){
    if(type==='start'){
        selectedStartTime = time;
        try{ document.getElementById('startTimeInput').value = time; }catch(e){}
    } else {
        selectedEndTime = time;
        try{ document.getElementById('endTimeInput').value = time; }catch(e){}
    }
    try{ document.getElementById(type==='start' ? 'startTimeDropdown' : 'endTimeDropdown').classList.add('hidden'); }catch(e){}
}

function confirmTimeRange(){
    if(selectedStartTime && selectedEndTime){
        const s24 = convertTo24Hour(selectedStartTime);
        const e24 = convertTo24Hour(selectedEndTime);
        // write both display and hidden values; also set the confirmed hidden values used by payload
        try{ document.getElementById('start_time_display').value = selectedStartTime; }catch(e){}
        try{ document.getElementById('end_time_display').value = selectedEndTime; }catch(e){}
        try{ document.getElementById('start_time_hidden').value = s24; }catch(e){}
        try{ document.getElementById('end_time_hidden').value = e24; }catch(e){}
        try{ document.getElementById('confStartValFacF').value = s24; }catch(e){}
        try{ document.getElementById('confEndValFacF').value = e24; }catch(e){}
        closeTimeRangePicker();
        setTimeout(function(){ try{ /* optionally refresh availability if a function exists */ if(typeof fetchBookedDatesForFacility==='function'){ /* no-op here */ } }catch(e){} },80);
    } else {
        Swal.fire('Error','Please select both start and end times','error');
    }
}

function convertTo24Hour(time12h){
    if(!time12h) return '';
    const parts = time12h.split(' ');
    const hm = parts[0];
    const modifier = parts[1] || '';
    let [hh,mm] = hm.split(':');
    hh = parseInt(hh,10);
    if(modifier.toUpperCase()==='PM' && hh!==12) hh += 12;
    if(modifier.toUpperCase()==='AM' && hh===12) hh = 0;
    return `${String(hh).padStart(2,'0')}:${String(mm).padStart(2,'0')}`;
}

// =====================
// Booking Type Toggle
// =====================
bookingTypeSelect.addEventListener('change', function(){
    const startDateVal = startDateHidden.value || today.toISOString().split('T')[0];
    
    // Keep the End Date visible for both single and range modes.
    try{ dateReturnGroup.classList.remove('hidden'); }catch(e){}
    timeGroup.classList.remove('hidden');

    if(this.value==='single'){
        // For within-the-day, auto-copy start -> end and disable end date
        try{
            const s = startDateHidden.value || '';
            if(s){
                endDateHidden.value = s;
                endDateDisplay.value = startDateDisplay.value || s;
                endDateDisplay.disabled = true;
                endDateDisplay.classList.add("bg-gray-100", "cursor-not-allowed");
                endDateDisplay.placeholder = "Same as start date";
            }
        }catch(e){}
    } else if(this.value==='range'){
        // Enable end date for multi-day
        endDateDisplay.disabled = false;
        endDateDisplay.classList.remove("bg-gray-100", "cursor-not-allowed");
        endDateDisplay.placeholder = "Select end date";
        // ensure min for return date is at least start
        try{ returnDateInput.setAttribute('min', startDateVal); }catch(e){}
    }

    // Refresh booked dates / slots when booking type changes
    if (activeFacilityId) {
        fetchBookedDatesForFacility(activeFacilityId).then(() => renderCalendar());
    }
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
    
    // Check terms acceptance
    const acceptTermsCheckbox = document.getElementById('acceptTerms');
    if (!acceptTermsCheckbox || !acceptTermsCheckbox.checked) {
      return Swal.fire("Terms Required", "You must accept the borrowing terms and conditions before submitting.", "error");
    }

    let payload = { facility_id, type, purpose, accepted_terms: true };

    if(type==='single'){
        // prefer hidden admin-style fields when available
        payload.from_date = (document.getElementById('start_date_hidden') && document.getElementById('start_date_hidden').value) ? document.getElementById('start_date_hidden').value : fromDateInput.value;
    // Use safe accessors: some legacy hidden inputs (confStartValFacF/confEndValFacF) may not exist
    const confStartEl = document.getElementById("confStartValFacF");
    const confEndEl = document.getElementById("confEndValFacF");
    const startTimeHiddenEl = document.getElementById('start_time_hidden');
    const endTimeHiddenEl = document.getElementById('end_time_hidden');
    const startTimeLegacy = document.getElementById("startTime");
    const endTimeLegacy = document.getElementById("endTime");

    payload.start_time = (confStartEl && confStartEl.value) || (startTimeHiddenEl && startTimeHiddenEl.value) || (startTimeLegacy && startTimeLegacy.value) || '';
    payload.end_time = (confEndEl && confEndEl.value) || (endTimeHiddenEl && endTimeHiddenEl.value) || (endTimeLegacy && endTimeLegacy.value) || '';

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
        // prefer the hidden date fields used by this modal; fall back to any legacy inputs
        payload.from_date = (document.getElementById('start_date_hidden') && document.getElementById('start_date_hidden').value) ? document.getElementById('start_date_hidden').value : (fromDateInput ? fromDateInput.value : '');
        payload.to = (document.getElementById('end_date_hidden') && document.getElementById('end_date_hidden').value) ? document.getElementById('end_date_hidden').value : (returnDateInput ? returnDateInput.value : '');

        // include start/end times for multi-day bookings (start = first day, end = last day)
        payload.start_time = (document.getElementById('start_time_hidden') && document.getElementById('start_time_hidden').value) ? document.getElementById('start_time_hidden').value : '';
        payload.end_time = (document.getElementById('end_time_hidden') && document.getElementById('end_time_hidden').value) ? document.getElementById('end_time_hidden').value : '';

        if(!payload.from_date || !payload.to) return Swal.fire("Incomplete","Select start and end dates.","warning");

        if(payload.to<payload.from_date) return Swal.fire("Invalid dates","Return date cannot be earlier.","error");

        const fromDate = new Date(payload.from_date);
        const toDate = new Date(payload.to);
        const diffDays = (toDate-fromDate)/(1000*60*60*24)+1;
        if(diffDays>7) return Swal.fire("Limit Exceeded","Faculty can book up to 7 consecutive days.","error");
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

// Facilities now reuse the walk-in booking modal; openSlotPickerFacF opens that modal and pre-fills facility info.
// openSlotPickerFacF(itemId, type, name, startDateISO, endDateISO, startTime24, endTime24)
// startDateISO/endDateISO expected in YYYY-MM-DD, times in HH:MM (24-hour)
function openSlotPickerFacF(itemId, type, name, startDateISO=null, endDateISO=null, startTime24=null, endTime24=null){
    // set facility id and heading, then show the booking modal (walk-in style)
    const facilityIdEl = document.getElementById('facilityId');
    const bookingForEl = document.getElementById('bookingFor');
    const facilityNameDisplay = document.getElementById('facilityNameDisplay');
    if (facilityIdEl) facilityIdEl.value = itemId;
    if (bookingForEl) bookingForEl.textContent = name ? `for ${name}` : '';
    if (facilityNameDisplay) facilityNameDisplay.textContent = name ? name : '-';
    // default duration
    try { document.getElementById('bookingType').value = 'single'; } catch(e) {}
    // reset form fields
    try{ document.getElementById('start_date_display').value=''; }catch(e){}
    try{ document.getElementById('start_date_hidden').value=''; }catch(e){}
    try{ document.getElementById('end_date_display').value=''; }catch(e){}
    try{ document.getElementById('end_date_hidden').value=''; }catch(e){}
    try{ document.getElementById('start_time_display').value=''; }catch(e){}
    try{ document.getElementById('start_time_hidden').value=''; }catch(e){}
    try{ document.getElementById('end_time_display').value=''; }catch(e){}
    try{ document.getElementById('end_time_hidden').value=''; }catch(e){}
    // reset confirmed hidden vals
    try{ document.getElementById('confStartValFacF').value=''; }catch(e){}
    try{ document.getElementById('confEndValFacF').value=''; }catch(e){}

    // If caller provided walk-in date/time values, prefill them
    try{
        if (startDateISO) {
            const disp = document.getElementById('start_date_display');
            const hid = document.getElementById('start_date_hidden');
            if (hid) hid.value = startDateISO;
            if (disp) disp.value = startDateISO;
            if (fromDateInput) fromDateInput.value = startDateISO;
        }
        if (endDateISO) {
            const disp = document.getElementById('end_date_display');
            const hid = document.getElementById('end_date_hidden');
            if (hid) hid.value = endDateISO;
            if (disp) disp.value = endDateISO;
            if (returnDateInput) returnDateInput.value = endDateISO;
        }
        if (startTime24) {
            // convert to 12h display for human-friendly input (e.g., 13:30 -> 1:30 PM)
            const to12 = (t24)=>{
                const [hh,mm] = t24.split(':').map(Number);
                const suffix = hh>=12 ? 'PM' : 'AM';
                const h12 = ((hh+11)%12)+1;
                return `${h12}:${String(mm).padStart(2,'0')} ${suffix}`;
            };
            const disp = document.getElementById('start_time_display');
            const hid = document.getElementById('start_time_hidden');
            const conf = document.getElementById('confStartValFacF');
            if (hid) hid.value = startTime24;
            if (conf) conf.value = startTime24;
            if (disp) disp.value = to12(startTime24);
            selectedStartTime = disp ? disp.value : null;
        }
        if (endTime24) {
            const to12 = (t24)=>{
                const [hh,mm] = t24.split(':').map(Number);
                const suffix = hh>=12 ? 'PM' : 'AM';
                const h12 = ((hh+11)%12)+1;
                return `${h12}:${String(mm).padStart(2,'0')} ${suffix}`;
            };
            const disp = document.getElementById('end_time_display');
            const hid = document.getElementById('end_time_hidden');
            const conf = document.getElementById('confEndValFacF');
            if (hid) hid.value = endTime24;
            if (conf) conf.value = endTime24;
            if (disp) disp.value = to12(endTime24);
            selectedEndTime = disp ? disp.value : null;
        }
    }catch(e){ console.error('Prefill error', e); }
    if (typeof updateAvailabilityForEquipment === 'function') {
        // use availability fetcher to pre-populate availability if possible
        setTimeout(updateAvailabilityForEquipment, 150);
    }
    const bookingModal = document.getElementById('bookingModal');
    if (bookingModal) { 
      bookingModal.classList.remove('hidden'); 
      bookingModal.classList.add('flex'); 
      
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

</script>


</body>
</html>
