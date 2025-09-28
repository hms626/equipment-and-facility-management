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
    $stmt = $conn->prepare("DELETE FROM equipment_bookings WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['success'] = "Equipment booking deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete equipment booking.";
    }
    $stmt->close();
    header("Location: equipment_bookings.php");
    exit();
}

// --- FETCH EQUIPMENT BOOKINGS ---
$limit  = 10;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Count total rows
$countSql = "SELECT COUNT(*) AS total FROM equipment_bookings";
$countResult = $conn->query($countSql);
$totalRows   = $countResult->fetch_assoc()['total'];
$totalPages  = ceil($totalRows / $limit);

// --- FETCH EQUIPMENT BOOKINGS WITH ITEM NAMES ---
$sql = "
    SELECT eb.*,
           CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester,
           u.role,
           u.department,
           e.name AS item_name,
           e.equipment_type
    FROM equipment_bookings eb
    JOIN users u ON eb.user_id = u.id
    JOIN equipment e ON eb.equipment_id = e.id
    ORDER BY eb.created_at DESC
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
<title>EFMS | Equipment Bookings</title>
<link rel="icon" type="image/png" href="../../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>body{font-family:'Poppins',sans-serif;}</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include '../sidebar.php'; ?>

<main class="flex-1 p-6">
  <!-- Header Bar -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">Equipment Bookings</h1>
        <p class="text-gray-600 text-sm mt-1">Manage equipment reservations and approvals</p>
      </div>
      <div class="flex items-center gap-3">
        <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
          </svg>
          Refresh
        </button>
        <a href="../functions/add-booking.php" 
           class="bg-green-700 hover:bg-green-800 text-white px-4 py-2 rounded-lg font-medium transition flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
          </svg>
          Add Booking
        </a>
      </div>
    </div>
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
          <th class="p-3 text-left">Start Date</th>
          <th class="p-3 text-left">End Date</th>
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
            $booking_type = 'Equipment';
            $purpose      = !empty($row['purpose']) ? htmlspecialchars($row['purpose']) : '';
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
  <td class="p-3"><?= $from_date ?></td>
  <td class="p-3"><?= $to_date ?></td>
  <td class="p-3"><?= $start_time ?></td>
  <td class="p-3"><?= $end_time ?></td>
  <td class="p-3">
    <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $statusClass ?>"><?= $status ?></span>
  </td>
  <td class="p-3">
    <div class="flex gap-2">
      <button
        onclick="viewEquipmentBooking(<?= (int)$row['id'] ?>)"
        class="px-3 py-1 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm"
      >
        View
      </button>
      <button
        onclick="confirmDelete(<?= (int)$row['id'] ?>)"
        class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
      >
        Delete
      </button>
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

function viewEquipmentBooking(id) {
  // Fetch booking details via AJAX
  fetch(`../functions/get_equipment_booking.php?id=${id}`)
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        const booking = data.booking;
        
        // Format date display
        let dateDisplay = '';
        if (booking.from_date && booking.from_date !== '0000-00-00') {
          dateDisplay = new Date(booking.from_date).toLocaleDateString();
          if (booking.to_date && booking.to_date !== '0000-00-00' && booking.to_date !== booking.from_date) {
            dateDisplay += ' - ' + new Date(booking.to_date).toLocaleDateString();
          }
        }

        // Format time display
        let timeDisplay = '';
        if (booking.start_time && booking.start_time !== '00:00:00') {
          timeDisplay = booking.start_time.substring(0, 5);
          if (booking.end_time && booking.end_time !== '00:00:00') {
            timeDisplay += ' - ' + booking.end_time.substring(0, 5);
          }
        }

        // Create comprehensive HTML content
        let content = `
          <div class="text-left space-y-6">
            <!-- Booking Header -->
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
              <h3 class="text-xl font-bold text-green-800 mb-2">Equipment Booking #${booking.id}</h3>
              <p class="text-green-700 text-sm">Equipment Reservation</p>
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
                    <span class="font-medium text-gray-600">Time:</span>
                    <span class="text-gray-900">${timeDisplay || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Type:</span>
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">Equipment</span>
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

            <!-- Equipment Information -->
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
                Equipment Details
              </h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="flex justify-between">
                  <span class="font-medium text-gray-600">Item:</span>
                  <span class="text-gray-900">${booking.item_name || 'Not specified'}</span>
                </div>
                <div class="flex justify-between">
                  <span class="font-medium text-gray-600">Type:</span>
                  <span class="text-gray-900">${booking.equipment_type || 'Not specified'}</span>
                </div>
                <div class="flex justify-between">
                  <span class="font-medium text-gray-600">Quantity:</span>
                  <span class="text-gray-900">${booking.quantity || '1'}</span>
                </div>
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
          title: 'Equipment Booking Details',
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
