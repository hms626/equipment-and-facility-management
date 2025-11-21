<?php
session_start();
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
        // Attempt to store rejection_reason if column exists
        $updated = false;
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
<body class="bg-gray-50 flex min-h-screen">
<?php include 'sidebar.php'; ?>
<main class="flex-1 bg-gray-100 min-h-screen p-6">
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
              <button type="button" class="px-3 py-1 bg-blue-600 text-white rounded view-btn" data-json="<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>">View</button>
              <form method="post" style="display:inline-block;margin-right:.4rem;margin-left:.5rem;">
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

<script>
document.addEventListener('DOMContentLoaded', function(){
  if (!window.Swal) return;
  document.querySelectorAll('.view-btn').forEach(function(btn){
    btn.addEventListener('click', function(){
      const raw = this.getAttribute('data-json');
      let booking = {};
      try { booking = JSON.parse(raw); } catch(e){ console.error(e); Swal.fire('Error','Unable to load details','error'); return; }
      const html = `
        <div class="text-sm text-left space-y-2">
          <div><strong>Booking:</strong> BK-${booking.booking_id}</div>
          <div><strong>User:</strong> ${booking.user_fullname || booking.username}</div>
          <div><strong>User Type:</strong> ${booking.user_role || 'N/A'}</div>
          <div><strong>Equipment:</strong> ${booking.equipment_name || 'N/A'}</div>
          <div><strong>Quantity:</strong> ${booking.quantity || 1}</div>
          <div><strong>Return Date/Time:</strong> ${booking.return_time || booking.returned_at || booking.to_date || 'N/A'}</div>
          <div><strong>Status:</strong> ${booking.status || 'N/A'}</div>
        </div>
      `;
      Swal.fire({ title: 'Return Request Details', html: html, width: 800, showCloseButton: true, showConfirmButton: false });
    });
  });
});
</script>




