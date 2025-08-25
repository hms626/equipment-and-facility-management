<?php
session_start();
require '../db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

$today = new DateTime();

// --- AUTO REJECT EXPIRED STUDENT BOOKINGS (after 3 full days) ---
$tables = ['equipment_bookings', 'facility_bookings'];
foreach ($tables as $table) {
    $expiredStmt = $conn->prepare("
        SELECT b.id 
        FROM $table b
        JOIN users u ON b.user_id = u.id
        WHERE b.status='Pending' 
          AND u.role='student' 
          AND b.created_at <= (NOW() - INTERVAL 3 DAY)
    ");
    $expiredStmt->execute();
    $expiredResult = $expiredStmt->get_result();
    while ($row = $expiredResult->fetch_assoc()) {
        $updateStmt = $conn->prepare("
            UPDATE $table 
            SET status='Rejected', note='Expired after 3 days' 
            WHERE id=?
        ");
        $updateStmt->bind_param("i", $row['id']);
        $updateStmt->execute();
        $updateStmt->close();
    }
    $expiredStmt->close();
}

// --- HANDLE MANUAL APPROVE/REJECT ---
if (isset($_GET['action'], $_GET['id'], $_GET['type'])) {
    $id     = intval($_GET['id']);
    $type   = $_GET['type'];       // Equipment or Facility
    $action = $_GET['action'];     // approve or reject
    $note   = isset($_GET['note']) ? trim($_GET['note']) : null;

    $table = $type === 'Equipment' ? 'equipment_bookings' : 'facility_bookings';

    $stmt = $conn->prepare("
        SELECT b.created_at, u.role
        FROM $table b
        JOIN users u ON b.user_id = u.id
        WHERE b.id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($booking) {
        $createdAt = new DateTime($booking['created_at']);
        $diffDays  = (int)$createdAt->diff($today)->days;

        $canApprove = false;
        if ($booking['role'] === 'faculty') {
            $canApprove = true;
        } elseif ($booking['role'] === 'student') {
            if ($diffDays < 3) $canApprove = true;
        }

        if ($action === 'approve' && !$canApprove) {
            $_SESSION['alert'] = [
                'type' => 'error',
                'message' => 'Cannot approve: this request is too old.'
            ];
        } else {
            if ($action === 'approve') {
                $status = 'Approved';
                if ($type === 'Equipment') {
                    $updateStmt = $conn->prepare("UPDATE $table SET status=?, faculty_approved='Yes' WHERE id=?");
                    $updateStmt->bind_param("si", $status, $id);
                } else {
                    $updateStmt = $conn->prepare("UPDATE $table SET status=? WHERE id=?");
                    $updateStmt->bind_param("si", $status, $id);
                }
            } else {
                $status = 'Rejected';
                if (!$note) {
                    $_SESSION['alert'] = [
                        'type' => 'error',
                        'message' => 'Rejection reason required!'
                    ];
                    header("Location: bookings.php");
                    exit();
                }
                if ($type === 'Equipment') {
                    $updateStmt = $conn->prepare("UPDATE $table SET status=?, faculty_approved='No', note=? WHERE id=?");
                    $updateStmt->bind_param("ssi", $status, $note, $id);
                } else {
                    $updateStmt = $conn->prepare("UPDATE $table SET status=?, note=? WHERE id=?");
                    $updateStmt->bind_param("ssi", $status, $note, $id);
                }
            }

            $updateStmt->execute();
            $updateStmt->close();

            $_SESSION['alert'] = [
                'type' => $action === 'approve' ? 'success' : 'error',
                'message' => $action === 'approve' ? 'Booking approved successfully!' : 'Booking rejected!'
            ];
        }
    }

    header("Location: booking.php");
    exit();
}

// --- FETCH BOOKINGS BY STATUS ---
$statuses = ['Pending', 'Approved', 'Rejected'];
$bookingsByStatus = [];

foreach ($statuses as $status) {
    $sql = "
        SELECT b.id, 
               CONCAT(
                    u.fname, ' ',
                    IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''),
                    u.lname
               ) AS requester,
               u.role, b.created_at, b.from_date, 'Equipment' AS type, e.name AS item, 
               b.booking_date AS date, b.status, b.purpose, b.faculty_approved
        FROM equipment_bookings b
        JOIN users u ON b.user_id = u.id
        JOIN equipment e ON b.equipment_id = e.id
        WHERE b.status = '$status'

        UNION ALL

        SELECT b.id, 
               CONCAT(
                    u.fname, ' ',
                    IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''),
                    u.lname
               ) AS requester,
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
$limit  = 5;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$countSql = "
SELECT COUNT(*) AS total FROM (
    SELECT id FROM equipment_bookings
    UNION ALL
    SELECT id FROM facility_bookings
) AS all_bookings
";
$countResult = $conn->query($countSql);
$totalRows   = $countResult->fetch_assoc()['total'];
$totalPages  = ceil($totalRows / $limit);

// Main paginated list
$sql = "
SELECT b.id, 
       CONCAT(
            u.fname, ' ',
            IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''),
            u.lname
       ) AS requester,
       u.role, b.created_at, b.from_date, 'Equipment' AS type, e.name AS item, b.booking_date AS date, b.status, b.purpose, b.faculty_approved
FROM equipment_bookings b
JOIN users u ON b.user_id = u.id
JOIN equipment e ON b.equipment_id = e.id

UNION ALL

SELECT b.id, 
       CONCAT(
            u.fname, ' ',
            IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''),
            u.lname
       ) AS requester,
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
<title>EFMS | Admin Bookings</title>
<link rel="icon" type="image/png" href="../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>body{font-family:'Poppins',sans-serif;}</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 p-6">
  <h1 class="text-2xl font-bold text-green-700 mb-4">Bookings</h1>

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
            <th class="p-3 text-left">Item/Facility</th>
            <th class="p-3 text-left">Purpose</th> 
            <th class="p-3 text-left">Date Booked</th>
            <th class="p-3 text-left">Booked Date</th>
            <th class="p-3 text-left">Approved by Faculty</th>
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

            // Priority text
            if ($isPending) {
                if ($row['role'] === 'faculty') {
                    $priorityText = 'Priority - Can Approve Anytime';
                } elseif (!$isExpiredStudent) {
                    $priorityText = 'Within 3 Days - Can Approve';
                } else {
                    $priorityText = 'Expired - Auto Rejected';
                }
            } else {
                $priorityText = $isExpiredStudent ? 'Expired - Auto Rejected' : ('Already ' . $row['status']);
            }
          ?>
            <tr class="border-b hover:bg-gray-50">
              <td class="p-3"><?= $counter ?></td>
              <td class="p-3"><?= htmlspecialchars($row['requester']) ?></td>
              <td class="p-3"><?= htmlspecialchars(ucfirst($row['role'])) ?></td>
              <td class="p-3"><?= htmlspecialchars($row['type']) ?></td>
              <td class="p-3"><?= htmlspecialchars($row['item']) ?></td>
              <td class="p-3"><?= htmlspecialchars($row['purpose']) ?></td> <!-- ✅ Display Purpose -->
              <td class="p-3"><?= date("F j", strtotime($row['created_at'])) ?></td>
              <td class="p-3"><?= date("F j", strtotime($row['from_date'])) ?></td>
              <td class="p-3"><?= htmlspecialchars($row['faculty_approved']) ?></td>
              <td class="p-3">
                <span class="px-2 py-1 text-xs font-medium rounded-full <?= $statusClass ?>"><?= $row['status'] ?></span>
              </td>
              <td class="p-3 flex flex-col justify-center gap-1 items-center">
                <small class="text-gray-500 text-xs"><?= $priorityText ?></small>
                <div class="flex gap-2 mt-1">
                  <?php if ($isPending): ?>
                    <?php if ($row['role'] === 'faculty' || !$isExpiredStudent): ?>
                      <!-- Approve -->
                      <a href="?action=approve&id=<?= $row['id'] ?>&type=<?= $row['type'] ?>"
                        onclick="approveToast(this); return false;"
                        class="p-2 rounded text-white bg-green-500 hover:bg-green-600"
                        title="Approve">
                        <i data-lucide="check" class="w-4 h-4"></i>
                      </a>
                    <?php endif; ?>
                    <!-- Reject -->
                    <a href="?action=reject&id=<?= $row['id'] ?>&type=<?= $row['type'] ?>&note=PLACEHOLDER"
                      onclick="rejectToast(this); return false;"
                      class="p-2 rounded text-white bg-red-500 hover:bg-red-600"
                      title="Reject">
                      <i data-lucide="x" class="w-4 h-4"></i>
                    </a>
                  <?php else: ?>
                    <!-- Disabled Approve/Reject -->
                    <a href="#" class="p-2 rounded text-white bg-gray-400 cursor-not-allowed" title="Approve Disabled">
                      <i data-lucide="check" class="w-4 h-4"></i>
                    </a>
                    <a href="#" class="p-2 rounded text-white bg-gray-400 cursor-not-allowed" title="Reject Disabled">
                      <i data-lucide="x" class="w-4 h-4"></i>
                    </a>
                  <?php endif; ?>

                  <!-- View -->
                  <a href="functions/view-booking.php?id=<?= $row['id'] ?>&type=<?= $row['type'] ?>"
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


  <!-- Pagination (global) -->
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

    function showTab(tab) {
      const statuses = ['pending', 'approved', 'rejected'];
      statuses.forEach(s => {
        document.getElementById('content-'+s).classList.add('hidden');
        document.getElementById('tab-'+s).classList.remove('bg-green-700','text-white');
        document.getElementById('tab-'+s).classList.add('bg-gray-200','text-gray-700');
      });
      document.getElementById('content-'+tab).classList.remove('hidden');
      document.getElementById('tab-'+tab).classList.add('bg-green-700','text-white');
      document.getElementById('tab-'+tab).classList.remove('bg-gray-200','text-gray-700');
    }

// Approve Toast
function approveToast(el) {
  Swal.fire({
      title: 'Are you sure?',
      text: "You want to approve this booking?",
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#16a34a',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Yes, approve it!'
  }).then((result) => {
      if(result.isConfirmed){
          window.location.href = el.href;
      }
  });
}

// Reject Toast with Note
function rejectToast(el) {
  Swal.fire({
      title: 'Reject Booking',
      input: 'textarea',
      inputLabel: 'Reason for rejection',
      inputPlaceholder: 'Type your reason here...',
      showCancelButton: true,
      confirmButtonText: 'Reject',
      confirmButtonColor: '#dc2626',
      cancelButtonColor: '#6b7280',
      inputValidator: (value) => {
          if (!value) return 'You must enter a reason!';
      }
  }).then((result) => {
      if(result.isConfirmed){
          let href = el.href.replace("PLACEHOLDER", encodeURIComponent(result.value));
          window.location.href = href;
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
