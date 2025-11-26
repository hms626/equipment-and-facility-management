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

// Fetch first name if not already in session
if (!isset($_SESSION['fname'])) {
    $stmt = $conn->prepare("SELECT fname FROM users WHERE username = ?");
    $stmt->bind_param("s", $_SESSION['username']);
    $stmt->execute();
    $stmt->bind_result($fname);
    if ($stmt->fetch()) {
        $_SESSION['fname'] = $fname;
    } else {
        $_SESSION['fname'] = '';
    }
    $stmt->close();
}

// Fetch user ID + fullname + department + program + grade level + password_changed_at
$stmt = $conn->prepare("SELECT id, fullname, department, program, grade_level, password_changed_at FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($user_id, $fullname, $department, $program, $grade_level, $password_changed_at);
if ($stmt->fetch()) {
    $_SESSION['user_id'] = $user_id;
    $_SESSION['fullname'] = $fullname;
    $_SESSION['department'] = $department ?? '';
    $_SESSION['program'] = $program ?? '';
    $_SESSION['grade_level'] = $grade_level ?? '';
}
$stmt->close();

// Check if user must change password
$must_change_password = ($password_changed_at === null);

// Fetch upcoming academic events with access control for students
$today = date('Y-m-d');
$events = [];
$stmt = $conn->prepare("
    SELECT id, name, description, date, date_from, date_to, start_time, end_time, grade_level, image, extras, department, program
    FROM event 
    WHERE LOWER(event_type)='academic' 
      AND (
        (date IS NOT NULL AND date <> '0000-00-00' AND date >= ?)
        OR (
          (date IS NULL OR date = '0000-00-00')
          AND COALESCE(NULLIF(date_to,'0000-00-00'), date_from) >= ?
        )
      )
      AND (
        (department = 'all' OR department = '' OR department IS NULL OR department = ?)
        AND (program = 'all' OR program = '' OR program IS NULL OR program = ?)
        AND (
          grade_level = 'All' 
          OR grade_level = '' 
          OR grade_level IS NULL
          OR grade_level = ?
        )
      )
    ORDER BY COALESCE(NULLIF(date,'0000-00-00'), date_from) ASC
");
$stmt->bind_param("sssss", $today, $today, $department, $program, $grade_level);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $nowDt = new DateTime('now');
    while ($row = $result->fetch_assoc()) {
        $endDateStr = (!empty($row['date']) && $row['date'] !== '0000-00-00')
            ? $row['date']
            : ((!empty($row['date_to']) && $row['date_to'] !== '0000-00-00') ? $row['date_to'] : $row['date_from']);
        $endTimeStr = !empty($row['end_time']) ? $row['end_time'] : (!empty($row['start_time']) ? $row['start_time'] : '23:59:59');
        if (preg_match('/^\d{2}:\d{2}$/', $endTimeStr)) { $endTimeStr .= ':00'; }
        $endDt = DateTime::createFromFormat('Y-m-d H:i:s', trim(($endDateStr ?: '') . ' ' . $endTimeStr));
        if (!$endDt && $endDateStr) { $endDt = DateTime::createFromFormat('Y-m-d', $endDateStr); if ($endDt) { $endDt->setTime(23,59,59); } }
        if (!$endDt) { $endDt = new DateTime('1970-01-01 00:00:00'); }
        if ($endDt < $nowDt) { continue; }

        // Fix date_to if it's 0000-00-00 or empty
        if ($row['date_to'] == '0000-00-00' || empty($row['date_to'])) {
            $row['date_to'] = $row['date_from'];
        }
        $events[] = $row;
    }
    usort($events, function($a, $b){
        $aDate = (!empty($a['date']) && $a['date'] !== '0000-00-00') ? $a['date'] : $a['date_from'];
        $bDate = (!empty($b['date']) && $b['date'] !== '0000-00-00') ? $b['date'] : $b['date_from'];
        $aTime = !empty($a['start_time']) ? $a['start_time'] : '00:00:00';
        $bTime = !empty($b['start_time']) ? $b['start_time'] : '00:00:00';
        return strcmp($aDate . ' ' . $aTime, $bDate . ' ' . $bTime);
    });
}
$stmt->close();

// Fetch upcoming non-academic events for info section
$nonAcademic = [];
$stmt = $conn->prepare("
    SELECT id, name, description, date_from, date_to, start_time, end_time, image
    FROM event
    WHERE LOWER(event_type)='non-academic'
      AND status='Upcoming'
    ORDER BY COALESCE(NULLIF(date,'0000-00-00'), date_from) ASC
    LIMIT 6
");
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $nowDt = new DateTime('now');
    while ($row = $result->fetch_assoc()) {
        $endDateStr = (!empty($row['date']) && $row['date'] !== '0000-00-00')
            ? $row['date']
            : ((!empty($row['date_to']) && $row['date_to'] !== '0000-00-00') ? $row['date_to'] : $row['date_from']);
        $endTimeStr = !empty($row['end_time']) ? $row['end_time'] : (!empty($row['start_time']) ? $row['start_time'] : '23:59:59');
        if (preg_match('/^\d{2}:\d{2}$/', $endTimeStr)) { $endTimeStr .= ':00'; }
        $endDt = DateTime::createFromFormat('Y-m-d H:i:s', trim(($endDateStr ?: '') . ' ' . $endTimeStr));
        if (!$endDt && $endDateStr) { $endDt = DateTime::createFromFormat('Y-m-d', $endDateStr); if ($endDt) { $endDt->setTime(23,59,59); } }
        if (!$endDt) { $endDt = new DateTime('1970-01-01 00:00:00'); }
        if ($endDt < $nowDt) { continue; }

        if ($row['date_to'] == '0000-00-00' || empty($row['date_to'])) {
            $row['date_to'] = $row['date_from'];
        }
        $nonAcademic[] = $row;
    }
    usort($nonAcademic, function($a, $b){
        $aDate = (!empty($a['date']) && $a['date'] !== '0000-00-00') ? $a['date'] : $a['date_from'];
        $bDate = (!empty($b['date']) && $b['date'] !== '0000-00-00') ? $b['date'] : $b['date_from'];
        $aTime = !empty($a['start_time']) ? $a['start_time'] : '00:00:00';
        $bTime = !empty($b['start_time']) ? $b['start_time'] : '00:00:00';
        return strcmp($aDate . ' ' . $aTime, $bDate . ' ' . $bTime);
    });
}
$stmt->close();

// Fetch ALL user bookings for calendar (including past, present, and future)
$userBookings = [];

// Equipment bookings - Current and future only (exclude past bookings and returned items)
$bookingStmt = $conn->prepare("
    SELECT 
        b.id,
        e.name,
        b.from_date,
        b.to_date,
        b.start_time,
        b.end_time,
        b.status,
        b.approved_at,
        b.equipment_status,
        b.returned_at,
        'equipment' AS type
    FROM equipment_bookings b
    JOIN equipment e ON b.equipment_id = e.id
    JOIN users u ON b.user_id = u.id
    WHERE u.username = ? 
      AND b.status NOT IN ('Cancelled', 'Rejected')
      AND (b.equipment_status != 'Returned' OR b.equipment_status IS NULL)
      AND (b.returned_at IS NULL OR b.returned_at = '')
      AND (
        b.to_date >= CURDATE() 
        OR (b.to_date IS NULL OR b.to_date = '0000-00-00' AND b.from_date >= CURDATE())
        OR (b.status = 'Approved' AND b.equipment_status = 'Borrowed')
      )
    ORDER BY b.from_date ASC, b.created_at DESC
");
if ($bookingStmt) {
    $bookingStmt->bind_param("s", $username);
    $bookingStmt->execute();
    $bookingRes = $bookingStmt->get_result();
    while ($row = $bookingRes->fetch_assoc()) {
        // Skip returned items
        if ($row['equipment_status'] === 'Returned' || (!empty($row['returned_at']) && $row['returned_at'] !== '0000-00-00 00:00:00')) {
            continue;
        }
        
        $fromDate = $row['from_date'];
        $toDate = $row['to_date'] && $row['to_date'] !== '0000-00-00' ? $row['to_date'] : $row['from_date'];
        $approvedDate = $row['approved_at'] ? date('Y-m-d', strtotime($row['approved_at'])) : null;
        
        // Add booking period dates
        $userBookings[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'] . ' (Equipment)',
            'date_from' => $fromDate,
            'date_to' => $toDate,
            'start_time' => $row['start_time'] ? date('g:i A', strtotime($row['start_time'])) : '',
            'type' => 'booking',
            'booking_type' => 'equipment',
            'status' => $row['status'],
            'equipment_status' => $row['equipment_status'],
            'approved_at' => $approvedDate,
            'due_date' => $toDate
        ];
        
        // Add approved date if different from booking dates
        if ($approvedDate && $approvedDate !== $fromDate && $approvedDate !== $toDate) {
            $userBookings[] = [
                'id' => (int)$row['id'],
                'name' => $row['name'] . ' (Approved)',
                'date_from' => $approvedDate,
                'date_to' => $approvedDate,
                'start_time' => '',
                'type' => 'booking',
                'booking_type' => 'equipment',
                'status' => 'Approved',
                'equipment_status' => $row['equipment_status'],
                'approved_at' => $approvedDate,
                'due_date' => $toDate,
                'is_approved_date' => true
            ];
        }
        
        // Add due date if different from booking dates
        if ($toDate && $toDate !== $fromDate && $toDate !== $approvedDate) {
            $userBookings[] = [
                'id' => (int)$row['id'],
                'name' => $row['name'] . ' (Due)',
                'date_from' => $toDate,
                'date_to' => $toDate,
                'start_time' => '',
                'type' => 'booking',
                'booking_type' => 'equipment',
                'status' => $row['status'],
                'equipment_status' => $row['equipment_status'],
                'approved_at' => $approvedDate,
                'due_date' => $toDate,
                'is_due_date' => true
            ];
        }
    }
    $bookingStmt->close();
}

// Facility bookings - Current and future only (exclude past bookings)
$facilityStmt = $conn->prepare("
    SELECT 
        b.id,
        f.name,
        b.from_date,
        b.to_date,
        b.start_time,
        b.end_time,
        b.status,
        b.approved_at,
        'facility' AS type
    FROM facility_bookings b
    JOIN facilities f ON b.facility_id = f.id
    JOIN users u ON b.user_id = u.id
    WHERE u.username = ? 
      AND b.status NOT IN ('Cancelled', 'Rejected')
      AND (
        b.to_date >= CURDATE() 
        OR (b.to_date IS NULL OR b.to_date = '0000-00-00' AND b.from_date >= CURDATE())
      )
    ORDER BY b.from_date ASC, b.created_at DESC
");
if ($facilityStmt) {
    $facilityStmt->bind_param("s", $username);
    $facilityStmt->execute();
    $facilityRes = $facilityStmt->get_result();
    while ($row = $facilityRes->fetch_assoc()) {
        $fromDate = $row['from_date'];
        $toDate = $row['to_date'] && $row['to_date'] !== '0000-00-00' ? $row['to_date'] : $row['from_date'];
        $approvedDate = $row['approved_at'] ? date('Y-m-d', strtotime($row['approved_at'])) : null;
        
        $userBookings[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'] . ' (Facility)',
            'date_from' => $fromDate,
            'date_to' => $toDate,
            'start_time' => $row['start_time'] ? date('g:i A', strtotime($row['start_time'])) : '',
            'type' => 'booking',
            'booking_type' => 'facility',
            'status' => $row['status'],
            'approved_at' => $approvedDate,
            'due_date' => $toDate
        ];
        
        // Add approved date if different
        if ($approvedDate && $approvedDate !== $fromDate && $approvedDate !== $toDate) {
            $userBookings[] = [
                'id' => (int)$row['id'],
                'name' => $row['name'] . ' (Approved)',
                'date_from' => $approvedDate,
                'date_to' => $approvedDate,
                'start_time' => '',
                'type' => 'booking',
                'booking_type' => 'facility',
                'status' => 'Approved',
                'approved_at' => $approvedDate,
                'due_date' => $toDate,
                'is_approved_date' => true
            ];
        }
    }
    $facilityStmt->close();
}

// Prepare calendar events (combine events + bookings for calendar display)
$calendarEvents = [];
foreach ($events as $ev) {
    $dateForBadge = (!empty($ev['date']) && $ev['date'] !== '0000-00-00') 
        ? $ev['date'] 
        : ($ev['date_from'] ?? null);
    if ($dateForBadge) {
        $calendarEvents[] = [
            'id' => (int)$ev['id'],
            'date_from' => (!empty($ev['date']) && $ev['date'] !== '0000-00-00') ? $ev['date'] : ($ev['date_from'] ?: $dateForBadge),
            'date_to' => (!empty($ev['date']) && $ev['date'] !== '0000-00-00') ? $ev['date'] : ($ev['date_to'] ?: $dateForBadge),
            'name' => $ev['name'],
            'start_time' => $ev['start_time'] ? date('g:i A', strtotime($ev['start_time'])) : '',
            'end_time' => $ev['end_time'] ?? '',
            'type' => 'event'
        ];
    }
}
foreach ($nonAcademic as $ev) {
    $dateForBadge = (!empty($ev['date']) && $ev['date'] !== '0000-00-00') 
        ? $ev['date'] 
        : ($ev['date_from'] ?? null);
    if ($dateForBadge) {
        $calendarEvents[] = [
            'id' => (int)$ev['id'],
            'date_from' => (!empty($ev['date']) && $ev['date'] !== '0000-00-00') ? $ev['date'] : ($ev['date_from'] ?: $dateForBadge),
            'date_to' => (!empty($ev['date']) && $ev['date'] !== '0000-00-00') ? $ev['date'] : ($ev['date_to'] ?: $dateForBadge),
            'name' => $ev['name'],
            'start_time' => $ev['start_time'] ? date('g:i A', strtotime($ev['start_time'])) : '',
            'end_time' => $ev['end_time'] ?? '',
            'type' => 'event'
        ];
    }
}
// Add user bookings to calendar
$calendarEvents = array_merge($calendarEvents, $userBookings);
$calendarEventsJson = json_encode($calendarEvents);

// Fetch borrowed equipment for Return Now tab
// Show approved bookings where equipment can be returned (Borrowed status) OR approved bookings where the date has passed/today (ready to borrow)
$returnStmt = $conn->prepare("
    SELECT 
        b.id AS booking_id,
        e.name AS item_name,
        b.from_date,
        b.to_date,
        b.quantity,
        b.equipment_status,
        b.status,
        CASE 
            WHEN (b.to_date IS NOT NULL AND b.to_date <> '0000-00-00' AND b.to_date < CURDATE()) THEN 'Overdue'
            WHEN (b.to_date IS NOT NULL AND b.to_date <> '0000-00-00' AND b.to_date = CURDATE()) THEN 'Due Today'
            WHEN b.equipment_status = 'Returned' THEN 'Returned'
            ELSE 'Active'
        END AS return_status
    FROM equipment_bookings b
    JOIN equipment e ON b.equipment_id = e.id
    JOIN users u ON b.user_id = u.id
    WHERE u.username = ? 
      AND b.status = 'Approved' 
      AND (b.equipment_status = 'Borrowed' OR b.equipment_status IS NULL OR b.equipment_status = '')
      AND (b.from_date <= CURDATE())
      AND (b.returned_at IS NULL OR b.returned_at = '')
    ORDER BY b.to_date ASC, b.from_date DESC
");
if (!$returnStmt) { die("Prepare failed: " . $conn->error); }
$returnStmt->bind_param("s", $username);
$returnStmt->execute();
$returnRes = $returnStmt->get_result();
$returnableItems = $returnRes ? $returnRes->fetch_all(MYSQLI_ASSOC) : [];
$returnStmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; }
  .fade-in { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s forwards; }
  @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">

  <!-- Header Bar -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6 fade-in">
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-3">
        <!-- Mobile Menu Button -->
        <button onclick="toggleSidebar()" class="md:hidden text-amber-600 hover:text-amber-700 focus:outline-none transition-all duration-300 hover:scale-110 p-2 rounded-xl hover:bg-yellow-50">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
          </svg>
        </button>
        <div>
          <h1 class="text-2xl font-bold text-green-700">Student Dashboard</h1>
          <p class="text-gray-600 text-sm mt-1">Academic events, bookings, and student resources</p>
        </div>
      </div>
      <div class="flex items-center gap-3">
        <p id="datetime" class="text-gray-600 text-sm"></p>
        <?php
        require_once __DIR__ . '/../includes/notification_functions.php';
        $unreadCount = getUnreadNotificationCount($conn, $user_id);
        $notifications = getUserNotifications($conn, $user_id, 5);
        ?>
        <!-- Notification Bell -->
        <div class="relative" style="z-index: 1000;">
          <button onclick="toggleNotifications()" class="relative p-2 text-gray-600 hover:text-gray-800 rounded-lg hover:bg-gray-100 transition">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
            </svg>
            <?php if ($unreadCount > 0): ?>
              <span class="absolute top-0 right-0 block h-5 w-5 rounded-full bg-red-500 text-white text-xs flex items-center justify-center font-semibold"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
            <?php endif; ?>
          </button>
        </div>
        
        <!-- Notification Dropdown - Will be moved to body on open -->
        <div id="notificationDropdown" class="hidden w-80 bg-white rounded-lg shadow-xl border" style="max-height: 400px; overflow-y: auto;">
            <div class="p-4 border-b flex justify-between items-center">
              <h3 class="font-semibold text-gray-800">Notifications</h3>
              <?php if ($unreadCount > 0): ?>
                <button onclick="markAllAsRead()" class="text-sm text-blue-600 hover:text-blue-800">Mark all as read</button>
              <?php endif; ?>
            </div>
            <div class="divide-y">
              <?php if (empty($notifications)): ?>
                <div class="p-4 text-center text-gray-500 text-sm">No notifications</div>
              <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                  <div class="p-4 hover:bg-gray-50 cursor-pointer <?= !$notif['is_read'] ? 'bg-blue-50' : '' ?>" onclick="viewNotification(<?= $notif['id'] ?>, '<?= htmlspecialchars($notif['related_type'] ?? '') ?>', <?= $notif['related_id'] ?? 0 ?>)">
                    <div class="flex justify-between items-start">
                      <div class="flex-1">
                        <h4 class="font-semibold text-sm <?= !$notif['is_read'] ? 'text-gray-900' : 'text-gray-700' ?>"><?= htmlspecialchars($notif['title']) ?></h4>
                        <p class="text-xs text-gray-600 mt-1"><?= htmlspecialchars($notif['message']) ?></p>
                        <p class="text-xs text-gray-400 mt-1"><?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?></p>
                      </div>
                      <?php if (!$notif['is_read']): ?>
                        <span class="ml-2 h-2 w-2 bg-blue-500 rounded-full flex-shrink-0 mt-1"></span>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            <div class="p-4 border-t text-center">
              <a href="my_tickets.php" class="text-sm text-blue-600 hover:text-blue-800">View All Incidents</a>
            </div>
          </div>
        <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
          </svg>
          Refresh
        </button>
      </div>
    </div>
  </div>

  <?php if ($must_change_password): ?>
  <!-- Password Change Required Notice -->
  <div class="mb-6 fade-in">
    <div class="bg-gradient-to-r from-red-50 to-orange-50 rounded-xl p-6 border-2 border-red-300 shadow-lg">
      <div class="flex items-start gap-4">
        <div class="flex-shrink-0">
          <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
          </svg>
        </div>
        <div class="flex-1">
          <h2 class="text-xl font-bold text-red-800 mb-2">⚠️ Action Required: Change Your Password</h2>
          <p class="text-red-700 mb-3">Your password has been reset or you're using a temporary password. For security reasons, you <strong>must</strong> change your password immediately.</p>
          <a href="settings.php" class="inline-flex items-center gap-2 bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition-colors font-semibold shadow-md">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
            </svg>
            Change Password Now
          </a>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Welcome Message -->
  <div class="mb-6 fade-in">
    <div class="bg-gradient-to-r from-yellow-50 to-amber-50 rounded-xl p-4 border border-yellow-200">
      <h2 class="text-xl font-semibold text-yellow-800">Welcome back, <?= htmlspecialchars($_SESSION['fname'] ?? $fname) ?>!</h2>
      <p class="text-yellow-700 text-sm mt-1">Here are your upcoming academic events and activities</p>
    </div>
  </div>

  <!-- Filters -->
  <div class="mb-4 flex flex-col sm:flex-row gap-3 fade-in">
    <input id="eventSearch" type="text" placeholder="Search events..." class="border rounded px-3 py-2 flex-1" />
    <select id="eventType" class="border rounded px-3 py-2">
      <option value="all">All</option>
      <option value="academic" selected>Academic</option>
      <option value="non-academic">Non-academic</option>
    </select>
  </div>

  <!-- Events Calendar -->
  <div class="mb-6 fade-in">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
      <h2 class="text-xl font-semibold text-gray-800 mb-4">Events & Bookings Calendar</h2>
      <!-- Color Legend -->
      <div class="mb-4 p-3 bg-gray-50 rounded-lg border border-gray-200">
        <h6 class="text-sm font-semibold text-gray-700 mb-2">Color Legend:</h6>
        <div class="flex flex-wrap gap-3 text-xs">
          <div class="flex items-center gap-2">
            <div class="w-4 h-4 rounded" style="background-color: #0066cc;"></div>
            <span>Upcoming Events</span>
          </div>
          <div class="flex items-center gap-2">
            <div class="w-4 h-4 rounded" style="background-color: #f59e0b;"></div>
            <span>Ongoing Events</span>
          </div>
          <div class="flex items-center gap-2">
            <div class="w-4 h-4 rounded" style="background-color: #16a34a;"></div>
            <span>Equipment Bookings</span>
          </div>
          <div class="flex items-center gap-2">
            <div class="w-4 h-4 rounded" style="background-color: #6366f1;"></div>
            <span>Facility Bookings</span>
          </div>
          <div class="flex items-center gap-2">
            <div class="w-4 h-4 rounded" style="background-color: #dc2626;"></div>
            <span>Due Dates</span>
          </div>
        </div>
      </div>
        <div>
          <div class="flex justify-between items-center mb-3">
            <button onclick="calPrev()" class="px-3 py-1 bg-gray-100 hover:bg-gray-200 rounded text-sm">&laquo; Prev</button>
            <h5 class="font-semibold text-gray-700" id="calMonthLabel">Calendar</h5>
            <button onclick="calNext()" class="px-3 py-1 bg-gray-100 hover:bg-gray-200 rounded text-sm">Next &raquo;</button>
          </div>
        <div class="text-xs text-gray-500 mb-2">Click a date to view events and bookings.</div>
        <table class="w-full border-collapse text-center text-sm" id="dashboardCalendar" style="min-height: 500px;">
            <thead class="bg-green-50">
              <tr>
              <th class="p-2 border" style="min-width: 100px;">Sun</th>
              <th class="p-2 border" style="min-width: 100px;">Mon</th>
              <th class="p-2 border" style="min-width: 100px;">Tue</th>
              <th class="p-2 border" style="min-width: 100px;">Wed</th>
              <th class="p-2 border" style="min-width: 100px;">Thu</th>
              <th class="p-2 border" style="min-width: 100px;">Fri</th>
              <th class="p-2 border" style="min-width: 100px;">Sat</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      <div class="mt-6 pt-6 border-t border-gray-200">
        <h6 class="font-semibold mb-3 text-gray-700">Events & Bookings on Selected Date</h6>
        <div id="dashboardCalendarEvents" class="space-y-3" style="max-height: 400px; overflow-y: auto;">
          <p class="text-gray-500 text-sm">Click a date to view events and bookings.</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Return Now Tab (if items exist) -->
  <?php if (!empty($returnableItems)): ?>
  <div class="mb-6 fade-in">
    <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
      <!-- Tabs -->
      <div class="flex space-x-3 p-4 border-b bg-gray-50">
        <button onclick="switchReturnTab('all')" id="return-tab-all" class="px-4 py-2 rounded-lg text-sm font-semibold transition bg-green-700 text-white">All</button>
        <button onclick="switchReturnTab('due-today')" id="return-tab-due-today" class="px-4 py-2 rounded-lg text-sm font-semibold transition bg-gray-200 text-gray-700">Due Today</button>
        <button onclick="switchReturnTab('overdue')" id="return-tab-overdue" class="px-4 py-2 rounded-lg text-sm font-semibold transition bg-gray-200 text-gray-700">Overdue</button>
      </div>

      <!-- Return Now Table -->
      <div id="return-table-all">
        <table class="w-full border-collapse text-sm">
          <thead class="bg-green-700 text-white">
            <tr>
              <th class="p-3 text-left">#</th>
              <th class="p-3 text-left">Item Name</th>
              <th class="p-3 text-left">Due Date</th>
              <th class="p-3 text-left">Quantity</th>
              <th class="p-3 text-left">Status</th>
              <th class="p-3 text-left">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <?php 
            $i = 1;
            foreach($returnableItems as $item): 
              $dueDate = $item['to_date'] && $item['to_date'] !== '0000-00-00' 
                ? date('M d, Y', strtotime($item['to_date'])) 
                : ($item['from_date'] ? date('M d, Y', strtotime($item['from_date'])) : 'N/A');
              $returnStatus = $item['return_status'];
              $statusClass = 'bg-gray-100 text-gray-700';
              $dataStatus = 'active';
              if ($returnStatus === 'Overdue') {
                $statusClass = 'bg-red-100 text-red-700';
                $dataStatus = 'overdue';
              } elseif ($returnStatus === 'Due Today') {
                $statusClass = 'bg-yellow-100 text-yellow-700';
                $dataStatus = 'due-today';
              } elseif ($returnStatus === 'Returned') {
                $statusClass = 'bg-green-100 text-green-700';
                $dataStatus = 'returned';
              }
            ?>
            <tr class="hover:bg-gray-50 return-row" data-status="<?= $dataStatus ?>">
              <td class="p-3 font-medium"><?= $i++ ?></td>
              <td class="p-3"><?= htmlspecialchars($item['item_name']) ?></td>
              <td class="p-3"><?= $dueDate ?></td>
              <td class="p-3"><?= $item['quantity'] ?></td>
              <td class="p-3">
                <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $statusClass ?>">
                  <?= htmlspecialchars($returnStatus) ?>
                </span>
              </td>
              <td class="p-3">
                <button onclick="returnEquipment(<?= (int)$item['booking_id'] ?>)" 
                        class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm">
                  Return
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Upcoming Academic Events -->
<div class="fade-in mt-10" id="academicSection">
  <h2 class="text-2xl font-semibold text-gray-800 mb-6">Upcoming Academic Events</h2>
  <?php if (!empty($events)): ?>
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php foreach($events as $event): ?>
    <div class="bg-white rounded-xl shadow hover:shadow-lg transition overflow-hidden relative">
      <div class="h-36 bg-gray-100">
        <?php 
          require_once __DIR__ . '/../includes/path_helpers.php';
          $imgSrc = !empty($event['image']) ? event_image_src_from_db($event['image']) : null;
          $imgFs  = $imgSrc ? event_image_filesystem_path($imgSrc) : null;
        ?>
        <?php if ($imgSrc && $imgFs && file_exists($imgFs)): ?>
          <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Event" class="w-full h-full object-cover">
        <?php endif; ?>
      </div>
      <?php 
        $now = new DateTime('now');
        $startDateStr = (!empty($event['date']) && $event['date'] !== '0000-00-00') ? $event['date'] : ($event['date_from'] ?? null);
        $endDateStr = (!empty($event['date']) && $event['date'] !== '0000-00-00') ? $event['date'] : (!empty($event['date_to']) && $event['date_to'] !== '0000-00-00' ? $event['date_to'] : ($event['date_from'] ?? null));
        $startTimeStr = !empty($event['start_time']) ? $event['start_time'] : '00:00:00';
        $endTimeStr = !empty($event['end_time']) ? $event['end_time'] : ( !empty($event['start_time']) ? $event['start_time'] : '23:59:59');
        if (preg_match('/^\d{2}:\d{2}$/', $startTimeStr)) { $startTimeStr .= ':00'; }
        if (preg_match('/^\d{2}:\d{2}$/', $endTimeStr)) { $endTimeStr .= ':00'; }
        $sdt = $startDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $startDateStr.' '.$startTimeStr) : null;
        if(!$sdt && $startDateStr){ $sdt = DateTime::createFromFormat('Y-m-d', $startDateStr); if($sdt){ $sdt->setTime(0,0,0);} }
        $edt = $endDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $endDateStr.' '.$endTimeStr) : null;
        if(!$edt && $endDateStr){ $edt = DateTime::createFromFormat('Y-m-d', $endDateStr); if($edt){ $edt->setTime(23,59,59);} }
        $isOngoing = ($sdt && $edt && $now >= $sdt && $now <= $edt);
      ?>
      <?php if ($isOngoing): ?>
        <span class="absolute top-2 right-2 bg-emerald-600 text-white text-xs font-semibold px-2 py-0.5 rounded">Ongoing</span>
      <?php endif; ?>
      <div class="p-4">
        <div class="flex items-center justify-between mb-1">
          <h3 class="text-md font-semibold text-gray-800 truncate">
            <a href="../event_details.php?id=<?= urlencode($event['id']) ?>" class="hover:underline text-green-700">
              <?= htmlspecialchars($event['name']) ?>
            </a>
          </h3>
          <?php if(!empty($event['start_time'])): ?>
            <span class="text-gray-500 text-xs ml-2 shrink-0"><?= date('h:i A', strtotime($event['start_time'])) ?></span>
          <?php endif; ?>
        </div>
        <?php if (!empty($event['description'])): ?>
          <p class="text-gray-600 text-sm line-clamp-2"><?= htmlspecialchars($event['description']) ?></p>
        <?php endif; ?>
        <p class="text-gray-500 text-xs mt-1">Grade Level: <?= htmlspecialchars($event['grade_level']) ?></p>
        <div class="mt-3 flex justify-end">
          <button onclick="openEventModal(<?= (int)$event['id'] ?>)" class="px-3 py-1.5 rounded-md bg-green-600 text-white text-xs font-semibold hover:bg-green-700 transition">
            Learn more
          </button>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
    <p class="text-gray-500">No upcoming academic events.</p>
  <?php endif; ?>
</div>

<!-- Campus Events (Non-academic) -->
<div class="fade-in mt-10" id="nonAcademicSection">
  <h2 class="text-2xl font-semibold text-gray-800 mb-6">Campus Events</h2>
  <?php if (!empty($nonAcademic)): ?>
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php foreach($nonAcademic as $ev): ?>
    <div class="bg-white rounded-xl shadow hover:shadow-lg transition overflow-hidden">
      <div class="h-36 bg-gray-100">
        <?php 
          require_once __DIR__ . '/../includes/path_helpers.php';
          $imgSrc = !empty($ev['image']) ? event_image_src_from_db($ev['image']) : null;
          $imgFs  = $imgSrc ? event_image_filesystem_path($imgSrc) : null;
        ?>
        <?php if ($imgSrc && $imgFs && file_exists($imgFs)): ?>
          <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Event" class="w-full h-full object-cover">
        <?php endif; ?>
      </div>
      <div class="p-4">
        <div class="flex items-center justify-between mb-1">
          <h3 class="text-md font-semibold text-gray-800 truncate"><?= htmlspecialchars($ev['name']) ?></h3>
          <?php if(!empty($ev['start_time'])): ?>
            <span class="text-gray-500 text-xs ml-2 shrink-0"><?= date('h:i A', strtotime($ev['start_time'])) ?></span>
          <?php endif; ?>
        </div>
        <?php if (!empty($ev['description'])): ?>
        <p class="text-gray-600 text-sm line-clamp-2"><?= htmlspecialchars($ev['description']) ?></p>
        <?php endif; ?>
        <div class="mt-3 flex justify-end">
          <button onclick="openEventModal(<?= (int)$ev['id'] ?>)" class="px-3 py-1.5 rounded-md bg-green-600 text-white text-xs font-semibold hover:bg-green-700 transition">Learn more</button>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
    <p class="text-gray-500">No campus events at this time.</p>
  <?php endif; ?>
</div>

</main>

<script>
  function updateDateTime() {
    const now = new Date();
    const options = { 
      weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', 
      hour: '2-digit', minute:'2-digit', second:'2-digit' 
    };
    document.getElementById('datetime').textContent = now.toLocaleDateString('en-US', options);
  }
  updateDateTime();
  setInterval(updateDateTime, 1000);

  // Client-side filtering
  const searchInput = document.getElementById('eventSearch');
  const typeSelect = document.getElementById('eventType');
  const academicSection = document.getElementById('academicSection');
  const nonAcademicSection = document.getElementById('nonAcademicSection');

  function filterLists() {
    const term = (searchInput.value || '').toLowerCase();
    const type = (typeSelect.value || 'all');
    academicSection.style.display = (type === 'all' || type === 'academic') ? '' : 'none';
    nonAcademicSection.style.display = (type === 'all' || type === 'non-academic') ? '' : 'none';

    document.querySelectorAll('#academicSection .flex').forEach(card => {
      const text = card.textContent.toLowerCase();
      card.style.display = text.includes(term) ? '' : 'none';
    });
    document.querySelectorAll('#nonAcademicSection .block').forEach(card => {
      const text = card.textContent.toLowerCase();
      card.style.display = text.includes(term) ? '' : 'none';
    });
  }
  searchInput.addEventListener('input', filterLists);
  typeSelect.addEventListener('change', filterLists);

  // Calendar functionality with event blocks
  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  (function initDashboardCalendar(){
    const events = <?php echo $calendarEventsJson; ?>;
    const now = new Date();
    const byDate = {};
    
    events.forEach((ev, idx) => {
      const start = ev.date_from;
      const end   = ev.date_to || ev.date_from;
      const cur = new Date(start);
      const endDt = new Date(end);
      
      // Determine if event is ongoing
      let isOngoing = false;
      if (ev.type === 'event') {
        const startDate = new Date(start);
        startDate.setHours(0, 0, 0, 0);
        const endDate = new Date(end);
        endDate.setHours(23, 59, 59, 999);
        
        // Check if current date is within the event date range
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const todayEnd = new Date();
        todayEnd.setHours(23, 59, 59, 999);
        
        // Event is ongoing if today falls within the event date range
        isOngoing = (today >= startDate && today <= endDate);
      }
      
      while (cur <= endDt) {
        const key = cur.toISOString().slice(0,10);
        if (!byDate[key]) byDate[key] = [];
        
        // Determine color based on type and status
        let eventColor = '#6b7280'; // Default gray
        if (ev.is_due_date) {
          eventColor = '#dc2626'; // Red for due dates
        } else if (ev.type === 'event') {
          eventColor = isOngoing ? '#f59e0b' : '#0066cc'; // Orange for ongoing, blue for upcoming
        } else if (ev.type === 'booking') {
          if (ev.booking_type === 'equipment') {
            eventColor = '#16a34a'; // Green for equipment bookings
          } else if (ev.booking_type === 'facility') {
            eventColor = '#6366f1'; // Indigo for facility bookings
          }
        }
        
        byDate[key].push({
          ...ev,
          color: eventColor,
          isOngoing: isOngoing
        });
        cur.setDate(cur.getDate()+1);
      }
    });

    const tbody = document.querySelector('#dashboardCalendar tbody');
    const monthLabel = document.getElementById('calMonthLabel');
    const listEl = document.getElementById('dashboardCalendarEvents');
    if (!tbody || !monthLabel || !listEl) return;

    let current = new Date();
    current.setDate(1);

    function renderCalendar(){
      tbody.innerHTML = '';
      const year = current.getFullYear();
      const month = current.getMonth();
      monthLabel.textContent = current.toLocaleString('default', { month: 'long', year: 'numeric' });

      const firstDay = new Date(year, month, 1).getDay();
      const daysInMonth = new Date(year, month+1, 0).getDate();
      let day = 1;
      for (let r=0; r<6; r++){
        const tr = document.createElement('tr');
        tr.style.height = '120px';
        tr.style.verticalAlign = 'top';
        for (let c=0; c<7; c++){
          const td = document.createElement('td');
          td.className = 'p-2 border';
          td.style.minHeight = '120px';
          td.style.verticalAlign = 'top';
          td.style.position = 'relative';
          if ((r === 0 && c < firstDay) || day > daysInMonth) {
            td.innerHTML = '&nbsp;';
            td.style.backgroundColor = '#f8f9fa';
          } else {
            const dateStr = `${year}-${String(month+1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
            const dayEvents = byDate[dateStr] || [];
            const isToday = dateStr === new Date().toISOString().slice(0,10);
            
            let dayHtml = `<div style="margin-bottom: 4px;">
              <span style="font-weight: ${dayEvents.length > 0 ? '600' : '400'}; color: ${isToday ? '#fff' : (dayEvents.length > 0 ? '#15803d' : '#000')}; background: ${isToday ? '#16a34a' : 'transparent'}; padding: ${isToday ? '4px 8px' : '0'}; border-radius: ${isToday ? '50%' : '0'}; display: ${isToday ? 'inline-block' : 'inline'}; width: ${isToday ? '28px' : 'auto'}; height: ${isToday ? '28px' : 'auto'}; line-height: ${isToday ? '20px' : 'normal'}; text-align: center;">${day}</span>
            </div>`;
            
            // Render event blocks (max 3 visible, then show +X)
            const maxVisible = 3;
            const visibleEvents = dayEvents.slice(0, maxVisible);
            const remainingCount = dayEvents.length - maxVisible;
            
            dayHtml += '<div style="position: relative; min-height: 60px;">';
            
            visibleEvents.forEach(ev => {
              const timeText = ev.start_time || '';
              const eventText = timeText ? `${timeText} ${ev.name}` : ev.name;
              const truncatedText = eventText.length > 25 ? eventText.substring(0, 22) + '...' : eventText;
              
              dayHtml += `<div class="event-block mb-1 px-2 py-1 rounded text-white text-truncate" 
                              style="background-color: ${ev.color}; font-size: 11px; cursor: pointer; line-height: 1.3; border-radius: 4px; margin-bottom: 4px; padding: 4px 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"
                              onclick="selectDate('${dateStr}'); return false;"
                              title="${escapeHtml(ev.name)}">
                ${escapeHtml(truncatedText)}
              </div>`;
            });
            
            if (remainingCount > 0) {
              dayHtml += `<div style="font-size: 11px; color: #6b7280; font-weight: 600; margin-top: 4px;">+${remainingCount} more</div>`;
            }
            
            dayHtml += '</div>';
            
            td.innerHTML = dayHtml;
            td.style.backgroundColor = isToday ? '#e8f5e9' : '#ffffff';
            td.style.cursor = dayEvents.length > 0 ? 'pointer' : 'default';
            
            if (dayEvents.length > 0) {
              td.addEventListener('click', () => selectDate(dateStr));
            }
            
            day++;
          }
          tr.appendChild(td);
        }
        tbody.appendChild(tr);
        if (day > daysInMonth) break;
      }
    }

    function selectDate(dateStr){
      const items = byDate[dateStr] || [];
      listEl.innerHTML = '';
      if (!items.length){
        const p = document.createElement('p');
        p.className = 'text-gray-500 text-sm';
        p.textContent = 'No events or bookings on this date.';
        listEl.appendChild(p);
        return;
      }
      
      // Group items by type and remove duplicates
      const uniqueItems = [];
      const seen = new Set();
      items.forEach(ev => {
        const key = `${ev.id}-${ev.type}-${ev.date_from}-${ev.is_approved_date ? 'approved' : ''}-${ev.is_due_date ? 'due' : ''}`;
        if (!seen.has(key)) {
          seen.add(key);
          uniqueItems.push(ev);
        }
      });
      
      uniqueItems.forEach(ev => {
        const card = document.createElement('div');
        card.className = 'bg-white rounded-lg border border-gray-200 p-4 shadow-sm hover:shadow-md transition-shadow';
        card.style.borderLeft = `4px solid ${ev.color}`;
        
        const typeLabel = ev.type === 'booking' ? (ev.booking_type === 'equipment' ? 'Equipment Booking' : 'Facility Booking') : 'Event';
        const statusBadge = ev.status ? `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${ev.status === 'Approved' ? 'bg-green-100 text-green-700' : ev.status === 'Pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-700'}">${escapeHtml(ev.status)}</span>` : '';
        const equipmentStatusBadge = ev.equipment_status && ev.equipment_status !== 'Returned' ? `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${ev.equipment_status === 'Borrowed' ? 'bg-blue-100 text-blue-700' : 'bg-orange-100 text-orange-700'}">${escapeHtml(ev.equipment_status)}</span>` : '';
        
        let dateInfo = '';
        if (ev.is_approved_date) {
          dateInfo = `Approved: ${ev.date_from}`;
        } else if (ev.is_due_date) {
          dateInfo = `Due Date: ${ev.date_from}`;
        } else {
          dateInfo = `${ev.date_from}${ev.date_to && ev.date_to!==ev.date_from ? ' - '+ev.date_to : ''}`;
        }
        
        card.innerHTML = `
          <div class="flex justify-between items-start mb-2">
            <h4 class="font-semibold text-gray-800 text-sm">${escapeHtml(ev.name)}</h4>
            ${statusBadge}
          </div>
          <div class="space-y-1">
            <p class="text-xs text-gray-600"><span class="font-medium">Type:</span> ${typeLabel}</p>
            <p class="text-xs text-gray-600"><span class="font-medium">Date:</span> ${dateInfo}</p>
            ${ev.start_time ? `<p class="text-xs text-gray-600"><span class="font-medium">Time:</span> ${escapeHtml(ev.start_time)}</p>` : ''}
            ${ev.approved_at && !ev.is_approved_date ? `<p class="text-xs text-gray-600"><span class="font-medium">Approved:</span> ${ev.approved_at}</p>` : ''}
            ${ev.due_date && ev.due_date !== ev.date_from && !ev.is_due_date ? `<p class="text-xs text-gray-600"><span class="font-medium">Due Date:</span> ${ev.due_date}</p>` : ''}
            ${equipmentStatusBadge ? `<div class="mt-2">${equipmentStatusBadge}</div>` : ''}
          </div>
        `;
        listEl.appendChild(card);
      });
    }

    window.calPrev = () => { current.setMonth(current.getMonth()-1); renderCalendar(); };
    window.calNext = () => { current.setMonth(current.getMonth()+1); renderCalendar(); };
    renderCalendar();
  })();

  <?php if (!empty($returnableItems)): ?>
  // Return Now Tab Switching
  function switchReturnTab(filter) {
    const all = document.getElementById('return-tab-all');
    const dueToday = document.getElementById('return-tab-due-today');
    const overdue = document.getElementById('return-tab-overdue');
    const rows = document.querySelectorAll('.return-row');
    
    // Reset tabs
    [all, dueToday, overdue].forEach(btn => {
      if (btn) {
        btn.classList.remove('bg-green-700', 'text-white');
        btn.classList.add('bg-gray-200', 'text-gray-700');
      }
    });
    
    // Activate selected tab
    const activeBtn = filter === 'all' ? all : (filter === 'due-today' ? dueToday : overdue);
    if (activeBtn) {
      activeBtn.classList.add('bg-green-700', 'text-white');
      activeBtn.classList.remove('bg-gray-200', 'text-gray-700');
    }
    
    // Filter rows
    rows.forEach(row => {
      const status = row.getAttribute('data-status');
      if (filter === 'all') {
        row.style.display = '';
      } else if (filter === 'due-today' && status === 'due-today') {
        row.style.display = '';
      } else if (filter === 'overdue' && status === 'overdue') {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    });
  }

  function returnEquipment(bookingId) {
    Swal.fire({
      title: 'Return Equipment',
      text: 'Are you sure you want to return this equipment?',
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#16a34a',
      cancelButtonColor: '#6b7280',
      confirmButtonText: 'Yes, return it',
      cancelButtonText: 'Cancel'
    }).then(result => {
      if (!result.isConfirmed) return;
      
      // Use AJAX to return equipment
      const formData = new URLSearchParams();
      formData.append('booking_id', bookingId);
      
      fetch('functions/return_equipment.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: formData.toString()
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            title: 'Returned',
            text: data.message || 'Equipment returned successfully',
            icon: 'success',
            confirmButtonColor: '#16a34a'
          }).then(() => {
            location.reload();
          });
        } else {
          Swal.fire('Error', data.message || 'Failed to return equipment', 'error');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire('Error', 'Failed to return equipment', 'error');
      });
    });
  }
  <?php endif; ?>
</script>

<!-- Enhanced shared modal (FEU theme) -->
<style>
  .event-modal-backdrop{position:fixed;inset:0;background-color:rgba(0,0,0,.6);display:none;justify-content:center;align-items:center;z-index:9999;padding:20px;backdrop-filter:blur(4px)}
  .event-modal{background:#fff;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.3);max-width:800px;width:100%;max-height:90vh;overflow:hidden;position:relative;animation:modalSlideIn .3s ease-out}
  @keyframes modalSlideIn{from{opacity:0;transform:translateY(-50px) scale(.95)}to{opacity:1;transform:translateY(0) scale(1)}}
  .event-modal .modal-header{background:linear-gradient(135deg,#006747 0%,#004d36 100%);color:#fff;padding:0;border:none}
  .event-modal .modal-header-content{display:flex;justify-content:space-between;align-items:center;padding:20px 24px}
  .event-modal .modal-title{margin:0;font-size:1.5rem;font-weight:600;color:#fff}
  .event-modal .modal-close{background:none;border:none;color:#fff;cursor:pointer;padding:8px;border-radius:8px;transition:background-color .2s ease;display:flex;align-items:center;justify-content:center}
  .event-modal .modal-close:hover{background-color:rgba(255,255,255,.1)}
  .event-modal .modal-body{padding:24px;max-height:calc(90vh - 80px);overflow-y:auto}
  .event-image-container{margin-bottom:20px;border-radius:12px;overflow:hidden;box-shadow:0 4px 12px rgba(0,0,0,.1)}
  .event-modal-image{width:100%;height:250px;object-fit:cover;display:block}
  .event-meta{display:flex;gap:12px;flex-wrap:wrap}
  .event-type-badge{background:#e8f5e8;color:#006747;padding:6px 12px;border-radius:20px;font-size:.875rem;font-weight:500;border:1px solid #c3e6c3}
  .grade-level-badge{background:#f0f8ff;color:#0066cc;padding:6px 12px;border-radius:20px;font-size:.875rem;font-weight:500;border:1px solid #b3d9ff}
  .event-datetime{display:flex;flex-direction:column;gap:8px}
  .datetime-item{display:flex;align-items:center;gap:12px;color:#555}
  .datetime-icon{color:#006747;flex-shrink:0}
  .section-title{color:#006747;font-weight:600;margin-bottom:12px;font-size:1.1rem}
  .description-text{line-height:1.6;color:#555;margin:0}
  .event-info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-top:20px}
  .info-card{background:#f8f9fa;border:1px solid #e9ecef;border-radius:12px;padding:20px;display:flex;gap:16px;transition:all .2s ease}
  .info-card:hover{box-shadow:0 4px 12px rgba(0,103,71,.1);border-color:#c3e6c3}
  .info-card.full-width{grid-column:1 / -1}
  .info-icon{color:#006747;flex-shrink:0;margin-top:2px}
  .info-content h6{color:#006747;font-weight:600;margin:0 0 8px 0;font-size:.95rem}
  .info-content p{color:#555;margin:0;line-height:1.5}
  .highlights-content{line-height:1.6;color:#555}
  .event-cta{text-align:center;padding-top:20px;border-top:1px solid #e9ecef}
  .event-cta .btn{background:linear-gradient(135deg,#006747 0%,#004d36 100%);border:none;border-radius:8px;font-weight:500;transition:all .2s ease}
  .event-cta .btn:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,103,71,.3)}
  .spinner{width:32px;height:32px;border:3px solid #c3e6c3;border-top-color:#006747;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto}
  @keyframes spin{to{transform:rotate(360deg)}}
</style>
<script>
  document.addEventListener('DOMContentLoaded', function(){
    let div = document.getElementById('eventModalBackdrop');
    if(!div){
      div = document.createElement('div');
      div.id = 'eventModalBackdrop';
      div.className = 'event-modal-backdrop';
      div.innerHTML = '\
        <div class="event-modal">\
          <div class="modal-header">\
            <div class="modal-header-content">\
              <h4 class="modal-title" id="evTitle">Event Details</h4>\
              <button class="modal-close" onclick="closeEventModal()" aria-label="Close">\
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">\
                  <line x1="18" y1="6" x2="6" y2="18"></line>\
                  <line x1="6" y1="6" x2="18" y2="18"></line>\
                </svg>\
              </button>\
            </div>\
          </div>\
          <div class="modal-body" id="evBody">\
            <div class="text-center">\
              <div class="spinner"></div>\
              <p class="mt-2 text-gray-500">Loading event details...</p>\
            </div>\
          </div>\
        </div>';
      document.body.appendChild(div);
      div.addEventListener('click', function(e){ if(e.target === div){ closeEventModal(); }});
      document.addEventListener('keydown', function(e){ if(e.key === 'Escape' && div.style.display === 'flex'){ closeEventModal(); }});
    }
  });
  function closeEventModal(){
    var el = document.getElementById('eventModalBackdrop');
    if(el){ el.style.display='none'; document.body.style.overflow='auto'; }
  }
  async function openEventModal(id){
    try{
      const modal = document.getElementById('eventModalBackdrop');
      const body = document.getElementById('evBody');
      const title = document.getElementById('evTitle');
      modal.style.display='flex';
      document.body.style.overflow='hidden';
      body.innerHTML = '<div class="text-center"><div class="spinner"></div><p class="mt-2 text-gray-500">Loading event details...</p></div>';
      const res = await fetch('../api/get_event.php?id='+encodeURIComponent(id), { credentials: 'same-origin' });
      const data = await res.json();
      if(!data.success){ window.location.href = '../event_details.php?id='+id; return; }
      const e = data.event;
      title.textContent = e.name;
      const dateRange = (e.date && e.date!=='0000-00-00')
        ? new Date(e.date).toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'})
        : (e.date_from
            ? new Date(e.date_from).toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'}) + ((e.date_to && e.date_to!=='0000-00-00') ? ' - ' + new Date(e.date_to).toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'}) : '')
            : 'Date to be announced');
      const time = e.start_time ? new Date('1970-01-01T'+e.start_time).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}) : '';
      const end  = e.end_time   ? new Date('1970-01-01T'+e.end_time).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}) : '';
      const img = e.extras.banner_image || e.image || e.extras.card_image;
      const imgHtml = img ? '<div class="event-image-container"><img src="'+img+'" class="event-modal-image" alt="Event Image"></div>' : '';
      const content = '\
        '+imgHtml+'\
        <div class="event-details">\
          <div class="event-meta mb-3">\
            <span class="event-type-badge">'+e.event_type+'</span>\
            '+(e.grade_level ? '<span class="grade-level-badge">'+e.grade_level+'</span>' : '')+'\
          </div>\
          <div class="event-datetime mb-3">\
            <div class="datetime-item">\
              <svg class="datetime-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>\
              <span class="fw-bold">'+dateRange+'</span>\
            </div>\
            '+(time ? '<div class="datetime-item">\
              <svg class="datetime-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12,6 12,12 16,14"></polyline></svg>\
              <span>'+time+(end ? ' - '+end : '')+'</span>\
            </div>' : '')+'\
          </div>\
          '+(e.description ? '<div class="event-description mb-4"><h6 class="section-title">Description</h6><p class="description-text">'+escapeHtml(e.description)+'</p></div>' : '')+'\
          <div class="event-info-grid">\
            '+(e.extras.location ? '<div class="info-card"><div class="info-icon">📍</div><div class="info-content"><h6>Location</h6><p>'+escapeHtml(e.extras.location)+'</p></div></div>' : '')+'\
            '+(e.extras.organizer ? '<div class="info-card"><div class="info-icon">👤</div><div class="info-content"><h6>Organizer</h6><p>'+escapeHtml(e.extras.organizer)+'</p></div></div>' : '')+'\
            '+(e.extras.speakers ? '<div class="info-card"><div class="info-icon">👥</div><div class="info-content"><h6>Speakers/Guests</h6><p>'+escapeHtml(e.extras.speakers)+'</p></div></div>' : '')+'\
            '+(e.extras.highlights ? '<div class="info-card full-width"><div class="info-icon">⭐</div><div class="info-content"><h6>Highlights</h6><div class="highlights-content">'+escapeHtml(e.extras.highlights).replace(/\n/g,'<br>')+'</div></div></div>' : '')+'\
          </div>\
          '+(e.extras.cta_text && e.extras.cta_link ? '<div class="event-cta mt-4"><a class="btn btn-success btn-lg px-4" href="'+e.extras.cta_link+'" target="_blank" rel="noopener">'+escapeHtml(e.extras.cta_text)+'</a></div>' : '')+'\
        </div>';
      body.innerHTML = content;
    }catch(err){ window.location.href = '../event_details.php?id='+id; }
  }
  function escapeHtml(str){ return (str||'').replace(/[&<>"']/g, s=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[s])); }
  
  // Notification functions
  let notificationDropdownMoved = false;
  function toggleNotifications() {
    const dropdown = document.getElementById('notificationDropdown');
    const button = document.querySelector('button[onclick="toggleNotifications()"]');
    
    if (dropdown.classList.contains('hidden')) {
      // Move dropdown to body if not already moved (to escape stacking contexts)
      if (!notificationDropdownMoved) {
        dropdown.parentNode.removeChild(dropdown);
        document.body.appendChild(dropdown);
        notificationDropdownMoved = true;
      }
      
      // Position dropdown relative to button
      const rect = button.getBoundingClientRect();
      dropdown.style.position = 'fixed';
      dropdown.style.top = (rect.bottom + 8) + 'px';
      dropdown.style.right = (window.innerWidth - rect.right) + 'px';
      dropdown.style.left = 'auto';
      dropdown.style.zIndex = '999999';
      dropdown.style.pointerEvents = 'auto';
      dropdown.classList.remove('hidden');
    } else {
      dropdown.classList.add('hidden');
    }
    
    // Close when clicking outside
    if (!dropdown.classList.contains('hidden')) {
      setTimeout(() => {
        document.addEventListener('click', function closeDropdown(e) {
          if (!dropdown.contains(e.target) && !e.target.closest('button[onclick="toggleNotifications()"]')) {
            dropdown.classList.add('hidden');
            document.removeEventListener('click', closeDropdown);
          }
        });
      }, 100);
    }
  }

  // Keep dropdown aligned on resize/scroll when visible
  function positionNotificationDropdown() {
    const dropdown = document.getElementById('notificationDropdown');
    const button = document.querySelector('button[onclick="toggleNotifications()"]');
    if (dropdown && button && !dropdown.classList.contains('hidden')) {
      const rect = button.getBoundingClientRect();
      dropdown.style.top = (rect.bottom + 8) + 'px';
      dropdown.style.right = (window.innerWidth - rect.right) + 'px';
    }
  }
  window.addEventListener('resize', positionNotificationDropdown);
  window.addEventListener('scroll', positionNotificationDropdown, true);
  
  function viewNotification(notifId, relatedType, relatedId) {
    // Mark as read
    fetch('functions/mark_notification_read.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({notification_id: notifId})
    });
    
    // Close dropdown
    document.getElementById('notificationDropdown').classList.add('hidden');
    
    // Navigate based on type
    if (relatedType === 'incident' || relatedType === 'restriction') {
      window.location.href = 'my_tickets.php';
    } else if (relatedType === 'booking') {
      window.location.href = 'bookings.php?id=' + relatedId;
    }
  }
  
  function markAllAsRead() {
    fetch('functions/mark_all_notifications_read.php', {
      method: 'POST'
    }).then(() => {
      location.reload();
    });
  }
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>
