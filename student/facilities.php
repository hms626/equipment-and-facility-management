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
<div id="bookingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white p-6 rounded-lg shadow-lg w-full max-w-md">
    <h2 class="text-xl font-bold mb-4">
      New Booking <span id="bookingFor" class="text-green-700"></span>
    </h2>

    <input type="hidden" id="facilityId">

    <label class="block font-medium mb-1">Booking Date</label>
    <input type="date" id="bookingDate" class="w-full border px-3 py-2 rounded-lg mb-4">

    <label class="block font-medium mb-1">Booking Type</label>
    <select id="bookingType" class="w-full border px-3 py-2 rounded-lg mb-4">
      <option value="">Select Type</option>
      <option value="single">Within the Day</option>
      <option value="range">Multiple Days</option>
    </select>
    
    <div id="dateReturnGroup" class="hidden mb-4">
      <label class="block font-medium mb-1">End Date</label>
      <input type="date" id="returnDate" class="w-full border px-3 py-2 rounded-lg">
    </div>

    <!-- Purpose -->
    <label class="block font-medium mb-1">Purpose / Reason</label>
    <textarea id="purpose" class="w-full border px-3 py-2 rounded-lg mb-4" rows="3" placeholder="Enter purpose..."></textarea>

    <!-- Faculty -->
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

    <div class="flex justify-end gap-3">
      <button id="closeModal" class="px-4 py-2 bg-gray-300 rounded-lg">Cancel</button>
      <button id="saveBooking" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">Submit</button>
    </div>
  </div>
</div>

</main>

<script>
// ====== Booking Modal Logic ======
const bookingModalEl = document.getElementById("bookingModal");
const bookingForEl = document.getElementById("bookingFor");
const facilityIdInput = document.getElementById("facilityId");
const bookingDateInput = document.getElementById("bookingDate");
const bookingTypeSelect = document.getElementById("bookingType");
const dateReturnGroup = document.getElementById("dateReturnGroup");
const returnDateInput = document.getElementById("returnDate");
const closeModalBtn = document.getElementById("closeModal");
const saveBookingBtn = document.getElementById("saveBooking");

const todayISO = new Date().toISOString().split('T')[0];
bookingDateInput.setAttribute('min', todayISO);
returnDateInput.setAttribute('min', todayISO);

document.querySelectorAll(".bookNowBtn").forEach(btn => {
  btn.addEventListener("click", e => {
    e.preventDefault();
    facilityIdInput.value = btn.getAttribute("data-facility-id");
    bookingForEl.textContent = `for ${btn.getAttribute("data-facility-name")}`;
    bookingDateInput.value = "";
    returnDateInput.value = "";
    bookingTypeSelect.value = "";
    document.getElementById("purpose").value = "";
    document.getElementById("facultyId").value = "";
    dateReturnGroup.classList.add("hidden");
    bookingModalEl.classList.remove("hidden");
    bookingModalEl.classList.add("flex");
  });
});

closeModalBtn.addEventListener("click", () => {
  bookingModalEl.classList.add("hidden");
  bookingModalEl.classList.remove("flex");
});

bookingTypeSelect.addEventListener("change", function() {
  dateReturnGroup.classList.toggle("hidden", this.value !== "range");
  returnDateInput.setAttribute('min', bookingDateInput.value || todayISO);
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
    payload.date = bookingDateInput.value;
    if (!payload.date) return Swal.fire("Incomplete", "Please select booking date.", "warning");
  } else if (type === "range") {
    payload.from = bookingDateInput.value;
    payload.to = returnDateInput.value;
    if (!payload.from || !payload.to) return Swal.fire("Incomplete", "Select start and end dates.", "warning");
    if (payload.to < payload.from) return Swal.fire("Invalid dates", "Return date cannot be earlier.", "error");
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
