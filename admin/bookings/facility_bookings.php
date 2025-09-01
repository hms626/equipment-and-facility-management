<?php
session_start();
require '../../db_connect.php';
require '../../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

$today = new DateTime();
$logoPath = 'logo.png'; // Ensure this file exists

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
        // Update status to Rejected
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

// --- MANUAL APPROVE/REJECT ---
if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action']; // approve or reject
    $note = isset($_GET['note']) ? trim($_GET['note']) : null;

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
        $diffDays = (int)$createdAt->diff($today)->days;
        $canApprove = false;

        if ($booking['role'] === 'faculty') {
            $canApprove = true;
        } elseif ($booking['role'] === 'student' && $booking['faculty_approved'] === 'Yes' && $diffDays < 3) {
            $canApprove = true;
        }

        if ($action === 'approve' && !$canApprove) {
            $_SESSION['alert'] = ['type'=>'error', 'message'=>'Cannot approve: Faculty approval required or request is too old.'];
        } else {
            $status = $action === 'approve' ? 'Approved' : 'Rejected';

            if ($action === 'reject' && !$note) {
                $_SESSION['alert'] = ['type'=>'error', 'message'=>'Rejection reason required!'];
                header("Location: facility_bookings.php");
                exit();
            }

            // Update booking
            $update = $conn->prepare(
                $action === 'approve'
                ? "UPDATE facility_bookings SET status=? WHERE id=?"
                : "UPDATE facility_bookings SET status=?, note=? WHERE id=?"
            );
            if ($action === 'approve') $update->bind_param("si", $status, $id);
            else $update->bind_param("ssi", $status, $note, $id);
            $update->execute();
            $update->close();

            // Log manual action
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

    header("Location: facility_bookings.php");
    exit();
}

/**
 * Send booking email with facility name and date/time
 */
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

        $mail->setFrom('feuroosevelt.efms@gmail.com','EFMS System');
        $mail->addAddress($email, $fullname);
        $mail->isHTML(true);

        $mail->AddEmbeddedImage($logoPath, 'logo_cid');

        $mail->Subject = "Facility Booking {$status}";
        $mail->Body = "
        <html>
        <head>
            <style>
                body { font-family: 'Poppins', sans-serif; color: #333; margin: 0; padding: 0; background-color: #f4f4f4; }
                .wrapper { width: 100%; padding: 20px; }
                .container { max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 0 10px rgba(0,0,0,0.05); }
                .header { background-color: #16a34a; padding: 20px; text-align: center; color: #ffffff; }
                .header img { width: 120px; height: auto; margin-bottom: 10px; }
                .header h1 { margin: 0; font-size: 24px; }
                .content { padding: 25px; font-size: 16px; line-height: 1.5; color: #333333; }
                .content p { margin-bottom: 15px; }
                .highlight { font-weight: 600; color: {$statusColor}; }
                .booking-details { margin: 20px 0; border-collapse: collapse; width: 100%; }
                .booking-details td { padding: 10px; border: 1px solid #e5e7eb; }
                .booking-details tr:nth-child(odd) { background-color: #f9fafb; }
                .footer { background-color: #f4f4f4; padding: 15px; text-align: center; font-size: 13px; color: #6b7280; }
            </style>
        </head>
        <body>
            <div class='wrapper'>
                <div class='container'>
                    <div class='header'>
                        <img src='cid:logo_cid' alt='EFMS Logo'>
                        <h1>Facility Booking Update</h1>
                    </div>
                    <div class='content'>
                        <p>Dear <strong>{$fullname}</strong>,</p>
                        <p>Your booking request for <strong>{$facilityName}</strong> has been <span class='highlight'>{$status}</span>.</p>
                        {$noteHtml}
                        <table class='booking-details'>
                            <tr><td><strong>Status</strong></td><td>{$status}</td></tr>
                            <tr><td><strong>Facility</strong></td><td>{$facilityName}</td></tr>
                            <tr><td><strong>Date</strong></td><td>{$from_date}</td></tr>
                        </table>
                        <p>Thank you for using EFMS. This is an automated email, please do not reply.</p>
                    </div>
                    <div class='footer'>&copy; ".date('Y')." EFMS System. All rights reserved.</div>
                </div>
            </div>
        </body>
        </html>
        ";
        $mail->send();
    } catch (Exception $e) {
        error_log("Email could not be sent: {$mail->ErrorInfo}");
    }
}

// --- FETCH BOOKINGS BY STATUS ---
$statuses = ['Pending', 'Approved', 'Rejected'];
$bookingsByStatus = [];

foreach ($statuses as $status) {
    $sql = "
        SELECT b.id, 
               CONCAT(u.fname,' ',IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''),u.lname) AS requester,
               u.role, b.created_at, b.from_date, 'Facility' AS type, f.name AS item, 
               b.booked_date AS date, b.status, b.purpose, b.faculty_approved
        FROM facility_bookings b
        JOIN users u ON b.user_id = u.id
        JOIN facilities f ON b.facility_id = f.id
        WHERE b.status = '$status'
        ORDER BY date DESC
    ";
    $result = $conn->query($sql);
    $bookingsByStatus[$status] = $result->fetch_all(MYSQLI_ASSOC);
}

// --- PAGINATION ---
$limit  = 10;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$countSql = "SELECT COUNT(*) AS total FROM facility_bookings";
$countResult = $conn->query($countSql);
$totalRows   = $countResult->fetch_assoc()['total'];
$totalPages  = ceil($totalRows / $limit);

// Main paginated list
$sql = "
SELECT b.id, 
       CONCAT(u.fname,' ',IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''),u.lname) AS requester,
       u.role, b.created_at, b.from_date, 'Facility' AS type, f.name AS item, b.booked_date AS date, b.status, b.purpose, b.faculty_approved
FROM facility_bookings b
JOIN users u ON b.user_id = u.id
JOIN facilities f ON b.facility_id = f.id
ORDER BY date DESC
LIMIT $limit OFFSET $offset
";

$result = $conn->query($sql);
if (!$result) die("Query failed: " . $conn->error);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | Facility Bookings</title>
<link rel="icon" type="image/png" href="logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>body{font-family:'Poppins',sans-serif;}</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 p-6">
  <div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-bold text-green-700">Facility Bookings</h1>
</div>

  <!-- Tabs -->
  <div class="flex space-x-3 mb-6">
    <?php foreach ($statuses as $i => $status): ?>
      <button onclick="showTab('<?php echo strtolower($status); ?>')" 
        class="px-4 py-2 rounded-lg text-sm font-semibold transition <?php echo $i === 0 ? 'bg-green-700 text-white' : 'bg-gray-200 text-gray-700'; ?>" 
        id="tab-<?php echo strtolower($status); ?>">
        <?php echo $status; ?>
      </button>
    <?php endforeach; ?>
  </div>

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
            <th class="p-3 text-left">Purpose</th> 
            <th class="p-3 text-left">Date Booked</th>
            <th class="p-3 text-left">Booked Date</th>
            <th class="p-3 text-left">Status</th>
            <th class="p-3 text-center">Actions</th>
          </tr>
        </thead>
<tbody>
<?php
$counter = 1;
$result->data_seek(0); // reset pointer
while($row = $result->fetch_assoc()):
    if ($row['status'] !== $status) continue; // filter by tabbed status

    // Badge colors
    $statusClass = 'bg-gray-200 text-gray-700';
    if($row['status'] == 'Pending')  $statusClass = 'bg-yellow-100 text-yellow-700';
    if($row['status'] == 'Approved') $statusClass = 'bg-green-100 text-green-700';
    if($row['status'] == 'Rejected') $statusClass = 'bg-red-100 text-red-700';

    // Expiry logic
    $createdAt = new DateTime($row['created_at']);
    $diffDays = (int)$createdAt->diff($today)->days;
    $isExpiredStudent = ($row['role'] === 'student' && $diffDays > 3);
    $isPending = ($row['status'] === 'Pending');

    // Priority text with remaining days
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
        $priorityText = $isExpiredStudent ? 'Expired - Auto Rejected' : ('Already ' . $row['status']);
    }

    // Student needs faculty approval
    $needsFacultyApproval = ($row['role'] === 'student' && $row['faculty_approved'] !== 'Yes');
?>
<tr class="border-b hover:bg-gray-50">
    <td class="p-3"><?= $counter ?></td>
    <td class="p-3"><?= htmlspecialchars($row['requester']) ?></td>
    <td class="p-3"><?= htmlspecialchars(ucfirst($row['role'])) ?></td>
    <td class="p-3"><?= htmlspecialchars($row['type']) ?></td>
    <td class="p-3"><?= htmlspecialchars($row['item']) ?></td>
    <td class="p-3"><?= htmlspecialchars($row['purpose']) ?></td>
    <td class="p-3"><?= date("F j", strtotime($row['created_at'])) ?></td>
    <td class="p-3"><?= date("F j", strtotime($row['from_date'])) ?></td>
    <td class="p-3">
        <span class="px-2 py-1 text-xs font-medium rounded-full <?= $statusClass ?>"><?= $row['status'] ?></span>
    </td>
    <td class="p-3 flex flex-col justify-center gap-1 items-center">
        <small class="text-gray-500 text-xs"><?= $priorityText ?></small>
        <div class="flex gap-2 mt-1">
            <?php if ($isPending): ?>
                <?php if ($needsFacultyApproval): ?>
                    <!-- Disabled approve/reject for students needing faculty approval -->
                    <a href="javascript:void(0);" onclick="facultyApprovalRequired()"
                       class="p-2 rounded text-white bg-gray-400"
                       title="Faculty approval required">
                        <i data-lucide="check" class="w-4 h-4"></i>
                    </a>
                    <a href="javascript:void(0);" onclick="facultyApprovalRequired()"
                       class="p-2 rounded text-white bg-gray-400"
                       title="Faculty approval required">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </a>
                <?php else: ?>
                    <!-- Normal approve/reject -->
                    <a href="?action=approve&id=<?= $row['id'] ?>&type=Equipment"
                       onclick="approveToast(this); return false;"
                       class="p-2 rounded text-white bg-green-500 hover:bg-green-600"
                       title="Approve">
                        <i data-lucide="check" class="w-4 h-4"></i>
                    </a>
                    <a href="?action=reject&id=<?= $row['id'] ?>&type=Equipment&note=PLACEHOLDER"
                       onclick="rejectToast(this); return false;"
                       class="p-2 rounded text-white bg-red-500 hover:bg-red-600"
                       title="Reject">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <!-- Disabled buttons for non-pending -->
                <a href="#" class="p-2 rounded text-white bg-gray-400 cursor-not-allowed" title="Approve Disabled">
                    <i data-lucide="check" class="w-4 h-4"></i>
                </a>
                <a href="#" class="p-2 rounded text-white bg-gray-400 cursor-not-allowed" title="Reject Disabled">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </a>
            <?php endif; ?>

            <!-- Always view -->
            <a href="view-booking.php?id=<?= $row['id'] ?>&type=Facility"
               class="p-2 bg-blue-500 text-white rounded hover:bg-blue-600"
               title="View">
                <i data-lucide="eye" class="w-4 h-4"></i>
            </a>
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
  </div>
<?php endforeach; ?>

  <!-- Pagination -->
  <div class="mt-4 flex justify-center items-center gap-4">
    <a href="?page=<?= max(1, $page-1) ?>" class="flex items-center px-3 py-1 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition">
      <i data-lucide="chevron-left" class="w-4 h-4 mr-1"></i> Prev
    </a>
    <span class="px-3 py-1 text-gray-700 font-medium">Page <?= $page ?> of <?= $totalPages ?></span>
    <a href="?page=<?= min($totalPages, $page+1) ?>" class="flex items-center px-3 py-1 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition">
      Next <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
    </a>
  </div>
</main>

<script>
lucide.createIcons();

function showTab(tab){
  ['pending','approved','rejected'].forEach(s=>{
    document.getElementById('content-'+s).classList.add('hidden');
    document.getElementById('tab-'+s).classList.remove('bg-green-700','text-white');
    document.getElementById('tab-'+s).classList.add('bg-gray-200','text-gray-700');
  });
  document.getElementById('content-'+tab).classList.remove('hidden');
  document.getElementById('tab-'+tab).classList.add('bg-green-700','text-white');
  document.getElementById('tab-'+tab).classList.remove('bg-gray-200','text-gray-700');
}

// Approve with loading
function approveToast(el){
  Swal.fire({
    title:'Are you sure?',
    text:"You want to approve this booking?",
    icon:'question',
    showCancelButton:true,
    confirmButtonColor:'#16a34a',
    cancelButtonColor:'#d33',
    confirmButtonText:'Yes, approve it!'
  }).then((result)=>{
    if(result.isConfirmed){
      Swal.fire({
        title: 'Processing...',
        html: 'Please wait while the booking is approved.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
      });
      setTimeout(()=>{ window.location = el.href; }, 500);
    }
  });
}

// Reject with reason and loading
function rejectToast(el){
  Swal.fire({
    title:'Reject Booking',
    input:'textarea',
    inputLabel:'Reason for rejection',
    inputPlaceholder:'Type your reason here...',
    showCancelButton:true,
    confirmButtonText:'Reject',
    confirmButtonColor:'#dc2626',
    cancelButtonColor:'#6b7280',
    inputValidator:(value)=>{
      if(!value) return 'You must enter a reason!';
    }
  }).then((result)=>{
    if(result.isConfirmed){
      Swal.fire({
        title: 'Processing...',
        html: 'Please wait while the booking is rejected.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
      });
      setTimeout(()=>{
        let href = el.href.replace("PLACEHOLDER", encodeURIComponent(result.value));
        window.location = href;
      }, 500);
    }
  });
}

function facultyApprovalRequired() {
  Swal.fire({
    icon: 'warning',
    title: 'Action Not Allowed',
    text: 'This booking of student not yet approved by assigned faculty',
    confirmButtonColor: '#f59e0b'
  });
}

// Session alert toast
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
