<?php
session_start();
require '../db_connect.php';

// Redirect if not logged in or not faculty
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

// Get faculty id
$facultyStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$facultyStmt->bind_param("s", $username);
$facultyStmt->execute();
$facultyResult = $facultyStmt->get_result()->fetch_assoc();
$facultyId = $facultyResult['id'] ?? 0;
$facultyStmt->close();

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Count total requests
$countSql = "
    SELECT COUNT(*) as total
    FROM equipment_bookings b
    JOIN equipment e ON b.equipment_id = e.id
    JOIN users u ON b.user_id = u.id
    WHERE b.faculty_id = ? 
      AND e.equipment_type = 'advanced'
";
$countStmt = $conn->prepare($countSql);
$countStmt->bind_param("i", $facultyId);
$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();
$totalBookings = $countResult['total'] ?? 0;
$totalPages = ceil($totalBookings / $limit);
$countStmt->close();

// Fetch requests
$sql = "
    SELECT 
        b.id AS booking_id,
        e.name AS equipment_name,
        u.fname,
        u.lname,
        b.booking_date,
        b.purpose,
        b.quantity,
        b.status,
        b.faculty_approved,
        b.rejection_reason
    FROM equipment_bookings b
    JOIN equipment e ON b.equipment_id = e.id
    JOIN users u ON b.user_id = u.id
    WHERE b.faculty_id = ? 
      AND e.equipment_type = 'advanced'
    ORDER BY b.booking_date DESC
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $facultyId, $limit, $offset);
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
<title>Approval Requests | FEU Roosevelt Marikina</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">

  <!-- Top Bar -->
  <div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-green-700">Approval Requests (Advanced Equipment)</h1>
  </div>

<div class="bg-white rounded-xl shadow p-5 overflow-x-auto">
  <div class="min-w-[900px]">
    <table class="w-full table-auto border-collapse">
      <thead>
        <tr class="bg-green-100 text-left">
          <th class="p-3">#</th>
          <th class="p-3">Student</th>
          <th class="p-3">Equipment</th>
          <th class="p-3">Booking Date</th>
          <th class="p-3">Purpose</th>
          <th class="p-3">Quantity</th>
          <th class="p-3">Status</th>
          <th class="p-3">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php $count = $offset + 1; foreach($bookingsData as $row): 
            $status = $row['status'];
            $facultyApproved = $row['faculty_approved'];
            $statusClass = 'bg-gray-200 text-gray-700';
            if($status == 'Approved') $statusClass = 'bg-green-100 text-green-700';
            if($status == 'Pending') $statusClass = 'bg-yellow-100 text-yellow-700';
            if($status == 'Rejected') $statusClass = 'bg-red-100 text-red-700';
        ?>
        <tr class="border-b hover:bg-gray-50">
          <td class="p-3"><?= $count++ ?></td>
          <td class="p-3"><?= htmlspecialchars($row['fname'] . " " . $row['lname']) ?></td>
          <td class="p-3"><?= htmlspecialchars($row['equipment_name']) ?></td>
          <td class="p-3"><?= date("F j, Y", strtotime($row['booking_date'])) ?></td>
          <td class="p-3"><?= htmlspecialchars($row['purpose']) ?></td>
          <td class="p-3"><?= (int)$row['quantity'] ?></td>
          <td class="p-3">
            <span class="px-3 py-1 rounded-full font-medium <?= $statusClass ?>"><?= $status ?></span>
          </td>
          <td class="p-3">
            <?php if($status == 'Pending' && $facultyApproved === 'no'): ?>
              <button onclick="confirmApprove(<?= $row['booking_id'] ?>)" 
                class="px-3 py-1 bg-green-600 text-white rounded-lg text-sm hover:bg-green-700">Approve</button>

              <button onclick="confirmReject(<?= $row['booking_id'] ?>)" 
                class="px-3 py-1 bg-red-600 text-white rounded-lg text-sm hover:bg-red-700 ml-1">Reject</button>
            <?php elseif($status == 'Pending' && $facultyApproved === 'yes'): ?>
              <span class="text-yellow-600 text-sm italic">Waiting for admin approval...</span>
            <?php elseif($status == 'Rejected'): ?>
              <span class="text-red-600 text-sm italic">
                Rejected (<?= htmlspecialchars($row['rejection_reason'] ?? 'No reason') ?>)
              </span>
            <?php else: ?>
              <span class="text-gray-500">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(count($bookingsData) === 0): ?>
        <tr>
          <td colspan="8" class="text-center p-4 text-gray-500">No approval requests found.</td>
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

<script>
function confirmApprove(bookingId) {
  Swal.fire({
    title: "Approve this booking?",
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Yes, approve",
    cancelButtonText: "Cancel",
    confirmButtonColor: "#16a34a",
  }).then((result) => {
    if (result.isConfirmed) {
      submitAction(bookingId, "approve");
    }
  });
}

function confirmReject(bookingId) {
  Swal.fire({
    title: "Reject this booking?",
    input: "text",
    inputLabel: "Reason for rejection",
    inputPlaceholder: "Enter reason...",
    showCancelButton: true,
    confirmButtonText: "Reject",
    cancelButtonText: "Cancel",
    confirmButtonColor: "#dc2626",
    inputValidator: (value) => {
      if (!value) {
        return "You must provide a reason!";
      }
    }
  }).then((result) => {
    if (result.isConfirmed) {
      submitAction(bookingId, "reject", result.value);
    }
  });
}

function submitAction(bookingId, action, reason = "") {
  const form = document.createElement("form");
  form.method = "post";
  form.action = "functions/handle_approval.php";

  const inputs = [
    {name: "booking_id", value: bookingId},
    {name: "faculty_id", value: "<?= $facultyId ?>"},
    {name: "page", value: "<?= $page ?>"},
    {name: "action", value: action}
  ];
  if (reason) inputs.push({name: "rejection_reason", value: reason});

  inputs.forEach(i => {
    const input = document.createElement("input");
    input.type = "hidden";
    input.name = i.name;
    input.value = i.value;
    form.appendChild(input);
  });

  document.body.appendChild(form);
  form.submit();
}
</script>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>