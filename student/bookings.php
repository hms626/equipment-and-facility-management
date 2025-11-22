<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['student']);
date_default_timezone_set('Asia/Manila');

// Redirect if not logged in or not a student
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

// Get current user info to match walk-in bookings
$userInfoStmt = $conn->prepare("SELECT fname, mname, lname, role, department FROM users WHERE username = ?");
$userInfoStmt->bind_param("s", $username);
$userInfoStmt->execute();
$userInfoResult = $userInfoStmt->get_result();
$userInfo = $userInfoResult->fetch_assoc();
$userInfoStmt->close();

$userFname = $userInfo['fname'] ?? '';
$userLname = $userInfo['lname'] ?? '';
$userRole = $userInfo['role'] ?? '';
$userDept = $userInfo['department'] ?? '';

// Fetch Equipment bookings for this user (student view) - Active bookings only
$eqStmt = $conn->prepare("
    SELECT 
        b.id AS booking_id,
        e.name AS item_name,
        b.created_at AS request_date,
        b.from_date AS scheduled_date,
        b.to_date,
        b.start_time,
        b.end_time,
        b.approved_at,
        b.returned_at,
        b.status,
        b.equipment_status,
        b.quantity,
        b.faculty_id,
        b.faculty_approved,
        CONCAT(
            fu.fname,
            ' ',
            IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname, 1), '. '), ''),
            fu.lname
        ) AS faculty_name
    FROM equipment_bookings b
    JOIN equipment e ON b.equipment_id = e.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN users fu ON b.faculty_id = fu.id
    WHERE u.username = ? 
      AND (b.returned_at IS NULL OR b.returned_at = '')
      AND b.status NOT IN ('Cancelled', 'Rejected', 'Completed')
      AND (b.from_date >= CURDATE() OR (b.status = 'Approved' AND (b.equipment_status = 'Borrowed' OR b.equipment_status = 'Pending Return' OR b.equipment_status IS NULL OR b.equipment_status = '')))
    ORDER BY b.created_at DESC
");
if (!$eqStmt) { die("Prepare failed: " . $conn->error); }
$eqStmt->bind_param("s", $username);
$eqStmt->execute();
$eqRes = $eqStmt->get_result();
$equipmentBookings = $eqRes ? $eqRes->fetch_all(MYSQLI_ASSOC) : [];
$eqStmt->close();

// Fetch Walk-in Equipment bookings for this user (student view) - Active only
$walkinEqStmt = $conn->prepare("
    SELECT 
        w.id AS booking_id,
        e.name AS item_name,
        w.created_at AS request_date,
        w.from_date AS scheduled_date,
        w.to_date,
        w.start_time,
        w.end_time,
        NULL AS approved_at,
        w.return_time AS returned_at,
        w.status,
        w.equipment_status,
        COALESCE(w.quantity, 1) AS quantity,
        NULL AS faculty_id,
        NULL AS faculty_approved,
        NULL AS faculty_name,
        'walkin' AS booking_source
    FROM walkin_bookings w
    LEFT JOIN equipment e ON w.item_id = e.id AND w.booking_type = 'equipment'
    WHERE w.role = ? 
      AND w.fname = ? 
      AND w.lname = ?
      AND w.booking_type = 'equipment'
      AND COALESCE(w.status, '') NOT IN ('Deleted', 'Completed', 'Canceled')
      AND (w.from_date >= CURDATE() OR (w.status = 'Walk-in' AND (w.equipment_status = 'Borrowed' OR w.equipment_status = 'Pending Return' OR w.equipment_status IS NULL OR w.equipment_status = '')))
    ORDER BY w.created_at DESC
");
if ($walkinEqStmt) {
    $walkinEqStmt->bind_param("sss", $userRole, $userFname, $userLname);
    $walkinEqStmt->execute();
    $walkinEqRes = $walkinEqStmt->get_result();
    $walkinEquipmentBookings = $walkinEqRes ? $walkinEqRes->fetch_all(MYSQLI_ASSOC) : [];
    foreach ($walkinEquipmentBookings as &$wb) {
        $wb['booking_source'] = 'walkin';
    }
    $equipmentBookings = array_merge($equipmentBookings, $walkinEquipmentBookings);
    $walkinEqStmt->close();
}

// Fetch Equipment History (cancelled, rejected, returned, or past dates)
$eqHistoryStmt = $conn->prepare("
    SELECT 
        b.id AS booking_id,
        e.name AS item_name,
        b.created_at AS request_date,
        b.from_date AS scheduled_date,
        b.to_date,
        b.start_time,
        b.end_time,
        b.approved_at,
        b.returned_at,
        b.status,
        b.faculty_id,
        b.faculty_approved,
        CONCAT(
            fu.fname,
            ' ',
            IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname, 1), '. '), ''),
            fu.lname
        ) AS faculty_name
    FROM equipment_bookings b
    JOIN equipment e ON b.equipment_id = e.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN users fu ON b.faculty_id = fu.id
    WHERE u.username = ? AND (
        b.returned_at IS NOT NULL AND b.returned_at != '' OR
        b.status IN ('Cancelled', 'Rejected', 'Completed') OR
        b.from_date < CURDATE()
    )
    ORDER BY b.created_at DESC
");
if (!$eqHistoryStmt) { die("Prepare failed: " . $conn->error); }
$eqHistoryStmt->bind_param("s", $username);
$eqHistoryStmt->execute();
$eqHistoryRes = $eqHistoryStmt->get_result();
$equipmentHistory = $eqHistoryRes ? $eqHistoryRes->fetch_all(MYSQLI_ASSOC) : [];
$eqHistoryStmt->close();

// Fetch Walk-in Equipment History
$walkinEqHistoryStmt = $conn->prepare("
    SELECT 
        w.id AS booking_id,
        e.name AS item_name,
        w.created_at AS request_date,
        w.from_date AS scheduled_date,
        w.to_date,
        w.start_time,
        w.end_time,
        NULL AS approved_at,
        w.return_time AS returned_at,
        w.status,
        NULL AS faculty_id,
        NULL AS faculty_approved,
        NULL AS faculty_name,
        'walkin' AS booking_source
    FROM walkin_bookings w
    LEFT JOIN equipment e ON w.item_id = e.id AND w.booking_type = 'equipment'
    WHERE w.role = ? 
      AND w.fname = ? 
      AND w.lname = ?
      AND w.booking_type = 'equipment'
      AND (
        w.return_time IS NOT NULL AND w.return_time != '' OR
        COALESCE(w.status, '') IN ('Deleted', 'Completed', 'Canceled') OR
        w.from_date < CURDATE()
      )
    ORDER BY w.created_at DESC
");
if ($walkinEqHistoryStmt) {
    $walkinEqHistoryStmt->bind_param("sss", $userRole, $userFname, $userLname);
    $walkinEqHistoryStmt->execute();
    $walkinEqHistoryRes = $walkinEqHistoryStmt->get_result();
    $walkinEquipmentHistory = $walkinEqHistoryRes ? $walkinEqHistoryRes->fetch_all(MYSQLI_ASSOC) : [];
    foreach ($walkinEquipmentHistory as &$wb) {
        $wb['booking_source'] = 'walkin';
    }
    $equipmentHistory = array_merge($equipmentHistory, $walkinEquipmentHistory);
    $walkinEqHistoryStmt->close();
}

// Fetch Facility bookings for this user (student view) - Active bookings only
$fcStmt = $conn->prepare("
    SELECT 
        b.id AS booking_id,
        f.name AS item_name,
        b.created_at AS request_date,
        b.from_date AS scheduled_date,
        b.to_date,
        b.start_time,
        b.end_time,
        b.approved_at,
        b.status,
        b.faculty_id,
        b.faculty_approved,
        CONCAT(
            fu.fname,
            ' ',
            IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname, 1), '. '), ''),
            fu.lname
        ) AS faculty_name
    FROM facility_bookings b
    JOIN facilities f ON b.facility_id = f.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN users fu ON b.faculty_id = fu.id
    WHERE u.username = ? 
      AND b.status NOT IN ('Cancelled', 'Rejected', 'Completed')
      AND (b.from_date > CURDATE() OR (b.from_date = CURDATE() AND b.end_time > CURTIME()))
    ORDER BY b.created_at DESC
");
if (!$fcStmt) { die("Prepare failed: " . $conn->error); }
$fcStmt->bind_param("s", $username);
$fcStmt->execute();
$fcRes = $fcStmt->get_result();
$facilityBookings = $fcRes ? $fcRes->fetch_all(MYSQLI_ASSOC) : [];
$fcStmt->close();

// Fetch Walk-in Facility bookings for this user (student view) - Active only
$walkinFcStmt = $conn->prepare("
    SELECT 
        w.id AS booking_id,
        f.name AS item_name,
        w.created_at AS request_date,
        w.from_date AS scheduled_date,
        w.to_date,
        w.start_time,
        w.end_time,
        NULL AS approved_at,
        w.status,
        NULL AS faculty_id,
        NULL AS faculty_approved,
        NULL AS faculty_name,
        'walkin' AS booking_source
    FROM walkin_bookings w
    LEFT JOIN facilities f ON w.item_id = f.id AND w.booking_type = 'facility'
    WHERE w.role = ? 
      AND w.fname = ? 
      AND w.lname = ?
      AND w.booking_type = 'facility'
      AND COALESCE(w.status, '') NOT IN ('Deleted', 'Completed', 'Canceled')
      AND (w.from_date > CURDATE() OR (w.from_date = CURDATE() AND w.end_time > CURTIME()))
    ORDER BY w.created_at DESC
");
if ($walkinFcStmt) {
    $walkinFcStmt->bind_param("sss", $userRole, $userFname, $userLname);
    $walkinFcStmt->execute();
    $walkinFcRes = $walkinFcStmt->get_result();
    $walkinFacilityBookings = $walkinFcRes ? $walkinFcRes->fetch_all(MYSQLI_ASSOC) : [];
    foreach ($walkinFacilityBookings as &$wb) {
        $wb['booking_source'] = 'walkin';
    }
    $facilityBookings = array_merge($facilityBookings, $walkinFacilityBookings);
    $walkinFcStmt->close();
}

// Fetch Facility History (cancelled, rejected, or past dates)
$fcHistoryStmt = $conn->prepare("
    SELECT 
        b.id AS booking_id,
        f.name AS item_name,
        b.created_at AS request_date,
        b.from_date AS scheduled_date,
        b.to_date,
        b.start_time,
        b.end_time,
        b.approved_at,
        b.status,
        b.faculty_id,
        b.faculty_approved,
        CONCAT(
            fu.fname,
            ' ',
            IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname, 1), '. '), ''),
            fu.lname
        ) AS faculty_name
    FROM facility_bookings b
    JOIN facilities f ON b.facility_id = f.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN users fu ON b.faculty_id = fu.id
    WHERE u.username = ? AND (
        b.status IN ('Cancelled', 'Rejected', 'Completed') OR
        (b.from_date < CURDATE() OR (b.from_date = CURDATE() AND b.end_time < CURTIME()))
    )
    ORDER BY b.created_at DESC
");
if (!$fcHistoryStmt) { die("Prepare failed: " . $conn->error); }
$fcHistoryStmt->bind_param("s", $username);
$fcHistoryStmt->execute();
$fcHistoryRes = $fcHistoryStmt->get_result();
$facilityHistory = $fcHistoryRes ? $fcHistoryRes->fetch_all(MYSQLI_ASSOC) : [];
$fcHistoryStmt->close();

// Fetch Walk-in Facility History
$walkinFcHistoryStmt = $conn->prepare("
    SELECT 
        w.id AS booking_id,
        f.name AS item_name,
        w.created_at AS request_date,
        w.from_date AS scheduled_date,
        w.to_date,
        w.start_time,
        w.end_time,
        NULL AS approved_at,
        w.status,
        NULL AS faculty_id,
        NULL AS faculty_approved,
        NULL AS faculty_name,
        'walkin' AS booking_source
    FROM walkin_bookings w
    LEFT JOIN facilities f ON w.item_id = f.id AND w.booking_type = 'facility'
    WHERE w.role = ? 
      AND w.fname = ? 
      AND w.lname = ?
      AND w.booking_type = 'facility'
      AND (
        COALESCE(w.status, '') IN ('Deleted', 'Completed', 'Canceled') OR
        (w.from_date < CURDATE() OR (w.from_date = CURDATE() AND w.end_time < CURTIME()))
      )
    ORDER BY w.created_at DESC
");
if ($walkinFcHistoryStmt) {
    $walkinFcHistoryStmt->bind_param("sss", $userRole, $userFname, $userLname);
    $walkinFcHistoryStmt->execute();
    $walkinFcHistoryRes = $walkinFcHistoryStmt->get_result();
    $walkinFacilityHistory = $walkinFcHistoryRes ? $walkinFcHistoryRes->fetch_all(MYSQLI_ASSOC) : [];
    foreach ($walkinFacilityHistory as &$wb) {
        $wb['booking_source'] = 'walkin';
    }
    $facilityHistory = array_merge($facilityHistory, $walkinFacilityHistory);
    $walkinFcHistoryStmt->close();
}

if (!function_exists('getFacultyStatusBadge')) {
    function getFacultyStatusBadge(array $row): array
    {
        $requiresFaculty   = !empty($row['faculty_id']);
        $facultyStatusRaw  = strtolower(trim($row['faculty_approved'] ?? ''));
        $bookingStatusRaw  = strtolower(trim($row['status'] ?? ''));
        $cancelledStatuses = ['cancelled', 'canceled'];

        if (in_array($bookingStatusRaw, $cancelledStatuses, true)) {
            return [
                'class' => '',
                'label' => ''
            ];
        }

        $facultyDisplayName = trim($row['faculty_name'] ?? '');
        if ($facultyDisplayName === '') {
            $facultyDisplayName = 'Faculty';
        }

        if (!$requiresFaculty) {
            return [
                'class' => 'bg-gray-100 text-gray-600',
                'label' => 'Faculty approval not required'
            ];
        }

        if ($facultyStatusRaw === 'yes') {
            return [
                'class' => 'bg-green-100 text-green-700',
                'label' => 'Faculty approved (' . $facultyDisplayName . ')'
            ];
        }

        if ($facultyStatusRaw === 'no' && $bookingStatusRaw === 'rejected') {
            return [
                'class' => 'bg-red-100 text-red-700',
                'label' => 'Faculty rejected (' . $facultyDisplayName . ')'
            ];
        }

        return [
            'class' => 'bg-yellow-100 text-yellow-700',
            'label' => 'Pending faculty approval (' . $facultyDisplayName . ')'
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your Bookings | FEU Roosevelt Marikina</title>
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

  <!-- Header Bar -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">My Bookings</h1>
        <p class="text-gray-600 text-sm mt-1">View and manage your equipment and facility reservations</p>
      </div>
      <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
        </svg>
        Refresh
      </button>
    </div>
  </div>

  <!-- Tabs -->
  <div class="flex space-x-3 mb-6">
    <button onclick="switchTab('all')" id="tab-all" class="px-4 py-2 rounded-lg text-sm font-semibold transition bg-green-700 text-white">All Bookings</button>
    <button onclick="switchTab('equipment')" id="tab-equipment" class="px-4 py-2 rounded-lg text-sm font-semibold transition bg-gray-200 text-gray-700">Equipment</button>
    <button onclick="switchTab('facility')" id="tab-facility" class="px-4 py-2 rounded-lg text-sm font-semibold transition bg-gray-200 text-gray-700">Facilities</button>
    <button onclick="switchTab('history')" id="tab-history" class="px-4 py-2 rounded-lg text-sm font-semibold transition bg-gray-200 text-gray-700">History</button>
  </div>

  <div class="bg-white rounded-2xl shadow-lg overflow-x-auto">
    

    <!-- All Bookings Table -->
    <div id="table-all">
      <table class="w-full border-collapse text-sm">
        <thead class="bg-green-700 text-white sticky top-0">
          <tr>
            <th class="p-3 text-left">#</th>
            <th class="p-3 text-left">Booking ID</th>
            <th class="p-3 text-left">Type</th>
            <th class="p-3 text-left">Item/Facility Name</th>
            <th class="p-3 text-left">Date & Time of Use</th>
            <th class="p-3 text-left">Status</th>
            <th class="p-3 text-left">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <?php 
          $allBookings = array_merge($equipmentBookings, $facilityBookings);
          usort($allBookings, function($a, $b) {
              return strtotime($b['request_date']) - strtotime($a['request_date']);
          });
          $i = 1; 
          foreach($allBookings as $r): 
            $booking_type = in_array($r, $equipmentBookings) ? 'Equipment' : 'Facility';
            $date_time = date('M d, Y', strtotime($r['scheduled_date']));
            if ($booking_type === 'Facility' && !empty($r['start_time']) && !empty($r['end_time'])) {
              $date_time .= ' (' . date('h:i A', strtotime($r['start_time'])) . ' - ' . date('h:i A', strtotime($r['end_time'])) . ')';
            }
            
            // Status badge styling
            $status_lower = strtolower(trim($r['status']));
            $status_class = 'bg-gray-100 text-gray-700';
            if (in_array($status_lower, ['approved','pending','ongoing','booked'], true)) {
                $status_class = 'bg-orange-100 text-orange-700';
            } elseif (in_array($status_lower, ['rejected','cancelled','canceled','declined'], true)) {
                $status_class = 'bg-red-100 text-red-700';
            }
            $display_status = 'Booking - ' . ($status_lower === 'approved' ? 'Booked' : ucfirst($status_lower));
            $faculty_badge = getFacultyStatusBadge($r);
          ?>
          <tr class="hover:bg-gray-50">
            <td class="p-3 font-medium"><?php echo $i++; ?></td>
            <td class="p-3">#<?php echo str_pad($r['booking_id'], 6, '0', STR_PAD_LEFT); ?></td>
            <td class="p-3">
              <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $booking_type === 'Equipment' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700' ?>">
                <?= $booking_type ?>
              </span>
            </td>
            <td class="p-3">
              <div class="font-medium text-gray-900"><?php echo htmlspecialchars($r['item_name']); ?></div>
              <?php if (isset($r['booking_source']) && $r['booking_source'] === 'walkin'): ?>
                <div class="text-xs text-blue-600 font-semibold mt-1">Walk-in Booking</div>
              <?php endif; ?>
            </td>
            <td class="p-3"><?php echo $date_time; ?></td>
            <td class="p-3">
                <div class="flex flex-col gap-1">
                <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $status_class ?>">
                  <?php echo htmlspecialchars($display_status); ?>
                </span>
                <?php 
                  // Show Pending Return badge if equipment_status is Pending Return
                  if ($booking_type === 'Equipment') {
                    $equipmentStatus = strtolower(trim($r['equipment_status'] ?? ''));
                    if ($equipmentStatus === 'pending return'): 
                ?>
                  <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-700 font-semibold">
                    Pending Return - Awaiting Verification
                  </span>
                <?php 
                    endif;
                  }
                ?>
                <?php if (!empty($faculty_badge['label'])): ?>
                  <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full <?= $faculty_badge['class'] ?>">
                    <?php echo htmlspecialchars($faculty_badge['label']); ?>
                  </span>
                <?php endif; ?>
              </div>
            </td>
            <td class="p-3">
              <div class="flex gap-2">
                <button onclick="viewBooking(<?= (int)$r['booking_id'] ?>)" 
                        class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm">
                  View
                </button>
                <?php 
                  // Show return button for equipment bookings that are approved/approved and borrowed
                  // Also support walk-in bookings with status 'Walk-in'
                  if ($booking_type === 'Equipment') {
                    $equipmentStatus = strtolower(trim($r['equipment_status'] ?? ''));
                    $isWalkin = isset($r['booking_source']) && $r['booking_source'] === 'walkin';
                    $canReturn = false;
                    
                    if ($isWalkin) {
                      // Walk-in bookings can be returned if status is 'Walk-in' and equipment_status allows it
                      $canReturn = ($status_lower === 'walk-in' || $status_lower === 'walkin') && 
                                   ($equipmentStatus === 'borrowed' || $equipmentStatus === 'pending return' || $equipmentStatus === '' || empty($equipmentStatus));
                    } else {
                      // Regular bookings need 'approved' status
                      $canReturn = $status_lower === 'approved' && 
                                   ($equipmentStatus === 'borrowed' || $equipmentStatus === 'pending return' || $equipmentStatus === '' || empty($equipmentStatus));
                    }
                    
                    if ($canReturn): 
                ?>
                  <button type="button"
                          class="px-3 py-1 bg-blue-500 text-white rounded-lg hover:bg-blue-600 text-sm"
                          onclick="returnEquipment(<?= (int)$r['booking_id'] ?>, '<?= $isWalkin ? 'walkin' : 'regular' ?>')">
                    Return
                  </button>
                <?php 
                    endif;
                  }
                  // Show cancel button for both pending and approved bookings
                  if (in_array($status_lower, ['pending', 'approved'])): 
                ?>
                  <button type="button"
                          class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
                          onclick="cancelBooking(<?= (int)$r['booking_id'] ?>, '<?= strtolower($booking_type) ?>')">
                    Cancel
                  </button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($allBookings)): ?>
          <tr><td colspan="7" class="text-center p-8 text-gray-500">No bookings found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Equipment Table -->
    <div id="table-equipment" style="display:none;">
      <table class="w-full border-collapse text-sm">
        <thead class="bg-green-700 text-white sticky top-0">
          <tr>
            <th class="p-3 text-left">#</th>
            <th class="p-3 text-left">Booking ID</th>
            <th class="p-3 text-left">Equipment Name</th>
            <th class="p-3 text-left">Date & Time of Use</th>
            <th class="p-3 text-left">Status</th>
            <th class="p-3 text-left">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <?php $i=1; foreach($equipmentBookings as $r): 
            $date_time = date('M d, Y', strtotime($r['scheduled_date']));
            
            // Status badge styling
            $status_lower = strtolower(trim($r['status']));
            $status_class = 'bg-gray-100 text-gray-700';
            if (in_array($status_lower, ['approved','pending','ongoing','booked'], true)) {
                $status_class = 'bg-orange-100 text-orange-700';
            } elseif (in_array($status_lower, ['rejected','cancelled','canceled','declined'], true)) {
                $status_class = 'bg-red-100 text-red-700';
            }
            $display_status = 'Booking - ' . ($status_lower === 'approved' ? 'Booked' : ucfirst($status_lower));
            $faculty_badge = getFacultyStatusBadge($r);
          ?>
          <tr class="hover:bg-gray-50">
            <td class="p-3 font-medium"><?php echo $i++; ?></td>
            <td class="p-3">#<?php echo str_pad($r['booking_id'], 6, '0', STR_PAD_LEFT); ?></td>
            <td class="p-3">
              <div class="font-medium text-gray-900"><?php echo htmlspecialchars($r['item_name']); ?></div>
              <?php if (isset($r['booking_source']) && $r['booking_source'] === 'walkin'): ?>
                <div class="text-xs text-blue-600 font-semibold mt-1">Walk-in Booking</div>
              <?php endif; ?>
            </td>
            <td class="p-3"><?php echo $date_time; ?></td>
            <td class="p-3">
              <div class="flex flex-col gap-1">
                <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $status_class ?>">
                  <?php echo htmlspecialchars($display_status); ?>
                </span>
                <?php 
                  // Show Pending Return badge if equipment_status is Pending Return
                  $equipmentStatus = strtolower(trim($r['equipment_status'] ?? ''));
                  if ($equipmentStatus === 'pending return'): 
                ?>
                  <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-700 font-semibold">
                    Pending Return - Awaiting Verification
                  </span>
                <?php endif; ?>
                <?php if (!empty($faculty_badge['label'])): ?>
                  <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full <?= $faculty_badge['class'] ?>">
                    <?php echo htmlspecialchars($faculty_badge['label']); ?>
                  </span>
                <?php endif; ?>
              </div>
            </td>
            <td class="p-3">
              <div class="flex gap-2">
                <button onclick="viewBooking(<?= (int)$r['booking_id'] ?>)" 
                        class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm">
                  View
                </button>
                <?php 
                  $bookingStatusLower = strtolower(trim($r['status'] ?? ''));
                  $equipmentStatus = strtolower(trim($r['equipment_status'] ?? ''));
                  // Show return button for approved bookings that are borrowed or pending return
                  // Also support walk-in bookings
                  $isWalkin = isset($r['booking_source']) && $r['booking_source'] === 'walkin';
                  $canReturn = false;
                  
                  if ($isWalkin) {
                    // Walk-in bookings can be returned if status is 'Walk-in' and equipment_status allows it
                    $canReturn = ($bookingStatusLower === 'walk-in' || $bookingStatusLower === 'walkin') && 
                                 ($equipmentStatus === 'borrowed' || $equipmentStatus === 'pending return' || $equipmentStatus === '' || empty($equipmentStatus));
                  } else {
                    // Regular bookings need 'approved' status
                    $canReturn = $bookingStatusLower === 'approved' && 
                                 ($equipmentStatus === 'borrowed' || $equipmentStatus === 'pending return' || $equipmentStatus === '' || empty($equipmentStatus));
                  }
                  
                  if ($canReturn): 
                    $isWalkin = isset($r['booking_source']) && $r['booking_source'] === 'walkin';
                ?>
                  <button type="button"
                          class="px-3 py-1 bg-blue-500 text-white rounded-lg hover:bg-blue-600 text-sm"
                          onclick="returnEquipment(<?= (int)$r['booking_id'] ?>, '<?= $isWalkin ? 'walkin' : 'regular' ?>')">
                    Return
                  </button>
                <?php endif; ?>
                <?php 
                  // Show cancel button for both pending and approved bookings
                  if (in_array($bookingStatusLower, ['pending', 'approved'])): 
                ?>
                  <button type="button"
                          class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
                          onclick="cancelBooking(<?= (int)$r['booking_id'] ?>, 'equipment')">
                    Cancel
                  </button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($equipmentBookings)): ?>
          <tr><td colspan="6" class="text-center p-8 text-gray-500">No equipment bookings.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Facility Table -->
    <div id="table-facility" style="display:none;">
      <table class="w-full border-collapse text-sm">
        <thead class="bg-green-700 text-white sticky top-0">
          <tr>
            <th class="p-3 text-left">#</th>
            <th class="p-3 text-left">Booking ID</th>
            <th class="p-3 text-left">Facility Name</th>
            <th class="p-3 text-left">Date & Time of Use</th>
            <th class="p-3 text-left">Status</th>
            <th class="p-3 text-left">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <?php $i=1; foreach($facilityBookings as $r): 
            $date_time = date('M d, Y', strtotime($r['scheduled_date']));
            if (!empty($r['start_time']) && !empty($r['end_time'])) {
              $date_time .= ' (' . date('h:i A', strtotime($r['start_time'])) . ' - ' . date('h:i A', strtotime($r['end_time'])) . ')';
            }
            
            // Status badge styling
            $status_lower = strtolower(trim($r['status']));
            $status_class = 'bg-gray-100 text-gray-700';
            if (in_array($status_lower, ['approved','pending','ongoing','booked'], true)) {
                $status_class = 'bg-orange-100 text-orange-700';
            } elseif (in_array($status_lower, ['rejected','cancelled','canceled','declined'], true)) {
                $status_class = 'bg-red-100 text-red-700';
            }
            $display_status = 'Booking - ' . ($status_lower === 'approved' ? 'Booked' : ucfirst($status_lower));
            $faculty_badge = getFacultyStatusBadge($r);
          ?>
          <tr class="hover:bg-gray-50">
            <td class="p-3 font-medium"><?php echo $i++; ?></td>
            <td class="p-3">#<?php echo str_pad($r['booking_id'], 6, '0', STR_PAD_LEFT); ?></td>
            <td class="p-3">
              <div class="font-medium text-gray-900"><?php echo htmlspecialchars($r['item_name']); ?></div>
              <?php if (isset($r['booking_source']) && $r['booking_source'] === 'walkin'): ?>
                <div class="text-xs text-blue-600 font-semibold mt-1">Walk-in Booking</div>
              <?php endif; ?>
            </td>
            <td class="p-3"><?php echo $date_time; ?></td>
            <td class="p-3">
              <div class="flex flex-col gap-1">
                <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $status_class ?>">
                  <?php echo htmlspecialchars($display_status); ?>
                </span>
                <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full <?= $faculty_badge['class'] ?>">
                  <?php echo htmlspecialchars($faculty_badge['label']); ?>
                </span>
              </div>
            </td>
            <td class="p-3">
              <div class="flex gap-2">
                <button onclick="viewBooking(<?= (int)$r['booking_id'] ?>)" 
                        class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm">
                  View
                </button>
                <?php 
                  $bookingStatusLower = strtolower(trim($r['status'] ?? ''));
                  // Show cancel button for both pending and approved bookings
                  if (in_array($bookingStatusLower, ['pending', 'approved'])): 
                ?>
                  <button type="button"
                          class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
                          onclick="cancelBooking(<?= (int)$r['booking_id'] ?>, 'facility')">
                    Cancel
                  </button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($facilityBookings)): ?>
          <tr><td colspan="6" class="text-center p-8 text-gray-500">No facility bookings.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- History Table -->
    <div id="table-history" style="display:none;">
      <table class="w-full border-collapse text-sm">
        <thead class="bg-green-700 text-white sticky top-0">
          <tr>
            <th class="p-3 text-left">#</th>
            <th class="p-3 text-left">Booking ID</th>
            <th class="p-3 text-left">Type</th>
            <th class="p-3 text-left">Item/Facility Name</th>
            <th class="p-3 text-left">Date & Time of Use</th>
            <th class="p-3 text-left">Status</th>
            <th class="p-3 text-left">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <?php 
          $allHistory = array_merge($equipmentHistory, $facilityHistory);
          usort($allHistory, function($a, $b) {
              return strtotime($b['request_date']) - strtotime($a['request_date']);
          });
          $i = 1; 
          foreach($allHistory as $r): 
            $booking_type = in_array($r, $equipmentHistory) ? 'Equipment' : 'Facility';
            $date_time = date('M d, Y', strtotime($r['scheduled_date']));
            if ($booking_type === 'Facility' && !empty($r['start_time']) && !empty($r['end_time'])) {
              $date_time .= ' (' . date('h:i A', strtotime($r['start_time'])) . ' - ' . date('h:i A', strtotime($r['end_time'])) . ')';
            }
            
            // Status badge styling
            $status_lower = strtolower(trim($r['status']));
            $status_class = 'bg-gray-100 text-gray-700';
            if (in_array($status_lower, ['approved','pending','ongoing','booked'], true)) {
                $status_class = 'bg-orange-100 text-orange-700';
            } elseif (in_array($status_lower, ['rejected','cancelled','canceled','declined'], true)) {
                $status_class = 'bg-red-100 text-red-700';
            }
            $display_status = 'Booking - ' . ($status_lower === 'approved' ? 'Booked' : ucfirst($status_lower));
            $faculty_badge = getFacultyStatusBadge($r);
          ?>
          <tr class="hover:bg-gray-50">
            <td class="p-3 font-medium"><?php echo $i++; ?></td>
            <td class="p-3">#<?php echo str_pad($r['booking_id'], 6, '0', STR_PAD_LEFT); ?></td>
            <td class="p-3">
              <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $booking_type === 'Equipment' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700' ?>">
                <?= $booking_type ?>
              </span>
            </td>
            <td class="p-3">
              <div class="font-medium text-gray-900"><?php echo htmlspecialchars($r['item_name']); ?></div>
              <?php if (isset($r['booking_source']) && $r['booking_source'] === 'walkin'): ?>
                <div class="text-xs text-blue-600 font-semibold mt-1">Walk-in Booking</div>
              <?php endif; ?>
            </td>
            <td class="p-3"><?php echo $date_time; ?></td>
            <td class="p-3">
              <div class="flex flex-col gap-1">
                <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $status_class ?>">
                  <?php echo htmlspecialchars($display_status); ?>
                </span>
                <?php if (!empty($faculty_badge['label'])): ?>
                  <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full <?= $faculty_badge['class'] ?>">
                    <?php echo htmlspecialchars($faculty_badge['label']); ?>
                  </span>
                <?php endif; ?>
              </div>
            </td>
            <td class="p-3">
              <button onclick="viewBooking(<?= (int)$r['booking_id'] ?>)" 
                      class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm">
                View
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(empty($allHistory)): ?>
          <tr><td colspan="7" class="text-center p-8 text-gray-500">No history found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>

<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
lucide.createIcons();

// Ensure functions are globally accessible
window.viewBooking = function(id) {
  // Try regular booking first, then walk-in if not found
  fetch(`functions/get_booking_details.php?id=${id}`)
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        const booking = data.booking;
        handleBookingView(booking);
      } else {
        // Try walk-in booking
        fetch(`../admin/functions/get_walkin_booking.php?id=${id}`)
          .then(response => response.json())
          .then(walkinData => {
            if (walkinData.success) {
              const walkinBooking = walkinData.booking;
              // Transform walk-in booking to match regular booking format
              walkinBooking.booking_type = walkinBooking.booking_type === 'equipment' ? 'Equipment' : 'Facility';
              walkinBooking.booking_source = 'walkin';
              handleBookingView(walkinBooking);
            } else {
              Swal.fire('Error', 'Failed to load booking details', 'error');
            }
          })
          .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error', 'Failed to load booking details', 'error');
          });
      }
    })
    .catch(error => {
      console.error('Error:', error);
      Swal.fire('Error', 'Failed to load booking details', 'error');
    });
};

window.handleBookingView = function(booking) {
        
        // Format date display
        let dateDisplay = '';
        if (booking.from_date && booking.from_date !== '0000-00-00') {
          dateDisplay = new Date(booking.from_date).toLocaleDateString();
          if (booking.to_date && booking.to_date !== '0000-00-00' && booking.to_date !== booking.from_date) {
            dateDisplay += ' - ' + new Date(booking.to_date).toLocaleDateString();
          }
        } else if (booking.booking_date && booking.booking_date !== '0000-00-00') {
          dateDisplay = new Date(booking.booking_date).toLocaleDateString();
        }

        // Format time display
        let timeDisplay = '';
        if (booking.start_time && booking.start_time !== '00:00:00') {
          timeDisplay = booking.start_time.substring(0, 5);
          if (booking.end_time && booking.end_time !== '00:00:00') {
            timeDisplay += ' - ' + booking.end_time.substring(0, 5);
          }
        }

        // Create comprehensive HTML content
        const requiresFaculty = Boolean(booking.faculty_id);
        const facultyStatusRaw = (booking.faculty_approved || '').trim().toLowerCase();
        const bookingStatusRaw = (booking.status || '').trim().toLowerCase();
        const cancelledStatuses = ['cancelled', 'canceled'];
        const facultyDisplayName = (booking.faculty_name && booking.faculty_name.trim() !== '')
          ? booking.faculty_name
          : 'Faculty';

        let facultyBadgeClass = 'bg-gray-100 text-gray-600';
        let facultyLabelText = 'Faculty approval not required';

        if (requiresFaculty) {
          if (cancelledStatuses.includes(bookingStatusRaw)) {
            facultyBadgeClass = '';
            facultyLabelText = '';
          } else if (facultyStatusRaw === 'yes') {
            facultyBadgeClass = 'bg-green-100 text-green-700';
            facultyLabelText = `Faculty approved (${facultyDisplayName})`;
          } else if (facultyStatusRaw === 'no' && bookingStatusRaw === 'rejected') {
            facultyBadgeClass = 'bg-red-100 text-red-700';
            facultyLabelText = `Faculty rejected (${facultyDisplayName})`;
          } else {
            facultyBadgeClass = 'bg-yellow-100 text-yellow-700';
            facultyLabelText = `Pending faculty approval (${facultyDisplayName})`;
          }
        }

        const facultyStatusHtml = facultyBadgeClass === ''
          ? ''
          : `
          <div class="flex justify-between">
            <span class="font-medium text-gray-600">Faculty Status:</span>
            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${facultyBadgeClass}">
              ${facultyLabelText}
            </span>
          </div>
        `;

        let content = `
          <div class="text-left space-y-6">
            <!-- Booking Header -->
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
              <h3 class="text-xl font-bold text-green-800 mb-2">${booking.booking_type} Booking #${booking.id}</h3>
              <p class="text-green-700 text-sm">${booking.booking_type} Reservation</p>
            </div>
            
            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <!-- Left Column: Booking Information -->
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                  </svg>
                  Booking Information
                </h4>
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Booking ID:</span>
                    <span class="text-gray-900">#${booking.id}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Date:</span>
                    <span class="text-gray-900">${dateDisplay || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Time:</span>
                    <span class="text-gray-900">${timeDisplay || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Type:</span>
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${
                      booking.booking_type === 'Equipment' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700'
                    }">${booking.booking_type || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Status:</span>
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${
                      booking.status === 'Approved' ? 'bg-green-100 text-green-700' :
                      booking.status === 'Pending' ? 'bg-yellow-100 text-yellow-700' :
                      booking.status === 'Rejected' ? 'bg-red-100 text-red-700' :
                      'bg-gray-100 text-gray-700'
                    }">${booking.status || 'Not specified'}</span>
                  </div>
                  ${facultyStatusHtml}
                </div>
              </div>

              <!-- Right Column: Your Information -->
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                  </svg>
                  Your Information
                </h4>
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Name:</span>
                    <span class="text-gray-900">${booking.requester || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Role:</span>
                    <span class="text-gray-900">${booking.role || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Department:</span>
                    <span class="text-gray-900">${booking.department || 'Not specified'}</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Item Information -->
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
                ${booking.booking_type} Details
              </h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="flex justify-between">
                  <span class="font-medium text-gray-600">Item:</span>
                  <span class="text-gray-900">${booking.item_name || 'Not specified'}</span>
                </div>
                ${booking.purpose ? `
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Purpose:</span>
                    <span class="text-gray-900">${booking.purpose}</span>
                  </div>
                ` : ''}
                ${booking.booking_type === 'Equipment' && booking.quantity ? `
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Quantity:</span>
                    <span class="text-gray-900">${booking.quantity}</span>
                  </div>
                ` : ''}
                ${booking.booking_type === 'Facility' && booking.capacity ? `
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Capacity:</span>
                    <span class="text-gray-900">${booking.capacity} people</span>
                  </div>
                ` : ''}
              </div>
            </div>
          </div>
        `;

        Swal.fire({
          title: 'Booking Details',
          html: content,
          width: '900px',
          showCloseButton: true,
          showConfirmButton: false,
          customClass: {
            popup: 'text-left'
          }
        });
};

window.returnEquipment = async function(bookingId, bookingSource = null) {
  // Fetch booking details - use bookingSource if provided to avoid unnecessary 404s
  try {
    let data = null;
    let isWalkin = false;
    
    // If booking_source is provided, use it directly
    if (bookingSource === 'walkin') {
      isWalkin = true;
      // Fetch walk-in booking directly
      try {
        const response = await fetch(`../admin/functions/get_walkin_booking.php?id=${bookingId}`);
        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }
        data = await response.json();
      } catch (fetchError) {
        console.error('Error fetching walk-in booking:', fetchError);
        Swal.fire('Error', 'Failed to load walk-in booking details', 'error');
        return;
      }
    } else {
      // Try regular booking first
      try {
        const response = await fetch(`functions/get_booking_details.php?id=${bookingId}`);
        if (response.ok) {
          data = await response.json();
        } else if (response.status === 404) {
          // If 404, try walk-in booking
          const walkinResponse = await fetch(`../admin/functions/get_walkin_booking.php?id=${bookingId}`);
          if (walkinResponse.ok) {
            data = await walkinResponse.json();
            isWalkin = data.success;
          } else {
            throw new Error('Booking not found');
          }
        } else {
          throw new Error(`HTTP error! status: ${response.status}`);
        }
      } catch (fetchError) {
        console.error('Error fetching booking:', fetchError);
        // If regular booking fails, try walk-in as fallback
        if (!data || !data.success) {
          try {
            const walkinResponse = await fetch(`../admin/functions/get_walkin_booking.php?id=${bookingId}`);
            if (walkinResponse.ok) {
              data = await walkinResponse.json();
              isWalkin = data.success;
            }
          } catch (walkinError) {
            console.error('Error fetching walk-in booking:', walkinError);
          }
        }
      }
    }
    
    if (!data || !data.success || !data.booking) {
      Swal.fire('Error', 'Failed to load booking details', 'error');
      return;
    }
    
    const booking = data.booking;
    booking.booking_source = isWalkin ? 'walkin' : 'regular';
    
    // For walk-in bookings, check if return_time is set but status is still 'Walk-in' (pending return)
    // For regular bookings, check equipment_status
    let isPendingReturn = false;
    if (isWalkin) {
      // Walk-in booking: pending return if return_time is set but status is still 'Walk-in'
      const status = (booking.status || '').toLowerCase();
      const hasReturnTime = booking.return_time && booking.return_time !== '0000-00-00 00:00:00' && booking.return_time !== '';
      isPendingReturn = (status === 'walk-in' || status === 'walkin') && hasReturnTime;
      // Also check if equipment_status exists and indicates pending return
      if (!isPendingReturn && booking.equipment_status) {
        isPendingReturn = (booking.equipment_status || '').toLowerCase() === 'pending return';
      }
    } else {
      // Regular booking: check equipment_status
      isPendingReturn = (booking.equipment_status || '').toLowerCase() === 'pending return';
    }
    
    const borrowedQty = parseInt(booking.quantity || 1, 10);
    const currentReturnTime = booking.return_time || '';
    
    // Format return time for datetime-local input (YYYY-MM-DDTHH:mm)
    let returnTimeValue = '';
    if (currentReturnTime && currentReturnTime !== '0000-00-00 00:00:00' && currentReturnTime !== '') {
      // Try to parse the return time
      const dt = new Date(currentReturnTime.replace(' ', 'T'));
      if (!isNaN(dt.getTime())) {
        returnTimeValue = dt.toISOString().slice(0, 16);
      }
    }
    if (!returnTimeValue) {
      // Default to current date/time
      returnTimeValue = new Date().toISOString().slice(0, 16);
    }
    
    // Build modal HTML
    const pendingBadge = isPendingReturn 
      ? '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700 ml-2">Pending Return - Awaiting Admin Verification</span>' 
      : '';
    
    const modalHtml = `
      <div class="bg-white rounded-lg border border-gray-200 p-4 ${isPendingReturn ? 'border-yellow-300 bg-yellow-50' : ''}">
        <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
          Return Items
          ${pendingBadge}
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
          <div>
            <label class="block text-sm font-medium mb-1" for="return-qty-${bookingId}">Quantity to return</label>
            <input type="number" id="return-qty-${bookingId}" min="1" max="${borrowedQty}" value="${borrowedQty}" class="w-full border rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-green-500" />
            <p class="mt-1 text-xs text-gray-500">${isPendingReturn ? 'Remaining to return: ' : 'Borrowed: '}${borrowedQty}</p>
          </div>
          <div>
            <label class="block text-sm font-medium mb-1" for="return-status-${bookingId}">Mark as</label>
            <select id="return-status-${bookingId}" class="w-full border rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-green-500">
              <option value="Returned">Returned</option>
            </select>
          </div>
          <div class="md:col-span-2">
            <label class="block text-sm font-medium mb-1" for="return-time-${bookingId}">Return time</label>
            <input type="datetime-local" id="return-time-${bookingId}" value="${returnTimeValue}" class="w-full border rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-green-500" />
          </div>
        </div>
        <p class="mt-2 text-xs text-gray-500">Mark items as returned. Admin will verify the return and update inventory.</p>
      </div>
    `;
    
    const { value: formValues } = await Swal.fire({
      title: isPendingReturn ? 'Edit Return Request' : 'Return Equipment',
      html: modalHtml,
      width: '600px',
      showCancelButton: true,
      confirmButtonText: 'Apply Return',
      cancelButtonText: 'Cancel',
      confirmButtonColor: '#16a34a',
      cancelButtonColor: '#6b7280',
      customClass: {
        popup: 'text-left'
      },
      preConfirm: () => {
        const qty = parseInt(document.getElementById(`return-qty-${bookingId}`).value || '0', 10);
        const returnTime = document.getElementById(`return-time-${bookingId}`).value;
        
        if (!qty || qty < 1) {
          Swal.showValidationMessage('Please enter a valid quantity (at least 1)');
          return false;
        }
        if (qty > borrowedQty) {
          Swal.showValidationMessage(`You can return at most ${borrowedQty} item(s)`);
          return false;
        }
        if (!returnTime) {
          Swal.showValidationMessage('Please select a return time');
          return false;
        }
        
        return {
          return_qty: qty,
          return_time: returnTime,
          mark_status: 'Returned'
        };
      }
    });
    
    if (!formValues) return;
    
    // Submit return request
    const formData = new URLSearchParams();
    formData.append('booking_id', bookingId);
    formData.append('return_qty', formValues.return_qty);
    formData.append('return_time', formValues.return_time);
    formData.append('mark_status', formValues.mark_status);
    formData.append('booking_source', booking.booking_source || 'regular');
    
    const submitResponse = await fetch('functions/return_equipment.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      body: formData.toString()
    });
    
    // Check if response is OK
    if (!submitResponse.ok) {
      const errorText = await submitResponse.text();
      console.error('Server error:', submitResponse.status, errorText);
      Swal.fire('Error', `Server error (${submitResponse.status}). Please try again or contact support.`, 'error');
      return;
    }
    
    // Try to parse JSON
    let result;
    try {
      const responseText = await submitResponse.text();
      result = JSON.parse(responseText);
    } catch (parseError) {
      console.error('JSON parse error:', parseError);
      Swal.fire('Error', 'Invalid response from server. Please try again or contact support.', 'error');
      return;
    }
    
    if (result.success) {
      Swal.fire({
        title: isPendingReturn ? 'Return Request Updated' : 'Return Request Submitted',
        text: result.message || (isPendingReturn ? 'Return request updated. Waiting for admin verification.' : 'Return request submitted. Waiting for admin verification.'),
        icon: 'success',
        confirmButtonColor: '#16a34a'
      }).then(() => {
        // Reload the page to show updated booking status
        window.location.reload();
      });
    } else {
      Swal.fire('Error', result.message || 'Failed to submit return request', 'error');
    }
    
  } catch (error) {
    console.error('Error:', error);
    Swal.fire('Error', 'Failed to process return request: ' + (error.message || 'Unknown error'), 'error');
  }
};

window.cancelBooking = function(id, type) {
  Swal.fire({
    title: 'Cancel Booking',
    text: 'Are you sure you want to cancel this booking?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Yes, cancel it',
    cancelButtonText: 'Keep booking'
  }).then(result => {
    if (!result.isConfirmed) {
      return;
    }

    const params = new URLSearchParams({
      id: String(id),
      booking_type: type
    });

    fetch('functions/cancel_booking.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      body: params.toString()
    })
      .then(resp => resp.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            title: 'Cancelled',
            text: data.message || 'Booking has been cancelled.',
            icon: 'success',
            confirmButtonColor: '#16a34a'
          }).then(() => {
            window.location.href = 'bookings.php';
          });
        } else {
          Swal.fire('Error', data.message || 'Failed to cancel booking.', 'error');
        }
      })
      .catch(() => {
        Swal.fire('Error', 'Failed to cancel booking.', 'error');
      });
  });
}

function switchTab(which){
  const all = document.getElementById('table-all');
  const eq = document.getElementById('table-equipment');
  const fc = document.getElementById('table-facility');
  const hist = document.getElementById('table-history');
  const tall = document.getElementById('tab-all');
  const teq = document.getElementById('tab-equipment');
  const tfc = document.getElementById('tab-facility');
  const thist = document.getElementById('tab-history');
  
  // Hide all tables
  if (all) all.style.display = 'none';
  if (eq) eq.style.display = 'none';
  if (fc) fc.style.display = 'none';
  if (hist) hist.style.display = 'none';
  
  // Reset all tab buttons
  if (tall) {
    tall.classList.remove('bg-green-700','text-white');
    tall.classList.add('bg-gray-200','text-gray-700');
  }
  if (teq) {
    teq.classList.remove('bg-green-700','text-white');
    teq.classList.add('bg-gray-200','text-gray-700');
  }
  if (tfc) {
    tfc.classList.remove('bg-green-700','text-white');
    tfc.classList.add('bg-gray-200','text-gray-700');
  }
  if (thist) {
    thist.classList.remove('bg-green-700','text-white');
    thist.classList.add('bg-gray-200','text-gray-700');
  }
  
  // Show selected table and activate tab
  if (which === 'all') {
    if (all) all.style.display = '';
    if (tall) {
      tall.classList.add('bg-green-700','text-white');
      tall.classList.remove('bg-gray-200','text-gray-700');
    }
  } else if (which === 'equipment') {
    if (eq) eq.style.display = '';
    if (teq) {
      teq.classList.add('bg-green-700','text-white');
      teq.classList.remove('bg-gray-200','text-gray-700');
    }
  } else if (which === 'facility') {
    if (fc) fc.style.display = '';
    if (tfc) {
      tfc.classList.add('bg-green-700','text-white');
      tfc.classList.remove('bg-gray-200','text-gray-700');
    }
  } else if (which === 'history') {
    if (hist) hist.style.display = '';
    if (thist) {
      thist.classList.add('bg-green-700','text-white');
      thist.classList.remove('bg-gray-200','text-gray-700');
    }
  }
}
</script>
</body>
</html>
