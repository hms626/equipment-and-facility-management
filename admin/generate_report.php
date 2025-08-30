<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// --- Get available months ---
$months = [];

// Equipment months
$sqlEquipMonths = "SELECT DISTINCT DATE_FORMAT(from_date, '%Y-%m') as month FROM equipment_bookings ORDER BY month ASC";
$resultEquipMonths = $conn->query($sqlEquipMonths);
if ($resultEquipMonths) while ($row = $resultEquipMonths->fetch_assoc()) $months[] = $row['month'];

// Facility months
$sqlFacilityMonths = "SELECT DISTINCT DATE_FORMAT(from_date, '%Y-%m') as month FROM facility_bookings ORDER BY month ASC";
$resultFacilityMonths = $conn->query($sqlFacilityMonths);
if ($resultFacilityMonths) while ($row = $resultFacilityMonths->fetch_assoc()) $months[] = $row['month'];

$months = array_unique($months);
sort($months);

$selected_month = $_POST['selected_month'] ?? '';
$totalEquipment = $totalFacility = 0;
$equipmentReport = $facilityReport = [];
$equipmentTop = $facilityTop = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selected_month !== '') {
    $from_date = $selected_month . '-01';
    $to_date = date('Y-m-t', strtotime($from_date));

    // Equipment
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
        $totalEquipment += $row['total_booked'];
    }
    $equipmentTop = array_slice($equipmentReport, 0, 3);

    // Facility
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
        $totalFacility += $row['total_booked'];
    }
    $facilityTop = array_slice($facilityReport, 0, 3);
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
/* Make main content scrollable while sidebar stays fixed */
body, html {
    height: 100%;
}
body {
    display: flex;
    overflow: hidden;
}

/* Sidebar fixed, main scrollable */
main {
    flex: 1;
    overflow-y: auto;
    padding: 1.5rem;
}

/* Print styles */
@media print {
    body {
        display: block;
    }
    main {
        padding: 0;
        overflow: visible;
    }
    /* Hide sidebar, filter form, buttons */
    aside, form, button, select {
        display: none !important;
    }
    /* Tables full width for print */
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th, td {
        border: 1px solid #111;
        padding: 0.5rem;
    }
    /* Headings bigger for print */
    h1, h2 {
        page-break-after: avoid;
    }
}
</style>
</head>
<body class="bg-gray-50">

<?php include 'sidebar.php'; ?>

<main class="bg-gray-100 min-h-screen">

<div class="flex items-center mb-6">
    <a href="reports.php" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold px-4 py-2 rounded-lg shadow mr-4 no-print">
        &larr; Back
    </a>
    <h1 class="text-2xl font-bold">Generate Report</h1>
</div>

<!-- Filter Form -->
<div class="bg-white rounded-xl p-6 shadow mb-6">
    <form method="POST" class="flex flex-col md:flex-row items-center gap-4">
        <div>
            <label class="font-semibold">Select Month:</label>
            <select name="selected_month" class="border rounded px-3 py-1" required>
                <option value="">-- Select Month --</option>
                <?php foreach($months as $month): ?>
                    <option value="<?= $month ?>" <?= ($month == $selected_month ? 'selected' : '') ?>>
                        <?= date('F Y', strtotime($month . '-01')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-green-500 hover:bg-green-600 text-white font-semibold px-4 py-2 rounded-lg shadow">
            Generate
        </button>
    </form>
</div>

<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selected_month !== ''): ?>
<div class="mb-4 text-right">
    <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold px-4 py-2 rounded-lg shadow">
        Print Report
    </button>
</div>


<!-- Totals -->
<div class="bg-white rounded-xl shadow p-6 mb-6">
    <h2 class="text-xl font-bold mb-4">Total Bookings</h2>
    <p class="text-green-700 font-semibold">Equipment: <?= $totalEquipment ?></p>
    <p class="text-blue-700 font-semibold">Facilities: <?= $totalFacility ?></p>
</div>

<!-- Top 3 Booked Equipment -->
<div class="bg-white rounded-xl shadow p-6 mb-6">
    <h2 class="text-xl font-bold mb-4">Top 3 Equipment</h2>
    <ol class="list-decimal list-inside">
        <?php foreach($equipmentTop as $row): 
            $percent = $totalEquipment ? round(($row['total_booked']/$totalEquipment)*100,1) : 0;
        ?>
            <li><?= $row['name'] ?> - <?= $row['total_booked'] ?> (<?= $percent ?>%)</li>
        <?php endforeach; ?>
    </ol>
</div>

<!-- Top 3 Booked Facilities -->
<div class="bg-white rounded-xl shadow p-6 mb-6">
    <h2 class="text-xl font-bold mb-4">Top 3 Facilities</h2>
    <ol class="list-decimal list-inside">
        <?php foreach($facilityTop as $row): 
            $percent = $totalFacility ? round(($row['total_booked']/$totalFacility)*100,1) : 0;
        ?>
            <li><?= $row['name'] ?> - <?= $row['total_booked'] ?> (<?= $percent ?>%)</li>
        <?php endforeach; ?>
    </ol>
</div>

<!-- Full Tables -->
<div class="bg-white rounded-xl shadow p-6 mb-6">
    <h2 class="text-xl font-bold mb-4">Equipment Bookings</h2>
    <table class="w-full table-auto border-collapse">
        <thead>
            <tr class="bg-gray-200">
                <th class="border px-4 py-2">Equipment</th>
                <th class="border px-4 py-2">Bookings</th>
                <th class="border px-4 py-2">Percentage</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($equipmentReport as $row): 
                $percent = $totalEquipment ? round(($row['total_booked']/$totalEquipment)*100,1) : 0;
            ?>
            <tr>
                <td class="border px-4 py-2"><?= $row['name'] ?></td>
                <td class="border px-4 py-2 text-center"><?= $row['total_booked'] ?></td>
                <td class="border px-4 py-2 text-center"><?= $percent ?>%</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="bg-white rounded-xl shadow p-6 mb-6">
    <h2 class="text-xl font-bold mb-4">Facility Bookings</h2>
    <table class="w-full table-auto border-collapse">
        <thead>
            <tr class="bg-gray-200">
                <th class="border px-4 py-2">Facility</th>
                <th class="border px-4 py-2">Bookings</th>
                <th class="border px-4 py-2">Percentage</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($facilityReport as $row): 
                $percent = $totalFacility ? round(($row['total_booked']/$totalFacility)*100,1) : 0;
            ?>
            <tr>
                <td class="border px-4 py-2"><?= $row['name'] ?></td>
                <td class="border px-4 py-2 text-center"><?= $row['total_booked'] ?></td>
                <td class="border px-4 py-2 text-center"><?= $percent ?>%</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php endif; ?>

</main>
</body>
</html>
