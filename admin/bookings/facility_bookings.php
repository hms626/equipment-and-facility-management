<?php
session_start();
require '../../db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// --- DELETE BOOKING ---
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM facility_bookings WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Booking deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete booking.";
    }
    $stmt->close();
    header("Location: facility_bookings.php");
    exit();
}

// --- FETCH BOOKINGS ---
$limit  = 10;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$countSql = "SELECT COUNT(*) AS total FROM facility_bookings";
$countResult = $conn->query($countSql);
$totalRows   = $countResult->fetch_assoc()['total'];
$totalPages  = ceil($totalRows / $limit);

$sql = "
SELECT b.id, 
       CONCAT(u.fname,' ',IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''),u.lname) AS requester,
       u.role, b.created_at, b.from_date, 'Facility' AS type, f.name AS item, b.booked_date AS date, b.status, b.purpose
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>body{font-family:'Poppins',sans-serif;}</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 p-6">
  <div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-bold text-green-700">Facility Bookings</h1>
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
          <th class="p-3 text-left">Type</th>
          <th class="p-3 text-left">Item</th>
          <th class="p-3 text-left">Purpose</th>
          <th class="p-3 text-left">Date Booked</th>
          <th class="p-3 text-left">Booked Date</th>
          <th class="p-3 text-left">Status</th>
          <th class="p-3 text-center">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200">
        <?php
        $counter = $offset + 1;
        while ($row = $result->fetch_assoc()):
            $statusClass = 'bg-gray-200 text-gray-700';
            if($row['status'] == 'Pending')  $statusClass = 'bg-yellow-100 text-yellow-700';
            if($row['status'] == 'Approved') $statusClass = 'bg-green-100 text-green-700';
            if($row['status'] == 'Rejected') $statusClass = 'bg-red-100 text-red-700';
        ?>
<tr class="hover:bg-gray-50">
  <td class="p-3 font-medium"><?= $counter ?></td>
  <td class="p-3"><?= htmlspecialchars($row['requester']) ?></td>
  <td class="p-3"><?= htmlspecialchars(ucfirst($row['role'])) ?></td>
  <td class="p-3"><?= htmlspecialchars($row['type']) ?></td>
  <td class="p-3"><?= htmlspecialchars($row['item']) ?></td>
  <td class="p-3"><?= htmlspecialchars($row['purpose']) ?></td>
  <td class="p-3"><?= date("F j", strtotime($row['created_at'])) ?></td>
  <td class="p-3"><?= date("F j", strtotime($row['from_date'])) ?></td>
  <td class="p-3">
    <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $statusClass ?>">
      <?= $row['status'] ?>
    </span>
  </td>
  <td class="p-3 text-center">
    <button
      onclick="confirmDelete(<?= $row['id'] ?>)"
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

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
      window.location.href = "facility_bookings.php?delete_id=" + id;
    }
  });
}

</script>
</body>
</html>