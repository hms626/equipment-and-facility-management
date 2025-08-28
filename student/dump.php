//STUDENT ORIGINAL DUMP FILE

<?php
session_start();
require '../db_connect.php';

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
            COALESCE(COUNT(b.id), 0) AS booked_count,
            MAX(b.booking_date) AS latest_booking_date
        FROM facilities f
        LEFT JOIN facility_bookings b ON f.id = b.facility_id AND b.status='Approved'
    ";

    // Add search filter
    if (!empty($search)) {
        $sql .= " WHERE f.name LIKE ? OR f.description LIKE ? ";
    }

    $sql .= " GROUP BY f.id, f.name, f.description, f.capacity, f.image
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
        </div>

        <div class="p-4 flex-1 flex flex-col justify-between">
            <div>
                <h2 class="text-lg font-bold text-green-700 flex items-center gap-1">
                    <?= $typeIcon ?> <?= htmlspecialchars($row['name']) ?>
                </h2>
                <p class="text-gray-600 text-sm mt-1 line-clamp-3"><?= htmlspecialchars($row['description']) ?></p>
                <p class="text-sm text-gray-500 mt-2">Latest Booking: <?= $displayDate ?></p>
            </div>
            <div class="flex justify-between items-center mt-4">
                <span class="text-sm font-semibold px-2 py-1 rounded-full shadow <?= $availBg ?>">
                    Capacity: <?= $available ?> pax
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

<script>
lucide.createIcons();
</script>

<!-- Booking Modal -->
<div id="bookingModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4 sm:p-0">
  <!-- Outer wrapper to center -->
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md sm:max-w-lg relative transition-all duration-200 ease-in-out select-none max-h-[90vh] flex flex-col">
    
    <!-- Scrollable Content -->
    <div class="overflow-y-auto p-4 sm:p-6">
      <!-- Drag Handle -->
      <div id="dragHandle" class="absolute top-0 left-0 w-full h-8 cursor-move"></div>

      <!-- Close Button -->
      <button id="closeModalBtn" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 transition-colors">
        <i data-lucide="x" class="w-6 h-6"></i>
      </button>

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
        <option value="single">Within the Day (max 4 hours)</option>
        <option value="range">Multiple Days</option>
      </select>

      <!-- Show only if bookingType = single -->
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

      <label class="block font-medium mb-1">Select Faculty for Approval</label>
      <select id="facultyId" class="w-full border px-3 py-2 rounded-lg mb-4">
        <option value="">-- Select Faculty --</option>
        <?php
          $facultyRes = $conn->query("SELECT id, fname, lname FROM users WHERE role='faculty'");
          while($f = $facultyRes->fetch_assoc()):
        ?>
          <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['fname']." ".$f['lname']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>

    <!-- Sticky Footer -->
    <div class="flex justify-end gap-3 p-4 border-t bg-white rounded-b-2xl">
      <button id="closeModal" class="px-4 py-2 bg-gray-300 rounded-lg">Cancel</button>
      <button id="saveBooking" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">Submit</button>
    </div>
  </div>
</div>

    <!-- Calendar inside modal -->
    <div id="calendarModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4 sm:p-0">
      <div id="calendarContainer" 
           class="bg-white rounded-2xl shadow-2xl w-full max-w-md sm:max-w-lg p-4 sm:p-6 relative transition-all duration-200 ease-in-out select-none">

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

<script>
lucide.createIcons();

let bookedDatesArray = [];
let currentMonth, currentYear;
let today = new Date();
const startMonth = today.getMonth();
const startYear = today.getFullYear();
let maxDate = new Date(today); 
maxDate.setDate(today.getDate() + 14);

// Open booking modal
document.querySelectorAll('.bookNowBtn').forEach(btn => {
  btn.addEventListener('click', async function(e){
    e.preventDefault();
    const facilityId = this.dataset.facilityId;
    const facilityName = this.dataset.facilityName;

    document.getElementById('bookingFor').textContent = facilityName;
    document.getElementById('facilityId').value = facilityId;

    document.getElementById('fromDate').value = '';
    document.getElementById('toDate').value = '';
    document.getElementById('dateReturnGroup').classList.add('hidden');
    document.getElementById('bookingType').value = '';

    // Fetch booked dates for this facility
    try {
      const res = await fetch(`get_facility_booked_dates.php?id=${facilityId}`);
      const bookedDates = await res.json();
      bookedDatesArray = bookedDates;
    } catch(err) {
      console.error("Error fetching booked dates:", err);
      bookedDatesArray = [];
    }

    document.getElementById('bookingModal').classList.remove('hidden');
  });
});

// Open calendar when input clicked
const fromDateInput = document.getElementById('fromDate');
fromDateInput.addEventListener('click', () => {
  currentMonth = today.getMonth();
  currentYear = today.getFullYear();
  renderCalendar();
  document.getElementById('calendarModal').classList.remove('hidden');
});

// Close modals
document.getElementById('closeModal').addEventListener('click', () => document.getElementById('bookingModal').classList.add('hidden'));
function closeCalendar(){ document.getElementById('calendarModal').classList.add('hidden'); }

// Toggle return date
const bookingTypeSelect = document.getElementById('bookingType');
const dateReturnGroup = document.getElementById('dateReturnGroup');
const returnDateInput = document.getElementById('toDate');
bookingTypeSelect.addEventListener('change', function(){
  if(this.value==='range'){
    dateReturnGroup.classList.remove('hidden');
  } else {
    dateReturnGroup.classList.add('hidden'); 
    returnDateInput.value='';
  }
});

// ===== Calendar Rendering =====
function renderCalendar(){
  const title = document.getElementById('calendarTitle');
  const grid = document.getElementById('calendarGrid');
  grid.innerHTML = '';
  title.textContent = `${new Date(currentYear,currentMonth).toLocaleString('default',{month:'long'})} ${currentYear}`;
  document.getElementById('prevMonthBtn').disabled = (currentYear<startYear||(currentYear===startYear && currentMonth<=startMonth));
  const firstDay = new Date(currentYear,currentMonth,1).getDay();
  const daysInMonth = new Date(currentYear,currentMonth+1,0).getDate();
  for(let i=0;i<firstDay;i++) grid.appendChild(document.createElement('div'));
  for(let day=1;day<=daysInMonth;day++){
    const dateStr=`${currentYear}-${String(currentMonth+1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
    const thisDate=new Date(currentYear,currentMonth,day);
    const dayDiv=document.createElement('div'); dayDiv.textContent=day;
    const isBooked=bookedDatesArray.includes(dateStr);
    const isPast=thisDate<new Date(today.getFullYear(),today.getMonth(),today.getDate());
    const isBeyondLimit=thisDate>maxDate;
    if(isPast||isBeyondLimit){ 
      dayDiv.className="py-2 rounded-lg text-center text-gray-300 cursor-not-allowed"; 
    }
    else if(isBooked){ 
      dayDiv.className="py-2 rounded-lg text-center bg-red-500 text-white cursor-not-allowed"; 
    }
    else { 
      dayDiv.className="py-2 rounded-lg text-center bg-green-100 text-green-700 hover:bg-green-200 cursor-pointer";
      dayDiv.addEventListener('click',()=>{
        fromDateInput.value=dateStr; 
        if(bookingTypeSelect.value==='range') returnDateInput.setAttribute('min', dateStr);
        closeCalendar();
      }); 
    }
    if(day===today.getDate() && currentMonth===today.getMonth() && currentYear===today.getFullYear()){ 
      dayDiv.classList.add("ring-2","ring-yellow-400","font-bold"); 
    }
    grid.appendChild(dayDiv);
  }
}

function prevMonth(){ 
  if(currentYear>startYear||(currentYear===startYear && currentMonth>startMonth)){ 
    currentMonth--; 
    if(currentMonth<0){currentMonth=11;currentYear--;} 
    renderCalendar(); 
  }
}
function nextMonth(){ 
  currentMonth++; 
  if(currentMonth>11){currentMonth=0;currentYear++;} 
  renderCalendar(); 
}

// ===== Draggable =====
const calendarContainer=document.getElementById("calendarContainer");
const dragHandle=document.getElementById("dragHandle");
let isDragging=false,offsetX,offsetY;
dragHandle.addEventListener("mousedown",startDrag);
dragHandle.addEventListener("touchstart",startDrag);
function startDrag(e){
  isDragging=true;
  const rect=calendarContainer.getBoundingClientRect();
  offsetX=(e.touches?e.touches[0].clientX:e.clientX)-rect.left;
  offsetY=(e.touches?e.touches[0].clientY:e.clientY)-rect.top;
  document.addEventListener("mousemove",drag);
  document.addEventListener("mouseup",stopDrag);
  document.addEventListener("touchmove",drag);
  document.addEventListener("touchend",stopDrag);
}
function drag(e){
  if(!isDragging) return;
  e.preventDefault();
  const x=(e.touches?e.touches[0].clientX:e.clientX)-offsetX;
  const y=(e.touches?e.touches[0].clientY:e.clientY)-offsetY;
  calendarContainer.style.position="absolute";
  calendarContainer.style.left=`${x}px`;
  calendarContainer.style.top=`${y}px`;
}
function stopDrag(){
  isDragging=false;
  document.removeEventListener("mousemove",drag);
  document.removeEventListener("mouseup",stopDrag);
  document.removeEventListener("touchmove",drag);
  document.removeEventListener("touchend",stopDrag);
}

// ====== Booking Modal Logic ======
const bookingModalEl = document.getElementById("bookingModal");
const bookingForEl = document.getElementById("bookingFor");
const facilityIdInput = document.getElementById("facilityId");
const saveBookingBtn = document.getElementById("saveBooking");

const todayISO = new Date().toISOString().split('T')[0];
fromDateInput.setAttribute('min', todayISO);
returnDateInput.setAttribute('min', todayISO);

document.querySelectorAll(".bookNowBtn").forEach(btn => {
  btn.addEventListener("click", e => {
    e.preventDefault();
    facilityIdInput.value = btn.getAttribute("data-facility-id");
    bookingForEl.textContent = `for ${btn.getAttribute("data-facility-name")}`;
    fromDateInput.value = "";
    returnDateInput.value = "";
    bookingTypeSelect.value = "";
    document.getElementById("purpose").value = "";
    document.getElementById("facultyId").value = "";
    dateReturnGroup.classList.add("hidden");
    bookingModalEl.classList.remove("hidden");
    bookingModalEl.classList.add("flex");
  });
});

document.getElementById("closeModal").addEventListener("click", () => {
  bookingModalEl.classList.add("hidden");
  bookingModalEl.classList.remove("flex");
});

bookingTypeSelect.addEventListener("change", function() {
  // toggle date return group
  dateReturnGroup.classList.toggle("hidden", this.value !== "range");
  // toggle time group
  document.getElementById("timeGroup").classList.toggle("hidden", this.value !== "single");
  returnDateInput.setAttribute('min', fromDateInput.value || todayISO);
});

saveBookingBtn.addEventListener("click", () => {
  const type = bookingTypeSelect.value;
  const facility_id = facilityIdInput.value;
  const purpose = document.getElementById("purpose").value.trim();
  const faculty_id = document.getElementById("facultyId").value;

  if (!facility_id) return Swal.fire("Error", "Missing facility id.", "error");
  if (!type) return Swal.fire("Hold up", "Please select a booking type.", "warning");
  if (!purpose) return Swal.fire("Hold up", "Please enter the purpose.", "warning");
  if (!faculty_id) return Swal.fire("Hold up", "Please select a faculty for approval.", "warning");

  let payload = { facility_id, type, purpose, faculty_id };

  if (type === "single") {
    payload.from_date = fromDateInput.value;
    const startTime = document.getElementById("startTime").value;
    const endTime = document.getElementById("endTime").value;

    if (!payload.from_date) return Swal.fire("Incomplete", "Please select booking date.", "warning");
    if (!startTime || !endTime) return Swal.fire("Incomplete", "Please select start and end times.", "warning");

    // convert times to minutes for comparison
    const [sh, sm] = startTime.split(":").map(Number);
    const [eh, em] = endTime.split(":").map(Number);
    const startMinutes = sh * 60 + sm;
    const endMinutes = eh * 60 + em;

    if (endMinutes <= startMinutes) {
      return Swal.fire("Invalid Time", "End time must be after start time.", "error");
    }

    const diff = endMinutes - startMinutes;
    if (diff > 240) { // 4 hours = 240 minutes
      return Swal.fire("Limit Exceeded", "Students can only book up to 4 hours.", "warning");
    }

    payload.start_time = startTime;
    payload.end_time = endTime;

  } else if (type === "range") {
    payload.from_date = fromDateInput.value;
    payload.to_date = returnDateInput.value;

    if (!payload.from_date || !payload.to_date) return Swal.fire("Incomplete", "Select start and end dates.", "warning");
    if (payload.to_date < payload.from_date) return Swal.fire("Invalid dates", "Return date cannot be earlier.", "error");
  }

  fetch("functions/save_facility.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload)
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      Swal.fire({ icon: "success", title: "Booking saved!", timer: 1400, showConfirmButton: false });
      bookingModalEl.classList.add("hidden");
      bookingModalEl.classList.remove("flex");
      setTimeout(() => location.reload(), 1500);
    } else {
      Swal.fire("Error", data.message || "Failed to save booking.", "error");
    }
  })
  .catch(err => {
    console.error(err);
    Swal.fire("Error", "Request failed. Please try again.", "error");
  });
});

</script>


</body>
</html>
