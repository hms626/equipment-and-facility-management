<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['admin']);
date_default_timezone_set('Asia/Manila');

// Handle POST actions (update incident status, add/lift restrictions)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $incident_id = isset($_POST['incident_id']) ? (int)$_POST['incident_id'] : 0;
    $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

    if ($action === 'mark_settled' && $incident_id > 0) {
        // Get user_id from incident before updating
        $stmt = $conn->prepare("SELECT user_id FROM borrowing_incidents WHERE id = ?");
        $stmt->bind_param('i', $incident_id);
        $stmt->execute();
        $incidentRes = $stmt->get_result();
        $incidentRow = $incidentRes->fetch_assoc();
        $incident_user_id = $incidentRow['user_id'] ?? 0;
        $stmt->close();
        
        $stmt = $conn->prepare("UPDATE borrowing_incidents SET status='settled', resolved_at = NOW(), updated_at = NOW() WHERE id = ?");
        $stmt->bind_param('i', $incident_id);
        $stmt->execute();
        $stmt->close();
        // also clear restrictions linked to this incident
        $stmt = $conn->prepare("UPDATE user_restrictions SET active = 0, lifted_at = NOW() WHERE incident_id = ? AND active = 1");
        $stmt->bind_param('i', $incident_id);
        $stmt->execute();
        $stmt->close();
        
        // Create notifications for user
        if ($incident_user_id > 0) {
            require_once __DIR__ . '/../includes/notification_functions.php';
            require_once __DIR__ . '/../includes/email_functions.php';
            
            // Get equipment name for email
            $equipStmt = $conn->prepare("SELECT e.name FROM borrowing_incidents bi LEFT JOIN equipment e ON e.id = bi.item_id WHERE bi.id = ? LIMIT 1");
            $equipStmt->bind_param('i', $incident_id);
            $equipStmt->execute();
            $equipRes = $equipStmt->get_result();
            $equipRow = $equipRes->fetch_assoc();
            $equipment_name = $equipRow['name'] ?? 'Equipment';
            $equipStmt->close();
            
            // Check if notification functions exist
            if (function_exists('createUserNotification')) {
                createUserNotification(
                    $conn,
                    $incident_user_id,
                    'incident_settled',
                    'Incident Settled',
                    "Your incident #{$incident_id} has been marked as settled. Any related restrictions have been lifted.",
                    $incident_id,
                    'incident'
                );
                // Also notify about restriction being lifted
                createUserNotification(
                    $conn,
                    $incident_user_id,
                    'restriction_lifted',
                    'Borrowing Restriction Lifted',
                    "Your borrowing restriction related to incident #{$incident_id} has been lifted. You can now make new bookings.",
                    $incident_id,
                    'restriction'
                );
            }
            
            // Send email notifications
            $userInfo = getUserEmailInfo($conn, $incident_user_id);
            if ($userInfo && !empty($userInfo['email'])) {
                // Email for incident settled
                $emailBody = getIncidentSettledEmailBody($incident_id, $equipment_name);
                sendEmailNotification($userInfo['email'], $userInfo['name'], "Incident Settled - #{$incident_id}", $emailBody);
                
                // Email for restriction lifted
                $restrictionEmailBody = getRestrictionLiftedEmailBody();
                sendEmailNotification($userInfo['email'], $userInfo['name'], "Borrowing Restriction Lifted", $restrictionEmailBody);
            }
        }
        
        $_SESSION['success'] = 'Incident marked as settled and any linked restrictions were lifted.';
        header('Location: incidents.php');
        exit;
    }

    if ($action === 'escalate' && $incident_id > 0 && $user_id > 0) {
        $target = $_POST['escalate_to'] ?? 'none';
        if (!in_array($target, ['student_affairs', 'department_head'], true)) {
            $target = 'student_affairs';
        }
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '') {
            $reason = 'Escalated incident #' . $incident_id;
        }
        // update incident
        $stmt = $conn->prepare("UPDATE borrowing_incidents SET status='escalated', escalated_to=?, restrictions_applied=1, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param('si', $target, $incident_id);
        $stmt->execute();
        $stmt->close();
        // create restriction if none active
        $stmt = $conn->prepare("SELECT id FROM user_restrictions WHERE user_id=? AND active=1 AND restrict_bookings=1 LIMIT 1");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $hasActive = $res && $res->fetch_assoc();
        $stmt->close();
        $restrictionCreated = false;
        if (!$hasActive) {
            $stmt = $conn->prepare("INSERT INTO user_restrictions (user_id, active, reason, source, incident_id, restrict_bookings, created_at) VALUES (?, 1, ?, 'incident', ?, 1, NOW())");
            $stmt->bind_param('isi', $user_id, $reason, $incident_id);
            $stmt->execute();
            $stmt->close();
            $restrictionCreated = true;
        }
        
        // Create notifications for user
        require_once __DIR__ . '/../includes/notification_functions.php';
        require_once __DIR__ . '/../includes/email_functions.php';
        
        // Get equipment name for email
        $equipStmt = $conn->prepare("SELECT e.name FROM borrowing_incidents bi LEFT JOIN equipment e ON e.id = bi.item_id WHERE bi.id = ? LIMIT 1");
        $equipStmt->bind_param('i', $incident_id);
        $equipStmt->execute();
        $equipRes = $equipStmt->get_result();
        $equipRow = $equipRes->fetch_assoc();
        $equipment_name = $equipRow['name'] ?? 'Equipment';
        $equipStmt->close();
        
        if (function_exists('createUserNotification')) {
            createUserNotification(
                $conn,
                $user_id,
                'incident_escalated',
                'Incident Escalated',
                "Your incident #{$incident_id} has been escalated to " . ($target === 'student_affairs' ? 'Student Affairs' : 'Department Head') . ". A borrowing restriction has been applied.",
                $incident_id,
                'incident'
            );
            if ($restrictionCreated) {
                createUserNotification(
                    $conn,
                    $user_id,
                    'restriction_applied',
                    'Borrowing Restriction Applied',
                    "A borrowing restriction has been applied: {$reason}",
                    $incident_id,
                    'restriction'
                );
            }
        }
        
        // Send email notifications
        $userInfo = getUserEmailInfo($conn, $user_id);
        if ($userInfo && !empty($userInfo['email'])) {
            // Email for incident escalated
            $emailBody = getIncidentEscalatedEmailBody($incident_id, $equipment_name, $target, $reason);
            sendEmailNotification($userInfo['email'], $userInfo['name'], "Incident Escalated - #{$incident_id}", $emailBody);
            
            // Email for restriction applied
            if ($restrictionCreated) {
                $restrictionEmailBody = getRestrictionAppliedEmailBody($reason);
                sendEmailNotification($userInfo['email'], $userInfo['name'], "Borrowing Restriction Applied", $restrictionEmailBody);
            }
        }
        
        $_SESSION['success'] = 'Incident escalated and restriction applied.';
        header('Location: incidents.php');
        exit;
    }

    if ($action === 'reject_settlement' && $incident_id > 0) {
        $rejection_reason = trim($_POST['rejection_reason'] ?? '');
        if ($rejection_reason === '') {
            $rejection_reason = 'Settlement receipt rejected by admin';
        }
        
        // Get incident details to check current status
        $stmt = $conn->prepare("SELECT user_id, escalated_to, restrictions_applied FROM borrowing_incidents WHERE id = ?");
        $stmt->bind_param('i', $incident_id);
        $stmt->execute();
        $incidentRes = $stmt->get_result();
        $incidentRow = $incidentRes->fetch_assoc();
        $incident_user_id = $incidentRow['user_id'] ?? 0;
        $already_escalated = $incidentRow['escalated_to'] && $incidentRow['escalated_to'] !== 'none';
        $already_restricted = $incidentRow['restrictions_applied'] == 1;
        $stmt->close();
        
        // Check if user already has active restrictions (to prevent redundancy)
        $hasActiveRestriction = false;
        if ($incident_user_id > 0) {
            $checkRestriction = $conn->prepare("SELECT id FROM user_restrictions WHERE user_id = ? AND active = 1 LIMIT 1");
            $checkRestriction->bind_param('i', $incident_user_id);
            $checkRestriction->execute();
            $restrictionRes = $checkRestriction->get_result();
            $hasActiveRestriction = $restrictionRes->num_rows > 0;
            $checkRestriction->close();
        }
        
        // Update incident: set to settlement_rejected, clear settlement_receipt, add rejection reason to notes
        // Don't change escalation or restriction status if already set
        $stmt = $conn->prepare("UPDATE borrowing_incidents SET status='settlement_rejected', settlement_receipt=NULL, notes=CONCAT(COALESCE(notes, ''), IF(notes IS NULL OR notes = '', '', '\n\n'), 'Settlement Rejected: ', ?), updated_at = NOW() WHERE id = ?");
        $stmt->bind_param('si', $rejection_reason, $incident_id);
        $stmt->execute();
        $stmt->close();
        
        // Create notification for user
        if ($incident_user_id > 0) {
            require_once __DIR__ . '/../includes/notification_functions.php';
            require_once __DIR__ . '/../includes/email_functions.php';
            
            // Get equipment name for email
            $equipStmt = $conn->prepare("SELECT e.name FROM borrowing_incidents bi LEFT JOIN equipment e ON e.id = bi.item_id WHERE bi.id = ? LIMIT 1");
            $equipStmt->bind_param('i', $incident_id);
            $equipStmt->execute();
            $equipRes = $equipStmt->get_result();
            $equipRow = $equipRes->fetch_assoc();
            $equipment_name = $equipRow['name'] ?? 'Equipment';
            $equipStmt->close();
            
            if (function_exists('createUserNotification')) {
                createUserNotification(
                    $conn,
                    $incident_user_id,
                    'incident_updated',
                    'Settlement Request Rejected',
                    "Your settlement request for incident #{$incident_id} has been rejected. Reason: {$rejection_reason}. You can submit a new settlement request.",
                    $incident_id,
                    'incident'
                );
            }
            
            // Send email notification
            $userInfo = getUserEmailInfo($conn, $incident_user_id);
            if ($userInfo && !empty($userInfo['email'])) {
                $emailBody = "
                <html>
                <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
                        <h2 style='color: #dc2626;'>Settlement Request Rejected</h2>
                        <p>Dear User,</p>
                        <p>Your settlement request has been rejected:</p>
                        <div style='background: #fef2f2; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #dc2626;'>
                            <p><strong>Incident ID:</strong> #{$incident_id}</p>
                            <p><strong>Equipment:</strong> " . htmlspecialchars($equipment_name) . "</p>
                            <p><strong>Reason:</strong> " . htmlspecialchars($rejection_reason) . "</p>
                        </div>
                        <p>You can submit a new settlement request with a valid receipt through your dashboard.</p>
                        <p>You can view more details in your dashboard under 'Incidents and Restrictions'.</p>
                        <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
                        <p style='font-size: 12px; color: #666;'>This is an automated email from the EFMS System. Please do not reply to this email.</p>
                    </div>
                </body>
                </html>";
                sendEmailNotification($userInfo['email'], $userInfo['name'], "Settlement Request Rejected - #{$incident_id}", $emailBody);
            }
        }
        
        $_SESSION['success'] = 'Settlement request rejected. User can submit a new request.';
        header('Location: incidents.php');
        exit;
    }

    if ($action === 'lift_restriction' && $user_id > 0) {
        // Get incident_id before lifting restriction
        $stmt = $conn->prepare("SELECT incident_id FROM user_restrictions WHERE user_id = ? AND active = 1 LIMIT 1");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $restrictionRow = $res->fetch_assoc();
        $related_incident_id = $restrictionRow['incident_id'] ?? null;
        $stmt->close();
        
        $stmt = $conn->prepare("UPDATE user_restrictions SET active = 0, lifted_at = NOW() WHERE user_id = ? AND active = 1");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $stmt->close();
        
        // Create notification for user
        require_once __DIR__ . '/../includes/notification_functions.php';
        require_once __DIR__ . '/../includes/email_functions.php';
        
        if (function_exists('createUserNotification')) {
            createUserNotification(
                $conn,
                $user_id,
                'restriction_lifted',
                'Borrowing Restriction Lifted',
                "Your borrowing restriction has been lifted. You can now make new bookings.",
                $related_incident_id,
                'restriction'
            );
        }
        
        // Send email notification
        $userInfo = getUserEmailInfo($conn, $user_id);
        if ($userInfo && !empty($userInfo['email'])) {
            $emailBody = getRestrictionLiftedEmailBody();
            sendEmailNotification($userInfo['email'], $userInfo['name'], "Borrowing Restriction Lifted", $emailBody);
        }
        
        $_SESSION['success'] = 'Active restrictions for this user have been lifted.';
        header('Location: incidents.php');
        exit;
    }
}

// Fetch all incidents (for tabs)
$allIncidents = [];
$sql = "
SELECT DISTINCT
  bi.id,
  bi.booking_id,
  bi.booking_type,
  bi.item_id,
  bi.user_id,
  bi.incident_type,
  bi.severity,
  bi.estimated_cost,
  bi.status,
  bi.due_date,
  bi.escalated_to,
  bi.restrictions_applied,
  bi.notes,
  bi.settlement_receipt,
  bi.created_at,
  bi.updated_at,
  u.username,
  u.fullname,
  u.role,
  e.name AS equipment_name,
  f.name AS facility_name
FROM borrowing_incidents bi
LEFT JOIN users u ON u.id = bi.user_id
LEFT JOIN equipment e ON (bi.booking_type = 'equipment' AND e.id = bi.item_id)
LEFT JOIN facilities f ON (bi.booking_type = 'facility' AND f.id = bi.item_id)
ORDER BY bi.created_at DESC
LIMIT 100
";
$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $allIncidents[] = $row;
    }
}

// Separate into ongoing and recent
$ongoingIncidents = array_filter($allIncidents, function($inc) {
    return in_array($inc['status'], ['pending', 'escalated', 'pending_settlement', 'settlement_rejected']);
});
$recentIncidents = $allIncidents; // All incidents for recent tab

// Fetch active restrictions
$restrictions = [];
$res2 = $conn->query("
SELECT ur.id, ur.user_id, ur.reason, ur.source, ur.incident_id, ur.created_at, ur.lifted_at, u.username, u.fullname, u.role
FROM user_restrictions ur
LEFT JOIN users u ON u.id = ur.user_id
WHERE ur.active = 1
ORDER BY ur.created_at DESC
LIMIT 100
");
if ($res2) {
    while ($row = $res2->fetch_assoc()) {
        $restrictions[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Incidents & Restrictions | EFMS</title>
  <link rel="icon" type="image/png" href="../assets/logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Poppins', sans-serif; }
    .badge { padding: 0.15rem 0.5rem; border-radius: 9999px; font-size: 0.7rem; font-weight: 600; }
  </style>
</head>
<body class="bg-gray-50 min-h-screen flex">
<?php include 'sidebar.php'; ?>
<main class="flex-1 p-6">
  <div class="mb-6 bg-white p-6 rounded-xl shadow-sm border">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-rose-700">Incidents & Restrictions</h1>
        <p class="text-sm text-gray-600">Track damaged/lost items and manage borrowing restrictions.</p>
      </div>
    </div>
  </div>

  <?php if (!empty($_SESSION['success'])): ?>
    <div class="mb-4 p-3 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
      <?= htmlspecialchars($_SESSION['success']) ?>
    </div>
    <?php unset($_SESSION['success']); ?>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <section class="lg:col-span-2 bg-white rounded-xl shadow-sm border p-4">
      <!-- Tabs -->
      <div class="flex border-b mb-4">
        <button onclick="showTab('ongoing')" id="tab-ongoing" class="px-4 py-2 font-semibold text-sm border-b-2 border-rose-600 text-rose-600">
          Ongoing Incidents (<?= count($ongoingIncidents) ?>)
        </button>
        <button onclick="showTab('recent')" id="tab-recent" class="px-4 py-2 font-semibold text-sm text-gray-600 hover:text-rose-600">
          Recent Incidents (<?= count($recentIncidents) ?>)
        </button>
      </div>

      <!-- Ongoing Incidents Tab -->
      <div id="content-ongoing" class="tab-content">
        <?php if (empty($ongoingIncidents)): ?>
          <p class="text-sm text-gray-500">No ongoing incidents.</p>
        <?php else: ?>
          <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
              <thead>
                <tr class="border-b text-left text-gray-600">
                  <th class="px-2 py-2">Date</th>
                  <th class="px-2 py-2">User</th>
                  <th class="px-2 py-2">Item</th>
                  <th class="px-2 py-2">Type</th>
                  <th class="px-2 py-2">Status</th>
                  <th class="px-2 py-2">Due</th>
                  <th class="px-2 py-2">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($ongoingIncidents as $row): 
                $itemName = $row['booking_type'] === 'facility'
                  ? ($row['facility_name'] ?? 'Facility #'.$row['item_id'])
                  : ($row['equipment_name'] ?? 'Equipment #'.$row['item_id']);
              ?>
              <tr class="border-b hover:bg-gray-50">
                <td class="px-2 py-2 align-top text-xs text-gray-500">
                  <?= htmlspecialchars(date('Y-m-d', strtotime($row['created_at']))) ?>
                </td>
                <td class="px-2 py-2 align-top">
                  <div class="font-semibold text-gray-800 text-xs"><?= htmlspecialchars($row['fullname'] ?: $row['username'] ?: ('User #'.$row['user_id'])) ?></div>
                  <div class="text-[11px] text-gray-500"><?= htmlspecialchars($row['role'] ?? '') ?></div>
                </td>
                <td class="px-2 py-2 align-top">
                  <div class="text-xs font-medium text-gray-800"><?= htmlspecialchars($itemName) ?></div>
                  <div class="text-[11px] text-gray-500">Booking #<?= (int)$row['booking_id'] ?></div>
                </td>
                <td class="px-2 py-2 align-top">
                  <span class="badge <?= $row['incident_type']==='lost' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' ?>">
                    <?= htmlspecialchars(ucfirst($row['incident_type'])) ?>
                  </span>
                </td>
                <td class="px-2 py-2 align-top">
                  <?php
                    $statusColor = [
                      'pending'   => 'bg-amber-100 text-amber-700',
                      'settled'   => 'bg-emerald-100 text-emerald-700',
                      'escalated' => 'bg-rose-100 text-rose-700',
                      'waived'    => 'bg-slate-100 text-slate-700',
                      'pending_settlement' => 'bg-blue-100 text-blue-700',
                      'settlement_rejected' => 'bg-orange-100 text-orange-700',
                    ][$row['status']] ?? 'bg-gray-100 text-gray-700';
                  ?>
                  <span class="badge <?= $statusColor ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span>
                  <?php if ($row['escalated_to'] && $row['escalated_to'] !== 'none'): ?>
                    <div class="mt-1 text-[11px] text-rose-600">
                      Escalated to <?= $row['escalated_to'] === 'student_affairs' ? 'Student Affairs' : 'Department Head' ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="px-2 py-2 align-top text-xs text-gray-600">
                  <?= $row['due_date'] ? htmlspecialchars($row['due_date']) : '—' ?>
                </td>
                <td class="px-2 py-2 align-top text-xs">
                  <div class="flex flex-col gap-1">
                    <?php if ($row['status'] === 'pending_settlement'): ?>
                      <button onclick="openManageSettlementModal(<?= (int)$row['id'] ?>, <?= (int)$row['user_id'] ?>, '<?= htmlspecialchars($row['settlement_receipt'] ?? '', ENT_QUOTES) ?>')" class="px-2 py-1 rounded bg-blue-600 text-white text-[11px] hover:bg-blue-700">
                        Manage
                      </button>
                    <?php elseif ($row['status'] === 'settlement_rejected'): ?>
                      <p class="text-xs text-orange-600">Rejected - User can resubmit</p>
                    <?php elseif ($row['status'] !== 'settled'): ?>
                      <form method="post" class="inline">
                        <input type="hidden" name="action" value="mark_settled">
                        <input type="hidden" name="incident_id" value="<?= (int)$row['id'] ?>">
                        <button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white text-[11px] hover:bg-emerald-700">
                          Mark Settled
                        </button>
                      </form>
                    <?php endif; ?>
                    <?php if ($row['status'] === 'pending'): ?>
                      <button onclick="openEscalateModal(<?= (int)$row['id'] ?>, <?= (int)$row['user_id'] ?>)" class="px-2 py-1 rounded bg-rose-600 text-white text-[11px] hover:bg-rose-700">
                        Escalate + Restrict
                      </button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <!-- Recent Incidents Tab -->
      <div id="content-recent" class="tab-content hidden">
        <?php if (empty($recentIncidents)): ?>
          <p class="text-sm text-gray-500">No incidents logged yet.</p>
        <?php else: ?>
          <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
              <thead>
                <tr class="border-b text-left text-gray-600">
                  <th class="px-2 py-2">Date</th>
                  <th class="px-2 py-2">User</th>
                  <th class="px-2 py-2">Item</th>
                  <th class="px-2 py-2">Type</th>
                  <th class="px-2 py-2">Status</th>
                  <th class="px-2 py-2">Due</th>
                  <th class="px-2 py-2">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recentIncidents as $row):
                  $itemName = $row['booking_type'] === 'facility'
                    ? ($row['facility_name'] ?? 'Facility #'.$row['item_id'])
                    : ($row['equipment_name'] ?? 'Equipment #'.$row['item_id']);
                ?>
                <tr class="border-b hover:bg-gray-50">
                  <td class="px-2 py-2 align-top text-xs text-gray-500">
                    <?= htmlspecialchars(date('Y-m-d', strtotime($row['created_at']))) ?>
                  </td>
                  <td class="px-2 py-2 align-top">
                    <div class="font-semibold text-gray-800 text-xs"><?= htmlspecialchars($row['fullname'] ?: $row['username'] ?: ('User #'.$row['user_id'])) ?></div>
                    <div class="text-[11px] text-gray-500"><?= htmlspecialchars($row['role'] ?? '') ?></div>
                  </td>
                  <td class="px-2 py-2 align-top">
                    <div class="text-xs font-medium text-gray-800"><?= htmlspecialchars($itemName) ?></div>
                    <div class="text-[11px] text-gray-500">Booking #<?= (int)$row['booking_id'] ?></div>
                  </td>
                  <td class="px-2 py-2 align-top">
                    <span class="badge <?= $row['incident_type']==='lost' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' ?>">
                      <?= htmlspecialchars(ucfirst($row['incident_type'])) ?>
                    </span>
                  </td>
                  <td class="px-2 py-2 align-top">
                    <?php
                      $statusColor = [
                        'pending'   => 'bg-amber-100 text-amber-700',
                        'settled'   => 'bg-emerald-100 text-emerald-700',
                        'escalated' => 'bg-rose-100 text-rose-700',
                        'waived'    => 'bg-slate-100 text-slate-700',
                        'pending_settlement' => 'bg-blue-100 text-blue-700',
                      ][$row['status']] ?? 'bg-gray-100 text-gray-700';
                    ?>
                    <span class="badge <?= $statusColor ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span>
                    <?php if ($row['escalated_to'] && $row['escalated_to'] !== 'none'): ?>
                      <div class="mt-1 text-[11px] text-rose-600">
                        Escalated to <?= $row['escalated_to'] === 'student_affairs' ? 'Student Affairs' : 'Department Head' ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td class="px-2 py-2 align-top text-xs text-gray-600">
                    <?= $row['due_date'] ? htmlspecialchars($row['due_date']) : '—' ?>
                  </td>
                  <td class="px-2 py-2 align-top text-xs">
                    <div class="flex flex-col gap-1">
                      <?php if ($row['status'] === 'pending_settlement'): ?>
                        <button onclick="openManageSettlementModal(<?= (int)$row['id'] ?>, <?= (int)$row['user_id'] ?>, '<?= htmlspecialchars($row['settlement_receipt'] ?? '', ENT_QUOTES) ?>')" class="px-2 py-1 rounded bg-blue-600 text-white text-[11px] hover:bg-blue-700">
                          Manage
                        </button>
                      <?php elseif ($row['status'] === 'settlement_rejected'): ?>
                        <p class="text-xs text-orange-600">Rejected - User can resubmit</p>
                      <?php elseif ($row['status'] !== 'settled'): ?>
                        <form method="post" class="inline">
                          <input type="hidden" name="action" value="mark_settled">
                          <input type="hidden" name="incident_id" value="<?= (int)$row['id'] ?>">
                          <button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white text-[11px] hover:bg-emerald-700">
                            Mark Settled
                          </button>
                        </form>
                      <?php endif; ?>
                      <?php if ($row['status'] === 'pending'): ?>
                        <button onclick="openEscalateModal(<?= (int)$row['id'] ?>, <?= (int)$row['user_id'] ?>)" class="px-2 py-1 rounded bg-rose-600 text-white text-[11px] hover:bg-rose-700">
                          Escalate + Restrict
                        </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section class="bg-white rounded-xl shadow-sm border p-4">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-lg font-semibold text-gray-800">Active Restrictions</h2>
      </div>
      <?php if (empty($restrictions)): ?>
        <p class="text-sm text-gray-500">No active restrictions.</p>
      <?php else: ?>
        <div class="space-y-3 max-h-[420px] overflow-y-auto">
          <?php foreach ($restrictions as $r): ?>
            <div class="border rounded-lg p-3 bg-slate-50">
              <div class="flex items-center justify-between">
                <div>
                  <div class="text-sm font-semibold text-gray-800">
                    <?= htmlspecialchars($r['fullname'] ?: $r['username'] ?: ('User #'.$r['user_id'])) ?>
                  </div>
                  <div class="text-[11px] text-gray-500">
                    Role: <?= htmlspecialchars($r['role'] ?? '') ?>
                  </div>
                </div>
                <span class="badge bg-rose-100 text-rose-700">Restricted</span>
              </div>
              <div class="mt-2 text-xs text-gray-700">
                <?= htmlspecialchars($r['reason']) ?>
              </div>
              <div class="mt-1 text-[11px] text-gray-500">
                Since: <?= htmlspecialchars(date('Y-m-d', strtotime($r['created_at']))) ?>
              </div>
              <form method="post" class="mt-2">
                <input type="hidden" name="action" value="lift_restriction">
                <input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>">
                <button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white text-[11px] hover:bg-emerald-700">
                  Lift Restriction
                </button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- Escalate Modal -->
  <div id="escalateModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-md">
      <h3 class="text-xl font-bold mb-4 text-gray-800">Escalate Incident & Apply Restriction</h3>
      <form method="post" id="escalateForm">
        <input type="hidden" name="action" value="escalate">
        <input type="hidden" name="incident_id" id="modal_incident_id">
        <input type="hidden" name="user_id" id="modal_user_id">
        
        <div class="mb-4">
          <label class="block font-medium mb-1 text-gray-700">Escalate To</label>
          <select name="escalate_to" id="modal_escalate_to" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500">
            <option value="student_affairs">Student Affairs</option>
            <option value="department_head">Department Head</option>
          </select>
        </div>
        
        <div class="mb-4">
          <label class="block font-medium mb-1 text-gray-700">Reason</label>
          <textarea name="reason" id="modal_reason" rows="3" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500" placeholder="Enter reason for escalation and restriction..."></textarea>
        </div>
        
        <div class="flex justify-end gap-3 mt-4">
          <button type="button" onclick="closeEscalateModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded-lg transition">Cancel</button>
          <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg transition">Escalate + Restrict</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Manage Settlement Modal -->
  <div id="manageSettlementModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-lg">
      <div class="flex items-center justify-between mb-6">
        <h3 class="text-xl font-bold text-gray-800">Manage Settlement Request</h3>
        <button onclick="closeManageSettlementModal()" class="text-gray-400 hover:text-gray-600 transition">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>
      
      <!-- Receipt Section -->
      <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
        <div class="flex items-center gap-3">
          <div class="flex-shrink-0">
            <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
          </div>
          <div class="flex-1">
            <p class="text-sm font-medium text-gray-700 mb-1">Settlement Receipt</p>
            <a id="receiptLink" href="#" target="_blank" class="text-blue-600 hover:text-blue-700 text-sm font-semibold inline-flex items-center gap-1">
              View Receipt
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
              </svg>
            </a>
          </div>
        </div>
      </div>
      
      <!-- Action Buttons -->
      <div id="actionButtons" class="space-y-3">
        <!-- Approve Button -->
        <form method="post" id="approveForm">
          <input type="hidden" name="action" value="mark_settled">
          <input type="hidden" name="incident_id" id="manage_incident_id">
          <button type="submit" class="w-full px-4 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg transition font-semibold flex items-center justify-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            Approve Settlement
          </button>
        </form>
        
        <!-- Reject Button -->
        <button type="button" onclick="showRejectForm()" class="w-full px-4 py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg transition font-semibold flex items-center justify-center gap-2">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
          Reject Settlement
        </button>
      </div>
      
      <!-- Reject Form (Hidden by default) -->
      <form method="post" id="rejectForm" style="display: none;" class="mt-4">
        <input type="hidden" name="action" value="reject_settlement">
        <input type="hidden" name="incident_id" id="reject_incident_id">
        <input type="hidden" name="user_id" id="reject_user_id">
        
        <div class="mb-4">
          <label class="block font-medium mb-2 text-gray-700">
            Rejection Reason <span class="text-red-600">*</span>
          </label>
          <textarea name="rejection_reason" id="rejection_reason" rows="4" class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500" placeholder="Enter reason for rejecting the settlement request (e.g., Receipt appears fake, Invalid payment proof, etc.)" required></textarea>
          <p class="text-xs text-gray-500 mt-1">This reason will be sent to the user via email and notification.</p>
        </div>
        
        <div class="flex gap-3">
          <button type="button" onclick="cancelReject()" class="flex-1 px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition font-medium">
            Cancel
          </button>
          <button type="submit" class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition font-semibold">
            Confirm Rejection
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function showTab(tab) {
      // Hide all tab contents
      document.getElementById('content-ongoing').classList.add('hidden');
      document.getElementById('content-recent').classList.add('hidden');
      
      // Remove active styling from all tabs
      document.getElementById('tab-ongoing').classList.remove('border-rose-600', 'text-rose-600');
      document.getElementById('tab-ongoing').classList.add('text-gray-600');
      document.getElementById('tab-recent').classList.remove('border-rose-600', 'text-rose-600');
      document.getElementById('tab-recent').classList.add('text-gray-600');
      
      // Show selected tab content
      document.getElementById('content-' + tab).classList.remove('hidden');
      
      // Add active styling to selected tab
      document.getElementById('tab-' + tab).classList.add('border-rose-600', 'text-rose-600');
      document.getElementById('tab-' + tab).classList.remove('text-gray-600');
    }
    
    function openEscalateModal(incidentId, userId) {
      document.getElementById('modal_incident_id').value = incidentId;
      document.getElementById('modal_user_id').value = userId;
      document.getElementById('modal_escalate_to').value = 'student_affairs';
      document.getElementById('modal_reason').value = '';
      document.getElementById('escalateModal').classList.remove('hidden');
      document.getElementById('escalateModal').classList.add('flex');
    }
    
    function closeEscalateModal() {
      document.getElementById('escalateModal').classList.add('hidden');
      document.getElementById('escalateModal').classList.remove('flex');
    }
    
    // Close modal when clicking outside
    document.getElementById('escalateModal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeEscalateModal();
      }
    });
    
    // Manage Settlement Modal functions
    function openManageSettlementModal(incidentId, userId, receiptPath) {
      document.getElementById('manage_incident_id').value = incidentId;
      document.getElementById('reject_incident_id').value = incidentId;
      document.getElementById('reject_user_id').value = userId;
      
      // Show/hide receipt link
      const receiptLink = document.getElementById('receiptLink');
      const receiptSection = receiptLink.closest('.bg-blue-50');
      if (receiptPath) {
        receiptLink.href = '/' + receiptPath;
        receiptSection.style.display = 'block';
      } else {
        receiptSection.style.display = 'none';
      }
      
      // Reset form - show action buttons, hide reject form
      document.getElementById('rejection_reason').value = '';
      document.getElementById('rejectForm').style.display = 'none';
      document.getElementById('actionButtons').style.display = 'block';
      
      document.getElementById('manageSettlementModal').classList.remove('hidden');
      document.getElementById('manageSettlementModal').classList.add('flex');
    }
    
    function closeManageSettlementModal() {
      document.getElementById('manageSettlementModal').classList.add('hidden');
      document.getElementById('manageSettlementModal').classList.remove('flex');
      // Reset to default state
      cancelReject();
    }
    
    function showRejectForm() {
      document.getElementById('rejectForm').style.display = 'block';
      document.getElementById('actionButtons').style.display = 'none';
      document.getElementById('rejection_reason').focus();
    }
    
    function cancelReject() {
      document.getElementById('rejectForm').style.display = 'none';
      document.getElementById('actionButtons').style.display = 'block';
      document.getElementById('rejection_reason').value = '';
    }
    
    // Close modal when clicking outside
    document.getElementById('manageSettlementModal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeManageSettlementModal();
      }
    });
  </script>
</main>
</body>
</html>


