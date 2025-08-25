<?php
session_start();
require '../db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Fetch equipment and latest approved booking per equipment
$sql = "
SELECT 
    e.id,
    e.name,
    e.description,
    e.quantity,
    e.equipment_type,
    e.image,
    COALESCE(SUM(CASE WHEN b.status='Approved' THEN b.quantity ELSE 0 END), 0) AS booked_quantity,
    MAX(b.booking_date) AS booking_date,
    MAX(b.from_date) AS from_date,
    MAX(b.to_date) AS to_date
FROM equipment e
LEFT JOIN equipment_bookings b ON e.id = b.equipment_id
GROUP BY e.id, e.name, e.description, e.quantity, e.image
ORDER BY e.name ASC
";

// Execute query safely
$result = $conn->query($sql);

if (!$result) {
    // Do not expose raw SQL errors in production
    error_log("Query failed: " . $conn->error);
    die("An error occurred while fetching equipment.");
}

function getEquipment($conn, $search = null) {
    $sql = "
        SELECT 
            e.id,
            e.name,
            e.description,
            e.quantity,
            e.equipment_type,
            e.image,
            COALESCE(SUM(CASE WHEN b.status='Approved' THEN b.quantity ELSE 0 END), 0) AS booked_quantity,
            MAX(b.booking_date) AS booking_date,
            MAX(b.from_date) AS from_date,
            MAX(b.to_date) AS to_date
        FROM equipment e
        LEFT JOIN equipment_bookings b ON e.id = b.equipment_id
    ";

    // Add search filter if provided
    if (!empty($search)) {
        $sql .= " WHERE e.name LIKE ? OR e.description LIKE ? ";
    }

    $sql .= " GROUP BY e.id, e.name, e.description, e.quantity, e.image
              ORDER BY e.name ASC";

    $stmt = $conn->prepare($sql);
    if (!empty($search)) {
        $searchParam = "%" . $search . "%";
        $stmt->bind_param("ss", $searchParam, $searchParam);
    }

    $stmt->execute();
    return $stmt->get_result();
}

// Get search term from GET parameter
$searchTerm = $_GET['search'] ?? '';

// Fetch equipment using the function
$result = getEquipment($conn, $searchTerm);

if (!$result) {
    error_log("Query failed: " . $conn->error);
    die("An error occurred while fetching equipment.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Bookings | FEU Roosevelt Marikina</title>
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
    <!--<a href="#" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition">+ New Booking</a>-->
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
<?php while($row = $result->fetch_assoc()): 
    $available = max(0, (int)$row['quantity'] - (int)$row['booked_quantity']);
    $displayDate = !empty($row['booking_date']) 
        ? date("F j, Y", strtotime($row['booking_date'])) 
        : "No date set";

    // Badge color based on type
    switch(strtolower($row['equipment_type'])) {
        case 'advanced':
            $typeBg = 'bg-orange-100 text-orange-800';
            $typeIcon = '<i data-lucide="cpu" class="w-3 h-3 inline-block mr-1"></i>';
            break;
        case 'basic':
            $typeBg = 'bg-blue-100 text-blue-800';
            $typeIcon = '<i data-lucide="hard-drive" class="w-3 h-3 inline-block mr-1"></i>';
            break;
        case 'premium':
            $typeBg = 'bg-purple-100 text-purple-800';
            $typeIcon = '<i data-lucide="star" class="w-3 h-3 inline-block mr-1"></i>';
            break;
        default:
            $typeBg = 'bg-gray-100 text-gray-800';
            $typeIcon = '<i data-lucide="tool" class="w-3 h-3 inline-block mr-1"></i>';
    }

    // Availability color
    if ($available == 0) {
        $availBg = 'bg-red-100 text-red-800';
    } elseif ($available <= 2) {
        $availBg = 'bg-yellow-100 text-yellow-800';
    } else {
        $availBg = 'bg-green-100 text-green-800';
    }
?>
    <div class="bg-white rounded-2xl shadow-md hover:shadow-xl transform hover:-translate-y-1 transition flex flex-col overflow-hidden border border-gray-200">
        <!-- Image -->
        <div class="relative w-full h-56 sm:h-52 overflow-hidden rounded-t-2xl bg-gray-50 flex items-center justify-center">
            <img src="../admin/uploads/<?= htmlspecialchars($row['image']) ?>" 
                 alt="<?= htmlspecialchars($row['name']) ?>" 
                 class="max-h-full max-w-full object-contain p-4">

            <!-- Type Badge -->
            <span class="absolute top-3 left-3 inline-flex items-center <?= $typeBg ?> text-xs font-semibold px-2 py-1 rounded-full shadow">
                <?= $typeIcon ?> <?= ucfirst(htmlspecialchars($row['equipment_type'])) ?>
            </span>
        </div>

        <!-- Content -->
        <div class="p-4 flex-1 flex flex-col justify-between">
            <div>
                <h2 class="text-lg font-bold text-green-700 flex items-center gap-2">
                    <?= $typeIcon ?> <?= htmlspecialchars($row['name']) ?>
                </h2>
                <p class="text-gray-600 text-sm mt-1 line-clamp-3"><?= htmlspecialchars($row['description']) ?></p>
                <p class="text-sm text-gray-500 mt-2">Booking Date: <?= $displayDate ?></p>
            </div>
            <div class="flex justify-between items-center mt-4">
                <!-- Availability Badge -->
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

<script>
document.querySelectorAll(".bookNowBtn").forEach(btn => {
  btn.addEventListener("click", function(e) {
    e.preventDefault();

    const equipmentId = this.dataset.equipmentId;
    const equipmentName = this.dataset.equipmentName;

    // Show name in modal
    document.getElementById("bookingFor").textContent = equipmentName;
    document.getElementById("equipmentId").value = equipmentId;

    // Fetch booked dates
    fetch(`getBookedDates.php?equipment_id=${equipmentId}`)
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          const bookedDates = data.booked_dates; // array of YYYY-MM-DD
          console.log("Fully booked from_dates:", bookedDates);

          const fromInput = document.getElementById("bookingDate");
          fromInput.value = "";

          // validation on change
          fromInput.onchange = function() {
            if (bookedDates.includes(this.value)) {
              alert("❌ This date is already fully booked. Please choose another.");
              this.value = "";
            }
          };

          // optional: restrict to max 2 weeks ahead
          const today = new Date();
          const maxDate = new Date();
          maxDate.setDate(today.getDate() + 14);

          fromInput.min = today.toISOString().split("T")[0];
          fromInput.max = maxDate.toISOString().split("T")[0];
        }
      })
      .catch(err => console.error("Error:", err));

    // Show modal
    document.getElementById("bookingModal").classList.remove("hidden");
  });
});
</script>
            </div>
        </div>
    </div>
<?php endwhile; ?>
</div>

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

<!-- Borrow Date Picker -->
<div class="mb-4">
  <label class="block font-medium mb-1 text-gray-700">From Date</label>
  <input type="date" id="bookingDate" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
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

    <!-- Time of Return (for single-day) -->
    <div id="timeReturnGroup" class="hidden mb-4">
      <label class="block font-medium mb-1 text-gray-700">Time of Return</label>
      <input type="time" id="returnTime" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
    </div>

<!-- To Date (for multi-day) -->
<div id="dateReturnGroup" class="hidden mb-4">
  <label class="block font-medium mb-1 text-gray-700">To Date</label>
  <input type="date" id="returnDate" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
  <p class="text-xs text-gray-500 mt-1">Max 3 days after from date</p>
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
          require '../db_connect.php';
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
      <button id="saveBooking" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition">Submit</button>
    </div>

  </div>
</div>


  <!-- Calendar Modal (your existing one) -->
  <div id="calendarModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4 sm:p-0">
    <div id="calendarContainer" 
        class="bg-white rounded-2xl shadow-2xl w-full max-w-md sm:max-w-lg p-4 sm:p-6 relative cursor-grab transition-all duration-200 ease-in-out">
      <!-- Close Button -->
      <button onclick="closeCalendar()" 
        class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 transition-colors">
        <i data-lucide="x" class="w-6 h-6"></i>
      </button>

      <!-- Month Navigation -->
      <div class="flex items-center justify-center gap-3 mb-4">
        <button id="prevMonthBtn" onclick="prevMonth()" 
          class="p-2 sm:p-3 bg-gray-100 rounded-full hover:bg-gray-200 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
          disabled>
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

</main>

<script>
  // Initialize Lucide icons
  lucide.createIcons();

  // Fetch booked dates for selected equipment
function loadBookedDates(equipmentId) {
  fetch(`functions/getBookedDates.php?equipment_id=${equipmentId}`)
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        const bookedDates = data.booked_dates || [];
        disableBookedDates(bookedDates);
      }
    })
    .catch(err => console.error("Error loading booked dates:", err));
}

// Disable booked dates in <input type="date">
function disableBookedDates(bookedDates) {
  bookingDateInput.addEventListener("input", () => {
    const selected = bookingDateInput.value;
    if (bookedDates.includes(selected)) {
      Swal.fire("Unavailable", "This date is already fully booked.", "warning");
      bookingDateInput.value = ""; // reset
    }
  });
}

</script>

<script>
// ====== Calendar Logic (unchanged except names kept unique) ======
let currentFacility = '';
let bookedDatesArray = [];
let currentMonth, currentYear;
let today = new Date();
const startMonth = today.getMonth();
const startYear = today.getFullYear();

function viewAvailability(facilityName, bookedDatesStr) {
  const calModal = document.getElementById('calendarModal');
  currentFacility = facilityName;
  bookedDatesArray = bookedDatesStr ? bookedDatesStr.split(',') : [];

  currentMonth = today.getMonth();
  currentYear = today.getFullYear();

  renderCalendar();
  calModal.classList.remove('hidden');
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

  // Render days
  for (let day = 1; day <= daysInMonth; day++) {
      const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
      const isBooked = bookedDatesArray.includes(dateStr);

      const dayDiv = document.createElement('div');
      dayDiv.textContent = day;
      dayDiv.className = `py-2 rounded-lg text-center cursor-default text-sm ${
          isBooked ? 'bg-red-500 text-white' : 'bg-green-100 text-green-700'
      }`;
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

// Draggable calendar
const calendarContainerEl = document.getElementById('calendarContainer');
let isDragging = false;
let offsetX, offsetY;

calendarContainerEl.addEventListener('mousedown', function(e) {
  isDragging = true;
  offsetX = e.clientX - calendarContainerEl.offsetLeft;
  offsetY = e.clientY - calendarContainerEl.offsetTop;
  calendarContainerEl.style.cursor = 'grabbing';
});

document.addEventListener('mousemove', function(e) {
  if (isDragging) {
      calendarContainerEl.style.left = `${e.clientX - offsetX}px`;
      calendarContainerEl.style.top = `${e.clientY - offsetY}px`;
      calendarContainerEl.style.position = 'absolute';
  }
});

document.addEventListener('mouseup', function() {
  isDragging = false;
  calendarContainerEl.style.cursor = 'grab';
});

// ====== Booking Modal Logic (clean + no redeclarations) ======
const bookingModalEl = document.getElementById("bookingModal");
const bookingForEl = document.getElementById("bookingFor");
const equipmentIdInput = document.getElementById("equipmentId");
const equipmentTypeInput = document.getElementById("equipmentType"); // hidden input for type
const bookingDateInput = document.getElementById("bookingDate");
const bookingTypeSelect = document.getElementById("bookingType");
const timeReturnGroup = document.getElementById("timeReturnGroup");
const dateReturnGroup = document.getElementById("dateReturnGroup");
const returnTimeInput = document.getElementById("returnTime");
const returnDateInput = document.getElementById("returnDate");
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

    equipmentIdInput.value = eqId;
    equipmentTypeInput.value = eqType;
    bookingForEl.textContent = eqName ? `for ${eqName}` : "";
    availableQuantityInput.value = available;
    quantityInput.value = 1;
    quantityInfoEl.textContent = `Available: ${available}`;

    // reset fields
    bookingDateInput.value = "";
    returnTimeInput.value = "";
    returnDateInput.value = "";
    bookingTypeSelect.value = "";
    purposeInput.value = "";
    facultyIdSelect.value = "";
    timeReturnGroup.classList.add("hidden");
    dateReturnGroup.classList.add("hidden");

    // toggle faculty requirement
    if (eqType.toLowerCase() === "advanced") {
      facultyApprovalGroup.classList.remove("hidden");
    } else {
      facultyApprovalGroup.classList.add("hidden");
    }

    bookingModalEl.classList.remove("hidden");
    bookingModalEl.classList.add("flex");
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
});

// Save booking
saveBookingBtn.addEventListener("click", () => {
  const type = bookingTypeSelect.value;
  const equipment_id = equipmentIdInput.value;
  const equipment_type = equipmentTypeInput.value.toLowerCase();
  const purpose = purposeInput.value.trim();
  const quantity = parseInt(quantityInput.value);
  const available = parseInt(availableQuantityInput.value);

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

  // Require faculty only if advanced
  if (equipment_type === "advanced") {
    const faculty_id = facultyIdSelect.value;
    if (!faculty_id) {
      Swal.fire("Approval Needed", "Please select a faculty for approval.", "warning");
      return;
    }
    payload.faculty_id = faculty_id; // only include if advanced
  }

  if (type === "single") {
    payload.from = bookingDateInput.value;   // ✅ fixed: must send "from"
    payload.time = returnTimeInput.value;
    if (!payload.from || !payload.time) {
      Swal.fire("Incomplete", "Please select booking date and return time.", "warning");
      return;
    }
  } else if (type === "range") {
    payload.from = bookingDateInput.value;
    payload.to = returnDateInput.value;
    if (!payload.from || !payload.to) {
      Swal.fire("Incomplete", "Please select both start and end dates.", "warning");
      return;
    }
    if (payload.to < payload.from) {
      Swal.fire("Invalid dates", "Return date cannot be earlier than booking date.", "error");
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

</body>
</html>
