<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
date_default_timezone_set('Asia/Manila');

// Redirect if not logged in or not admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

// Fetch first name if not already in session
if (!isset($_SESSION['fname'])) {
    $stmt = $conn->prepare("SELECT fname FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($fname);
    $stmt->fetch();
    $_SESSION['fname'] = $fname ?? '';
    $stmt->close();
}

// Fetch user ID, fullname, email, password_changed_at, created_at
$stmt = $conn->prepare("SELECT id, CONCAT(fname, ' ', mname, ' ', lname) AS fullname, email, password_changed_at, created_at FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($user_id, $fullname, $email, $password_changed_at, $created_at);
$stmt->fetch();
$_SESSION['user_id'] = $user_id ?? null;
$_SESSION['fullname'] = $fullname ?? '';
$_SESSION['email'] = $email ?? '';
$stmt->close();

// Check if user must change password
// Only show message if password_changed_at is NULL AND:
// 1. Account was created recently (within 7 days) - new accounts need to set password, OR
// 2. There's a recent approved password reset request for this user
$must_change_password = false;
if ($password_changed_at === null && $user_id) {
    // Check if account was created recently (within 7 days)
    $accountAge = (time() - strtotime($created_at)) / (60 * 60 * 24); // days
    if ($accountAge <= 7) {
        $must_change_password = true;
    } else {
        // Check if there's a recent approved password reset request (within last 30 days)
        $checkStmt = $conn->prepare("SELECT COUNT(*) FROM password_reset_requests WHERE user_id = ? AND status = 'approved' AND processed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $checkStmt->bind_param("i", $user_id);
        $checkStmt->execute();
        $checkStmt->bind_result($resetCount);
        $checkStmt->fetch();
        $checkStmt->close();
        $must_change_password = ($resetCount > 0);
    }
}

// Fetch upcoming academic events
$today = date('Y-m-d');
$academicEvents = [];
$stmt = $conn->prepare("
    SELECT id, name, description, date, date_from, date_to, start_time, end_time, grade_level, event_type, image
    FROM event
    WHERE LOWER(event_type)='academic'
      AND (
        (date IS NOT NULL AND date <> '0000-00-00' AND date >= ?)
        OR (
          (date IS NULL OR date = '0000-00-00')
          AND COALESCE(NULLIF(date_to,'0000-00-00'), date_from) >= ?
        )
      )
    ORDER BY COALESCE(NULLIF(date,'0000-00-00'), date_from) ASC
");
$stmt->bind_param("ss", $today, $today);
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
        $academicEvents[] = $row;
    }
    usort($academicEvents, function($a, $b){
        $aDate = (!empty($a['date']) && $a['date'] !== '0000-00-00') ? $a['date'] : $a['date_from'];
        $bDate = (!empty($b['date']) && $b['date'] !== '0000-00-00') ? $b['date'] : $b['date_from'];
        $aTime = !empty($a['start_time']) ? $a['start_time'] : '00:00:00';
        $bTime = !empty($b['start_time']) ? $b['start_time'] : '00:00:00';
        return strcmp($aDate . ' ' . $aTime, $bDate . ' ' . $bTime);
    });
}
$stmt->close();

// Fetch upcoming non-academic events
$nonAcademicEvents = [];
$stmt = $conn->prepare("
    SELECT id, name, description, date, date_from, date_to, start_time, end_time, event_type, image
    FROM event
    WHERE LOWER(event_type)='non-academic'
      AND (
        (date IS NOT NULL AND date <> '0000-00-00' AND date >= ?)
        OR (
          (date IS NULL OR date = '0000-00-00')
          AND COALESCE(NULLIF(date_to,'0000-00-00'), date_from) >= ?
        )
      )
    ORDER BY COALESCE(NULLIF(date,'0000-00-00'), date_from) ASC
    LIMIT 6
");
$stmt->bind_param("ss", $today, $today);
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
        $nonAcademicEvents[] = $row;
    }
    usort($nonAcademicEvents, function($a, $b){
        $aDate = (!empty($a['date']) && $a['date'] !== '0000-00-00') ? $a['date'] : $a['date_from'];
        $bDate = (!empty($b['date']) && $b['date'] !== '0000-00-00') ? $b['date'] : $b['date_from'];
        $aTime = !empty($a['start_time']) ? $a['start_time'] : '00:00:00';
        $bTime = !empty($b['start_time']) ? $b['start_time'] : '00:00:00';
        return strcmp($aDate . ' ' . $aTime, $bDate . ' ' . $bTime);
    });
}
$stmt->close();

// Fetch pending bookings
$pendingBookings = [];

// Equipment bookings
$eq = $conn->query("
    SELECT eb.id, CONCAT(u.fname, ' ', u.mname, ' ', u.lname) AS fullname, e.name AS item_name, eb.purpose, eb.quantity, eb.status, eb.created_at 
    FROM equipment_bookings eb
    JOIN users u ON eb.user_id = u.id
    JOIN equipment e ON eb.equipment_id = e.id
    WHERE eb.status = 'Pending'
    ORDER BY eb.created_at DESC
");
if ($eq) {
    while ($row = $eq->fetch_assoc()) {
        $row['type'] = 'Equipment';
        $pendingBookings[] = $row;
    }
}

// Facility bookings (fixed: removed fb.hours)
$fc = $conn->query("
    SELECT fb.id, CONCAT(u.fname, ' ', u.mname, ' ', u.lname) AS fullname, f.name AS item_name, fb.purpose, fb.status, fb.created_at 
    FROM facility_bookings fb
    JOIN users u ON fb.user_id = u.id
    JOIN facilities f ON fb.facility_id = f.id
    WHERE fb.status = 'Pending'
    ORDER BY fb.created_at DESC
");
if ($fc) {
    while ($row = $fc->fetch_assoc()) {
        $row['type'] = 'Facility';
        $pendingBookings[] = $row;
    }
}

$newBookingCount = count($pendingBookings);

// Fetch all calendar events and bookings for admin calendar
$calendarEvents = [];

// Fetch all events (academic and non-academic)
$eventStmt = $conn->prepare("
    SELECT id, name, description, date, date_from, date_to, start_time, end_time, event_type
    FROM event
    WHERE (
        (date IS NOT NULL AND date <> '0000-00-00' AND date >= CURDATE())
        OR (
            (date IS NULL OR date = '0000-00-00')
            AND COALESCE(NULLIF(date_to,'0000-00-00'), date_from) >= CURDATE()
        )
    )
    ORDER BY COALESCE(NULLIF(date,'0000-00-00'), date_from) ASC
");
if ($eventStmt) {
    $eventStmt->execute();
    $eventRes = $eventStmt->get_result();
    while ($row = $eventRes->fetch_assoc()) {
        $dateFrom = !empty($row['date']) && $row['date'] !== '0000-00-00' 
            ? $row['date'] 
            : ($row['date_from'] ?? date('Y-m-d'));
        $dateTo = !empty($row['date']) && $row['date'] !== '0000-00-00'
            ? $row['date']
            : ((!empty($row['date_to']) && $row['date_to'] !== '0000-00-00') ? $row['date_to'] : $dateFrom);
        
        $calendarEvents[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'] . ' (' . ucfirst($row['event_type']) . ')',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'start_time' => $row['start_time'] ? date('g:i A', strtotime($row['start_time'])) : '',
            'type' => 'event',
            'event_type' => $row['event_type']
        ];
    }
    $eventStmt->close();
}

// Fetch all equipment bookings (only active/upcoming - exclude returned, expired, cancelled)
$eqBookingStmt = $conn->prepare("
    SELECT 
        eb.id,
        e.name,
        eb.from_date,
        eb.to_date,
        eb.start_time,
        eb.end_time,
        eb.status,
        eb.approved_at,
        eb.equipment_status,
        eb.returned_at,
        CONCAT(u.fname, ' ', COALESCE(u.mname, ''), ' ', u.lname) AS user_name,
        u.username
    FROM equipment_bookings eb
    JOIN equipment e ON eb.equipment_id = e.id
    JOIN users u ON eb.user_id = u.id
    WHERE eb.status NOT IN ('Cancelled', 'Rejected', 'Expired')
      AND (eb.equipment_status != 'Returned' OR eb.equipment_status IS NULL)
      AND (eb.returned_at IS NULL OR eb.returned_at = '')
      AND (
        eb.to_date > CURDATE()
        OR (eb.to_date = CURDATE() AND (eb.end_time IS NULL OR eb.end_time >= CURTIME()))
        OR (eb.to_date IS NULL AND eb.from_date >= CURDATE())
      )
    ORDER BY eb.from_date ASC
");
if ($eqBookingStmt) {
    $eqBookingStmt->execute();
    $eqRes = $eqBookingStmt->get_result();
    while ($row = $eqRes->fetch_assoc()) {
        $fromDate = $row['from_date'];
        $toDate = $row['to_date'] && $row['to_date'] !== '0000-00-00' ? $row['to_date'] : $row['from_date'];
        
        $calendarEvents[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'] . ' - ' . $row['user_name'],
            'date_from' => $fromDate,
            'date_to' => $toDate,
            'start_time' => $row['start_time'] ? date('g:i A', strtotime($row['start_time'])) : '',
            'type' => 'booking',
            'booking_type' => 'equipment',
            'status' => $row['status'],
            'equipment_status' => $row['equipment_status'],
            'user_name' => $row['user_name'],
            'username' => $row['username']
        ];
    }
    $eqBookingStmt->close();
}

// Fetch all facility bookings (only active/upcoming - exclude expired, cancelled)
$facBookingStmt = $conn->prepare("
    SELECT 
        fb.id,
        f.name,
        fb.from_date,
        fb.to_date,
        fb.start_time,
        fb.end_time,
        fb.status,
        fb.approved_at,
        fb.returned_at,
        CONCAT(u.fname, ' ', COALESCE(u.mname, ''), ' ', u.lname) AS user_name,
        u.username
    FROM facility_bookings fb
    JOIN facilities f ON fb.facility_id = f.id
    JOIN users u ON fb.user_id = u.id
    WHERE fb.status NOT IN ('Cancelled', 'Rejected', 'Expired')
      AND (fb.returned_at IS NULL OR fb.returned_at = '')
      AND (
        fb.to_date > CURDATE()
        OR (fb.to_date = CURDATE() AND (fb.end_time IS NULL OR fb.end_time >= CURTIME()))
        OR (fb.to_date IS NULL AND fb.from_date >= CURDATE())
      )
    ORDER BY fb.from_date ASC
");
if ($facBookingStmt) {
    $facBookingStmt->execute();
    $facRes = $facBookingStmt->get_result();
    while ($row = $facRes->fetch_assoc()) {
        $fromDate = $row['from_date'];
        $toDate = $row['to_date'] && $row['to_date'] !== '0000-00-00' ? $row['to_date'] : $row['from_date'];
        
        $calendarEvents[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'] . ' - ' . $row['user_name'],
            'date_from' => $fromDate,
            'date_to' => $toDate,
            'start_time' => $row['start_time'] ? date('g:i A', strtotime($row['start_time'])) : '',
            'end_time' => $row['end_time'] ? date('g:i A', strtotime($row['end_time'])) : '',
            'type' => 'booking',
            'booking_type' => 'facility',
            'status' => $row['status'],
            'user_name' => $row['user_name'],
            'username' => $row['username']
        ];
    }
    $facBookingStmt->close();
}

// Fetch all walk-in bookings (only active/upcoming - exclude returned, expired, cancelled)
$walkinStmt = $conn->prepare("
    SELECT 
        wb.id,
        e.name,
        wb.from_date,
        wb.to_date,
        wb.start_time,
        wb.end_time,
        wb.status,
        wb.equipment_status,
        wb.returned_at,
        CONCAT(u.fname, ' ', COALESCE(u.mname, ''), ' ', u.lname) AS user_name,
        u.username,
        'walkin' AS booking_type
    FROM walkin_bookings wb
    JOIN equipment e ON wb.equipment_id = e.id
    JOIN users u ON wb.user_id = u.id
    WHERE wb.status NOT IN ('Cancelled', 'Rejected', 'Deleted', 'Expired')
      AND (wb.equipment_status != 'Returned' OR wb.equipment_status IS NULL)
      AND (wb.returned_at IS NULL OR wb.returned_at = '')
      AND (
        wb.to_date > CURDATE()
        OR (wb.to_date = CURDATE() AND (wb.end_time IS NULL OR wb.end_time >= CURTIME()))
        OR (wb.to_date IS NULL AND wb.from_date >= CURDATE())
      )
    ORDER BY wb.from_date ASC
");

// Fetch incident settlement due dates
$incidentStmt = $conn->prepare("
    SELECT 
        bi.id,
        bi.due_date,
        bi.status,
        e.name AS equipment_name,
        CONCAT(u.fname, ' ', COALESCE(u.mname, ''), ' ', u.lname) AS user_name,
        u.username
    FROM borrowing_incidents bi
    LEFT JOIN equipment e ON bi.item_id = e.id AND bi.booking_type = 'equipment'
    LEFT JOIN users u ON bi.user_id = u.id
    WHERE bi.status NOT IN ('settled', 'waived')
      AND bi.due_date IS NOT NULL
      AND bi.due_date >= CURDATE()
      AND bi.due_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)
    ORDER BY bi.due_date ASC
");
if ($incidentStmt) {
    $incidentStmt->execute();
    $incidentRes = $incidentStmt->get_result();
    while ($row = $incidentRes->fetch_assoc()) {
        $equipmentName = $row['equipment_name'] ? $row['equipment_name'] : 'Equipment';
        $calendarEvents[] = [
            'id' => (int)$row['id'],
            'name' => 'Settlement Due: ' . $equipmentName . ' - ' . $row['user_name'],
            'date_from' => $row['due_date'],
            'date_to' => $row['due_date'],
            'start_time' => '',
            'type' => 'incident',
            'incident_type' => 'settlement_due',
            'status' => $row['status'],
            'user_name' => $row['user_name'],
            'username' => $row['username']
        ];
    }
    $incidentStmt->close();
}
if ($walkinStmt) {
    $walkinStmt->execute();
    $walkinRes = $walkinStmt->get_result();
    while ($row = $walkinRes->fetch_assoc()) {
        $fromDate = $row['from_date'];
        $toDate = $row['to_date'] && $row['to_date'] !== '0000-00-00' ? $row['to_date'] : $row['from_date'];
        
        $calendarEvents[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'] . ' (Walk-in) - ' . $row['user_name'],
            'date_from' => $fromDate,
            'date_to' => $toDate,
            'start_time' => $row['start_time'] ? date('g:i A', strtotime($row['start_time'])) : '',
            'type' => 'booking',
            'booking_type' => 'walkin',
            'status' => $row['status'],
            'equipment_status' => $row['equipment_status'],
            'user_name' => $row['user_name'],
            'username' => $row['username']
        ];
    }
    $walkinStmt->close();
}

$calendarEventsJson = json_encode($calendarEvents);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body { 
  font-family: 'Poppins', sans-serif;
}

.fade-in { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s forwards; }
@keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }

/* Custom scrollbars */
.scrollbar-thin::-webkit-scrollbar { width: 6px; }
.scrollbar-thin::-webkit-scrollbar-track { background: #f3f4f6; border-radius: 6px; }
.scrollbar-thin::-webkit-scrollbar-thumb { background-color: #16a34a; border-radius: 6px; }

@keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.2); } }
.pulse-badge { animation: pulse 1.5s infinite; }

/* Dashboard Card Container - Enhanced Visual Hierarchy */
.dashboard-card {
  background: white;
  border-radius: 1rem;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
  border: 1px solid #e5e7eb;
  padding: 1.75rem;
  transition: box-shadow 0.2s ease, border-color 0.2s ease;
}

.dashboard-card:hover {
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
  border-color: #d1d5db;
}

/* Card Header Styling */
.dashboard-card h2 {
  font-size: 1.5rem;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}

/* Empty State Container - Enhanced Styling */
.empty-state-container {
  padding: 3.5rem 2rem;
  text-align: center;
  background: linear-gradient(to bottom, #f9fafb, #ffffff);
  border-radius: 0.75rem;
  border: 2px dashed #e5e7eb;
  margin: 1rem 0;
}

.empty-state-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 4.5rem;
  height: 4.5rem;
  border-radius: 9999px;
  background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
  margin: 0 auto 1.25rem;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.empty-state-icon svg {
  width: 2.25rem;
  height: 2.25rem;
  color: #9ca3af;
}

.empty-state-message {
  color: #374151;
  font-weight: 600;
  font-size: 1.125rem;
  margin: 0;
  line-height: 1.5;
}

.empty-state-submessage {
  color: #6b7280;
  font-size: 0.9375rem;
  margin-top: 0.5rem;
  line-height: 1.5;
}
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<main class="flex-1 bg-gray-100 min-h-screen p-5">

  <!-- Header Bar -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6 fade-in">
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-3">
        <!-- Mobile Menu Button -->
        <button onclick="toggleSidebar()" class="md:hidden text-green-600 hover:text-green-700 focus:outline-none transition-all duration-300 hover:scale-110 p-2 rounded-xl hover:bg-green-50">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
          </svg>
        </button>
        <div>
          <h1 class="text-2xl font-bold text-green-700">Admin Dashboard</h1>
          <p class="text-gray-600 text-sm mt-1">System management, bookings, and administrative resources</p>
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
              <a href="incidents.php" class="text-sm text-blue-600 hover:text-blue-800">View All Notifications</a>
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
          <h2 class="text-xl font-bold text-red-800 mb-2">Action Required: Change Your Password</h2>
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

  <!-- Events & Bookings Calendar -->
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
            <div class="w-4 h-4 rounded" style="background-color: #8b5cf6;"></div>
            <span>Walk-in Bookings</span>
          </div>
          <div class="flex items-center gap-2">
            <div class="w-4 h-4 rounded" style="background-color: #dc2626;"></div>
            <span>Settlement Due Dates</span>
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

  <!-- Dashboard Grid: Top Row (2 columns) + Bottom Row (Campus Events) -->
  <div class="space-y-6">
    <!-- Top Row: Academic Events + New Bookings -->
    <div class="grid md:grid-cols-2 gap-6">
      
      <!-- Upcoming Academic Events Card -->
      <div class="fade-in dashboard-card" id="academicSection">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-2xl font-semibold text-gray-800">Upcoming Academic Events</h2>
          <?php if (count($academicEvents) > 1): ?>
          <div class="flex gap-2">
            <button onclick="scrollCarousel('academic', -1)" class="p-2 rounded-full bg-green-100 hover:bg-green-200 transition text-green-700">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15,18 9,12 15,6"></polyline>
              </svg>
            </button>
            <button onclick="scrollCarousel('academic', 1)" class="p-2 rounded-full bg-green-100 hover:bg-green-200 transition text-green-700">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="9,6 15,12 9,18"></polyline>
              </svg>
            </button>
          </div>
          <?php endif; ?>
        </div>
        <?php if (!empty($academicEvents)): ?>
        <div class="relative overflow-hidden">
          <div id="academicCarousel" class="flex transition-transform duration-300 ease-in-out gap-4" style="transform: translateX(0px)">
            <?php foreach($academicEvents as $event): ?>
            <div class="flex-shrink-0 w-full bg-white rounded-xl shadow hover:shadow-lg transition overflow-hidden">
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
                <?php if (!empty($event['grade_level'])): ?>
                  <p class="text-gray-500 text-xs mt-1">Grade Level: <?= htmlspecialchars($event['grade_level']) ?></p>
                <?php endif; ?>
                <div class="mt-3 flex justify-end">
                  <button onclick="openEventModal(<?= (int)$event['id'] ?>)" class="px-3 py-1.5 rounded-md bg-green-600 text-white text-xs font-semibold hover:bg-green-700 transition">
                    Learn more
                  </button>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php if (count($academicEvents) > 1): ?>
          <div class="flex justify-center mt-4 gap-2">
            <?php for($i = 0; $i < count($academicEvents); $i++): ?>
            <button onclick="goToSlide('academic', <?= $i ?>)" class="w-2 h-2 rounded-full bg-gray-300 hover:bg-green-500 transition academic-dot <?= $i === 0 ? 'bg-green-600' : '' ?>"></button>
            <?php endfor; ?>
          </div>
          <?php endif; ?>
        </div>
        <?php else: ?>
          <div class="empty-state-container">
            <div class="empty-state-icon">
              <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
              </svg>
            </div>
            <p class="empty-state-message">No upcoming academic events.</p>
            <p class="empty-state-submessage">Check back later for new events.</p>
          </div>
        <?php endif; ?>
      </div>

      <!-- New Bookings Card -->
      <div class="fade-in dashboard-card">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-2xl font-semibold text-gray-800 flex items-center">
            New Bookings
            <?php if($newBookingCount > 0): ?>
              <span class="ml-2 inline-block bg-red-600 text-white text-xs font-bold px-2 py-1 rounded-full pulse-badge">
                <?= $newBookingCount ?>
              </span>
            <?php endif; ?>
          </h2>
          <a href="manage_returns.php" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2 text-sm font-medium shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            Manage Returns
          </a>
        </div>
        <?php if(!empty($pendingBookings)): ?>
        <div class="space-y-4 max-h-[36rem] overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-green-600 scrollbar-track-gray-200 p-2">
          <?php foreach($pendingBookings as $booking):
            $link = $booking['type']==='Equipment' ? "bookings/equipment_bookings.php" : "bookings/facility_bookings.php"; ?>
            <a href="<?= $link ?>" class="block">
              <div class="bg-white rounded-xl shadow p-4 flex items-start gap-3 border border-gray-200 hover:bg-gray-50 transition cursor-pointer">
                <div class="flex-shrink-0">
                  <div class="w-10 h-10 rounded-full bg-green-600 text-white flex items-center justify-center font-bold">
                    <?= strtoupper(substr($booking['fullname'], 0, 1)) ?>
                  </div>
                </div>
                <div class="flex-1">
                  <p class="text-gray-800 text-sm">
                    <span class="font-semibold text-green-700"><?= htmlspecialchars($booking['fullname']) ?></span> 
                    requested to book <span class="font-medium"><?= htmlspecialchars($booking['item_name']) ?></span> 
                    (<?= $booking['type'] ?>)
                  </p>
                  <p class="text-gray-500 text-xs">Purpose: <?= htmlspecialchars($booking['purpose']) ?></p>
                  <p class="text-gray-400 text-xs">Requested on: <?= date('M d, Y h:i A', strtotime($booking['created_at'])) ?></p>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
          <div class="empty-state-container">
            <div class="empty-state-icon">
              <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
              </svg>
            </div>
            <p class="empty-state-message">No pending bookings at the moment.</p>
            <p class="empty-state-submessage">All bookings have been processed.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Bottom Row: Campus Events (Full Width) -->
    <div class="fade-in dashboard-card" id="nonAcademicSection">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-2xl font-semibold text-gray-800">Campus Events</h2>
          <?php if (count($nonAcademicEvents) > 1): ?>
          <div class="flex gap-2">
            <button onclick="scrollCarousel('nonacademic', -1)" class="p-2 rounded-full bg-green-100 hover:bg-green-200 transition text-green-700">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15,18 9,12 15,6"></polyline>
              </svg>
            </button>
            <button onclick="scrollCarousel('nonacademic', 1)" class="p-2 rounded-full bg-green-100 hover:bg-green-200 transition text-green-700">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="9,6 15,12 9,18"></polyline>
              </svg>
            </button>
          </div>
          <?php endif; ?>
        </div>
        <?php if (!empty($nonAcademicEvents)): ?>
        <div class="relative overflow-hidden">
          <div id="nonacademicCarousel" class="flex transition-transform duration-300 ease-in-out gap-4" style="transform: translateX(0px)">
            <?php foreach($nonAcademicEvents as $ev): ?>
            <div class="flex-shrink-0 w-full bg-white rounded-xl shadow hover:shadow-lg transition overflow-hidden">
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
          <?php if (count($nonAcademicEvents) > 1): ?>
          <div class="flex justify-center mt-4 gap-2">
            <?php for($i = 0; $i < count($nonAcademicEvents); $i++): ?>
            <button onclick="goToSlide('nonacademic', <?= $i ?>)" class="w-2 h-2 rounded-full bg-gray-300 hover:bg-green-500 transition nonacademic-dot <?= $i === 0 ? 'bg-green-600' : '' ?>"></button>
            <?php endfor; ?>
          </div>
          <?php endif; ?>
        </div>
        <?php else: ?>
          <div class="empty-state-container">
            <div class="empty-state-icon">
              <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
              </svg>
            </div>
            <p class="empty-state-message">No campus events at this time.</p>
            <p class="empty-state-submessage">Check back later for new events.</p>
          </div>
        <?php endif; ?>
      </div>

  </div> <!-- end dashboard sections -->
  
</main> <!-- end main content -->

<!-- Enhanced Mobile Top Bar -->
<div class="flex items-center justify-between p-4 bg-white/95 backdrop-blur-md shadow-lg md:hidden sticky top-0 z-30 border-b border-gray-100">
  <button onclick="toggleSidebar()" class="text-green-600 hover:text-green-700 focus:outline-none transition-all duration-300 hover:scale-110 p-2 rounded-xl hover:bg-green-50">
    <i data-lucide="menu" class="w-6 h-6"></i>
  </button>
  <div class="flex items-center gap-3">
    <img src="../assets/logo.png" alt="Logo" class="h-8 w-8 rounded-full shadow-md">
    <span class="font-bold text-lg bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent">EFMS Portal</span>
  </div>
  <div class="w-10"></div> <!-- Spacer for alignment -->
</div>

<script>
function updateDateTime() {
  const now = new Date();
  const options = { weekday:'long', year:'numeric', month:'long', day:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit' };
  document.getElementById('datetime').textContent = now.toLocaleDateString('en-US', options);
}
updateDateTime();
setInterval(updateDateTime, 1000);

// ------------------ CALENDAR FUNCTIONALITY ------------------
(function initDashboardCalendar(){
  const events = <?php echo $calendarEventsJson; ?>;
  const now = new Date();
  const byDate = {};
  
  events.forEach((ev) => {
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
      
      const today = new Date();
      today.setHours(0, 0, 0, 0);
      
      isOngoing = (today >= startDate && today <= endDate);
    }
    
    while (cur <= endDt) {
      const key = cur.toISOString().slice(0,10);
      if (!byDate[key]) byDate[key] = [];
      
      // Determine color based on type
      let eventColor = '#6b7280'; // Default gray
      if (ev.type === 'event') {
        eventColor = isOngoing ? '#f59e0b' : '#0066cc'; // Orange for ongoing, blue for upcoming
      } else if (ev.type === 'booking') {
        if (ev.booking_type === 'equipment') {
          eventColor = '#16a34a'; // Green for equipment bookings
        } else if (ev.booking_type === 'facility') {
          eventColor = '#6366f1'; // Indigo for facility bookings
        } else if (ev.booking_type === 'walkin') {
          eventColor = '#8b5cf6'; // Purple for walk-in bookings
        }
      } else if (ev.type === 'incident' && ev.incident_type === 'settlement_due') {
        eventColor = '#dc2626'; // Red for settlement due dates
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

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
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
      const key = `${ev.id}-${ev.type}-${ev.date_from}-${ev.booking_type || ''}`;
      if (!seen.has(key)) {
        seen.add(key);
        uniqueItems.push(ev);
      }
    });
    
    uniqueItems.forEach(ev => {
      const card = document.createElement('div');
      card.className = 'bg-white rounded-lg border border-gray-200 p-4 shadow-sm hover:shadow-md transition-shadow';
      card.style.borderLeft = `4px solid ${ev.color}`;
      
      const typeLabel = ev.type === 'booking' 
        ? (ev.booking_type === 'equipment' ? 'Equipment Booking' 
          : ev.booking_type === 'facility' ? 'Facility Booking' 
          : ev.booking_type === 'walkin' ? 'Walk-in Booking' 
          : 'Booking')
        : ev.type === 'incident' ? 'Settlement Due Date'
        : 'Event';
      const statusBadge = ev.status ? `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${ev.status === 'Approved' ? 'bg-green-100 text-green-700' : ev.status === 'Pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-700'}">${escapeHtml(ev.status)}</span>` : '';
      const equipmentStatusBadge = ev.equipment_status && ev.equipment_status !== 'Returned' ? `<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${ev.equipment_status === 'Borrowed' ? 'bg-blue-100 text-blue-700' : 'bg-orange-100 text-orange-700'}">${escapeHtml(ev.equipment_status)}</span>` : '';
      
      card.innerHTML = `
        <div class="flex justify-between items-start mb-2">
          <h4 class="font-semibold text-gray-800 text-sm">${escapeHtml(ev.name)}</h4>
          ${statusBadge}
        </div>
        <div class="space-y-1">
          <p class="text-xs text-gray-600"><span class="font-medium">Type:</span> ${typeLabel}</p>
          <p class="text-xs text-gray-600"><span class="font-medium">Date:</span> ${ev.date_from}${ev.date_to && ev.date_to!==ev.date_from ? ' - '+ev.date_to : ''}</p>
          ${ev.start_time ? `<p class="text-xs text-gray-600"><span class="font-medium">Time:</span> ${escapeHtml(ev.start_time)}${ev.end_time ? ' - ' + escapeHtml(ev.end_time) : ''}</p>` : ''}
          ${ev.user_name ? `<p class="text-xs text-gray-600"><span class="font-medium">User:</span> ${escapeHtml(ev.user_name)} (${escapeHtml(ev.username)})</p>` : ''}
          ${ev.event_type ? `<p class="text-xs text-gray-600"><span class="font-medium">Event Type:</span> ${escapeHtml(ev.event_type)}</p>` : ''}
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

// ------------------ NOTIFICATIONS ------------------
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
    window.location.href = 'incidents.php';
  } else if (relatedType === 'booking') {
    window.location.href = 'bookings/equipment_bookings.php';
  }
}

function markAllAsRead() {
  fetch('functions/mark_all_notifications_read.php', {
    method: 'POST'
  }).then(() => {
    location.reload();
  });
}

// ------------------ CAROUSEL FUNCTIONALITY ------------------
const carouselState = {
  academic: { currentIndex: 0, totalItems: <?= count($academicEvents) ?> },
  nonacademic: { currentIndex: 0, totalItems: <?= count($nonAcademicEvents) ?> }
};

function scrollCarousel(type, direction) {
  const carousel = document.getElementById(type + 'Carousel');
  const state = carouselState[type];
  
  if (!carousel || state.totalItems <= 1) return;
  
  state.currentIndex += direction;
  
  // Loop around
  if (state.currentIndex >= state.totalItems) {
    state.currentIndex = 0;
  } else if (state.currentIndex < 0) {
    state.currentIndex = state.totalItems - 1;
  }
  
  updateCarouselPosition(type);
  updateDots(type);
}

function goToSlide(type, index) {
  const state = carouselState[type];
  if (index >= 0 && index < state.totalItems) {
    state.currentIndex = index;
    updateCarouselPosition(type);
    updateDots(type);
  }
}

function updateCarouselPosition(type) {
  const carousel = document.getElementById(type + 'Carousel');
  const state = carouselState[type];
  
  if (carousel) {
    const translateX = -state.currentIndex * 100;
    carousel.style.transform = `translateX(${translateX}%)`;
  }
}

function updateDots(type) {
  const dots = document.querySelectorAll(`.${type}-dot`);
  const state = carouselState[type];
  
  dots.forEach((dot, index) => {
    if (index === state.currentIndex) {
      dot.classList.remove('bg-gray-300');
      dot.classList.add('bg-green-600');
    } else {
      dot.classList.remove('bg-green-600');
      dot.classList.add('bg-gray-300');
    }
  });
}

// Auto-advance carousel every 5 seconds
function autoAdvanceCarousels() {
  if (carouselState.academic.totalItems > 1) {
    scrollCarousel('academic', 1);
  }
  if (carouselState.nonacademic.totalItems > 1) {
    scrollCarousel('nonacademic', 1);
  }
}

// Start auto-advance
let autoAdvanceInterval = setInterval(autoAdvanceCarousels, 5000);

// Pause auto-advance on hover
document.addEventListener('DOMContentLoaded', function() {
  const academicSection = document.getElementById('academicSection');
  const nonAcademicSection = document.getElementById('nonAcademicSection');
  
  [academicSection, nonAcademicSection].forEach(section => {
    if (section) {
      section.addEventListener('mouseenter', () => {
        clearInterval(autoAdvanceInterval);
      });
      
      section.addEventListener('mouseleave', () => {
        autoAdvanceInterval = setInterval(autoAdvanceCarousels, 5000);
      });
    }
  });
});

// Touch/swipe support for mobile
let touchStartX = 0;
let touchEndX = 0;

function handleTouchStart(e) {
  touchStartX = e.touches[0].clientX;
}

function handleTouchEnd(e, type) {
  touchEndX = e.changedTouches[0].clientX;
  const difference = touchStartX - touchEndX;
  
  if (Math.abs(difference) > 50) { // Minimum swipe distance
    if (difference > 0) {
      scrollCarousel(type, 1); // Swipe left - next slide
    } else {
      scrollCarousel(type, -1); // Swipe right - previous slide
    }
  }
}

// Add touch listeners when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
  const academicCarousel = document.getElementById('academicCarousel');
  const nonAcademicCarousel = document.getElementById('nonacademicCarousel');
  
  if (academicCarousel) {
    academicCarousel.addEventListener('touchstart', handleTouchStart, { passive: true });
    academicCarousel.addEventListener('touchend', (e) => handleTouchEnd(e, 'academic'), { passive: true });
  }
  
  if (nonAcademicCarousel) {
    nonAcademicCarousel.addEventListener('touchstart', handleTouchStart, { passive: true });
    nonAcademicCarousel.addEventListener('touchend', (e) => handleTouchEnd(e, 'nonacademic'), { passive: true });
  }
});

// ------------------ EVENT MODAL ------------------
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
          '+(e.extras.location ? '<div class="info-card"><div class="info-content"><h6>Location</h6><p>'+escapeHtml(e.extras.location)+'</p></div></div>' : '')+'\
          '+(e.extras.organizer ? '<div class="info-card"><div class="info-content"><h6>Organizer</h6><p>'+escapeHtml(e.extras.organizer)+'</p></div></div>' : '')+'\
          '+(e.extras.speakers ? '<div class="info-card"><div class="info-content"><h6>Speakers/Guests</h6><p>'+escapeHtml(e.extras.speakers)+'</p></div></div>' : '')+'\
          '+(e.extras.highlights ? '<div class="info-card full-width"><div class="info-content"><h6>Highlights</h6><div class="highlights-content">'+escapeHtml(e.extras.highlights).replace(/\n/g,'<br>')+'</div></div></div>' : '')+'\
        </div>\
        '+(e.extras.cta_text && e.extras.cta_link ? '<div class="event-cta mt-4"><a class="btn btn-success btn-lg px-4" href="'+e.extras.cta_link+'" target="_blank" rel="noopener">'+escapeHtml(e.extras.cta_text)+'</a></div>' : '')+'\
      </div>';
    body.innerHTML = content;
  }catch(err){ window.location.href = '../event_details.php?id='+id; }
}

function closeEventModal(){
  var el = document.getElementById('eventModalBackdrop');
  if(el){ el.style.display='none'; document.body.style.overflow='auto'; }
}

function escapeHtml(str){ 
  return (str||'').replace(/[&<>"']/g, s=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[s])); 
}

// Create modal on page load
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
</script>

<!-- Enhanced shared modal styles -->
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
  .event-cta .btn{background:linear-gradient(135deg,#006747 0%,#004d36 100%);border:none;border-radius:8px;font-weight:500;transition:all .2s ease;color:white;text-decoration:none;padding:12px 24px;display:inline-block}
  .event-cta .btn:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,103,71,.3)}
  .spinner{width:32px;height:32px;border:3px solid #c3e6c3;border-top-color:#006747;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto}
  @keyframes spin{to{transform:rotate(360deg)}}
</style>

<script src="https://unpkg.com/lucide@latest"></script>
<script>
  // Initialize Lucide icons - ensure it runs after script is loaded
  function initLucideIcons() {
    if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
      lucide.createIcons();
    } else {
      // Retry if not loaded yet
      setTimeout(initLucideIcons, 100);
    }
  }
  
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLucideIcons);
  } else {
    initLucideIcons();
  }
  
  // Also re-initialize after window load
  window.addEventListener('load', () => {
    setTimeout(() => {
      if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
        lucide.createIcons();
      }
    }, 100);
  });
</script>


</body>
</html>