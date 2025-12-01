<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['admin']);

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $request_id = (int)($_POST['request_id'] ?? 0);
    
    if ($action === 'approve' && $request_id > 0) {
        // Get request details
        $stmt = $conn->prepare("SELECT prr.*, u.fname, u.mname, u.lname, u.email FROM password_reset_requests prr 
                               INNER JOIN users u ON prr.user_id = u.id 
                               WHERE prr.id = ? AND prr.status = 'pending' LIMIT 1");
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $request = $result->fetch_assoc();
            $stmt->close();
            
            // Generate temporary password
            $tempPassword = bin2hex(random_bytes(8)); // 16 character random password
            $hashedPassword = password_hash($tempPassword, PASSWORD_DEFAULT);
            
            // Update user password
            $updateStmt = $conn->prepare("UPDATE users SET password = ?, password_changed_at = NULL WHERE id = ?");
            $updateStmt->bind_param("si", $hashedPassword, $request['user_id']);
            $updateStmt->execute();
            $updateStmt->close();
            
            // Mark request as approved
            $admin_id = $_SESSION['user_id'] ?? null;
            $updateReqStmt = $conn->prepare("UPDATE password_reset_requests SET status = 'approved', processed_by = ?, processed_at = NOW() WHERE id = ?");
            $updateReqStmt->bind_param("ii", $admin_id, $request_id);
            $updateReqStmt->execute();
            $updateReqStmt->close();
            
            // Send email to user with new password
            require_once __DIR__ . '/../includes/email_functions.php';
            $fullName = trim($request['fname'] . ' ' . ($request['mname'] ?? '') . ' ' . $request['lname']);
            $emailBody = getPasswordResetEmailBody($fullName, $request['username'], $tempPassword);
            sendEmailNotification($request['email'], $fullName, "Your Password Has Been Reset", $emailBody);
            
            $_SESSION['success'] = "Password reset approved. Temporary password sent to user's email.";
        } else {
            $_SESSION['error'] = "Request not found or already processed.";
        }
    } elseif ($action === 'reject' && $request_id > 0) {
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        $admin_id = $_SESSION['user_id'] ?? null;

        // Get request details so we can email the user about the rejection
        $stmt = $conn->prepare("SELECT prr.*, u.fname, u.mname, u.lname, u.email 
                                FROM password_reset_requests prr 
                                INNER JOIN users u ON prr.user_id = u.id 
                                WHERE prr.id = ? AND prr.status = 'pending' 
                                LIMIT 1");
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $request = $result->fetch_assoc();
            $stmt->close();

            $updateStmt = $conn->prepare("UPDATE password_reset_requests 
                                          SET status = 'rejected', processed_by = ?, processed_at = NOW(), admin_notes = ? 
                                          WHERE id = ? AND status = 'pending'");
            $updateStmt->bind_param("isi", $admin_id, $admin_notes, $request_id);
            $updateStmt->execute();
            $updateStmt->close();

            // Send rejection email notification to user
            require_once __DIR__ . '/../includes/email_functions.php';
            $fullName = trim($request['fname'] . ' ' . ($request['mname'] ?? '') . ' ' . $request['lname']);
            $emailBody = getPasswordResetRejectedEmailBody($fullName, $request['username'], $admin_notes);
            if (!empty($request['email'])) {
                sendEmailNotification($request['email'], $fullName, "Your Password Reset Request Was Not Approved", $emailBody);
            }

            $_SESSION['success'] = "Password reset request rejected and user notified via email.";
        } else {
            $stmt->close();
            $_SESSION['error'] = "Request not found or already processed.";
        }
    }
    
    header("Location: password_reset_requests.php");
    exit();
}

// Get filter status
$filter = $_GET['status'] ?? 'all';
$statusFilter = '';
if ($filter === 'pending') {
    $statusFilter = "WHERE prr.status = 'pending'";
} elseif ($filter === 'compromised') {
    $statusFilter = "WHERE prr.status = 'compromised'";
} elseif ($filter === 'approved') {
    $statusFilter = "WHERE prr.status = 'approved'";
} elseif ($filter === 'rejected') {
    $statusFilter = "WHERE prr.status = 'rejected'";
}

// Get counts
$pendingResult = $conn->query("SELECT COUNT(*) as count FROM password_reset_requests WHERE status = 'pending'");
$pendingCount = $pendingResult ? $pendingResult->fetch_assoc()['count'] : 0;

$compromisedResult = $conn->query("SELECT COUNT(*) as count FROM password_reset_requests WHERE status = 'compromised'");
$compromisedCount = $compromisedResult ? $compromisedResult->fetch_assoc()['count'] : 0;

$approvedResult = $conn->query("SELECT COUNT(*) as count FROM password_reset_requests WHERE status = 'approved'");
$approvedCount = $approvedResult ? $approvedResult->fetch_assoc()['count'] : 0;

$rejectedResult = $conn->query("SELECT COUNT(*) as count FROM password_reset_requests WHERE status = 'rejected'");
$rejectedCount = $rejectedResult ? $rejectedResult->fetch_assoc()['count'] : 0;

$allResult = $conn->query("SELECT COUNT(*) as count FROM password_reset_requests");
$allCount = $allResult ? $allResult->fetch_assoc()['count'] : 0;

// Get requests
$query = "SELECT prr.*, 
                 CONCAT(u.fname, ' ', COALESCE(u.mname, ''), ' ', u.lname) AS fullname,
                 u.role,
                 u.email as user_email,
                 CONCAT(admin.fname, ' ', COALESCE(admin.mname, ''), ' ', admin.lname) AS processed_by_name
          FROM password_reset_requests prr
          INNER JOIN users u ON prr.user_id = u.id
          LEFT JOIN users admin ON prr.processed_by = admin.id
          $statusFilter
          ORDER BY prr.created_at DESC";
$requests = $conn->query($query);
if (!$requests) {
    error_log("Error fetching password reset requests: " . $conn->error);
    $requests = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Password Reset Requests | EFMS Admin</title>
  <link rel="icon" type="image/png" href="../assets/logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Poppins', sans-serif; }
    .tab-button { transition: all 0.2s; }
    .tab-button.active { border-bottom: 3px solid #059669; }
  </style>
</head>
<body class="bg-gray-50 flex min-h-screen">
    
    <?php include 'sidebar.php'; ?>

<main class="bg-gray-100 min-h-screen p-6 w-full">
    <!-- Header Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 m-5 mb-0">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-green-700">Password Reset Requests</h1>
                <p class="text-gray-600 text-sm mt-1">Manage and review password reset requests from users</p>
            </div>
            <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="m-5 mb-0 p-4 bg-green-50 border border-green-200 rounded-lg text-green-700">
            <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="m-5 mb-0 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700">
            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 m-5 mb-0">
        <div class="flex border-b border-gray-200 overflow-x-auto">
            <a href="?status=all" class="tab-button px-6 py-4 font-semibold text-gray-600 hover:text-gray-900 <?= $filter === 'all' ? 'active text-green-600' : '' ?>">
                All <span class="ml-2 px-2 py-1 bg-gray-100 rounded-full text-xs"><?= $allCount ?></span>
            </a>
            <a href="?status=pending" class="tab-button px-6 py-4 font-semibold text-gray-600 hover:text-gray-900 <?= $filter === 'pending' ? 'active text-green-600' : '' ?>">
                Pending <span class="ml-2 px-2 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs"><?= $pendingCount ?></span>
            </a>
            <a href="?status=compromised" class="tab-button px-6 py-4 font-semibold text-gray-600 hover:text-gray-900 <?= $filter === 'compromised' ? 'active text-red-600' : '' ?>">
                Compromised <span class="ml-2 px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs"><?= $compromisedCount ?></span>
            </a>
            <a href="?status=approved" class="tab-button px-6 py-4 font-semibold text-gray-600 hover:text-gray-900 <?= $filter === 'approved' ? 'active text-green-600' : '' ?>">
                Approved <span class="ml-2 px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs"><?= $approvedCount ?></span>
            </a>
            <a href="?status=rejected" class="tab-button px-6 py-4 font-semibold text-gray-600 hover:text-gray-900 <?= $filter === 'rejected' ? 'active text-gray-600' : '' ?>">
                Rejected <span class="ml-2 px-2 py-1 bg-gray-100 rounded-full text-xs"><?= $rejectedCount ?></span>
            </a>
        </div>
    </div>

    <!-- Requests Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 m-5">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Request ID</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">User</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Username</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Reason</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Requested</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if ($requests !== false && $requests->num_rows > 0): ?>
                        <?php while ($request = $requests->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">#<?= $request['id'] ?></td>
                                <td class="px-6 py-4 text-sm">
                                    <div><?= htmlspecialchars($request['fullname']) ?></div>
                                    <div class="text-xs text-gray-500 capitalize"><?= htmlspecialchars($request['role']) ?></div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($request['username']) ?></td>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($request['email']) ?></td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= htmlspecialchars($request['reason'] ?: 'No reason provided') ?>
                                    <?php if ($request['admin_notified']): ?>
                                        <span class="ml-2 px-2 py-1 bg-red-100 text-red-800 rounded text-xs">Security Alert: User Notified Admin</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php
                                    $statusColors = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'compromised' => 'bg-red-100 text-red-800',
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected' => 'bg-gray-100 text-gray-800'
                                    ];
                                    $statusColor = $statusColors[$request['status']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $statusColor ?>">
                                        <?= ucfirst($request['status']) ?>
                                    </span>
                                    <?php if (!empty($request['user_confirmed'])): ?>
                                        <div class="mt-1 text-[11px] inline-flex items-center px-2 py-0.5 rounded-full bg-green-50 text-green-700 border border-green-200">
                                            <span class="w-3 h-3 inline-flex items-center justify-center mr-1">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.707a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293A1 1 0 006.293 10.707l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                </svg>
                                            </span>
                                            User confirmed via email
                                        </div>
                                    <?php else: ?>
                                        <div class="mt-1 text-[11px] text-yellow-700 bg-yellow-50 border border-yellow-200 px-2 py-0.5 rounded-full inline-block">
                                            Awaiting user email confirmation
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?= date('M d, Y H:i', strtotime($request['created_at'])) ?>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <?php if ($request['status'] === 'pending'): ?>
                                        <div class="flex gap-2">
                                            <?php if (!empty($request['user_confirmed'])): ?>
                                                <button onclick="approveRequest(<?= $request['id'] ?>)" 
                                                        class="px-3 py-1 bg-green-600 text-white rounded hover:bg-green-700 text-xs">
                                                    Approve
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="rejectRequest(<?= $request['id'] ?>)" 
                                                    class="px-3 py-1 bg-red-600 text-white rounded hover:bg-red-700 text-xs">
                                                Reject
                                            </button>
                                        </div>
                                    <?php elseif ($request['status'] === 'compromised'): ?>
                                        <div class="text-xs text-red-700 bg-red-50 border border-red-200 px-3 py-2 rounded">
                                            User reported their email as compromised. Do NOT reset the password unless you have independently verified the user’s identity.
                                        </div>
                                    <?php else: ?>
                                        <?php if ($request['processed_by_name']): ?>
                                            <div class="text-xs text-gray-500">
                                                Processed by: <?= htmlspecialchars($request['processed_by_name']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($request['admin_notes']): ?>
                                            <div class="text-xs text-gray-600 mt-1">
                                                Note: <?= htmlspecialchars($request['admin_notes']) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-2 text-gray-400"></i>
                                <p>No password reset requests found.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<script>
    lucide.createIcons();

    function approveRequest(id) {
        Swal.fire({
            title: 'Approve Password Reset?',
            text: 'This will reset the user\'s password and send them a temporary password via email.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#059669',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, approve',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input type="hidden" name="action" value="approve">
                                 <input type="hidden" name="request_id" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    function rejectRequest(id) {
        Swal.fire({
            title: 'Reject Password Reset?',
            html: '<input id="admin_notes" class="swal2-input" placeholder="Reason for rejection (optional)">',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, reject',
            cancelButtonText: 'Cancel',
            preConfirm: () => {
                return document.getElementById('admin_notes').value;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input type="hidden" name="action" value="reject">
                                 <input type="hidden" name="request_id" value="${id}">
                                 <input type="hidden" name="admin_notes" value="${result.value || ''}">`;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }
</script>

</body>
</html>
