<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['admin']);

// Redirect if not logged in or not admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
// Filters
$status_filter = $_GET['status'] ?? '';
$type_filter   = $_GET['type'] ?? '';
$search        = $_GET['search'] ?? '';

// Build query and ensure overdue auto-mark: if there are borrowed bookings past end boundary, set statusOverdue
// Check both regular bookings and walk-in bookings - use same logic as manage_returns
$conn->query("UPDATE equipment e SET e.status='Overdue', e.updated_at = NOW() WHERE 
    EXISTS (SELECT 1 FROM equipment_bookings b WHERE b.equipment_id=e.id AND b.status='Approved' AND b.equipment_status='Borrowed' AND b.quantity>0 AND ( (b.to_date IS NOT NULL AND b.to_date <> '0000-00-00' AND b.to_date < CURDATE()) OR ( (b.to_date IS NULL OR b.to_date='0000-00-00') AND b.from_date < CURDATE() AND b.end_time < TIME(NOW()) ) ) )
    OR EXISTS (SELECT 1 FROM walkin_bookings w WHERE w.item_id=e.id AND w.booking_type='equipment' AND (w.status='Walk-in' OR (w.status IN ('Borrowed') AND w.equipment_status='Borrowed')) AND COALESCE(w.quantity, 1) > 0 AND ( (w.to_date IS NOT NULL AND w.to_date <> '0000-00-00' AND w.to_date < CURDATE()) OR ( (w.to_date IS NULL OR w.to_date='0000-00-00') AND w.from_date < CURDATE() AND w.end_time < TIME(NOW()) ) ) )");
// Clear overdue status when no overdue bookings exist (use same logic as manage_returns)
$conn->query("UPDATE equipment e SET e.status='', e.updated_at = NOW() WHERE e.status='Overdue' AND NOT (
    EXISTS (SELECT 1 FROM equipment_bookings b WHERE b.equipment_id=e.id AND b.status='Approved' AND b.equipment_status='Borrowed' AND b.quantity>0 AND ( (b.to_date IS NOT NULL AND b.to_date <> '0000-00-00' AND b.to_date < CURDATE()) OR ( (b.to_date IS NULL OR b.to_date='0000-00-00') AND b.from_date < CURDATE() AND b.end_time < TIME(NOW()) ) ) )
    OR EXISTS (SELECT 1 FROM walkin_bookings w WHERE w.item_id=e.id AND w.booking_type='equipment' AND (w.status='Walk-in' OR (w.status IN ('Borrowed') AND w.equipment_status='Borrowed')) AND COALESCE(w.quantity, 1) > 0 AND ( (w.to_date IS NOT NULL AND w.to_date <> '0000-00-00' AND w.to_date < CURDATE()) OR ( (w.to_date IS NULL OR w.to_date='0000-00-00') AND w.from_date < CURDATE() AND w.end_time < TIME(NOW()) ) ) )
)");
// Auto-mark Available when no active borrowed and no damaged/lost and not overdue
$conn->query("UPDATE equipment e 
LEFT JOIN (SELECT equipment_id, COALESCE(SUM(CASE WHEN status='Approved' AND equipment_status='Borrowed' AND quantity>0 THEN quantity ELSE 0 END),0) AS active_bookings FROM equipment_bookings GROUP BY equipment_id) x ON x.equipment_id=e.id
LEFT JOIN (SELECT item_id, COALESCE(SUM(COALESCE(quantity,1)),0) AS active_walkins FROM walkin_bookings WHERE booking_type='equipment' AND (status='Walk-in' OR (status IN ('Borrowed') AND equipment_status='Borrowed')) GROUP BY item_id) y ON y.item_id = e.id
SET e.status='' , e.updated_at = NOW() 
WHERE COALESCE(e.damaged_count,0)=0 AND COALESCE(e.lost_count,0)=0 AND COALESCE(x.active_bookings,0)=0 AND COALESCE(y.active_walkins,0)=0 AND e.status <> 'Overdue'");

// Build query
$conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS damaged_count INT UNSIGNED NOT NULL DEFAULT 0");
$conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS lost_count INT UNSIGNED NOT NULL DEFAULT 0");

$sql = "SELECT * FROM (
    SELECT 
        e.id,
        e.name,
        e.description,
        e.quantity,
        e.image,
        e.status,
        e.equipment_type AS type,
        e.updated_at,
        COALESCE(e.damaged_count,0) AS damaged_count,
        COALESCE(e.lost_count,0) AS lost_count,
        (
            SELECT COALESCE(SUM(eb2.quantity),0) FROM equipment_bookings eb2 
            WHERE eb2.equipment_id = e.id 
              AND eb2.status IN ('Approved', 'Pending')
              AND COALESCE(NULLIF(eb2.to_date, '0000-00-00'), eb2.from_date) >= CURDATE()
        ) AS active_bookings,
        (
            SELECT COALESCE(SUM(COALESCE(wb.quantity,1)),0) FROM walkin_bookings wb 
            WHERE wb.item_id = e.id AND wb.booking_type = 'equipment' 
              AND (wb.status='Walk-in' OR (wb.status IN ('Borrowed') AND wb.equipment_status='Borrowed'))
              AND COALESCE(NULLIF(wb.to_date, '0000-00-00'), wb.from_date) >= CURDATE()
        ) AS active_walkins,
        GREATEST(e.quantity - COALESCE(e.damaged_count,0) - COALESCE(e.lost_count,0) - (
            (SELECT COALESCE(SUM(eb2.quantity),0) FROM equipment_bookings eb2 
             WHERE eb2.equipment_id = e.id 
               AND eb2.status IN ('Approved', 'Pending')
               AND COALESCE(NULLIF(eb2.to_date, '0000-00-00'), eb2.from_date) >= CURDATE())
        ) - (
            (SELECT COALESCE(SUM(COALESCE(wb.quantity,1)),0) FROM walkin_bookings wb 
             WHERE wb.item_id = e.id AND wb.booking_type = 'equipment' 
               AND (wb.status='Walk-in' OR (wb.status IN ('Borrowed') AND wb.equipment_status='Borrowed'))
               AND COALESCE(NULLIF(wb.to_date, '0000-00-00'), wb.from_date) >= CURDATE())
        ), 0) AS available_total
    FROM equipment e
    GROUP BY e.id
) x WHERE 1=1";

$params = [];
$types  = "";

if ($status_filter) {
    if ($status_filter === 'Available') {
        $sql .= " AND x.available_total > 0"; // derived availability
    } elseif ($status_filter === 'Damaged') {
        $sql .= " AND COALESCE(x.damaged_count,0) > 0";
    } elseif ($status_filter === 'Lost') {
        $sql .= " AND COALESCE(x.lost_count,0) > 0";
    }
}

if ($type_filter) {
    $sql .= " AND x.type = ?";
    $params[] = $type_filter;
    $types .= "s";
}

if ($search) {
    $sql .= " AND (x.name LIKE ? OR x.description LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$sql .= " ORDER BY 
    CASE 
        WHEN COALESCE(x.damaged_count,0) > 0 THEN 1 
        WHEN COALESCE(x.lost_count,0) > 0 THEN 2 
        ELSE 3 
    END, x.name ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Stats
$stats_sql = "SELECT 
    SUM(CASE WHEN COALESCE(e.damaged_count,0) > 0 THEN 1 ELSE 0 END) as damaged_count,
    SUM(CASE WHEN COALESCE(e.lost_count,0) > 0 THEN 1 ELSE 0 END) as lost_count,
    SUM(CASE WHEN e.status = 'Overdue' THEN 1 ELSE 0 END) as overdue_count,
    -- Borrowed: number of equipment items that currently have active borrowed bookings (including walk-ins)
    SUM(CASE WHEN (
        (SELECT COALESCE(SUM(eb2.quantity),0) FROM equipment_bookings eb2 WHERE eb2.equipment_id=e.id AND eb2.status='Approved' AND eb2.equipment_status='Borrowed')
        + (SELECT COALESCE(SUM(COALESCE(wb.quantity,1)),0) FROM walkin_bookings wb WHERE wb.item_id=e.id AND wb.booking_type='equipment' AND (wb.status='Walk-in' OR (wb.status IN ('Borrowed') AND wb.equipment_status='Borrowed')))
    ) > 0 THEN 1 ELSE 0 END) as borrowed_count,
    SUM(CASE WHEN (
        e.quantity - COALESCE(e.damaged_count,0) - COALESCE(e.lost_count,0)
    - (SELECT COALESCE(SUM(eb3.quantity),0) FROM equipment_bookings eb3 WHERE eb3.equipment_id=e.id AND eb3.status='Approved')
        - (SELECT COALESCE(SUM(COALESCE(wb2.quantity,1)),0) FROM walkin_bookings wb2 WHERE wb2.item_id=e.id AND wb2.booking_type='equipment' AND (wb2.status='Walk-in' OR (wb2.status IN ('Borrowed') AND wb2.equipment_status='Borrowed')))
    ) > 0 THEN 1 ELSE 0 END) as available_count,
    COUNT(*) as total_count
FROM equipment e";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | Equipment Maintenance</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    body { font-family: 'Poppins', sans-serif; }
    .status-badge { transition: all 0.3s ease; }
    .status-badge:hover { transform: scale(1.05); }
    :root{
        --primary: #28A745;   /* Green */
        --secondary: #6F42C1; /* Purple */
        --accent: #DC3545;    /* Red */
        --neutral: #F8F9FA;   /* Light Gray */
        --contrast: #343A40;  /* Dark Gray */
    }
    /* SweetAlert2 theme overrides for Update modal */
    .swal2-popup.update-equipment{
        background: var(--neutral) !important;
        border: 1px solid #e5e7eb;
        border-radius: 16px !important;
        box-shadow: 0 10px 30px rgba(0,0,0,0.12);
    }
    .swal2-title.update-equipment{
        color: var(--contrast) !important;
        font-weight: 800 !important;
    }
    .swal2-confirm.update-equipment{
        background: var(--secondary) !important;
    }
    .swal2-cancel.update-equipment{
        background: var(--contrast) !important;
    }
    .chip{ display:inline-block; border-radius: 9999px; padding: 2px 10px; font-weight: 600; font-size: 11px; }
    .chip-available{ background:#DFF3E4; color: var(--primary); border:1px solid #BFE8CD; }
    .chip-damaged{ background:#FDE2E6; color: var(--accent); border:1px solid #F8C6CE; }
    .chip-lost{ background:#E9ECEF; color: var(--contrast); border:1px solid #DDE2E6; }
    .chip-booked{ background:#E0E7FF; color:#3730A3; border:1px solid #C7D2FE; }
    .chip-qty{ background:#F3F4F6; color:#374151; border:1px solid #E5E7EB; }
    /* Highlight-only modal: dim and disable page behind when modal is open */
    body.modal-open main{ filter: blur(2px) brightness(0.6); pointer-events:none; }
    body.modal-open .sticky{ z-index: 0 !important; }
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen">
    <!-- Header Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-green-700">Equipment Maintenance</h1>
                <p class="text-gray-600 text-sm mt-1">Manage equipment status, maintenance, and inventory tracking</p>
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

    <!-- Stats -->
    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <?php
        $cards = [
            ['Total Equipment', $stats['total_count'], 'package', 'gray-400', ''],
            ['Available', $stats['available_count'], 'check-circle', 'green-500', 'border-green-500'],
            ['Damaged', $stats['damaged_count'], 'alert-triangle', 'red-500', 'border-red-500'],
            ['Lost', $stats['lost_count'], 'search-x', 'orange-500', 'border-orange-500'],
            ['Borrowed', $stats['borrowed_count'], 'package-check', 'blue-500', 'border-blue-500']
        ];
        foreach ($cards as $c) {
            echo "<div class='bg-white rounded-lg shadow p-4 ".($c[4] ? "border-l-4 ".$c[4] : "")."'>
                    <div class='flex items-center justify-between'>
                        <div>
                            <p class='text-gray-500 text-sm'>{$c[0]}</p>
                            <p class='text-2xl font-bold ".($c[4] ? "text-".explode('-', $c[4])[1]."-600" : "")."'>{$c[1]}</p>
                        </div>
                        <i data-lucide='{$c[2]}' class='w-8 h-8 text-{$c[3]}'></i>
                    </div>
                  </div>";
        }
        ?>
    </div>
<!-- Filter -->
    <div class="p-5 bg-white rounded-lg shadow mb-5 flex flex-wrap items-center gap-4">
    <button onclick="applyFilter('Available')" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors 
        <?= $status_filter === 'Available' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">Available</button>
    
    <button onclick="applyFilter('Damaged')" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors 
        <?= $status_filter === 'Damaged' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">Damaged</button>
    
    <button onclick="applyFilter('Lost')" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors 
        <?= $status_filter === 'Lost' ? 'bg-orange-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">Lost</button>
    
    <button onclick="applyFilter('')" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors 
        <?= $status_filter === '' ? 'bg-gray-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">All</button>
    
    <div class="flex-1 flex items-center gap-2">
        <div class="relative flex-1 max-w-md">
            <i data-lucide="search" class="absolute left-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400"></i>
            <input type="text" id="searchInput" value="<?= htmlspecialchars($search) ?>" placeholder="Search equipment by name or description..." 
                class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm transition-all">
        </div>
    </div>
</div>
    <!-- Equipment Table (Redesigned) -->
    <div class="p-5">
        <div class="bg-white rounded-xl shadow border border-gray-200 overflow-hidden">
            <div class="sticky top-0 bg-white/90 backdrop-blur border-b px-4 py-2 flex items-center gap-3 z-10">
                <input type="checkbox" id="selectAll" onchange="updateBulkActions()">
                <div class="ml-auto flex items-center gap-2 text-sm">
                    <button onclick="exportReport()" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white flex items-center gap-2 hover:bg-blue-700 transition"><i data-lucide="download" class="w-4 h-4"></i>Export</button>
                    <button id="bulkUpdateBtn" onclick="openBulkUpdateModal()" disabled class="px-3 py-1.5 rounded-lg bg-gray-400 text-white flex items-center gap-2 cursor-not-allowed opacity-60" title="Please select equipment items first"><i data-lucide="wrench" class="w-4 h-4"></i>Bulk Update</button>
                    <button id="resetBtn" onclick="resetSelectedToAvailable()" disabled class="px-3 py-1.5 rounded-lg bg-gray-400 text-white flex items-center gap-2 cursor-not-allowed opacity-60" title="Please select equipment items first"><i data-lucide="rotate-ccw" class="w-4 h-4"></i>Reset</button>
                </div>
            </div>
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 sticky top-[42px] z-10">
                    <tr class="text-gray-700">
                        <th class="px-4 py-2 text-left w-8 sel-col">Sel</th>
                        <th class="px-4 py-2 text-left">Image</th>
                        <th class="px-4 py-2 text-left">Name</th>
                        <th class="px-4 py-2 text-left">Type</th>
                        <th class="px-4 py-2 text-left">Physical Status</th>
                        <th class="px-4 py-2 text-left">Booking Alerts</th>
                        <th class="px-4 py-2 text-left">Qty Breakdown</th>
                        <th class="px-4 py-2 text-left">Active Bookings</th>
                        <th class="px-4 py-2 text-left">Last Maint.</th>
                        <th class="px-4 py-2 text-left">Last Updated</th>
                        <th class="px-4 py-2 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                        $phys = efms_physical_status((int)$row['quantity'], (int)$row['damaged_count'], (int)$row['lost_count'], (string)$row['status']);
                        $alert = efms_booking_alert($conn, (int)$row['id']);
                        $qtyTip = "Damaged: {$row['damaged_count']} | Lost: {$row['lost_count']} | Available: {$row['available_total']} | Qty: {$row['quantity']}";
                        $alertTip = "Overdue: ".(int)($alert['meta']['overdue']??0)." | Due Soon: ".(int)($alert['meta']['pending']??0)." | Conflict: ".(((int)($alert['meta']['conflict']??0))? 'Yes':'No');
                    ?>
                    <tr class="border-t">
                        <td class="px-4 py-2 align-top sel-col">
                            <input type="checkbox" class="equipment-checkbox" value="<?= (int)$row['id'] ?>" data-available="<?= (int)$row['available_total'] ?>" data-name="<?= htmlspecialchars($row['name']) ?>" onchange="updateBulkActions()">
                        </td>
                        <td class="px-4 py-2">
                            <img src="uploads/<?= htmlspecialchars($row['image']) ?>" alt="<?= htmlspecialchars($row['name']) ?>" class="w-12 h-12 object-cover rounded">
                        </td>
                        <td class="px-4 py-2 font-semibold">
                            <div><?= htmlspecialchars($row['name']) ?></div>
                            <div class="text-xs text-gray-500 line-clamp-1" title="<?= htmlspecialchars($row['description']) ?>"><?= htmlspecialchars($row['description']) ?></div>
                        </td>
                        <td class="px-4 py-2"><?= htmlspecialchars($row['type']) ?></td>
                        <td class="px-4 py-2"><span class="px-2 py-1 rounded-full text-xs font-semibold <?= $phys['class'] ?>" title="<?= htmlspecialchars("{$row['damaged_count']} damaged out of {$row['quantity']}") ?>"><?= htmlspecialchars($phys['label']) ?></span></td>
                        <td class="px-4 py-2 text-right"><span class="px-2 py-1 rounded-full text-xs font-semibold <?= $alert['class'] ?>" title="<?= htmlspecialchars($alertTip) ?>"><?= htmlspecialchars($alert['label']) ?></span></td>
                        <td class="px-4 py-2">
                            <div class="flex flex-wrap items-center gap-1" title="<?= htmlspecialchars($qtyTip) ?>">
                                <span class="chip chip-available">Avail: <?= (int)$row['available_total'] ?></span>
                                <span class="chip chip-damaged">Dam: <?= (int)$row['damaged_count'] ?></span>
                                <span class="chip chip-lost">Lost: <?= (int)$row['lost_count'] ?></span>
                                <span class="chip chip-qty">Qty: <?= (int)$row['quantity'] ?></span>
                            </div>
                        </td>
                        <td class="px-4 py-2"><?= (int)$row['active_bookings'] + (int)$row['active_walkins'] ?></td>
                        <td class="px-4 py-2"><?= date('Y-m-d', strtotime($row['updated_at'])) ?></td>
                        <td class="px-4 py-2"><?= date('Y-m-d H:i', strtotime($row['updated_at'])) ?></td>
                        <td class="px-4 py-2">
                            <button onclick="openUpdateModal(<?= (int)$row['id'] ?>, '<?= addslashes($row['name']) ?>', <?= (int)$row['quantity'] ?>, <?= (int)$row['damaged_count'] ?>, <?= (int)$row['lost_count'] ?>, <?= (int)$row['active_bookings'] + (int)$row['active_walkins'] ?>, <?= (int)$row['available_total'] ?>)" class="px-3 py-1.5 rounded-md bg-gray-800 text-white text-xs hover:bg-gray-700 transition-colors">Manage</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Bulk Update Modal -->
<div id="bulkUpdateModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md">
        <h2 class="text-xl font-bold mb-4">Bulk Update Equipment</h2>
        <form id="bulkUpdateForm">
            <label class="block mb-2">Select Status</label>
            <select name="new_status" class="w-full border rounded p-2 mb-4">
                <option value="Damaged">Damaged</option>
                <option value="Lost">Lost</option>
                <option value="">Available</option>
            </select>
            <label class="block mb-2">Quantity to apply (per selected item)</label>
            <input type="number" min="1" name="qty" value="1" class="w-full border rounded p-2 mb-4" />
            <textarea name="notes" placeholder="Notes (optional)" class="w-full border rounded p-2 mb-4"></textarea>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeBulkUpdateModal()" class="px-4 py-2 bg-gray-300 rounded">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
// Initialize icons
lucide.createIcons();

// Initialize bulk actions state
updateBulkActions();

// Filter function
function applyFilter(status) {
  const url = new URL(window.location.href);
  if (status) {
    url.searchParams.set('status', status);
  } else {
    url.searchParams.delete('status');
  }
  // Preserve search parameter if exists
  const search = url.searchParams.get('search');
  if (search) {
    url.searchParams.set('search', search);
  }
  window.location.href = url.toString();
}

function fetchMark(id,status){
  const body=new URLSearchParams(); body.append('id',id); body.append('status',status); body.append('qty','1');
  return fetch('update_equipment.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body}).then(r=>r.json()).then(()=>location.reload());
}

function openBulkUpdateModal() {
    // Show modal and keep selection checkboxes available; dim background
    document.getElementById('bulkUpdateModal').classList.remove('hidden');
    document.body.classList.add('modal-open');
}
function closeBulkUpdateModal() {
    document.getElementById('bulkUpdateModal').classList.add('hidden');
    document.body.classList.remove('modal-open');
}

function exportReport() {
    window.location.href = 'export_maintenance.php';
}

function openUpdateModal(id, name, qty, damaged, lost, booked, available) {
    Swal.fire({
        title: `<div class="flex items-center gap-2"><i data-lucide="settings" class="w-5 h-5 text-green-600"></i><span>Update Equipment</span></div>`,
        html: `
            <div class="text-left space-y-4">
                <!-- Equipment Info Header -->
                <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
                    <h3 class="font-bold text-green-800 text-lg mb-1">${name}</h3>
                    <p class="text-green-700 text-sm">Equipment Details</p>
                </div>
                
                <!-- Summary Cards -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-white rounded-lg border border-gray-200 p-3">
                        <div class="text-xs text-gray-500 mb-1">Total Quantity</div>
                        <div class="text-lg font-bold text-gray-800">${qty}</div>
                    </div>
                    <div class="bg-green-50 rounded-lg border border-green-200 p-3">
                        <div class="text-xs text-green-600 mb-1">Available</div>
                        <div class="text-lg font-bold text-green-700">${available}</div>
                    </div>
                    <div class="bg-red-50 rounded-lg border border-red-200 p-3">
                        <div class="text-xs text-red-600 mb-1">Damaged</div>
                        <div class="text-lg font-bold text-red-700">${damaged}</div>
                    </div>
                    <div class="bg-orange-50 rounded-lg border border-orange-200 p-3">
                        <div class="text-xs text-orange-600 mb-1">Lost</div>
                        <div class="text-lg font-bold text-orange-700">${lost}</div>
                    </div>
                    <div class="bg-blue-50 rounded-lg border border-blue-200 p-3 col-span-2">
                        <div class="text-xs text-blue-600 mb-1">Currently Booked</div>
                        <div class="text-lg font-bold text-blue-700">${booked}</div>
                    </div>
                </div>
                
                <!-- Update Form -->
                <div class="bg-gray-50 rounded-lg p-4 space-y-4">
                    <div>
                      <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-2">
                        <i data-lucide="list-checks" class="w-4 h-4 text-gray-600"></i>
                        <span>Condition</span>
                      </label>
                      <select id="status" class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500 text-sm">
                          <option value="">Available</option>
                          <option value="Damaged">Damaged</option>
                          <option value="Lost">Lost</option>
                      </select>
                    </div>
                    <div>
                      <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-2">
                        <i data-lucide="hash" class="w-4 h-4 text-gray-600"></i>
                        <span>Quantity</span>
                      </label>
                      <input id="qty" type="number" min="1" value="1" max="${available}" 
                        class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500 text-sm" 
                        placeholder="Quantity (max: ${available})" />
                    </div>
                    <div>
                      <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-2">
                        <i data-lucide="sticky-note" class="w-4 h-4 text-gray-600"></i>
                        <span>Notes</span>
                      </label>
                      <textarea id="notes" rows="3" maxlength="500"
                        class="w-full border border-gray-300 rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500 text-sm resize-none" 
                        placeholder="Reason or notes (max 500 characters)"></textarea>
                      <div class="text-xs text-gray-500 mt-1 text-right"><span id="notesCount">0</span>/500</div>
                    </div>
                </div>
                
                <!-- Manage Returns Button -->
                <div class="flex justify-center">
                  <button type="button" id="manageReturnsBtn" class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center justify-center gap-2">
                    <i data-lucide="package-check" class="w-4 h-4"></i>
                    <span>Manage Returns</span>
                  </button>
                </div>
            </div>
        `,
        width: '600px',
        showCancelButton: true,
        confirmButtonText: 'Update',
        confirmButtonColor: '#6F42C1',
        cancelButtonText: 'Cancel',
        cancelButtonColor: '#6b7280',
        customClass: { popup: 'update-equipment', title: 'update-equipment', confirmButton: 'update-equipment', cancelButton: 'update-equipment' },
        preConfirm: () => {
            const status = document.getElementById('status').value;
            const qty = Math.max(1, parseInt(document.getElementById('qty').value||'1',10));
            const notes = document.getElementById('notes').value;
            if (notes.length > 500) {
                Swal.showValidationMessage('Notes must be 500 characters or less.');
                return false;
            }
            if ((status === 'Damaged' || status === 'Lost') && qty > Number(available)) {
                Swal.showValidationMessage(`Maximum allowed is ${available}. You entered ${qty}.`);
                return false;
            }
            return fetch('update_equipment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${id}&status=${status}&qty=${qty}&notes=${encodeURIComponent(notes)}`
            }).then(res => res.json());
        }
    }).then(result => {
        if (result.isConfirmed) {
            Swal.fire('Updated!', '', 'success').then(() => location.reload());
        }
    });
    setTimeout(() => {
        attachReturnsHandler(id);
        lucide.createIcons();
        // Add notes counter
        const notesField = document.getElementById('notes');
        const notesCount = document.getElementById('notesCount');
        if (notesField && notesCount) {
            notesField.addEventListener('input', function() {
                notesCount.textContent = this.value.length;
            });
            notesCount.textContent = notesField.value.length;
        }
    }, 100);
}

function openRepairModal(id, damaged, lost){
    const totalFixable = (parseInt(damaged||0,10) + parseInt(lost||0,10));
    if (totalFixable <= 0) {
        Swal.fire('Info','Nothing to repair.','info');
        return;
    }
    Swal.fire({
        title: 'Repair to Available',
        html: `
            <div class="text-left text-sm mb-2">
                <div class="mb-1">Damaged: <b>${damaged}</b> | Lost: <b>${lost}</b></div>
                <div>Enter how many items to mark as Available.</div>
            </div>
            <input id="repairQty" type="number" min="1" max="${totalFixable}" value="${Math.min(1,totalFixable)}" class="swal2-input" placeholder="Quantity (max: ${totalFixable})" />
        `,
        showCancelButton: true,
        confirmButtonText: 'Apply',
        preConfirm: () => {
            const val = Math.max(1, parseInt(document.getElementById('repairQty').value||'1',10));
            if (val > totalFixable) {
                Swal.showValidationMessage(`Maximum allowed is ${totalFixable}. You entered ${val}.`);
                return false;
            }
            const body = new URLSearchParams();
            body.append('ids', String(id));
            body.append('reset_available','1');
            body.append('reset_qty', String(val));
            return fetch('update_equipment.php', { method:'POST', body }).then(r=>r.json());
        }
    }).then(res=>{ if(res.isConfirmed){ Swal.fire('Done','Availability updated.','success').then(()=>location.reload()); }});
}

function returnAll(id){
    Swal.fire({
        title: 'Mark all active borrowed bookings for this equipment as Returned?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, return all'
    }).then(res => {
        if(!res.isConfirmed) return;
        const params = new URLSearchParams();
        params.append('equipment_id', id);
        fetch('return_equipment.php', { method: 'POST', body: params })
            .then(r => r.json())
            .then(data => {
                if(data.success){
                    Swal.fire('Done', data.message || 'Marked as returned', 'success').then(()=>location.reload());
                } else {
                    Swal.fire('Error', data.message || 'Failed to return', 'error');
                }
            })
            .catch(() => Swal.fire('Error','Network error','error'));
    });
}

function toggleActions(btn){
  const menu = btn.parentElement.parentElement.querySelector('.actions-menu');
  document.querySelectorAll('.actions-menu').forEach(m => { if (m !== menu) m.classList.add('hidden'); });
  menu.classList.toggle('hidden');
  // Close on outside click
  function onDoc(e){ if(!e.target.closest('.actions-menu') && !e.target.closest('button')){ menu.classList.add('hidden'); document.removeEventListener('click', onDoc); } }
  setTimeout(()=>document.addEventListener('click', onDoc),0);
}

function attachReturnsHandler(equipmentId){
  const btn = document.getElementById('manageReturnsBtn');
  if(!btn) return;
  btn.addEventListener('click', async () => {
    const res = await fetch(`get_active_bookings.php?equipment_id=${equipmentId}`);
    const data = await res.json();
    if(!data.success){ Swal.fire('Error', data.message || 'Failed to load bookings', 'error'); return; }
    const rows = data.bookings || [];
    if(rows.length === 0){ Swal.fire('Info','No active borrowed bookings.','info'); return; }

    const list = rows.map(r => `
      <div class=\"flex items-center justify-between border-b py-2\">
        <div>
          <div class=\"text-sm font-semibold\">Booking #${r.id}</div>
          <div class=\"text-xs text-gray-500\">Qty: ${r.quantity} | From: ${r.from_date}</div>
        </div>
        <div class=\"flex items-center gap-2\">
          <input type=\"number\" id=\"retq_${r.id}\" min=\"1\" max=\"${r.quantity}\" value=\"${r.quantity}\" class=\"w-20 border rounded p-1 text-sm\" />
          <select id=\"rets_${r.id}\" class=\"border rounded p-1 text-sm\">
            <option value=\"Returned\">Returned</option>
            <option value=\"Lost\">Lost</option>
            <option value=\"Damaged\">Damaged</option>
          </select>
          <button class=\"px-2 py-1 text-white bg-green-600 rounded text-sm\" onclick=\"submitReturn(${r.id})\">Apply</button>
        </div>
      </div>`).join('');

    Swal.fire({
      title: 'Manage Returns',
      html: `<div class=\"text-left max-h-80 overflow-y-auto\">${list}</div>`,
      showCancelButton: true,
      showConfirmButton: false
    });
  });
}

async function submitReturn(bookingId){
  const qtyEl = document.getElementById(`retq_${bookingId}`);
  const stEl = document.getElementById(`rets_${bookingId}`);
  const qty = Math.max(1, parseInt(qtyEl.value||'1',10));
  const status = stEl.value;
  const body = new URLSearchParams();
  body.append('booking_id', bookingId);
  body.append('return_qty', qty);
  body.append('mark_status', status);
  const res = await fetch('process_return.php', { method:'POST', body });
  const data = await res.json();
  if(data.success){
    Swal.fire('Done', 'Return processed', 'success').then(()=>location.reload());
  } else {
    Swal.fire('Error', data.message || 'Failed to process return', 'error');
  }
}
// Update bulk action buttons based on checkbox selection
function updateBulkActions() {
    const checkboxes = document.querySelectorAll('.equipment-checkbox:checked');
    const count = checkboxes.length;
    const bulkUpdateBtn = document.getElementById('bulkUpdateBtn');
    const resetBtn = document.getElementById('resetBtn');
    const headerBulkUpdateBtn = document.getElementById('headerBulkUpdateBtn');
    const headerResetBtn = document.getElementById('headerResetBtn');
    const selectAll = document.getElementById('selectAll');
    
    // Update all bulk action buttons
    [bulkUpdateBtn, resetBtn, headerBulkUpdateBtn, headerResetBtn].forEach(btn => {
        if (btn) {
            if (count > 0) {
                btn.disabled = false;
                btn.classList.remove('bg-gray-400', 'cursor-not-allowed', 'opacity-60');
                btn.classList.add('bg-green-700', 'hover:bg-green-800', 'cursor-pointer');
                if (btn.id.includes('Reset')) {
                    btn.classList.remove('bg-green-700', 'hover:bg-green-800');
                    btn.classList.add('bg-gray-700', 'hover:bg-gray-800');
                }
                btn.removeAttribute('title');
            } else {
                btn.disabled = true;
                btn.classList.add('bg-gray-400', 'cursor-not-allowed', 'opacity-60');
                btn.classList.remove('bg-green-700', 'hover:bg-green-800', 'bg-gray-700', 'hover:bg-gray-800', 'cursor-pointer');
                btn.setAttribute('title', 'Please select equipment items first');
            }
        }
    });
    
    // Update select all checkbox state
    if (selectAll) {
        const allCheckboxes = document.querySelectorAll('.equipment-checkbox');
        selectAll.checked = allCheckboxes.length > 0 && checkboxes.length === allCheckboxes.length;
        selectAll.indeterminate = checkboxes.length > 0 && checkboxes.length < allCheckboxes.length;
    }
}

// Select all checkbox handler
document.getElementById('selectAll').addEventListener('change', function(e) {
    document.querySelectorAll('.equipment-checkbox').forEach(checkbox => {
        checkbox.checked = e.target.checked;
    });
    updateBulkActions();
});

// Auto-search functionality
let searchTimeout;
document.getElementById('searchInput').addEventListener('input', function(e) {
    clearTimeout(searchTimeout);
    const searchValue = e.target.value.trim();
    
    // Debounce search - wait 300ms after user stops typing
    searchTimeout = setTimeout(() => {
        const url = new URL(window.location.href);
        if (searchValue) {
            url.searchParams.set('search', searchValue);
        } else {
            url.searchParams.delete('search');
        }
        // Preserve status filter if exists
        const status = url.searchParams.get('status');
        if (status) {
            url.searchParams.set('status', status);
        }
        window.location.href = url.toString();
    }, 300);
});

document.getElementById('bulkUpdateForm').addEventListener('submit', function(e) {
    e.preventDefault();
    let selectedIds = Array.from(document.querySelectorAll('.equipment-checkbox:checked'))
        .map(checkbox => checkbox.value);
    // If nothing explicitly selected (selection UI hidden), apply to all rows currently rendered
    if (selectedIds.length === 0) {
        selectedIds = Array.from(document.querySelectorAll('.manage-trigger'))
            .map(btn => { try { const d = JSON.parse(btn.getAttribute('data-manage')); return String(d.id); } catch(_) { return null; } })
            .filter(Boolean);
    }
    if (selectedIds.length === 0) {
        Swal.fire('Error', 'No equipment items found to update.', 'error');
        return;
    }

    // Client-side max validation per selected row when marking Damaged/Lost
    const form = this;
    const status = form.querySelector('select[name="new_status"]').value;
    const qty = Math.max(1, parseInt(form.querySelector('input[name="qty"]').value || '1', 10));
    if ((status === 'Damaged' || status === 'Lost')) {
        const violations = [];
        const sourceCbs = document.querySelectorAll('.equipment-checkbox:checked');
        const rows = sourceCbs.length ? Array.from(sourceCbs) : Array.from(document.querySelectorAll('.manage-trigger'));
        rows.forEach(el => {
            const avail = Number(el.getAttribute('data-available')) || Number(el.getAttribute('data-avail')) || 0;
            const name = el.getAttribute('data-name') || (el.getAttribute('data-manage') ? (JSON.parse(el.getAttribute('data-manage')).name) : ('ID'));
            if (qty > avail) {
                violations.push(`${name} (max ${avail})`);
            }
        });
        if (violations.length > 0) {
            Swal.fire({
                icon: 'error',
                title: 'Quantity exceeds available',
                html: `<div class="text-left text-sm">The following items cannot apply qty ${qty}:<br><ul class="list-disc ml-5 mt-2">${violations.map(v=>`<li>${v}</li>`).join('')}</ul></div>`
            });
            return;
        }
    }

    const formData = new URLSearchParams(new FormData(this));
    formData.append('ids', selectedIds.join(','));
    fetch('update_equipment.php', {
        method: 'POST',
        body: formData
    })
    .then(res => {
        if (!res.ok) throw new Error('Network response was not ok');
        return res.json();
    })
    .then(data => {
        if (data.success) {
            Swal.fire('Updated!', '', 'success').then(() => location.reload());
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(error => {
        Swal.fire('Error', 'Something went wrong. Check the console.', 'error');
        console.error('Error:', error);
    });
});

function resetSelectedToAvailable() {
    const selectedIds = Array.from(document.querySelectorAll('.equipment-checkbox:checked'))
        .map(cb => cb.value);
    if (selectedIds.length === 0) {
        Swal.fire('Error', 'Please select at least one equipment item.', 'error');
        return;
    }
    Swal.fire({
        title: 'Reset selected items to Available?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, reset',
    }).then(res => {
        if (!res.isConfirmed) return;
        const params = new URLSearchParams();
        params.append('ids', selectedIds.join(','));
        params.append('reset_available', '1');
        fetch('update_equipment.php', { method: 'POST', body: params })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Done', 'Selected items reset to Available.', 'success').then(()=>location.reload());
                } else {
                    Swal.fire('Error', data.message || 'Failed to reset', 'error');
                }
            })
            .catch(()=>Swal.fire('Error', 'Network error', 'error'));
    });
}

function adjustCounters(id, qty, damaged, lost, booked){
  const html = `
    <div class="text-left">
      <div class="mb-2 text-sm text-gray-600">Quantity: ${qty} | Damaged: ${damaged} | Lost: ${lost} | Booked: ${booked}</div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm mb-1">Damaged +/-</label>
          <input id="adj_damaged" type="number" value="0" class="w-full border rounded p-2" />
        </div>
        <div>
          <label class="block text-sm mb-1">Lost +/-</label>
          <input id="adj_lost" type="number" value="0" class="w-full border rounded p-2" />
        </div>
      </div>
    </div>`;
  Swal.fire({
    title: 'Adjust Counters',
    html,
    showCancelButton: true,
    confirmButtonText: 'Apply',
    preConfirm: () => {
      const d = parseInt(document.getElementById('adj_damaged').value||'0',10);
      const l = parseInt(document.getElementById('adj_lost').value||'0',10);
      const body = new URLSearchParams();
      body.append('adjust_counters','1');
      body.append('id', id);
      body.append('d_delta', d);
      body.append('l_delta', l);
      return fetch('update_equipment.php', { method:'POST', body }).then(r=>r.json());
    }
  }).then(res=>{ if(res.isConfirmed){ location.reload(); }});
}
</script>
</body>
</html>
