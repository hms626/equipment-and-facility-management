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

// --- DELETE BOOKING ---
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM equipment_bookings WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Booking deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete booking.";
    }
    $stmt->close();
    header("Location: equipment_bookings.php");
    exit();
}

// ...existing code for auto reject, approve/reject, sendBookingEmail, fetching bookings...

// --- FETCH BOOKINGS ---
$statuses = ['Pending','Approved','Rejected'];
$limit = 10;
$page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;
$offset = ($page-1)*$limit;

$countResult = $conn->query("SELECT COUNT(*) AS total FROM equipment_bookings");
$totalRows = $countResult->fetch_assoc()['total'] ?? 0;
$totalPages = ceil($totalRows/$limit);

$sql = "
SELECT b.id, CONCAT(u.fname,' ',IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester,
       u.role, b.created_at, b.from_date, 'Equipment' AS type, e.name AS item, b.booking_date AS date, b.status, b.purpose, b.faculty_approved
FROM equipment_bookings b
JOIN users u ON b.user_id = u.id
JOIN equipment e ON b.equipment_id = e.id
ORDER BY date DESC
LIMIT $limit OFFSET $offset
";
$result = $conn->query($sql);
if(!$result) die("Query failed: ".$conn->error);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | Equipment Bookings</title>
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
    <h1 class="text-2xl font-bold text-green-700">Equipment Bookings</h1>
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

  <!-- Tabs -->
  <div class="flex space-x-3 mb-6">
    <?php foreach ($statuses as $i=>$status): ?>
      <button onclick="showTab('<?php echo strtolower($status); ?>')" id="tab-<?php echo strtolower($status); ?>"
        class="px-4 py-2 rounded-lg text-sm font-semibold transition <?php echo $i===0?'bg-green-700 text-white':'bg-gray-200 text-gray-700'; ?>">
        <?php echo $status; ?>
      </button>
    <?php endforeach; ?>
  </div>

  <?php foreach ($statuses as $i=>$status): ?>
  <div id="content-<?php echo strtolower($status); ?>" class="<?php echo $i===0?'':'hidden'; ?>">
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
$result->data_seek(0);
while ($row = $result->fetch_assoc()):
    if ($row['status'] !== $status) continue;

    // Status classes
    $statusClass = 'bg-gray-200 text-gray-700';
    if ($row['status'] === 'Pending') $statusClass = 'bg-yellow-100 text-yellow-700';
    if ($row['status'] === 'Approved') $statusClass = 'bg-green-100 text-green-700';
    if ($row['status'] === 'Rejected') $statusClass = 'bg-red-100 text-red-700';

    $createdAt = new DateTime($row['created_at']);
    $diffDays = (int)$createdAt->diff($today)->days;
    $isExpiredStudent = ($row['role'] === 'student' && $diffDays > 3);
    $isPending = ($row['status'] === 'Pending');

    // Priority text
    if ($isPending) {
        $priorityText = ($row['role'] === 'faculty') 
            ? 'Priority - Can Approve Anytime' 
            : (!$isExpiredStudent ? 'Within 3 Days - Can Approve' : 'Expired - Auto Rejected');
    } else {
        $priorityText = $isExpiredStudent ? 'Expired - Auto Rejected' : 'Already ' . $row['status'];
    }

    // Check if student needs faculty approval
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
    <td class="p-3"><span class="px-2 py-1 text-xs font-medium rounded-full <?= $statusClass ?>"><?= $row['status'] ?></span></td>
    <td class="p-3 flex flex-col justify-center gap-1 items-center">
        <small class="text-gray-500 text-xs"><?= $priorityText ?></small>
        <div class="flex gap-2 mt-1">
            <!-- Approve/Reject/View Buttons (existing) -->
            <?php if ($isPending): ?>
                <?php if ($needsFacultyApproval): ?>
                    <a href="javascript:void(0);" onclick="facultyApprovalRequired()" class="p-2 rounded text-white bg-gray-400" title="Faculty approval required">
                        <i data-lucide="check" class="w-4 h-4"></i>
                    </a>
                    <a href="javascript:void(0);" onclick="facultyApprovalRequired()" class="p-2 rounded text-white bg-gray-400" title="Faculty approval required">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </a>
                <?php else: ?>
                    <a href="?action=approve&id=<?= $row['id'] ?>&type=Equipment" onclick="approveToast(this); return false;" class="p-2 rounded text-white bg-green-500 hover:bg-green-600" title="Approve">
                        <i data-lucide="check" class="w-4 h-4"></i>
                    </a>
                    <a href="?action=reject&id=<?= $row['id'] ?>&type=Equipment&note=PLACEHOLDER" onclick="rejectToast(this); return false;" class="p-2 rounded text-white bg-red-500 hover:bg-red-600" title="Reject">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="#" class="p-2 rounded text-white bg-gray-400 cursor-not-allowed" title="Approve Disabled">
                    <i data-lucide="check" class="w-4 h-4"></i>
                </a>
                <a href="#" class="p-2 rounded text-white bg-gray-400 cursor-not-allowed" title="Reject Disabled">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </a>
            <?php endif; ?>

            <!-- View Button -->
            <a href="view-booking.php?id=<?= $row['id'] ?>&type=Equipment" class="p-2 bg-blue-500 text-white rounded hover:bg-blue-600" title="View">
                <i data-lucide="eye" class="w-4 h-4"></i>
            </a>
            <!-- Delete Button -->
            <button onclick="confirmDelete(<?= $row['id'] ?>)" class="p-2 bg-red-500 text-white rounded hover:bg-red-600" title="Delete">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
        </div>
    </td>
</tr>
<?php $counter++; endwhile; ?>
</tbody>

      </table>
    </div>
  </div>
  <?php endforeach; ?>

  <!-- Pagination -->
  <div class="mt-4 flex justify-center items-center gap-4">
    <a href="?page=<?= max(1,$page-1) ?>" class="flex items-center px-3 py-1 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition"><i data-lucide="chevron-left" class="w-4 h-4 mr-1"></i> Prev</a>
    <span class="px-3 py-1 text-gray-700 font-medium">Page <?= $page ?> of <?= $totalPages ?></span>
    <a href="?page=<?= min($totalPages,$page+1) ?>" class="flex items-center px-3 py-1 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition">Next <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i></a>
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

function facultyApprovalRequired() {
  Swal.fire({
    icon: 'warning',
    title: 'Action Not Allowed',
    text: 'This booking of student not yet approved by assigned faculty',
    confirmButtonColor: '#f59e0b'
  });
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

// Delete with SweetAlert2 confirmation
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
      window.location.href = "equipment_bookings.php?delete_id=" + id;
    }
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
