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

// Pagination & Tab Handling
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$validTabs = ['pending', 'approved', 'rejected', 'history'];
$statusLabels = [
    'pending'  => 'Pending',
    'approved' => 'Approved', 
    'rejected' => 'Rejected',
];

$currentTab = isset($_GET['tab']) ? strtolower($_GET['tab']) : 'pending';
if (!in_array($currentTab, $validTabs, true)) {
    $currentTab = 'pending';
}

/* ---------- STATUS COUNTS FOR TABS ---------- */
$statusCounts = [
    'pending'  => 0,
    'approved' => 0,
    'rejected' => 0,
];
$historyCount = 0;

// Count equipment bookings by status
$equipmentCountSql = "
    SELECT 
        CASE 
            WHEN b.status = 'Pending' AND (b.faculty_approved IS NULL OR b.faculty_approved = '' OR LOWER(b.faculty_approved) IN ('no','pending')) THEN 'pending'
            WHEN LOWER(b.faculty_approved) = 'yes' THEN 'approved'
            WHEN LOWER(b.faculty_approved) = 'no' THEN 'rejected'
            ELSE 'other'
        END as status_category,
        COUNT(*) as total
    FROM equipment_bookings b
    JOIN equipment e ON b.equipment_id = e.id
    WHERE b.faculty_id = ? AND e.equipment_type = 'advanced'
    GROUP BY status_category
";
$equipmentCountStmt = $conn->prepare($equipmentCountSql);
$equipmentCountStmt->bind_param("i", $facultyId);
$equipmentCountStmt->execute();
$equipmentCountResult = $equipmentCountStmt->get_result();
while ($row = $equipmentCountResult->fetch_assoc()) {
    $category = $row['status_category'];
    $count = (int)$row['total'];
    if (isset($statusCounts[$category])) {
        $statusCounts[$category] += $count;
    }
    if ($category !== 'pending') {
        $historyCount += $count;
    }
}
$equipmentCountStmt->close();

// Count facility bookings by status
$facilityCountSql = "
    SELECT 
        CASE 
            WHEN f.status = 'Pending' AND (f.faculty_approved IS NULL OR f.faculty_approved = '' OR LOWER(f.faculty_approved) IN ('no','pending')) THEN 'pending'
            WHEN LOWER(f.faculty_approved) = 'yes' THEN 'approved'
            WHEN LOWER(f.faculty_approved) = 'no' THEN 'rejected'
            ELSE 'other'
        END as status_category,
        COUNT(*) as total
    FROM facility_bookings f
    JOIN facilities fa ON f.facility_id = fa.id
    WHERE f.faculty_id = ?
    GROUP BY status_category
";
$facilityCountStmt = $conn->prepare($facilityCountSql);
$facilityCountStmt->bind_param("i", $facultyId);
$facilityCountStmt->execute();
$facilityCountResult = $facilityCountStmt->get_result();
while ($row = $facilityCountResult->fetch_assoc()) {
    $category = $row['status_category'];
    $count = (int)$row['total'];
    if (isset($statusCounts[$category])) {
        $statusCounts[$category] += $count;
    }
    if ($category !== 'pending') {
        $historyCount += $count;
    }
}
$facilityCountStmt->close();

/* ---------- FILTERED FETCH ---------- */
$whereClause = '';
$bindTypes = '';
$bindValues = [];

if ($currentTab === 'pending') {
    $whereClause = "AND b.status = 'Pending' AND (b.faculty_approved IS NULL OR b.faculty_approved = '' OR LOWER(b.faculty_approved) IN ('no','pending'))";
} elseif ($currentTab === 'approved') {
    $whereClause = "AND LOWER(b.faculty_approved) = 'yes'";
} elseif ($currentTab === 'rejected') {
    $whereClause = "AND LOWER(b.faculty_approved) = 'no'";
} elseif ($currentTab === 'history') {
    $whereClause = "AND NOT (b.status = 'Pending' AND (b.faculty_approved IS NULL OR b.faculty_approved = '' OR LOWER(b.faculty_approved) IN ('no','pending')))";
}

// Count total for current tab
$countSql = "
    SELECT COUNT(*) AS total
    FROM (
        SELECT b.id
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        WHERE b.faculty_id = ? AND e.equipment_type = 'advanced' {$whereClause}
        
        UNION ALL
        
        SELECT f.id
        FROM facility_bookings f
        JOIN facilities fa ON f.facility_id = fa.id
        WHERE f.faculty_id = ? " . str_replace('b.', 'f.', $whereClause) . "
    ) AS combined
";
$countStmt = $conn->prepare($countSql);
$countStmt->bind_param("ii", $facultyId, $facultyId);
$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();
$totalBookings = (int)($countResult['total'] ?? 0);
$totalPages = max(1, (int)ceil($totalBookings / $limit));
$countStmt->close();

$sql = "
    SELECT *
    FROM (
        SELECT 
            b.id AS booking_id,
            e.name AS item_name,
            u.fname,
            u.lname,
            b.booking_date,
            b.purpose,
            b.quantity,
            b.status,
            b.faculty_approved,
            b.rejection_reason,
            b.created_at,
            'equipment' AS booking_type
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        JOIN users u ON b.user_id = u.id
        WHERE b.faculty_id = ? AND e.equipment_type = 'advanced' {$whereClause}

        UNION ALL

        SELECT 
            f.id AS booking_id,
            fa.name AS item_name,
            u.fname,
            u.lname,
            f.booking_date,
            f.purpose,
            NULL AS quantity,
            f.status,
            f.faculty_approved,
            NULL AS rejection_reason,
            f.created_at,
            'facility' AS booking_type
        FROM facility_bookings f
        JOIN facilities fa ON f.facility_id = fa.id
        JOIN users u ON f.user_id = u.id
        WHERE f.faculty_id = ? " . str_replace('b.', 'f.', $whereClause) . "
    ) AS combined
    ORDER BY combined.created_at DESC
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

$tabsConfig = [
    'pending' => [
        'label' => 'Pending',
        'count' => $statusCounts['pending'],
        'icon'  => 'clock'
    ],
    'approved' => [
        'label' => 'Approved',
        'count' => $statusCounts['approved'],
        'icon'  => 'check-circle'
    ],
    'rejected' => [
        'label' => 'Rejected',
        'count' => $statusCounts['rejected'],
        'icon'  => 'x-circle'
    ],
    'history' => [
        'label' => 'History',
        'count' => $historyCount,
        'icon'  => 'history'
    ],
];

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

  <!-- Header Bar -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">Approval Requests</h1>
        <p class="text-gray-600 text-sm mt-1">Manage equipment & facility booking approvals</p>
      </div>
      <div class="flex items-center gap-3">
        <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
          </svg>
          Refresh
        </button>
      </div>
    </div>

    <div class="mt-6">
      <div class="flex flex-wrap gap-3">
        <?php foreach ($tabsConfig as $slug => $tab): 
              $isActive = $slug === $currentTab;
              $baseClasses = 'flex items-center gap-2 px-4 py-2 rounded-xl border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-400';
              $activeClasses = 'bg-green-600 text-white border-green-600 shadow-md';
              $inactiveClasses = 'bg-gray-50 text-gray-700 border-gray-200 hover:border-green-400 hover:bg-green-50';
        ?>
          <a href="?tab=<?= urlencode($slug) ?>&page=1" class="<?= $baseClasses ?> <?= $isActive ? $activeClasses : $inactiveClasses ?>">
            <i data-lucide="<?= htmlspecialchars($tab['icon']) ?>" class="w-4 h-4"></i>
            <span class="font-semibold text-sm"><?= htmlspecialchars($tab['label']) ?></span>
            <span class="inline-flex items-center justify-center text-xs font-bold rounded-full <?= $isActive ? 'bg-white text-green-600' : 'bg-green-100 text-green-700' ?> min-w-[1.75rem] h-6 px-2">
              <?= (int) $tab['count'] ?>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="overflow-x-auto bg-white rounded-2xl shadow-lg max-h-[650px]">
    <table class="w-full border-collapse text-sm">
      <thead class="bg-green-700 text-white sticky top-0">
        <tr>
          <th class="p-3 text-left">#</th>
          <th class="p-3 text-left">Requester</th>
          <th class="p-3 text-left">Item</th>
          <th class="p-3 text-left">Type</th>
          <th class="p-3 text-left">Date</th>
          <th class="p-3 text-left">Status</th>
          <th class="p-3 text-left">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200">
        <?php
        $counter = $offset + 1;
        if (count($bookingsData) === 0):
        ?>
          <tr>
            <td colspan="7" class="p-6 text-center text-gray-500">No bookings found for this status.</td>
          </tr>
        <?php
        else:
        foreach ($bookingsData as $row):
            $requester = htmlspecialchars(($row['fname'] ?? '') . " " . ($row['lname'] ?? ''));
            $item_name = htmlspecialchars($row['item_name'] ?? '');
            $booking_type = ucfirst($row['booking_type'] ?? '');
            $booking_date = $row['booking_date'] ? date("F j, Y", strtotime($row['booking_date'])) : '-';
            $status = htmlspecialchars($row['status'] ?? '');
            $facultyApproved = $row['faculty_approved'] ?? '';
            
            // Map status to badge color
            $statusLower = strtolower($status);
            $statusClass = 'bg-gray-100 text-gray-700';
            if ($statusLower === 'approved' || strtolower($facultyApproved) === 'yes') {
                $statusClass = 'bg-green-100 text-green-700';
            } elseif ($statusLower === 'pending') {
                $statusClass = 'bg-yellow-100 text-yellow-800';
            } elseif (in_array($statusLower, ['rejected','cancelled','canceled','declined']) || strtolower($facultyApproved) === 'no') {
                $statusClass = 'bg-red-100 text-red-700';
            }
        ?>
        <tr class="hover:bg-gray-50">
          <td class="p-3 font-medium"><?= $counter ?></td>
          <td class="p-3" title="<?= $requester ?>"><?= strlen($requester) > 15 ? substr($requester, 0, 13) . '…' : $requester ?></td>
          <td class="p-3" title="<?= $item_name ?>"><?= strlen($item_name) > 20 ? substr($item_name, 0, 18) . '…' : $item_name ?></td>
          <td class="p-3"><?= $booking_type ?></td>
          <td class="p-3"><?= $booking_date ?></td>
          <td class="p-3">
            <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $statusClass ?>"><?= $status ?></span>
          </td>
          <td class="p-3">
            <div class="flex gap-2">
              <button
                onclick="viewBookingDetails(<?= (int)$row['booking_id'] ?>, '<?= $row['booking_type'] ?>')"
                class="px-3 py-1 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 text-sm"
              >
                View
              </button>
              <?php if (showActionButtons($row['status'], $facultyApproved) && $currentTab === 'pending'): ?>
              <button
                onclick="confirmApprove(<?= (int)$row['booking_id'] ?>, '<?= $row['booking_type'] ?>')"
                class="px-3 py-1 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm"
              >
                Approve
              </button>
              <button
                onclick="confirmReject(<?= (int)$row['booking_id'] ?>, '<?= $row['booking_type'] ?>')"
                class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
              >
                Reject
              </button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php
        $counter++;
        endforeach;
        endif;
        ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <div class="mt-6 flex justify-center items-center gap-4">
    <a href="?tab=<?= urlencode($currentTab) ?>&page=<?= max(1, $page-1) ?>" class="flex items-center px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition <?= $page <= 1 ? 'pointer-events-none opacity-60' : '' ?>">
      <i data-lucide="chevron-left" class="w-4 h-4 mr-1"></i> Prev
    </a>
    <span class="px-4 py-2 text-gray-700 font-medium">Page <?= $page ?> of <?= $totalPages ?></span>
    <a href="?tab=<?= urlencode($currentTab) ?>&page=<?= min($totalPages, $page+1) ?>" class="flex items-center px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition <?= $page >= $totalPages ? 'pointer-events-none opacity-60' : '' ?>">
      Next <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
    </a>
  </div>
</main>

<script>
function viewBookingDetails(id, type) {
  // Create the API endpoint based on booking type
  const endpoint = type === 'equipment' ? 
    '../functions/get_booking_details.php' : 
    '../functions/get_booking_details.php';
  
  fetch(`${endpoint}?id=${id}&type=${type}`)
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        const booking = data.booking;
        
        // Format date display
        let dateDisplay = '';
        if (booking.booking_date && booking.booking_date !== '0000-00-00') {
          dateDisplay = new Date(booking.booking_date).toLocaleDateString();
        }

        // Create comprehensive HTML content
        let content = `
          <div class="text-left space-y-6">
            <!-- Booking Header -->
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
              <h3 class="text-xl font-bold text-green-800 mb-2">${type.charAt(0).toUpperCase() + type.slice(1)} Booking #${booking.id}</h3>
              <p class="text-green-700 text-sm">${type.charAt(0).toUpperCase() + type.slice(1)} Reservation</p>
            </div>
            
            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <!-- Left Column: Booking Information -->
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                  </svg>
                  Booking Information
                </h4>
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Booking ID:</span>
                    <span class="text-gray-900">#${booking.id}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Date:</span>
                    <span class="text-gray-900">${dateDisplay || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Type:</span>
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">${type.charAt(0).toUpperCase() + type.slice(1)}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Status:</span>
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${
                      booking.status === 'Approved' ? 'bg-green-100 text-green-700' : 
                      booking.status === 'Pending' ? 'bg-yellow-100 text-yellow-800' :
                      booking.status === 'Rejected' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700'
                    }">${booking.status || 'Not specified'}</span>
                  </div>
                </div>
              </div>

              <!-- Right Column: Requester Information -->
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                  </svg>
                  Requester Information
                </h4>
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Name:</span>
                    <span class="text-gray-900">${booking.requester || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Role:</span>
                    <span class="text-gray-900">${booking.role || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Department:</span>
                    <span class="text-gray-900">${booking.department || 'Not specified'}</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Item Information -->
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
                ${type.charAt(0).toUpperCase() + type.slice(1)} Details
              </h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="flex justify-between">
                  <span class="font-medium text-gray-600">Item:</span>
                  <span class="text-gray-900">${booking.item_name || 'Not specified'}</span>
                </div>
                ${booking.quantity ? `
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Quantity:</span>
                    <span class="text-gray-900">${booking.quantity}</span>
                  </div>
                ` : ''}
                ${booking.purpose ? `
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Purpose:</span>
                    <span class="text-gray-900">${booking.purpose}</span>
                  </div>
                ` : ''}
              </div>
            </div>
          </div>
        `;

        Swal.fire({
          title: `${type.charAt(0).toUpperCase() + type.slice(1)} Booking Details`,
          html: content,
          width: '900px',
          showCloseButton: true,
          showConfirmButton: false,
          customClass: {
            popup: 'text-left'
          }
        });
      } else {
        Swal.fire('Error', 'Failed to load booking details', 'error');
      }
    })
    .catch(error => {
      console.error('Error:', error);
      Swal.fire('Error', 'Failed to load booking details', 'error');
    });
}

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
    {name: "tab", value: "<?= $currentTab ?>"},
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

// Initialize Lucide icons
lucide.createIcons();
</script>

<script src="https://unpkg.com/lucide@latest"></script>
</body>
</html>
