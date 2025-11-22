<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// --- ADMIN ACTIONS: HANDLE RETURN COMPLETION & REJECTION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['booking_id'])) {
    $action = $_POST['action'];
    $booking_id = intval($_POST['booking_id']);

    if ($booking_id <= 0) {
        $_SESSION['error'] = 'Invalid booking id';
        header('Location: manage_returns.php');
        exit();
    }

    if ($action === 'complete') {
        // Mark booking as returned/completed
        $stmt = $conn->prepare("UPDATE equipment_bookings SET returned_at = NOW(), equipment_status = 'Returned', status = 'Completed', updated_at = NOW(), returnStatus = 'completed' WHERE id = ?");
        $stmt->bind_param('i', $booking_id);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            $_SESSION['success'] = "Return processed for booking #{$booking_id}";
        } else {
            $_SESSION['error'] = "Failed to mark booking #{$booking_id} as returned";
        }
        header('Location: manage_returns.php');
        exit();

    } elseif ($action === 'reject') {
        $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';
        // Attempt to store rejection_reason if column exists
        $updated = false;
        $check = $conn->query("SHOW COLUMNS FROM equipment_bookings LIKE 'rejection_reason'");
        if ($check && $check->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE equipment_bookings SET equipment_status = 'Borrowed', updated_at = NOW(), rejection_reason = ?, returnStatus = 'rejected' WHERE id = ?");
            $stmt->bind_param('si', $reason, $booking_id);
            $updated = $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare("UPDATE equipment_bookings SET equipment_status = 'Borrowed', updated_at = NOW(), returnStatus = 'rejected' WHERE id = ?");
            $stmt->bind_param('i', $booking_id);
            $updated = $stmt->execute();
            $stmt->close();
        }

        if ($updated) {
            $_SESSION['success'] = "Return rejected for booking #{$booking_id}";
        } else {
            $_SESSION['error'] = "Failed to reject return for booking #{$booking_id}";
        }
        header('Location: manage_returns.php');
        exit();
    }
}

// --- Pagination & Tab Handling ---
$limit  = 10;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

$validTabs = ['borrowed', 'requests', 'completed', 'rejected', 'history'];
$statusLabels = [
    'borrowed'  => 'Borrowed',
    'requests'  => 'Requests',
    'completed' => 'Completed',
    'rejected'  => 'Rejected',
];

$currentTab = isset($_GET['tab']) ? strtolower($_GET['tab']) : 'borrowed';
if (!in_array($currentTab, $validTabs, true)) {
    $currentTab = 'borrowed';
}

// Order direction: history shows newest first, others show earliest first
$orderDirection = ($currentTab === 'history') ? 'DESC' : 'ASC';

// Track original pagination request for redirects
$requestedPage = $page;

// --- STATUS COUNTS FOR TABS ---
$statusCounts = [
    'borrowed'  => 0,
    'requests'  => 0,
    'completed' => 0,
    'rejected'  => 0,
];
$historyCount = 0;

// Count bookings by returnStatus
$borrowedCountSql = "SELECT COUNT(*) AS total FROM equipment_bookings 
    WHERE status = 'Approved' 
    AND (returnStatus = 'borrowed' OR returnStatus IS NULL OR returnStatus = '')
    AND (equipment_status = 'Borrowed' OR equipment_status IS NULL OR equipment_status = '')";
$requestsCountSql = "SELECT COUNT(*) AS total FROM equipment_bookings 
    WHERE status = 'Approved' 
    AND returnStatus = 'requests'";
$completedCountSql = "SELECT COUNT(*) AS total FROM equipment_bookings 
    WHERE returnStatus = 'completed'";
$rejectedCountSql = "SELECT COUNT(*) AS total FROM equipment_bookings 
    WHERE returnStatus = 'rejected'";
$historyCountSql = "SELECT COUNT(*) AS total FROM equipment_bookings 
    WHERE returnStatus IN ('completed', 'rejected')";

$borrowedRes = $conn->query($borrowedCountSql);
$requestsRes = $conn->query($requestsCountSql);
$completedRes = $conn->query($completedCountSql);
$rejectedRes = $conn->query($rejectedCountSql);
$historyRes = $conn->query($historyCountSql);

$statusCounts['borrowed'] = ($borrowedRes ? (int)($borrowedRes->fetch_assoc()['total'] ?? 0) : 0);
$statusCounts['requests'] = ($requestsRes ? (int)($requestsRes->fetch_assoc()['total'] ?? 0) : 0);
$statusCounts['completed'] = ($completedRes ? (int)($completedRes->fetch_assoc()['total'] ?? 0) : 0);
$statusCounts['rejected'] = ($rejectedRes ? (int)($rejectedRes->fetch_assoc()['total'] ?? 0) : 0);
$historyCount = ($historyRes ? (int)($historyRes->fetch_assoc()['total'] ?? 0) : 0);

// --- FILTERED FETCH ---
$whereClause      = '';
$whereClauseCount = '';

if ($currentTab === 'history') {
    $whereClause = "WHERE eb.returnStatus IN ('completed', 'rejected')";
    $whereClauseCount = "WHERE returnStatus IN ('completed', 'rejected')";
} elseif ($currentTab === 'borrowed') {
    $whereClause = "WHERE eb.status = 'Approved' 
        AND (eb.returnStatus = 'borrowed' OR eb.returnStatus IS NULL OR eb.returnStatus = '')
        AND (eb.equipment_status = 'Borrowed' OR eb.equipment_status IS NULL OR eb.equipment_status = '')";
    $whereClauseCount = "WHERE status = 'Approved' 
        AND (returnStatus = 'borrowed' OR returnStatus IS NULL OR returnStatus = '')
        AND (equipment_status = 'Borrowed' OR equipment_status IS NULL OR equipment_status = '')";
} elseif ($currentTab === 'requests') {
    $whereClause = "WHERE eb.status = 'Approved' AND eb.returnStatus = 'requests'";
    $whereClauseCount = "WHERE status = 'Approved' AND returnStatus = 'requests'";
} elseif ($currentTab === 'completed') {
    $whereClause = "WHERE eb.returnStatus = 'completed'";
    $whereClauseCount = "WHERE returnStatus = 'completed'";
} elseif ($currentTab === 'rejected') {
    $whereClause = "WHERE eb.returnStatus = 'rejected'";
    $whereClauseCount = "WHERE returnStatus = 'rejected'";
}

// Count total rows for current filter
$countSql = "SELECT COUNT(*) AS total FROM equipment_bookings {$whereClauseCount}";
$countStmt = $conn->prepare($countSql);
$countStmt->execute();
$countStmt->bind_result($totalRows);
$countStmt->fetch();
$countStmt->close();
$totalRows = $totalRows ? (int)$totalRows : 0;

$totalPages = max(1, (int) ceil($totalRows / $limit));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $limit;

// --- FETCH EQUIPMENT BOOKINGS WITH ITEM NAMES ---
$sql = "
    SELECT eb.*,
           CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester,
           u.role,
           u.department,
           e.name AS item_name,
           e.equipment_type
    FROM equipment_bookings eb
    JOIN users u ON eb.user_id = u.id
    JOIN equipment e ON eb.equipment_id = e.id
    {$whereClause}
    ORDER BY eb.created_at {$orderDirection}
    LIMIT ? OFFSET ?
";

$dataStmt = $conn->prepare($sql);
$dataStmt->bind_param('ii', $limit, $offset);
$dataStmt->execute();
$result = $dataStmt->get_result();
if (!$result) die("Query failed: " . $conn->error);

$tabsConfig = [
    'borrowed' => [
        'label' => 'Borrowed',
        'count' => $statusCounts['borrowed'],
        'icon'  => 'package'
    ],
    'requests' => [
        'label' => 'Requests',
        'count' => $statusCounts['requests'],
        'icon'  => 'clock'
    ],
    'completed' => [
        'label' => 'Completed',
        'count' => $statusCounts['completed'],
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Returns</title>
<link rel="icon" type="image/png" href="../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>body{font-family:'Poppins',sans-serif;}</style>
</head>
<body class="bg-gray-50 flex min-h-screen" data-current-tab="<?= htmlspecialchars($currentTab) ?>" data-current-page="<?= (int)$page ?>">

<?php include 'sidebar.php'; ?>

<main class="flex-1 p-6">
  <!-- Header Bar -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">Manage Returns</h1>
        <p class="text-gray-600 text-sm mt-1">Manage equipment returns and verify return requests</p>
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
      <div class="flex items-center justify-between">
        <div class="flex flex-wrap gap-3">
          <?php foreach ($tabsConfig as $slug => $tab): 
                $isActive = $slug === $currentTab;
                $baseClasses = 'flex items-center gap-2 px-4 py-2 rounded-xl border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-400';
                $activeClasses = 'bg-[#10a37f] text-white border-[#10a37f] shadow-md';
                $inactiveClasses = 'bg-gray-50 text-gray-700 border-gray-200 hover:border-green-400 hover:bg-green-50';
          ?>
            <a href="?tab=<?= urlencode($slug) ?>&page=1" class="<?= $baseClasses ?> <?= $isActive ? $activeClasses : $inactiveClasses ?>">
              <i data-lucide="<?= htmlspecialchars($tab['icon']) ?>" class="w-4 h-4"></i>
              <span class="font-semibold text-sm"><?= htmlspecialchars($tab['label']) ?></span>
              <span class="inline-flex items-center justify-center text-xs font-bold rounded-full <?= $isActive ? 'bg-white text-[#10a37f]' : 'bg-green-100 text-green-700' ?> min-w-[1.75rem] h-6 px-2">
                <?= (int) $tab['count'] ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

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

  <div class="overflow-x-auto bg-white rounded-2xl shadow-lg h-[650px]">
    <table class="w-full border-collapse text-sm">
      <thead class="bg-green-700 text-white sticky top-0">
        <tr>
          <th class="p-3 text-left">#</th>
          <th class="p-3 text-left">Requester</th>
          <th class="p-3 text-left">Item</th>
          <th class="p-3 text-left">Date</th>
          <th class="p-3 text-left">Time</th>
          <th class="p-3 text-left">Status</th>
          <th class="p-3 text-left">Return Status</th>
          <th class="p-3 text-left">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200">
        <?php
        $counter = $offset + 1;
        if ($result->num_rows === 0):
        ?>
          <tr>
            <td colspan="8" class="p-6 text-center text-gray-500">No bookings found for this status.</td>
          </tr>
        <?php
        else:
        while ($row = $result->fetch_assoc()):
            $requester    = !empty($row['requester']) ? htmlspecialchars($row['requester']) : '-';
            $role         = !empty($row['role']) ? htmlspecialchars($row['role']) : '-';
            $department   = !empty($row['department']) ? htmlspecialchars($row['department']) : '-';
            $purpose      = !empty($row['purpose']) ? htmlspecialchars($row['purpose']) : '';
            $from_date    = !empty($row['from_date']) && $row['from_date']!=='0000-00-00' ? date("F j, Y", strtotime($row['from_date'])) : '-';
            $to_date      = !empty($row['to_date']) && $row['to_date']!=='0000-00-00' ? date("F j, Y", strtotime($row['to_date'])) : '-';
            $start_time   = !empty($row['start_time']) && $row['start_time']!=='00:00:00' ? date("h:i A", strtotime($row['start_time'])) : '-';
            $end_time     = !empty($row['end_time']) && $row['end_time']!=='00:00:00' ? date("h:i A", strtotime($row['end_time'])) : '-';
            $status       = !empty($row['status']) ? htmlspecialchars($row['status']) : '-';
            $item_name    = !empty($row['item_name']) ? htmlspecialchars($row['item_name']) : '-';
            $returnStatus = !empty($row['returnStatus']) ? htmlspecialchars($row['returnStatus']) : 'borrowed';
            
            // Map status to badge color
            $statusLower  = strtolower(trim($status ?? ''));
            $statusClass  = 'bg-gray-100 text-gray-700';
            if ($statusLower === 'approved') {
                $statusClass = 'bg-green-100 text-green-700';
            } elseif ($statusLower === 'pending' || preg_match('/(^|[^a-z0-9])pending([^a-z0-9]|$)/', $statusLower) || empty($statusLower)) {
                $statusClass = 'bg-yellow-100 text-yellow-800';
            } elseif (in_array($statusLower, ['rejected','cancelled','canceled','declined'])) {
                $statusClass = 'bg-red-100 text-red-700';
            }

            // Map returnStatus to badge color
            $returnStatusLower = strtolower(trim($returnStatus ?? ''));
            $returnStatusClass = 'bg-gray-100 text-gray-700';
            $returnStatusLabel = ucfirst($returnStatusLower);
            if ($returnStatusLower === 'borrowed') {
                $returnStatusClass = 'bg-blue-100 text-blue-700';
            } elseif ($returnStatusLower === 'requests') {
                $returnStatusClass = 'bg-yellow-100 text-yellow-700';
            } elseif ($returnStatusLower === 'completed') {
                $returnStatusClass = 'bg-green-100 text-green-700';
            } elseif ($returnStatusLower === 'rejected') {
                $returnStatusClass = 'bg-red-100 text-red-700';
            }
        ?>
<tr class="hover:bg-gray-50">
  <td class="p-3 font-medium"><?= $counter ?></td>
  <td class="p-3" title="<?= $requester ?>"><?= strlen($requester) > 12 ? htmlspecialchars(substr($requester,0,10).'…') : $requester ?></td>
  <td class="p-3" title="<?= $item_name ?>"><?= strlen($item_name) > 18 ? htmlspecialchars(substr($item_name,0,16).'…') : $item_name ?></td>
  <td class="p-3"><?= $from_date ?></td>
  <td class="p-3">
    <?php
      $timeCombined = ($start_time !== '-' || $end_time !== '-') ? trim(($start_time !== '-' ? $start_time : '') . ($end_time !== '-' ? ' - ' . $end_time : '')) : '-';
      echo $timeCombined;
    ?>
  </td>
  <td class="p-3">
    <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $statusClass ?>"><?= $status ?></span>
  </td>
  <td class="p-3">
    <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $returnStatusClass ?>"><?= $returnStatusLabel ?></span>
  </td>
  <td class="p-3">
    <div class="flex gap-2">
      <button
        onclick="viewReturnBooking(<?= (int)$row['id'] ?>)"
        class="px-3 py-1 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 text-sm"
      >
        View
      </button>
      <?php if ($currentTab === 'requests'): ?>
      <button
        onclick="processReturn(<?= (int)$row['id'] ?>, 'completed')"
        class="px-3 py-1 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm"
      >
        Complete
      </button>
      <button
        onclick="processReturn(<?= (int)$row['id'] ?>, 'rejected')"
        class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
      >
        Reject
      </button>
      <?php endif; ?>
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

function viewReturnBooking(id) {
  if (!id || id <= 0) {
    console.error('Invalid booking ID:', id);
    Swal.fire('Error', 'Invalid booking ID', 'error');
    return;
  }
  
  fetch(`functions/get_equipment_booking.php?id=${id}`)
    .then(response => {
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return response.json();
    })
    .then(data => {
      if (data && data.success) {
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

        let content = `
          <div class="text-left space-y-6">
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
              <h3 class="text-xl font-bold text-green-800 mb-2">Equipment Booking #${booking.id}</h3>
              <p class="text-green-700 text-sm">Equipment Reservation</p>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3">Booking Information</h4>
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Booking ID:</span><span class="text-gray-900">#${booking.id}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Date:</span><span class="text-gray-900">${dateDisplay || 'Not specified'}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Time:</span><span class="text-gray-900">${timeDisplay || 'Not specified'}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Borrowed quantity:</span><span class="text-gray-900">${booking.quantity || 1}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Status:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">${booking.status || 'Not specified'}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Return Status:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${booking.returnStatus === 'borrowed' ? 'bg-blue-100 text-blue-700' : booking.returnStatus === 'requests' ? 'bg-yellow-100 text-yellow-700' : booking.returnStatus === 'completed' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'}">${(booking.returnStatus || 'borrowed').charAt(0).toUpperCase() + (booking.returnStatus || 'borrowed').slice(1)}</span></div>
                </div>
              </div>
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3">Requester Information</h4>
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Name:</span><span class="text-gray-900">${booking.requester || 'Not specified'}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Role:</span><span class="text-gray-900">${booking.role || 'Not specified'}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Department:</span><span class="text-gray-900">${booking.department || 'Not specified'}</span></div>
                </div>
              </div>
            </div>
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3">Equipment Details</h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="flex justify-between"><span class="font-medium text-gray-600">Item:</span><span class="text-gray-900">${booking.item_name || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Quantity:</span><span class="text-gray-900">${booking.quantity || '1'}</span></div>
                ${booking.purpose ? `
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Purpose:</span><span class="text-gray-900">${booking.purpose}</span></div>
                ` : ''}
              </div>
            </div>
          </div>
        `;

        Swal.fire({
          title: 'Equipment Booking Details',
          html: content,
          width: '1000px',
          showCloseButton: true,
          showConfirmButton: false,
          customClass: { popup: 'text-left' }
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

function processReturn(bookingId, action) {
  if (!bookingId || bookingId <= 0) {
    console.error('Invalid booking ID:', bookingId);
    Swal.fire('Error', 'Invalid booking ID', 'error');
    return;
  }
  
  const actionText = action === 'completed' ? 'complete' : 'reject';
  const actionColor = action === 'completed' ? '#16a34a' : '#dc2626';
  
  Swal.fire({
    title: `${actionText.charAt(0).toUpperCase() + actionText.slice(1)} Return Request`,
    text: `Are you sure you want to ${actionText} this return request?`,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: actionText.charAt(0).toUpperCase() + actionText.slice(1),
    confirmButtonColor: actionColor,
    cancelButtonText: 'Cancel',
    cancelButtonColor: '#6b7280'
  }).then(result => {
    if (result.isConfirmed) {
      const formData = new FormData();
      formData.append('booking_id', bookingId);
      formData.append('return_qty', 1);
      formData.append('mark_status', 'Returned');
      formData.append('booking_source', 'regular');
      formData.append('return_status_action', action);
      
      fetch('process_return.php', {
        method: 'POST',
        body: formData
      })
      .then(response => {
        if (!response.ok) {
          throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
      })
      .then(data => {
        if (data && data.success) {
          Swal.fire('Success', `Return request ${actionText}ed successfully`, 'success').then(() => {
            location.reload();
          });
        } else {
          Swal.fire('Error', (data && data.message) || `Failed to ${actionText} return request`, 'error');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire('Error', `Failed to ${actionText} return request: ` + (error.message || 'Unknown error'), 'error');
      });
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
