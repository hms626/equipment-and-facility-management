<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// --- DELETE BOOKING ---
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM walkin_bookings WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Walk-in booking deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete walk-in booking.";
    }
    $stmt->close();
    header("Location: walk-in_bookings.php");
    exit();
}

// --- FETCH WALK-IN BOOKINGS ---
$limit  = 10;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Count total rows
$countSql = "SELECT COUNT(*) AS total FROM walkin_bookings WHERE status='Walk-in'";
$countResult = $conn->query($countSql);
$totalRows   = $countResult->fetch_assoc()['total'];
$totalPages  = ceil($totalRows / $limit);

// --- FETCH WALK-IN BOOKINGS WITH ITEM NAMES ---
$sql = "
    SELECT w.*,
           CONCAT(w.fname, ' ', IF(w.mname IS NOT NULL AND w.mname != '', CONCAT(LEFT(w.mname,1),'. '), ''), w.lname) AS requester,
           COALESCE(e.name, f.name) AS item_name
    FROM walkin_bookings w
    LEFT JOIN equipment e ON w.item_id = e.id AND w.booking_type='Equipment'
    LEFT JOIN facilities f ON w.item_id = f.id AND w.booking_type='Facility'
    WHERE w.status='Walk-in'
    ORDER BY w.from_date DESC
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
<title>EFMS | Walk-in Bookings</title>
<link rel="icon" type="image/png" href="logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>body{font-family:'Poppins',sans-serif;}</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 p-6">
  <div class="flex items-center justify-between mb-6">
    <h1 class="text-3xl font-bold text-green-700">Walk-in Bookings</h1>
    <a href="../functions/add-booking.php" 
       class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-medium transition">
       + Add Booking
    </a>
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

  <div class="overflow-x-auto bg-white rounded-2xl shadow-lg max-h-[650px]">
    <table class="w-full border-collapse text-sm">
      <thead class="bg-green-700 text-white sticky top-0">
        <tr>
          <th class="p-3 text-left">#</th>
          <th class="p-3 text-left">Requester</th>
          <th class="p-3 text-left">Role</th>
          <th class="p-3 text-left">Department</th>
          <th class="p-3 text-left">Type</th>
          <th class="p-3 text-left">Item</th>
          <th class="p-3 text-left">Purpose</th>
          <th class="p-3 text-left">From Date</th>
          <th class="p-3 text-left">To Date</th>
          <th class="p-3 text-left">Start Time</th>
          <th class="p-3 text-left">End Time</th>
          <th class="p-3 text-left">Status</th>
          <th class="p-3 text-left">Actions</th>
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
            $purpose      = !empty($row['purpose']) ? htmlspecialchars($row['purpose']) : '-';
            $from_date    = !empty($row['from_date']) && $row['from_date']!=='0000-00-00' ? date("F j, Y", strtotime($row['from_date'])) : '-';
            $to_date      = !empty($row['to_date']) && $row['to_date']!=='0000-00-00' ? date("F j, Y", strtotime($row['to_date'])) : '-';
            $start_time   = !empty($row['start_time']) && $row['start_time']!=='00:00:00' ? date("h:i A", strtotime($row['start_time'])) : '-';
            $end_time     = !empty($row['end_time']) && $row['end_time']!=='00:00:00' ? date("h:i A", strtotime($row['end_time'])) : '-';
            $status       = !empty($row['status']) ? htmlspecialchars($row['status']) : '-';
            $item_name    = !empty($row['item_name']) ? htmlspecialchars($row['item_name']) : '-';
            // Map status to badge color
            $statusLower  = strtolower($status);
            $statusClass  = 'bg-gray-100 text-gray-700';
            if ($statusLower === 'walk-in') {
                $statusClass = 'bg-blue-100 text-blue-700';
            } elseif ($statusLower === 'approved') {
                $statusClass = 'bg-green-100 text-green-700';
            } elseif ($statusLower === 'pending') {
                $statusClass = 'bg-yellow-100 text-yellow-800';
            } elseif (in_array($statusLower, ['rejected','cancelled','canceled','declined'])) {
                $statusClass = 'bg-red-100 text-red-700';
            }
        ?>
<tr class="hover:bg-gray-50">
  <td class="p-3 font-medium"><?= $counter ?></td>
  <td class="p-3"><?= $requester ?></td>
  <td class="p-3 capitalize"><?= $role ?></td>
  <td class="p-3"><?= $department ?></td>
  <td class="p-3"><?= $booking_type ?></td>
  <td class="p-3"><?= $item_name ?></td>
  <td class="p-3"><?= $purpose ?></td>
  <td class="p-3"><?= $from_date ?></td>
  <td class="p-3"><?= $to_date ?></td>
  <td class="p-3"><?= $start_time ?></td>
  <td class="p-3"><?= $end_time ?></td>
  <td class="p-3">
    <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $statusClass ?>"><?= $status ?></span>
  </td>
  <td class="p-3">
    <button
      onclick="confirmDelete(<?= (int)$row['id'] ?>)"
      class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
    >
      Delete
    </button>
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
  <div class="mt-6 flex justify-center items-center gap-4">
    <a href="?page=<?= max(1, $page-1) ?>" class="flex items-center px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition">
      <i data-lucide="chevron-left" class="w-4 h-4 mr-1"></i> Prev
    </a>
    <span class="px-4 py-2 text-gray-700 font-medium">Page <?= $page ?> of <?= $totalPages ?></span>
    <a href="?page=<?= min($totalPages, $page+1) ?>" class="flex items-center px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition">
      Next <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
    </a>
  </div>
</main>

<script>
lucide.createIcons();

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
