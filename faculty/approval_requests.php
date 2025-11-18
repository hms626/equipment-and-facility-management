<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Redirect if not logged in or not faculty
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

// Get faculty id
$facultyStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$facultyStmt->bind_param("s", $username);
$facultyStmt->execute();
$facultyResult = $facultyStmt->get_result()->fetch_assoc();
$facultyId = $facultyResult['id'] ?? 0;
$facultyStmt->close();

// Category filter: all, equipment, facilities, history
$category = isset($_GET['category']) ? $_GET['category'] : 'all';
$validCategories = ['all', 'equipment', 'facilities', 'history'];
if (!in_array($category, $validCategories)) {
    $category = 'all';
}

// Order direction: history views show newest first, request lists show earliest first
$orderDirection = ($category === 'history') ? 'DESC' : 'ASC';

// Pagination
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Build WHERE conditions based on category
$equipmentWhere = "b.faculty_id = ? AND e.equipment_type = 'advanced'";
$facilityWhere = "f.faculty_id = ? AND f.faculty_id > 0";  // Ensure faculty_id is set

// Status filters
if ($category === 'history') {
    // History: approved, rejected, or past bookings
    $equipmentWhere .= " AND (b.status IN ('Approved', 'Rejected', 'Cancelled', 'Completed') OR b.from_date < CURDATE())";
    $facilityWhere .= " AND (f.status IN ('Approved', 'Rejected', 'Cancelled', 'Completed') OR f.from_date < CURDATE())";
} else {
    // For pending/active approvals: only show pending bookings that need approval
    // Exclude expired bookings (where usage date has passed)
    // faculty_approved enum is ('Yes','No','','') NOT NULL, so we check for 'No' or empty string
  // Treat empty/NULL status as pending (legacy rows may have empty status)
  $equipmentWhere .= " AND (b.status = 'Pending' OR b.status IS NULL OR b.status = '') AND (b.faculty_approved = '' OR b.faculty_approved = 'No' OR LOWER(TRIM(b.faculty_approved)) = 'no') AND (TIMESTAMP(COALESCE(NULLIF(b.to_date,'0000-00-00'), b.from_date), COALESCE(NULLIF(b.end_time,'00:00:00'), '23:59:59')) >= NOW())";
  $facilityWhere .= " AND (f.status = 'Pending' OR f.status IS NULL OR f.status = '') AND (f.faculty_approved = '' OR f.faculty_approved = 'No' OR LOWER(TRIM(f.faculty_approved)) = 'no') AND (TIMESTAMP(COALESCE(NULLIF(f.to_date,'0000-00-00'), f.from_date), COALESCE(NULLIF(f.end_time,'00:00:00'), '23:59:59')) >= NOW())";
    
    // Filter by type if not 'all'
    if ($category === 'equipment') {
        $facilityWhere .= " AND 1=0"; // Exclude facilities
    } elseif ($category === 'facilities') {
        $equipmentWhere .= " AND 1=0"; // Exclude equipment
    }
}

/* ---------- COUNT & FETCH: split path for facilities-only (direct) vs combined (union) ---------- */
if ($category === 'facilities') {
  // Count facility bookings for this faculty (tolerant to empty/NULL status)
  // Exclude expired bookings
  $countSql = "SELECT COUNT(*) AS total FROM facility_bookings f WHERE f.faculty_id = ? AND (f.status = 'Pending' OR f.status IS NULL OR f.status = '') AND (f.faculty_approved = '' OR f.faculty_approved = 'No' OR LOWER(TRIM(f.faculty_approved)) = 'no') AND (TIMESTAMP(COALESCE(NULLIF(f.to_date,'0000-00-00'), f.from_date), COALESCE(NULLIF(f.end_time,'00:00:00'), '23:59:59')) >= NOW())";
  $countStmt = $conn->prepare($countSql);
  if (!$countStmt) {
    error_log("Facility count prepare failed: " . $conn->error);
    die("Query preparation failed. Check error logs.");
  }
  $countStmt->bind_param("i", $facultyId);
  $countStmt->execute();
  $countResult = $countStmt->get_result()->fetch_assoc();
  $totalBookings = (int)($countResult['total'] ?? 0);
  $totalPages = max(1, (int)ceil($totalBookings / $limit));
  $countStmt->close();

  // Fetch facility bookings directly
  $sql = "
    SELECT 
      f.id AS booking_id,
      fa.name AS item_name,
      u.fname,
      u.lname,
      f.from_date AS booking_date,
      f.created_at,
      f.to_date,
      f.start_time,
      f.end_time,
      f.purpose,
      NULL AS quantity,
      f.status,
      f.faculty_approved,
      NULL AS rejection_reason,
      'facility' AS booking_type
    FROM facility_bookings f
    JOIN facilities fa ON f.facility_id = fa.id
    JOIN users u ON f.user_id = u.id
    WHERE f.faculty_id = ? AND (f.status = 'Pending' OR f.status IS NULL OR f.status = '') AND (f.faculty_approved = '' OR f.faculty_approved = 'No' OR LOWER(TRIM(f.faculty_approved)) = 'no') AND (TIMESTAMP(COALESCE(NULLIF(f.to_date,'0000-00-00'), f.from_date), COALESCE(NULLIF(f.end_time,'00:00:00'), '23:59:59')) >= NOW())
    ORDER BY f.created_at {$orderDirection}
    LIMIT ? OFFSET ?
  ";

  if (isset($_GET['debug']) && $_GET['debug'] === '1') {
    error_log("Facility-only Query Debug - Faculty ID: {$facultyId}, SQL: {$sql}");
  }

  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    error_log("Facility fetch prepare failed: " . $conn->error);
    die("Query preparation failed. Check error logs.");
  }
  $stmt->bind_param("iii", $facultyId, $limit, $offset);
  if (!$stmt->execute()) {
    error_log("Facility fetch execute failed: " . $stmt->error);
    die("Query execution failed. Check error logs.");
  }
  $result = $stmt->get_result();

  $bookingsData = [];
  while ($row = $result->fetch_assoc()) {
    $bookingsData[] = $row;
  }
  $stmt->close();

} else {
  // Use existing UNION ALL approach for combined equipment+facility queries (works for 'all', 'equipment', 'history')
  $countSql = "
    SELECT COUNT(*) AS total
    FROM (
      SELECT b.id
      FROM equipment_bookings b
      JOIN equipment e ON b.equipment_id = e.id
      WHERE $equipmentWhere

      UNION ALL

      SELECT f.id
      FROM facility_bookings f
      JOIN facilities fa ON f.facility_id = fa.id
      WHERE $facilityWhere
    ) AS combined
  ";
  $countStmt = $conn->prepare($countSql);
  if (!$countStmt) {
    error_log("Combined count prepare failed: " . $conn->error);
    die("Query preparation failed. Check error logs.");
  }
  // bind facultyId for equipment and facility parts
  $countStmt->bind_param("ii", $facultyId, $facultyId);
  $countStmt->execute();
  $countResult = $countStmt->get_result()->fetch_assoc();
  $totalBookings = (int)($countResult['total'] ?? 0);
  $totalPages = max(1, (int)ceil($totalBookings / $limit));
  $countStmt->close();

  /* ---------- FETCH: union, wrapped for ORDER BY/LIMIT ---------- */
  $sql = "
    SELECT *
    FROM (
      SELECT 
        b.id AS booking_id,
        e.name AS item_name,
        u.fname,
        u.lname,
        b.from_date AS booking_date,
        b.created_at,
        b.to_date,
        b.start_time,
        b.end_time,
        b.purpose,
        b.quantity,
        b.status,
        b.faculty_approved,
        b.rejection_reason,
        'equipment' AS booking_type
      FROM equipment_bookings b
      JOIN equipment e ON b.equipment_id = e.id
      JOIN users u ON b.user_id = u.id
      WHERE $equipmentWhere

      UNION ALL

      SELECT 
        f.id AS booking_id,
        fa.name AS item_name,
        u.fname,
        u.lname,
        f.from_date AS booking_date,
        f.created_at,
        f.to_date,
        f.start_time,
        f.end_time,
        f.purpose,
        NULL AS quantity,
        f.status,
        f.faculty_approved,
        NULL AS rejection_reason,
        'facility' AS booking_type
      FROM facility_bookings f
      JOIN facilities fa ON f.facility_id = fa.id
      JOIN users u ON f.user_id = u.id
      WHERE $facilityWhere
    ) AS combined
    ORDER BY combined.created_at {$orderDirection}
    LIMIT ? OFFSET ?
  ";

  // Debug: Log the query and parameters (comment out in production)
  if (isset($_GET['debug']) && $_GET['debug'] === '1') {
    error_log("Faculty Approval Query Debug - Faculty ID: {$facultyId}, Category: {$category}");
    error_log("Equipment WHERE: {$equipmentWhere}");
    error_log("Facility WHERE: {$facilityWhere}");
  }

  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    error_log("Faculty approval query prepare failed: " . $conn->error);
    error_log("SQL: " . $sql);
    die("Query preparation failed. Check error logs.");
  }

  // bind params: equipment faculty_id, facility faculty_id, limit, offset
  $stmt->bind_param("iiii", $facultyId, $facultyId, $limit, $offset);
  if (!$stmt->execute()) {
    error_log("Faculty approval query execute failed: " . $stmt->error);
    die("Query execution failed. Check error logs.");
  }
  $result = $stmt->get_result();

  $bookingsData = [];
  while ($row = $result->fetch_assoc()) {
    $bookingsData[] = $row;
  }
  $stmt->close();

}

function showActionButtons($status, $facultyApproved, $category) {
    // For history category, don't show approve/reject buttons
    if ($category === 'history') {
        return false;
    }
    
    // Normalize values
    $s = strtolower(trim((string)$status));
    $fa = strtolower(trim((string)$facultyApproved));

    // statuses that mean "pending"
    $pendingStatuses = ['pending', 'for approval', 'awaiting approval', 'waiting for approval', 'waiting approval', 'under review'];
    $isPending = in_array($s, $pendingStatuses, true);

    // faculty_approved values that mean "not yet approved by faculty"
    $notApprovedValues = ['no', '0', 'pending', ''];
    $isNotApproved = ($fa === '' || $fa === null || in_array($fa, $notApprovedValues, true));

    return $isPending && $isNotApproved;
}

function formatDateTime($booking_date, $to_date, $start_time, $end_time, $booking_type) {
    $dateStr = '';
    if ($booking_date && $booking_date !== '0000-00-00') {
        $dateStr = date('M d, Y', strtotime($booking_date));
        
        // Add time if available (especially for facilities)
        if ($start_time && $start_time !== '00:00:00' && $end_time && $end_time !== '00:00:00') {
            $startFormatted = date('h:i A', strtotime($start_time));
            $endFormatted = date('h:i A', strtotime($end_time));
            $dateStr .= ' (' . $startFormatted . ' - ' . $endFormatted . ')';
        }
    } else {
        $dateStr = '—';
    }
    return $dateStr;
}

function getStatusDisplay($status, $facultyApproved) {
    $statusLower = strtolower(trim((string)$status));
    $facultyApprovedLower = strtolower(trim((string)$facultyApproved));
    
    if (in_array($statusLower, ['rejected', 'cancelled', 'canceled', 'declined'])) {
        return [
            'text' => 'Booking - Rejected',
            'class' => 'bg-red-100 text-red-700'
        ];
    } elseif ($statusLower === 'approved' || $facultyApprovedLower === 'yes') {
        return [
            'text' => 'Booking - Approved',
            'class' => 'bg-green-100 text-green-700'
        ];
    } elseif ($statusLower === 'pending') {
        if ($facultyApprovedLower === 'yes') {
            return [
                'text' => 'Booking - Pending Admin',
                'class' => 'bg-yellow-100 text-yellow-700'
            ];
        } else {
            return [
                'text' => 'Booking - Pending',
                'class' => 'bg-gray-100 text-gray-700'
            ];
        }
    } else {
        return [
            'text' => 'Booking - ' . ucfirst($statusLower),
            'class' => 'bg-gray-100 text-gray-700'
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Approval Requests | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">

  <?php if (isset($_GET['msg'])): ?>
    <div class="mb-4 px-4 py-2 rounded <?= $_GET['type'] === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
      <?= htmlspecialchars($_GET['msg']) ?>
    </div>
  <?php endif; ?>

  <!-- Header Bar -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold text-green-700">Approval Requests</h1>
        <p class="text-gray-600 text-sm mt-1">View and manage equipment and facility booking approvals</p>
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
    <a href="?category=all" class="px-4 py-2 rounded-lg text-sm font-semibold transition <?= $category === 'all' ? 'bg-green-700 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
      All Bookings
    </a>
    <a href="?category=equipment" class="px-4 py-2 rounded-lg text-sm font-semibold transition <?= $category === 'equipment' ? 'bg-green-700 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
      Equipment
    </a>
    <a href="?category=facilities" class="px-4 py-2 rounded-lg text-sm font-semibold transition <?= $category === 'facilities' ? 'bg-green-700 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
      Facilities
    </a>
    <a href="?category=history" class="px-4 py-2 rounded-lg text-sm font-semibold transition <?= $category === 'history' ? 'bg-green-700 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
      History
    </a>
  </div>

  <?php if (isset($_GET['debug']) && $_GET['debug'] === '1'): ?>
    <?php
      // Visible debug panel: show resolved faculty id, session info and recent bookings for this faculty
      $debugFacultyId = (int)$facultyId;
      $sessionSnapshot = [
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'role' => $_SESSION['role'] ?? null,
      ];
      // Fetch recent facility_bookings for this faculty
      $dbgRows = [];
      if ($debugFacultyId > 0) {
          $dbgSql = "SELECT id, user_id, facility_id, faculty_id, status, faculty_approved, created_at FROM facility_bookings WHERE faculty_id = ? ORDER BY created_at DESC LIMIT 20";
          $dbgStmt = $conn->prepare($dbgSql);
          if ($dbgStmt) {
              $dbgStmt->bind_param('i', $debugFacultyId);
              $dbgStmt->execute();
              $dbgRes = $dbgStmt->get_result();
              while ($r = $dbgRes->fetch_assoc()) { $dbgRows[] = $r; }
              $dbgStmt->close();
          }
      }
      // Additionally fetch recent bookings (last 30 minutes) for diagnostic reasons
      $recentRows = [];
      $recentSql = "SELECT id, user_id, facility_id, faculty_id, status, faculty_approved, from_date, start_time, end_time, created_at FROM facility_bookings WHERE created_at >= (NOW() - INTERVAL 30 MINUTE) ORDER BY created_at DESC LIMIT 100";
      if ($rs2 = $conn->query($recentSql)) {
        while ($r2 = $rs2->fetch_assoc()) { $recentRows[] = $r2; }
      }
      // Build duplicate detection map
      $dupMap = [];
      foreach ($recentRows as $rr) {
        $key = implode('|', [intval($rr['user_id']), intval($rr['facility_id']), ($rr['from_date'] ?? ''), substr(($rr['start_time'] ?? ''),0,5), substr(($rr['end_time'] ?? ''),0,5)]);
        if (!isset($dupMap[$key])) $dupMap[$key] = [];
        $dupMap[$key][] = $rr['id'];
      }
    ?>
    <div class="mb-6 p-4 rounded-lg bg-yellow-50 border-l-4 border-yellow-400 text-sm">
      <div class="font-semibold mb-2">Debug (visible) — facultyId: <?= htmlspecialchars((string)$debugFacultyId) ?></div>
      <div class="mb-2"><strong>Session:</strong> <?= htmlspecialchars(json_encode($sessionSnapshot)) ?></div>
      <div>
        <strong>Recent facility_bookings for this faculty (last 20):</strong>
        <?php if (count($dbgRows) === 0): ?>
          <div class="text-gray-600">No rows found for faculty_id <?= htmlspecialchars((string)$debugFacultyId) ?>.</div>
        <?php else: ?>
          <div class="overflow-x-auto mt-2">
            <table class="text-sm w-full border-collapse">
              <thead><tr class="text-left"><th class="pr-3">id</th><th class="pr-3">user_id</th><th class="pr-3">facility_id</th><th class="pr-3">status</th><th class="pr-3">faculty_approved</th><th class="pr-3">created_at</th></tr></thead>
              <tbody>
                <?php foreach ($dbgRows as $dr): ?>
                  <tr><td class="pr-3"><?= htmlspecialchars((string)$dr['id']) ?></td><td class="pr-3"><?= htmlspecialchars((string)$dr['user_id']) ?></td><td class="pr-3"><?= htmlspecialchars((string)$dr['facility_id']) ?></td><td class="pr-3"><?= htmlspecialchars((string)$dr['status']) ?></td><td class="pr-3"><?= htmlspecialchars((string)$dr['faculty_approved']) ?></td><td class="pr-3"><?= htmlspecialchars((string)$dr['created_at']) ?></td></tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <hr class="my-3">
        <strong>All recent bookings (last 30 minutes) — diagnostic view</strong>
        <div class="overflow-x-auto mt-2">
          <table class="text-sm w-full border-collapse">
            <thead>
              <tr class="text-left"><th class="pr-3">id</th><th class="pr-3">user_id</th><th class="pr-3">facility_id</th><th class="pr-3">from_date</th><th class="pr-3">start</th><th class="pr-3">end</th><th class="pr-3">status</th><th class="pr-3">faculty_approved</th><th class="pr-3">faculty_match</th><th class="pr-3">status_ok</th><th class="pr-3">faculty_approved_ok</th><th class="pr-3">dup_count</th><th class="pr-3">created_at</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recentRows as $rr): 
                $s = strtolower(trim((string)$rr['status'] ?? ''));
                $fa = strtolower(trim((string)$rr['faculty_approved'] ?? ''));
                $status_ok = ($s === 'pending' || $s === '' || is_null($rr['status']));
                $faculty_approved_ok = ($fa === '' || $fa === 'no' || $fa === '0' || $fa === 'pending');
                $faculty_match = ((int)$rr['faculty_id'] === (int)$debugFacultyId) ? 'yes' : 'no';
                $dupKey = implode('|', [intval($rr['user_id']), intval($rr['facility_id']), ($rr['from_date'] ?? ''), substr(($rr['start_time'] ?? ''),0,5), substr(($rr['end_time'] ?? ''),0,5)]);
                $dupCount = isset($dupMap[$dupKey]) ? count($dupMap[$dupKey]) : 1;
            ?>
              <tr>
                <td class="pr-3"><?= htmlspecialchars((string)$rr['id']) ?></td>
                <td class="pr-3"><?= htmlspecialchars((string)$rr['user_id']) ?></td>
                <td class="pr-3"><?= htmlspecialchars((string)$rr['facility_id']) ?></td>
                <td class="pr-3"><?= htmlspecialchars((string)$rr['from_date']) ?></td>
                <td class="pr-3"><?= htmlspecialchars(substr((string)$rr['start_time'],0,5)) ?></td>
                <td class="pr-3"><?= htmlspecialchars(substr((string)$rr['end_time'],0,5)) ?></td>
                <td class="pr-3"><?= htmlspecialchars((string)$rr['status']) ?></td>
                <td class="pr-3"><?= htmlspecialchars((string)$rr['faculty_approved']) ?></td>
                <td class="pr-3"><?= $faculty_match ?></td>
                <td class="pr-3"><?= $status_ok ? 'yes' : 'no' ?></td>
                <td class="pr-3"><?= $faculty_approved_ok ? 'yes' : 'no' ?></td>
                <td class="pr-3"><?= $dupCount > 1 ? intval($dupCount) : '' ?></td>
                <td class="pr-3"><?= htmlspecialchars((string)$rr['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="bg-white rounded-2xl shadow-lg overflow-x-auto">
    <table class="w-full border-collapse text-sm">
      <thead class="bg-green-700 text-white sticky top-0">
        <tr>
          <th class="p-3 text-left">#</th>
          <th class="p-3 text-left">Booking ID</th>
          <th class="p-3 text-left">Type</th>
          <th class="p-3 text-left">Item/Facility Name</th>
          <th class="p-3 text-left">Student</th>
          <th class="p-3 text-left">Date & Time of Use</th>
          <th class="p-3 text-left">Status</th>
          <th class="p-3 text-left">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200">
        <?php 
        $count = $offset + 1; 
        foreach ($bookingsData as $row):
            $statusInfo = getStatusDisplay($row['status'], $row['faculty_approved']);
            $dateTimeStr = formatDateTime($row['booking_date'], $row['to_date'] ?? null, $row['start_time'] ?? null, $row['end_time'] ?? null, $row['booking_type']);
            $canApproveReject = showActionButtons($row['status'], $row['faculty_approved'], $category);
        ?>
        <tr class="hover:bg-gray-50">
          <td class="p-3 font-medium"><?= $count++ ?></td>
          <td class="p-3">#<?= str_pad($row['booking_id'], 6, '0', STR_PAD_LEFT) ?></td>
          <td class="p-3">
            <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $row['booking_type'] === 'equipment' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700' ?>">
              <?= ucfirst($row['booking_type']) ?>
            </span>
          </td>
          <td class="p-3"><?= htmlspecialchars($row['item_name'] ?? '') ?></td>
          <td class="p-3"><?= htmlspecialchars(($row['fname'] ?? '') . " " . ($row['lname'] ?? '')) ?></td>
          <td class="p-3"><?= $dateTimeStr ?></td>
          <td class="p-3">
            <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $statusInfo['class'] ?>">
              <?= htmlspecialchars($statusInfo['text']) ?>
            </span>
          </td>
          <td class="p-3">
            <?php if ($canApproveReject): ?>
              <div class="flex gap-2">
                <button onclick="viewBooking(<?= (int)$row['booking_id'] ?>, '<?= $row['booking_type'] ?>')" 
                        class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm">
                  View
                </button>
                <button onclick="confirmApprove(<?= (int)$row['booking_id'] ?>, '<?= $row['booking_type'] ?>')"
                  class="px-3 py-1 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm"
                  title="Approve">
                  Approve
                </button>
                <button onclick="confirmReject(<?= (int)$row['booking_id'] ?>, '<?= $row['booking_type'] ?>')"
                  class="px-3 py-1 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm"
                  title="Reject">
                  Reject
                </button>
              </div>
            <?php else: ?>
              <button onclick="viewBooking(<?= (int)$row['booking_id'] ?>, '<?= $row['booking_type'] ?>')" 
                      class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm">
                View
              </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>

        <?php if (count($bookingsData) === 0): ?>
        <tr>
          <td colspan="8" class="text-center p-8 text-gray-500">No approval requests found.</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="flex justify-between items-center p-4 border-t">
      <a href="?category=<?= $category ?>&page=<?= max($page-1,1) ?>" 
         class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 <?= $page==1?'opacity-50 pointer-events-none':'' ?>">
        Previous
      </a>
      <span class="px-4 py-2">Page <?= $page ?> of <?= $totalPages ?></span>
      <a href="?category=<?= $category ?>&page=<?= min($page+1,$totalPages) ?>" 
         class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 <?= $page>=$totalPages?'opacity-50 pointer-events-none':'' ?>">
        Next
      </a>
    </div>
    <?php endif; ?>
  </div>

</main>

<script>
function confirmApprove(bookingId, bookingType) {
  Swal.fire({
    title: "Approve this booking?",
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Yes, approve",
    cancelButtonText: "Cancel",
    confirmButtonColor: "#16a34a",
  }).then((result) => {
    if (result.isConfirmed) {
      submitAction(bookingId, "approve", "", bookingType);
    }
  });
}

function confirmReject(bookingId, bookingType) {
  Swal.fire({
    title: "Reject this booking?",
    input: "text",
    inputLabel: "Reason for rejection",
    inputPlaceholder: "Enter reason...",
    showCancelButton: true,
    confirmButtonText: "Reject",
    cancelButtonText: "Cancel",
    confirmButtonColor: "#dc2626",
    inputValidator: (value) => {
      if (!value) return "You must provide a reason!";
    }
  }).then((result) => {
    if (result.isConfirmed) {
      submitAction(bookingId, "reject", result.value, bookingType);
    }
  });
}

function submitAction(bookingId, action, reason = "", bookingType) {
  const form = document.createElement("form");
  form.method = "post";
  form.action = "functions/handle_approval.php";

  const urlParams = new URLSearchParams(window.location.search);
  const category = urlParams.get('category') || 'all';
  const page = urlParams.get('page') || 1;

  const inputs = [
    {name: "booking_id", value: bookingId},
    {name: "booking_type", value: bookingType},
    {name: "faculty_id", value: "<?= $facultyId ?>"},
    {name: "page", value: page},
    {name: "category", value: category},
    {name: "action", value: action}
  ];
  if (reason) inputs.push({name: "rejection_reason", value: reason});

  inputs.forEach(i => {
    const input = document.createElement("input");
    input.type = "hidden";
    input.name = i.name;
    input.value = i.value;
    form.appendChild(input);
  });

  document.body.appendChild(form);
  form.submit();
}

function viewBooking(bookingId, bookingType) {
  // Fetch booking details via AJAX
  fetch(`functions/get_booking_details.php?id=${bookingId}`)
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        const booking = data.booking;
        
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

        // Status badge
        const statusLower = (booking.status || '').trim().toLowerCase();
        let statusBadge = '';
        if (statusLower === 'approved') {
          statusBadge = '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Approved</span>';
        } else if (statusLower === 'rejected') {
          statusBadge = '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">Rejected</span>';
        } else {
          statusBadge = '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Pending</span>';
        }

        // Faculty approval status - check both status and faculty_approved
        const facultyStatusRaw = (booking.faculty_approved || '').trim().toLowerCase();
        const bookingStatusRaw = (booking.status || '').trim().toLowerCase();
        let facultyStatusHtml = '';
        if (facultyStatusRaw === 'yes') {
          facultyStatusHtml = '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Faculty Approved</span>';
        } else if (facultyStatusRaw === 'no' || (facultyStatusRaw === 'no' && bookingStatusRaw === 'rejected')) {
          facultyStatusHtml = '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">Faculty Rejected</span>';
        } else {
          facultyStatusHtml = '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Pending Faculty Approval</span>';
        }

        let content = `
          <div class="text-left space-y-6">
            <!-- Booking Header -->
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
              <h3 class="text-xl font-bold text-green-800 mb-2">${booking.booking_type} Booking #${booking.id}</h3>
              <p class="text-green-700 text-sm">${booking.booking_type} Reservation Request</p>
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
                    ${statusBadge}
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Faculty Status:</span>
                    ${facultyStatusHtml}
                  </div>
                </div>
              </div>

              <!-- Right Column: Student Information -->
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                  </svg>
                  Student Information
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
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Email:</span>
                    <span class="text-gray-900">${booking.email || 'Not specified'}</span>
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
                ${booking.rejection_reason ? `
                  <div class="flex justify-between col-span-2">
                    <span class="font-medium text-gray-600">Rejection Reason:</span>
                    <span class="text-gray-900">${booking.rejection_reason}</span>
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
      } else {
        Swal.fire('Error', 'Failed to load booking details', 'error');
      }
    })
    .catch(error => {
      console.error('Error:', error);
      Swal.fire('Error', 'Failed to load booking details', 'error');
    });
}
</script>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>