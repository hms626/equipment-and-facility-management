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

  // --- ENHANCED DATA FILTERING FOR THREE TABS ---
  $limit  = 10;
  $page   = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
  $offset = ($page - 1) * $limit;

  // Get active tab (default to 'equipment')
  $activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'equipment';

  // --- AUTO-ARCHIVE EXPIRED BOOKINGS ---
  // This function automatically moves expired bookings to history
  function autoArchiveExpiredBookings($conn) {
      // Mark bookings as 'Completed' if they have passed their end date/time
      $archiveQuery = "
          UPDATE walkin_bookings 
          SET status = 'Completed' 
          WHERE status = 'Walk-in' 
          AND (
              -- Past date bookings
              (to_date IS NOT NULL AND to_date <> '0000-00-00' AND to_date < CURDATE()) 
              OR 
              (from_date IS NOT NULL AND from_date <> '0000-00-00' AND from_date < CURDATE() AND (to_date IS NULL OR to_date = '0000-00-00'))
              OR
              -- Same day bookings with end_time passed
              (
                  (to_date = CURDATE() OR (from_date = CURDATE() AND (to_date IS NULL OR to_date = '0000-00-00' OR to_date = from_date)))
                  AND end_time IS NOT NULL 
                  AND end_time <> '00:00:00' 
                  AND end_time < CURTIME()
              )
          )
      ";
      
      $result = $conn->query($archiveQuery);
      if ($result) {
          return $conn->affected_rows;
      }
      return 0;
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
  $sql = $baseQuery . " WHERE " . $tabConditions[$activeTab] . " ORDER BY w.created_at DESC LIMIT $limit OFFSET $offset";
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
  body { font-family: 'Poppins', sans-serif; }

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

  <main class="flex-1 p-6">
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

      <!-- Table Container -->
      <div class="overflow-x-auto max-h-[650px]">
      <table class="w-full border-collapse text-sm">
        <thead class="bg-green-700 text-white sticky top-0">
          <tr>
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
              $item_name    = !empty($row['item_name']) ? htmlspecialchars($row['item_name']) : '-';
              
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
              $statusLower = strtolower($status);
              $statusClass = 'status-pill ';
              switch ($statusLower) {
                  case 'walk-in':
                      $statusClass .= 'status-walkin';
                      break;
                  case 'approved':
                      $statusClass .= 'status-approved';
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
      <span class="<?= $statusClass ?>"><?= $status ?></span>
    </td>
    <td class="p-3">
      <div class="flex gap-2">
        <button
          onclick="viewWalkinBooking(<?= (int)$row['id'] ?>)"
          class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm font-medium transition-colors"
        >
          View
        </button>
        <?php if ($activeTab !== 'history'): ?>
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

          // Create comprehensive HTML content
          let content = `
            <div class="text-left space-y-6">
              <!-- Booking Header -->
              <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
                <h3 class="text-xl font-bold text-green-800 mb-2">Walk-in Booking #${booking.id}</h3>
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
                      <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">Walk-in</span>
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
        window.location.href = "walk-in_bookings.php?delete_id=" + id;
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
