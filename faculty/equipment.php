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

function getEquipment($conn, $search = null) {
    $sql = "SELECT id, name, description, quantity, equipment_type, image, COALESCE(damaged_count,0) AS damaged_count, COALESCE(lost_count,0) AS lost_count FROM equipment";
    if (!empty($search)) {
        $sql .= " WHERE name LIKE ? OR description LIKE ? ";
    }
    $sql .= " ORDER BY name ASC";

    $stmt = $conn->prepare($sql);
    if (!empty($search)) {
        $param = "%$search%";
        $stmt->bind_param("ss", $param, $param);
    }
    $stmt->execute();
    $equipmentResult = $stmt->get_result();

    $equipmentList = [];
    while ($row = $equipmentResult->fetch_assoc()) {
        $equipmentId = (int)$row['id'];

        // Sum all approved + pending bookings for this equipment
        $stmtBooked = $conn->prepare(
      "SELECT COALESCE(SUM(quantity),0) as total_booked FROM equipment_bookings WHERE equipment_id = ? AND status = 'Approved'"
        );
        $stmtBooked->bind_param("i", $equipmentId);
        $stmtBooked->execute();
        $resBooked = $stmtBooked->get_result();
        $bookedQty = 0;
        if ($resBooked) {
            $tmp = $resBooked->fetch_assoc();
            if ($tmp) { $bookedQty = (int)$tmp['total_booked']; }
        }
        $stmtBooked->close();

        // Event allocations (Upcoming + Ongoing)
        $stmtEvent = $conn->prepare(
            "SELECT COALESCE(SUM(ee.quantity),0) AS total_event FROM event_equipment ee JOIN event ev ON ev.id = ee.event_id WHERE ee.equipment_id = ? AND ev.status IN ('Upcoming','Ongoing')"
        );
        $stmtEvent->bind_param("i", $equipmentId);
        $stmtEvent->execute();
        $resEvent = $stmtEvent->get_result();
        $eventQty = 0;
        if ($resEvent) {
            $tmp2 = $resEvent->fetch_assoc();
            if ($tmp2) { $eventQty = (int)$tmp2['total_event']; }
        }
        $stmtEvent->close();

        // Calculate available quantity (subtract damaged/lost + booked + events + active walk-ins)
        $damaged = intval($row['damaged_count'] ?? 0);
        $lost    = intval($row['lost_count'] ?? 0);
        // Active walk-ins (not yet finished): status Walk-in/Borrowed, and not past its end window
        // Only count active walk-ins (not completed/cancelled/deleted) that haven't passed their end time
        $walkinQty = 0;
        $stmtWi = $conn->prepare(
            "SELECT COALESCE(SUM(COALESCE(quantity,1)),0) AS total FROM walkin_bookings 
             WHERE booking_type='equipment' AND item_id=? 
             AND COALESCE(status,'') IN ('Walk-in','Borrowed') 
             AND (
                (to_date IS NOT NULL AND to_date <> '0000-00-00' AND to_date >= CURDATE())
                OR 
                (from_date >= CURDATE() AND (to_date IS NULL OR to_date = '0000-00-00' OR to_date = from_date))
                OR
                (from_date = CURDATE() AND (end_time IS NULL OR end_time >= CURTIME()))
             )"
        );
        $stmtWi->bind_param('i', $equipmentId);
        $stmtWi->execute();
        $resWi = $stmtWi->get_result();
        if ($resWi) {
            $tmpWi = $resWi->fetch_assoc();
            if ($tmpWi) { $walkinQty = (int)$tmpWi['total']; }
        }
        $stmtWi->close();

        $row['available'] = max(0, (int)$row['quantity'] - $damaged - $lost - $bookedQty - $eventQty - $walkinQty);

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
  <style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">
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

      switch(strtolower($row['equipment_type'])) {
          case 'advanced': $typeBg='bg-orange-100 text-orange-800'; $typeIcon='<i data-lucide="cpu" class="w-3 h-3 inline-block mr-1"></i>'; break;
          case 'basic': $typeBg='bg-blue-100 text-blue-800'; $typeIcon='<i data-lucide="hard-drive" class="w-3 h-3 inline-block mr-1"></i>'; break;
          case 'premium': $typeBg='bg-purple-100 text-purple-800'; $typeIcon='<i data-lucide="star" class="w-3 h-3 inline-block mr-1"></i>'; break;
          default: $typeBg='bg-gray-100 text-gray-800'; $typeIcon='<i data-lucide="tool" class="w-3 h-3 inline-block mr-1"></i>';
      }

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

        <a href="#" class="bookNowBtn bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-xl text-sm font-medium transition shadow-sm"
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

<!-- Booking Modal -->
<div id="bookingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4 overflow-y-auto">
  <div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
    <p class="text-center text-gray-600 mb-3 font-medium">Fill out the booking form</p>
    <h2 class="text-xl font-bold mb-4 text-gray-800">
      New Booking <span id="bookingFor" class="text-green-700"></span>
    </h2>
    <input type="hidden" id="equipmentId">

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
        <strong>Faculty Booking Rules:</strong> Max Hours: 10 hours per day • Advance: Up to 7 days • Notice: 30 min for same-day • Duration: Max 7 days
      </p>
    </div>

    <!-- Quantity -->
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Quantity</label>
      <input type="number" id="quantity_input" name="quantity" min="1" value="1" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
      <input type="hidden" id="availableQuantity">
      <div id="availability_text" class="text-xs text-gray-500 mt-1">Available: -</div>
    </div>

    <!-- Purpose -->
    <div class="mb-4">
      <label class="block font-medium mb-1 text-gray-700">Purpose / Academic Justification</label>
      <textarea id="purpose" name="purpose" rows="3" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Explain your purpose for borrowing"></textarea>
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

<!-- Admin-style Slot Picker Modal (equipment - faculty) -->
    <div id="slotPickerModalEqF" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50">
	<div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 relative">
		<button onclick="closeSlotPickerEqF()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
			<i data-lucide="x" class="w-6 h-6"></i>
		</button>
		<div class="mb-4">
			<h2 class="text-xl font-bold text-gray-800">Select Time Slot</h2>
			<p id="slotItemNameEqF" class="text-gray-600 text-sm"></p>
		</div>
		<div class="mb-4">
			<label class="block text-sm font-semibold text-gray-700 mb-2">Select a Date</label>
			<input type="date" id="slotDatePickerEqF" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
		</div>
		<div class="mb-2">
			<div class="flex items-center justify-between mb-2">
				<h3 class="text-sm font-semibold text-gray-700">Available Time Slots (7:30 AM – 5:30 PM)</h3>
				<button id="refreshSlotsBtnEqF" class="text-green-700 text-xs font-semibold">Refresh</button>
			</div>
            <div id="slotGridEqF" class="grid grid-cols-4 gap-1.5 max-h-64 overflow-y-auto"></div>
		</div>
		<div id="noBookingsEqF" class="text-xs text-gray-500 mt-2 hidden">No upcoming bookings for this date.</div>
	</div>
</div>

<!-- Confirm Reservation Modal (equipment - faculty) -->
<div id="confirmModalEqF" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4 overflow-y-auto">
	<div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
		<h2 class="text-xl font-bold mb-4 text-gray-800">Confirm Reservation</h2>
		<div class="space-y-2 text-sm text-gray-700 mb-4">
			<div class="flex justify-between"><span>Item</span><span id="confItemNameEqF"></span></div>
			<div class="flex justify-between"><span>Date</span><span id="confDateEqF"></span></div>
			<div class="flex justify-between"><span>Time</span><span><span id="confStartEqF"></span> – <span id="confEndEqF"></span></span></div>
		</div>
		<div class="mb-3">
			<label class="block font-medium mb-1 text-gray-700">Quantity</label>
			<input type="number" id="quantityEqF" min="1" value="1" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
			<p class="text-xs text-gray-500 mt-1" id="quantityInfoEqF"></p>
		</div>
		<div class="mb-4">
			<label class="block font-medium mb-1 text-gray-700">Purpose / Academic Justification</label>
			<textarea id="purposeEqF" rows="3" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Explain your purpose for borrowing"></textarea>
		</div>
		<div class="flex justify-end gap-3 mt-2">
			<button id="closeConfirmEqF" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded-lg transition">Cancel</button>
			<button id="saveBookingConfirmEqF" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition">Submit</button>
		</div>
	</div>
	<input type="hidden" id="confDateValEqF">
	<input type="hidden" id="confStartValEqF">
	<input type="hidden" id="confEndValEqF">
	<input type="hidden" id="confEquipIdEqF">
</div>

<!-- Time Range Picker Modal (global) -->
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

<!-- Calendar Modal -->
<div id="calendarModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4 sm:p-0">
  <div id="calendarContainer" 
    class="bg-white rounded-2xl shadow-2xl w-auto max-w-md sm:max-w-lg p-4 sm:p-6 relative transition-all duration-200 ease-in-out select-none">
    <!-- Drag Handle -->
    <div id="dragHandle" class="absolute top-0 left-0 w-full h-8 cursor-move"></div>

    <!-- Close Button -->
    <button onclick="closeCalendar()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 transition-colors">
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

<script>lucide.createIcons();</script>

<script>
/** ---------- Calendar / Booking State ---------- **/
let bookedDatesArray = [];      // dates fully booked for the active equipment (Approved + Pending)
let activeEquipmentId = null;   // currently selected equipment
let currentMonth, currentYear;
let today = new Date();
const startMonth = today.getMonth();
const startYear  = today.getFullYear();

// Max booking date = 4 months ahead
let maxDate = new Date(today);
maxDate.setMonth(maxDate.getMonth() + 4);

/** ---------- Helpers ---------- **/
function fetchBookedDatesForEquipment(equipmentId) {
  if (!equipmentId) {
    bookedDatesArray = [];
    activeEquipmentId = null;
    return Promise.resolve(bookedDatesArray);
  }
  activeEquipmentId = equipmentId;

  return fetch(`functions/get_booked_dates.php?equipment_id=${equipmentId}`)
    .then(res => {
      if (!res.ok) {
        return res.text().then(t => {
          console.error("Get booked dates error:", t);
          throw new Error("Fetch failed");
        });
      }
      return res.json();
    })
    .then(data => {
      // server should now return dates where total booked (Approved + Pending) = full qty
      bookedDatesArray = Array.isArray(data) ? data : [];
      bookedDatesArray = Array.from(new Set(bookedDatesArray)); // ensure unique
      return bookedDatesArray;
    })
    .catch(err => {
      console.error("Error fetching booked dates:", err);
      bookedDatesArray = [];
      return bookedDatesArray;
    });
}

/** ---------- Calendar ---------- **/
// calendar opener: accepts either a target field ('start_date'|'end_date') or an equipment id
function openCalendar(targetOrEquipmentId) {
  // decide if caller passed a target field or an equipment id
  if (!targetOrEquipmentId) return Swal.fire("Error", "Missing parameter for calendar.", "error");

  // if target is 'start_date' or 'end_date', the equipment id should already be set in equipmentIdInput
  if (targetOrEquipmentId === 'start_date' || targetOrEquipmentId === 'end_date') {
    // Prevent opening end date when booking type is Within the Day
    if (targetOrEquipmentId === 'end_date') {
      try { if (bookingTypeSelect && bookingTypeSelect.value === 'single') return; } catch(e) {}
    }
    currentDateField = targetOrEquipmentId;
    // ensure we have an equipment id to fetch booked dates for
    const eqId = equipmentIdInput && equipmentIdInput.value ? equipmentIdInput.value : null;
    // If we don't have an equipment id, just open an empty calendar (no bookedDates)
    if (!eqId) {
      bookedDatesArray = [];
      currentMonth = today.getMonth();
      currentYear = today.getFullYear();
      renderCalendar();
      document.getElementById('calendarModal').classList.remove('hidden');
      return;
    }

    // if already loaded for same equipment
    if (activeEquipmentId === eqId && bookedDatesArray.length) {
      currentMonth = today.getMonth();
      currentYear = today.getFullYear();
      renderCalendar();
      document.getElementById('calendarModal').classList.remove('hidden');
      return;
    }

    fetchBookedDatesForEquipment(eqId).then(() => {
      currentMonth = today.getMonth();
      currentYear = today.getFullYear();
      renderCalendar();
      document.getElementById('calendarModal').classList.remove('hidden');
    });
    return;
  }

  // otherwise caller passed an equipment id
  const maybeEq = targetOrEquipmentId;
  const eqIdNum = String(maybeEq);
  if (!eqIdNum) return Swal.fire("Error", "Missing equipment id for calendar.", "error");
  // set active equipment and fetch booked dates
  fetchBookedDatesForEquipment(eqIdNum).then(() => {
    currentMonth = today.getMonth();
    currentYear = today.getFullYear();
    renderCalendar();
    document.getElementById('calendarModal').classList.remove('hidden');
  });
}

function closeCalendar() {
  document.getElementById('calendarModal').classList.add('hidden');
}

function renderCalendar() {
  const title = document.getElementById('calendarTitle');
  const grid  = document.getElementById('calendarGrid');
  grid.innerHTML = '';

  title.textContent = `${new Date(currentYear, currentMonth).toLocaleString('default', { month: 'long' })} ${currentYear}`;

  const prevBtn = document.getElementById('prevMonthBtn');
  prevBtn.disabled = (currentYear < startYear || (currentYear === startYear && currentMonth <= startMonth));

  const firstDay    = new Date(currentYear, currentMonth, 1).getDay();
  const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

  for (let i = 0; i < firstDay; i++) grid.appendChild(document.createElement('div'));

  for (let day = 1; day <= daysInMonth; day++) {
    const dateStr  = `${currentYear}-${String(currentMonth + 1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
    const thisDate = new Date(currentYear, currentMonth, day);

    const isBooked      = bookedDatesArray.includes(dateStr); // now includes Pending
    const isPast        = thisDate < new Date(today.getFullYear(), today.getMonth(), today.getDate());
    const isBeyondLimit = thisDate > maxDate;

    const dayDiv = document.createElement('div');
    dayDiv.textContent = day;

    if (isPast || isBeyondLimit) {
      dayDiv.className = "py-2 rounded-lg text-center text-gray-300 cursor-not-allowed";
    } else if (isBooked) {
      // fully booked (either pending OR approved) → red
      dayDiv.className = "py-2 rounded-lg text-center bg-red-500 text-white cursor-not-allowed";
    } else {
      // available
      dayDiv.className = "py-2 rounded-lg text-center bg-green-100 text-green-700 hover:bg-green-200 cursor-pointer";
      dayDiv.addEventListener('click', () => {
        // admin-style fields
        const startDisplay = document.getElementById('start_date_display');
        const startHidden = document.getElementById('start_date_hidden');
        const endDisplay = document.getElementById('end_date_display');
        const endHidden = document.getElementById('end_date_hidden');

        // If the calendar was opened for the start date
        if (currentDateField === 'start_date') {
          if (startDisplay) { startDisplay.value = dateStr; startDisplay.classList.remove('text-gray-400'); }
          if (startHidden) startHidden.value = dateStr;
          // legacy fallback
          const legacyBooking = document.getElementById('bookingDate');
          if (legacyBooking) legacyBooking.value = dateStr;

          // Only auto-copy start->end for 'single' (Within the Day) bookings.
          if ((bookingTypeSelect && bookingTypeSelect.value === 'single') || !bookingTypeSelect) {
            if (endDisplay) { endDisplay.value = dateStr; endDisplay.classList.remove('text-gray-400'); }
            if (endHidden) endHidden.value = dateStr;
            const legacyReturn = document.getElementById('returnDate');
            if (legacyReturn) {
              legacyReturn.setAttribute('min', dateStr);
              let maxReturn = new Date(thisDate);
              maxReturn.setDate(maxReturn.getDate() + 14); // 2 weeks
              if (maxReturn > maxDate) maxReturn = maxDate;
              legacyReturn.setAttribute('max', maxReturn.toISOString().split('T')[0]);
              legacyReturn.value = dateStr;
            }
          } else {
            // For range bookings, ensure endDate min is at least start
            if (endHidden) endHidden.setAttribute('min', dateStr);
            if (endDisplay) endDisplay.setAttribute('placeholder', 'Select end date');
          }

        } else if (currentDateField === 'end_date') {
          // Calendar was opened explicitly for end date
          if (endDisplay) { endDisplay.value = dateStr; endDisplay.classList.remove('text-gray-400'); }
          if (endHidden) endHidden.value = dateStr;
          // legacy fallback
          const legacyReturn = document.getElementById('returnDate');
          if (legacyReturn) {
            legacyReturn.setAttribute('min', legacyReturn.getAttribute('min') || dateStr);
            legacyReturn.value = dateStr;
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
  if (currentYear > startYear || (currentYear === startYear && currentMonth > startMonth)) {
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

/** ---------- Booking Modal / Form Logic ---------- **/
const bookingModalEl = document.getElementById("bookingModal");
const bookingForEl   = document.getElementById("bookingFor");
const equipmentIdInput   = document.getElementById("equipmentId");
const bookingDateInput   = document.getElementById("bookingDate");
const bookingTypeSelect  = document.getElementById("bookingType");
const dateReturnGroup    = document.getElementById("dateReturnGroup");
// unified time group (both single and range use the same picker/display)
const timeGroup = document.getElementById("timeGroup");
const startTimeDisplayInput = document.getElementById('start_time_display');
const endTimeDisplayInput = document.getElementById('end_time_display');
const startTimeHidden = document.getElementById('start_time_hidden');
const endTimeHidden = document.getElementById('end_time_hidden');
// End date inputs (admin-style)
const endDateHiddenInput = document.getElementById('end_date_hidden');
const endDateDisplayInput = document.getElementById('end_date_display');
const closeModalBtn      = document.getElementById("closeModal");
const saveBookingBtn     = document.getElementById("saveBooking");
const purposeInput       = document.getElementById("purpose");
// The markup uses id="quantity_input" and availability text id="availability_text"
const quantityInput      = document.getElementById("quantity_input");
const availableQuantityInput = document.getElementById("availableQuantity");
const quantityInfoEl     = document.getElementById("availability_text");

// Restrict past dates for native date input fallbacks
const todayISO = new Date().toISOString().split('T')[0];
bookingDateInput.setAttribute('min', todayISO);
if (endDateHiddenInput) endDateHiddenInput.setAttribute('min', todayISO);

  // Faculty advance window: 7 days
  const maxBorrowDate = new Date();
  maxBorrowDate.setDate(maxBorrowDate.getDate() + 7);
  bookingDateInput.setAttribute('max', maxBorrowDate.toISOString().split('T')[0]);

// Open booking modal (walk-in style) when user clicks New Booking
document.querySelectorAll(".bookNowBtn").forEach(btn => {
  btn.addEventListener("click", (e) => {
    e.preventDefault();
    const eqId = btn.dataset.equipmentId;
    const eqName = btn.dataset.equipmentName || "";
    const available = parseInt(btn.dataset.available) || 0;

    equipmentIdInput.value = eqId;
    bookingForEl.textContent = eqName ? `for ${eqName}` : "";
    availableQuantityInput.value = available;
    quantityInput.value = 1;
    quantityInfoEl.textContent = `Available: ${available}`;

    // Prefill walk-in style fields
    const todayISO = new Date().toISOString().split('T')[0];
    const todayDisplay = new Date().toLocaleDateString('en-GB'); // dd/mm/yyyy

  // Do not prefill Start/End display fields — leave them blank and greyed until user selects a date (match Facilities UX)
  try { if (document.getElementById('start_date_hidden')) document.getElementById('start_date_hidden').value = ''; } catch(e) {}
  try { if (document.getElementById('start_date_display')) { document.getElementById('start_date_display').value = ''; document.getElementById('start_date_display').classList.add('text-gray-400'); } } catch(e) {}
  try { if (document.getElementById('end_date_hidden')) document.getElementById('end_date_hidden').value = ''; } catch(e) {}
  try { if (document.getElementById('end_date_display')) { document.getElementById('end_date_display').value = ''; document.getElementById('end_date_display').classList.add('text-gray-400'); } } catch(e) {}

  // Do not prefill booking type or times here — user should pick Booking Type first (same UX as Facilities)
  bookingTypeSelect.value = '';
  // hide unified time/date groups until booking type chosen
  try{ timeGroup.classList.add('hidden'); }catch(e){}
  try{ dateReturnGroup.classList.add('hidden'); }catch(e){}

  // Clear any display/hidden time values so the picker starts empty
  try { if (startTimeDisplayInput) startTimeDisplayInput.value = ''; } catch(e) {}
  try { if (endTimeDisplayInput) endTimeDisplayInput.value = ''; } catch(e) {}
  try { if (startTimeHidden) startTimeHidden.value = ''; } catch(e) {}
  try { if (endTimeHidden) endTimeHidden.value = ''; } catch(e) {}
  try { if (document.getElementById('confStartValEqF')) document.getElementById('confStartValEqF').value = ''; } catch(e) {}
  try { if (document.getElementById('confEndValEqF')) document.getElementById('confEndValEqF').value = ''; } catch(e) {}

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

    // refresh availability (small delay to allow fields to populate)
    setTimeout(() => {
      try { updateAvailabilityForEquipment(); } catch (e) { console.error('Availability update failed', e); }
    }, 120);
  });
});

// Close modal
closeModalBtn.addEventListener("click", () => {
  bookingModalEl.classList.add("hidden");
  bookingModalEl.classList.remove("flex");
});

// Toggle fields by booking type
bookingTypeSelect.addEventListener("change", function() {
  const type = this.value;
  const selectedDate = bookingDateInput.value || todayISO;

  // Update min/max for End Date (cap inside 7 days window)
  if (endDateHiddenInput) endDateHiddenInput.setAttribute('min', selectedDate);
  const maxReturn = new Date(selectedDate);
  maxReturn.setDate(maxReturn.getDate() + 7);
  const cap = (maxReturn > maxDate) ? maxDate : maxReturn;
  if (endDateHiddenInput) endDateHiddenInput.setAttribute('max', cap.toISOString().split('T')[0]);

  // Keep the explanatory end-date paragraph visible (match Facilities UX)
  try{ dateReturnGroup.classList.remove('hidden'); }catch(e){}

  if (type === 'single') {
    // show unified time group
    try{ timeGroup.classList.remove('hidden'); }catch(e){}

    // auto-copy start -> end for single bookings (if start is set) and disable end date editing
    try{
      const s = document.getElementById('start_date_hidden') ? document.getElementById('start_date_hidden').value : '';
      if (s) {
        if (document.getElementById('end_date_hidden')) document.getElementById('end_date_hidden').value = s;
        if (document.getElementById('end_date_display')) document.getElementById('end_date_display').value = document.getElementById('start_date_display').value || s;
      }
      // lock end date UI
      try{ document.getElementById('end_date_display').setAttribute('disabled','disabled'); document.getElementById('end_date_display').classList.add('bg-gray-100','cursor-not-allowed'); }catch(e){}
    }catch(e){}

    // clear hidden times to force user to pick via the picker
    try{ if (startTimeHidden) startTimeHidden.value = ''; }catch(e){}
    try{ if (endTimeHidden) endTimeHidden.value = ''; }catch(e){}

    try{ document.getElementById('timeLabelStart').textContent = 'Start Time'; }catch(e){}
    try{ document.getElementById('timeLabelEnd').textContent = 'End Time'; }catch(e){}

  } else if (type === 'range') {
    // show unified time group for range (same picker)
    try{ timeGroup.classList.remove('hidden'); }catch(e){}
    try{ if (endDateHiddenInput) endDateHiddenInput.setAttribute('min', selectedDate); }catch(e){}
    // unlock end date UI for range
    try{ document.getElementById('end_date_display').removeAttribute('disabled'); document.getElementById('end_date_display').classList.remove('bg-gray-100','cursor-not-allowed'); }catch(e){}

    try{ if (startTimeHidden) startTimeHidden.value = ''; }catch(e){}
    try{ if (endTimeHidden) endTimeHidden.value = ''; }catch(e){}

    try{ document.getElementById('timeLabelStart').textContent = 'Start Time (First Day)'; }catch(e){}
    try{ document.getElementById('timeLabelEnd').textContent = 'End Time (Last Day)'; }catch(e){}

  } else {
    // no type selected: hide time inputs
    try{ timeGroup.classList.add('hidden'); }catch(e){}
  }
});

// Save booking (refresh booked-dates from server first, then validate & submit)
saveBookingBtn.addEventListener("click", () => {
  const type = bookingTypeSelect.value;
  const equipment_id = equipmentIdInput.value;

  // Disable button and show loading spinner
  saveBookingBtn.disabled = true;
  const originalText = saveBookingBtn.innerHTML;
  saveBookingBtn.innerHTML = `<span class="animate-spin border-2 border-white border-t-transparent rounded-full w-4 h-4 inline-block mr-2"></span>Processing...`;

  // Refresh booked dates immediately before validating
  fetchBookedDatesForEquipment(equipment_id).then(() => {
    const purpose = purposeInput.value.trim();
    const quantity = parseInt(quantityInput.value);
    const available = parseInt(availableQuantityInput.value);

    if (!equipment_id) {
      saveBookingBtn.disabled = false;
      saveBookingBtn.innerHTML = originalText;
      return Swal.fire("Error", "Missing equipment id.", "error");
    }
    if (!type) {
      saveBookingBtn.disabled = false;
      saveBookingBtn.innerHTML = originalText;
      return Swal.fire("Hold up", "Please select a booking type.", "warning");
    }
    if (!purpose) {
      saveBookingBtn.disabled = false;
      saveBookingBtn.innerHTML = originalText;
      return Swal.fire("Hold up", "Please provide a purpose/justification.", "warning");
    }
    if (!quantity || quantity < 1) {
      saveBookingBtn.disabled = false;
      saveBookingBtn.innerHTML = originalText;
      return Swal.fire("Hold up", "Please enter a valid quantity.", "warning");
    }
    if (quantity > available) {
      saveBookingBtn.disabled = false;
      saveBookingBtn.innerHTML = originalText;
      return Swal.fire("Unavailable", `Only ${available} item(s) available.`, "error");
    }

    // Check terms acceptance
    const acceptTermsCheckbox = document.getElementById('acceptTerms');
    if (!acceptTermsCheckbox || !acceptTermsCheckbox.checked) {
      Swal.fire("Terms Required", "You must accept the borrowing terms and conditions before submitting.", "error");
      saveBookingBtn.disabled = false;
      saveBookingBtn.innerHTML = originalText;
      return;
    }

    let payload = { equipment_id, type, purpose, quantity, accepted_terms: true };

    const toMinutes = (t) => { const [h,m] = (t||"").split(":"); return isNaN(parseInt(h))?null:(parseInt(h)*60+(parseInt(m||"0"))); };
  const withinWindow = (mins) => mins !== null && mins >= 7*60+30 && mins <= 17*60+30;

    if (type === "single") {
      payload.from = bookingDateInput.value;
      // prefer hidden 24-hour values if set, otherwise use display converted
      payload.start_time = (startTimeHidden && startTimeHidden.value) ? startTimeHidden.value : (startTimeDisplayInput ? (convertTo24Hour(startTimeDisplayInput.value)||'') : '');
      payload.end_time   = (endTimeHidden && endTimeHidden.value) ? endTimeHidden.value : (endTimeDisplayInput ? (convertTo24Hour(endTimeDisplayInput.value)||'') : '');

      if (!payload.from || !payload.start_time || !payload.end_time) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Incomplete", "Please select date, start time and end time.", "warning");
      }
      const s = toMinutes(payload.start_time), e = toMinutes(payload.end_time);
      if (s === null || e === null || e <= s) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Invalid time", "End time must be after start time.", "error");
      }
      if (!withinWindow(s) || !withinWindow(e)) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Time not allowed", "Bookings allowed only from 7:30 AM to 5:00 PM.", "error");
      }
      if (bookedDatesArray.includes(payload.from)) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Unavailable", "Selected date is already fully booked.", "error");
      }
    } else if (type === "range") {
      payload.from = bookingDateInput.value;
      payload.to   = (endDateHiddenInput && endDateHiddenInput.value) ? endDateHiddenInput.value : bookingDateInput.value;
      // For range bookings use the unified hidden 24-hour values (start_time_hidden / end_time_hidden) or display fallback
      payload.start_time = (startTimeHidden && startTimeHidden.value) ? startTimeHidden.value : (startTimeDisplayInput ? convertTo24Hour(startTimeDisplayInput.value) : '09:00');
      payload.end_time   = (endTimeHidden && endTimeHidden.value) ? endTimeHidden.value : (endTimeDisplayInput ? convertTo24Hour(endTimeDisplayInput.value) : '17:00');

      if (!payload.from || !payload.to) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Incomplete", "Please select both start and end dates.", "warning");
      }
      if (!payload.start_time || !payload.end_time) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Incomplete", "Please set start and end time for the range.", "warning");
      }

      if (payload.to < payload.from) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Invalid dates", "Return date cannot be earlier than booking date.", "error");
      }

      const s = toMinutes(payload.start_time), e = toMinutes(payload.end_time);
      if (s === null || e === null) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Invalid time", "Please provide valid times.", "error");
      }
      if (!withinWindow(s) || !withinWindow(e)) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Time not allowed", "Bookings allowed only from 7:30 AM to 5:00 PM.", "error");
      }

      const diffDays = (new Date(payload.to) - new Date(payload.from)) / (1000 * 60 * 60 * 24);
      if (diffDays > 14) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Invalid duration", "Booking cannot exceed 2 weeks.", "error");
      }

      const rangeDates = [];
      let d = new Date(payload.from);
      const to = new Date(payload.to);
      while (d <= to) {
        rangeDates.push(d.toISOString().split("T")[0]);
        d.setDate(d.getDate() + 1);
      }
      if (rangeDates.some(date => bookedDatesArray.includes(date))) {
        saveBookingBtn.disabled = false;
        saveBookingBtn.innerHTML = originalText;
        return Swal.fire("Unavailable", "Selected range includes already booked dates.", "error");
      }
    }

    // submit
    fetch("functions/save_booking.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
      saveBookingBtn.disabled = false;
      saveBookingBtn.innerHTML = originalText;

      if (data.success) {
        Swal.fire({
          icon: "success",
          title: data.message,
          showConfirmButton: true,
          confirmButtonText: "OK",
        }).then(() => {
          bookingModalEl.classList.add("hidden");
          bookingModalEl.classList.remove("flex");
          location.reload();
        });
      } else {
        Swal.fire("Error", data.message || "Failed to save booking.", "error");
      }
    })
    .catch(err => {
      saveBookingBtn.disabled = false;
      saveBookingBtn.innerHTML = originalText;
      console.error(err);
      Swal.fire("Error", "Request failed. Please try again.", "error");
    });
  });
});

// Quantity input guard
quantityInput.addEventListener("input", () => {
  const available = parseInt(availableQuantityInput.value) || 0;
  let qty = parseInt(quantityInput.value) || 1;

  if (qty > available) {
    qty = available;
    Swal.fire("Unavailable", `Only ${available} item(s) available.`, "warning");
  }
  if (qty < 1) qty = 1;
  quantityInput.value = qty;
});

// --- Availability wiring (mirror admin Add Booking availability behavior) ---
// -----------------------------
// Time Range Picker (equipment page)
// -----------------------------
let selectedStartTime = null;
let selectedEndTime = null;
let currentTimeRangeType = null;

function openTimeRangePicker(type){
  currentTimeRangeType = type || 'start';
  populateTimeDropdowns();
  // prefill modal inputs from existing display values so Confirm works immediately
  try{
    // prefer hidden 24-hour values if present (convert to 12-hour display)
    const hiddenStart = document.getElementById('start_time_hidden') ? document.getElementById('start_time_hidden').value : '';
    const hiddenEnd = document.getElementById('end_time_hidden') ? document.getElementById('end_time_hidden').value : '';
    let curStart = '';
    let curEnd = '';
    if (hiddenStart) curStart = convertTo12Hour(hiddenStart);
    if (hiddenEnd) curEnd = convertTo12Hour(hiddenEnd);
    // fallback to display inputs if hidden not set
    if (!curStart && document.getElementById('start_time_display')) curStart = document.getElementById('start_time_display').value || '';
    if (!curEnd && document.getElementById('end_time_display')) curEnd = document.getElementById('end_time_display').value || '';
    selectedStartTime = curStart || null;
    selectedEndTime = curEnd || null;
    if(document.getElementById('startTimeInput')) document.getElementById('startTimeInput').value = curStart || '';
    if(document.getElementById('endTimeInput')) document.getElementById('endTimeInput').value = curEnd || '';
  }catch(e){}
  try{ document.getElementById('timeRangeModal').classList.remove('hidden'); }catch(e){}
  // if the user opened the picker by clicking the start display, open the start dropdown for convenience
  if (currentTimeRangeType === 'start') {
    try{ openTimeDropdown('start'); }catch(e){}
  }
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
    // equipment confirm hidden fields
    try{ document.getElementById('confStartValEqF').value = s24; }catch(e){}
    try{ document.getElementById('confEndValEqF').value = e24; }catch(e){}
    closeTimeRangePicker();
    setTimeout(function(){ try{ /* optionally refresh availability */ updateAvailabilityForEquipment(); }catch(e){} },80);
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

function convertTo12Hour(hhmm24){
  if(!hhmm24) return '';
  const [hh, mm] = hhmm24.split(':').map(Number);
  const period = hh >= 12 ? 'PM' : 'AM';
  let h12 = hh % 12;
  if (h12 === 0) h12 = 12;
  return `${h12}:${String(mm).padStart(2,'0')} ${period}`;
}

function updateAvailabilityForEquipment() {
  try {
    const itemId = equipmentIdInput.value;
    const type = bookingTypeSelect.value || 'single';

    // Prefer admin-style hidden fields if present
    const from = (document.getElementById('start_date_hidden') && document.getElementById('start_date_hidden').value) ? document.getElementById('start_date_hidden').value : (bookingDateInput ? bookingDateInput.value : '');
    const to = (document.getElementById('end_date_hidden') && document.getElementById('end_date_hidden').value) ? document.getElementById('end_date_hidden').value : (type === 'range' ? (document.getElementById('returnDate') ? document.getElementById('returnDate').value : from) : from);

  // Prefer hidden 24-hour values; fall back to display inputs converted to 24-hour
  const start_time = (startTimeHidden && startTimeHidden.value) ? startTimeHidden.value : (startTimeDisplayInput && startTimeDisplayInput.value ? convertTo24Hour(startTimeDisplayInput.value) : '09:00');
  const end_time = (endTimeHidden && endTimeHidden.value) ? endTimeHidden.value : (endTimeDisplayInput && endTimeDisplayInput.value ? convertTo24Hour(endTimeDisplayInput.value) : '17:00');

    if (!itemId || !from) return;

    fetch(`../admin/functions/add-booking.php?action=availability&item=${encodeURIComponent(itemId)}&from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}&start_time=${encodeURIComponent(start_time)}&end_time=${encodeURIComponent(end_time)}`)
      .then(r => r.text())
      .then(text => {
        // Try parse JSON; if parsing fails, dump raw HTML/text to console for debugging
        let data;
        try {
          data = JSON.parse(text);
        } catch (err) {
          console.error('Availability endpoint returned non-JSON response:', text.slice(0,200));
          throw new Error('Availability JSON parse error');
        }
        if (!data || !data.success) return;
        const avail = parseInt(data.available || 0);
        const max_allowed = parseInt(data.max_allowed || 0);
        const availInput = document.getElementById('availableQuantity') || document.getElementById('availableQuantity');
        if (availInput) availInput.value = avail;
        const availText = document.getElementById('availability_text') || document.getElementById('quantityInfo');
        if (availText) availText.textContent = `Available: ${avail} — Max allowed: ${max_allowed}`;
        window._lastMaxAllowed = max_allowed;
        const qtyEl = document.getElementById('quantity_input') || document.getElementById('quantity');
        const q = parseInt(qtyEl ? qtyEl.value : '1') || 1;
        if (qtyEl && q > max_allowed) qtyEl.value = Math.max(1, max_allowed);
      })
  .catch(err => console.error('Availability fetch failed', err));
  } catch (e) { console.error(e); }
}

// Wire change handlers to refresh availability when booking inputs change
[bookingDateInput, bookingTypeSelect,
 document.getElementById('start_date_hidden'), document.getElementById('end_date_hidden'),
 document.getElementById('start_time_hidden'), document.getElementById('end_time_hidden'), document.getElementById('quantity_input'), startTimeDisplayInput, endTimeDisplayInput]
  .filter(Boolean)
  .forEach(el => el.addEventListener('change', updateAvailabilityForEquipment));

// Also refresh availability when opening the modal / slot confirm
function refreshAvailabilityOnOpen(eqId) {
  // small timeout to allow fields to be populated
  setTimeout(updateAvailabilityForEquipment, 150);
}


// ===== Slot Picker logic (equipment - faculty) =====
let slotPickerStateEqF = { itemId: null, type: 'equipment' };

function openSlotPickerEqF(itemId, type, name){
	slotPickerStateEqF = { itemId, type };
	document.getElementById('slotItemNameEqF').textContent = name ? name : '';
	const input = document.getElementById('slotDatePickerEqF');
	input.value = new Date().toISOString().split('T')[0];
	document.getElementById('slotPickerModalEqF').classList.remove('hidden');
	renderSlotsEqF();
}
function closeSlotPickerEqF(){ document.getElementById('slotPickerModalEqF').classList.add('hidden'); }
document.getElementById('refreshSlotsBtnEqF').addEventListener('click', renderSlotsEqF);
document.getElementById('slotDatePickerEqF').addEventListener('change', renderSlotsEqF);

async function renderSlotsEqF(){
	const date = document.getElementById('slotDatePickerEqF').value;
	const grid = document.getElementById('slotGridEqF');
	const empty = document.getElementById('noBookingsEqF');
	grid.innerHTML=''; empty.classList.add('hidden');
    const times = ['07:30','08:00','08:30','09:00','09:30','10:00','10:30','11:00','11:30','12:00','12:30','13:00','13:30','14:00','14:30','15:00','15:30','16:00','16:30','17:00','17:30'];
    let byTime = {};
	try{
    const res = await fetch(`../admin/functions/get_booked_slots.php?date=${date}&item_id=${slotPickerStateEqF.itemId}&type=${slotPickerStateEqF.type}`);
    const data = await res.json();
    const slots = Array.isArray(data.slots)? data.slots:[];
    byTime = Object.fromEntries(slots.map(s=>[s.time,s]));
        if (slots.length===0) empty.classList.remove('hidden');
	}catch(e){ console.error(e); }

	const label = (t)=>{ const [h,m] = t.split(':').map(Number); const ampm = h>=12?'PM':'AM'; const h12=((h+11)%12)+1; return `${h12}:${String(m).padStart(2,'0')} ${ampm}`; };

	times.forEach((t)=>{
		const div = document.createElement('div');
    const info = (typeof byTime!=='undefined' && byTime[label(t)]) ? byTime[label(t)] : {available:0, stock:0, state:'available'};
    const isFull = info.state==='full' || info.available<=0;
    const isPartial = info.state==='partial';
    div.textContent = info.stock>0 ? `${label(t)} (${info.available}/${info.stock} available)` : `${label(t)} (Available)`;
    div.className = isFull ? 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-red-200 text-red-700 cursor-not-allowed'
                           : isPartial ? 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-yellow-100 text-yellow-700 cursor-pointer'
                                       : 'px-2 py-1.5 text-center rounded-md text-xs font-medium bg-green-100 text-green-700 border border-green-200 cursor-pointer';
    if (!isFull){
        div.addEventListener('click', ()=>{
            // fill confirm modal values
            const [hh,mm]=t.split(':').map(Number); const endMin = hh*60+mm+30; const eh = Math.floor(endMin/60), em=endMin%60;
            const endStr = `${String(eh).padStart(2,'0')}:${String(em).padStart(2,'0')}`;
            document.getElementById('confDateValEqF').value = date;
            document.getElementById('confStartValEqF').value = t;
            document.getElementById('confEndValEqF').value = endStr;
            document.getElementById('confItemNameEqF').textContent = bookingForEl.textContent.replace(/^for\s+/i,'');
            document.getElementById('confDateEqF').textContent = date;
            document.getElementById('confStartEqF').textContent = label(t);
            document.getElementById('confEndEqF').textContent = label(endStr);
            document.getElementById('quantityEqF').value = quantityInput.value || 1;
            document.getElementById('quantityInfoEqF').textContent = quantityInfoEl.textContent || '';
            document.getElementById('confEquipIdEqF').value = equipmentIdInput.value;
            closeSlotPickerEqF();
            document.getElementById('confirmModalEqF').classList.remove('hidden');
            document.getElementById('confirmModalEqF').classList.add('flex');
        });
    }
		grid.appendChild(div);
	});
}

// Confirm modal handlers
document.getElementById('closeConfirmEqF').addEventListener('click', ()=>{
  document.getElementById('confirmModalEqF').classList.add('hidden');
  document.getElementById('confirmModalEqF').classList.remove('flex');
});

document.getElementById('saveBookingConfirmEqF').addEventListener('click', ()=>{
  const equipment_id = document.getElementById('confEquipIdEqF').value || equipmentIdInput.value;
  const purpose = (document.getElementById('purposeEqF').value || '').trim();
  let quantity = parseInt(document.getElementById('quantityEqF').value || '1');
  const available = parseInt(availableQuantityInput.value || '0');
  const from = document.getElementById('confDateValEqF').value;
  const start_time = document.getElementById('confStartValEqF').value;
  const end_time = document.getElementById('confEndValEqF').value;

  if (!equipment_id) return Swal.fire('Error','Missing equipment id.','error');
  if (!purpose) return Swal.fire('Hold up','Please provide a purpose/justification.','warning');
  if (!quantity || quantity < 1) quantity = 1;
  if (quantity > available) return Swal.fire('Unavailable',`Only ${available} item(s) available.`,'error');
  
  // Check terms acceptance (for slot picker modal)
  const acceptTermsCheckbox = document.getElementById('acceptTerms');
  if (!acceptTermsCheckbox || !acceptTermsCheckbox.checked) {
    return Swal.fire('Terms Required', 'You must accept the borrowing terms and conditions before submitting.', 'error');
  }

  const toMinutes = (t)=>{ const [h,m]=(t||'').split(':'); return isNaN(parseInt(h))?null:(parseInt(h)*60+parseInt(m||'0')); };
  const within = (m)=> m!==null && m>=7*60+30 && m<=17*60+30;
  const s=toMinutes(start_time), e=toMinutes(end_time);
  if (s===null || e===null || e<=s) return Swal.fire('Invalid time','End must be after start.','error');
  if (!within(s) || !within(e)) return Swal.fire('Time not allowed','Bookings allowed 7:30 AM–5:30 PM.','error');

  const payload = { equipment_id, type: 'single', purpose, quantity, from, start_time, end_time };
  const btn = document.getElementById('saveBookingConfirmEqF');
  const original = btn.innerHTML; btn.disabled=true; btn.innerHTML='<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full mr-2"></span>Processing...';
  fetch('functions/save_booking.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) })
    .then(r=>r.json())
    .then(data=>{
      btn.disabled=false; btn.innerHTML=original;
      if (data.success){
        Swal.fire({icon:'success',title:'Booking saved!',timer:1500,showConfirmButton:false});
        document.getElementById('confirmModalEqF').classList.add('hidden');
        setTimeout(()=>location.reload(),1600);
      } else {
        Swal.fire('Error', data.message || 'Failed to save booking.','error');
      }
    })
    .catch(err=>{ btn.disabled=false; btn.innerHTML=original; console.error(err); Swal.fire('Error','Request failed. Please try again.','error'); });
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
