<?php
session_start();
require '../../db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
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

// Fetch paginated bookings
$sql = "
    SELECT id,
           role,
           CONCAT(fname, ' ', IF(mname IS NOT NULL AND mname != '', CONCAT(LEFT(mname,1),'. '), ''), lname) AS requester,
           department,
           booking_type,
           item_id,
           purpose,
           start_time,
           end_time,
           from_date,
           to_date,
           return_time,
           status,
           created_at
    FROM walkin_bookings
    WHERE status='Walk-in'
    ORDER BY from_date DESC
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
<link rel="icon" type="image/png" href="../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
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
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200">
        <?php
        $counter = 1;
        while ($row = $result->fetch_assoc()):
            // Display dash if empty
            $requester    = !empty($row['requester'])    ? htmlspecialchars($row['requester'])    : '-';
            $role         = !empty($row['role'])         ? htmlspecialchars($row['role'])         : '-';
            $department   = !empty($row['department'])   ? htmlspecialchars($row['department'])   : '-';
            $booking_type = !empty($row['booking_type']) ? htmlspecialchars($row['booking_type']) : '-';
            $item_id      = !empty($row['item_id'])      ? htmlspecialchars($row['item_id'])      : '-';
            $purpose      = !empty($row['purpose'])      ? htmlspecialchars($row['purpose'])      : '-';
            $from_date    = !empty($row['from_date'])    ? date("F j, Y", strtotime($row['from_date'])) : '-';
            $to_date      = !empty($row['to_date'])      ? date("F j, Y", strtotime($row['to_date']))   : '-';
            $start_time   = !empty($row['start_time'])   ? date("h:i A", strtotime($row['start_time'])) : '-';
            $end_time     = !empty($row['end_time'])     ? date("h:i A", strtotime($row['end_time']))   : '-';
            $status       = !empty($row['status'])       ? htmlspecialchars($row['status']) : '-';
        ?>
  <tr class="hover:bg-gray-50">
  <td class="p-3 font-medium"><?= $counter ?></td>
  <td class="p-3"><?= $requester ?></td>
  <td class="p-3 capitalize"><?= $role ?></td>
  <td class="p-3"><?= $department ?></td>
  <td class="p-3"><?= $booking_type ?></td>
  <td class="p-3"><?= $item_id ?></td>
  <td class="p-3"><?= $purpose ?></td>
  <td class="p-3">
    <?= ($row['from_date'] && $row['from_date'] !== '0000-00-00') ? date("F j, Y", strtotime($row['from_date'])) : '-' ?>
  </td>
  <td class="p-3">
    <?= ($row['to_date'] && $row['to_date'] !== '0000-00-00') ? date("F j, Y", strtotime($row['to_date'])) : '-' ?>
  </td>
  <td class="p-3">
    <?= ($row['start_time'] && $row['start_time'] !== '00:00:00') ? date("h:i A", strtotime($row['start_time'])) : '-' ?>
  </td>
  <td class="p-3">
    <?= ($row['end_time'] && $row['end_time'] !== '00:00:00') ? date("h:i A", strtotime($row['end_time'])) : '-' ?>
  </td>
  <td class="p-3">
    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700">
      <?= $status ?>
    </span>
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
