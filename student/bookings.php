<?php
session_start();
require '../db_connect.php';

// Redirect if not logged in or not a student
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

// Pagination settings
$limit = 10; // 10 bookings per page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Count total bookings for this user
$countSql = "
    SELECT COUNT(*) as total FROM (
        SELECT b.booking_date
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        JOIN users u ON b.user_id = u.id
        WHERE u.username = ?
        UNION ALL
        SELECT b.booking_date
        FROM facility_bookings b
        JOIN facilities f ON b.facility_id = f.id
        JOIN users u ON b.user_id = u.id
        WHERE u.username = ?
    ) AS all_bookings
";

$countStmt = $conn->prepare($countSql);
if (!$countStmt) {
    die('Count prepare failed: ' . $conn->error);
}
$countStmt->bind_param('ss', $username, $username);
$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();
$totalBookings = (int)$countResult['total'];
$totalPages = max(1, (int)ceil($totalBookings / $limit));
$countStmt->close();

// Fetch bookings with pagination, including purpose/quantity/equipment_status
$sql = "
    SELECT * FROM (
        SELECT 
            'Equipment' AS booking_type, 
            e.name AS item_name, 
            b.booking_date, 
            b.status,
            -- show equipment_status only meaningful for equipment; you can still hide in UI for non-approved
            b.equipment_status,
            b.purpose,
            b.quantity,
            u_faculty.fname AS faculty_fname,
            u_faculty.lname AS faculty_lname
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        JOIN users u_student ON b.user_id = u_student.id
        LEFT JOIN users u_faculty ON b.faculty_id = u_faculty.id
        WHERE u_student.username = ?
        
        UNION ALL
        
        SELECT 
            'Facility' AS booking_type, 
            f.name AS item_name, 
            b.booking_date, 
            b.status,
            'Not Applicable' AS equipment_status,      -- facilities don’t have equipment_status
            NULL AS purpose,                            -- facility_bookings has no purpose column
            NULL AS quantity,
            'Not Applicable' AS faculty_fname,          -- display-friendly default
            NULL AS faculty_lname
        FROM facility_bookings b
        JOIN facilities f ON b.facility_id = f.id
        JOIN users u_student ON b.user_id = u_student.id
        WHERE u_student.username = ?
    ) AS all_bookings
    ORDER BY booking_date DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Fetch prepare failed: ' . $conn->error);
}
$stmt->bind_param('ssii', $username, $username, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

$bookingsData = [];
while ($row = $result->fetch_assoc()) {
    $bookingsData[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your Bookings | FEU Roosevelt Marikina</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">

  <!-- Top Bar -->
  <div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-green-700">Your Bookings</h1>
  </div>

  <!-- Status Tabs -->
  <div class="flex gap-3 mb-5">
    <button data-status="All" class="status-tab active px-4 py-2 rounded-lg bg-green-600 text-white font-medium hover:bg-green-700 transition">All</button>
    <button data-status="Pending" class="status-tab px-4 py-2 rounded-lg bg-yellow-100 text-yellow-700 font-medium hover:bg-yellow-200 transition">Pending</button>
    <button data-status="Approved" class="status-tab px-4 py-2 rounded-lg bg-green-100 text-green-700 font-medium hover:bg-green-200 transition">Approved</button>
    <button data-status="Rejected" class="status-tab px-4 py-2 rounded-lg bg-red-100 text-red-700 font-medium hover:bg-red-200 transition">Rejected</button>
  </div>

<!-- Bookings Table -->
<div class="bg-white rounded-xl shadow p-5 overflow-x-auto">
  <div class="min-w-[700px]">
    <table class="w-full table-auto border-collapse">
      <thead>
        <tr class="bg-green-100 text-left text-sm">
          <th class="p-3">#</th>
          <th class="p-3">Booking Type</th>
          <th class="p-3">Item / Facility</th>
          <th class="p-3">Booking Date</th>
          <th class="p-3">Purpose</th>
          <th class="p-3">Faculty Name</th>
          <th class="p-3">Status</th>
          <th class="p-3 equip-status-col">Equipment Status</th>
          <th class="p-3 note-col">Note</th>
        </tr>
      </thead>
      <tbody>
        <?php $count = $offset + 1; foreach($bookingsData as $row): 
            $status = $row['status'];
            $statusClass = 'bg-gray-200 text-gray-700';
            if($status == 'Approved') $statusClass = 'bg-green-100 text-green-700';
            if($status == 'Pending') $statusClass = 'bg-yellow-100 text-yellow-700';
            if($status == 'Rejected') $statusClass = 'bg-red-100 text-red-700';
        ?>
        <tr class="border-b hover:bg-gray-50 booking-row" data-status="<?= $status ?>">
          <td class="p-3"><?= $count++ ?></td>
          <td class="p-3"><?= htmlspecialchars($row['booking_type']) ?></td>
          <td class="p-3"><?= htmlspecialchars($row['item_name']) ?></td>
          <td class="p-3"><?= date("F j, Y", strtotime($row['booking_date'])) ?></td>
          <td class="p-3"><?= htmlspecialchars($row['purpose']) ?></td>

          <!-- Faculty Name -->
          <td class="p-3">
            <?php if (!empty($row['faculty_fname'])): ?>
              <?= htmlspecialchars($row['faculty_fname'] . ' ' . $row['faculty_lname']) ?>
            <?php else: ?>
              Not Applicable
            <?php endif; ?>
          </td>

          <!-- Status -->
          <td class="p-3">
            <span class="px-3 py-1 rounded-full font-medium <?= $statusClass ?>"><?= $status ?></span>
          </td>

          <!-- Equipment Status -->
          <td class="p-3 equip-status-col">
            <?php if ($row['status'] === 'Approved'): ?>
                <?php if ($row['booking_type'] === 'Equipment'): ?>
                    <?= htmlspecialchars($row['equipment_status']) ?>
                <?php elseif ($row['booking_type'] === 'Facility'): ?>
                    Not Applicable
                <?php else: ?>
                    -
                <?php endif; ?>
            <?php else: ?>
                -
            <?php endif; ?>
          </td>

          <!-- Note -->
          <td class="p-3 note-col">
            <?php if ($row['status'] === 'Rejected'): ?>
                <?= htmlspecialchars($row['note'] ?? '-') ?>
            <?php else: ?>
                -
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(count($bookingsData) === 0): ?>
        <tr>
          <td colspan="9" class="text-center p-4 text-gray-500">No bookings found.</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <div class="flex justify-between mt-4">
    <a href="?page=<?= max($page-1,1) ?>" class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 <?= $page==1?'opacity-50 pointer-events-none':'' ?>">Previous</a>
    <span class="px-4 py-2"><?= "Page $page of $totalPages" ?></span>
    <a href="?page=<?= min($page+1,$totalPages) ?>" class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 <?= $page==$totalPages?'opacity-50 pointer-events-none':'' ?>">Next</a>
  </div>
</div>
</main>


<!-- Status Filter Script -->
<script>
document.querySelectorAll(".status-tab").forEach(tab => {
  tab.addEventListener("click", () => {
    const status = tab.getAttribute("data-status");

    // Hide/show Equipment Status & Note column
    const equipCols = document.querySelectorAll(".equip-status-col");
    const noteCols = document.querySelectorAll(".note-col");

    if (status === "Approved") {
      equipCols.forEach(col => col.style.display = "");
      noteCols.forEach(col => col.style.display = "none");
    } else if (status === "Rejected") {
      equipCols.forEach(col => col.style.display = "none");
      noteCols.forEach(col => col.style.display = "");
    } else {
      equipCols.forEach(col => col.style.display = "none");
      noteCols.forEach(col => col.style.display = "none");
    }

    // Tab active state
    document.querySelectorAll(".status-tab").forEach(t => {
      t.classList.remove("active","bg-green-600","text-white");
      if (t.getAttribute("data-status") === status) {
        t.classList.add("bg-green-600","text-white");
      }
    });

    // Row filtering
    document.querySelectorAll(".booking-row").forEach(row => {
      if (status === "All" || row.getAttribute("data-status") === status) {
        row.style.display = "";
      } else {
        row.style.display = "none";
      }
    });
  });
});

// On page load hide both columns (default: All tab)
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".equip-status-col").forEach(col => col.style.display = "none");
  document.querySelectorAll(".note-col").forEach(col => col.style.display = "none");
});
</script>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>