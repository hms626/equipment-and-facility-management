<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['faculty']);

$user_id = $_SESSION['user_id'];

// Fetch user's incidents
$allIncidents = [];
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
    $allIncidents[] = $row;
}
$stmt->close();

// Separate incidents into current and recent
$currentIncidents = array_filter($allIncidents, function($inc) {
    return in_array($inc['status'], ['pending', 'escalated', 'pending_settlement', 'settlement_rejected']);
});
$recentIncidents = array_filter($allIncidents, function($inc) {
    return in_array($inc['status'], ['settled', 'waived']);
});

// Fetch user's restrictions
$allRestrictions = [];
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
    $allRestrictions[] = $row;
}
$stmt->close();

// Separate restrictions into current (active) and recent (lifted)
$currentRestrictions = array_filter($allRestrictions, function($r) { return $r['active'] == 1; });
$recentRestrictions = array_filter($allRestrictions, function($r) { return $r['active'] == 0; });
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
  <?php if (!empty($currentRestrictions)): ?>
  <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded">
    <div class="flex items-center">
      <svg class="w-6 h-6 text-red-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
      </svg>
      <div>
        <h3 class="text-lg font-semibold text-red-800">Active Borrowing Restriction</h3>
        <p class="text-sm text-red-700">You currently have an active restriction that prevents new bookings.</p>
        <?php foreach ($currentRestrictions as $r): ?>
          <p class="text-sm text-red-600 mt-1">• <?= htmlspecialchars($r['reason']) ?></p>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Side by Side Layout -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Incidents Section -->
    <div class="bg-white rounded-xl shadow-sm border p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">My Incidents</h2>
      
      <!-- Tabs -->
      <div class="flex border-b mb-4">
        <button onclick="showIncidentTab('current')" id="incident-tab-current" class="px-4 py-2 font-semibold text-sm border-b-2 border-rose-600 text-rose-600">
          Current <span class="ml-1 px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-xs"><?= count($currentIncidents) ?></span>
        </button>
        <button onclick="showIncidentTab('recent')" id="incident-tab-recent" class="px-4 py-2 font-semibold text-sm text-gray-600 hover:text-rose-600">
          Recent <span class="ml-1 px-2 py-0.5 rounded-full bg-gray-100 text-gray-700 text-xs"><?= count($recentIncidents) ?></span>
        </button>
      </div>

      <!-- Current Incidents Tab -->
      <div id="incident-content-current" class="incident-tab-content">
        <?php if (empty($currentIncidents)): ?>
          <p class="text-sm text-gray-500">No current incidents.</p>
        <?php else: ?>
          <div class="space-y-4 max-h-[500px] overflow-y-auto">
            <?php foreach ($currentIncidents as $inc): ?>
              <div class="border rounded-lg p-4 <?= $inc['status'] === 'escalated' ? 'bg-red-50 border-red-200' : ($inc['status'] === 'pending_settlement' ? 'bg-blue-50 border-blue-200' : ($inc['status'] === 'settlement_rejected' ? 'bg-orange-50 border-orange-200' : 'bg-yellow-50 border-yellow-200')) ?>">
                <div class="flex justify-between items-start mb-2">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-800 text-sm">
                      <?= htmlspecialchars(ucfirst($inc['incident_type'])) ?> - 
                      <?= htmlspecialchars($inc['equipment_name'] ?: $inc['facility_name'] ?: 'Item') ?>
                    </h3>
                    <p class="text-xs text-gray-600">#<?= $inc['id'] ?> • <?= date('M d, Y', strtotime($inc['created_at'])) ?></p>
                  </div>
                  <span class="px-2 py-1 rounded-full text-xs font-semibold <?= 
                    $inc['status'] === 'escalated' ? 'bg-red-100 text-red-700' : 
                    ($inc['status'] === 'pending_settlement' ? 'bg-blue-100 text-blue-700' : 
                    ($inc['status'] === 'settlement_rejected' ? 'bg-orange-100 text-orange-700' : 
                    'bg-yellow-100 text-yellow-700')) 
                  ?>">
                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $inc['status']))) ?>
                  </span>
                </div>
                <?php if ($inc['due_date'] && $inc['due_date'] !== '0000-00-00'): ?>
                  <p class="text-xs text-gray-700 mt-1"><strong>Due:</strong> <?= date('M d, Y', strtotime($inc['due_date'])) ?></p>
                <?php endif; ?>
                <?php if ($inc['severity']): ?>
                  <p class="text-xs text-gray-700 mt-1"><strong>Severity:</strong> <?= htmlspecialchars(ucfirst($inc['severity'])) ?></p>
                <?php endif; ?>
                <?php if ($inc['status'] !== 'settled' && $inc['status'] !== 'pending_settlement'): ?>
                  <button onclick="openSettlementModal(<?= $inc['id'] ?>)" class="mt-2 px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white text-xs rounded-lg transition">
                    Request Settlement
                  </button>
                <?php endif; ?>
                <?php if ($inc['status'] === 'pending_settlement'): ?>
                  <p class="text-xs text-blue-600 mt-2 font-semibold">⏳ Pending review</p>
                <?php endif; ?>
                <?php if ($inc['status'] === 'settlement_rejected'): ?>
                  <p class="text-xs text-orange-600 mt-2 font-semibold">⚠️ Rejected - can resubmit</p>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Recent Incidents Tab -->
      <div id="incident-content-recent" class="incident-tab-content hidden">
        <?php if (empty($recentIncidents)): ?>
          <p class="text-sm text-gray-500">No recent incidents.</p>
        <?php else: ?>
          <div class="space-y-4 max-h-[500px] overflow-y-auto">
            <?php foreach ($recentIncidents as $inc): ?>
              <div class="border rounded-lg p-4 bg-green-50 border-green-200">
                <div class="flex justify-between items-start mb-2">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-800 text-sm">
                      <?= htmlspecialchars(ucfirst($inc['incident_type'])) ?> - 
                      <?= htmlspecialchars($inc['equipment_name'] ?: $inc['facility_name'] ?: 'Item') ?>
                    </h3>
                    <p class="text-xs text-gray-600">#<?= $inc['id'] ?> • <?= date('M d, Y', strtotime($inc['created_at'])) ?></p>
                  </div>
                  <span class="px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                    <?= htmlspecialchars(ucfirst($inc['status'])) ?>
                  </span>
                </div>
                <?php if ($inc['resolved_at']): ?>
                  <p class="text-xs text-gray-600 mt-1">Resolved: <?= date('M d, Y', strtotime($inc['resolved_at'])) ?></p>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Restrictions Section -->
    <div class="bg-white rounded-xl shadow-sm border p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">My Restrictions</h2>
      
      <!-- Tabs -->
      <div class="flex border-b mb-4">
        <button onclick="showRestrictionTab('current')" id="restriction-tab-current" class="px-4 py-2 font-semibold text-sm border-b-2 border-red-600 text-red-600">
          Current <span class="ml-1 px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-xs"><?= count($currentRestrictions) ?></span>
        </button>
        <button onclick="showRestrictionTab('recent')" id="restriction-tab-recent" class="px-4 py-2 font-semibold text-sm text-gray-600 hover:text-red-600">
          Recent <span class="ml-1 px-2 py-0.5 rounded-full bg-gray-100 text-gray-700 text-xs"><?= count($recentRestrictions) ?></span>
        </button>
      </div>

      <!-- Current Restrictions Tab -->
      <div id="restriction-content-current" class="restriction-tab-content">
        <?php if (empty($currentRestrictions)): ?>
          <p class="text-sm text-gray-500">No active restrictions.</p>
        <?php else: ?>
          <div class="space-y-4 max-h-[500px] overflow-y-auto">
            <?php foreach ($currentRestrictions as $r): ?>
              <div class="border rounded-lg p-4 bg-red-50 border-red-200">
                <div class="flex justify-between items-start">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-800 text-sm"><?= htmlspecialchars($r['reason']) ?></h3>
                    <p class="text-xs text-gray-600 mt-1">Active since <?= date('M d, Y', strtotime($r['created_at'])) ?></p>
                    <?php if ($r['incident_id']): ?>
                      <p class="text-xs text-gray-500 mt-1">Related to Incident #<?= $r['incident_id'] ?></p>
                    <?php endif; ?>
                  </div>
                  <span class="px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">Active</span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Recent Restrictions Tab -->
      <div id="restriction-content-recent" class="restriction-tab-content hidden">
        <?php if (empty($recentRestrictions)): ?>
          <p class="text-sm text-gray-500">No recent restrictions.</p>
        <?php else: ?>
          <div class="space-y-4 max-h-[500px] overflow-y-auto">
            <?php foreach ($recentRestrictions as $r): ?>
              <div class="border rounded-lg p-4 bg-gray-50 border-gray-200">
                <div class="flex justify-between items-start">
                  <div class="flex-1">
                    <h3 class="font-semibold text-gray-800 text-sm"><?= htmlspecialchars($r['reason']) ?></h3>
                    <p class="text-xs text-gray-600 mt-1">Lifted on <?= date('M d, Y', strtotime($r['lifted_at'] ?? $r['created_at'])) ?></p>
                    <?php if ($r['incident_id']): ?>
                      <p class="text-xs text-gray-500 mt-1">Related to Incident #<?= $r['incident_id'] ?></p>
                    <?php endif; ?>
                  </div>
                  <span class="px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">Lifted</span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Settlement Request Modal -->
  <div id="settlementModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white p-6 rounded-xl shadow-xl w-full max-w-md">
      <h3 class="text-xl font-bold mb-4 text-gray-800">Request Settlement</h3>
      <form id="settlementForm" enctype="multipart/form-data">
        <input type="hidden" name="incident_id" id="settlement_incident_id">
        
        <div class="mb-4">
          <label class="block font-medium mb-1 text-gray-700">Settlement Receipt (Payment Proof)</label>
          <input 
            type="file" 
            name="settlement_receipt" 
            id="settlement_receipt" 
            accept="image/*,.pdf"
            class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 text-sm"
            required
          >
          <p class="text-xs text-gray-500 mt-1">Upload a photo or PDF of your payment receipt or settlement proof.</p>
        </div>
        
        <div class="mb-4">
          <label class="block font-medium mb-1 text-gray-700">Additional Notes (Optional)</label>
          <textarea 
            name="settlement_notes" 
            id="settlement_notes" 
            rows="3" 
            class="w-full border border-gray-300 px-3 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 text-sm"
            placeholder="Any additional information about the settlement..."
          ></textarea>
        </div>
        
        <div class="flex justify-end gap-3 mt-4">
          <button type="button" onclick="closeSettlementModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 rounded-lg transition">Cancel</button>
          <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition">Submit Request</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    // Tab switching functions
    function showIncidentTab(tab) {
      // Hide all incident tab contents
      document.querySelectorAll('.incident-tab-content').forEach(content => {
        content.classList.add('hidden');
      });
      // Show selected tab content
      document.getElementById('incident-content-' + tab).classList.remove('hidden');
      
      // Update tab buttons
      document.getElementById('incident-tab-current').classList.remove('border-b-2', 'border-rose-600', 'text-rose-600');
      document.getElementById('incident-tab-current').classList.add('text-gray-600', 'hover:text-rose-600');
      document.getElementById('incident-tab-recent').classList.remove('border-b-2', 'border-rose-600', 'text-rose-600');
      document.getElementById('incident-tab-recent').classList.add('text-gray-600', 'hover:text-rose-600');
      
      if (tab === 'current') {
        document.getElementById('incident-tab-current').classList.add('border-b-2', 'border-rose-600', 'text-rose-600');
        document.getElementById('incident-tab-current').classList.remove('text-gray-600', 'hover:text-rose-600');
      } else {
        document.getElementById('incident-tab-recent').classList.add('border-b-2', 'border-rose-600', 'text-rose-600');
        document.getElementById('incident-tab-recent').classList.remove('text-gray-600', 'hover:text-rose-600');
      }
    }
    
    function showRestrictionTab(tab) {
      // Hide all restriction tab contents
      document.querySelectorAll('.restriction-tab-content').forEach(content => {
        content.classList.add('hidden');
      });
      // Show selected tab content
      document.getElementById('restriction-content-' + tab).classList.remove('hidden');
      
      // Update tab buttons
      document.getElementById('restriction-tab-current').classList.remove('border-b-2', 'border-red-600', 'text-red-600');
      document.getElementById('restriction-tab-current').classList.add('text-gray-600', 'hover:text-red-600');
      document.getElementById('restriction-tab-recent').classList.remove('border-b-2', 'border-red-600', 'text-red-600');
      document.getElementById('restriction-tab-recent').classList.add('text-gray-600', 'hover:text-red-600');
      
      if (tab === 'current') {
        document.getElementById('restriction-tab-current').classList.add('border-b-2', 'border-red-600', 'text-red-600');
        document.getElementById('restriction-tab-current').classList.remove('text-gray-600', 'hover:text-red-600');
      } else {
        document.getElementById('restriction-tab-recent').classList.add('border-b-2', 'border-red-600', 'text-red-600');
        document.getElementById('restriction-tab-recent').classList.remove('text-gray-600', 'hover:text-red-600');
      }
    }
    
    function openSettlementModal(incidentId) {
      document.getElementById('settlement_incident_id').value = incidentId;
      document.getElementById('settlementForm').reset();
      document.getElementById('settlement_incident_id').value = incidentId; // Reset clears it, so set again
      document.getElementById('settlementModal').classList.remove('hidden');
      document.getElementById('settlementModal').classList.add('flex');
    }
    
    function closeSettlementModal() {
      document.getElementById('settlementModal').classList.add('hidden');
      document.getElementById('settlementModal').classList.remove('flex');
      document.getElementById('settlementForm').reset();
    }
    
    // Close modal when clicking outside
    document.getElementById('settlementModal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeSettlementModal();
      }
    });
    
    // Handle form submission
    document.getElementById('settlementForm').addEventListener('submit', function(e) {
      e.preventDefault();
      
      const formData = new FormData(this);
      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.textContent;
      submitBtn.disabled = true;
      submitBtn.textContent = 'Submitting...';
      
      fetch('functions/settle_incident.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Request Submitted',
            text: data.message || 'Your settlement request has been submitted. Admin will review.',
            timer: 3000,
            showConfirmButton: false
          }).then(() => {
            location.reload();
          });
        } else {
          Swal.fire('Error', data.message || 'Failed to submit settlement request', 'error');
          submitBtn.disabled = false;
          submitBtn.textContent = originalText;
        }
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire('Error', 'An error occurred. Please try again.', 'error');
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
      });
    });
  </script>
</main>
</body>
</html>

