<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | Manage Returns</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style> body { font-family: 'Poppins', sans-serif; } </style>
</head>
<body class="bg-gray-50 flex min-h-screen">
<?php include 'sidebar.php'; ?>
<main class="flex-1 bg-gray-100 min-h-screen">
  <div class="p-5 bg-white border-b border-gray-200">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">Manage Returns</h1>
        <p class="text-gray-600 text-sm mt-1">Showing equipment with active borrowed bookings. Use Overdue to review late returns.</p>
      </div>
      <div class="flex items-center gap-2">
        <input id="equipmentSearch" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Search equipment by name..." />
        <select id="typeFilter" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
          <option value="">All Types</option>
          <option value="Basic">Basic</option>
          <option value="Advanced">Advanced</option>
        </select>
        <button id="applySearch" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700 transition-colors">Apply</button>
      </div>
    </div>
    <div class="mt-3 flex items-center gap-2">
      <button id="tabAll" class="px-4 py-2 rounded-lg bg-green-700 text-white text-sm font-semibold transition">All</button>
      <button id="tabOverdue" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-semibold transition hover:bg-gray-300">Overdue</button>
      <span class="text-gray-500 text-sm" title="Overdue means approved & borrowed beyond due date, not yet returned.">?</span>
    </div>
  </div>
  <div class="p-5 bg-gray-100">
    <div id="list"></div>
  </div>
</main>
<div id="returnModalContainer" class="hidden"></div>
<script>
let sortBy = 'name';
let sortDir = 'asc';

function sortItems(items){
  const dir = sortDir === 'asc' ? 1 : -1;
  return items.slice().sort((a,b)=>{
    const va = (a[sortBy] ?? '').toString().toLowerCase();
    const vb = (b[sortBy] ?? '').toString().toLowerCase();
    if (!isNaN(va) && !isNaN(vb)) return (Number(va) - Number(vb)) * dir;
    require_once __DIR__ . '/../includes/db_connect.php';
    if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
        header('Location: ../login.php');
        exit();
    }

    // Handle admin actions: reject or complete a return
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['booking_id'])) {
        $action = $_POST['action'];
        $booking_id = intval($_POST['booking_id']);

        if ($booking_id <= 0) {
            $_SESSION['error'] = 'Invalid booking id';
            header('Location: manage_returns.php');
            exit();
        }

        if ($action === 'complete') {
            // Mark booking as returned/completed
            $stmt = $conn->prepare("UPDATE equipment_bookings SET returned_at = NOW(), equipment_status = 'Returned', status = 'Completed', updated_at = NOW() WHERE id = ?");
            $stmt->bind_param('i', $booking_id);
            $ok = $stmt->execute();
            $stmt->close();

            if ($ok) {
                $_SESSION['success'] = "Return processed for booking #{$booking_id}";
            } else {
                $_SESSION['error'] = "Failed to mark booking #{$booking_id} as returned";
            }
            header('Location: manage_returns.php');
            exit();

        } elseif ($action === 'reject') {
            $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';
            // Set equipment_status back to Borrowed (or keep as Borrowed) and store rejection reason if column exists
            // Many installations include `rejection_reason` column on bookings; attempt to update it if present
            $updated = false;
            // Try to update both equipment_status and rejection_reason (if available)
            $check = $conn->query("SHOW COLUMNS FROM equipment_bookings LIKE 'rejection_reason'");
            if ($check && $check->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE equipment_bookings SET equipment_status = 'Borrowed', updated_at = NOW(), rejection_reason = ? WHERE id = ?");
                $stmt->bind_param('si', $reason, $booking_id);
                $updated = $stmt->execute();
                $stmt->close();
            } else {
                $stmt = $conn->prepare("UPDATE equipment_bookings SET equipment_status = 'Borrowed', updated_at = NOW() WHERE id = ?");
                $stmt->bind_param('i', $booking_id);
                $updated = $stmt->execute();
                $stmt->close();
            }

            if ($updated) {
                $_SESSION['success'] = "Return rejected for booking #{$booking_id}";
            } else {
                $_SESSION['error'] = "Failed to reject return for booking #{$booking_id}";
            }
            header('Location: manage_returns.php');
            exit();
        }
    }

    // Display page: list pending/complete return requests (derive from equipment_bookings)
    $tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';
    if (!in_array($tab, ['pending','completed','all'])) $tab = 'pending';

    $where = "b.returned_at IS NULL AND b.status IN ('Approved','Borrowed','Ongoing') AND (b.equipment_status = 'Borrowed' OR b.equipment_status = 'Pending Return' OR b.equipment_status IS NULL)";
    if ($tab === 'completed') {
        $where = "b.returned_at IS NOT NULL OR b.status = 'Completed'";
    } elseif ($tab === 'all') {
        $where = "1=1";
    }

    $sql = "SELECT b.id AS booking_id, b.equipment_id, b.quantity, b.return_time, b.returned_at, b.equipment_status, b.status, b.created_at, e.name AS equipment_name, u.id AS user_id, u.username, u.role AS user_role, CONCAT(u.fname,' ',u.lname) AS user_fullname FROM equipment_bookings b JOIN equipment e ON b.equipment_id = e.id JOIN users u ON b.user_id = u.id WHERE {$where} ORDER BY b.created_at DESC";
    $res = $conn->query($sql);
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Returns</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body{font-family:Inter,ui-sans-serif,system-ui,-apple-system,'Poppins',sans-serif}</style>
    </head>
    <body class="bg-gray-50 min-h-screen">
    <?php include 'sidebar.php'; ?>
    <main class="p-6">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h1 class="text-2xl font-bold text-green-700">Manage Returns</h1>
          <p class="text-sm text-gray-600">List of equipment return requests and borrowed bookings awaiting processing.</p>
        </div>
        <div class="space-x-2">
          <a href="manage_returns.php?tab=pending" class="px-3 py-2 rounded-lg <?= $tab==='pending'?'bg-green-700 text-white':'bg-gray-200 text-gray-700' ?>">Pending</a>
          <a href="manage_returns.php?tab=completed" class="px-3 py-2 rounded-lg <?= $tab==='completed'?'bg-green-700 text-white':'bg-gray-200 text-gray-700' ?>">Completed</a>
          <a href="manage_returns.php?tab=all" class="px-3 py-2 rounded-lg <?= $tab==='all'?'bg-green-700 text-white':'bg-gray-200 text-gray-700' ?>">All</a>
        </div>
      </div>

      <?php if (isset($_SESSION['success'])): ?>
        <div class="mb-4 px-4 py-2 bg-green-100 text-green-700 rounded"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
      <?php endif; ?>
      <?php if (isset($_SESSION['error'])): ?>
        <div class="mb-4 px-4 py-2 bg-red-100 text-red-700 rounded"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
      <?php endif; ?>

      <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="min-w-full text-sm border-collapse">
          <thead class="bg-green-700 text-white">
            <tr>
              <th class="px-4 py-3 text-left">Request ID</th>
              <th class="px-4 py-3 text-left">Booking Ref</th>
              <th class="px-4 py-3 text-left">User</th>
              <th class="px-4 py-3 text-left">User Type</th>
              <th class="px-4 py-3 text-left">Equipment</th>
              <th class="px-4 py-3 text-left">Qty</th>
              <th class="px-4 py-3 text-left">Return Date/Time</th>
              <th class="px-4 py-3 text-left">Status</th>
              <th class="px-4 py-3 text-left">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <?php if (count($rows) === 0): ?>
              <tr><td colspan="9" class="p-6 text-center text-gray-500">No returns found.</td></tr>
            <?php else: foreach ($rows as $r):
                $status = 'Pending';
                if (!empty($r['returned_at']) || strtolower($r['status']) === 'completed') $status = 'Completed';
            ?>
            <tr>
              <td class="px-4 py-3">#<?= htmlspecialchars($r['booking_id']) ?></td>
              <td class="px-4 py-3">BK-<?= htmlspecialchars($r['booking_id']) ?></td>
              <td class="px-4 py-3"><?= htmlspecialchars($r['user_fullname'] ?: $r['username']) ?></td>
              <td class="px-4 py-3"><?= htmlspecialchars(ucfirst($r['user_role'] ?? 'user')) ?></td>
              <td class="px-4 py-3"><?= htmlspecialchars($r['equipment_name']) ?></td>
              <td class="px-4 py-3"><?= htmlspecialchars($r['quantity'] ?? 1) ?></td>
              <td class="px-4 py-3"><?= htmlspecialchars(($r['return_time'] && $r['return_time'] !== '0000-00-00 00:00:00') ? $r['return_time'] : ($r['to_date'] ?? '')) ?></td>
              <td class="px-4 py-3"><span class="px-2 py-1 rounded <?= $status==='Completed'?'bg-green-100 text-green-700':'bg-yellow-100 text-yellow-700' ?>"><?= $status ?></span></td>
              <td class="px-4 py-3">
                <?php if ($status !== 'Completed'): ?>
                  <form method="post" style="display:inline-block;margin-right:.4rem;">
                    <input type="hidden" name="booking_id" value="<?= htmlspecialchars($r['booking_id']) ?>">
                    <input type="hidden" name="action" value="complete">
                    <button type="submit" class="px-3 py-1 bg-green-600 text-white rounded">Mark Completed</button>
                  </form>
                  <button onclick="document.getElementById('rej-frm-<?= $r['booking_id'] ?>').classList.toggle('hidden')" class="px-3 py-1 bg-red-600 text-white rounded">Reject</button>
                  <form id="rej-frm-<?= $r['booking_id'] ?>" method="post" class="hidden mt-2">
                    <input type="hidden" name="booking_id" value="<?= htmlspecialchars($r['booking_id']) ?>">
                    <input type="hidden" name="action" value="reject">
                    <input type="text" name="reason" placeholder="Rejection reason (optional)" class="border rounded px-2 py-1 text-sm w-56">
                    <button type="submit" class="px-3 py-1 bg-gray-700 text-white rounded ml-2">Submit</button>
                  </form>
                <?php else: ?>
                  <span class="text-gray-500">—</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </main>
    </body>
    </html>
        }
      }
      let timeDisplay = '';
      if (booking.start_time && booking.start_time !== '00:00:00') {
        timeDisplay = booking.start_time.substring(0,5);
        if (booking.end_time && booking.end_time !== '00:00:00') timeDisplay += ' - ' + booking.end_time.substring(0,5);
      }

      // Compute condition / return info similar to walk-in modal
      const historyStatuses = ['completed','deleted','canceled','cancelled','returned'];
      const statusNorm = (booking.status||'').toString().trim().toLowerCase();
      const isHistory = historyStatuses.includes(statusNorm);
      let condition = booking.equipment_status || 'Good';
      let returnTimeDisplay = 'N/A';
      let parsedReturnTime = null;
      const rawReturn = (booking.return_time || booking.returned_at || '').toString().trim();
      if (rawReturn && rawReturn !== '0000-00-00 00:00:00') {
        const timeOnly = /^\d{1,2}:\d{2}(:\d{2})?$/.test(rawReturn);
        let parseString = rawReturn;
        if (timeOnly) {
          const datePart = (booking.to_date && booking.to_date !== '0000-00-00') ? booking.to_date : ((booking.from_date && booking.from_date !== '0000-00-00') ? booking.from_date : new Date().toISOString().slice(0,10));
          parseString = datePart + ' ' + rawReturn;
        }
        const iso = parseString.replace(' ', 'T');
        const rtms = Date.parse(iso);
        if (!isNaN(rtms)) { parsedReturnTime = new Date(rtms); returnTimeDisplay = parsedReturnTime.toLocaleString(); }
      }
      let dueDateTime = null;
      if (booking.to_date && booking.to_date !== '0000-00-00') {
        const t = (booking.end_time && booking.end_time !== '00:00:00') ? booking.end_time.substring(0,5) : '23:59';
        dueDateTime = new Date(booking.to_date + 'T' + t + ':00');
      } else if (booking.from_date) {
        const t = (booking.end_time && booking.end_time !== '00:00:00') ? booking.end_time.substring(0,5) : '23:59';
        dueDateTime = new Date(booking.from_date + 'T' + t + ':00');
      }
      let returnStatusLabel = 'Not Returned';
      if (parsedReturnTime && dueDateTime) {
        returnStatusLabel = parsedReturnTime.getTime() <= dueDateTime.getTime() ? 'On Time' : 'Overdue';
      } else if (parsedReturnTime) { returnStatusLabel = 'Returned'; }

      // Build HTML same as Equipment Booking Details
      let content = `
        <div class="text-left space-y-6">
          <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
            <h3 class="text-xl font-bold text-green-800 mb-2">${(booking.booking_type && booking.booking_type.toString().toLowerCase()==='facility') ? 'Facility' : 'Equipment'} Booking #${booking.id}</h3>
            <p class="text-green-700 text-sm">${(booking.booking_type && booking.booking_type.toString().toLowerCase()==='facility') ? 'Facility Reservation' : 'Equipment Reservation'}</p>
          </div>
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">Booking Information</h4>
              <div class="space-y-3 text-sm">
                <div class="flex justify-between"><span class="font-medium text-gray-600">Booking ID:</span><span class="text-gray-900">#${booking.id}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Date:</span><span class="text-gray-900">${dateDisplay || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Time:</span><span class="text-gray-900">${timeDisplay || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Type:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${booking.booking_type && booking.booking_type.toString().toLowerCase()==='facility' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'}">${booking.booking_type || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Status:</span><span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${booking.status === 'Approved' ? 'bg-green-100 text-green-700' : booking.status === 'Pending' ? 'bg-yellow-100 text-yellow-800' : booking.status === 'Rejected' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700'}">${booking.status || 'Not specified'}</span></div>
              </div>
            </div>
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">Requester Information</h4>
              <div class="space-y-3 text-sm">
                <div class="flex justify-between"><span class="font-medium text-gray-600">Name:</span><span class="text-gray-900">${booking.requester || booking.fname+' '+(booking.lname||'') || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Role:</span><span class="text-gray-900">${booking.role || 'Not specified'}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Department:</span><span class="text-gray-900">${booking.department || 'Not specified'}</span></div>
              </div>
            </div>
          </div>
          <div class="bg-white rounded-lg border border-gray-200 p-4">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">${(booking.booking_type && booking.booking_type.toString().toLowerCase()==='facility') ? 'Facility Details' : 'Equipment Details'}</h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="flex justify-between"><span class="font-medium text-gray-600">Item:</span><span class="text-gray-900">${booking.item_name || booking.name || 'Not specified'}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Type:</span><span class="text-gray-900">${booking.equipment_type || booking.type || 'Not specified'}</span></div>
              <div class="flex justify-between"><span class="font-medium text-gray-600">Quantity:</span><span class="text-gray-900">${booking.quantity || '1'}</span></div>
              ${( (booking.return_time || booking.returned_at) || isHistory) ? `
                <div class="flex justify-between"><span class="font-medium text-gray-600">Condition:</span><span class="text-gray-900">${condition}</span></div>
                <div class="flex justify-between"><span class="font-medium text-gray-600">Return Time:</span><span class="text-gray-900">${returnTimeDisplay} • ${returnStatusLabel}</span></div>
              ` : ''}
              ${booking.purpose ? `
                <div class="flex justify-between"><span class="font-medium text-gray-600">Purpose:</span><span class="text-gray-900">${booking.purpose}</span></div>
              ` : ''}
            </div>
          </div>
        </div>
      `;

      // Wider modal so texts fit
      Swal.fire({ title: 'Booking Details', html: content, width: '1000px', showCloseButton: true, showConfirmButton: false, customClass: { popup: 'text-left' } });
    })
    .catch(err => { console.error('Failed to load booking', err); Swal.fire('Error','Failed to load booking details','error'); });
}
</script>
</body>
</html>



