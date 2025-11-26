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
    // Availability: quantity - damaged - lost - booked(Approved+Pending, active only) - walk-ins (active only) - event allocations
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
                WHERE b.equipment_id=e.id 
                  AND b.status = 'Approved'
                  AND COALESCE(NULLIF(b.to_date, '0000-00-00'), b.from_date) >= CURDATE()
            ) AS booked_qty,
            (
                SELECT COALESCE(SUM(COALESCE(w.quantity,1)),0)
                FROM walkin_bookings w
                WHERE w.item_id = e.id 
                  AND w.booking_type = 'equipment'
                  AND (w.status = 'Walk-in' OR (w.status IN ('Borrowed') AND w.equipment_status = 'Borrowed'))
                  AND COALESCE(NULLIF(w.to_date, '0000-00-00'), w.from_date) >= CURDATE()
                  AND COALESCE(w.quantity,1) > 0
            ) AS walkin_qty,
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
        $walkin  = intval($row['walkin_qty'] ?? 0);
        $event   = intval($row['event_qty'] ?? 0);
        $row['available'] = max(0, intval($row['quantity']) - $damaged - $lost - $booked - $walkin - $event);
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
    <p class="text-center text-gray-600 mb-3 font-medium">Fill out the booking form</p>

    <h2 class="text-xl font-bold mb-4 text-gray-800">
      New Booking <span id="bookingFor" class="text-green-700"></span>
    </h2>

    <!-- Hidden: equipment id -->
    <input type="hidden" id="equipmentId">
    <input type="hidden" id="equipmentType"> <!-- store equipment type here -->
    <input type="hidden" id="availableQuantity">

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
          <input type="text" id="end_date_display" readonly onclick="openCalendar('end_date')" class="w-full border border-gray-300 px-3 py-2 rounded-lg text-gray-400 bg-gray-100 cursor-not-allowed" placeholder="Same as start date" disabled>
          <input type="hidden" id="end_date_hidden" name="end_date">
        </div>
      </div>
    </div>
  <!-- legacy hidden date fields kept for compatibility -->
  <input type="date" id="bookingDate" style="display:none" name="bookingDate">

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
        <strong>Student Booking Rules:</strong> Time: 7:30 AM–5:30 PM • Advance: Up to 3 days • Notice: 1 hour for same-day • Duration: Max 3 days • Max: 10 hours per booking
      </p>
    </div>

    <!-- Quantity -->
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Quantity</label>
      <input type="number" id="quantity" name="quantity" min="1" value="1" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
      <input type="hidden" id="availableQuantity">
      <div id="availability_text" class="text-xs text-gray-500 mt-1">Available: -</div>
    </div>



    <!-- Purpose -->
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Purpose / Academic Justification</label>
      <textarea id="purpose" name="purpose" rows="3" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Explain your purpose for borrowing"></textarea>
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

<!-- Slot picker and confirm reservation modals removed as per requirement -->

<!-- Time Range Picker Modal (for student equipment) -->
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
let bookedDatesArray = []; // Will hold [{date, status}, ...]

let currentMonth, currentYear;
let today = new Date();
const startMonth = today.getMonth();
const startYear = today.getFullYear();

let maxDate = new Date(today);
maxDate.setDate(today.getDate() + 3); // Students can book equipment up to 3 days in advance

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

function openCalendar(field) {
  // Store which field is being edited
  currentDateField = field || 'start_date';
  
  // Prevent opening end date when booking type is Within the Day
  if (field === 'end_date') {
    try { 
      if (bookingTypeSelect && bookingTypeSelect.value === 'single') return; 
    } catch(e) {}
  }
  
  currentMonth = today.getMonth();
  currentYear = today.getFullYear();
  renderCalendar();
  document.getElementById('calendarModal').classList.remove('hidden');
}

// Track which date field is being edited
let currentDateField = 'start_date';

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
        const dateParts = dateStr.split('-');
        const formattedDate = `${dateParts[2]}/${dateParts[1]}/${dateParts[0]}`;
        
        if (currentDateField === 'end_date') {
          endDateHidden.value = dateStr;
          endDateDisplay.value = formattedDate;
        } else {
          startDateHidden.value = dateStr;
          startDateDisplay.value = formattedDate;
          
          // If booking type is single (within the day), sync end date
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
// bookingDateInput removed - now using startDateHidden/endDateHidden
const bookingTypeSelect = document.getElementById("bookingType");
const timeGroup = document.getElementById("timeGroup");
const startDateDisplay = document.getElementById("start_date_display");
const startDateHidden = document.getElementById("start_date_hidden");
const endDateDisplay = document.getElementById("end_date_display");
const endDateHidden = document.getElementById("end_date_hidden");
const startTimeDisplay = document.getElementById("start_time_display");
const startTimeHidden = document.getElementById("start_time_hidden");
const endTimeDisplay = document.getElementById("end_time_display");
const endTimeHidden = document.getElementById("end_time_hidden");
const availabilityText = document.getElementById("availability_text");
const closeModalBtn = document.getElementById("closeModal");
const saveBookingBtn = document.getElementById("saveBooking");
const purposeInput = document.getElementById("purpose"); 
const quantityInput = document.getElementById("quantity"); 
const availableQuantityInput = document.getElementById("availableQuantity"); 

// Faculty approval elements
const facultyApprovalGroup = document.getElementById("facultyApprovalGroup");
const facultyIdSelect = document.getElementById("facultyId");

// Optional UX: restrict past dates
const todayISO = new Date().toISOString().split('T')[0];

// Open modal for the clicked equipment (delegated to all buttons)
document.querySelectorAll(".bookNowBtn").forEach(btn => {
  btn.addEventListener("click", (e) => {
    e.preventDefault();
    const eqId = btn.getAttribute("data-equipment-id");
    const eqName = btn.getAttribute("data-equipment-name") || "";
    const eqType = btn.getAttribute("data-equipment-type") || ""; // <-- must exist in button dataset
    const available = parseInt(btn.getAttribute("data-available")) || 0;

    // Prepare form values; open booking form directly
    equipmentIdInput.value = eqId;
    equipmentTypeInput.value = eqType;
    bookingForEl.textContent = eqName ? `for ${eqName}` : "";
    availableQuantityInput.value = available;
    quantityInput.value = 1;
    availabilityText.textContent = `Available: ${available}`;

    // Reset form
    startDateDisplay.value = "";
    startDateHidden.value = "";
    endDateDisplay.value = "";
    endDateHidden.value = "";
    startTimeDisplay.value = "";
    startTimeHidden.value = "";
    endTimeDisplay.value = "";
    endTimeHidden.value = "";
    bookingTypeSelect.value = "";
    purposeInput.value = "";
    facultyIdSelect.value = "";
    timeGroup.classList.add("hidden");

    if (eqType.toLowerCase() === "advanced") { facultyApprovalGroup.classList.remove("hidden"); } else { facultyApprovalGroup.classList.add("hidden"); }

    // Default to Within the Day and show time pickers
    bookingTypeSelect.value = 'single';
    endDateHidden.value = startDateHidden.value || '';
    endDateDisplay.value = startDateDisplay.value || '';
    timeGroup.classList.remove("hidden");

    // Open booking modal
    bookingModalEl.classList.remove('hidden');
    bookingModalEl.classList.add('flex');
    
    // Check if user has already accepted terms
    fetch('functions/check_terms_acceptance.php')
      .then(res => res.json())
      .then(data => {
        const acceptTermsCheckbox = document.getElementById('acceptTerms');
        const termsRemembered = document.getElementById('termsRemembered');
        if (data.accepted) {
          acceptTermsCheckbox.checked = true;
          termsRemembered.classList.remove('hidden');
        } else {
          acceptTermsCheckbox.checked = false;
          termsRemembered.classList.add('hidden');
        }
      });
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

  // Check terms acceptance
  const acceptTermsCheckbox = document.getElementById('acceptTerms');
  if (!acceptTermsCheckbox.checked) {
    Swal.fire("Terms Required", "You must accept the borrowing terms and conditions before submitting.", "error");
    return;
  }

  // Build payload
  let payload = { equipment_id, type, purpose, quantity, accepted_terms: true };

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
    payload.from = startDateHidden.value;
    payload.start_time = startTimeHidden.value;
    payload.end_time = endTimeHidden.value;
    if (!payload.from || !payload.start_time || !payload.end_time) {
      Swal.fire("Incomplete", "Please select date, start time, and end time.", "warning");
      return;
    }
    const s = toMinutes(payload.start_time);
    const e = toMinutes(payload.end_time);
    if (s === null || e === null || e <= s) {
      Swal.fire("Invalid time", "End time must be after start time.", "error");
      return;
    }
    if (!withinWindow(s) || !withinWindow(e)) {
      Swal.fire("Time not allowed", "Bookings allowed only from 7:30 AM to 5:30 PM.", "error");
      return;
    }
    
    // Check max booking duration (10 hours for students)
    const durationHours = (e - s) / 60;
    if (durationHours > 10) {
      Swal.fire("Invalid duration", "Booking cannot exceed 10 hours per day.", "error");
      return;
    }

    // Overlap and lead-time checks are enforced on the server.
  } else if (type === "range") {
    payload.from = startDateHidden.value;
    payload.to = endDateHidden.value;
    payload.start_time = startTimeHidden.value;
    payload.end_time = endTimeHidden.value;
    if (!payload.from || !payload.to) {
      Swal.fire("Incomplete", "Please select both start and end dates.", "warning");
      return;
    }
    if (payload.to < payload.from) {
      Swal.fire("Invalid dates", "End date cannot be earlier than start date.", "error");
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
        startDateDisplay.value = "";
        startDateHidden.value = "";
        endDateDisplay.value = "";
        endDateHidden.value = "";
        startTimeDisplay.value = "";
        startTimeHidden.value = "";
        endTimeDisplay.value = "";
        endTimeHidden.value = "";
        bookingTypeSelect.value = "";
        purposeInput.value = "";
        quantityInput.value = 1;
        facultyIdSelect.value = "";
        timeGroup.classList.add("hidden");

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

// Slot picker logic removed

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
