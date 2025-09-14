<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Fetch all equipment with approved bookings
$sql = "
SELECT 
    e.id, 
    e.name, 
    e.description, 
    e.quantity, 
    e.image,
    e.equipment_type AS type,
    COALESCE(SUM(CASE WHEN b.status='Approved' THEN b.quantity ELSE 0 END), 0) AS booked_quantity,
    COALESCE(GROUP_CONCAT(DATE_FORMAT(b.booking_date, '%Y-%m-%d') SEPARATOR ','), '') AS booked_dates
FROM equipment e
LEFT JOIN equipment_bookings b 
    ON e.id = b.equipment_id
GROUP BY e.id, e.name, e.description, e.quantity, e.image
ORDER BY e.name ASC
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

<title>EFMS | Admin Equipments Page</title>
<!-- Favicon / logo for browser tab -->
<link rel="icon" type="image/png" href="../assets/logo.png">

  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Poppins', sans-serif; }
  </style>
</head>
<body class="bg-gray-50 flex min-h-screen">
    
    <?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen">
    <!-- Top Bar -->
    <div class="flex justify-between items-center p-5 bg-white shadow">
        <h1 class="text-2xl font-bold text-green-700">Equipment</h1>
        <button id="openModalBtn" class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition flex items-center gap-2">
            <i data-lucide="plus" class="w-5 h-5"></i> Add Equipment
        </button>
    </div>

<!-- Search Bar -->
<div class="p-5">
    <input type="text" id="searchInput" placeholder="Search equipment..." 
        class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500 focus:outline-none">
</div>


<!-- Equipment List -->
<div id="equipmentList" class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
<?php while($row = $result->fetch_assoc()): 
    $available = $row['quantity'] - $row['booked_quantity'];

    // Badge color by type
    $typeClass = ($row['type'] === 'Advanced') 
        ? 'bg-orange-100 text-orange-700 border border-orange-300' 
        : 'bg-blue-100 text-blue-700 border border-blue-300';
?>
    <div class="equipment-card bg-white rounded-3xl shadow-lg hover:shadow-2xl transform hover:-translate-y-1 transition-all duration-300 flex flex-col overflow-hidden border border-gray-200">
        
        <!-- Image -->
        <div class="relative h-52">
            <img src="uploads/<?= htmlspecialchars($row['image']) ?>" 
                 alt="<?= htmlspecialchars($row['name']) ?>" 
                 class="w-full h-full object-cover rounded-t-3xl">
            <span class="absolute top-3 right-3 text-xs px-3 py-1 rounded-full font-semibold <?= $typeClass ?>">
                <?= htmlspecialchars($row['type']) ?>
            </span>
            <span class="absolute top-3 left-3 bg-green-600 text-white text-xs font-semibold px-3 py-1 rounded-full shadow">
                Available: <?= $available ?>
            </span>
        </div>

        <!-- Content -->
        <div class="p-5 flex flex-col flex-1">
            <h2 class="text-lg font-bold text-gray-800 mb-2 truncate"><?= htmlspecialchars($row['name']) ?></h2>
            <p class="text-gray-600 text-sm mb-4 line-clamp-4"><?= htmlspecialchars($row['description']) ?></p>

            <!-- Action Buttons -->
            <div class="mt-auto flex flex-col sm:flex-row gap-2">
                <button class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-green-600 text-white rounded-xl text-sm hover:bg-green-700 transition"
                        onclick="viewAvailability('<?= addslashes($row['name']) ?>', '<?= $row['booked_dates'] ?>')">
                    <i data-lucide="calendar" class="w-4 h-4"></i> View
                </button>

                <button class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-blue-600 text-white rounded-xl text-sm hover:bg-blue-700 transition"
                        onclick="editEquipment(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>', '<?= addslashes($row['description']) ?>', <?= $row['quantity'] ?>, '<?= addslashes($row['type']) ?>')">
                    <i data-lucide="edit-3" class="w-4 h-4"></i> Edit
                </button>

                <button class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-red-600 text-white rounded-xl text-sm hover:bg-red-700 transition"
                        onclick="deleteEquipment(<?= $row['id'] ?>)">
                    <i data-lucide="trash-2" class="w-4 h-4"></i> Delete
                </button>

                <!-- New Update Status Button -->
                <button class="flex-1 flex items-center justify-center gap-2 px-3 py-2 bg-yellow-600 text-white rounded-xl text-sm hover:bg-yellow-700 transition"
                        onclick="openStatusModal(<?= $row['id'] ?>)">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i> Update Status
                </button>
            </div>
        </div>
    </div>
<?php endwhile; ?>
</div>

<!-- Calendar Modal -->
<div id="calendarModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div id="calendarContainer" class="bg-white rounded-2xl shadow-xl w-full max-w-md p-5 relative">
    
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
  #calendarGrid button {
    padding: 0.5rem;
    border-radius: 0.5rem;
    font-weight: 500;
    transition: background 0.3s, color 0.3s, transform 0.2s;
    width: 100%;
  }
  #calendarGrid button:hover {
    background-color: #10B981; /* Tailwind green-500 */
    color: white;
    transform: scale(1.1);
  }
  #calendarGrid button.today {
    background-color: #6EE7B7; /* Tailwind green-300 */
    font-weight: bold;
  }
  #calendarGrid button.selected {
    background-color: #059669; /* Tailwind green-600 */
    color: white;
  }
</style>

<!-- Add Equipment Modal -->
<div id="addEquipmentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex justify-center items-center z-50">
    <div class="bg-white rounded-xl w-full max-w-md p-6 relative">
        <h2 class="text-xl font-bold text-green-700 mb-4">Add Equipment</h2>
        <form action="functions/add_equipment.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            
            <div>
                <label class="block text-gray-700">Name</label>
                <input type="text" name="name" required
                    class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-700">Description</label>
                <textarea name="description" rows="3" required
                    class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block text-gray-700">Quantity</label>
                <input type="number" name="quantity" min="1" required
                    class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:outline-none">
            </div>

            <!-- NEW Equipment Type Field -->
            <div>
                <label class="block text-gray-700">Equipment Type</label>
                <select name="type" required
                    class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:outline-none">
                    <option value="">-- Select Type --</option>
                    <option value="Basic">Basic</option>
                    <option value="Advanced">Advanced</option>
                </select>
            </div>

            <div>
                <label class="block text-gray-700">Image</label>
                <input type="file" name="image" accept="image/*" required
                    class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:outline-none">
            </div>

            <div class="flex justify-end gap-2 mt-4">
                <button type="button" onclick="toggleModal()" 
                    class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 transition">Cancel</button>
                <button type="submit" name="add_equipment" 
                    class="px-4 py-2 rounded-lg bg-green-700 text-white hover:bg-green-800 transition">Add</button>
            </div>
        </form>

        <button onclick="toggleModal()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-700">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>
</div>

<!-- Edit Equipment Modal -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white rounded-xl shadow-lg w-full max-w-lg p-6">
    <h2 class="text-xl font-bold text-green-700 mb-4">Edit Equipment</h2>

    <!-- Post directly to edit_equipment.php with ID -->
    <form id="editForm" method="POST" enctype="multipart/form-data" 
          action="functions/edit_equipment.php">
      <input type="hidden" name="id" id="edit_id">

      <!-- Name -->
      <div class="mb-3">
        <label class="block text-sm font-semibold mb-1">Name</label>
        <input type="text" name="name" id="edit_name" 
               class="w-full border rounded-lg px-3 py-2" required>
      </div>

      <!-- Description -->
      <div class="mb-3">
        <label class="block text-sm font-semibold mb-1">Description</label>
        <textarea name="description" id="edit_description" rows="3" 
                  class="w-full border rounded-lg px-3 py-2" required></textarea>
      </div>

      <!-- Quantity -->
      <div class="mb-3">
        <label class="block text-sm font-semibold mb-1">Quantity</label>
        <input type="number" name="quantity" id="edit_quantity" 
               class="w-full border rounded-lg px-3 py-2" min="1" required>
      </div>

      <!-- Type -->
      <div class="mb-3">
        <label class="block text-sm font-semibold mb-1">Type</label>
        <select name="type" id="edit_type" class="w-full border rounded-lg px-3 py-2">
          <option value="Basic">Basic</option>
          <option value="Advanced">Advanced</option>
        </select>
      </div>

      <!-- Image Upload -->
      <div class="mb-3">
        <label class="block text-sm font-semibold mb-1">Change Image (optional)</label>
        <input type="file" name="image" class="w-full border rounded-lg px-3 py-2">
      </div>

      <!-- Actions -->
      <div class="flex justify-end gap-2 mt-4">
        <button type="button" onclick="closeEditModal()" 
                class="bg-gray-400 text-white px-4 py-2 rounded-lg hover:bg-gray-500">
          Cancel
        </button>
        <button type="submit" 
                class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800">
          Update
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Update Status Modal -->
<div id="statusModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl w-full max-w-md p-6 relative">
        <h2 class="text-xl font-bold text-green-700 mb-4">Update Equipment Status</h2>
        <form action="update_equipment.php" method="POST" class="space-y-4">
            <input type="hidden" name="id" id="status_id">
            <div>
                <label class="block text-gray-700">Status</label>
                <select name="status" id="status_status" required
                        class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:outline-none">
                    <option value="Available">Available</option>
                    <option value="Damaged">Damaged</option>
                    <option value="Lost">Lost</option>
                </select>
            </div>
            <div>
                <label class="block text-gray-700">Notes</label>
                <textarea name="notes" id="status_notes" rows="3" 
                          class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:outline-none" placeholder="Enter notes"></textarea>
            </div>
            <div>
                <label class="block text-gray-700">Reason for Update</label>
                <input type="text" name="reason" id="status_reason" 
                       class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:outline-none" placeholder="Reason for update">
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <button type="button" onclick="closeStatusModal()" 
                        class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 transition">Cancel</button>
                <button type="submit" 
                        class="px-4 py-2 rounded-lg bg-green-700 text-white hover:bg-green-800 transition">Update</button>
            </div>
        </form>
        <button onclick="closeStatusModal()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-700">
            <i data-lucide="x" class="w-5 h-4"></i>
        </button>
    </div>
</div>

</main>

<script>
    // Toggle modal
    const modal = document.getElementById('addEquipmentModal');
    const openBtn = document.getElementById('openModalBtn');

    function toggleModal() {
        modal.classList.toggle('hidden');
    }

    openBtn.addEventListener('click', toggleModal);

    // Initialize Lucide icons
    lucide.createIcons();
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

document.getElementById("searchInput").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let cards = document.querySelectorAll("#equipmentList .equipment-card");

    cards.forEach(card => {
        let name = card.querySelector(".equipment-name").textContent.toLowerCase();
        let desc = card.querySelector(".equipment-desc").textContent.toLowerCase();

        if (name.includes(filter) || desc.includes(filter)) {
            card.style.display = "flex";
        } else {
            card.style.display = "none";
        }
    });
});

function deleteEquipment(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This will permanently delete the equipment.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "functions/delete_equipment.php?id=" + id;
        }
    });
}

function editEquipment(id, name, desc, qty) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_description').value = desc;
    document.getElementById('edit_quantity').value = qty;

    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModal').classList.add('flex');
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
}

function openStatusModal(id) {
    document.getElementById('status_id').value = id;
    document.getElementById('statusModal').classList.remove('hidden');
    document.getElementById('statusModal').classList.add('flex');

    // Check response after submit
    document.querySelector('#statusModal form').addEventListener('submit', function(e) {
        e.preventDefault();
        fetch('update_equipment.php', {
            method: 'POST',
            body: new FormData(this)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    toast: true,
                    icon: 'success',
                    title: 'Status updated successfully!',
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000
                });
                closeStatusModal();
            } else if (data.error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: data.error,
                    confirmButtonColor: '#3085d6'
                });
            }
        });
    });
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.add('hidden');
    document.getElementById('statusModal').classList.remove('flex');
    document.getElementById('status_status').value = 'Available'; // Reset to default
    document.getElementById('status_notes').value = '';
    document.getElementById('status_reason').value = '';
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

</body>
</html>