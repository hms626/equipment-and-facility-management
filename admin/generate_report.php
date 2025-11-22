<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

$fullname = '';
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmtUser = $conn->prepare("SELECT TRIM(CONCAT_WS(' ', fname, mname, lname)) AS fullname FROM users WHERE id = ?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $resultUser = $stmtUser->get_result();
    if ($rowUser = $resultUser->fetch_assoc()) {
        $fullname = $rowUser['fullname'];
    }
    $stmtUser->close();
}

// --- Get available months ---
$months = [];
$sqlEquipMonths = "SELECT DISTINCT DATE_FORMAT(from_date, '%Y-%m') as month FROM equipment_bookings ORDER BY month ASC";
$resultEquipMonths = $conn->query($sqlEquipMonths);
if ($resultEquipMonths) while ($row = $resultEquipMonths->fetch_assoc()) $months[] = $row['month'];

$sqlFacilityMonths = "SELECT DISTINCT DATE_FORMAT(from_date, '%Y-%m') as month FROM facility_bookings ORDER BY month ASC";
$resultFacilityMonths = $conn->query($sqlFacilityMonths);
if ($resultFacilityMonths) while ($row = $resultFacilityMonths->fetch_assoc()) $months[] = $row['month'];

$months = array_unique($months);
sort($months);

$selected_month = $_POST['selected_month'] ?? '';
$totalEquipment = $totalFacility = $totalAll = 0;
$equipmentReport = $facilityReport = [];
$equipmentTop = $facilityTop = [];
$equipPercent = $facPercent = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selected_month !== '') {
    $from_date = $selected_month . '-01';
    $to_date = date('Y-m-t', strtotime($from_date));

    // --- Totals directly from DB ---
    $stmtEquipTotal = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM equipment_bookings 
        WHERE status IN ('Pending','Approved') 
        AND from_date BETWEEN ? AND ?
    ");
    $stmtEquipTotal->bind_param("ss", $from_date, $to_date);
    $stmtEquipTotal->execute();
    $totalEquipment = $stmtEquipTotal->get_result()->fetch_assoc()['total'] ?? 0;
    $stmtEquipTotal->close();

    $stmtFacTotal = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM facility_bookings 
        WHERE status IN ('Pending','Approved') 
        AND from_date BETWEEN ? AND ?
    ");
    $stmtFacTotal->bind_param("ss", $from_date, $to_date);
    $stmtFacTotal->execute();
    $totalFacility = $stmtFacTotal->get_result()->fetch_assoc()['total'] ?? 0;
    $stmtFacTotal->close();

    $totalAll = $totalEquipment + $totalFacility;
    $equipPercent = $totalAll ? round(($totalEquipment / $totalAll) * 100, 1) : 0;
    $facPercent   = $totalAll ? round(($totalFacility / $totalAll) * 100, 1) : 0;

    // --- Equipment breakdown ---
    $sqlEquip = "
        SELECT e.name, COUNT(b.id) AS total_booked
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        WHERE b.status IN ('Pending','Approved') 
        AND b.from_date BETWEEN ? AND ?
        GROUP BY b.equipment_id
        ORDER BY total_booked DESC
    ";
    $stmt = $conn->prepare($sqlEquip);
    $stmt->bind_param('ss', $from_date, $to_date);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $equipmentReport[] = $row;
    }
    $equipmentTop = array_slice($equipmentReport, 0, 3);
    $stmt->close();

    // --- Facility breakdown ---
    $sqlFac = "
        SELECT f.name, COUNT(b.id) AS total_booked
        FROM facility_bookings b
        JOIN facilities f ON b.facility_id = f.id
        WHERE b.status IN ('Pending','Approved') 
        AND b.from_date BETWEEN ? AND ?
        GROUP BY b.facility_id
        ORDER BY total_booked DESC
    ";
    $stmtF = $conn->prepare($sqlFac);
    $stmtF->bind_param('ss', $from_date, $to_date);
    $stmtF->execute();
    $resultF = $stmtF->get_result();
    while ($row = $resultF->fetch_assoc()) {
        $facilityReport[] = $row;
    }
    $facilityTop = array_slice($facilityReport, 0, 3);
    $stmtF->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | Generate Report</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
body, html { height: 100%; }
body { display: flex; overflow: hidden; }
main { flex: 1; overflow-y: auto; padding: 1.5rem; }

/* Print styles */
@media print {
    @page { size: A4; margin: 20mm; }
    body { display: block; background: white; }
    main { padding: 0; overflow: visible; }
    aside, form, button, select, .no-print, .page-title { display: none !important; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #111; padding: 6px; font-size: 12px; }
    h1, h2 { page-break-after: avoid; }
}
/* Ensure full height and width layout */
html, body {
  height: 100%;
  width: 100%;
  margin: 0;
  padding: 0;
  overflow-x: hidden;
}

body { 
  display: block;
}

/* Main content fills remaining space */
main {
  min-height: 100vh;
  width: 100% !important;
  max-width: 100% !important;
  box-sizing: border-box;
  margin: 0;
}
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<div class="flex-1 md:ml-72 overflow-auto relative bg-gray-50">
  <!-- Enhanced Mobile Top Bar -->
  <div class="flex items-center justify-between p-4 bg-white/95 backdrop-blur-md shadow-lg md:hidden sticky top-0 z-30 border-b border-gray-100">
    <button onclick="toggleSidebar()" class="text-green-600 hover:text-green-700 focus:outline-none transition-all duration-300 hover:scale-110 p-2 rounded-xl hover:bg-green-50">
      <i data-lucide="menu" class="w-6 h-6"></i>
    </button>
    <div class="flex items-center gap-3">
      <img src="../assets/logo.png" alt="Logo" class="h-8 w-8 rounded-full shadow-md">
      <span class="font-bold text-lg bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent">EFMS Portal</span>
    </div>
    <div class="w-10"></div> <!-- Spacer for alignment -->
  </div>

<main class="flex-1 bg-gray-100 min-h-screen p-6">

<!-- Screen Header -->
<div class="flex items-center mb-6 no-print">
    <a href="reports.php" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold px-4 py-2 rounded-lg shadow mr-4">
        &larr; Back
    </a>
    <h1 class="text-2xl font-bold page-title">Generate Report</h1>
</div>

<!-- Filter Form -->
<div class="bg-white rounded-xl p-6 shadow mb-6 no-print">
    <form method="POST" class="flex flex-col md:flex-row items-center gap-4">
        <div>
            <label class="font-semibold">Select Month:</label>
            <select name="selected_month" class="border rounded px-3 py-2" required>
                <option value="">-- Select Month --</option>
                <?php foreach($months as $month): ?>
                    <option value="<?= $month ?>" <?= ($month == $selected_month ? 'selected' : '') ?>>
                        <?= date('F Y', strtotime($month . '-01')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-semibold px-5 py-2 rounded-lg shadow">
            Generate
        </button>
    </form>
</div>

<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selected_month !== ''): ?>
<div class="mb-4 text-right no-print">
    <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2 rounded-lg shadow">
        Print Report
    </button>
</div>

    <!-- Report Container -->
    <div class="bg-white rounded-xl shadow-lg p-10 space-y-10">

    <!-- Print Header -->
    <div class="border-b pb-4 print:block hidden">
    <div class="flex justify-start">
        <img src="../assets/header.png" alt="Report Header" 
            class="mb-2 w-80 h-auto">
    </div>
    
    <!-- Divider line -->
    <hr class="my-2 border-t-2 border-gray-600">

   <p class="mt-2 text-left text-gray-700 text-sm whitespace-pre-line">
    <b>FEU ROOSEVELT COLLEGE MARIKINA</b><br>
    <b>FACILITIES AND EQUIPMENT UTILIZATION ANALYTICS REPORT</b><br>
    <b>Report Period:</b> <?= date("F d, Y", strtotime($from_date)) ?> - <?= date("F d, Y", strtotime($to_date)) ?><br>
    <b>Generated Date:</b> <?= date("F d, Y") ?>
</p>
</div>

    <!-- Executive Summary -->
    <section>
        <h2 class="text-xl font-bold mb-3 border-b pb-1">EXECUTIVE SUMMARY</h2>
        <p class="text-gray-700 leading-relaxed">
            This report presents a comprehensive analysis of facilities and equipment utilization at 
            FEU Roosevelt College Marikina based on booking system data.
        </p>
        <div class="mt-3 space-y-1 text-gray-800">
            <p><strong>Total Bookings Recorded:</strong> <?= $totalAll ?> transactions</p>
            <p><strong>Equipment Bookings:</strong> <?= $totalEquipment ?> (<?= $equipPercent ?>%)</p>
            <p><strong>Facility Bookings:</strong> <?= $totalFacility ?> (<?= $facPercent ?>%)</p>
        </div>
        <div class="mt-3">
            <p class="font-semibold">Key Findings</p>
            <ul class="list-disc ml-6 text-gray-700">
                <?php if ($facPercent > $equipPercent): ?>
                    <li>Facilities are utilized more than equipment (<?= $facPercent ?>% vs <?= $equipPercent ?>%).</li>
                <?php elseif ($equipPercent > $facPercent): ?>
                    <li>Equipment is utilized more than facilities (<?= $equipPercent ?>% vs <?= $facPercent ?>%).</li>
                <?php else: ?>
                    <li>Facilities and equipment are equally utilized (<?= $equipPercent ?>%).</li>
                <?php endif; ?>
                <li>These insights highlight where resources should be prioritized for improvement.</li>
            </ul>
        </div>
    </section>

    <!-- Equipment Utilization -->
    <section>
        <h2 class="text-xl font-bold mb-3 border-b pb-1">2. EQUIPMENT UTILIZATION REPORT</h2>
        <h3 class="font-semibold mb-2">Top Booked Equipment Items</h3>
        <div class="overflow-x-auto">
            <table class="w-full border text-sm">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="border px-3 py-2 text-left">Equipment</th>
                        <th class="border px-3 py-2 text-center">Bookings</th>
                        <th class="border px-3 py-2 text-center">Utilization Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($equipmentTop as $row): 
                        $percent = $totalEquipment ? round(($row['total_booked']/$totalEquipment)*100,1) : 0;
                    ?>
                    <tr class="odd:bg-white even:bg-gray-50">
                        <td class="border px-3 py-2"><?= $row['name'] ?></td>
                        <td class="border px-3 py-2 text-center"><?= $row['total_booked'] ?></td>
                        <td class="border px-3 py-2 text-center"><?= $percent ?>% of total</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Facility Utilization -->
    <section>
        <h2 class="text-xl font-bold mb-3 border-b pb-1">3. FACILITY UTILIZATION REPORT</h2>
        <h3 class="font-semibold mb-2">Booking Distribution</h3>
        <div class="overflow-x-auto">
            <table class="w-full border text-sm">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="border px-3 py-2 text-left">Facility</th>
                        <th class="border px-3 py-2 text-center">Bookings</th>
                        <th class="border px-3 py-2 text-center">Utilization %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($facilityReport as $row): 
                        $percent = $totalFacility ? round(($row['total_booked']/$totalFacility)*100,1) : 0;
                    ?>
                    <tr class="odd:bg-white even:bg-gray-50">
                        <td class="border px-3 py-2"><?= $row['name'] ?></td>
                        <td class="border px-3 py-2 text-center"><?= $row['total_booked'] ?></td>
                        <td class="border px-3 py-2 text-center"><?= $percent ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Recommendations -->
    <section>
        <h2 class="text-xl font-bold mb-3 border-b pb-1">4. RECOMMENDATIONS</h2>
        <p class="font-semibold">Immediate Actions</p>
        <ul class="list-disc ml-6 text-gray-700">
            <li>Increase inventory for high-demand equipment.</li>
            <li>Optimize scheduling for heavily used facilities.</li>
            <li>Monitor A/V equipment for event readiness.</li>
        </ul>
        <p class="font-semibold mt-3">Long-term Strategies</p>
        <ul class="list-disc ml-6 text-gray-700">
            <li>Conduct regular utilization analysis to identify trends.</li>
            <li>Expand resources based on demand patterns.</li>
            <li>Gather user feedback for continuous improvement.</li>
        </ul>
    </section>

    <!-- Footer -->
    <footer class="pt-6 border-t text-sm text-gray-700">
        <p><strong>Prepared by:</strong> <?= htmlspecialchars($fullname) ?></p>
        <p><strong>Date:</strong> <?= date("F d, Y") ?></p>
    </footer>
</div>
<?php endif; ?>

</main>
</div>
</body>
</html>
