<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['student']);

$user_id = $_SESSION['user_id'];

// Fetch user's incidents
$incidents = [];
$stmt = $conn->prepare("
    SELECT 
        bi.id,
        bi.booking_id,
        bi.booking_type,
        bi.item_id,
        bi.incident_type,
        bi.severity,
        bi.estimated_cost,
        bi.status,
        bi.due_date,
        bi.escalated_to,
        bi.restrictions_applied,
        bi.notes,
        bi.created_at,
        bi.updated_at,
        bi.resolved_at,
        e.name AS equipment_name,
        f.name AS facility_name
    FROM borrowing_incidents bi
    LEFT JOIN equipment e ON (bi.booking_type = 'equipment' AND e.id = bi.item_id)
    LEFT JOIN facilities f ON (bi.booking_type = 'facility' AND f.id = bi.item_id)
    WHERE bi.user_id = ?
    ORDER BY bi.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $incidents[] = $row;
}
$stmt->close();

// Fetch user's restrictions
$restrictions = [];
$stmt = $conn->prepare("
    SELECT 
        ur.id,
        ur.reason,
        ur.source,
        ur.incident_id,
        ur.active,
        ur.created_at,
        ur.lifted_at,
        bi.incident_type,
        bi.status AS incident_status
    FROM user_restrictions ur
    LEFT JOIN borrowing_incidents bi ON bi.id = ur.incident_id
    WHERE ur.user_id = ?
    ORDER BY ur.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $restrictions[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Incidents and Restrictions | EFMS</title>
  <link rel="icon" type="image/png" href="../assets/logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Poppins', sans-serif; }
  </style>
</head>
<body class="bg-gray-50 flex min-h-screen">
<?php include 'sidebar.php'; ?>
<main class="flex-1 p-6">
  <div class="mb-6 bg-white p-6 rounded-xl shadow-sm border">
    <h1 class="text-2xl font-bold text-rose-700">Incidents and Restrictions</h1>
    <p class="text-sm text-gray-600">View your incidents and borrowing restrictions.</p>
  </div>

  <!-- Active Restrictions Alert -->
  <?php 
  $activeRestrictions = array_filter($restrictions, function($r) { return $r['active'] == 1; });
  if (!empty($activeRestrictions)): ?>
  <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded">
    <div class="flex items-center">
      <svg class="w-6 h-6 text-red-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
      </svg>
      <div>
        <h3 class="text-lg font-semibold text-red-800">Active Borrowing Restriction</h3>
        <p class="text-sm text-red-700">You currently have an active restriction that prevents new bookings.</p>
        <?php foreach ($activeRestrictions as $r): ?>
          <p class="text-sm text-red-600 mt-1">• <?= htmlspecialchars($r['reason']) ?></p>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Incidents Section -->
  <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">My Incidents</h2>
    <?php if (empty($incidents)): ?>
      <p class="text-sm text-gray-500">No incidents recorded.</p>
    <?php else: ?>
      <div class="space-y-4">
        <?php foreach ($incidents as $inc): ?>
          <div class="border rounded-lg p-4 <?= $inc['status'] === 'settled' ? 'bg-green-50 border-green-200' : ($inc['status'] === 'escalated' ? 'bg-red-50 border-red-200' : 'bg-yellow-50 border-yellow-200') ?>">
            <div class="flex justify-between items-start mb-2">
              <div>
                <h3 class="font-semibold text-gray-800">
                  <?= htmlspecialchars(ucfirst($inc['incident_type'])) ?> - 
                  <?= htmlspecialchars($inc['equipment_name'] ?: $inc['facility_name'] ?: 'Item') ?>
                </h3>
                <p class="text-xs text-gray-600">Incident #<?= $inc['id'] ?> • <?= date('M d, Y', strtotime($inc['created_at'])) ?></p>
              </div>
              <span class="px-3 py-1 rounded-full text-xs font-semibold <?= 
                $inc['status'] === 'settled' ? 'bg-green-100 text-green-700' : 
                ($inc['status'] === 'escalated' ? 'bg-red-100 text-red-700' : 
                'bg-yellow-100 text-yellow-700') 
              ?>">
                <?= htmlspecialchars(ucfirst($inc['status'])) ?>
              </span>
            </div>
            <?php if ($inc['notes']): ?>
              <p class="text-sm text-gray-700 mt-2"><?= htmlspecialchars($inc['notes']) ?></p>
            <?php endif; ?>
            <?php if ($inc['estimated_cost']): ?>
              <p class="text-sm text-gray-700 mt-1"><strong>Estimated Cost:</strong> ₱<?= number_format($inc['estimated_cost'], 2) ?></p>
            <?php endif; ?>
            <?php if ($inc['due_date'] && $inc['due_date'] !== '0000-00-00'): ?>
              <p class="text-sm text-gray-700 mt-1"><strong>Due Date:</strong> <?= date('M d, Y', strtotime($inc['due_date'])) ?></p>
            <?php endif; ?>
            <?php if ($inc['restrictions_applied']): ?>
              <p class="text-sm text-red-600 mt-2 font-semibold">⚠️ Borrowing restriction has been applied</p>
            <?php endif; ?>
            <?php if ($inc['severity']): ?>
              <p class="text-sm text-gray-700 mt-1"><strong>Severity:</strong> <?= htmlspecialchars(ucfirst($inc['severity'])) ?></p>
            <?php endif; ?>
            <?php if ($inc['status'] !== 'settled'): ?>
              <form method="POST" action="functions/settle_incident.php" class="mt-3" onsubmit="return confirm('Are you sure you want to mark this incident as settled? This action will be reviewed by admin.');">
                <input type="hidden" name="incident_id" value="<?= $inc['id'] ?>">
                <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm rounded-lg transition">
                  Mark as Settled
                </button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Restrictions Section -->
  <div class="bg-white rounded-xl shadow-sm border p-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">My Restrictions</h2>
    <?php if (empty($restrictions)): ?>
      <p class="text-sm text-gray-500">No restrictions recorded.</p>
    <?php else: ?>
      <div class="space-y-4">
        <?php foreach ($restrictions as $r): ?>
          <div class="border rounded-lg p-4 <?= $r['active'] ? 'bg-red-50 border-red-200' : 'bg-gray-50 border-gray-200' ?>">
            <div class="flex justify-between items-start">
              <div>
                <h3 class="font-semibold text-gray-800"><?= htmlspecialchars($r['reason']) ?></h3>
                <p class="text-xs text-gray-600">
                  <?= $r['active'] ? 'Active since ' : 'Lifted on ' ?>
                  <?= date('M d, Y', strtotime($r['active'] ? $r['created_at'] : ($r['lifted_at'] ?? $r['created_at']))) ?>
                </p>
                <?php if ($r['incident_id']): ?>
                  <p class="text-xs text-gray-500 mt-1">Related to Incident #<?= $r['incident_id'] ?></p>
                <?php endif; ?>
              </div>
              <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $r['active'] ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700' ?>">
                <?= $r['active'] ? 'Active' : 'Lifted' ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>
</body>
</html>

