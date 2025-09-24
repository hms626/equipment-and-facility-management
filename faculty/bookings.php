<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
date_default_timezone_set('Asia/Manila');

// Redirect if not logged in or not a faculty
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

// Fetch Equipment bookings for this user (faculty view)
$eqStmt = $conn->prepare("SELECT b.id AS booking_id, e.name AS item_name, b.created_at AS request_date, b.from_date AS scheduled_date, b.approved_at, b.returned_at, b.status FROM equipment_bookings b JOIN equipment e ON b.equipment_id=e.id JOIN users u ON b.user_id=u.id WHERE u.username=? ORDER BY b.created_at DESC");
if (!$eqStmt) { die("Prepare failed: " . $conn->error); }
$eqStmt->bind_param("s", $username);
$eqStmt->execute();
$eqRes = $eqStmt->get_result();
$equipmentBookings = $eqRes ? $eqRes->fetch_all(MYSQLI_ASSOC) : [];
$eqStmt->close();

// Fetch Facility bookings for this user (faculty view)
$fcStmt = $conn->prepare("SELECT b.id AS booking_id, f.name AS item_name, b.created_at AS request_date, b.from_date AS scheduled_date, b.start_time, b.end_time, b.approved_at, b.status FROM facility_bookings b JOIN facilities f ON b.facility_id=f.id JOIN users u ON b.user_id=u.id WHERE u.username=? ORDER BY b.created_at DESC");
if (!$fcStmt) { die("Prepare failed: " . $conn->error); }
$fcStmt->bind_param("s", $username);
$fcStmt->execute();
$fcRes = $fcStmt->get_result();
$facilityBookings = $fcRes ? $fcRes->fetch_all(MYSQLI_ASSOC) : [];
$fcStmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Faculty Bookings | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">

  <?php if (isset($_SESSION['success'])): ?>
    <div class="bg-green-100 text-green-700 px-4 py-2 rounded mb-4">
      <?= $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
  <?php endif; ?>
  <?php if (isset($_SESSION['error'])): ?>
    <div class="bg-red-100 text-red-700 px-4 py-2 rounded mb-4">
      <?= $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
  <?php endif; ?>

  <!-- Top Bar -->
  <div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-green-700">Faculty Bookings</h1>
  </div>

  <div class="bg-white rounded-xl shadow p-5 overflow-x-auto">
    <div class="mb-4">
      <button onclick="switchTab('equipment')" id="tab-equipment" class="px-3 py-1 rounded bg-green-700 text-white mr-2">Equipment Bookings</button>
      <button onclick="switchTab('facility')" id="tab-facility" class="px-3 py-1 rounded bg-gray-200 text-gray-700">Facility Bookings</button>
    </div>
    

    <!-- Equipment Table -->
    <div id="table-equipment">
      <table class="w-full table-auto border-collapse">
        <thead>
          <tr class="bg-green-100 text-left">
            <th class="p-3">#</th>
            <th class="p-3">Item</th>
            <th class="p-3">Request Date</th>
            <th class="p-3">Scheduled Date</th>
            <th class="p-3">Approval Time</th>
            <th class="p-3">Date Returned</th>
            <th class="p-3">Time Returned</th>
            <th class="p-3">Status</th>
            <th class="p-3">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $i=1; foreach($equipmentBookings as $r): ?>
          <tr class="border-b hover:bg-gray-50">
            <td class="p-3"><?php echo $i++; ?></td>
            <td class="p-3"><?php echo htmlspecialchars($r['item_name']); ?></td>
            <td class="p-3"><?php echo date('F j, Y', strtotime($r['request_date'])); ?></td>
            <td class="p-3"><?php echo date('F j, Y', strtotime($r['scheduled_date'])); ?></td>
            <td class="p-3"><?php echo !empty($r['approved_at']) ? date('M j, Y g:i A', strtotime($r['approved_at'])) : '—'; ?></td>
            <td class="p-3"><?php echo !empty($r['returned_at']) ? date('F j, Y', strtotime($r['returned_at'])) : '—'; ?></td>
            <td class="p-3"><?php echo !empty($r['returned_at']) ? date('g:i A', strtotime($r['returned_at'])) : '—'; ?></td>
            <td class="p-3"><span class="px-3 py-1 rounded-full bg-gray-200 text-gray-700"><?php echo htmlspecialchars($r['status']); ?></span></td>
            <td class="p-3">
              <a href="../admin/bookings/view-booking.php?id=<?php echo (int)$r['booking_id']; ?>&type=Equipment" class="px-3 py-1 bg-blue-500 text-white rounded hover:bg-blue-600 text-sm">View</a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($equipmentBookings)): ?>
          <tr><td colspan="9" class="text-center p-4 text-gray-500">No equipment bookings.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Facility Table -->
    <div id="table-facility" style="display:none;">
      <table class="w-full table-auto border-collapse">
        <thead>
          <tr class="bg-green-100 text-left">
            <th class="p-3">#</th>
            <th class="p-3">Facility</th>
            <th class="p-3">Request Date</th>
            <th class="p-3">Scheduled Date</th>
            <th class="p-3">Approval Time</th>
            <th class="p-3">Time Slot</th>
            <th class="p-3">Status</th>
            <th class="p-3">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $i=1; foreach($facilityBookings as $r): ?>
          <tr class="border-b hover:bg-gray-50">
            <td class="p-3"><?php echo $i++; ?></td>
            <td class="p-3"><?php echo htmlspecialchars($r['item_name']); ?></td>
            <td class="p-3"><?php echo date('F j, Y', strtotime($r['request_date'])); ?></td>
            <td class="p-3"><?php echo date('F j, Y', strtotime($r['scheduled_date'])); ?></td>
            <td class="p-3"><?php echo !empty($r['approved_at']) ? date('M j, Y g:i A', strtotime($r['approved_at'])) : '—'; ?></td>
            <td class="p-3"><?php echo (!empty($r['start_time']) && !empty($r['end_time'])) ? date('g:i A', strtotime($r['start_time'])) . ' - ' . date('g:i A', strtotime($r['end_time'])) : '—'; ?></td>
            <td class="p-3"><span class="px-3 py-1 rounded-full bg-gray-200 text-gray-700"><?php echo htmlspecialchars($r['status']); ?></span></td>
            <td class="p-3">
              <a href="../admin/bookings/view-booking.php?id=<?php echo (int)$r['booking_id']; ?>&type=Facility" class="px-3 py-1 bg-blue-500 text-white rounded hover:bg-blue-600 text-sm">View</a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($facilityBookings)): ?>
          <tr><td colspan="8" class="text-center p-4 text-gray-500">No facility bookings.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
function switchTab(which){
  const eq = document.getElementById('table-equipment');
  const fc = document.getElementById('table-facility');
  const teq = document.getElementById('tab-equipment');
  const tfc = document.getElementById('tab-facility');
  const showEq = which==='equipment';
  if (eq) eq.style.display = showEq ? '' : 'none';
  if (fc) fc.style.display = showEq ? 'none' : '';
  if (teq && tfc){
    if (showEq){
      teq.classList.add('bg-green-700','text-white');
      teq.classList.remove('bg-gray-200','text-gray-700');
      tfc.classList.remove('bg-green-700','text-white');
      tfc.classList.add('bg-gray-200','text-gray-700');
    } else {
      tfc.classList.add('bg-green-700','text-white');
      tfc.classList.remove('bg-gray-200','text-gray-700');
      teq.classList.remove('bg-green-700','text-white');
      teq.classList.add('bg-gray-200','text-gray-700');
    }
  }
}
</script>
</body>
</html>