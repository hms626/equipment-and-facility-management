<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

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

// Pagination
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

/* ---------- COUNT: advanced equipment + facilities ---------- */
$countSql = "
    SELECT COUNT(*) AS total
    FROM (
        SELECT b.id
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        WHERE b.faculty_id = ?
          AND e.equipment_type = 'advanced'
          AND b.status = 'Pending'
          AND (
                b.faculty_approved IS NULL
             OR b.faculty_approved = ''
             OR LOWER(b.faculty_approved) IN ('no','pending')
          )

        UNION ALL

        SELECT f.id
        FROM facility_bookings f
        JOIN facilities fa ON f.facility_id = fa.id
        WHERE f.faculty_id = ?
          AND f.status = 'Pending'
          AND (
                f.faculty_approved IS NULL
             OR f.faculty_approved = ''
             OR LOWER(f.faculty_approved) IN ('no','pending')
          )
    ) AS combined
";
$countStmt = $conn->prepare($countSql);
$countStmt->bind_param("ii", $facultyId, $facultyId);
$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();
$totalBookings = (int)($countResult['total'] ?? 0);
$totalPages = max(1, (int)ceil($totalBookings / $limit));
$countStmt->close();

/* ---------- FETCH: union, wrapped for ORDER BY/LIMIT ---------- */
$sql = "
    SELECT *
    FROM (
        SELECT 
            b.id AS booking_id,
            e.name AS item_name,
            u.fname,
            u.lname,
            b.from_date AS booking_date,
            b.purpose,
            b.quantity,
            b.status,
            b.faculty_approved,
            b.rejection_reason,
            'equipment' AS booking_type
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        JOIN users u ON b.user_id = u.id
        WHERE b.faculty_id = ?
          AND e.equipment_type = 'advanced'
          AND b.status = 'Pending'
          AND (
                b.faculty_approved IS NULL
             OR b.faculty_approved = ''
             OR LOWER(b.faculty_approved) IN ('no','pending')
          )

        UNION ALL

        SELECT 
            f.id AS booking_id,
            fa.name AS item_name,
            u.fname,
            u.lname,
            f.from_date AS booking_date,
            f.purpose,
            NULL AS quantity,
            f.status,
            f.faculty_approved,
            NULL AS rejection_reason,
            'facility' AS booking_type
        FROM facility_bookings f
        JOIN facilities fa ON f.facility_id = fa.id
        JOIN users u ON f.user_id = u.id
        WHERE f.faculty_id = ?
          AND f.status = 'Pending'
          AND (
                f.faculty_approved IS NULL
             OR f.faculty_approved = ''
             OR LOWER(f.faculty_approved) IN ('no','pending')
          )
    ) AS combined
    ORDER BY combined.booking_date DESC
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $facultyId, $facultyId, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

$bookingsData = [];
while ($row = $result->fetch_assoc()) {
    $bookingsData[] = $row;
}
$stmt->close();

function showActionButtons($status, $facultyApproved) {
    // Normalize values
    $s = strtolower(trim((string)$status));
    $fa = strtolower(trim((string)$facultyApproved));

    // statuses that mean "pending"
    $pendingStatuses = ['pending', 'for approval', 'awaiting approval', 'waiting for approval', 'waiting approval', 'under review'];
    $isPending = in_array($s, $pendingStatuses, true);

    // faculty_approved values that mean "not yet approved by faculty"
    // treat null/''/0/'no'/'pending' as NOT approved
    $notApprovedValues = ['no', '0', 'pending', ''];
    $isNotApproved = ($fa === '' || $fa === null || in_array($fa, $notApprovedValues, true));

    return $isPending && $isNotApproved;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Approval Requests | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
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
    <h1 class="text-2xl font-bold text-green-700">Approval Requests (Equipment & Facilities)</h1>
  </div>

  <div class="bg-white rounded-xl shadow p-5 overflow-x-auto">
    <div class="min-w-[1000px]">
      <table class="w-full table-auto border-collapse">
        <thead>
          <tr class="bg-green-100 text-left">
            <th class="p-3">#</th>
            <th class="p-3">Student</th>
            <th class="p-3">Item</th>
            <th class="p-3">Type</th>
            <th class="p-3">Booking Date</th>
            <th class="p-3">Purpose</th>
            <th class="p-3">Quantity</th>
            <th class="p-3">Status</th>
            <th class="p-3">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php $count = $offset + 1; foreach ($bookingsData as $row):
              $status = $row['status'] ?? '';
              $facultyApproved = $row['faculty_approved'] ?? '';
              $statusClass = 'bg-gray-200 text-gray-700';
              $sl = strtolower(trim((string)$status));
              if ($sl === 'approved') $statusClass = 'bg-green-100 text-green-700';
              elseif ($sl === 'rejected') $statusClass = 'bg-red-100 text-red-700';
              elseif ($sl === 'pending' || $sl === 'for approval' || $sl === 'awaiting approval') $statusClass = 'bg-yellow-100 text-yellow-700';
          ?>
          <tr class="border-b hover:bg-gray-50">
            <td class="p-3"><?= $count++ ?></td>
            <td class="p-3"><?= htmlspecialchars(($row['fname'] ?? '') . " " . ($row['lname'] ?? '')) ?></td>
            <td class="p-3"><?= htmlspecialchars($row['item_name'] ?? '') ?></td>
            <td class="p-3 capitalize"><?= htmlspecialchars($row['booking_type'] ?? '') ?></td>
            <td class="p-3"><?= $row['booking_date'] ? date("F j, Y", strtotime($row['booking_date'])) : '—' ?></td>
            <td class="p-3"><?= htmlspecialchars($row['purpose'] ?? '') ?></td>
            <td class="p-3"><?= isset($row['quantity']) && $row['quantity'] !== null ? (int)$row['quantity'] : '—' ?></td>
            <td class="p-3">
              <span class="px-3 py-1 rounded-full font-medium <?= $statusClass ?>"><?= htmlspecialchars($status) ?></span>
            </td>
            <td class="p-3">
              <?php if (showActionButtons($status, $facultyApproved)): ?>
                <div class="flex gap-2">
                  <!-- Approve Icon Button -->
                  <button onclick="confirmApprove(<?= (int)$row['booking_id'] ?>, '<?= $row['booking_type'] ?>')"
                    class="p-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition shadow-sm hover:shadow-md"
                    title="Approve">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                  </button>

                  <!-- Reject Icon Button -->
                  <button onclick="confirmReject(<?= (int)$row['booking_id'] ?>, '<?= $row['booking_type'] ?>')"
                    class="p-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition shadow-sm hover:shadow-md"
                    title="Reject">
                    <i data-lucide="x-circle" class="w-5 h-5"></i>
                  </button>
                </div>
              <?php elseif (strtolower(trim((string)$status)) === 'pending' && strtolower(trim((string)$facultyApproved)) === 'yes'): ?>
                <span class="text-yellow-600 text-sm italic flex items-center gap-1">
                  <i data-lucide="clock" class="w-4 h-4"></i>
                  Waiting for admin approval...
                </span>
              <?php elseif (strtolower(trim((string)$status)) === 'rejected'): ?>
                <span class="text-red-600 text-sm italic flex items-center gap-1">
                  <i data-lucide="ban" class="w-4 h-4"></i>
                  Rejected (<?= htmlspecialchars($row['rejection_reason'] ?? 'No reason') ?>)
                </span>
              <?php else: ?>
                <span class="text-gray-500">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>

          <?php if (count($bookingsData) === 0): ?>
          <tr>
            <td colspan="9" class="text-center p-4 text-gray-500">No approval requests found.</td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="flex justify-between mt-4">
      <a href="?page=<?= max($page-1,1) ?>" class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 <?= $page==1?'opacity-50 pointer-events-none':'' ?>">Previous</a>
      <span class="px-4 py-2"><?= "Page $page of $totalPages" ?></span>
      <a href="?page=<?= min($page+1,$totalPages) ?>" class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 <?= $page>=$totalPages?'opacity-50 pointer-events-none':'' ?>">Next</a>
    </div>
  </div>

</main>


<script>
function confirmApprove(bookingId, bookingType) {
  Swal.fire({
    title: "Approve this booking?",
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Yes, approve",
    cancelButtonText: "Cancel",
    confirmButtonColor: "#16a34a",
  }).then((result) => {
    if (result.isConfirmed) {
      submitAction(bookingId, "approve", "", bookingType);
    }
  });
}

function confirmReject(bookingId, bookingType) {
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
      if (!value) return "You must provide a reason!";
    }
  }).then((result) => {
    if (result.isConfirmed) {
      submitAction(bookingId, "reject", result.value, bookingType);
    }
  });
}

function submitAction(bookingId, action, reason = "", bookingType) {
  const form = document.createElement("form");
  form.method = "post";
  form.action = "functions/handle_approval.php";

  const inputs = [
    {name: "booking_id", value: bookingId},
    {name: "booking_type", value: bookingType},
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
