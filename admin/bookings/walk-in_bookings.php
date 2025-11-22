  <?php
  session_start();
  require_once __DIR__ . '/../../includes/db_connect.php';

  // Enable error reporting for debugging
  error_reporting(E_ALL);
  ini_set('display_errors', 1);

  // Redirect if not logged in
  if (!isset($_SESSION['username'])) {
      header("Location: ../login.php");
      exit();
  }

  // --- DELETE BOOKING (SOFT DELETE - MOVES TO HISTORY) ---
  if (isset($_GET['delete_id'])) {
      $delete_id = intval($_GET['delete_id']);
    
    // First, let's check what the current status is
    $checkStmt = $conn->prepare("SELECT id, status FROM walkin_bookings WHERE id = ?");
    $checkStmt->bind_param("i", $delete_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
      
      // Debug: Let's see all records to understand the issue
      $debugStmt = $conn->prepare("SELECT id, status, fname, lname FROM walkin_bookings ORDER BY id DESC LIMIT 5");
      $debugStmt->execute();
      $debugResult = $debugStmt->get_result();
      $debugRecords = [];
      while ($debugRow = $debugResult->fetch_assoc()) {
          $debugRecords[] = "ID: " . $debugRow['id'] . ", Status: '" . ($debugRow['status'] ?: 'NULL') . "', Name: " . $debugRow['fname'] . " " . $debugRow['lname'];
      }
      $debugStmt->close();
    
    if ($checkResult && $checkResult->num_rows > 0) {
        // Soft delete: set status to 'Deleted'
        $updateStmt = $conn->prepare("UPDATE walkin_bookings SET status = 'Deleted' WHERE id = ?");
        $updateStmt->bind_param("i", $delete_id);
        if ($updateStmt->execute()) {
            // Verify the change
            $verifyStmt = $conn->prepare("SELECT status FROM walkin_bookings WHERE id = ?");
            $verifyStmt->bind_param("i", $delete_id);
            $verifyStmt->execute();
            $verifyResult = $verifyStmt->get_result();
            $newRecord = $verifyResult ? $verifyResult->fetch_assoc() : null;
            $newStatus = $newRecord ? ($newRecord['status'] ?: 'NULL') : 'NOT_FOUND';
            $verifyStmt->close();
            
            $_SESSION['success'] = "Booking deleted! Status is now: '$newStatus'. ID: $delete_id";
            unset($_SESSION['auto_archive_run']);
        } else {
            $_SESSION['error'] = "MySQL Error during delete: " . $conn->error;
        }
        $updateStmt->close();
    } else {
        $_SESSION['error'] = "Booking with ID $delete_id not found in database.";
    }
    $checkStmt->close();
      
      // Redirect back to the same tab
      $currentTab = isset($_GET['tab']) ? $_GET['tab'] : 'equipment';
      header("Location: walk-in_bookings.php?tab=" . $currentTab);
      exit();
  }

  // --- BULK STATUS UPDATE (CANCEL/REJECT) ---
  // Log ALL POST requests to this page for debugging
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $debugLogFile = __DIR__ . '/bulk_update_walkin.log';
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
      $logFile = __DIR__ . '/bulk_update_walkin.log';
      $logMessage = function($message) use ($logFile) {
          $timestamp = date('Y-m-d H:i:s');
          $logEntry = "[{$timestamp}] {$message}" . PHP_EOL;
          $result = @file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
          if ($result === false) {
              $error = error_get_last();
              error_log("WALK-IN BULK UPDATE LOG ERROR: Cannot write to {$logFile}. Error: " . ($error['message'] ?? 'Unknown error'));
          }
          error_log($message);
      };
      
      $logMessage("=== WALK-IN BULK ACTION STARTED ===");
      $logMessage("POST data: " . json_encode($_POST));
      error_log("Bulk action POST received: action=" . ($_POST['bulk_action'] ?? 'none') . ", ids=" . json_encode($_POST['selected_ids'] ?? []));
      
      $selected_ids = $_POST['selected_ids'];
      $bulk_action = $_POST['bulk_action'] ?? '';
      
      if (!is_array($selected_ids) || empty($selected_ids)) {
          $logMessage("ERROR: No bookings selected");
          $_SESSION['error'] = "No bookings selected.";
          $currentTab = isset($_POST['current_tab']) ? $_POST['current_tab'] : 'equipment';
          header("Location: walk-in_bookings.php?tab=" . urlencode($currentTab));
          exit();
      }
      
      if (!in_array($bulk_action, ['cancel', 'reject'])) {
          $logMessage("ERROR: Invalid action specified: " . $bulk_action);
          $_SESSION['error'] = "Invalid action specified.";
          $currentTab = isset($_POST['current_tab']) ? $_POST['current_tab'] : 'equipment';
          header("Location: walk-in_bookings.php?tab=" . urlencode($currentTab));
          exit();
      }
      
      // Sanitize all IDs
      $ids = array_map('intval', $selected_ids);
      $ids = array_filter($ids, function($id) { return $id > 0; });
      
      if (empty($ids)) {
          $logMessage("ERROR: Invalid booking IDs provided");
          $_SESSION['error'] = "Invalid booking IDs provided.";
          $currentTab = isset($_POST['current_tab']) ? $_POST['current_tab'] : 'equipment';
          header("Location: walk-in_bookings.php?tab=" . urlencode($currentTab));
          exit();
      }
      
      $logMessage("Sanitized IDs: " . json_encode($ids));
      
      $placeholders = str_repeat('?,', count($ids) - 1) . '?';
      $updatedCount = 0;
      $errorMsg = '';
      
      if ($bulk_action === 'cancel') {
          $logMessage("Processing CANCEL action for walk-in bookings");
          // Note: walkin_bookings table doesn't have cancellation_reason column, only status
          $updateStmt = $conn->prepare("UPDATE walkin_bookings SET status = 'Canceled' WHERE id IN ($placeholders) AND status = 'Walk-in'");
          if (!$updateStmt) {
              $errorMsg = "Prepare failed: " . $conn->error;
              $logMessage("CANCEL DB ERROR: " . $errorMsg);
          } else {
              $updateStmt->bind_param(str_repeat('i', count($ids)), ...$ids);
              if ($updateStmt->execute()) {
                  $updatedCount = $updateStmt->affected_rows;
                  $logMessage("CANCEL SUCCESS: Updated $updatedCount booking(s)");
              } else {
                  $errorMsg = "Execute failed: " . $updateStmt->error;
                  $logMessage("CANCEL DB ERROR: " . $errorMsg);
              }
              $updateStmt->close();
          }
          if ($updatedCount > 0) {
              $_SESSION['success'] = "Cancelled {$updatedCount} booking(s).";
          } else {
              $_SESSION['error'] = $errorMsg ?: "No bookings were updated. They may already be in a final status.";
          }
      } elseif ($bulk_action === 'reject') {
          $logMessage("Processing REJECT action for walk-in bookings");
          // Note: walkin_bookings table doesn't have rejection_reason column, only status
          // Using 'Deleted' status for rejected walk-in bookings as the table doesn't have 'Rejected' in enum
          $updateStmt = $conn->prepare("UPDATE walkin_bookings SET status = 'Deleted' WHERE id IN ($placeholders) AND status = 'Walk-in'");
          if (!$updateStmt) {
              $errorMsg = "Prepare failed: " . $conn->error;
              $logMessage("REJECT DB ERROR: " . $errorMsg);
          } else {
              $updateStmt->bind_param(str_repeat('i', count($ids)), ...$ids);
              if ($updateStmt->execute()) {
                  $updatedCount = $updateStmt->affected_rows;
                  $logMessage("REJECT SUCCESS: Updated $updatedCount booking(s)");
              } else {
                  $errorMsg = "Execute failed: " . $updateStmt->error;
                  $logMessage("REJECT DB ERROR: " . $errorMsg);
              }
              $updateStmt->close();
          }
          if ($updatedCount > 0) {
              $_SESSION['success'] = "Rejected {$updatedCount} booking(s).";
          } else {
              $_SESSION['error'] = $errorMsg ?: "No bookings were updated. They may already be in a final status.";
          }
      }
      
      $logMessage("=== WALK-IN BULK ACTION COMPLETED ===");
      
      $currentTab = isset($_POST['current_tab']) ? $_POST['current_tab'] : 'equipment';
      header("Location: walk-in_bookings.php?tab=" . urlencode($currentTab));
      exit();
  }

  // --- ENHANCED DATA FILTERING FOR THREE TABS ---
  $limit  = 10;
  $page   = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
  $offset = ($page - 1) * $limit;

  // Get active tab (default to 'equipment')
  $activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'equipment';

  // Order direction: history -> newest first (DESC), other tabs -> oldest first (ASC)
  $orderDirection = ($activeTab === 'history') ? 'DESC' : 'ASC';

  // --- AUTO-ARCHIVE EXPIRED BOOKINGS ---
  // This function automatically moves expired bookings to history
  function autoArchiveExpiredBookings($conn) {
    // Use TIMESTAMP comparison for consistency with other booking types
    // Compute the booking end datetime (use to_date if present, otherwise from_date) and end_time (or 23:59:59 if missing)
    $conditions = "TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(NULLIF(end_time,'00:00:00'), '23:59:59')) < NOW()";

    // Facilities -> mark as Completed
    $facQuery = "UPDATE walkin_bookings SET status = 'Completed' WHERE booking_type = 'facility' AND status = 'Walk-in' AND " . $conditions;
    $res1 = $conn->query($facQuery);
    $count1 = ($res1 ? $conn->affected_rows : 0);

    // Equipment -> mark as Completed
    $eqQuery = "UPDATE walkin_bookings SET status = 'Completed' WHERE booking_type = 'equipment' AND status = 'Walk-in' AND " . $conditions;
    $res2 = $conn->query($eqQuery);
    $count2 = ($res2 ? $conn->affected_rows : 0);

    return $count1 + $count2;
  }

  // Run auto-archive on every page load to ensure real-time updates
  $archivedCount = autoArchiveExpiredBookings($conn);
  
  // Optional: Log the auto-archive activity
  if ($archivedCount > 0) {
      error_log("Auto-archived $archivedCount expired walk-in bookings");
  }

  // Base query for fetching bookings with item names
  $baseQuery = "
      SELECT w.*,
            CONCAT(w.fname, ' ', IF(w.mname IS NOT NULL AND w.mname != '', CONCAT(LEFT(w.mname,1),'. '), ''), w.lname) AS requester,
            COALESCE(e.name, f.name) AS item_name
      FROM walkin_bookings w
      LEFT JOIN equipment e ON w.item_id = e.id AND w.booking_type = 'equipment'
      LEFT JOIN facilities f ON w.item_id = f.id AND w.booking_type = 'facility'
  ";

  // Define tab-specific conditions
  $tabConditions = [
  'equipment' => "w.booking_type = 'equipment' AND COALESCE(w.status, '') NOT IN ('Deleted', 'Completed', 'Canceled')",
  'facility' => "w.booking_type = 'facility' AND COALESCE(w.status, '') NOT IN ('Deleted', 'Completed', 'Canceled')",
  'history' => "COALESCE(w.status, '') IN ('Deleted', 'Completed', 'Canceled')"
  ];

  // Count total rows for active tab
  $countSql = "SELECT COUNT(*) AS total FROM walkin_bookings w WHERE " . $tabConditions[$activeTab];
  $countResult = $conn->query($countSql);
  if (!$countResult) {
      die("Count query failed: " . $conn->error . "<br>Query: " . $countSql);
  }
  $totalRows = $countResult->fetch_assoc()['total'];
  $totalPages = ceil($totalRows / $limit);

  // Get counts for all tabs (for display in tab headers)
  $tabCounts = [];
  foreach ($tabConditions as $tab => $condition) {
      $tabCountSql = "SELECT COUNT(*) AS total FROM walkin_bookings w WHERE " . $condition;
      $tabCountResult = $conn->query($tabCountSql);
      if (!$tabCountResult) {
          die("Tab count query failed for $tab: " . $conn->error . "<br>Query: " . $tabCountSql);
      }
      $tabCounts[$tab] = $tabCountResult->fetch_assoc()['total'];
  }

  // Debug: Let's see what records exist with 'Deleted' status
  $debugSql = "SELECT id, status, booking_type FROM walkin_bookings WHERE status = 'Deleted'";
  $debugResult = $conn->query($debugSql);
  if ($debugResult && $debugResult->num_rows > 0) {
      error_log("DEBUG: Found " . $debugResult->num_rows . " deleted bookings");
      while ($debugRow = $debugResult->fetch_assoc()) {
          error_log("DEBUG: ID " . $debugRow['id'] . " - Status: '" . $debugRow['status'] . "' - Type: " . $debugRow['booking_type']);
      }
  }

  // Fetch bookings for active tab
  $sql = $baseQuery . " WHERE " . $tabConditions[$activeTab] . " ORDER BY w.created_at {$orderDirection} LIMIT $limit OFFSET $offset";
  $result = $conn->query($sql);
  if (!$result) {
      die("Main query failed: " . $conn->error . "<br>Query: " . $sql);
  }
  ?>

  <!DOCTYPE html>
  <html lang="en">
  <head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EFMS | Walk-in Bookings</title>
  <link rel="icon" type="image/png" href="../../assets/logo.png">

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
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box;
    margin: 0;
  }

  /* Tab Navigation Styling */
  .tab-nav {
      border-bottom: 1px solid #e5e7eb;
      margin-bottom: 1.5rem;
  }

  .tab-button {
      padding: 0.75rem 1.5rem;
      margin-right: 0.5rem;
      border: none;
      background: none;
      color: #6b7280;
      font-weight: 500;
      font-size: 0.875rem;
      cursor: pointer;
      border-bottom: 2px solid transparent;
      transition: all 0.2s ease;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
  }

  .tab-button:hover {
      color: #374151;
      border-bottom-color: #d1d5db;
  }

  .tab-button.active {
      color: #059669;
      border-bottom-color: #059669;
      font-weight: 600;
  }

  .tab-count {
      background: #f3f4f6;
      color: #6b7280;
      padding: 0.125rem 0.5rem;
      border-radius: 9999px;
      font-size: 0.75rem;
      font-weight: 600;
  }

  .tab-button.active .tab-count {
      background: #d1fae5;
      color: #059669;
  }

  /* Status Pills */
  .status-pill {
      display: inline-flex;
      align-items: center;
      padding: 0.25rem 0.75rem;
      border-radius: 9999px;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
  }

  .status-walkin { background-color: #dbeafe; color: #1d4ed8; }
  .status-approved { background-color: #d1fae5; color: #059669; }
  .status-pending { background-color: #fef3c7; color: #d97706; }
  .status-rejected { background-color: #fee2e2; color: #dc2626; }
  .status-completed { background-color: #d1fae5; color: #059669; }
  .status-canceled { background-color: #f3f4f6; color: #6b7280; }
  .status-deleted { background-color: #fef2f2; color: #991b1b; }
  </style>
  </head>
  <body class="bg-gray-50 flex min-h-screen">

  <?php include '../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 md:ml-72 overflow-auto relative bg-gray-50">
    <!-- Enhanced Mobile Top Bar -->
    <div class="flex items-center justify-between p-4 bg-white/95 backdrop-blur-md shadow-lg md:hidden sticky top-0 z-30 border-b border-gray-100">
      <button onclick="toggleSidebar()" class="text-green-600 hover:text-green-700 focus:outline-none transition-all duration-300 hover:scale-110 p-2 rounded-xl hover:bg-green-50">
        <i data-lucide="menu" class="w-6 h-6"></i>
      </button>
      <div class="flex items-center gap-3">
        <img src="../../assets/logo.png" alt="Logo" class="h-8 w-8 rounded-full shadow-md">
        <span class="font-bold text-lg bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent">EFMS Portal</span>
      </div>
      <div class="w-10"></div> <!-- Spacer for alignment -->
    </div>

  <main class="flex-1 bg-gray-100 min-h-screen p-6">

    <!-- Header Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-green-700">Walk-in Bookings</h1>
          <p class="text-gray-600 text-sm mt-1">Manage walk-in equipment and facility reservations</p>
        </div>
        <div class="flex items-center gap-3">
          <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            Refresh
          </button>
          <a href="../functions/add-booking.php" 
            class="bg-green-700 hover:bg-green-800 text-white px-4 py-2 rounded-lg font-medium transition flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            Add Booking
          </a>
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
    <?php if (isset($_SESSION['debug_info'])): ?>
      <div class="bg-blue-100 text-blue-700 px-4 py-2 rounded mb-4 text-xs">
        DEBUG: <?= $_SESSION['debug_info']; unset($_SESSION['debug_info']); ?>
      </div>
    <?php endif; ?>

    <!-- Main Content Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
      <!-- Tab Navigation -->
      <div class="tab-nav">
        <a href="?tab=equipment&page=1" class="tab-button <?= $activeTab === 'equipment' ? 'active' : '' ?>">
          Equipment
          <span class="tab-count"><?= $tabCounts['equipment'] ?></span>
        </a>
        <a href="?tab=facility&page=1" class="tab-button <?= $activeTab === 'facility' ? 'active' : '' ?>">
          Facilities
          <span class="tab-count"><?= $tabCounts['facility'] ?></span>
        </a>
        <a href="?tab=history&page=1" class="tab-button <?= $activeTab === 'history' ? 'active' : '' ?>">
          History
          <span class="tab-count"><?= $tabCounts['history'] ?></span>
        </a>
      </div>

      <!-- Bulk Actions Bar -->
      <div id="bulkActionsBar" class="hidden mb-4 bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
        <div class="flex items-center gap-4">
          <span id="selectedCount" class="text-sm font-semibold text-gray-700">0 selected</span>
          <button type="button" id="bulkCancelBtn" class="px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600 text-sm font-semibold">
            Cancel Selected
          </button>
        </div>
        <button onclick="clearSelection()" class="text-sm text-gray-600 hover:text-gray-800">Clear Selection</button>
      </div>

      <!-- Table Container -->
  <div class="overflow-x-auto bg-white rounded-2xl shadow-lg h-[650px]">
      <table class="w-full border-collapse text-sm">
        <thead class="bg-green-700 text-white sticky top-0">
          <tr>
            <th class="p-3 text-left font-semibold w-12">
              <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)" class="w-4 h-4 text-green-600 bg-gray-100 border-gray-300 rounded focus:ring-green-500">
            </th>
            <th class="p-3 text-left font-semibold">#</th>
            <th class="p-3 text-left font-semibold">Booking ID</th>
            <?php if ($activeTab === 'equipment'): ?>
              <th class="p-3 text-left font-semibold">Equipment Name</th>
            <?php elseif ($activeTab === 'facility'): ?>
              <th class="p-3 text-left font-semibold">Facility Name</th>
            <?php else: ?>
              <th class="p-3 text-left font-semibold">Item/Facility Name</th>
            <?php endif; ?>
            <th class="p-3 text-left font-semibold">Date & Time of Use</th>
            <th class="p-3 text-left font-semibold">Requester</th>
            <th class="p-3 text-left font-semibold">Status</th>
            <th class="p-3 text-left font-semibold">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <?php
          $counter = 1;
          if ($result->num_rows === 0):
          ?>
          <tr>
            <td colspan="8" class="p-6 text-center text-gray-500">No bookings found.</td>
          </tr>
          <?php
          else:
          while ($row = $result->fetch_assoc()):
              $requester    = !empty($row['requester']) ? htmlspecialchars($row['requester']) : '-';
              $role         = !empty($row['role']) ? htmlspecialchars($row['role']) : '-';
              $department   = !empty($row['department']) ? htmlspecialchars($row['department']) : '-';
              $booking_type = !empty($row['booking_type']) ? htmlspecialchars($row['booking_type']) : '-';
              $purpose      = !empty($row['purpose']) ? htmlspecialchars($row['purpose']) : '';
              $from_date    = !empty($row['from_date']) && $row['from_date']!=='0000-00-00' ? date("F j, Y", strtotime($row['from_date'])) : '-';
              $to_date      = !empty($row['to_date']) && $row['to_date']!=='0000-00-00' ? date("F j, Y", strtotime($row['to_date'])) : '-';
              $start_time   = !empty($row['start_time']) && $row['start_time']!=='00:00:00' ? date("h:i A", strtotime($row['start_time'])) : '-';
              $end_time     = !empty($row['end_time']) && $row['end_time']!=='00:00:00' ? date("h:i A", strtotime($row['end_time'])) : '-';
              $status       = !empty($row['status']) ? htmlspecialchars($row['status']) : '-';
              $equipment_status = !empty($row['equipment_status']) ? htmlspecialchars($row['equipment_status']) : '';
              $item_name    = !empty($row['item_name']) ? htmlspecialchars($row['item_name']) : '-';
              
              // Check if this is a pending return
              $isPendingReturn = (strtolower(trim($equipment_status)) === 'pending return');
              
              // Format date and time display
              $dateTimeDisplay = '';
              if (!empty($row['from_date']) && $row['from_date'] !== '0000-00-00') {
                  $dateTimeDisplay = date("M d, Y", strtotime($row['from_date']));
                  if (!empty($row['start_time']) && $row['start_time'] !== '00:00:00') {
                      $dateTimeDisplay .= ' (' . date("h:i A", strtotime($row['start_time']));
                      if (!empty($row['end_time']) && $row['end_time'] !== '00:00:00') {
                          $dateTimeDisplay .= ' - ' . date("h:i A", strtotime($row['end_time']));
                      }
                      $dateTimeDisplay .= ')';
                  }
              } else {
                  $dateTimeDisplay = '-';
              }
              
              // Map status to CSS class
              $statusLower = strtolower(trim($status));
              $statusClass = 'status-pill ';
              switch ($statusLower) {
                  case 'walk-in':
                      $statusClass .= 'status-walkin';
                      break;
                  case 'approved':
                      $statusClass .= 'status-approved';
                      break;
            case 'done':
              // Treat 'Done' as a completed/green status
              $statusClass .= 'status-completed';
              break;
                  case 'pending':
                      $statusClass .= 'status-pending';
                      break;
                  case 'completed':
                      $statusClass .= 'status-completed';
                      break;
                  case 'canceled':
                  case 'cancelled':
                      $statusClass .= 'status-canceled';
                      break;
                  case 'deleted':
                      $statusClass .= 'status-deleted';
                      break;
                  default:
                      $statusClass .= 'status-rejected';
              }
          ?>
  <tr class="hover:bg-gray-50">
    <td class="p-3">
      <input type="checkbox" name="selected_bookings[]" value="<?= (int)$row['id'] ?>" class="booking-checkbox w-4 h-4 text-green-600 bg-gray-100 border-gray-300 rounded focus:ring-green-500" onchange="updateBulkActions()">
    </td>
    <td class="p-3 font-medium text-gray-900"><?= $counter ?></td>
    <td class="p-3">
      <span class="font-medium text-green-600">#<?= str_pad($row['id'], 6, '0', STR_PAD_LEFT) ?></span>
    </td>
    <td class="p-3">
      <div class="font-medium text-gray-900"><?= $item_name ?></div>
      <?php if ($activeTab === 'history'): ?>
        <div class="text-xs text-gray-500"><?= ucfirst($booking_type) ?></div>
      <?php endif; ?>
    </td>
    <td class="p-3">
      <div class="text-gray-900"><?= $dateTimeDisplay ?></div>
    </td>
    <td class="p-3">
      <div class="font-medium text-gray-900"><?= $requester ?></div>
      <div class="text-xs text-gray-500"><?= $role ?> • <?= $department ?></div>
    </td>
    <td class="p-3">
      <div class="flex flex-col gap-1">
        <span class="<?= $statusClass ?>"><?= $status ?></span>
        <?php if ($isPendingReturn): ?>
          <span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Pending Return - Awaiting Verification</span>
        <?php endif; ?>
      </div>
    </td>
    <td class="p-3">
      <div class="flex gap-2">
        <button
          onclick="viewWalkinBooking(<?= (int)$row['id'] ?>)"
          class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm font-medium transition-colors"
        >
          View
        </button>
        <?php 
          // Show cancel button for active walk-in bookings (not in history)
          $walkinStatus = strtolower(trim($row['status'] ?? ''));
          if ($activeTab !== 'history' && $walkinStatus === 'walk-in'): 
        ?>
        <button
          onclick="cancelWalkinBooking(<?= (int)$row['id'] ?>, '<?= htmlspecialchars($row['booking_type']) ?>')"
          class="px-3 py-1 bg-orange-500 text-white rounded-lg hover:bg-orange-600 text-sm font-medium transition-colors"
        >
          Cancel
        </button>
        <?php endif; ?>
        <?php 
          // Only show delete button in history tab for walk-in bookings
          if ($activeTab === 'history'): 
        ?>
        <button
          onclick="confirmDelete(<?= (int)$row['id'] ?>)"
          class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm font-medium transition-colors"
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
      <?php if ($totalPages > 1): ?>
      <div class="mt-6 flex justify-center items-center gap-4">
        <a href="?tab=<?= $activeTab ?>&page=<?= max(1, $page-1) ?>" 
          class="flex items-center px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition">
          <i data-lucide="chevron-left" class="w-4 h-4 mr-1"></i> Prev
        </a>
        <span class="px-4 py-2 text-gray-700 font-medium">Page <?= $page ?> of <?= $totalPages ?></span>
        <a href="?tab=<?= $activeTab ?>&page=<?= min($totalPages, $page+1) ?>" 
          class="flex items-center px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition">
          Next <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
        </a>
      </div>
      <?php endif; ?>

      <!-- Empty State -->
      <?php if ($totalRows === 0): ?>
      <div class="text-center py-12">
        <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
        </svg>
        <h3 class="text-lg font-medium text-gray-900 mb-2">No <?= ucfirst($activeTab) ?> Bookings</h3>
        <p class="text-gray-500">
          <?php if ($activeTab === 'equipment'): ?>
            No equipment walk-in bookings found.
          <?php elseif ($activeTab === 'facility'): ?>
            No facility walk-in bookings found.
          <?php else: ?>
            No historical bookings found.
          <?php endif; ?>
        </p>
      </div>
      <?php endif; ?>
    </div>
  </main>

  <script>
  lucide.createIcons();

  // Attach event listeners to bulk action buttons - moved after function definition

  function viewWalkinBooking(id) {
    // Fetch booking details via AJAX
    fetch(`../functions/get_walkin_booking.php?id=${id}`)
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

          // Compute return/due status
          const historyStatuses = ['completed','deleted','canceled','cancelled','returned'];
          const statusNorm = (booking.status||'').toString().trim().toLowerCase();
          const isHistory = historyStatuses.includes(statusNorm);
          let condition = booking.equipment_status || 'Good';
          const equipmentStatusNorm = (booking.equipment_status || '').toString().trim().toLowerCase();
          const isPendingReturn = equipmentStatusNorm === 'pending return';
          let returnTimeDisplay = 'N/A';
          let parsedReturnTime = null;
          if (booking.return_time && booking.return_time !== '0000-00-00 00:00:00') {
            // Some installations store return_time as TIME only (HH:MM:SS).
            // If so, append a sensible date (prefer to_date, then from_date, then today) so Date.parse can work.
            let raw = booking.return_time;
            // Normalize NULL/empty checks
            raw = (raw === null || raw === undefined) ? '' : raw.toString().trim();
            if (raw.length > 0) {
              // Detect time-only format like '14:30:00' or '14:30'
              const timeOnly = /^\d{1,2}:\d{2}(:\d{2})?$/.test(raw);
              let parseString = raw;
              if (timeOnly) {
                // choose a date: prefer to_date, then from_date, else today
                const datePart = (booking.to_date && booking.to_date !== '0000-00-00') ? booking.to_date : ((booking.from_date && booking.from_date !== '0000-00-00') ? booking.from_date : new Date().toISOString().slice(0,10));
                parseString = datePart + ' ' + raw;
              }
              // Ensure ISO-like format for Date.parse by replacing space with 'T' where needed
              const iso = parseString.replace(' ', 'T');
              const rtms = Date.parse(iso);
              if (!isNaN(rtms)) { parsedReturnTime = new Date(rtms); returnTimeDisplay = parsedReturnTime.toLocaleString(); }
            }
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
          const statusClassKey = statusNorm || 'walkin';
          const statusPillClass = statusClassMap[statusClassKey] || 'bg-red-100 text-red-700';

          // Create comprehensive HTML content
          let content = `
            <div class="text-left space-y-6">
              <!-- Booking Header -->
              <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
                  <div class="flex items-start justify-between">
                  <div>
                    <h3 class="text-xl font-bold text-green-800 mb-2">Walk-in Booking #${booking.id}</h3>
                    <p class="text-green-700 text-sm">${booking.booking_type} Reservation</p>
                  </div>
                  <div>
                    <!-- Return buttons removed - returns should only be done in manage returns dashboard -->
                  </div>
                </div>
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
                    ${ booking.booking_type && booking.booking_type.toString().toLowerCase() === 'equipment' ? `
                      <div class="flex justify-between">
                        <span class="font-medium text-gray-600">Borrowed quantity:</span>
                        <span class="text-gray-900">${booking.quantity || 1}</span>
                      </div>
                    ` : ''}
                    ${ booking.booking_type && booking.booking_type.toString().toLowerCase() === 'facility' ? `
                      <div class="flex justify-between">
                        <span class="font-medium text-gray-600">Time Ended:</span>
                        <span class="text-gray-900">${ returnTimeDisplay || (dueDateTime ? dueDateTime.toLocaleString() : 'Not specified') }</span>
                      </div>
                    ` : ( (booking.return_time || isHistory || isPendingReturn) ? `
                      <div class="flex justify-between">
                        <span class="font-medium text-gray-600">Condition:</span>
                        <span class="text-gray-900">${isPendingReturn ? 'Pending Return - Awaiting Verification' : condition}</span>
                      </div>
                      ${booking.return_time ? `
                      <div class="flex justify-between">
                        <span class="font-medium text-gray-600">Return Time:</span>
                        <span class="text-gray-900">${ returnTimeDisplay } • ${ returnStatusLabel }</span>
                      </div>
                      ` : ''}
                    ` : '' )}
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Type:</span>
                      <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${
                        booking.booking_type === 'Equipment' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700'
                      }">${booking.booking_type || 'Not specified'}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Status:</span>
                      <div class="flex flex-col items-end gap-1">
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${statusPillClass}">${booking.status || 'Walk-in'}</span>
                        ${isPendingReturn ? '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Pending Return - Awaiting Verification</span>' : ''}
                      </div>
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
                </div>
              </div>
            </div>
          `;

          Swal.fire({
            title: 'Walk-in Booking Details',
            html: content,
            width: '900px',
            showCloseButton: true,
            showConfirmButton: false,
            // Returns should only be done in manage returns dashboard, not from view booking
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

  async function openReturnDialog(booking) {
    // For facilities we show only Finish Early datetime; for equipment show return with quantity and damaged/lost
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

  // Determine mark_status for facility vs equipment (reuse isFacility variable declared above)
  // Use 'Completed' for facilities to match ENUM values in the database
  let mark = isFacility ? 'Completed' : 'Returned';
    if (!isFacility) {
      if (formValues.lost) mark = 'Lost';
      else if (formValues.damaged) mark = 'Damaged';
    }

    const body = new URLSearchParams();
    body.append('booking_id', booking.id);
    body.append('return_qty', formValues.return_qty || 1);
    body.append('mark_status', mark);
    body.append('booking_source', 'walkin');
    body.append('return_time', formValues.return_time);
    body.append('admin_force', '1');

    const res = await fetch('../process_return.php', { method: 'POST', body });
    const data = await res.json();
    if (data.success) {
      Swal.fire('Done', data.forced ? 'Return processed (forced)' : 'Return processed', 'success');
      location.reload();
    } else {
      Swal.fire('Error', data.message || 'Failed to process return', 'error');
    }
  }

  // Bulk delete functions
  function toggleSelectAll(checkbox) {
    const checkboxes = document.querySelectorAll('.booking-checkbox');
    checkboxes.forEach(cb => cb.checked = checkbox.checked);
    updateBulkActions();
  }

  function updateBulkActions() {
    const checkboxes = document.querySelectorAll('.booking-checkbox:checked');
    const count = checkboxes.length;
    const bulkBar = document.getElementById('bulkActionsBar');
    const selectedCount = document.getElementById('selectedCount');
    const selectAll = document.getElementById('selectAll');
    
    if (count > 0) {
      bulkBar.classList.remove('hidden');
      selectedCount.textContent = `${count} selected`;
    } else {
      bulkBar.classList.add('hidden');
    }
    
    // Update select all checkbox state
    const allCheckboxes = document.querySelectorAll('.booking-checkbox');
    selectAll.checked = allCheckboxes.length > 0 && checkboxes.length === allCheckboxes.length;
    selectAll.indeterminate = checkboxes.length > 0 && checkboxes.length < allCheckboxes.length;
  }

  function clearSelection() {
    const checkboxes = document.querySelectorAll('.booking-checkbox');
    checkboxes.forEach(cb => cb.checked = false);
    document.getElementById('selectAll').checked = false;
    updateBulkActions();
  }

  function bulkAction(action) {
    console.log('bulkAction called with:', action);
    try {
      const checkboxes = document.querySelectorAll('.booking-checkbox:checked');
      console.log('Found checkboxes:', checkboxes.length);
      if (checkboxes.length === 0) {
        Swal.fire('No Selection', 'Please select at least one booking.', 'warning');
        return;
      }
      
      const ids = Array.from(checkboxes).map(cb => cb.value).filter(id => id && id > 0);
      if (ids.length === 0) {
        Swal.fire('Error', 'No valid booking IDs found.', 'error');
        return;
      }
      
      const actionConfig = {
        cancel: {
          title: 'Cancel Selected Bookings',
          html: `Are you sure you want to cancel <strong>${ids.length}</strong> booking(s)?`,
          icon: 'warning',
          confirmText: 'Cancel',
          confirmColor: '#ea580c',
          input: false
        }
      };
      
      const config = actionConfig[action];
      if (!config) return;
      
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
        focusCancel: true
      };
      
      if (config.input) {
        swalConfig.input = config.input;
        swalConfig.inputPlaceholder = config.inputPlaceholder;
        swalConfig.inputValue = '';
      }
      
      console.log('Showing SweetAlert with config:', swalConfig);
      Swal.fire(swalConfig).then((result) => {
        console.log('SweetAlert result:', result);
        if (result.isConfirmed) {
          console.log('User confirmed, creating form...');
          const form = document.createElement('form');
          form.method = 'POST';
          // Use current page URL to ensure correct action
          form.action = window.location.pathname.split('/').pop() || 'walk-in_bookings.php';
          form.style.display = 'none';
          console.log('Form action set to:', form.action);
          
          const bulkActionInput = document.createElement('input');
          bulkActionInput.type = 'hidden';
          bulkActionInput.name = 'bulk_action';
          bulkActionInput.value = action;
          form.appendChild(bulkActionInput);
          
          ids.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'selected_ids[]';
            input.value = id;
            form.appendChild(input);
          });
          
          // Note: walkin_bookings table doesn't store rejection/cancellation reasons
          
          const currentTabInput = document.createElement('input');
          currentTabInput.type = 'hidden';
          currentTabInput.name = 'current_tab';
          currentTabInput.value = new URLSearchParams(window.location.search).get('tab') || 'equipment';
          form.appendChild(currentTabInput);
          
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
            document.body.removeChild(form);
          }
        } else {
          console.log('User cancelled the action');
        }
      }).catch((error) => {
        console.error('SweetAlert error:', error);
      });
    } catch (error) {
      console.error('Bulk action error:', error);
      Swal.fire('Error', 'An error occurred: ' + error.message, 'error');
    }
  }
  
  // Make function globally accessible
  window.bulkAction = bulkAction;

  // Attach event listeners to bulk action buttons after function is defined
  document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, attaching bulk action listeners...');
    
    const bulkCancelBtn = document.getElementById('bulkCancelBtn');
    
    console.log('Bulk action buttons found:', {bulkCancelBtn});
    console.log('bulkAction function available:', typeof window.bulkAction);
    
    if (bulkCancelBtn) {
      bulkCancelBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        console.log('Cancel button clicked via event listener');
        if (typeof window.bulkAction === 'function') {
          window.bulkAction('cancel');
        } else {
          console.error('bulkAction function not available!');
        }
      });
    } else {
      console.warn('bulkCancelBtn not found');
    }
  });

  function cancelWalkinBooking(id, bookingType) {
    Swal.fire({
      title: 'Cancel Booking',
      text: 'Are you sure you want to cancel this walk-in booking?',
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
      formData.append('booking_type', bookingType);
      formData.append('reason', 'Cancelled by admin');

      fetch('../functions/cancel_walkin_booking.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          Swal.fire('Cancelled!', data.message, 'success').then(() => {
            location.reload();
          });
        } else {
          Swal.fire('Error', data.message, 'error');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire('Error', 'Failed to cancel booking', 'error');
      });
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
        const currentTab = new URLSearchParams(window.location.search).get('tab') || 'equipment';
        window.location.href = `walk-in_bookings.php?delete_id=${id}&tab=${currentTab}`;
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
  </main>
  </div>
  </body>
  </html>
