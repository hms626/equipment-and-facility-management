<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require '../../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

$today = new DateTime();
$logoPath = '../../assets/logo.png'; // Updated logo path

// --- SEND BOOKING EMAIL FUNCTION ---
function sendBookingEmail($email, $fullname, $facilityName, $from_date, $start_time, $end_time, $status, $note = null, $logoPath) {
    $statusColor = $status === 'Approved' ? '#16a34a' : '#dc2626';
    $noteHtml = ($status === 'Rejected' && $note) ? "<p><strong>Reason:</strong> {$note}</p>" : "";

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'feuroosevelt.efms@gmail.com'; 
        $mail->Password = 'hmma evqz itgx ofur'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('feuroosevelt.efms@gmail.com', 'EFMS System');
        $mail->addAddress($email, $fullname);
        $mail->isHTML(true);

        if (file_exists($logoPath)) {
            $mail->AddEmbeddedImage($logoPath, 'logo_cid');
        }

        $mail->Subject = "Facility Booking {$status}";
        $mail->Body = "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <div style='text-align:center; margin-bottom:20px;'>
                <img src='cid:logo_cid' style='max-height:80px;' />
            </div>
            <h2 style='color: {$statusColor};'>Booking {$status}</h2>
            <p>Dear {$fullname},</p>
            <p>Your booking for <strong>{$facilityName}</strong> on <strong>{$from_date}</strong> 
            from <strong>{$start_time}</strong> to <strong>{$end_time}</strong> has been <strong style='color: {$statusColor};'>{$status}</strong>.</p>
            {$noteHtml}
            <br>
            <p>Regards,<br>EFMS System</p>
        </body>
        </html>";

        $mail->send();
    } catch (Exception $e) {
        error_log("Email could not be sent: {$mail->ErrorInfo}");
    }
}

// --- AUTO REJECT EXPIRED STUDENT BOOKINGS (after 3 full days) ---
$tables = ['facility_bookings'];
foreach ($tables as $table) {
    $stmt = $conn->prepare("
        SELECT b.id, b.user_id, u.email, CONCAT(u.fname, ' ', u.lname) AS fullname,
               f.name AS facility_name, b.from_date, b.start_time, b.end_time
        FROM $table b
        JOIN users u ON b.user_id = u.id
        JOIN facilities f ON b.facility_id = f.id
        WHERE b.status='Pending' AND u.role='student' AND b.created_at <= (NOW() - INTERVAL 3 DAY)
    ");
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        // Update status
        $update = $conn->prepare("UPDATE $table SET status='Rejected', note='Expired after 3 days' WHERE id=?");
        $update->bind_param("i", $row['id']);
        $update->execute();
        $update->close();

        // Log action
        $log = $conn->prepare("
            INSERT INTO user_logs (user_id, username, role, action, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $actionText = "Auto-rejected facility booking ID " . $row['id'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $log->bind_param("isssss", $row['user_id'], $row['fullname'], 'student', $actionText, $ip, $ua);
        $log->execute();
        $log->close();

        // Send email
        sendBookingEmail(
            $row['email'], 
            $row['fullname'], 
            $row['facility_name'], 
            $row['from_date'], 
            $row['start_time'], 
            $row['end_time'], 
            'Rejected', 
            'Expired after 3 days', 
            $logoPath
        );
    }
    $stmt->close();
}

// --- MANUAL APPROVE/REJECT/DELETE ---
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';

if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action']; // approve, reject, delete
    $note = isset($_GET['note']) ? trim($_GET['note']) : null;

    // Fetch booking info
    $stmt = $conn->prepare("
        SELECT b.created_at, u.id AS user_id, u.email, CONCAT(u.fname, ' ', u.lname) AS fullname, 
               u.role, b.faculty_approved, f.name AS facility_name, b.from_date, b.start_time, b.end_time
        FROM facility_bookings b
        JOIN users u ON b.user_id = u.id
        JOIN facilities f ON b.facility_id = f.id
        WHERE b.id = ? LIMIT 1
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($booking) {
        $createdAt = new DateTime($booking['created_at']);
        $diffDays = (int)$createdAt->diff(new DateTime())->days;
        $canApprove = false;

        if ($booking['role'] === 'faculty') $canApprove = true;
        elseif ($booking['role'] === 'student' && $booking['faculty_approved'] === 'Yes' && $diffDays < 3) $canApprove = true;

        if ($action === 'approve' && !$canApprove) {
            $_SESSION['alert'] = ['type'=>'error','message'=>'Cannot approve: Faculty approval required or request is too old.'];
        } elseif ($action === 'reject' && !$note) {
            $_SESSION['alert'] = ['type'=>'error','message'=>'Rejection reason required!'];
        } elseif ($action === 'delete') {
            // Delete booking
            $del = $conn->prepare("DELETE FROM facility_bookings WHERE id=?");
            $del->bind_param("i", $id);
            $del->execute();
            $del->close();

            // Log deletion
            $log = $conn->prepare("
                INSERT INTO user_logs (user_id, username, role, action, ip_address, user_agent, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $logAction = "Deleted facility booking ID $id";
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $log->bind_param("isssss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $logAction, $ip, $ua);
            $log->execute();
            $log->close();

            $_SESSION['alert'] = ['type'=>'success','message'=>'Booking deleted successfully!'];
        } else {
            // Approve or reject logic
            $status = $action === 'approve' ? 'Approved' : 'Rejected';
            $update = $conn->prepare(
                $action === 'approve'
                ? "UPDATE facility_bookings SET status=?, approved_at=NOW() WHERE id=?"
                : "UPDATE facility_bookings SET status=?, note=? WHERE id=?"
            );
            if ($action === 'approve') $update->bind_param("si", $status, $id);
            else $update->bind_param("ssi", $status, $note, $id);
            $update->execute();
            $update->close();

            // Log action
            $log = $conn->prepare("
                INSERT INTO user_logs (user_id, username, role, action, ip_address, user_agent, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $logAction = ($status === 'Approved')
                ? "Approved facility booking ID $id"
                : "Rejected facility booking ID $id" . ($note ? " (Reason: $note)" : "");
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $log->bind_param("isssss", $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $logAction, $ip, $ua);
            $log->execute();
            $log->close();

            // Send email
            sendBookingEmail(
                $booking['email'], 
                $booking['fullname'], 
                $booking['facility_name'], 
                $booking['from_date'], 
                $booking['start_time'], 
                $booking['end_time'], 
                $status, 
                $note, 
                $logoPath
            );

            $_SESSION['alert'] = [
                'type' => $action==='approve' ? 'success' : 'error',
                'message' => $action==='approve' ? 'Booking approved successfully!' : 'Booking rejected!'
            ];
        }
    }

    // Keep the user on the current tab after action
    header("Location: facility_bookings.php?tab=" . $activeTab);
    exit();
}

// --- FETCH BOOKINGS BY STATUS ---
$statuses = ['Pending', 'Approved', 'Rejected', 'History'];
$bookingsByStatus = [];

foreach ($statuses as $status) {
    $cond = $status === 'History' ? '1=1' : "b.status = '" . $conn->real_escape_string($status) . "'";
    $sql = "
        SELECT b.id, 
               CONCAT(u.fname,' ',IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''),u.lname) AS requester,
               u.role, b.created_at, b.from_date, 'Facility' AS type, f.name AS item, 
               b.booked_date AS date, b.status, b.purpose, b.faculty_approved,
               b.approved_at, b.returned_at, b.start_time, b.end_time,
               b.faculty_id,
               CONCAT(fac.fname, ' ', fac.lname) AS faculty_name
        FROM facility_bookings b
        JOIN users u ON b.user_id = u.id
        JOIN facilities f ON b.facility_id = f.id
        LEFT JOIN users fac ON b.faculty_id = fac.id
        WHERE $cond
        ORDER BY date DESC
    ";
    $result = $conn->query($sql);
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $now = new DateTime('now');
    $rows = array_values(array_filter($rows, function($r) use ($now, $status){
        $from = !empty($r['from_date']) ? $r['from_date'] : null;
        if (!$from) return true;
        $end = DateTime::createFromFormat('Y-m-d H:i:s', $from.' 23:59:59');
        if (!$end) { $end = DateTime::createFromFormat('Y-m-d', $from); if ($end) { $end->setTime(23,59,59);} }
        if (!$end) return true;
        if ($status === 'History') return $end < $now;
        return $end >= $now;
    }));
    $bookingsByStatus[$status] = $rows;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>EFMS | Facility Bookings</title>
<link rel="icon" type="image/png" href="../../assets/images/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>body{font-family:'Poppins',sans-serif;}</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include '../sidebar.php'; ?>

<main class="flex-1 p-6">
  <!-- Header Bar -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">Facility Bookings</h1>
        <p class="text-gray-600 text-sm mt-1">Manage facility reservations and approvals</p>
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
    <?php foreach ($statuses as $i => $status): ?>
      <button
        onclick="showTab('<?php echo strtolower($status); ?>')"
        class="px-4 py-2 rounded-lg text-sm font-semibold transition <?php echo $i === 0 ? 'bg-green-700 text-white' : 'bg-gray-200 text-gray-700'; ?>"
        id="tab-<?php echo strtolower($status); ?>">
        <?php echo $status; ?>
      </button>
    <?php endforeach; ?>
  </div>

  <!-- Tab contents -->
  <?php foreach ($statuses as $i => $status): ?>
    <div id="content-<?php echo strtolower($status); ?>" class="<?php echo $i === 0 ? '' : 'hidden'; ?>">
      <div class="overflow-x-auto overflow-y-auto bg-white rounded-lg shadow max-h-[600px]">
        <table class="w-full border-collapse">
          <thead class="bg-green-700 text-white sticky top-0">
            <tr>
              <th class="p-3 text-left">#</th>
              <th class="p-3 text-left">Requester</th>
              <th class="p-3 text-left">Role</th>
              <th class="p-3 text-left">Type</th>
              <th class="p-3 text-left">Item</th>
              <th class="p-3 text-left">Request Date</th>
              <th class="p-3 text-left">Scheduled Date</th>
              <th class="p-3 text-left">Faculty Approval</th>
              <th class="p-3 text-left">Approval Time</th>
              <th class="p-3 text-left">Time Slot</th>
              <th class="p-3 text-left">Status</th>
              <th class="p-3 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $counter = 1;
            foreach ($bookingsByStatus[$status] as $row):
              // Badge colors
              $statusClass = 'bg-gray-200 text-gray-700';
              if ($row['status'] === 'Pending')  $statusClass = 'bg-yellow-100 text-yellow-700';
              if ($row['status'] === 'Approved') $statusClass = 'bg-green-100 text-green-700';
              if ($row['status'] === 'Rejected') $statusClass = 'bg-red-100 text-red-700';

              $createdAt = new DateTime($row['created_at']);
              $diffDays = (int)$createdAt->diff($today)->days;
              $isExpiredStudent = ($row['role'] === 'student' && $diffDays > 3);
              $isPending = ($row['status'] === 'Pending');

              if ($isPending) {
                  if ($row['role'] === 'faculty') {
                      $priorityText = 'Priority - Can Approve Anytime';
                  } elseif (!$isExpiredStudent) {
                      $remaining = 3 - $diffDays;
                      $priorityText = "Within 3 Days - $remaining day(s) left to approve";
                  } else {
                      $priorityText = 'Expired - Auto Rejected';
                  }
              } else {
                  $priorityText = $isExpiredStudent ? 'Expired - Auto Rejected' : 'Already ' . $row['status'];
              }
            ?>
            <tr class="border-b hover:bg-gray-50">
              <td class="p-3"><?php echo $counter++; ?></td>
              <td class="p-3"><?php echo htmlspecialchars($row['requester']); ?></td>
              <td class="p-3"><?php echo htmlspecialchars(ucfirst($row['role'])); ?></td>
              <td class="p-3"><?php echo htmlspecialchars($row['type']); ?></td>
              <td class="p-3"><?php echo htmlspecialchars($row['item']); ?></td>
              <td class="p-3"><?php echo date("F j, Y", strtotime($row['created_at'])); ?></td>
              <td class="p-3"><?php echo date("F j, Y", strtotime($row['from_date'])); ?></td>
              <td class="p-3">
                <?php if ($row['faculty_id'] !== null): ?>
                  <?php if ($row['faculty_approved'] === 'Yes'): ?>
                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">✓ Faculty Approved</span>
                    <br><span class="text-xs text-gray-500">by <?= htmlspecialchars($row['faculty_name']) ?></span>
                  <?php else: ?>
                    <span class="px-2 py-1 bg-amber-100 text-amber-800 rounded-full text-xs">Pending Faculty Approval</span>
                    <br><span class="text-xs text-gray-500"><?= htmlspecialchars($row['faculty_name']) ?></span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="px-2 py-1 bg-gray-100 text-gray-600 rounded-full text-xs">Not Required</span>
                <?php endif; ?>
              </td>
              <td class="p-3"><?php echo !empty($row['approved_at']) ? date('M j, Y g:i A', strtotime($row['approved_at'])) : '—'; ?></td>
              <td class="p-3"><?php echo (!empty($row['start_time']) && !empty($row['end_time'])) ? date('g:i A', strtotime($row['start_time'])) . ' - ' . date('g:i A', strtotime($row['end_time'])) : '—'; ?></td>
              <td class="p-3"><span class="px-2 py-1 rounded <?php echo $statusClass; ?>"><?php echo $row['status']; ?></span></td>
              <td class="p-3 text-center flex flex-col items-center gap-1">
                <small class="text-gray-500 text-xs pointer-events-none"><?php echo $priorityText; ?></small>
                <div class="flex gap-2 mt-1 relative z-10">
                  <?php if ($isPending): ?>
                    <?php   
                    // Check if faculty approval is required and given
                    $canApprove = true;
                    $approveTitle = "Approve";
                    $approveClass = "p-2 rounded text-white bg-green-500 hover:bg-green-600 approve-btn";
                    
                    if ($row['faculty_id'] !== null && $row['faculty_approved'] !== 'Yes') {
                        $canApprove = false;
                        $approveTitle = "Faculty approval required first";
                        $approveClass = "p-2 rounded text-white bg-gray-300 cursor-not-allowed";
                    }
                    ?>
                    <button type="button" aria-label="Approve booking #<?= $row['id'] ?>" class="<?= $approveClass ?>" 
                            data-id="<?= $row['id'] ?>" 
                            title="<?= $approveTitle ?>"
                            <?= !$canApprove ? 'disabled' : '' ?>>
                      <i data-lucide="check" class="w-4 h-4"></i>
                    </button>
                    <button type="button" aria-label="Reject booking #<?= $row['id'] ?>" class="p-2 rounded text-white bg-red-500 hover:bg-red-600 reject-btn" 
                            data-id="<?= $row['id'] ?>" title="Reject">
                      <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                  <?php else: ?>
                    <!-- If not eligible to approve/reject, keep buttons disabled-looking but still allow delete -->
                    <button type="button" class="p-2 rounded text-white bg-gray-300 cursor-not-allowed" title="Approve Disabled" disabled aria-disabled="true" aria-label="Approve Disabled">
                      <i data-lucide="check" class="w-4 h-4"></i>
                    </button>
                    <button type="button" class="p-2 rounded text-white bg-gray-300 cursor-not-allowed" title="Reject Disabled" disabled aria-disabled="true" aria-label="Reject Disabled">
                      <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                  <?php endif; ?>

                  <!-- Delete always available, passes tab -->
                  <a href="javascript:deleteBooking(<?php echo $row['id']; ?>,'<?php echo strtolower($status); ?>')"
                     class="p-2 rounded text-white bg-gray-600 hover:bg-gray-700" title="Delete" aria-label="Delete booking #<?php echo $row['id']; ?>" role="button">
                    <i data-lucide="trash" class="w-4 h-4"></i>
                  </a>

                  <!-- View -->
                  <a href="view-booking.php?id=<?php echo $row['id']; ?>&type=Facility"
                     class="p-2 rounded text-white bg-blue-500 hover:bg-blue-600" title="View" aria-label="View booking #<?php echo $row['id']; ?>" role="button">
                    <i data-lucide="eye" class="w-4 h-4"></i>
                  </a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endforeach; ?>

  <!-- Note: If you want pagination per-tab, we can add it here. -->

</main>

<script>
lucide.createIcons();

// showTab: hides all and shows selected
function showTab(tabName) {
  ['pending','approved','rejected','history'].forEach(t=>{
    const content = document.getElementById('content-'+t);
    const tabBtn = document.getElementById('tab-'+t);
    if(content) content.classList.add('hidden');
    if(tabBtn) {
      tabBtn.classList.remove('bg-green-700','text-white');
      tabBtn.classList.add('bg-gray-200','text-gray-700');
    }
  });
  const selectedContent = document.getElementById('content-'+tabName);
  const selectedTabBtn = document.getElementById('tab-'+tabName);
  if(selectedContent) selectedContent.classList.remove('hidden');
  if(selectedTabBtn) {
    selectedTabBtn.classList.remove('bg-gray-200','text-gray-700');
    selectedTabBtn.classList.add('bg-green-700','text-white');
  }
}

// Approve booking
document.querySelectorAll('.approve-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        // Check if button is disabled
        if (this.disabled) {
            Swal.fire({
                title: 'Cannot Approve',
                text: 'Faculty approval is required first before admin can approve this booking.',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return;
        }
        
        const bookingId = this.getAttribute('data-id');
        Swal.fire({
            title: 'Approve Booking?',
            text: 'Are you sure you want to approve this booking?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, approve it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `../functions/approve_facility_booking.php?id=${bookingId}`;
            }
        });
    });
});

// Reject booking
document.querySelectorAll('.reject-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const bookingId = this.getAttribute('data-id');
        Swal.fire({
            title: 'Reject Booking?',
            text: 'Are you sure you want to reject this booking?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, reject it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `../functions/reject_facility_booking.php?id=${bookingId}`;
            }
        });
    });
});

// Delete booking with tab persistence
function deleteBooking(id, tab){
  Swal.fire({
    title: 'Delete Booking?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Delete',
    confirmButtonColor: '#dc2626',
    cancelButtonText: 'Cancel',
    cancelButtonColor: '#6b7280',
    reverseButtons: true
  }).then((result)=>{
    if(result.isConfirmed){
      // redirect with tab param so server redirects back to same tab
      window.location.href = '?action=delete&id=' + id + '&tab=' + tab;
    }
  });
}

// Auto-open tab based on URL parameter (or fallback to 'pending')
(function openActiveTab(){
  const params = new URLSearchParams(window.location.search);
  const tab = params.get('tab') || '<?php echo htmlspecialchars($activeTab, ENT_QUOTES); ?>' || 'pending';
  showTab(tab);
})();
</script>

</body>
</html>
