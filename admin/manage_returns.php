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
    $booking_source = $_POST['booking_source'] ?? 'regular'; // 'regular' or 'walkin'

    if ($booking_id <= 0) {
        $_SESSION['error'] = 'Invalid booking id';
        header('Location: manage_returns.php');
        exit();
    }

    if ($action === 'complete') {
        if ($booking_source === 'walkin') {
            // Mark walk-in booking as returned/completed
            $stmt = $conn->prepare("UPDATE walkin_bookings SET status = 'Completed', equipment_status = 'Returned', return_time = NOW() WHERE id = ? AND booking_type = 'equipment'");
            $stmt->bind_param('i', $booking_id);
            $ok = $stmt->execute();
            $stmt->close();
        } else {
            // Mark regular booking as returned/completed
            $stmt = $conn->prepare("UPDATE equipment_bookings SET returned_at = NOW(), equipment_status = 'Returned', status = 'Completed', updated_at = NOW(), returnStatus = 'completed' WHERE id = ?");
            $stmt->bind_param('i', $booking_id);
            $ok = $stmt->execute();
            $stmt->close();
        }

        if ($ok) {
            $_SESSION['success'] = "Return processed for booking #{$booking_id}";
        } else {
            $_SESSION['error'] = "Failed to mark booking #{$booking_id} as returned";
        }
        header('Location: manage_returns.php');
        exit();

    } elseif ($action === 'reject') {
        $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';
        
        if ($booking_source === 'walkin') {
            // Reject walk-in booking return
            $stmt = $conn->prepare("UPDATE walkin_bookings SET equipment_status = 'Borrowed', return_time = NULL WHERE id = ? AND booking_type = 'equipment'");
            $stmt->bind_param('i', $booking_id);
            $updated = $stmt->execute();
            $stmt->close();
        } else {
            // Reject regular booking return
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

$validTabs = ['borrowed', 'requests', 'overdue', 'completed', 'rejected', 'history'];
$statusLabels = [
    'borrowed'  => 'Borrowed',
    'requests'  => 'Requests',
    'overdue'   => 'Overdue',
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
    'overdue'   => 0,
    'completed' => 0,
    'rejected'  => 0,
];
$historyCount = 0;

// Count bookings by returnStatus (including walk-in bookings)
$borrowedCountSql = "SELECT COUNT(*) AS total FROM (
    SELECT id FROM equipment_bookings 
    WHERE status = 'Approved' 
    AND (returnStatus = 'borrowed' OR returnStatus IS NULL OR returnStatus = '')
    AND (equipment_status = 'Borrowed' OR equipment_status IS NULL OR equipment_status = '')
    UNION ALL
    SELECT id FROM walkin_bookings 
    WHERE booking_type = 'equipment'
    AND status = 'Walk-in'
    AND (equipment_status = 'Borrowed' OR equipment_status IS NULL OR equipment_status = '')
    AND (return_time IS NULL OR return_time = '' OR return_time = '0000-00-00 00:00:00')
) AS combined";
$requestsCountSql = "SELECT COUNT(*) AS total FROM (
    SELECT id FROM equipment_bookings 
    WHERE status = 'Approved' 
    AND returnStatus = 'requests'
    UNION ALL
    SELECT id FROM walkin_bookings 
    WHERE booking_type = 'equipment'
    AND status = 'Walk-in'
    AND equipment_status = 'Pending Return'
) AS combined";
$completedCountSql = "SELECT COUNT(*) AS total FROM (
    SELECT id FROM equipment_bookings 
    WHERE returnStatus = 'completed'
    UNION ALL
    SELECT id FROM walkin_bookings 
    WHERE booking_type = 'equipment'
    AND status = 'Completed'
) AS combined";
$overdueCountSql = "SELECT COUNT(*) AS total FROM (
    SELECT id FROM equipment_bookings 
    WHERE status = 'Approved' 
    AND (returnStatus = 'borrowed' OR returnStatus IS NULL OR returnStatus = '')
    AND (equipment_status = 'Borrowed' OR equipment_status IS NULL OR equipment_status = '')
    AND quantity > 0
    AND (
        (to_date IS NOT NULL AND to_date <> '0000-00-00' AND to_date < CURDATE())
        OR (
            (to_date IS NULL OR to_date = '0000-00-00')
            AND from_date < CURDATE()
            AND (end_time IS NULL OR end_time = '00:00:00' OR TIME(NOW()) > end_time)
        )
    )
    UNION ALL
    SELECT id FROM walkin_bookings 
    WHERE booking_type = 'equipment'
    AND status = 'Walk-in'
    AND (equipment_status = 'Borrowed' OR equipment_status IS NULL OR equipment_status = '')
    AND (return_time IS NULL OR return_time = '' OR return_time = '0000-00-00 00:00:00')
    AND COALESCE(quantity, 1) > 0
    AND (
        (to_date IS NOT NULL AND to_date <> '0000-00-00' AND to_date < CURDATE())
        OR (
            (to_date IS NULL OR to_date = '0000-00-00')
            AND from_date < CURDATE()
            AND (end_time IS NULL OR end_time = '00:00:00' OR TIME(NOW()) > end_time)
        )
    )
) AS combined";
$rejectedCountSql = "SELECT COUNT(*) AS total FROM (
    SELECT id FROM equipment_bookings 
    WHERE returnStatus = 'rejected'
    UNION ALL
    SELECT id FROM walkin_bookings 
    WHERE booking_type = 'equipment'
    AND status = 'Walk-in'
    AND equipment_status = 'Rejected'
) AS combined";
$historyCountSql = "SELECT COUNT(*) AS total FROM (
    SELECT id FROM equipment_bookings 
    WHERE returnStatus IN ('completed', 'rejected')
    UNION ALL
    SELECT id FROM walkin_bookings 
    WHERE booking_type = 'equipment'
    AND (status = 'Completed' OR (status = 'Walk-in' AND equipment_status = 'Rejected'))
) AS combined";

$borrowedRes = $conn->query($borrowedCountSql);
$requestsRes = $conn->query($requestsCountSql);
$overdueRes = $conn->query($overdueCountSql);
$completedRes = $conn->query($completedCountSql);
$rejectedRes = $conn->query($rejectedCountSql);
$historyRes = $conn->query($historyCountSql);

$statusCounts['borrowed'] = ($borrowedRes ? (int)($borrowedRes->fetch_assoc()['total'] ?? 0) : 0);
$statusCounts['requests'] = ($requestsRes ? (int)($requestsRes->fetch_assoc()['total'] ?? 0) : 0);
$statusCounts['overdue'] = ($overdueRes ? (int)($overdueRes->fetch_assoc()['total'] ?? 0) : 0);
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
} elseif ($currentTab === 'overdue') {
    $whereClause = "WHERE eb.status = 'Approved' 
        AND (eb.returnStatus = 'borrowed' OR eb.returnStatus IS NULL OR eb.returnStatus = '')
        AND (eb.equipment_status = 'Borrowed' OR eb.equipment_status IS NULL OR eb.equipment_status = '')
        AND eb.quantity > 0
        AND (
            (eb.to_date IS NOT NULL AND eb.to_date <> '0000-00-00' AND eb.to_date < CURDATE())
            OR (
                (eb.to_date IS NULL OR eb.to_date = '0000-00-00')
                AND eb.from_date < CURDATE()
                AND (eb.end_time IS NULL OR eb.end_time = '00:00:00' OR TIME(NOW()) > eb.end_time)
            )
        )";
    $whereClauseCount = "WHERE status = 'Approved' 
        AND (returnStatus = 'borrowed' OR returnStatus IS NULL OR returnStatus = '')
        AND (equipment_status = 'Borrowed' OR equipment_status IS NULL OR equipment_status = '')
        AND quantity > 0
        AND (
            (to_date IS NOT NULL AND to_date <> '0000-00-00' AND to_date < CURDATE())
            OR (
                (to_date IS NULL OR to_date = '0000-00-00')
                AND from_date < CURDATE()
                AND (end_time IS NULL OR end_time = '00:00:00' OR TIME(NOW()) > end_time)
            )
        )";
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

// Count total rows for current filter (including walk-in bookings)
$walkinWhereClause = '';
if ($currentTab === 'history') {
    $walkinWhereClause = "WHERE booking_type = 'equipment' AND (status = 'Completed' OR (status = 'Walk-in' AND equipment_status = 'Rejected'))";
} elseif ($currentTab === 'borrowed') {
    $walkinWhereClause = "WHERE booking_type = 'equipment' AND status = 'Walk-in' AND (equipment_status = 'Borrowed' OR equipment_status IS NULL OR equipment_status = '') AND (return_time IS NULL OR return_time = '' OR return_time = '0000-00-00 00:00:00')";
} elseif ($currentTab === 'overdue') {
    $walkinWhereClause = "WHERE booking_type = 'equipment' AND status = 'Walk-in' AND (equipment_status = 'Borrowed' OR equipment_status IS NULL OR equipment_status = '') AND (return_time IS NULL OR return_time = '' OR return_time = '0000-00-00 00:00:00') AND COALESCE(quantity, 1) > 0 AND (
        (to_date IS NOT NULL AND to_date <> '0000-00-00' AND to_date < CURDATE())
        OR (
            (to_date IS NULL OR to_date = '0000-00-00')
            AND from_date < CURDATE()
            AND (end_time IS NULL OR end_time = '00:00:00' OR TIME(NOW()) > end_time)
        )
    )";
} elseif ($currentTab === 'requests') {
    $walkinWhereClause = "WHERE booking_type = 'equipment' AND status = 'Walk-in' AND equipment_status = 'Pending Return'";
} elseif ($currentTab === 'completed') {
    $walkinWhereClause = "WHERE booking_type = 'equipment' AND status = 'Completed'";
} elseif ($currentTab === 'rejected') {
    $walkinWhereClause = "WHERE booking_type = 'equipment' AND status = 'Walk-in' AND equipment_status = 'Rejected'";
}

$countSql = "SELECT COUNT(*) AS total FROM (
    SELECT id FROM equipment_bookings {$whereClauseCount}
    UNION ALL
    SELECT id FROM walkin_bookings {$walkinWhereClause}
) AS combined";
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

// --- FETCH EQUIPMENT BOOKINGS WITH ITEM NAMES (including walk-in bookings) ---
// Build walk-in bookings query
$walkinWhereClauseForFetch = '';
if ($currentTab === 'history') {
    $walkinWhereClauseForFetch = "WHERE w.booking_type = 'equipment' AND (w.status = 'Completed' OR (w.status = 'Walk-in' AND w.equipment_status = 'Rejected'))";
} elseif ($currentTab === 'borrowed') {
    $walkinWhereClauseForFetch = "WHERE w.booking_type = 'equipment' AND w.status = 'Walk-in' AND (w.equipment_status = 'Borrowed' OR w.equipment_status IS NULL OR w.equipment_status = '') AND (w.return_time IS NULL OR w.return_time = '' OR w.return_time = '0000-00-00 00:00:00')";
} elseif ($currentTab === 'overdue') {
    $walkinWhereClauseForFetch = "WHERE w.booking_type = 'equipment' AND w.status = 'Walk-in' AND (w.equipment_status = 'Borrowed' OR w.equipment_status IS NULL OR w.equipment_status = '') AND (w.return_time IS NULL OR w.return_time = '' OR w.return_time = '0000-00-00 00:00:00') AND COALESCE(w.quantity, 1) > 0 AND (
        (w.to_date IS NOT NULL AND w.to_date <> '0000-00-00' AND w.to_date < CURDATE())
        OR (
            (w.to_date IS NULL OR w.to_date = '0000-00-00')
            AND w.from_date < CURDATE()
            AND (w.end_time IS NULL OR w.end_time = '00:00:00' OR TIME(NOW()) > w.end_time)
        )
    )";
} elseif ($currentTab === 'requests') {
    $walkinWhereClauseForFetch = "WHERE w.booking_type = 'equipment' AND w.status = 'Walk-in' AND w.equipment_status = 'Pending Return'";
} elseif ($currentTab === 'completed') {
    $walkinWhereClauseForFetch = "WHERE w.booking_type = 'equipment' AND w.status = 'Completed'";
} elseif ($currentTab === 'rejected') {
    $walkinWhereClauseForFetch = "WHERE w.booking_type = 'equipment' AND w.status = 'Walk-in' AND w.equipment_status = 'Rejected'";
}

$sql = "
    SELECT 
        eb.id,
        eb.equipment_id AS item_id,
        eb.user_id,
        eb.created_at,
        eb.from_date,
        eb.to_date,
        eb.start_time,
        eb.end_time,
        eb.quantity,
        eb.purpose,
        eb.status,
        eb.equipment_status,
        eb.returnStatus,
        eb.return_time,
        eb.returned_at,
        eb.approved_at,
        eb.updated_at,
        CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester,
        u.role,
        u.department,
        e.name AS item_name,
        e.equipment_type,
        'regular' AS booking_source
    FROM equipment_bookings eb
    JOIN users u ON eb.user_id = u.id
    JOIN equipment e ON eb.equipment_id = e.id
    {$whereClause}
    
    UNION ALL
    
    SELECT 
        w.id,
        w.item_id,
        NULL AS user_id,
        w.created_at,
        w.from_date,
        w.to_date,
        w.start_time,
        w.end_time,
        w.quantity,
        w.purpose,
        w.status,
        w.equipment_status,
        CASE 
            WHEN w.status = 'Completed' THEN 'completed'
            WHEN w.equipment_status = 'Pending Return' THEN 'requests'
            WHEN w.equipment_status = 'Rejected' THEN 'rejected'
            WHEN w.status = 'Walk-in' AND (w.equipment_status = 'Borrowed' OR w.equipment_status IS NULL OR w.equipment_status = '') THEN 'borrowed'
            ELSE 'borrowed'
        END AS returnStatus,
        w.return_time,
        w.return_time AS returned_at,
        NULL AS approved_at,
        w.created_at AS updated_at,
        CONCAT(w.fname, ' ', IF(w.mname IS NOT NULL AND w.mname != '', CONCAT(LEFT(w.mname,1),'. '), ''), w.lname) AS requester,
        w.role,
        w.department,
        e2.name AS item_name,
        e2.equipment_type,
        'walkin' AS booking_source
    FROM walkin_bookings w
    LEFT JOIN equipment e2 ON w.item_id = e2.id AND w.booking_type = 'equipment'
    {$walkinWhereClauseForFetch}
    
    ORDER BY created_at {$orderDirection}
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
    'overdue' => [
        'label' => 'Overdue',
        'count' => $statusCounts['overdue'],
        'icon'  => 'alert-triangle'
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
<style>
/* Ensure full height and width layout */
html, body {
  height: 100%;
  width: 100%;
  margin: 0;
  padding: 0;
  overflow-x: hidden;
}

body { 
  font-family: 'Poppins', sans-serif;
  display: block;
}

/* Main content fills remaining space */
main {
  min-height: 100vh;
  box-sizing: border-box;
  margin: 0;
}
</style>
</head>
<body class="bg-gray-50 flex min-h-screen" data-current-tab="<?= htmlspecialchars($currentTab) ?>" data-current-page="<?= (int)$page ?>">

<?php include 'sidebar.php'; ?>

<main class="bg-gray-100 min-h-screen p-6 w-full">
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
            $booking_source = !empty($row['booking_source']) ? $row['booking_source'] : 'regular';
            $isWalkin = ($booking_source === 'walkin');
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
  <td class="p-3" title="<?= $requester ?>">
    <?= strlen($requester) > 12 ? htmlspecialchars(substr($requester,0,10).'…') : $requester ?>
    <?php if ($isWalkin): ?>
      <span class="ml-2 px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-700">Walk-in</span>
    <?php endif; ?>
  </td>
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
        onclick="viewReturnBooking(<?= (int)$row['id'] ?>, '<?= $booking_source ?>')"
        class="px-3 py-1 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 text-sm"
      >
        View
      </button>
      <?php if ($currentTab === 'requests'): ?>
      <button
        onclick="manageReturnRequest(<?= (int)$row['id'] ?>, '<?= $booking_source ?>')"
        class="px-3 py-1 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 text-sm"
      >
        Manage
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

function viewReturnBooking(id, bookingSource = 'regular') {
  if (!id || id <= 0) {
    console.error('Invalid booking ID:', id);
    Swal.fire('Error', 'Invalid booking ID', 'error');
    return;
  }
  
  const isWalkin = (bookingSource === 'walkin');
  const endpoint = isWalkin ? `functions/get_walkin_booking.php?id=${id}` : `functions/get_equipment_booking.php?id=${id}`;
  
  fetch(endpoint, {
    method: 'GET',
    credentials: 'same-origin',
    headers: {
      'Accept': 'application/json'
    }
  })
    .then(response => {
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return response.json();
    })
    .then(data => {
      if (data && data.success) {
        const booking = data.booking;
        const bookingSource = isWalkin ? 'walkin' : 'regular';
        const currentTab = document.body.dataset.currentTab || 'borrowed';
        const isRequestTab = currentTab === 'requests';
        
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

        // Calculate original borrowed quantity
        const originalQty = booking.original_quantity || booking.quantity || 1;
        const currentQty = booking.quantity || 0;
        const requestedQty = booking.return_requested_qty || (originalQty - currentQty) || originalQty;
        
        // Format return request timestamp
        let requestSubmittedAt = 'Not specified';
        if (booking.return_requested_at) {
          const requestDate = new Date(booking.return_requested_at);
          requestSubmittedAt = requestDate.toLocaleString();
        } else if (booking.updated_at && booking.returnStatus === 'requests') {
          const requestDate = new Date(booking.updated_at);
          requestSubmittedAt = requestDate.toLocaleString();
        }
        
        // Format requested return date/time
        let requestedReturnDateTime = 'Not specified';
        if (booking.return_time) {
          const returnDate = new Date(booking.return_time);
          requestedReturnDateTime = returnDate.toLocaleString();
        }

        // Return Request Details section (only for requests tab)
        const returnRequestSection = isRequestTab ? `
          <div class="bg-yellow-50 rounded-lg border border-yellow-200 p-4">
            <h4 class="font-semibold text-gray-800 mb-3">Return Request Details</h4>
            <div class="space-y-3 text-sm">
              <div class="flex justify-between"><span class="font-medium text-gray-600">Requested return date/time:</span><span class="text-gray-900">${requestedReturnDateTime}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Quantity to return:</span><span class="text-gray-900">${requestedQty}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Request submission timestamp:</span><span class="text-gray-900">${requestSubmittedAt}</span></div>
              ${booking.return_request_notes ? `
                <div class="flex justify-between"><span class="font-medium text-gray-600">User notes/remarks:</span><span class="text-gray-900">${booking.return_request_notes}</span></div>
              ` : ''}
            </div>
          </div>
        ` : '';

        let content = `
          <div class="text-left space-y-6">
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
              <h3 class="text-xl font-bold text-green-800 mb-2">Equipment Booking #${booking.id}</h3>
              <p class="text-green-700 text-sm">Equipment Reservation</p>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3">Equipment Booking Details</h4>
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Booking ID:</span><span class="text-gray-900">#${booking.id}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Date:</span><span class="text-gray-900">${dateDisplay || 'Not specified'}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Time:</span><span class="text-gray-900">${timeDisplay || 'Not specified'}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Borrowed quantity:</span><span class="text-gray-900">${originalQty}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Status:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">${booking.status || 'Not specified'}</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Return Status:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${booking.returnStatus === 'borrowed' ? 'bg-blue-100 text-blue-700' : booking.returnStatus === 'requests' ? 'bg-yellow-100 text-yellow-700' : booking.returnStatus === 'completed' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'}">${booking.returnStatus === 'requests' ? 'Pending Return - Awaiting Verification' : ((booking.returnStatus || 'borrowed').charAt(0).toUpperCase() + (booking.returnStatus || 'borrowed').slice(1))}</span></div>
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
                <div class="flex justify-between"><span class="font-medium text-gray-600">Quantity:</span><span class="text-gray-900">${originalQty}</span></div>
                ${booking.purpose ? `
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Purpose:</span><span class="text-gray-900">${booking.purpose}</span></div>
                ` : ''}
              </div>
            </div>
            ${returnRequestSection}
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

function manageReturnRequest(id, bookingSource = 'regular') {
  if (!id || id <= 0) {
    console.error('Invalid booking ID:', id);
    Swal.fire('Error', 'Invalid booking ID', 'error');
    return;
  }
  
  const isWalkin = (bookingSource === 'walkin');
  const endpoint = isWalkin ? `functions/get_walkin_booking.php?id=${id}` : `functions/get_equipment_booking.php?id=${id}`;
  
  fetch(endpoint, {
    method: 'GET',
    credentials: 'same-origin',
    headers: {
      'Accept': 'application/json'
    }
  })
    .then(response => {
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return response.json();
    })
    .then(data => {
      if (data && data.success) {
        const booking = data.booking;
        
        // Validate booking has an ID
        if (!booking || !booking.id) {
          console.error('Booking data missing ID:', booking);
          Swal.fire('Error', 'Booking data is invalid. Missing booking ID.', 'error');
          return;
        }
        
        // Ensure booking.id is a number
        const bookingIdNum = parseInt(booking.id);
        if (isNaN(bookingIdNum) || bookingIdNum <= 0) {
          console.error('Invalid booking ID in response:', booking.id);
          Swal.fire('Error', 'Invalid booking ID in response.', 'error');
          return;
        }
        
        // Calculate original borrowed quantity
        const originalQty = booking.original_quantity || booking.quantity || 1;
        const currentQty = booking.quantity || 0;
        const requestedQty = booking.return_requested_qty || (originalQty - currentQty) || originalQty;
        
        // Format requested return date/time
        let requestedReturnDateTime = 'Not specified';
        if (booking.return_time) {
          const returnDate = new Date(booking.return_time);
          requestedReturnDateTime = returnDate.toLocaleString();
        }
        
        // Format current date/time for default (use local time, not UTC)
        const now = new Date();
        // Get local date/time components to avoid timezone issues
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const defaultDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
        
        const content = `
          <div class="text-left space-y-6">
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
              <h3 class="text-xl font-bold text-green-800 mb-2">Equipment Booking #${bookingIdNum}</h3>
              <p class="text-green-700 text-sm">Equipment Reservation</p>
            </div>
            
            <!-- Equipment Booking Details (Summary) -->
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3">Equipment Booking Details</h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="flex justify-between"><span class="font-medium text-gray-600">Booking ID:</span><span class="text-gray-900">#${bookingIdNum}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Requester:</span><span class="text-gray-900">${booking.requester || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Item:</span><span class="text-gray-900">${booking.item_name || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Original Borrowed:</span><span class="text-gray-900">${originalQty}</span></div>
              </div>
            </div>
            
            <!-- Return Request Details -->
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3">Return Request Details</h4>
              <div class="space-y-3 text-sm">
                <div class="flex justify-between"><span class="font-medium text-gray-600">Requested return date/time:</span><span class="text-gray-900">${requestedReturnDateTime}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Quantity user wants to return:</span><span class="text-gray-900">${requestedQty}</span></div>
              </div>
            </div>
            
            <!-- Admin Verification Section (Yellow Background) -->
            <div class="bg-yellow-50 rounded-lg border-2 border-yellow-300 p-6">
              <h4 class="text-lg font-bold text-gray-800 mb-4">
                Return Items - Pending Return - Awaiting Admin Verification
              </h4>
              
              <div class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1" for="return-qty-${bookingIdNum}">
                    Quantity to return:
                  </label>
                  <input 
                    type="number" 
                    id="return-qty-${bookingIdNum}" 
                    min="1" 
                    max="${originalQty}" 
                    value="${requestedQty}" 
                    class="w-full border border-gray-300 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-yellow-500 text-sm"
                  />
                  <p class="mt-1 text-xs text-gray-500">Borrowed: ${originalQty}</p>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1" for="mark-as-${bookingIdNum}">
                    Mark as:
                  </label>
                  <select 
                    id="mark-as-${bookingIdNum}" 
                    class="w-full border border-gray-300 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-yellow-500 text-sm"
                    onchange="toggleSeverityField(${bookingIdNum})"
                  >
                    <option value="Returned">Returned</option>
                    <option value="Damaged">Damaged</option>
                    <option value="Lost">Lost</option>
                    <option value="Rejected">Rejected</option>
                  </select>
                </div>
                
                <div id="severity-field-${bookingIdNum}" class="hidden">
                  <label class="block text-sm font-medium text-gray-700 mb-1" for="severity-${bookingIdNum}">
                    Severity:
                  </label>
                  <select 
                    id="severity-${bookingIdNum}" 
                    class="w-full border border-gray-300 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-yellow-500 text-sm"
                  >
                    <option value="minor">Minor</option>
                    <option value="moderate">Moderate</option>
                    <option value="major">Major</option>
                    <option value="critical">Critical</option>
                  </select>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1" for="return-time-${bookingIdNum}">
                    Return time:
                  </label>
                  <input 
                    type="datetime-local" 
                    id="return-time-${bookingIdNum}" 
                    value="${defaultDateTime}" 
                    class="w-full border border-gray-300 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-yellow-500 text-sm"
                  />
                </div>
                
                <p class="text-xs text-gray-600 italic">
                  Mark items as returned, damaged, lost, or rejected directly from this booking.
                </p>
                
                <button 
                  type="button"
                  onclick="applyReturn(${bookingIdNum}, ${originalQty}, '${isWalkin ? 'walkin' : 'regular'}')"
                  class="w-full bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 transition-colors font-semibold text-sm"
                >
                  Apply Return
                </button>
              </div>
            </div>
          </div>
        `;
  
  Swal.fire({
          title: 'Manage Return Request',
          html: content,
          width: '900px',
          showCloseButton: true,
          showConfirmButton: true,
          confirmButtonText: 'Cancel',
          confirmButtonColor: '#6b7280',
          customClass: { popup: 'text-left' },
          didOpen: () => {
            // Button is already wired in the HTML
            // Check initial state of mark-as dropdown to show/hide severity
            const markAsSelect = document.getElementById(`mark-as-${bookingIdNum}`);
            if (markAsSelect) {
              toggleSeverityField(bookingIdNum);
            }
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

function applyReturn(bookingId, originalQty, bookingSource = 'regular') {
  // Ensure bookingId is a valid number
  bookingId = parseInt(bookingId);
  if (!bookingId || bookingId <= 0 || isNaN(bookingId)) {
    console.error('Invalid booking ID in applyReturn:', bookingId);
    Swal.fire('Error', 'Invalid booking ID. Please try again.', 'error');
    return;
  }
  
  const qtyInput = document.getElementById(`return-qty-${bookingId}`);
  const markAsSelect = document.getElementById(`mark-as-${bookingId}`);
  const returnTimeInput = document.getElementById(`return-time-${bookingId}`);
  
  if (!qtyInput || !markAsSelect || !returnTimeInput) {
    console.error('Return controls not found for booking ID:', bookingId);
    Swal.fire('Error', 'Return controls are not available', 'error');
    return;
  }
  
  const returnQty = parseInt(qtyInput.value || '0', 10);
  const maxQty = parseInt(qtyInput.getAttribute('max') || '0', 10);
  const markStatus = markAsSelect.value || 'Returned';
  const returnTime = returnTimeInput.value || '';
  const isRejected = markStatus === 'Rejected';
  
  // Get severity if Damaged is selected
  let severity = null;
  if (markStatus === 'Damaged') {
    const severitySelect = document.getElementById(`severity-${bookingId}`);
    if (severitySelect) {
      severity = severitySelect.value || 'minor';
    }
  }
  
  // For rejection, we don't need to validate quantity or time the same way
  if (!isRejected) {
    if (!returnQty || returnQty < 1) {
      Swal.fire('Invalid Quantity', 'Please enter a valid quantity to return.', 'warning');
      return;
    }
    
    if (returnQty > maxQty) {
      Swal.fire('Quantity Too High', `You can return at most ${maxQty} item(s).`, 'warning');
      return;
    }
    
    if (!returnTime) {
      Swal.fire('Invalid Time', 'Please enter a return time.', 'warning');
      return;
    }
  }
  
  // Convert datetime-local to Y-m-d H:i:s format if not rejected
  // datetime-local format is YYYY-MM-DDTHH:mm, need to convert to YYYY-MM-DD HH:mm:ss
  const returnTimeFormatted = isRejected ? '' : (returnTime.replace('T', ' ') + ':00');
  
  // Show confirmation for rejection
  if (isRejected) {
    Swal.fire({
      title: 'Reject Return Request',
      text: 'Are you sure you want to reject this return request? The booking will remain borrowed.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, Reject',
      confirmButtonColor: '#dc2626',
      cancelButtonText: 'Cancel',
      cancelButtonColor: '#6b7280'
    }).then((result) => {
      if (result.isConfirmed) {
        rejectReturnRequest(bookingId, bookingSource);
      }
    });
    return;
  }
  
  // Process return (Returned, Damaged, or Lost)
  processReturnRequest(bookingId, markStatus, returnQty, returnTimeFormatted, 'completed', bookingSource, severity);
}

function rejectReturnRequest(bookingId, bookingSource = 'regular') {
  // Reject return request - update directly via fetch
  fetch('functions/reject_return_request.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      booking_id: bookingId,
      booking_source: bookingSource,
      reason: 'Rejected from Manage Return Request modal'
    })
  })
  .then(response => {
    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }
    return response.json();
  })
  .then(data => {
    if (data && data.success) {
      Swal.fire('Success', 'Return request rejected successfully', 'success').then(() => {
        location.reload();
      });
    } else {
      Swal.fire('Error', (data && data.message) || 'Failed to reject return request', 'error');
    }
  })
  .catch(error => {
    console.error('Error:', error);
    // Fallback: use form submission method
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'manage_returns.php';
    form.style.display = 'none';
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'reject';
    form.appendChild(actionInput);
    
    const bookingIdInput = document.createElement('input');
    bookingIdInput.type = 'hidden';
    bookingIdInput.name = 'booking_id';
    bookingIdInput.value = bookingId;
    form.appendChild(bookingIdInput);
    
    const bookingSourceInput = document.createElement('input');
    bookingSourceInput.type = 'hidden';
    bookingSourceInput.name = 'booking_source';
    bookingSourceInput.value = bookingSource;
    form.appendChild(bookingSourceInput);
    
    const reasonInput = document.createElement('input');
    reasonInput.type = 'hidden';
    reasonInput.name = 'reason';
    reasonInput.value = 'Rejected from Manage Return Request modal';
    form.appendChild(reasonInput);
    
    document.body.appendChild(form);
    form.submit();
  });
}

function toggleSeverityField(bookingId) {
  const markAsSelect = document.getElementById(`mark-as-${bookingId}`);
  const severityField = document.getElementById(`severity-field-${bookingId}`);
  
  if (markAsSelect && severityField) {
    if (markAsSelect.value === 'Damaged') {
      severityField.classList.remove('hidden');
    } else {
      severityField.classList.add('hidden');
    }
  }
}

function processReturnRequest(bookingId, markStatus, returnQty, returnTimeFormatted, returnStatusAction, bookingSource = 'regular', severity = null) {
  // Ensure bookingId is a valid number
  bookingId = parseInt(bookingId);
  if (!bookingId || bookingId <= 0 || isNaN(bookingId)) {
    console.error('Invalid booking ID in processReturnRequest:', bookingId);
    Swal.fire('Error', 'Invalid booking ID. Please try again.', 'error');
    return;
  }
  
  const formData = new FormData();
  formData.append('booking_id', bookingId.toString());
  formData.append('return_qty', returnQty.toString());
  formData.append('mark_status', markStatus);
  formData.append('booking_source', bookingSource);
  formData.append('return_status_action', returnStatusAction);
  
  if (returnTimeFormatted) {
    formData.append('return_time', returnTimeFormatted);
  }
  
  // Add severity if provided (for Damaged items)
  if (severity && markStatus === 'Damaged') {
    formData.append('severity', severity);
  }
  
  // Log what we're about to send
  console.log('Sending return request:', {
    booking_id: bookingId,
    return_qty: returnQty,
    mark_status: markStatus,
    booking_source: bookingSource,
    booking_id_type: typeof bookingId,
    booking_id_string: String(bookingId)
  });
  
  // Also log FormData contents (for debugging)
  console.log('FormData contents:');
  for (let pair of formData.entries()) {
    console.log(pair[0] + ': ' + pair[1] + ' (type: ' + typeof pair[1] + ')');
  }
  
  // Use absolute path - ensure we use the full .php extension
  // manage_returns.php is in admin/, so process_return.php should be in the same directory
  const currentPath = window.location.pathname;
  const basePath = currentPath.substring(0, currentPath.lastIndexOf('/'));
  // Force .php extension to avoid URL rewriting issues
  const processReturnUrl = basePath + '/process_return.php';
  
  console.log('=== FETCH DEBUG ===');
  console.log('Current pathname:', currentPath);
  console.log('Base path:', basePath);
  console.log('Fetching URL:', processReturnUrl);
  console.log('FormData entries:', Array.from(formData.entries()));
  console.log('==================');
  
  // Double-check the URL has .php extension
  if (!processReturnUrl.endsWith('.php')) {
    console.error('ERROR: URL does not end with .php:', processReturnUrl);
  }
  
  fetch(processReturnUrl, {
    method: 'POST',
    credentials: 'same-origin',
    cache: 'no-cache',
    body: formData
    // Don't set Content-Type header - browser will set it automatically with boundary for FormData
  })
  .then(response => {
    console.log('Response status:', response.status);
    console.log('Response URL:', response.url);
    console.log('Response type:', response.type);
    
    if (!response.ok) {
      // Try to get error message from response
      return response.text().then(text => {
        console.error('Error response text:', text);
        let errorData;
        try {
          errorData = JSON.parse(text);
        } catch (e) {
          errorData = { success: false, message: text || `HTTP error! status: ${response.status}` };
        }
        throw new Error(JSON.stringify(errorData));
      });
    }
    return response.json();
  })
  .then(data => {
    if (data && data.success) {
      Swal.fire('Success', 'Return processed successfully', 'success').then(() => {
        location.reload();
      });
    } else {
      console.error('Return processing error:', data);
      Swal.fire('Error', (data && data.message) || 'Failed to process return', 'error');
    }
  })
  .catch(error => {
    console.error('Fetch error:', error);
    console.error('Error details:', {
      message: error.message,
      stack: error.stack,
      bookingId: bookingId,
      bookingSource: bookingSource,
      fetchUrl: processReturnUrl
    });
    
    // Try to parse error message if it's JSON
    let errorMessage = error.message || 'Unknown error';
    try {
      const errorObj = JSON.parse(error.message);
      if (errorObj.message) {
        errorMessage = errorObj.message;
        if (errorObj.debug) {
          console.error('Server debug info:', errorObj.debug);
        }
      }
    } catch (e) {
      // Not JSON, use as-is
    }
    
    Swal.fire('Error', 'Failed to process return: ' + errorMessage, 'error');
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

</div>
</body>
</html>
