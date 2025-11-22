<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// --- Pagination & Tab Handling ---
$limit  = 10;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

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

// Order direction: history shows newest first, pending/requests show earliest first
$orderDirection = ($currentTab === 'history') ? 'DESC' : 'ASC';

// Track original pagination request for redirects
$requestedPage = $page;

// --- DELETE/CANCEL BOOKING ---
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // Get booking details first
    $checkStmt = $conn->prepare("SELECT id, status, equipment_id, quantity FROM equipment_bookings WHERE id = ?");
    $checkStmt->bind_param("i", $delete_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        $booking = $result->fetch_assoc();
        $bookingStatus = strtolower(trim($booking['status'] ?? ''));
        
        // Soft delete: Move to history with 'Deleted' status instead of hard delete
        $updateStmt = $conn->prepare("UPDATE equipment_bookings SET status = 'Deleted', updated_at = NOW() WHERE id = ?");
        $updateStmt->bind_param("i", $delete_id);
        if ($updateStmt->execute()) {
            $_SESSION['success'] = "Booking moved to history with 'Deleted' status.";
        } else {
            $_SESSION['error'] = "Failed to delete booking: " . $conn->error;
        }
        $updateStmt->close();
    } else {
        $_SESSION['error'] = "Booking not found.";
    }
    
    $checkStmt->close();

    $redirectUrl = 'equipment_bookings.php?tab=' . urlencode($currentTab) . '&page=' . max(1, $requestedPage);
    header("Location: {$redirectUrl}");
    exit();
}

// --- BULK STATUS UPDATE (APPROVE/REJECT/CANCEL) ---
// Log ALL POST requests to this page for debugging
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $debugLogFile = __DIR__ . '/bulk_update_equipment.log';
    $debugEntry = "[".date('Y-m-d H:i:s')."] POST REQUEST: " . json_encode([
        'has_bulk_action' => isset($_POST['bulk_action']),
        'has_selected_ids' => isset($_POST['selected_ids']),
        'bulk_action' => $_POST['bulk_action'] ?? 'NOT SET',
        'selected_ids_count' => isset($_POST['selected_ids']) ? (is_array($_POST['selected_ids']) ? count($_POST['selected_ids']) : 'NOT ARRAY') : 'NOT SET',
        'all_post_keys' => array_keys($_POST)
    ]) . PHP_EOL;
    @file_put_contents($debugLogFile, $debugEntry, FILE_APPEND | LOCK_EX);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action']) && isset($_POST['selected_ids'])) {
    // Custom log file for bulk updates
    $logFile = __DIR__ . '/bulk_update_equipment.log';
    $logMessage = function($message) use ($logFile) {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] {$message}" . PHP_EOL;
        $result = @file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        if ($result === false) {
            // If file write fails, log the error
            $error = error_get_last();
            error_log("BULK UPDATE LOG ERROR: Cannot write to {$logFile}. Error: " . ($error['message'] ?? 'Unknown error'));
        }
        error_log($message); // Also log to default error log
    };
    
    $logMessage("=== BULK ACTION STARTED ===");
    $logMessage("POST data: " . json_encode($_POST));
    
    $selected_ids = $_POST['selected_ids'];
    $bulk_action = $_POST['bulk_action'] ?? '';
    
    // Validate inputs
    if (!is_array($selected_ids) || empty($selected_ids)) {
        $_SESSION['error'] = "No bookings selected.";
        header("Location: equipment_bookings.php?tab=" . urlencode($currentTab) . "&page=" . $requestedPage);
        exit();
    }
    
    if (!in_array($bulk_action, ['approve', 'reject', 'cancel', 'delete'])) {
        $_SESSION['error'] = "Invalid action specified.";
        header("Location: equipment_bookings.php?tab=" . urlencode($currentTab) . "&page=" . $requestedPage);
        exit();
    }
    
    // Sanitize IDs
    $ids = array_map('intval', $selected_ids);
    $ids = array_filter($ids, function($id) { return $id > 0; });
    
    if (empty($ids)) {
        $_SESSION['error'] = "Invalid booking IDs provided.";
        header("Location: equipment_bookings.php?tab=" . urlencode($currentTab) . "&page=" . $requestedPage);
        exit();
    }
    
    $logMessage("Sanitized IDs: " . json_encode($ids));
    
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    $updatedCount = 0;
    $errorMsg = '';
    
    // === APPROVE ACTION ===
    if ($bulk_action === 'approve') {
        $logMessage("Processing APPROVE action");
        
        // Get current booking details including faculty approval status
        $checkSql = "SELECT eb.id, eb.status, eb.faculty_id, eb.faculty_approved,
                     LOWER(TRIM(COALESCE(eb.status,''))) as status_normalized,
                     LOWER(TRIM(COALESCE(eb.faculty_approved,''))) as faculty_status
              FROM equipment_bookings eb 
              WHERE eb.id IN ($placeholders)";
        
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        $eligibleIds = [];
        $skippedForStatus = [];
        $skippedForFaculty = [];
        $statusDetails = [];
        
        while ($row = $checkResult->fetch_assoc()) {
            $bookingId = $row['id'];
            $statusNorm = $row['status_normalized'];
            $facultyStatus = $row['faculty_status'];
            $requiresFaculty = !empty($row['faculty_id']);
            
            $statusDetails[$bookingId] = [
                'status' => $row['status'],
                'faculty_id' => $row['faculty_id'],
                'faculty_approved' => $row['faculty_approved']
            ];
            
            // Check if status is pending (empty, null, or contains 'pending')
            $isPending = (empty($statusNorm) || 
                         $statusNorm === 'pending' || 
                         strpos($statusNorm, 'pending') !== false);
            
            if (!$isPending) {
                $skippedForStatus[] = $bookingId;
                $logMessage("ID $bookingId skipped: status='$statusNorm' (not pending)");
                continue;
            }
            
            // Check faculty approval if required
            if ($requiresFaculty && $facultyStatus !== 'yes') {
                $skippedForFaculty[] = $bookingId;
                $logMessage("ID $bookingId skipped: requires faculty approval (status='$facultyStatus')");
                continue;
            }
            
            $eligibleIds[] = $bookingId;
            $logMessage("ID $bookingId eligible for approval");
        }
        $checkStmt->close();
        
        $logMessage("Approval summary - Total: " . count($ids) . 
                 ", Eligible: " . count($eligibleIds) . 
                 ", Skipped (status): " . count($skippedForStatus) . 
                 ", Skipped (faculty): " . count($skippedForFaculty));
        
        if (empty($eligibleIds)) {
            $msg = "No bookings could be approved. ";
            if (!empty($skippedForStatus)) {
                $msg .= count($skippedForStatus) . " already have a final status. ";
            }
            if (!empty($skippedForFaculty)) {
                $msg .= count($skippedForFaculty) . " are awaiting faculty approval.";
            }
            $_SESSION['error'] = $msg;
            $logMessage("APPROVE FAILED: " . $msg);
        } else {
            // Update eligible bookings - SIMPLIFIED QUERY
            $eligiblePlaceholders = str_repeat('?,', count($eligibleIds) - 1) . '?';
            $updateSql = "UPDATE equipment_bookings 
                         SET status = 'Approved', 
                             returnStatus = 'borrowed',
                             approved_at = NOW(), 
                             updated_at = NOW() 
                         WHERE id IN ($eligiblePlaceholders)";
            
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param(str_repeat('i', count($eligibleIds)), ...$eligibleIds);
            
            if ($updateStmt->execute()) {
                $updatedCount = $updateStmt->affected_rows;
                $logMessage("APPROVE SUCCESS: Updated $updatedCount booking(s)");
                
                $successMsg = "Successfully approved $updatedCount booking(s).";
                if (!empty($skippedForStatus)) {
                    $successMsg .= " " . count($skippedForStatus) . " skipped (already processed).";
                }
                if (!empty($skippedForFaculty)) {
                    $successMsg .= " " . count($skippedForFaculty) . " skipped (awaiting faculty approval).";
                }
                $_SESSION['success'] = $successMsg;
            } else {
                $errorMsg = "Database error: " . $updateStmt->error;
                $_SESSION['error'] = $errorMsg;
                $logMessage("APPROVE DB ERROR: " . $errorMsg);
            }
            $updateStmt->close();
        }
    }
    
    // === REJECT ACTION ===
    elseif ($bulk_action === 'reject') {
        $logMessage("Processing REJECT action");
        
        $rejection_reason = $_POST['rejection_reason'] ?? 'Bulk rejected by admin';
        
        // Simplified reject - just check not already in final status
        $updateSql = "UPDATE equipment_bookings 
                     SET status = 'Rejected', 
                         rejection_reason = ?, 
                         updated_at = NOW() 
                     WHERE id IN ($placeholders) 
                     AND LOWER(TRIM(COALESCE(status,''))) NOT IN ('rejected', 'cancelled', 'completed', 'returned', 'deleted')";
        
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param('s' . str_repeat('i', count($ids)), $rejection_reason, ...$ids);
        
        if ($updateStmt->execute()) {
            $updatedCount = $updateStmt->affected_rows;
            $logMessage("REJECT SUCCESS: Updated $updatedCount booking(s)");
            
            if ($updatedCount > 0) {
                $_SESSION['success'] = "Rejected $updatedCount booking(s).";
            } else {
                $_SESSION['error'] = "No bookings were rejected. They may already be in a final status.";
            }
        } else {
            $errorMsg = "Database error: " . $updateStmt->error;
            $_SESSION['error'] = $errorMsg;
            $logMessage("REJECT DB ERROR: " . $errorMsg);
        }
        $updateStmt->close();
    }
    
    // === CANCEL ACTION ===
    elseif ($bulk_action === 'cancel') {
        $logMessage("Processing CANCEL action");
        
        $cancellation_reason = $_POST['cancellation_reason'] ?? 'Bulk cancelled by admin';
        
        // Can only cancel Pending or Approved bookings
        $updateSql = "UPDATE equipment_bookings 
                     SET status = 'Cancelled', 
                         cancellation_reason = ?, 
                         updated_at = NOW() 
                     WHERE id IN ($placeholders) 
                     AND LOWER(TRIM(COALESCE(status,''))) IN ('pending', 'approved')";
        
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param('s' . str_repeat('i', count($ids)), $cancellation_reason, ...$ids);
        
        if ($updateStmt->execute()) {
            $updatedCount = $updateStmt->affected_rows;
            $logMessage("CANCEL SUCCESS: Updated $updatedCount booking(s)");
            
            if ($updatedCount > 0) {
                $_SESSION['success'] = "Cancelled $updatedCount booking(s).";
            } else {
                $_SESSION['error'] = "No bookings were cancelled. They must be Pending or Approved to cancel.";
            }
        } else {
            $errorMsg = "Database error: " . $updateStmt->error;
            $_SESSION['error'] = $errorMsg;
            $logMessage("CANCEL DB ERROR: " . $errorMsg);
        }
        $updateStmt->close();
    }
    
    // === DELETE ACTION (for rejected tab) ===
    elseif ($bulk_action === 'delete') {
        $logMessage("Processing DELETE action");
        
        // Move rejected bookings to history by changing status to 'Deleted'
        $updateSql = "UPDATE equipment_bookings 
                     SET status = 'Deleted', 
                         updated_at = NOW() 
                     WHERE id IN ($placeholders) 
                     AND LOWER(TRIM(COALESCE(status,''))) = 'rejected'";
        
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if ($updateStmt->execute()) {
            $updatedCount = $updateStmt->affected_rows;
            $logMessage("DELETE SUCCESS: Moved $updatedCount booking(s) to history");
            
            if ($updatedCount > 0) {
                $_SESSION['success'] = "Deleted $updatedCount rejected booking(s). They have been moved to History.";
            } else {
                $_SESSION['error'] = "No bookings were deleted. They must be Rejected to delete.";
            }
        } else {
            $errorMsg = "Database error: " . $updateStmt->error;
            $_SESSION['error'] = $errorMsg;
            $logMessage("DELETE DB ERROR: " . $errorMsg);
        }
        $updateStmt->close();
    }
    
    $logMessage("=== BULK ACTION COMPLETED ===");
    
    // Redirect back to current tab/page
    $redirectTab = isset($_POST['current_tab']) ? strtolower($_POST['current_tab']) : $currentTab;
    if (!in_array($redirectTab, $validTabs, true)) {
        $redirectTab = 'pending';
    }
    $redirectPage = isset($_POST['current_page']) && is_numeric($_POST['current_page']) ? max(1, intval($_POST['current_page'])) : $requestedPage;
    
    $redirectUrl = 'equipment_bookings.php?tab=' . urlencode($redirectTab) . '&page=' . $redirectPage;
    header("Location: {$redirectUrl}");
    exit();
}

// --- AUTO-ARCHIVE EXPIRED BOOKINGS ---
function autoArchiveExpiredBookings($conn) {
    // Use TIMESTAMP comparison for consistency with facility bookings
    // Compute the booking end datetime (use to_date if present, otherwise from_date) and end_time (or 23:59:59 if missing)
    $conditions = "TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(NULLIF(end_time,'00:00:00'), '23:59:59')) < NOW()";

    // Equipment bookings -> mark as Completed if they have passed their end time
    $eqQuery = "UPDATE equipment_bookings SET status = 'Completed' WHERE LOWER(TRIM(COALESCE(status,''))) = 'approved' AND " . $conditions;
    $res = $conn->query($eqQuery);
    $count = ($res ? $conn->affected_rows : 0);

    // Pending bookings that have already passed their scheduled date/time should be moved to History
    // and labeled as 'Admin did not Approved' (exclude walk-in bookings - equipment_bookings are regular bookings)
    $pendingQuery = "UPDATE equipment_bookings SET status = 'Admin did not Approved' WHERE (status = 'Pending' OR status = '' OR status IS NULL) AND " . $conditions;
    $pres = $conn->query($pendingQuery);
    $pendingMoved = ($pres ? $conn->affected_rows : 0);

    // Return total changed rows for logging
    return $count + $pendingMoved;
}

// Run auto-archive on every page load to ensure real-time updates
$archivedCount = autoArchiveExpiredBookings($conn);

// Optional: Log the auto-archive activity
if ($archivedCount > 0) {
    error_log("Auto-archived $archivedCount expired equipment bookings");
}

// --- STATUS COUNTS FOR TABS ---
$statusCounts = [
    'pending'  => 0,
    'approved' => 0,
    'rejected' => 0,
];
$historyCount = 0;

// Use case-insensitive counts to avoid mismatch issues
$pendingCountSql = "SELECT COUNT(*) AS total FROM equipment_bookings WHERE TRIM(LOWER(status)) = 'pending'";
$approvedCountSql = "SELECT COUNT(*) AS total FROM equipment_bookings WHERE TRIM(LOWER(status)) = 'approved'";
$rejectedCountSql = "SELECT COUNT(*) AS total FROM equipment_bookings WHERE TRIM(LOWER(status)) = 'rejected'";
$historyCountSql = "SELECT COUNT(*) AS total FROM equipment_bookings WHERE TRIM(LOWER(status)) IN ('completed','returned','deleted','cancelled','rejected','admin cleared','admin did not approved','lost','damaged') OR (TRIM(LOWER(status)) NOT IN ('pending', 'approved', ''))";

$pendingRes = $conn->query($pendingCountSql);
$approvedRes = $conn->query($approvedCountSql);
$rejectedRes = $conn->query($rejectedCountSql);
$historyRes = $conn->query($historyCountSql);

$statusCounts['pending'] = ($pendingRes ? (int)($pendingRes->fetch_assoc()['total'] ?? 0) : 0);
$statusCounts['approved'] = ($approvedRes ? (int)($approvedRes->fetch_assoc()['total'] ?? 0) : 0);
$statusCounts['rejected'] = ($rejectedRes ? (int)($rejectedRes->fetch_assoc()['total'] ?? 0) : 0);
$historyCount = ($historyRes ? (int)($historyRes->fetch_assoc()['total'] ?? 0) : 0);

// --- FILTERED FETCH ---
$whereClause      = '';
$whereClauseCount = '';
$bindTypes        = '';
$bindValues       = [];

if ($currentTab === 'history') {
    $whereClause = "WHERE (TRIM(LOWER(eb.status)) IN ('completed','returned','deleted','cancelled','rejected','admin cleared','admin did not approved','lost','damaged') OR (TRIM(LOWER(eb.status)) NOT IN ('pending', 'approved', '')))";
    $whereClauseCount = "WHERE (TRIM(LOWER(status)) IN ('completed','returned','deleted','cancelled','rejected','admin cleared','admin did not approved','lost','damaged') OR (TRIM(LOWER(status)) NOT IN ('pending', 'approved', '')))";
} elseif (isset($statusLabels[$currentTab])) {
    if ($currentTab === 'pending') {
        // Include NULL/empty status as pending
        $whereClause = "WHERE (TRIM(LOWER(COALESCE(eb.status,''))) = 'pending' OR eb.status = '' OR eb.status IS NULL)";
        $whereClauseCount = "WHERE (TRIM(LOWER(COALESCE(status,''))) = 'pending' OR status = '' OR status IS NULL)";
    } else {
        $whereClause = "WHERE TRIM(LOWER(eb.status)) = LOWER(?)";
        $whereClauseCount = "WHERE TRIM(LOWER(status)) = LOWER(?)";
        $bindTypes .= 's';
        $bindValues[] = $statusLabels[$currentTab];
    }
}

// Count total rows for current filter
$countSql = "SELECT COUNT(*) AS total FROM equipment_bookings {$whereClauseCount}";
$countStmt = $conn->prepare($countSql);
if ($bindTypes !== '') {
    $countStmt->bind_param($bindTypes, ...$bindValues);
}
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
           e.equipment_type,
           CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name
    FROM equipment_bookings eb
    JOIN users u ON eb.user_id = u.id
    JOIN equipment e ON eb.equipment_id = e.id
    LEFT JOIN users fu ON eb.faculty_id = fu.id
    {$whereClause}
  ORDER BY eb.created_at {$orderDirection}
    LIMIT ? OFFSET ?
";

$dataStmt = $conn->prepare($sql);
$dataBindTypes = $bindTypes . 'ii';
$dataBindValues = array_merge($bindValues, [$limit, $offset]);
$dataStmt->bind_param($dataBindTypes, ...$dataBindValues);
$dataStmt->execute();
$result = $dataStmt->get_result();
if (!$result) die("Query failed: " . $conn->error);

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | Equipment Bookings</title>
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
        <h1 class="text-2xl font-bold text-green-700">Equipment Bookings</h1>
        <p class="text-gray-600 text-sm mt-1">Manage equipment reservations and approvals</p>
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

  <?php if ($currentTab !== 'history'): ?>
  <!-- Bulk Actions Bar -->
  <div id="bulkActionsBar" class="hidden mb-4 bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
    <div class="flex items-center gap-4">
      <span id="selectedCount" class="text-sm font-semibold text-gray-700">0 selected</span>
      <!-- Pending tab: Approve and Reject only -->
      <div id="bulkActionsPending" class="hidden flex items-center gap-4">
        <button type="button" id="bulkApproveBtn" onclick="bulkAction('approve')" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm font-semibold">
          Approve Selected
        </button>
        <button type="button" id="bulkRejectBtn" onclick="bulkAction('reject')" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm font-semibold">
          Reject Selected
        </button>
      </div>
      <!-- Approved tab: Cancel only -->
      <div id="bulkActionsApproved" class="hidden flex items-center gap-4">
        <button type="button" id="bulkCancelBtn" onclick="bulkAction('cancel')" class="px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600 text-sm font-semibold">
          Cancel Selected
        </button>
      </div>
      <!-- Rejected tab: Delete only -->
      <div id="bulkActionsRejected" class="hidden flex items-center gap-4">
        <button type="button" id="bulkDeleteBtn" onclick="bulkAction('delete')" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 text-sm font-semibold">
          Delete Selected
        </button>
      </div>
    </div>
    <button type="button" onclick="clearSelection()" class="text-sm text-gray-600 hover:text-gray-800">Clear Selection</button>
  </div>
  <?php endif; ?>

  <div class="overflow-x-auto bg-white rounded-2xl shadow-lg h-[650px]">
    <table class="w-full border-collapse text-sm">
      <thead class="bg-green-700 text-white sticky top-0">
        <tr>
          <?php if ($currentTab !== 'history'): ?>
          <th class="p-3 text-left w-12">
            <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)" class="w-4 h-4 text-green-600 bg-gray-100 border-gray-300 rounded focus:ring-green-500">
          </th>
          <?php endif; ?>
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
            <td colspan="<?= $currentTab === 'history' ? 7 : 8 ?>" class="p-6 text-center text-gray-500">No bookings found for this status.</td>
          </tr>
        <?php
        else:
        while ($row = $result->fetch_assoc()):
            $requester    = !empty($row['requester']) ? htmlspecialchars($row['requester']) : '-';
            $role         = !empty($row['role']) ? htmlspecialchars($row['role']) : '-';
            $department   = !empty($row['department']) ? htmlspecialchars($row['department']) : '-';
            $booking_type = 'Equipment';
            $purpose      = !empty($row['purpose']) ? htmlspecialchars($row['purpose']) : '';
            $from_date    = !empty($row['from_date']) && $row['from_date']!=='0000-00-00' ? date("F j, Y", strtotime($row['from_date'])) : '-';
            $to_date      = !empty($row['to_date']) && $row['to_date']!=='0000-00-00' ? date("F j, Y", strtotime($row['to_date'])) : '-';
            $start_time   = !empty($row['start_time']) && $row['start_time']!=='00:00:00' ? date("h:i A", strtotime($row['start_time'])) : '-';
            $end_time     = !empty($row['end_time']) && $row['end_time']!=='00:00:00' ? date("h:i A", strtotime($row['end_time'])) : '-';
            $status       = !empty($row['status']) ? htmlspecialchars($row['status']) : '-';
            $item_name    = !empty($row['item_name']) ? htmlspecialchars($row['item_name']) : '-';
            // Map status to badge color
            $statusLower  = strtolower(trim($status ?? ''));
            $statusClass  = 'bg-gray-100 text-gray-700';
            if ($statusLower === 'walk-in') {
                $statusClass = 'bg-blue-100 text-blue-700';
            } elseif ($statusLower === 'approved') {
                $statusClass = 'bg-green-100 text-green-700';
            } elseif ($statusLower === 'pending' || preg_match('/(^|[^a-z0-9])pending([^a-z0-9]|$)/', $statusLower) || empty($statusLower)) {
                $statusClass = 'bg-yellow-100 text-yellow-800';
            } elseif (in_array($statusLower, ['rejected','cancelled','canceled','declined'])) {
                $statusClass = 'bg-red-100 text-red-700';
            }

            // Faculty approval status
            $facultyStatusRaw     = strtolower(trim($row['faculty_approved'] ?? ''));
            $requiresFaculty      = !empty($row['faculty_id']);
            $facultyBadgeClass    = 'bg-gray-100 text-gray-600';
            $facultyLabelText     = 'Faculty approval not required';
            $facultyDisplayName   = 'Faculty';
            $cancelledStatuses    = ['cancelled', 'canceled'];
            
            // Check if the requester is the same as the faculty member (self-request)
            $isSelfRequest = false;
            if ($requiresFaculty) {
                $nameRaw = trim($row['faculty_name'] ?? '');
                if ($nameRaw !== '') {
                    $facultyDisplayName = $nameRaw;
                    // Check if faculty name matches requester name (self-request)
                    $isSelfRequest = (strtolower(trim($row['requester'] ?? '')) === strtolower(trim($nameRaw)));
                }
            }
            
            if ($requiresFaculty && !$isSelfRequest) {
                if (in_array($statusLower, $cancelledStatuses, true)) {
                    $facultyBadgeClass = '';
                    $facultyLabelText  = '';
                } elseif ($facultyStatusRaw === 'yes') {
                    $facultyBadgeClass = 'bg-green-100 text-green-700';
                    $facultyLabelText  = 'Faculty approved (' . $facultyDisplayName . ')';
                } elseif ($facultyStatusRaw === 'no' && $statusLower === 'rejected') {
                    $facultyBadgeClass = 'bg-red-100 text-red-700';
                    $facultyLabelText  = 'Faculty rejected (' . $facultyDisplayName . ')';
                } else {
                    $facultyBadgeClass = 'bg-yellow-100 text-yellow-700';
                    $facultyLabelText  = 'Pending faculty approval (' . $facultyDisplayName . ')';
                }
            } elseif ($requiresFaculty && $isSelfRequest) {
                // For self-requests, don't show faculty approval status
                $facultyBadgeClass = '';
                $facultyLabelText  = '';
            }

            $canAdminApprove     = ($statusLower === 'pending') && (!$requiresFaculty || $facultyStatusRaw === 'yes');
            $approveDisabledAttr = $canAdminApprove ? '' : 'disabled title="Awaiting faculty approval"';
        ?>
<tr class="hover:bg-gray-50">
  <?php if ($currentTab !== 'history'): ?>
  <td class="p-3">
    <input
      type="checkbox"
      name="selected_bookings[]"
      value="<?= (int)$row['id'] ?>"
      data-booking-id="<?= (int)$row['id'] ?>"
      data-status="<?= htmlspecialchars($statusLower) ?>"
      data-requires-faculty="<?= $requiresFaculty ? '1' : '0' ?>"
      data-faculty-approved="<?= htmlspecialchars($facultyStatusRaw) ?>"
      class="booking-checkbox w-4 h-4 text-green-600 bg-gray-100 border-gray-300 rounded focus:ring-green-500"
      onchange="updateBulkActions()"
    >
  </td>
  <?php endif; ?>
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
    <div class="flex flex-col gap-1">
      <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $statusClass ?>"><?= $status ?></span>
      <?php 
        // Show Pending Return badge if equipment_status is Pending Return
        $equipmentStatus = strtolower(trim($row['equipment_status'] ?? ''));
        if ($equipmentStatus === 'pending return'): 
      ?>
        <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-700">
          Pending Return - Awaiting Verification
        </span>
      <?php endif; ?>
      <?php if (!empty($facultyLabelText)): ?>
        <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full <?= $facultyBadgeClass ?>">
          <?= htmlspecialchars($facultyLabelText) ?>
        </span>
      <?php endif; ?>
    </div>
  </td>
  <td class="p-3">
    <div class="flex gap-2">
      <button
        onclick="viewEquipmentBooking(<?= (int)$row['id'] ?>)"
        class="px-3 py-1 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 text-sm"
      >
        View
      </button>
      <?php 
        // Check if status is pending (handles complex statuses and empty/null)
        $isPendingEquipment = ($statusLower === 'pending' || preg_match('/(^|[^a-z0-9])pending([^a-z0-9]|$)/', $statusLower) || empty($statusLower));
        if ($isPendingEquipment): 
      ?>
      <button
        onclick="handleEquipmentAction(<?= (int)$row['id'] ?>, 'approve')"
        <?= $approveDisabledAttr ?>
        class="px-3 py-1 rounded-lg text-sm <?= $canAdminApprove ? 'bg-green-600 text-white hover:bg-green-700' : 'bg-gray-200 text-gray-500 cursor-not-allowed' ?>"
      >
        Approve
      </button>
      <button
        onclick="handleEquipmentAction(<?= (int)$row['id'] ?>, 'reject')"
        class="px-3 py-1 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 text-sm"
      >
        Reject
      </button>
      <?php endif; ?>
      <?php 
        // Show cancel button for both pending and approved bookings
        $canCancelEquipment = ($isPendingEquipment || $statusLower === 'approved');
        if ($canCancelEquipment): 
      ?>
      <button
        onclick="cancelEquipmentBooking(<?= (int)$row['id'] ?>)"
        class="px-3 py-1 bg-orange-500 text-white rounded-lg hover:bg-orange-600 text-sm"
      >
        Cancel
      </button>
      <?php endif; ?>
      <?php 
        // Only show delete button in rejected tab
        if ($currentTab === 'rejected'): 
      ?>
      <button
        onclick="confirmDelete(<?= (int)$row['id'] ?>)"
        class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
      >
        Delete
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

// Define essential functions first to ensure they're available for inline onclick handlers
function toggleSelectAll(checkbox) {
  if (!checkbox) return;
  const checkboxes = document.querySelectorAll('.booking-checkbox');
  const isChecked = checkbox.checked;
  checkboxes.forEach(cb => {
    cb.checked = isChecked;
  });
  updateBulkActions();
}

function updateBulkActions() {
  const bulkBar = document.getElementById('bulkActionsBar');
  const selectedCount = document.getElementById('selectedCount');
  const selectAll = document.getElementById('selectAll');
  
  if (!bulkBar || !selectedCount) {
    console.warn('Bulk actions bar or selected count element not found');
    return;
  }

  const checkboxes = document.querySelectorAll('.booking-checkbox:checked');
  const count = checkboxes.length;
  
  // Get current tab from body dataset
  const currentTab = document.body.dataset.currentTab || 'pending';
  
  // Hide all button groups first
  const pendingActions = document.getElementById('bulkActionsPending');
  const approvedActions = document.getElementById('bulkActionsApproved');
  const rejectedActions = document.getElementById('bulkActionsRejected');
  
  if (pendingActions) pendingActions.classList.add('hidden');
  if (approvedActions) approvedActions.classList.add('hidden');
  if (rejectedActions) rejectedActions.classList.add('hidden');
  
  // Show appropriate button group based on current tab
  if (count > 0) {
    bulkBar.classList.remove('hidden');
    selectedCount.textContent = `${count} selected`;
    
    if (currentTab === 'pending' && pendingActions) {
      pendingActions.classList.remove('hidden');
    } else if (currentTab === 'approved' && approvedActions) {
      approvedActions.classList.remove('hidden');
    } else if (currentTab === 'rejected' && rejectedActions) {
      rejectedActions.classList.remove('hidden');
    }
  } else {
    bulkBar.classList.add('hidden');
  }
  
  // Update select all checkbox state
  if (selectAll) {
    const allCheckboxes = document.querySelectorAll('.booking-checkbox');
    const allCount = allCheckboxes.length;
    selectAll.checked = allCount > 0 && count === allCount;
    selectAll.indeterminate = count > 0 && count < allCount;
  }
}

function clearSelection() {
  const selectAll = document.getElementById('selectAll');
  const checkboxes = document.querySelectorAll('.booking-checkbox');
  checkboxes.forEach(cb => cb.checked = false);
  if (selectAll) {
    selectAll.checked = false;
    selectAll.indeterminate = false;
  }
  updateBulkActions();
}

// Define bulkAction function immediately to ensure it's available for onclick handlers
function bulkAction(action) {
  console.log('bulkAction called with action:', action);
  
  // Verify SweetAlert2 is available
  if (typeof Swal === 'undefined') {
    alert('Error: SweetAlert2 is not loaded. Please refresh the page.');
    console.error('SweetAlert2 is not available');
    return;
  }
  
  try {
    // Get all checked checkboxes
    const checkboxes = document.querySelectorAll('.booking-checkbox:checked');
    console.log('Found checked checkboxes:', checkboxes.length);
    
    if (checkboxes.length === 0) {
      Swal.fire({
        title: 'No Selection',
        text: 'Please select at least one booking.',
        icon: 'warning',
        confirmButtonText: 'OK'
      });
      return;
    }

    // Build a rich metadata list for the selected bookings
    const selected = [];
    checkboxes.forEach(cb => {
      let rawValue = cb.value;
      if (!rawValue || rawValue === '') {
        rawValue = cb.getAttribute('data-booking-id') || cb.dataset.bookingId || '';
      }
      const id = parseInt(rawValue, 10);
      const status = (cb.getAttribute('data-status') || '').toLowerCase().trim();
      const requiresFaculty = (cb.getAttribute('data-requires-faculty') || '0') === '1';
      const facultyApproved = (cb.getAttribute('data-faculty-approved') || '').toLowerCase().trim();

      console.log('Checkbox meta:', { id, status, requiresFaculty, facultyApproved });

      if (!isNaN(id) && id > 0) {
        selected.push({ id, status, requiresFaculty, facultyApproved });
      } else {
        console.warn('Invalid checkbox value for bulk action:', rawValue, cb);
      }
    });

    if (selected.length === 0) {
      Swal.fire({
        title: 'Error',
        text: 'No valid booking IDs found. Please refresh the page and try again.',
        icon: 'error',
        confirmButtonText: 'OK'
      });
      return;
    }

    // Partition IDs based on action + faculty / status rules
    const ids = [];
    const skippedForFaculty = [];
    const skippedForStatus = [];

    const isPendingStatus = (status) => {
      const s = (status || '').toLowerCase().trim();
      return s === 'pending' || s === '' || s === null || /\bpending\b/.test(s);
    };

    const isApprovedStatus = (status) => {
      const s = (status || '').toLowerCase().trim();
      return s === 'approved';
    };

    selected.forEach(item => {
      const { id, status, requiresFaculty, facultyApproved } = item;

      if (action === 'approve') {
        // Only approve pending bookings with either no faculty requirement or already approved by faculty
        if (!isPendingStatus(status)) {
          skippedForStatus.push(id);
          return;
        }
        if (requiresFaculty && facultyApproved !== 'yes') {
          skippedForFaculty.push(id);
          return;
        }
        ids.push(id);
      } else if (action === 'reject') {
        // Reject only pending bookings
        if (!isPendingStatus(status)) {
          skippedForStatus.push(id);
          return;
        }
        ids.push(id);
      } else if (action === 'cancel') {
        // Cancel pending or approved bookings (these will move to History)
        if (!(isPendingStatus(status) || isApprovedStatus(status))) {
          skippedForStatus.push(id);
          return;
        }
        ids.push(id);
      } else if (action === 'delete') {
        // Delete only rejected bookings
        const s = (status || '').toLowerCase().trim();
        if (s !== 'rejected') {
          skippedForStatus.push(id);
          return;
        }
        ids.push(id);
      } else {
        // Unknown action – let existing validation handle it later
        ids.push(id);
      }
    });

    console.log('Bulk action partitioned IDs:', {
      action,
      toProcess: ids,
      skippedForFaculty,
      skippedForStatus
    });

    const hasFacultySkips = action === 'approve' && skippedForFaculty.length > 0;
    const allFacultySkipped = hasFacultySkips && ids.length === 0;
    const partialFacultySkipped = hasFacultySkips && ids.length > 0;

    // If approving and everything selected requires faculty approval -> show a clear popup and abort
    if (allFacultySkipped) {
      Swal.fire({
        title: 'Faculty Approval Required',
        html: 'None of the selected bookings can be approved yet. Faculty approval is still pending.',
        icon: 'warning',
        confirmButtonText: 'OK'
      });
      return;
    }

    if (ids.length === 0) {
      Swal.fire({
        title: 'Nothing to Update',
        text: 'None of the selected bookings are eligible for this bulk action.',
        icon: 'info',
        confirmButtonText: 'OK'
      });
      return;
    }

    // Build confirmation content with info about skipped bookings
    let baseHtml = `You selected <strong>${selected.length}</strong> booking(s).<br>` +
                   `<strong>${ids.length}</strong> will be processed.`;

    if (hasFacultySkips) {
      baseHtml += `<br><br><span class="text-sm text-yellow-700">` +
                  `${skippedForFaculty.length} booking(s) require faculty approval first and will be skipped.</span>`;
    }
    if (skippedForStatus.length > 0) {
      baseHtml += `<br><span class="text-sm text-gray-700">` +
                  `${skippedForStatus.length} booking(s) are not in a valid status for this action and will be skipped.</span>`;
    }

    const actionConfig = {
      approve: {
        title: partialFacultySkipped ? 'Partial Approval' : 'Approve Selected Bookings',
        html: partialFacultySkipped
          ? `You selected ${selected.length} booking(s).<br>
              ${ids.length} will be approved.<br>
              ${skippedForFaculty.length} require faculty approval and will be skipped.`
          : baseHtml,
        icon: partialFacultySkipped ? 'info' : 'question',
        confirmText: partialFacultySkipped ? 'Continue' : 'Approve',
        confirmColor: '#16a34a',
        input: false
      },
      reject: {
        title: 'Reject Selected Bookings',
        html: baseHtml + '<br><br>Optional: add a rejection reason below.',
        icon: 'warning',
        confirmText: 'Reject',
        confirmColor: '#dc2626',
        input: 'text',
        inputPlaceholder: 'Rejection reason (optional)'
      },
      cancel: {
        title: 'Cancel Selected Bookings',
        html: baseHtml + '<br><br>Optional: add a cancellation reason below.',
        icon: 'warning',
        confirmText: 'Cancel',
        confirmColor: '#ea580c',
        input: 'text',
        inputPlaceholder: 'Cancellation reason (optional)'
      },
      delete: {
        title: 'Delete Selected Bookings',
        html: baseHtml + '<br><br>These rejected bookings will be moved to History.',
        icon: 'warning',
        confirmText: 'Delete',
        confirmColor: '#6b7280',
        input: false
      }
    };
    
    const config = actionConfig[action];
    if (!config) {
      console.error('Invalid action:', action);
      return;
    }
    
    const swalConfig = {
      title: config.title,
      html: config.html,
      icon: config.icon,
      showCancelButton: true,
      confirmButtonText: config.confirmText,
      confirmButtonColor: config.confirmColor,
      cancelButtonText: 'Cancel',
      cancelButtonColor: '#6b7280',
      reverseButtons: true,
      focusCancel: true,
      allowOutsideClick: false,
      allowEscapeKey: true
    };
    
    if (config.input) {
      swalConfig.input = config.input;
      swalConfig.inputPlaceholder = config.inputPlaceholder;
      swalConfig.inputValue = '';
    }
    
    Swal.fire(swalConfig).then((result) => {
      if (result.isConfirmed) {
        console.log('User confirmed bulk action:', action, 'for IDs:', ids);
        
        // Validate IDs one more time before submission
        if (!ids || ids.length === 0) {
          Swal.fire({
            title: 'Error',
            text: 'No valid booking IDs to process.',
            icon: 'error',
            confirmButtonText: 'OK'
          });
          return;
        }
        
        // Create and submit form immediately
        const form = document.createElement('form');
        form.method = 'POST';
        // Use current page URL to ensure correct action
        form.action = window.location.pathname.split('/').pop() || 'equipment_bookings.php';
        form.style.display = 'none';
        console.log('Form action set to:', form.action);
        
        // Add bulk action
        const bulkActionInput = document.createElement('input');
        bulkActionInput.type = 'hidden';
        bulkActionInput.name = 'bulk_action';
        bulkActionInput.value = action;
        form.appendChild(bulkActionInput);
        
        // Add selected IDs - ensure each ID is added as a separate input with selected_ids[] name
        ids.forEach(id => {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'selected_ids[]';
          input.value = String(id); // Ensure value is a string
          form.appendChild(input);
          console.log('Added input for ID:', id);
        });
        
        // Add reason if provided
        if (config.input && result.value && result.value.trim()) {
          const reasonInput = document.createElement('input');
          reasonInput.type = 'hidden';
          reasonInput.name = action === 'reject' ? 'rejection_reason' : 'cancellation_reason';
          reasonInput.value = result.value.trim();
          form.appendChild(reasonInput);
        }
        
        // Add current tab and page
        const currentTabInput = document.createElement('input');
        currentTabInput.type = 'hidden';
        currentTabInput.name = 'current_tab';
        currentTabInput.value = document.body.dataset.currentTab || 'pending';
        form.appendChild(currentTabInput);
        
        const currentPageInput = document.createElement('input');
        currentPageInput.type = 'hidden';
        currentPageInput.name = 'current_page';
        currentPageInput.value = document.body.dataset.currentPage || '1';
        form.appendChild(currentPageInput);
        
        // Log form structure for debugging
        console.log('Form created with inputs:', {
          action: action,
          ids: ids,
          idsCount: ids.length,
          tab: currentTabInput.value,
          page: currentPageInput.value,
          formInputs: form.querySelectorAll('input').length
        });
        
        // Verify form has all required inputs
        const formInputs = form.querySelectorAll('input[name="selected_ids[]"]');
        if (formInputs.length !== ids.length) {
          console.error('Mismatch: Expected', ids.length, 'ID inputs, found', formInputs.length);
          Swal.fire({
            title: 'Error',
            text: 'Failed to prepare form data. Please try again.',
            icon: 'error',
            confirmButtonText: 'OK'
          });
          return;
        }
        
        // Log form data before submission
        const formData = new FormData(form);
        const formDataObj = {};
        for (let [key, value] of formData.entries()) {
          if (formDataObj[key]) {
            // Handle array values
            if (!Array.isArray(formDataObj[key])) {
              formDataObj[key] = [formDataObj[key]];
            }
            formDataObj[key].push(value);
          } else {
            formDataObj[key] = value;
          }
        }
        console.log('Form data to submit:', formDataObj);
        console.log('Form action:', form.action);
        console.log('Form method:', form.method);
        
        // Append to body and submit
        document.body.appendChild(form);
        
        // Add submit event listener for debugging
        form.addEventListener('submit', function(e) {
          console.log('Form submit event fired!');
          console.log('Form action:', this.action);
          console.log('Form method:', this.method);
        });
        
        // Submit form
        try {
          console.log('Calling form.submit() with IDs:', ids);
          form.submit();
          console.log('form.submit() called successfully');
        } catch (submitError) {
          console.error('Bulk form submission failed:', submitError);
          Swal.fire({
            title: 'Error',
            text: 'Failed to submit form. Please try again.',
            icon: 'error',
            confirmButtonText: 'OK'
          });
          // Remove form from DOM if submission failed
          document.body.removeChild(form);
        }
      } else {
        console.log('User cancelled bulk action');
      }
    }).catch((error) => {
      console.error('SweetAlert error:', error);
      Swal.fire({
        title: 'Error',
        text: 'An error occurred while processing the request.',
        icon: 'error',
        confirmButtonText: 'OK'
      });
    });
  } catch (error) {
    console.error('Bulk action error:', error);
    Swal.fire({
      title: 'Error',
      text: 'An error occurred: ' + (error.message || 'Unknown error'),
      icon: 'error',
      confirmButtonText: 'OK'
    });
  }
}

// Make function globally accessible immediately
window.bulkAction = bulkAction;

// Verify function is available
if (typeof window.bulkAction !== 'function') {
  console.error('CRITICAL: bulkAction function is not available on window object!');
} else {
  console.log('bulkAction function is available and ready');
}

function viewEquipmentBooking(id) {
  if (!id || id <= 0) {
    console.error('Invalid booking ID:', id);
    Swal.fire('Error', 'Invalid booking ID', 'error');
    return;
  }
  
  // Use the same behavior as walk-in booking details (includes inline Return/Finish options)
  fetch(`../functions/get_equipment_booking.php?id=${id}`)
    .then(response => {
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return response.json();
    })
    .then(data => {
      if (data && data.success) {
        const booking = data.booking;
        // reuse the detailed modal logic from walk-in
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

        // Determine if history and compute return/condition details (reuse walk-in logic)
        const historyStatuses = ['completed','deleted','canceled','cancelled','returned'];
        const statusNorm = (booking.status||'').toString().trim().toLowerCase();
        const isHistory = historyStatuses.includes(statusNorm);

        // Condition / return time logic: support different column names returned_at or return_time
        let condition = booking.equipment_status || 'Good';
        let returnTimeDisplay = 'N/A';
        let parsedReturnTime = null;
        const rawReturn = (booking.return_time || booking.returned_at || '').toString().trim();
        if (rawReturn && rawReturn !== '0000-00-00 00:00:00') {
          const timeOnly = /^\d{1,2}:\d{2}(:\d{2})?$/.test(rawReturn);
          let parseString = rawReturn;
          if (timeOnly) {
            const datePart = (booking.to_date && booking.to_date !== '0000-00-00') ? booking.to_date : ((booking.from_date && booking.from_date !== '0000-00-00') ? booking.from_date : new Date().toISOString().slice(0,10));
            parseString = datePart + ' ' + rawReturn;
          }
          const iso = parseString.replace(' ', 'T');
          const rtms = Date.parse(iso);
          if (!isNaN(rtms)) { parsedReturnTime = new Date(rtms); returnTimeDisplay = parsedReturnTime.toLocaleString(); }
        }

        // compute due datetime from to_date+end_time or from_date+end_time
        let dueDateTime = null;
        if (booking.to_date && booking.to_date !== '0000-00-00') {
          const t = (booking.end_time && booking.end_time !== '00:00:00') ? booking.end_time.substring(0,5) : '23:59';
          dueDateTime = new Date(booking.to_date + 'T' + t + ':00');
        } else if (booking.from_date) {
          const t = (booking.end_time && booking.end_time !== '00:00:00') ? booking.end_time.substring(0,5) : '23:59';
          dueDateTime = new Date(booking.from_date + 'T' + t + ':00');
        }
        let returnStatusLabel = 'Not Returned';
        if (parsedReturnTime && dueDateTime) {
          returnStatusLabel = parsedReturnTime.getTime() <= dueDateTime.getTime() ? 'On Time' : 'Overdue';
        } else if (parsedReturnTime) {
          returnStatusLabel = 'Returned';
        }

        // Compute a CSS class for the booking status to show in the modal
        const statusClassMap = {
          'walk-in': 'bg-blue-100 text-blue-700',
          'walkin': 'bg-blue-100 text-blue-700',
          'approved': 'bg-green-100 text-green-700',
          'done': 'bg-green-100 text-green-700',
          'completed': 'bg-green-100 text-green-700',
          'pending': 'bg-yellow-100 text-yellow-700',
          'canceled': 'bg-gray-100 text-gray-700',
          'cancelled': 'bg-gray-100 text-gray-700',
          'deleted': 'bg-red-100 text-red-700'
        };
        const statusClassKey = statusNorm || 'approved';
        const statusPillClass = statusClassMap[statusClassKey] || 'bg-red-100 text-red-700';

        const borrowedQty = parseInt(booking.quantity ?? '0', 10) || 0;
        const equipmentStatusNorm = (booking.equipment_status || '').toString().trim().toLowerCase();
        // Decide when to show Return controls:
        // - showReturnButton: controls the modal's top-level 'Return' confirm button — show only when status is exactly 'approved'
        // - showInlineReturn: controls the inline 'Apply Return' form inside the modal — only for approved bookings that are currently borrowed OR pending return
        const showReturnButton = statusNorm === 'approved';
        const showInlineReturn = borrowedQty > 0 && statusNorm === 'approved' && (equipmentStatusNorm === 'borrowed' || equipmentStatusNorm === 'pending return');

        // Show Pending Return badge if status is pending return
        const pendingReturnBadge = equipmentStatusNorm === 'pending return' 
          ? '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700 ml-2">Pending Return - Awaiting Admin Verification</span>' 
          : '';

        const inlineReturnSection = showInlineReturn ? `
          <div class="bg-white rounded-lg border border-gray-200 p-4 ${equipmentStatusNorm === 'pending return' ? 'border-yellow-300 bg-yellow-50' : ''}">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
              Return Items
              ${pendingReturnBadge}
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
              <div>
                <label class="block text-sm font-medium mb-1" for="inline-return-qty-${booking.id}">Quantity to return</label>
                <input type="number" id="inline-return-qty-${booking.id}" min="1" max="${borrowedQty}" value="${borrowedQty}" class="w-full border rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-green-500" />
                <p class="mt-1 text-xs text-gray-500">Borrowed: ${borrowedQty}</p>
              </div>
              <div>
                <label class="block text-sm font-medium mb-1" for="inline-return-status-${booking.id}">Mark as</label>
                <select id="inline-return-status-${booking.id}" class="w-full border rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                  <option value="Returned">Returned</option>
                  <option value="Damaged">Damaged</option>
                  <option value="Lost">Lost</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium mb-1" for="inline-return-time-${booking.id}">Return time</label>
                <input type="datetime-local" id="inline-return-time-${booking.id}" class="w-full border rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-green-500" value="${(new Date()).toISOString().slice(0,16)}" />
              </div>
              <div class="flex items-end">
                <button type="button" id="inline-return-submit-${booking.id}" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors w-full">
                  Apply Return
                </button>
              </div>
            </div>
            <p class="mt-2 text-xs text-gray-500">Mark items as returned, damaged, or lost directly from this booking.</p>
          </div>
        ` : '';

        // build content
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
                  ${( (booking.return_time || booking.returned_at) || isHistory) ? `
                    <div class="flex justify-between"><span class="font-medium text-gray-600">Condition:</span><span class="text-gray-900">${condition}</span></div>
                    <div class="flex justify-between"><span class="font-medium text-gray-600">Return Time:</span><span class="text-gray-900">${returnTimeDisplay} • ${returnStatusLabel}</span></div>
                  ` : ''}
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Type:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">Equipment</span></div>
                  <div class="flex justify-between"><span class="font-medium text-gray-600">Status:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${statusPillClass}">${booking.status || 'Not specified'}</span></div>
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
            ${inlineReturnSection}
          </div>
        `;

        Swal.fire({
          title: 'Equipment Booking Details',
          html: content,
          width: '1000px',
          showCloseButton: true,
          // Show the Return confirm button only when booking status is exactly 'Approved'
          showConfirmButton: !isHistory && showReturnButton,
          confirmButtonText: 'Return',
          customClass: { popup: 'text-left' },
          preConfirm: () => { openReturnDialog(booking); return false; },
          didOpen: () => {
            try {
              // Wire inline Apply Return button only if the inline return section is present
              if (showInlineReturn) {
                const btn = document.getElementById(`inline-return-submit-${booking.id}`);
                if (btn) {
                  btn.addEventListener('click', () => submitInlineReturn(booking.id));
                }
              }
            } catch(e) { }
          }
        });
      } else {
        Swal.fire('Error', 'Failed to load booking details', 'error');
      }
    })
    .catch(error => { console.error('Error:', error); Swal.fire('Error', 'Failed to load booking details', 'error'); });
}

async function openReturnDialog(booking) {
  const isFacility = booking.booking_type && booking.booking_type.toString().toLowerCase() === 'facility';
  const bodyHtml = isFacility ? `
      <div class="grid grid-cols-1 gap-3 text-left">
        <div>
          <label class="block text-sm font-medium mb-1">Finish time</label>
          <input type="datetime-local" id="ret_time" class="w-full border rounded p-2" value="${(new Date()).toISOString().slice(0,16)}">
        </div>
      </div>
    ` : `
      <div class="grid grid-cols-1 gap-3 text-left">
        <div class="flex justify-between"><div class="text-sm font-medium">Borrowed quantity</div><div class="text-sm">${booking.quantity}</div></div>
        <div>
          <label class="block text-sm font-medium mb-1">Return time</label>
          <input type="datetime-local" id="ret_time" class="w-full border rounded p-2" value="${(new Date()).toISOString().slice(0,16)}">
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Quantity to return</label>
          <input type="number" id="ret_qty" min="1" max="${booking.quantity}" value="${booking.quantity}" class="w-full border rounded p-2">
        </div>
        <div class="flex items-center gap-4">
          <label class="inline-flex items-center"><input type="checkbox" id="ret_damaged"> <span class="ml-2 text-sm">Damaged</span></label>
          <label class="inline-flex items-center"><input type="checkbox" id="ret_lost"> <span class="ml-2 text-sm">Lost</span></label>
        </div>
      </div>
    `;

  const { value: formValues } = await Swal.fire({
    title: `${isFacility ? 'Finish Early' : 'Return'} Booking #${booking.id}`,
    html: bodyHtml,
    focusConfirm: false,
    showCancelButton: true,
    confirmButtonText: isFacility ? 'Finish Early' : 'Apply Return',
    preConfirm: () => {
      const rt = document.getElementById('ret_time').value;
      if (!rt) { Swal.showValidationMessage('Please enter return time'); return false; }
      if (isFacility) {
        return { return_time: rt, return_qty: 1, damaged: false, lost: false };
      } else {
        const rq = parseInt(document.getElementById('ret_qty').value || '0',10);
        const damaged = document.getElementById('ret_damaged').checked;
        const lost = document.getElementById('ret_lost').checked;
        if (!rq || rq < 1) { Swal.showValidationMessage('Please enter a valid return quantity'); return false; }
        return { return_time: rt, return_qty: rq, damaged, lost };
      }
    }
  });

  if (!formValues) return;
  let mark = isFacility ? 'Completed' : 'Returned';
  if (!isFacility) { if (formValues.lost) mark = 'Lost'; else if (formValues.damaged) mark = 'Damaged'; }
  const body = new URLSearchParams();
  body.append('booking_id', booking.id);
  body.append('return_qty', formValues.return_qty || 1);
  body.append('mark_status', mark);
  // This page is for regular equipment bookings, not walk-ins
  body.append('booking_source', 'regular');
  body.append('return_time', formValues.return_time);
  body.append('admin_force', '1');

  const res = await fetch('../process_return.php', { method: 'POST', body });
  const data = await res.json();
  if (data.success) { Swal.fire('Done', data.forced ? 'Return processed (forced)' : 'Return processed', 'success'); location.reload(); }
  else { Swal.fire('Error', data.message || 'Failed to process return', 'error'); }
}

function submitInlineReturn(bookingId) {
  const qtyInput = document.getElementById(`inline-return-qty-${bookingId}`);
  const statusSelect = document.getElementById(`inline-return-status-${bookingId}`);
  const timeInput = document.getElementById(`inline-return-time-${bookingId}`);

  if (!qtyInput || !statusSelect) {
    Swal.fire('Error', 'Return controls are not available for this booking.', 'error');
    return;
  }

  const qty = parseInt(qtyInput.value || '0', 10);
  const maxQty = parseInt(qtyInput.getAttribute('max') || '0', 10);

  if (!qty || qty < 1) {
    Swal.fire('Invalid Quantity', 'Please enter a valid quantity to return.', 'warning');
    return;
  }
  if (qty > maxQty) {
    Swal.fire('Quantity Too High', `You can return at most ${maxQty} item(s).`, 'warning');
    return;
  }

  const status = statusSelect.value || 'Returned';
  const body = new URLSearchParams();
  body.append('booking_id', bookingId);
  body.append('return_qty', qty);
  body.append('mark_status', status);
  body.append('booking_source', 'regular');
  if (timeInput && timeInput.value) {
    body.append('return_time', timeInput.value);
  }

  fetch('../process_return.php', { method: 'POST', body })
    .then(res => res.json())
    .then(data => {
      if (data && data.success) {
        Swal.fire('Done', 'Return processed successfully.', 'success').then(() => location.reload());
      } else {
        Swal.fire('Error', (data && data.message) || 'Failed to process return.', 'error');
      }
    })
    .catch(error => {
      console.error('Inline return error:', error);
      Swal.fire('Error', 'Failed to process return.', 'error');
    });
}

function confirmDelete(id) {
  if (!id || id <= 0) {
    console.error('Invalid booking ID:', id);
    Swal.fire('Error', 'Invalid booking ID', 'error');
    return;
  }
  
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
      const tab = body.dataset.currentTab || 'pending';
      const page = body.dataset.currentPage || '1';
      window.location.href = `equipment_bookings.php?delete_id=${id}&tab=${encodeURIComponent(tab)}&page=${encodeURIComponent(page)}`;
    }
  });
}

// Functions moved to top of script for early availability

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
  // Initialize bulk actions bar visibility
  updateBulkActions();
  
  // Attach event listeners to bulk action buttons (backup to inline onclick)
  const bulkApproveBtn = document.getElementById('bulkApproveBtn');
  const bulkRejectBtn = document.getElementById('bulkRejectBtn');
  const bulkCancelBtn = document.getElementById('bulkCancelBtn');
  const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
  
  if (bulkApproveBtn) {
    bulkApproveBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      if (typeof bulkAction === 'function') {
        bulkAction('approve');
      }
    });
  }
  
  if (bulkRejectBtn) {
    bulkRejectBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      if (typeof bulkAction === 'function') {
        bulkAction('reject');
      }
    });
  }
  
  if (bulkCancelBtn) {
    bulkCancelBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      if (typeof bulkAction === 'function') {
        bulkAction('cancel');
      }
    });
  }
  
  if (bulkDeleteBtn) {
    bulkDeleteBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      if (typeof bulkAction === 'function') {
        bulkAction('delete');
      }
    });
  }
  
  // Ensure all checkboxes trigger updateBulkActions
  const checkboxes = document.querySelectorAll('.booking-checkbox');
  checkboxes.forEach(cb => {
    cb.addEventListener('change', updateBulkActions);
  });
  
  // Ensure select all checkbox works
  const selectAll = document.getElementById('selectAll');
  if (selectAll) {
    selectAll.addEventListener('change', function(e) {
      toggleSelectAll(e.target);
    });
  }
});

function handleEquipmentAction(id, action) {
  if (!id || id <= 0) {
    console.error('Invalid booking ID:', id);
    Swal.fire('Error', 'Invalid booking ID', 'error');
    return;
  }
  
  const actionConfig = {
    approve: {
      title: 'Approve Booking',
      text: 'Confirm approval for this equipment booking?',
      confirmText: 'Approve',
      confirmColor: '#16a34a',
      url: `../functions/approve_equipment_booking.php?id=${id}`
    },
    reject: {
      title: 'Reject Booking',
      text: 'Reject this equipment booking? This action cannot be undone.',
      confirmText: 'Reject',
      confirmColor: '#f59e0b',
      url: `../functions/reject_equipment_booking.php?id=${id}`
    }
  };

  const config = actionConfig[action];
  if (!config) {
    console.error('Invalid action:', action);
    return;
  }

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
      const body = document.body;
      const currentTab = body.dataset.currentTab || 'pending';
      const currentPage = body.dataset.currentPage || '1';
      let nextTab = currentTab;
      if (action === 'reject') {
        nextTab = 'rejected';
      }

      const separator = config.url.includes('?') ? '&' : '?';
      const redirectUrl = `${config.url}${separator}next_tab=${encodeURIComponent(nextTab)}&page=${encodeURIComponent(currentPage)}`;
      window.location.href = redirectUrl;
    }
  });
}

function cancelEquipmentBooking(id) {
  if (!id || id <= 0) {
    console.error('Invalid booking ID:', id);
    Swal.fire('Error', 'Invalid booking ID', 'error');
    return;
  }
  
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

    const formData = new FormData();
    formData.append('id', id);
    formData.append('booking_type', 'equipment');
    formData.append('reason', 'Cancelled by admin');

    fetch('../functions/cancel_booking.php', {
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
        Swal.fire('Cancelled!', data.message || 'Booking cancelled successfully', 'success').then(() => {
          location.reload();
        });
      } else {
        Swal.fire('Error', (data && data.message) || 'Failed to cancel booking', 'error');
      }
    })
    .catch(error => {
      console.error('Error:', error);
      Swal.fire('Error', 'Failed to cancel booking: ' + (error.message || 'Unknown error'), 'error');
    });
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
