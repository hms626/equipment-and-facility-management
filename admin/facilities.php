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

// Fetch all facilities with their approved bookings
$sql = "
SELECT 
    f.id, 
    f.name, 
    f.description, 
    f.capacity, 
    f.floor,
    f.type AS facility_type,
    f.image,
    COALESCE(GROUP_CONCAT(DATE_FORMAT(b.booking_date, '%Y-%m-%d') SEPARATOR ','), '') AS booked_dates
FROM facilities f
LEFT JOIN facility_bookings b 
    ON f.id = b.facility_id AND b.status = 'Approved'
GROUP BY f.id, f.name, f.description, f.capacity, f.image
ORDER BY f.name ASC
";

$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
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

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; }
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen">
    <!-- Header Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-green-700">Facility Management</h1>
                <p class="text-gray-600 text-sm mt-1">Manage facilities, rooms, and space availability</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Refresh
                </button>
                <button onclick="openModal()" class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition flex items-center gap-2">
                    <i data-lucide="plus" class="w-5 h-5"></i> Add Facility
                </button>
            </div>
        </div>
    </div>

<!-- Search Bar -->
<div class="p-5">
  <div class="flex flex-col sm:flex-row gap-3">
    <input type="text" id="searchInput" placeholder="Search facilities..." 
      class="flex-1 px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500 focus:outline-none">
  </div>
</div>

<!-- Full Page Layout -->
<div class="h-screen flex flex-col">

<!-- Main Scrollable Content -->
<main class="flex-1 overflow-y-auto bg-gray-100">
  <div id="facilitiesContainer" class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php while($row = $result->fetch_assoc()): 
        // Set badge color by facility type
        $typeClass = ($row['facility_type'] === 'Advanced') 
            ? 'bg-purple-600 text-white' 
            : 'bg-blue-600 text-white';
    ?>
    <div class="bg-white rounded-3xl shadow-lg hover:shadow-2xl transform hover:-translate-y-1 transition-all duration-300 flex flex-col overflow-hidden border border-gray-200">
      
      <!-- Image -->
      <div class="relative h-56">
        <img src="uploads/<?= htmlspecialchars($row['image']) ?>" 
             alt="<?= htmlspecialchars($row['name']) ?>" 
             class="w-full h-full object-cover rounded-t-3xl">
        <div class="absolute top-3 left-3 bg-white bg-opacity-80 text-gray-800 text-xs font-semibold px-2 py-1 rounded-full shadow">
          Floor: <?= htmlspecialchars($row['floor']) ?>
        </div>
        <div class="absolute top-3 right-3 <?= $typeClass ?> text-xs font-semibold px-2 py-1 rounded-full shadow">
          <?= ucfirst(htmlspecialchars($row['facility_type'])) ?>
        </div>
        <div class="absolute bottom-3 right-3 bg-green-600 text-white text-xs font-semibold px-3 py-1 rounded-full shadow">
          Capacity: <?= $row['capacity'] ?>
        </div>
      </div>

      <!-- Content -->
      <div class="p-5 flex-1 flex flex-col">
        <h2 class="text-xl font-bold text-gray-800 mb-2 truncate"><?= htmlspecialchars($row['name']) ?></h2>
        <p class="text-gray-600 text-sm mb-3 line-clamp-4"><?= htmlspecialchars($row['description']) ?></p>

        <!-- Action Buttons -->
        <div class="mt-auto flex flex-col sm:flex-row gap-2">
          <button class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-green-600 text-white rounded-xl text-sm hover:bg-green-700 transition"
                  onclick="viewAvailability('<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['booked_dates'], ENT_QUOTES) ?>')">
            <i data-lucide="calendar" class="w-4 h-4"></i> View
          </button>
          <button class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-blue-600 text-white rounded-xl text-sm hover:bg-blue-700 transition"
                  onclick="openEditModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>', <?= $row['capacity'] ?>, '<?= htmlspecialchars($row['image'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['floor'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['facility_type'], ENT_QUOTES) ?>')">
            <i data-lucide="edit-3" class="w-4 h-4"></i> Edit
          </button>
          <button class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-red-600 text-white rounded-xl text-sm hover:bg-red-700 transition"
                  onclick="confirmDelete(<?= $row['id'] ?>)">
            <i data-lucide="trash-2" class="w-4 h-4"></i> Delete
          </button>
        </div>
      </div>

    </div>
    <?php endwhile; ?>
  </div>
</main>





<!-- Edit Facility Modal -->
<div id="editFacilityModal" class="fixed inset-0 bg-black bg-opacity-50 hidden justify-center items-center z-50">
  <div class="bg-white rounded-xl shadow-lg w-96 p-5">
    <h2 class="text-lg font-bold text-blue-700 mb-4">Edit Facility</h2>
    <form action="functions/edit_facility.php" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3">
      <input type="hidden" name="id" id="edit_id">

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
  #calendarGrid div {
    padding: 0.5rem;
    border-radius: 0.5rem;
    font-weight: 500;
    transition: background 0.3s, color 0.3s, transform 0.2s;
    width: 100%;
  }
  #calendarGrid div:hover {
    background-color: #10B981; /* Tailwind green-500 */
    color: white;
    transform: scale(1.1);
  }
  #calendarGrid div.today {
    background-color: #6EE7B7; /* Tailwind green-300 */
    font-weight: bold;
  }
  #calendarGrid div.selected {
    background-color: #059669; /* Tailwind green-600 */
    color: white;
  }
</style>

<!-- Add Facility Form Modal -->
<div id="addFacilityModal" class="fixed inset-0 bg-black bg-opacity-50 hidden justify-center items-center z-50">
  <div class="bg-white rounded-xl shadow-lg w-96 p-5">
    <h2 class="text-lg font-bold text-green-700 mb-4">Add New Facility</h2>
    <form action="functions/add_facility.php" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3">
      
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
lucide.createIcons();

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

<script>
lucide.createIcons();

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

document.getElementById('searchInput').addEventListener('keyup', function() {
    let query = this.value.trim();

    fetch('functions/search_facilities.php?q=' + encodeURIComponent(query))
        .then(response => response.text())
        .then(data => {
            document.getElementById('facilitiesContainer').innerHTML = data;
            lucide.createIcons(); // re-render icons after search
        });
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


</body>
</html>
