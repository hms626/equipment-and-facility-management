<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Redirect if not logged in or not admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Filters
$status_filter = $_GET['status'] ?? '';
$type_filter   = $_GET['type'] ?? '';
$search        = $_GET['search'] ?? '';

// Build query
$sql = "SELECT 
    e.id, 
    e.name, 
    e.description, 
    e.quantity, 
    e.image,
    e.status,
    e.equipment_type AS type,
    e.updated_at,
    COALESCE(COUNT(DISTINCT eb.id), 0) as active_bookings
FROM equipment e
LEFT JOIN equipment_bookings eb 
    ON e.id = eb.equipment_id  
    AND eb.status = 'Approved'  
    AND eb.equipment_status = 'Borrowed'
WHERE 1=1";

$params = [];
$types  = "";

if ($status_filter) {
    if ($status_filter === 'Available') {
        $sql .= " AND (e.status = '' OR e.status IS NULL)";
    } else {
        $sql .= " AND e.status = ?";
        $params[] = $status_filter;
        $types .= "s";
    }
}

if ($type_filter) {
    $sql .= " AND e.equipment_type = ?";
    $params[] = $type_filter;
    $types .= "s";
}

if ($search) {
    $sql .= " AND (e.name LIKE ? OR e.description LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$sql .= " GROUP BY e.id ORDER BY 
    CASE e.status 
        WHEN 'Damaged' THEN 1 
        WHEN 'Lost' THEN 2 
        WHEN 'Overdue' THEN 3 
        WHEN 'Returned' THEN 4 
        ELSE 5 
    END, e.name ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Stats
$stats_sql = "SELECT 
    SUM(CASE WHEN status = 'Damaged' THEN 1 ELSE 0 END) as damaged_count,
    SUM(CASE WHEN status = 'Lost' THEN 1 ELSE 0 END) as lost_count,
    SUM(CASE WHEN status = 'Overdue' THEN 1 ELSE 0 END) as overdue_count,
    SUM(CASE WHEN status = 'Returned' THEN 1 ELSE 0 END) as returned_count,
    SUM(CASE WHEN status = '' OR status IS NULL THEN 1 ELSE 0 END) as available_count,
    COUNT(*) as total_count
FROM equipment";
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
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen">
    <!-- Top Bar -->
    <div class="flex justify-between items-center p-5 bg-white shadow">
        <h1 class="text-2xl font-bold text-green-700">Equipment Maintenance</h1>
        <div class="flex gap-2">
            <button onclick="exportReport()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition flex items-center gap-2">
                <i data-lucide="download" class="w-5 h-5"></i> Export Report
            </button>
            <button onclick="openBulkUpdateModal()" class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition flex items-center gap-2">
                <i data-lucide="wrench" class="w-5 h-5"></i> Bulk Update
            </button>
        </div>
    </div>

    <!-- Stats -->
    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
        <?php
        $cards = [
            ['Total Equipment', $stats['total_count'], 'package', 'gray-400', ''],
            ['Available', $stats['available_count'], 'check-circle', 'green-500', 'border-green-500'],
            ['Damaged', $stats['damaged_count'], 'alert-triangle', 'red-500', 'border-red-500'],
            ['Lost', $stats['lost_count'], 'search-x', 'orange-500', 'border-orange-500'],
            ['Overdue', $stats['overdue_count'], 'clock', 'yellow-500', 'border-yellow-500'],
            ['Returned', $stats['returned_count'], 'rotate-ccw', 'blue-500', 'border-blue-500']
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
    <a href="maintenance.php?status=Available" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors 
        <?= $status_filter === 'Available' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">Available</a>
    
    <a href="maintenance.php?status=Damaged" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors 
        <?= $status_filter === 'Damaged' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">Damaged</a>
    
    <a href="maintenance.php?status=Lost" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors 
        <?= $status_filter === 'Lost' ? 'bg-orange-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">Lost</a>
    
    <a href="maintenance.php?status=Overdue" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors 
        <?= $status_filter === 'Overdue' ? 'bg-yellow-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">Overdue</a>
    
    <a href="maintenance.php?status=Returned" class="px-4 py-2 rounded-lg text-sm font-medium transition-colors 
        <?= $status_filter === 'Returned' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">Returned</a>
    
    <form method="GET" class="flex items-center gap-2">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search equipment..." class="border border-gray-300 rounded p-2 text-sm">
        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 text-sm">Apply</button>
    </form>
</div>
    <!-- Equipment Table -->
    <div class="p-5">
        <div class="bg-white rounded-lg shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-4 py-2 text-left">Image</th>
                        <th class="px-4 py-2 text-left">Name</th>
                        <th class="px-4 py-2 text-left">Type</th>
                        <th class="px-4 py-2 text-left">Status</th>
                        <th class="px-4 py-2 text-left">Quantity</th>
                        <th class="px-4 py-2 text-left">Active Bookings</th>
                        <th class="px-4 py-2 text-left">Last Updated</th>
                        <th class="px-4 py-2 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="px-4 py-2">
                            <img src="uploads/<?= htmlspecialchars($row['image']) ?>" 
                                 alt="<?= htmlspecialchars($row['name']) ?>" 
                                 class="w-12 h-12 object-cover rounded">
                        </td>
                        <td class="px-4 py-2 font-semibold"><?= htmlspecialchars($row['name']) ?></td>
                        <td class="px-4 py-2"><?= htmlspecialchars($row['type']) ?></td>
                        <td class="px-4 py-2">
                            <span class="status-badge px-2 py-1 rounded text-white 
                                <?= $row['status'] === 'Damaged' ? 'bg-red-500' : 
                                    ($row['status'] === 'Lost' ? 'bg-orange-500' :
                                    ($row['status'] === 'Overdue' ? 'bg-yellow-500' :
                                    ($row['status'] === 'Returned' ? 'bg-blue-500' : 'bg-green-500'))) ?>">
                                <?= $row['status'] ?: 'Available' ?>
                            </span>
                        </td>
                        <td class="px-4 py-2"><?= $row['quantity'] ?></td>
                        <td class="px-4 py-2"><?= $row['active_bookings'] ?></td>
                        <td class="px-4 py-2"><?= date('Y-m-d', strtotime($row['updated_at'])) ?></td>
                        <td class="px-4 py-2">
                            <button onclick="openUpdateModal(<?= $row['id'] ?>)" 
                                class="inline-flex items-center justify-center bg-green-600 text-white font-semibold px-3 py-1.5 rounded-md shadow hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-1 transition">
                                Update
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Bulk Update Modal -->
<div id="bulkUpdateModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md">
        <h2 class="text-xl font-bold mb-4">Bulk Update Equipment</h2>
        <form id="bulkUpdateForm">
            <label class="block mb-2">Select Status</label>
            <select name="new_status" class="w-full border rounded p-2 mb-4">
                <option value="Damaged">Damaged</option>
                <option value="Lost">Lost</option>
                <option value="Overdue">Overdue</option>
                <option value="Returned">Returned</option>
                <option value="">Available</option>
            </select>
            <textarea name="notes" placeholder="Notes (optional)" class="w-full border rounded p-2 mb-4"></textarea>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeBulkUpdateModal()" class="px-4 py-2 bg-gray-300 rounded">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
lucide.createIcons();

function openBulkUpdateModal() {
    document.getElementById('bulkUpdateModal').classList.remove('hidden');
}
function closeBulkUpdateModal() {
    document.getElementById('bulkUpdateModal').classList.add('hidden');
}

function exportReport() {
    window.location.href = 'export_maintenance.php';
}

function openUpdateModal(id) {
    Swal.fire({
        title: 'Update Equipment Status',
        html: `
            <select id="status" class="swal2-input">
                <option value="Damaged">Damaged</option>
                <option value="Lost">Lost</option>
                <option value="Overdue">Overdue</option>
                <option value="Returned">Returned</option>
                <option value="">Available</option>
            </select>
            <textarea id="notes" class="swal2-textarea" placeholder="Notes"></textarea>
        `,
        showCancelButton: true,
        confirmButtonText: 'Update',
        preConfirm: () => {
            const status = document.getElementById('status').value;
            const notes = document.getElementById('notes').value;
            return fetch('update_equipment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${id}&status=${status}&notes=${encodeURIComponent(notes)}`
            }).then(res => res.json());
        }
    }).then(result => {
        if (result.isConfirmed) {
            Swal.fire('Updated!', '', 'success').then(() => location.reload());
        }
    });
}

// Bulk update submit
document.getElementById('bulkUpdateForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new URLSearchParams(new FormData(this));
    fetch('update_equipment.php', {
        method: 'POST',
        body: formData
    }).then(res => res.json())
      .then(data => {
        if (data.success) {
            Swal.fire('Updated!', '', 'success').then(() => location.reload());
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    });
});
</script>
</body>
</html>