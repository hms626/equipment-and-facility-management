<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// --- Generate CSRF token for secure form submissions ---
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- Helper function for date formatting ---
function formatDate($date) {
    return ($date && $date !== '0000-00-00') ? date("F j, Y", strtotime($date)) : '-';
}

// --- Pagination & Tab Handling ---
$limit  = 10;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$requestedPage = $page;

$validTabs = ['pending', 'approved', 'rejected', 'history'];
$statusLabels = [
    'pending'  => 'Pending',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
];

$currentTab = isset($_GET['tab']) ? strtolower($_GET['tab']) : 'pending';
if (!in_array($currentTab, $validTabs, true)) {
    $currentTab = 'pending';
}

// Order direction: history should show newest first, request lists show earliest first
$orderDirection = ($currentTab === 'history') ? 'DESC' : 'ASC';

// --- DELETE BOOKING (POST with CSRF token) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'], $_POST['csrf_token'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error'] = "Invalid request. CSRF validation failed.";
        header("Location: facility_bookings.php");
        exit();
    }

    // Only allow admin or authorized roles to delete
    if ($_SESSION['role'] !== 'admin') {
        $_SESSION['error'] = "You do not have permission to delete this booking.";
        header("Location: facility_bookings.php");
        exit();
    }

    $delete_id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM facility_bookings WHERE id = ?");
    $stmt->bind_param("i", $delete_id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Facility booking deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete facility booking. Please try again.";
    }
    $stmt->close();

    $redirectTab = isset($_POST['current_tab']) ? strtolower($_POST['current_tab']) : $currentTab;
    if (!in_array($redirectTab, $validTabs, true)) {
        $redirectTab = 'pending';
    }
    $redirectPage = isset($_POST['current_page']) && is_numeric($_POST['current_page']) ? max(1, intval($_POST['current_page'])) : 1;

    $redirectUrl = 'facility_bookings.php?tab=' . urlencode($redirectTab) . '&page=' . $redirectPage;
    header("Location: {$redirectUrl}");
    exit();
}

// --- STATUS COUNTS FOR TABS ---
$statusCounts = [
    'pending'  => 0,
    'approved' => 0,
    'rejected' => 0,
];
$historyCount = 0;
$countsQuery = "SELECT status, COUNT(*) AS total FROM facility_bookings GROUP BY status";
if ($countsResult = $conn->query($countsQuery)) {
    while ($countRow = $countsResult->fetch_assoc()) {
        $statusKey = strtolower($countRow['status'] ?? '');
        $countValue = (int) $countRow['total'];
        if (isset($statusCounts[$statusKey])) {
            $statusCounts[$statusKey] = $countValue;
        }
        if (strtolower($countRow['status']) !== 'pending') {
            $historyCount += $countValue;
        }
    }
}

// --- FILTERED FETCH ---
$whereClause      = '';
$whereClauseCount = '';
$bindTypes        = '';
$bindValues       = [];

if ($currentTab === 'history') {
    $whereClause = "WHERE fb.status <> 'Pending'";
    $whereClauseCount = "WHERE status <> 'Pending'";
} elseif (isset($statusLabels[$currentTab])) {
  // For pending tab, treat empty/NULL status as pending (legacy rows)
  if ($currentTab === 'pending') {
    $whereClause = "WHERE (fb.status = 'Pending' OR fb.status = '' OR fb.status IS NULL)";
    $whereClauseCount = "WHERE (status = 'Pending' OR status = '' OR status IS NULL)";
  } else {
    // Use exact match for other statuses (approved/rejected)
    $whereClause = "WHERE fb.status = ?";
    $whereClauseCount = "WHERE status = ?";
    $bindTypes .= 's';
    $bindValues[] = $statusLabels[$currentTab];
  }
}

// Count total rows for filter
$countSql = "SELECT COUNT(*) AS total FROM facility_bookings {$whereClauseCount}";
$countStmt = $conn->prepare($countSql);
if ($bindTypes !== '') {
    $countStmt->bind_param($bindTypes, ...$bindValues);
}
$countStmt->execute();
$countStmt->bind_result($totalRows);
$countStmt->fetch();
$countStmt->close();
$totalRows = $totalRows ? (int) $totalRows : 0;

$totalPages  = max(1, (int) ceil($totalRows / $limit));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $limit;

// Fetch bookings with user and facility data
$sql = "
    SELECT fb.*,
           CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester,
           u.role,
           u.department,
           f.name AS item_name,
           CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name
    FROM facility_bookings fb
    JOIN users u ON fb.user_id = u.id
    JOIN facilities f ON fb.facility_id = f.id
    LEFT JOIN users fu ON fb.faculty_id = fu.id
    {$whereClause}
  ORDER BY fb.created_at {$orderDirection}
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$dataBindTypes = $bindTypes . 'ii';
$dataBindValues = array_merge($bindValues, [$limit, $offset]);
$stmt->bind_param($dataBindTypes, ...$dataBindValues);
$stmt->execute();
$result = $stmt->get_result();
if (!$result) die("Query failed: " . $conn->error);

// Fallback: if no rows returned for the selected tab, try a relaxed fetch (recent bookings)
$usedFallback = false;
if ($result && $result->num_rows === 0) {
  $usedFallback = true;
  // For pending tab, include empty/NULL statuses; otherwise show recent bookings
    if ($currentTab === 'pending') {
    $fbSql = "SELECT fb.*, CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester, u.role, u.department, f.name AS item_name, CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name FROM facility_bookings fb JOIN users u ON fb.user_id = u.id JOIN facilities f ON fb.facility_id = f.id LEFT JOIN users fu ON fb.faculty_id = fu.id WHERE (fb.status = 'Pending' OR fb.status = '' OR fb.status IS NULL) ORDER BY fb.created_at {$orderDirection} LIMIT 50";
  } else {
    $fbSql = "SELECT fb.*, CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester, u.role, u.department, f.name AS item_name, CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name FROM facility_bookings fb JOIN users u ON fb.user_id = u.id JOIN facilities f ON fb.facility_id = f.id LEFT JOIN users fu ON fb.faculty_id = fu.id ORDER BY fb.created_at {$orderDirection} LIMIT 50";
  }
  $fbStmt = $conn->prepare($fbSql);
  if ($fbStmt) {
    $fbStmt->execute();
    $result = $fbStmt->get_result();
    // note: we deliberately do not bind pagination here for the fallback
  }
}

// Configuration for tab badges
$tabsConfig = [
    'pending' => [
        'label' => 'Pending',
        'count' => $statusCounts['pending'],
        'icon'  => 'clock'
    ],
    'approved' => [
        'label' => 'Approved',
        'count' => $statusCounts['approved'],
        'icon'  => 'check-circle'
    ],
    'rejected' => [
        'label' => 'Rejected',
        'count' => $statusCounts['rejected'],
        'icon'  => 'x-circle'
    ],
    'history' => [
        'label' => 'History',
        'count' => $historyCount,
        'icon'  => 'history'
    ],
];

// Status badge mapping
$statusClasses = [
    'walk-in'   => 'bg-blue-100 text-blue-700',
    'approved'  => 'bg-green-100 text-green-700',
    'pending'   => 'bg-yellow-100 text-yellow-800',
    'rejected'  => 'bg-red-100 text-red-700',
    'cancelled' => 'bg-red-100 text-red-700',
    'canceled'  => 'bg-red-100 text-red-700',
    'declined'  => 'bg-red-100 text-red-700',
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | Facility Bookings</title>
<link rel="icon" type="image/png" href="../../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>body{font-family:'Poppins',sans-serif;}</style>
</head>
<body class="bg-gray-50 flex min-h-screen" data-current-tab="<?= htmlspecialchars($currentTab) ?>" data-current-page="<?= (int)$page ?>">

<?php include '../sidebar.php'; ?>

<main class="flex-1 p-6">
  <!-- Header Bar -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">Facility Bookings</h1>
        <p class="text-gray-600 text-sm mt-1">Manage facility reservations and approvals</p>
      </div>
      <div class="flex items-center gap-3">
        <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
          </svg>
          Refresh
        </button>
      </div>
    </div>
    <div class="mt-6">
      <div class="flex flex-wrap gap-3">
        <?php foreach ($tabsConfig as $slug => $tab): 
              $isActive = $slug === $currentTab;
              $baseClasses = 'flex items-center gap-2 px-4 py-2 rounded-xl border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-400';
              $activeClasses = 'bg-green-600 text-white border-green-600 shadow-md';
              $inactiveClasses = 'bg-gray-50 text-gray-700 border-gray-200 hover:border-green-400 hover:bg-green-50';
        ?>
          <a href="?tab=<?= urlencode($slug) ?>&page=1" class="<?= $baseClasses ?> <?= $isActive ? $activeClasses : $inactiveClasses ?>">
            <i data-lucide="<?= htmlspecialchars($tab['icon']) ?>" class="w-4 h-4"></i>
            <span class="font-semibold text-sm"><?= htmlspecialchars($tab['label']) ?></span>
            <span class="inline-flex items-center justify-center text-xs font-bold rounded-full <?= $isActive ? 'bg-white text-green-600' : 'bg-green-100 text-green-700' ?> min-w-[1.75rem] h-6 px-2">
              <?= (int) $tab['count'] ?>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <!-- Quick recent bookings (last 30 minutes) so admins see newly-created student requests immediately -->
  <?php
  $adminRecent = [];
  $recentSql = "SELECT fb.id, fb.user_id, fb.facility_id, fb.status, fb.faculty_approved, fb.created_at, CONCAT(u.fname,' ',u.lname) AS requester FROM facility_bookings fb JOIN users u ON fb.user_id = u.id WHERE fb.created_at >= (NOW() - INTERVAL 30 MINUTE) ORDER BY fb.created_at DESC LIMIT 20";
  if ($rs = $conn->query($recentSql)) {
      while ($r = $rs->fetch_assoc()) { $adminRecent[] = $r; }
  }
  if (!empty($adminRecent)): ?>
  <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded mb-4">
    <strong class="text-yellow-700">Recent bookings</strong> — bookings created in the last 30 minutes:
    <ul class="mt-2 text-sm">
      <?php foreach ($adminRecent as $rb): ?>
        <li>#<?= htmlspecialchars($rb['id']) ?> — <?= htmlspecialchars($rb['requester']) ?> — <?= htmlspecialchars($rb['status'] ?: 'Pending') ?> — <?= htmlspecialchars($rb['created_at']) ?> </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <!-- Success & Error Alerts -->
  <?php if (isset($_SESSION['success'])): ?>
    <div class="bg-green-100 text-green-700 px-4 py-2 rounded mb-4">
      <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
    </div>
  <?php endif; ?>
  <?php if (isset($_SESSION['error'])): ?>
    <div class="bg-red-100 text-red-700 px-4 py-2 rounded mb-4">
      <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
    </div>
  <?php endif; ?>

  <!-- Bookings Table -->
  <div class="overflow-x-auto bg-white rounded-2xl shadow-lg max-h-[650px]">
    <table class="w-full border-collapse text-sm">
      <thead class="bg-green-700 text-white sticky top-0">
        <tr>
          <th class="p-3 text-left">#</th>
          <th class="p-3 text-left">Requester</th>
          <th class="p-3 text-left">Item</th>
          <th class="p-3 text-left">Date</th>
          <th class="p-3 text-left">Time</th>
          <th class="p-3 text-left">Status</th>
          <th class="p-3 text-left">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200">
        <?php
        $counter = $offset + 1;
        if ($result->num_rows === 0):
        ?>
        <tr>
          <td colspan="12" class="p-6 text-center text-gray-500">No bookings found for this status.</td>
        </tr>
        <?php
        else:
        while ($row = $result->fetch_assoc()):
            $statusLower = strtolower($row['status']);
            $statusClass = $statusClasses[$statusLower] ?? 'bg-gray-100 text-gray-700';
            $isPending   = $statusLower === 'pending';
            $facultyStatusRaw = strtolower(trim($row['faculty_approved'] ?? ''));
            $facultyStatus = $facultyStatusRaw;
            if ($statusLower === 'pending' && $facultyStatusRaw === 'no') {
                // booking is pending again after previous rejection; treat as awaiting confirmation
                $facultyStatus = 'pending';
            }
            $requiresFaculty = !empty($row['faculty_id']);
            $facultyBadgeClass = 'bg-gray-100 text-gray-600';
            $facultyLabel = 'Faculty approval not required';
            $cancelledStatuses = ['cancelled', 'canceled'];
            if ($requiresFaculty) {
                $facultyName = trim($row['faculty_name'] ?? '');
                $facultyDisplayName = $facultyName !== '' ? htmlspecialchars($facultyName) : 'Faculty';
                if (in_array($statusLower, $cancelledStatuses, true)) {
                    $facultyBadgeClass = '';
                    $facultyLabel = '';
                } elseif ($facultyStatus === 'yes') {
                    $facultyBadgeClass = 'bg-green-100 text-green-700';
                    $facultyLabel = 'Faculty approved (' . $facultyDisplayName . ')';
                } elseif ($facultyStatus === 'no') {
                    $facultyBadgeClass = 'bg-red-100 text-red-700';
                    $facultyLabel = 'Faculty rejected (' . $facultyDisplayName . ')';
                } else {
                    $facultyBadgeClass = 'bg-yellow-100 text-yellow-700';
                    $facultyLabel = 'Pending faculty approval' . ($facultyDisplayName !== 'Faculty' ? ' (' . $facultyDisplayName . ')' : '');
                }
            }
            $canAdminApprove = $isPending && (!$requiresFaculty || $facultyStatus === 'yes');
        ?>
        <tr class="hover:bg-gray-50">
          <td class="p-3 font-medium"><?= $counter ?></td>
          <td class="p-3" title="<?= htmlspecialchars($row['requester']) ?>"><?= strlen($row['requester']) > 12 ? htmlspecialchars(substr($row['requester'],0,10).'…') : htmlspecialchars($row['requester']) ?></td>
          <td class="p-3" title="<?= htmlspecialchars($row['item_name']) ?>"><?= strlen($row['item_name']) > 18 ? htmlspecialchars(substr($row['item_name'],0,16).'…') : htmlspecialchars($row['item_name']) ?></td>
          <td class="p-3">
            <?php
              $from = formatDate($row['from_date']);
              $to   = formatDate($row['to_date']);
              echo $from;
            ?>
          </td>
          <td class="p-3">
            <?php
              $st = ($row['start_time'] !== '00:00:00') ? date("h:i A", strtotime($row['start_time'])) : '-';
              $et = ($row['end_time']   !== '00:00:00') ? date("h:i A", strtotime($row['end_time']))   : '-';
              echo ($st !== '-' || $et !== '-') ? trim($st . ($et !== '-' ? ' - ' . $et : '')) : '-';
            ?>
          </td>
          <td class="p-3">
            <div class="flex flex-col gap-1">
              <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $statusClass ?>"><?= htmlspecialchars($row['status']) ?></span>
              <?php if (!empty($facultyLabel)): ?>
                <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full <?= $facultyBadgeClass ?>"><?= htmlspecialchars($facultyLabel) ?></span>
              <?php endif; ?>
            </div>
          </td>
          <td class="p-3">
            <div class="flex gap-2">
              <button
                onclick="viewFacilityBooking(<?= (int)$row['id'] ?>)"
                class="px-3 py-1 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 text-sm"
              >
                View
              </button>
              <?php if ($isPending): ?>
              <button
                onclick="handleFacilityAction(<?= (int)$row['id'] ?>, 'approve')"
                <?= $canAdminApprove ? '' : 'disabled title="Awaiting faculty approval"' ?>
                class="px-3 py-1 rounded-lg text-sm <?= $canAdminApprove ? 'bg-green-600 text-white hover:bg-green-700' : 'bg-gray-200 text-gray-500 cursor-not-allowed' ?>"
              >
                Approve
              </button>
              <button
                onclick="handleFacilityAction(<?= (int)$row['id'] ?>, 'reject')"
                class="px-3 py-1 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 text-sm"
              >
                Reject
              </button>
              <?php endif; ?>
              <button
                onclick="confirmDelete(<?= (int)$row['id'] ?>)"
                class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
              >
                Delete
              </button>
            </div>
          </td>
        </tr>
        <?php
        $counter++;
        endwhile;
        endif;
        ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <div class="mt-6 flex justify-center items-center gap-4">
    <a href="?tab=<?= urlencode($currentTab) ?>&page=<?= max(1, $page-1) ?>" class="flex items-center px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition <?= $page <= 1 ? 'pointer-events-none opacity-60' : '' ?>">
      <i data-lucide="chevron-left" class="w-4 h-4 mr-1"></i> Prev
    </a>
    <span class="px-4 py-2 text-gray-700 font-medium">Page <?= $page ?> of <?= $totalPages ?></span>
    <a href="?tab=<?= urlencode($currentTab) ?>&page=<?= min($totalPages, $page+1) ?>" class="flex items-center px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition <?= $page >= $totalPages ? 'pointer-events-none opacity-60' : '' ?>">
      Next <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
    </a>
  </div>
</main>

<script>
lucide.createIcons();

function viewFacilityBooking(id) {
  // Fetch booking details via AJAX
  fetch(`get_facility_booking.php?id=${id}`)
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
        let content = `
          <div class="text-left space-y-6">
            <!-- Booking Header -->
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
              <h3 class="text-xl font-bold text-green-800 mb-2">Facility Booking #${booking.id}</h3>
              <p class="text-green-700 text-sm">Facility Reservation</p>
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
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">Facility</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Status:</span>
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${
                      booking.status === 'Approved' ? 'bg-green-100 text-green-700' :
                      booking.status === 'Pending' ? 'bg-yellow-100 text-yellow-700' :
                      booking.status === 'Rejected' ? 'bg-red-100 text-red-700' :
                      'bg-blue-100 text-blue-700'
                    }">${booking.status || 'Not specified'}</span>
                  </div>
                </div>
              </div>

              <!-- Right Column: Requester Information -->
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                  </svg>
                  Requester Information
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

            <!-- Facility Information -->
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
                Facility Details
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
              </div>
            </div>
          </div>
        `;

        Swal.fire({
          title: 'Facility Booking Details',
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

function confirmDelete(id) {
  Swal.fire({
    title: 'Delete Booking',
    text: 'Are you sure you want to delete this booking? This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Delete',
    confirmButtonColor: '#dc2626',
    cancelButtonText: 'Cancel',
    cancelButtonColor: '#6b7280',
    reverseButtons: true,
    focusCancel: true
  }).then((result) => {
    if (result.isConfirmed) {
      const body = document.body;
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = 'facility_bookings.php';

      const csrfInput = document.createElement('input');
      csrfInput.type = 'hidden';
      csrfInput.name = 'csrf_token';
      csrfInput.value = '<?= $_SESSION['csrf_token'] ?>';

      const deleteIdInput = document.createElement('input');
      deleteIdInput.type = 'hidden';
      deleteIdInput.name = 'delete_id';
      deleteIdInput.value = id;

      const tabInput = document.createElement('input');
      tabInput.type = 'hidden';
      tabInput.name = 'current_tab';
      tabInput.value = body.dataset.currentTab || 'pending';

      const pageInput = document.createElement('input');
      pageInput.type = 'hidden';
      pageInput.name = 'current_page';
      pageInput.value = body.dataset.currentPage || '1';

      form.appendChild(csrfInput);
      form.appendChild(deleteIdInput);
      form.appendChild(tabInput);
      form.appendChild(pageInput);
      document.body.appendChild(form);
      form.submit();
    }
  });
}

function handleFacilityAction(id, action) {
  const actionConfig = {
    approve: {
      title: 'Approve Booking',
      text: 'Confirm approval for this facility booking?',
      confirmText: 'Approve',
      confirmColor: '#16a34a',
      url: `../functions/approve_facility_booking.php?id=${id}`
    },
    reject: {
      title: 'Reject Booking',
      text: 'Reject this facility booking? This action cannot be undone.',
      confirmText: 'Reject',
      confirmColor: '#f59e0b',
      url: `../functions/reject_facility_booking.php?id=${id}`
    }
  };

  const config = actionConfig[action];
  if (!config) return;

  Swal.fire({
    title: config.title,
    text: config.text,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: config.confirmText,
    confirmButtonColor: config.confirmColor,
    cancelButtonText: 'Cancel',
    cancelButtonColor: '#6b7280'
  }).then(result => {
    if (result.isConfirmed) {
      window.location.href = config.url;
    }
  });
}

// Session toast
<?php if(isset($_SESSION['alert'])): ?>
Swal.fire({
    toast: true,
    position: 'top-end',
    icon: '<?= $_SESSION['alert']['type'] ?>',
    title: '<?= $_SESSION['alert']['message'] ?>',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
<?php unset($_SESSION['alert']); endif; ?>
</script>

</body>
</html>
