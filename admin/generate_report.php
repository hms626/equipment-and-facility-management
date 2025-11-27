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

// --- Get available months from all booking sources ---
// Include months from both booking dates AND creation dates to capture all historical data
$months = [];
// Equipment bookings - from booking dates
$sqlEquipMonths = "SELECT DISTINCT DATE_FORMAT(from_date, '%Y-%m') as month FROM equipment_bookings WHERE from_date IS NOT NULL AND from_date != '0000-00-00' ORDER BY month ASC";
$resultEquipMonths = $conn->query($sqlEquipMonths);
if ($resultEquipMonths) while ($row = $resultEquipMonths->fetch_assoc()) $months[] = $row['month'];

// Equipment bookings - from creation dates
$sqlEquipCreatedMonths = "SELECT DISTINCT DATE_FORMAT(created_at, '%Y-%m') as month FROM equipment_bookings WHERE created_at IS NOT NULL ORDER BY month ASC";
$resultEquipCreatedMonths = $conn->query($sqlEquipCreatedMonths);
if ($resultEquipCreatedMonths) while ($row = $resultEquipCreatedMonths->fetch_assoc()) $months[] = $row['month'];

// Facility bookings - from booking dates
$sqlFacilityMonths = "SELECT DISTINCT DATE_FORMAT(from_date, '%Y-%m') as month FROM facility_bookings WHERE from_date IS NOT NULL AND from_date != '0000-00-00' ORDER BY month ASC";
$resultFacilityMonths = $conn->query($sqlFacilityMonths);
if ($resultFacilityMonths) while ($row = $resultFacilityMonths->fetch_assoc()) $months[] = $row['month'];

// Facility bookings - from creation dates
$sqlFacilityCreatedMonths = "SELECT DISTINCT DATE_FORMAT(created_at, '%Y-%m') as month FROM facility_bookings WHERE created_at IS NOT NULL ORDER BY month ASC";
$resultFacilityCreatedMonths = $conn->query($sqlFacilityCreatedMonths);
if ($resultFacilityCreatedMonths) while ($row = $resultFacilityCreatedMonths->fetch_assoc()) $months[] = $row['month'];

// Walk-in bookings - from booking dates
$sqlWalkinMonths = "SELECT DISTINCT DATE_FORMAT(from_date, '%Y-%m') as month FROM walkin_bookings WHERE from_date IS NOT NULL AND from_date != '0000-00-00' ORDER BY month ASC";
$resultWalkinMonths = $conn->query($sqlWalkinMonths);
if ($resultWalkinMonths) while ($row = $resultWalkinMonths->fetch_assoc()) $months[] = $row['month'];

// Walk-in bookings - from creation dates
$sqlWalkinCreatedMonths = "SELECT DISTINCT DATE_FORMAT(created_at, '%Y-%m') as month FROM walkin_bookings WHERE created_at IS NOT NULL ORDER BY month ASC";
$resultWalkinCreatedMonths = $conn->query($sqlWalkinCreatedMonths);
if ($resultWalkinCreatedMonths) while ($row = $resultWalkinCreatedMonths->fetch_assoc()) $months[] = $row['month'];

$months = array_unique($months);
sort($months);

$selected_month = $_POST['selected_month'] ?? '';
$totalEquipment = $totalFacility = $totalWalkin = $totalAll = 0;
$equipmentReport = $facilityReport = [];
$equipmentTop = $facilityTop = [];
$equipPercent = $facPercent = 0;
$equipmentStatusBreakdown = [];
$facilityStatusBreakdown = [];
$from_date = '';
$to_date = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selected_month !== '') {
    $from_date = $selected_month . '-01';
    $to_date = date('Y-m-t', strtotime($from_date));

    // --- Equipment Bookings: Include ALL statuses and handle date ranges properly ---
    // Include bookings that were CREATED in the selected month OR have booking dates in the selected month
    // This captures all historical bookings for the month
    $stmtEquipTotal = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM equipment_bookings 
        WHERE (
            -- Bookings created in the selected month
            DATE(created_at) BETWEEN ? AND ?
            OR
            -- Bookings with booking dates overlapping the selected month
            (
                (from_date IS NOT NULL AND from_date != '0000-00-00' AND (
                    (from_date BETWEEN ? AND ?)
                    OR (to_date IS NOT NULL AND to_date != '0000-00-00' AND to_date BETWEEN ? AND ?)
                    OR (from_date <= ? AND (to_date IS NULL OR to_date = '0000-00-00' OR to_date >= ?))
                ))
            )
        )
    ");
    $stmtEquipTotal->bind_param("ssssssss", $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $to_date, $from_date);
    $stmtEquipTotal->execute();
    $totalEquipment = $stmtEquipTotal->get_result()->fetch_assoc()['total'] ?? 0;
    $stmtEquipTotal->close();

    // Equipment status breakdown
    $stmtEquipStatus = $conn->prepare("
        SELECT COALESCE(NULLIF(status, ''), 'Unknown') AS status, COUNT(*) AS count
        FROM equipment_bookings 
        WHERE (
            -- Bookings created in the selected month
            DATE(created_at) BETWEEN ? AND ?
            OR
            -- Bookings with booking dates overlapping the selected month
            (
                (from_date IS NOT NULL AND from_date != '0000-00-00' AND (
                    (from_date BETWEEN ? AND ?)
                    OR (to_date IS NOT NULL AND to_date != '0000-00-00' AND to_date BETWEEN ? AND ?)
                    OR (from_date <= ? AND (to_date IS NULL OR to_date = '0000-00-00' OR to_date >= ?))
                ))
            )
        )
        GROUP BY COALESCE(NULLIF(status, ''), 'Unknown')
    ");
    $stmtEquipStatus->bind_param("ssssssss", $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $to_date, $from_date);
    $stmtEquipStatus->execute();
    $resultEquipStatus = $stmtEquipStatus->get_result();
    while ($row = $resultEquipStatus->fetch_assoc()) {
        $equipmentStatusBreakdown[$row['status']] = $row['count'];
    }
    $stmtEquipStatus->close();

    // --- Facility Bookings: Include ALL statuses and handle date ranges properly ---
    // Include bookings that were CREATED in the selected month OR have booking dates in the selected month
    $stmtFacTotal = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM facility_bookings 
        WHERE (
            -- Bookings created in the selected month
            DATE(created_at) BETWEEN ? AND ?
            OR
            -- Bookings with booking dates overlapping the selected month
            (
                (from_date IS NOT NULL AND from_date != '0000-00-00' AND (
                    (from_date BETWEEN ? AND ?)
                    OR (to_date IS NOT NULL AND to_date != '0000-00-00' AND to_date BETWEEN ? AND ?)
                    OR (from_date <= ? AND (to_date IS NULL OR to_date = '0000-00-00' OR to_date >= ?))
                ))
            )
        )
    ");
    $stmtFacTotal->bind_param("ssssssss", $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $to_date, $from_date);
    $stmtFacTotal->execute();
    $totalFacility = $stmtFacTotal->get_result()->fetch_assoc()['total'] ?? 0;
    $stmtFacTotal->close();

    // Facility status breakdown
    $stmtFacStatus = $conn->prepare("
        SELECT COALESCE(NULLIF(status, ''), 'Unknown') AS status, COUNT(*) AS count
        FROM facility_bookings 
        WHERE (
            -- Bookings created in the selected month
            DATE(created_at) BETWEEN ? AND ?
            OR
            -- Bookings with booking dates overlapping the selected month
            (
                (from_date IS NOT NULL AND from_date != '0000-00-00' AND (
                    (from_date BETWEEN ? AND ?)
                    OR (to_date IS NOT NULL AND to_date != '0000-00-00' AND to_date BETWEEN ? AND ?)
                    OR (from_date <= ? AND (to_date IS NULL OR to_date = '0000-00-00' OR to_date >= ?))
                ))
            )
        )
        GROUP BY COALESCE(NULLIF(status, ''), 'Unknown')
    ");
    $stmtFacStatus->bind_param("ssssssss", $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $to_date, $from_date);
    $stmtFacStatus->execute();
    $resultFacStatus = $stmtFacStatus->get_result();
    while ($row = $resultFacStatus->fetch_assoc()) {
        $facilityStatusBreakdown[$row['status']] = $row['count'];
    }
    $stmtFacStatus->close();

    // --- Walk-in Bookings ---
    // Include walk-ins created in the selected month OR with booking dates in the selected month
    $stmtWalkinEquip = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM walkin_bookings 
        WHERE booking_type = 'equipment'
        AND (
            -- Walk-ins created in the selected month
            DATE(created_at) BETWEEN ? AND ?
            OR
            -- Walk-ins with booking dates in the selected month
            (from_date IS NOT NULL AND from_date != '0000-00-00' AND (
                (from_date BETWEEN ? AND ?)
                OR (to_date IS NOT NULL AND to_date != '0000-00-00' AND to_date BETWEEN ? AND ?)
                OR (from_date <= ? AND (to_date IS NULL OR to_date = '0000-00-00' OR to_date >= ?))
            ))
        )
    ");
    $stmtWalkinEquip->bind_param("ssssssss", $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $to_date, $from_date);
    $stmtWalkinEquip->execute();
    $walkinEquipCount = $stmtWalkinEquip->get_result()->fetch_assoc()['total'] ?? 0;
    $stmtWalkinEquip->close();

    $stmtWalkinFac = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM walkin_bookings 
        WHERE booking_type = 'facility'
        AND (
            -- Walk-ins created in the selected month
            DATE(created_at) BETWEEN ? AND ?
            OR
            -- Walk-ins with booking dates in the selected month
            (from_date IS NOT NULL AND from_date != '0000-00-00' AND (
                (from_date BETWEEN ? AND ?)
                OR (to_date IS NOT NULL AND to_date != '0000-00-00' AND to_date BETWEEN ? AND ?)
                OR (from_date <= ? AND (to_date IS NULL OR to_date = '0000-00-00' OR to_date >= ?))
            ))
        )
    ");
    $stmtWalkinFac->bind_param("ssssssss", $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $to_date, $from_date);
    $stmtWalkinFac->execute();
    $walkinFacCount = $stmtWalkinFac->get_result()->fetch_assoc()['total'] ?? 0;
    $stmtWalkinFac->close();

    $totalWalkin = $walkinEquipCount + $walkinFacCount;
    $totalEquipment += $walkinEquipCount; // Add walk-in equipment to total
    $totalFacility += $walkinFacCount; // Add walk-in facilities to total

    $totalAll = $totalEquipment + $totalFacility;
    $equipPercent = $totalAll ? round(($totalEquipment / $totalAll) * 100, 1) : 0;
    $facPercent   = $totalAll ? round(($totalFacility / $totalAll) * 100, 1) : 0;

    // --- Equipment breakdown (ALL equipment, not just top 3) ---
    // Include bookings created in the month OR with booking dates in the month
    $sqlEquip = "
        SELECT e.name, e.equipment_type, COUNT(b.id) AS total_booked
        FROM equipment_bookings b
        JOIN equipment e ON b.equipment_id = e.id
        WHERE (
            -- Bookings created in the selected month
            DATE(b.created_at) BETWEEN ? AND ?
            OR
            -- Bookings with booking dates overlapping the selected month
            (
                b.from_date IS NOT NULL 
                AND b.from_date != '0000-00-00'
                AND (
                    (b.from_date BETWEEN ? AND ?)
                    OR (b.to_date IS NOT NULL AND b.to_date != '0000-00-00' AND b.to_date BETWEEN ? AND ?)
                    OR (b.from_date <= ? AND (b.to_date IS NULL OR b.to_date = '0000-00-00' OR b.to_date >= ?))
                )
            )
        )
        GROUP BY b.equipment_id, e.name, e.equipment_type
        ORDER BY total_booked DESC
    ";
    $stmt = $conn->prepare($sqlEquip);
    $stmt->bind_param('ssssssss', $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $to_date, $from_date);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $equipmentReport[] = $row;
    }
    $stmt->close();

    // Add walk-in equipment bookings
    $sqlWalkinEquip = "
        SELECT e.name, e.equipment_type, COUNT(wb.id) AS total_booked
        FROM walkin_bookings wb
        JOIN equipment e ON wb.item_id = e.id
        WHERE wb.booking_type = 'equipment'
        AND (
            -- Walk-ins created in the selected month
            DATE(wb.created_at) BETWEEN ? AND ?
            OR
            -- Walk-ins with booking dates in the selected month
            (wb.from_date IS NOT NULL AND wb.from_date != '0000-00-00' AND (
                (wb.from_date BETWEEN ? AND ?)
                OR (wb.to_date IS NOT NULL AND wb.to_date != '0000-00-00' AND wb.to_date BETWEEN ? AND ?)
                OR (wb.from_date <= ? AND (wb.to_date IS NULL OR wb.to_date = '0000-00-00' OR wb.to_date >= ?))
            ))
        )
        GROUP BY wb.item_id, e.name, e.equipment_type
    ";
    $stmtWalkinEquip = $conn->prepare($sqlWalkinEquip);
    $stmtWalkinEquip->bind_param('ssssssss', $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $to_date, $from_date);
    $stmtWalkinEquip->execute();
    $resultWalkinEquip = $stmtWalkinEquip->get_result();
    while ($row = $resultWalkinEquip->fetch_assoc()) {
        // Merge with existing equipment report
        $found = false;
        foreach ($equipmentReport as &$equip) {
            if ($equip['name'] === $row['name']) {
                $equip['total_booked'] += $row['total_booked'];
                $found = true;
                break;
            }
        }
        if (!$found) {
            $equipmentReport[] = $row;
        }
    }
    $stmtWalkinEquip->close();
    
    // Re-sort equipment report after merging walk-ins
    usort($equipmentReport, function($a, $b) {
        return $b['total_booked'] - $a['total_booked'];
    });
    $equipmentTop = array_slice($equipmentReport, 0, 10); // Show top 10 instead of 3

    // --- Facility breakdown (ALL facilities, not just top 3) ---
    // Include bookings created in the month OR with booking dates in the month
    $sqlFac = "
        SELECT f.name, f.floor, COUNT(b.id) AS total_booked
        FROM facility_bookings b
        JOIN facilities f ON b.facility_id = f.id
        WHERE (
            -- Bookings created in the selected month
            DATE(b.created_at) BETWEEN ? AND ?
            OR
            -- Bookings with booking dates overlapping the selected month
            (
                b.from_date IS NOT NULL 
                AND b.from_date != '0000-00-00'
                AND (
                    (b.from_date BETWEEN ? AND ?)
                    OR (b.to_date IS NOT NULL AND b.to_date != '0000-00-00' AND b.to_date BETWEEN ? AND ?)
                    OR (b.from_date <= ? AND (b.to_date IS NULL OR b.to_date = '0000-00-00' OR b.to_date >= ?))
                )
            )
        )
        GROUP BY b.facility_id, f.name, f.floor
        ORDER BY total_booked DESC
    ";
    $stmtF = $conn->prepare($sqlFac);
    $stmtF->bind_param('ssssssss', $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $to_date, $from_date);
    $stmtF->execute();
    $resultF = $stmtF->get_result();
    while ($row = $resultF->fetch_assoc()) {
        $facilityReport[] = $row;
    }
    $stmtF->close();

    // Add walk-in facility bookings
    $sqlWalkinFac = "
        SELECT f.name, f.floor, COUNT(wb.id) AS total_booked
        FROM walkin_bookings wb
        JOIN facilities f ON wb.item_id = f.id
        WHERE wb.booking_type = 'facility'
        AND (
            -- Walk-ins created in the selected month
            DATE(wb.created_at) BETWEEN ? AND ?
            OR
            -- Walk-ins with booking dates in the selected month
            (wb.from_date IS NOT NULL AND wb.from_date != '0000-00-00' AND (
                (wb.from_date BETWEEN ? AND ?)
                OR (wb.to_date IS NOT NULL AND wb.to_date != '0000-00-00' AND wb.to_date BETWEEN ? AND ?)
                OR (wb.from_date <= ? AND (wb.to_date IS NULL OR wb.to_date = '0000-00-00' OR wb.to_date >= ?))
            ))
        )
        GROUP BY wb.item_id, f.name, f.floor
    ";
    $stmtWalkinFac = $conn->prepare($sqlWalkinFac);
    $stmtWalkinFac->bind_param('ssssssss', $from_date, $to_date, $from_date, $to_date, $from_date, $to_date, $to_date, $from_date);
    $stmtWalkinFac->execute();
    $resultWalkinFac = $stmtWalkinFac->get_result();
    while ($row = $resultWalkinFac->fetch_assoc()) {
        // Merge with existing facility report
        $found = false;
        foreach ($facilityReport as &$fac) {
            if ($fac['name'] === $row['name']) {
                $fac['total_booked'] += $row['total_booked'];
                $found = true;
                break;
            }
        }
        if (!$found) {
            $facilityReport[] = $row;
        }
    }
    $stmtWalkinFac->close();
    
    // Re-sort facility report after merging walk-ins
    usort($facilityReport, function($a, $b) {
        return $b['total_booked'] - $a['total_booked'];
    });
    $facilityTop = array_slice($facilityReport, 0, 10); // Show top 10 instead of 3
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | Generate Report</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body, html { height: 100%; }
body { display: flex; overflow: hidden; }
main { flex: 1; overflow-y: auto; padding: 1.5rem; }

/* Print styles */
@media print {
    @page { 
        size: A4; 
        margin: 25mm 20mm 20mm 20mm;
    }
    
    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    html, body {
        height: auto !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
        background: white !important;
    }
    
    body { 
        display: block !important;
        overflow: visible !important;
    }
    
    main { 
        padding: 0 !important; 
        overflow: visible !important;
        height: auto !important;
        min-height: auto !important;
    }
    
    aside, form, button, select, .no-print, .page-title { 
        display: none !important; 
    }
    
    /* Report container */
    .bg-white.rounded-xl {
        background: white !important;
        box-shadow: none !important;
        border: none !important;
        page-break-inside: auto;
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
    }
    
    /* Main container */
    main.bg-gray-100 {
        background: white !important;
        min-height: auto !important;
        height: auto !important;
    }
    
    /* Sections */
    section {
        page-break-inside: avoid;
        page-break-after: auto;
        margin-bottom: 1.5rem;
    }
    
    /* Headers */
    h1, h2, h3 {
        page-break-after: avoid;
        page-break-inside: avoid;
    }
    
    /* Tables */
    table { 
        width: 100%; 
        border-collapse: collapse;
        page-break-inside: auto;
    }
    
    thead {
        display: table-header-group;
    }
    
    tfoot {
        display: table-footer-group;
    }
    
    tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }
    
    th, td { 
        border: 1px solid #111; 
        padding: 6px; 
        font-size: 12px;
    }
    
    /* Prevent breaking inside table cells */
    td {
        word-wrap: break-word;
    }
    
    /* Lists */
    ul, ol {
        page-break-inside: avoid;
    }
    
    /* Footer */
    footer {
        page-break-inside: avoid;
        margin-top: 2rem;
    }
    
    /* Ensure content flows across pages */
    .space-y-10 > * {
        page-break-inside: avoid;
        margin-bottom: 1rem;
    }
    
    /* Overflow containers */
    .overflow-x-auto {
        overflow: visible !important;
        width: 100% !important;
    }
    
    /* Ensure tables can break across pages */
    .overflow-x-auto table {
        page-break-inside: auto;
    }
    
    /* Prevent single row from breaking */
    .overflow-x-auto table tbody tr {
        page-break-inside: avoid;
    }
    
    /* Print header styling */
    .print-header {
        width: 100%;
        background: white;
        padding-bottom: 8px;
        border-bottom: 2px solid #333;
        margin-bottom: 15px;
        page-break-after: avoid;
    }
    
    .print-header img {
        max-width: 100%;
        height: auto;
        display: block;
        width: 100%;
    }
    
    /* Repeat header on each page using thead-like behavior */
    .report-page-break {
        page-break-before: always;
    }
    
    .report-page-break::before {
        content: "";
        display: block;
        margin-bottom: 15px;
    }
    
    /* Ensure header image is visible */
    .print-header {
        display: block !important;
    }
    
    /* Chart styles for print */
    .chart-container {
        page-break-inside: avoid;
        margin: 1.5rem 0;
        padding: 1rem;
        background: white;
    }
    
    canvas {
        max-width: 100% !important;
        height: auto !important;
        display: block !important;
    }
    
    /* Ensure charts are visible in print */
    .chart-wrapper {
        display: block !important;
        width: 100% !important;
        height: auto !important;
        margin: 0 auto;
    }
    
    /* Chart container styling */
    .chart-container h3 {
        margin-bottom: 1rem;
        font-size: 14px;
        font-weight: 600;
    }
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
    box-sizing: border-box;
    margin: 0;
}
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="bg-gray-100 min-h-screen p-6">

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

    <!-- Print Header - Logo Image -->
    <div class="print-header hidden print:block">
        <img src="../assets/header.png" alt="FEU Roosevelt Header" 
            style="width: 100%; max-width: 100%; height: auto; display: block;">
    </div>

    <!-- Report Information - First page only -->
    <div class="border-b-2 border-gray-800 pb-4 mb-6 print:block hidden">
        <div class="text-left text-gray-900 mt-4">
            <h2 class="text-xl font-semibold mb-4 uppercase tracking-wide">Facilities and Equipment Utilization Report</h2>
            
            <table class="text-sm border-collapse w-full max-w-2xl">
                <tr class="border-b border-gray-300">
                    <td class="py-1 pr-4 font-semibold text-gray-700">Report Period:</td>
                    <td class="py-1 text-gray-900"><?= date("F d, Y", strtotime($from_date)) ?> to <?= date("F d, Y", strtotime($to_date)) ?></td>
                </tr>
                <tr class="border-b border-gray-300">
                    <td class="py-1 pr-4 font-semibold text-gray-700">Report Generated:</td>
                    <td class="py-1 text-gray-900"><?= date("F d, Y") ?> at <?= date("g:i A") ?></td>
                </tr>
                <tr class="border-b border-gray-300">
                    <td class="py-1 pr-4 font-semibold text-gray-700">Report Type:</td>
                    <td class="py-1 text-gray-900">Monthly Utilization Analysis</td>
                </tr>
                <tr>
                    <td class="py-1 pr-4 font-semibold text-gray-700">Prepared By:</td>
                    <td class="py-1 text-gray-900"><?= htmlspecialchars($fullname) ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Executive Summary Section -->
    <section>
        <h2 class="text-xl font-bold mb-4 border-b-2 border-gray-800 pb-2 uppercase tracking-wide">1. EXECUTIVE SUMMARY</h2>
        
        <div class="mt-4 space-y-4 text-gray-800">
            <p class="text-gray-700 leading-relaxed text-sm">
                This report documents the utilization of facilities and equipment at FEU Roosevelt College Marikina 
                for the period covering <?= date("F d", strtotime($from_date)) ?> through <?= date("F d, Y", strtotime($to_date)) ?>. 
                The data presented herein is derived from the institution's booking management system and reflects 
                all recorded transactions during the specified timeframe.
            </p>
            
            <div class="bg-gray-50 border-2 border-gray-300 p-5 mt-5">
                <h3 class="font-bold text-gray-900 mb-4 text-sm uppercase">Summary Statistics</h3>
                <table class="w-full text-sm border-collapse">
                    <thead>
                        <tr class="bg-gray-200 border-b-2 border-gray-400">
                            <th class="text-left py-2 px-3 font-semibold text-gray-900">Category</th>
                            <th class="text-right py-2 px-3 font-semibold text-gray-900">Total Bookings</th>
                            <th class="text-right py-2 px-3 font-semibold text-gray-900">Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-gray-300">
                            <td class="py-2 px-3 text-gray-800">Equipment Bookings</td>
                            <td class="py-2 px-3 text-right font-semibold text-gray-900"><?= number_format($totalEquipment) ?></td>
                            <td class="py-2 px-3 text-right font-semibold text-gray-900"><?= number_format($equipPercent, 1) ?>%</td>
                        </tr>
                        <tr class="border-b border-gray-300">
                            <td class="py-2 px-3 text-gray-800">Facility Bookings</td>
                            <td class="py-2 px-3 text-right font-semibold text-gray-900"><?= number_format($totalFacility) ?></td>
                            <td class="py-2 px-3 text-right font-semibold text-gray-900"><?= number_format($facPercent, 1) ?>%</td>
                        </tr>
                        <?php if ($totalWalkin > 0): ?>
                        <tr class="border-b border-gray-300">
                            <td class="py-2 px-3 text-gray-800">Walk-in Bookings</td>
                            <td class="py-2 px-3 text-right font-semibold text-gray-900"><?= number_format($totalWalkin) ?></td>
                            <td class="py-2 px-3 text-right font-semibold text-gray-900"><?= $totalAll ? number_format(round(($totalWalkin / $totalAll) * 100, 1), 1) : 0 ?>%</td>
                        </tr>
                        <?php endif; ?>
                        <tr class="bg-gray-200 font-bold">
                            <td class="py-2 px-3 text-gray-900">TOTAL</td>
                            <td class="py-2 px-3 text-right text-gray-900"><?= number_format($totalAll) ?></td>
                            <td class="py-2 px-3 text-right text-gray-900">100.0%</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Booking Distribution Chart -->
        <?php if ($totalAll > 0): ?>
        <div class="mt-6 chart-container">
            <h3 class="font-semibold mb-3 text-gray-800 text-sm uppercase">Figure 1: Booking Distribution by Category</h3>
            <div class="chart-wrapper" style="max-width: 500px; margin: 0 auto;">
                <canvas id="bookingDistributionChart"></canvas>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Status Breakdown -->
        <?php if (!empty($equipmentStatusBreakdown) || !empty($facilityStatusBreakdown)): ?>
        <div class="mt-6">
            <h3 class="font-semibold mb-4 text-gray-800 text-sm uppercase">Status Distribution Analysis</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php if (!empty($equipmentStatusBreakdown)): ?>
                <div class="border-2 border-gray-300 p-5 bg-white">
                    <p class="font-semibold mb-4 text-gray-900 text-sm uppercase border-b border-gray-400 pb-2">Equipment Booking Status</p>
                    <table class="w-full text-xs border-collapse mb-4">
                        <thead>
                            <tr class="bg-gray-100 border-b border-gray-300">
                                <th class="text-left py-1.5 px-2 font-semibold text-gray-900">Status</th>
                                <th class="text-right py-1.5 px-2 font-semibold text-gray-900">Count</th>
                                <th class="text-right py-1.5 px-2 font-semibold text-gray-900">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($equipmentStatusBreakdown as $status => $count): ?>
                                <tr class="border-b border-gray-200">
                                    <td class="py-1.5 px-2 text-gray-800"><?= htmlspecialchars(ucfirst($status)) ?></td>
                                    <td class="py-1.5 px-2 text-right text-gray-900"><?= number_format($count) ?></td>
                                    <td class="py-1.5 px-2 text-right text-gray-900"><?= $totalEquipment ? number_format(round(($count / $totalEquipment) * 100, 1), 1) : 0 ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <!-- Equipment Status Chart -->
                    <div class="chart-container">
                        <p class="text-xs text-gray-600 mb-2 text-center">Figure 2A: Equipment Status Distribution</p>
                        <div class="chart-wrapper" style="max-width: 300px; margin: 0 auto;">
                            <canvas id="equipmentStatusChart"></canvas>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php if (!empty($facilityStatusBreakdown)): ?>
                <div class="border-2 border-gray-300 p-5 bg-white">
                    <p class="font-semibold mb-4 text-gray-900 text-sm uppercase border-b border-gray-400 pb-2">Facility Booking Status</p>
                    <table class="w-full text-xs border-collapse mb-4">
                        <thead>
                            <tr class="bg-gray-100 border-b border-gray-300">
                                <th class="text-left py-1.5 px-2 font-semibold text-gray-900">Status</th>
                                <th class="text-right py-1.5 px-2 font-semibold text-gray-900">Count</th>
                                <th class="text-right py-1.5 px-2 font-semibold text-gray-900">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($facilityStatusBreakdown as $status => $count): ?>
                                <tr class="border-b border-gray-200">
                                    <td class="py-1.5 px-2 text-gray-800"><?= htmlspecialchars(ucfirst($status)) ?></td>
                                    <td class="py-1.5 px-2 text-right text-gray-900"><?= number_format($count) ?></td>
                                    <td class="py-1.5 px-2 text-right text-gray-900"><?= $totalFacility ? number_format(round(($count / $totalFacility) * 100, 1), 1) : 0 ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <!-- Facility Status Chart -->
                    <div class="chart-container">
                        <p class="text-xs text-gray-600 mb-2 text-center">Figure 2B: Facility Status Distribution</p>
                        <div class="chart-wrapper" style="max-width: 300px; margin: 0 auto;">
                            <canvas id="facilityStatusChart"></canvas>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- Equipment Utilization -->
    <section>
        <h2 class="text-xl font-bold mb-4 border-b-2 border-gray-800 pb-2 uppercase tracking-wide">2. EQUIPMENT UTILIZATION ANALYSIS</h2>
        <p class="text-sm text-gray-700 mb-4 leading-relaxed">
            This section provides a detailed breakdown of equipment utilization, including all equipment items 
            that recorded bookings during the reporting period. The data is sorted by total booking count in descending order.
        </p>
        <h3 class="font-semibold mb-3 text-gray-900 text-base">2.1 Equipment Booking Summary</h3>
        <?php if (empty($equipmentReport)): ?>
            <p class="text-gray-600 italic">No equipment bookings found for this period.</p>
        <?php else: ?>
        <!-- Equipment Utilization Chart -->
        <div class="mb-6 chart-container">
            <p class="text-xs text-gray-600 mb-2 text-center">Figure 3: Top Equipment Utilization (Top 10 Items)</p>
            <div class="chart-wrapper" style="max-width: 100%; height: 400px;">
                <canvas id="equipmentUtilizationChart"></canvas>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full border-2 border-gray-800 text-xs">
                <thead>
                    <tr class="bg-gray-800 text-white">
                        <th class="border border-gray-600 px-3 py-2 text-left font-semibold">Rank</th>
                        <th class="border border-gray-600 px-3 py-2 text-left font-semibold">Equipment Name</th>
                        <th class="border border-gray-600 px-3 py-2 text-center font-semibold">Type</th>
                        <th class="border border-gray-600 px-3 py-2 text-center font-semibold">Total Bookings</th>
                        <th class="border border-gray-600 px-3 py-2 text-center font-semibold">Utilization Rate (%)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank = 1;
                    foreach($equipmentReport as $row): 
                        $percent = $totalEquipment ? round(($row['total_booked']/$totalEquipment)*100,1) : 0;
                    ?>
                    <tr class="border-b border-gray-300 <?= $rank % 2 == 0 ? 'bg-gray-50' : 'bg-white' ?>">
                        <td class="border border-gray-300 px-3 py-2 text-center font-medium text-gray-900"><?= $rank++ ?></td>
                        <td class="border border-gray-300 px-3 py-2 text-gray-800"><?= htmlspecialchars($row['name']) ?></td>
                        <td class="border border-gray-300 px-3 py-2 text-center text-gray-700"><?= htmlspecialchars($row['equipment_type'] ?? 'N/A') ?></td>
                        <td class="border border-gray-300 px-3 py-2 text-center font-semibold text-gray-900"><?= number_format($row['total_booked']) ?></td>
                        <td class="border border-gray-300 px-3 py-2 text-center font-semibold text-gray-900"><?= number_format($percent, 1) ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-gray-200 border-t-2 border-gray-800">
                    <tr>
                        <td class="border border-gray-300 px-3 py-2 font-bold text-gray-900" colspan="3">TOTAL</td>
                        <td class="border border-gray-300 px-3 py-2 text-center font-bold text-gray-900"><?= number_format($totalEquipment) ?></td>
                        <td class="border border-gray-300 px-3 py-2 text-center font-bold text-gray-900">100.0%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </section>

    <!-- Facility Utilization -->
    <section>
        <h2 class="text-xl font-bold mb-4 border-b-2 border-gray-800 pb-2 uppercase tracking-wide">3. FACILITY UTILIZATION ANALYSIS</h2>
        <p class="text-sm text-gray-700 mb-4 leading-relaxed">
            This section provides a detailed breakdown of facility utilization, including all facilities 
            that recorded bookings during the reporting period. The data is sorted by total booking count in descending order.
        </p>
        <h3 class="font-semibold mb-3 text-gray-900 text-base">3.1 Facility Booking Summary</h3>
        <?php if (empty($facilityReport)): ?>
            <div class="bg-yellow-50 border-2 border-yellow-200 p-4 rounded">
                <p class="text-gray-700 text-sm"><strong>Note:</strong> No facility bookings were recorded for this reporting period.</p>
            </div>
        <?php else: ?>
        <!-- Facility Utilization Chart -->
        <div class="mb-6 chart-container">
            <p class="text-xs text-gray-600 mb-2 text-center">Figure 4: Top Facility Utilization (Top 10 Facilities)</p>
            <div class="chart-wrapper" style="max-width: 100%; height: 400px;">
                <canvas id="facilityUtilizationChart"></canvas>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full border-2 border-gray-800 text-xs">
                <thead>
                    <tr class="bg-gray-800 text-white">
                        <th class="border border-gray-600 px-3 py-2 text-left font-semibold">Rank</th>
                        <th class="border border-gray-600 px-3 py-2 text-left font-semibold">Facility Name</th>
                        <th class="border border-gray-600 px-3 py-2 text-center font-semibold">Floor</th>
                        <th class="border border-gray-600 px-3 py-2 text-center font-semibold">Total Bookings</th>
                        <th class="border border-gray-600 px-3 py-2 text-center font-semibold">Utilization Rate (%)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rank = 1;
                    foreach($facilityReport as $row): 
                        $percent = $totalFacility ? round(($row['total_booked']/$totalFacility)*100,1) : 0;
                    ?>
                    <tr class="border-b border-gray-300 <?= $rank % 2 == 0 ? 'bg-gray-50' : 'bg-white' ?>">
                        <td class="border border-gray-300 px-3 py-2 text-center font-medium text-gray-900"><?= $rank++ ?></td>
                        <td class="border border-gray-300 px-3 py-2 text-gray-800"><?= htmlspecialchars($row['name']) ?></td>
                        <td class="border border-gray-300 px-3 py-2 text-center text-gray-700"><?= htmlspecialchars($row['floor'] ?? 'N/A') ?></td>
                        <td class="border border-gray-300 px-3 py-2 text-center font-semibold text-gray-900"><?= number_format($row['total_booked']) ?></td>
                        <td class="border border-gray-300 px-3 py-2 text-center font-semibold text-gray-900"><?= number_format($percent, 1) ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-gray-200 border-t-2 border-gray-800">
                    <tr>
                        <td class="border border-gray-300 px-3 py-2 font-bold text-gray-900" colspan="3">TOTAL</td>
                        <td class="border border-gray-300 px-3 py-2 text-center font-bold text-gray-900"><?= number_format($totalFacility) ?></td>
                        <td class="border border-gray-300 px-3 py-2 text-center font-bold text-gray-900">100.0%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </section>

    <!-- Recommendations -->
    <section>
        <h2 class="text-xl font-bold mb-4 border-b-2 border-gray-800 pb-2 uppercase tracking-wide">4. OBSERVATIONS AND RECOMMENDATIONS</h2>
        
        <div class="mt-4 space-y-4">
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4">
                <h3 class="font-semibold text-gray-900 mb-2 text-sm uppercase">Key Observations</h3>
                <ul class="list-disc ml-6 text-gray-700 text-sm space-y-1">
                    <?php if ($totalAll > 0): ?>
                    <li>Total booking activity during the reporting period: <?= number_format($totalAll) ?> transactions</li>
                    <?php if ($equipPercent > $facPercent): ?>
                    <li>Equipment bookings represent <?= number_format($equipPercent, 1) ?>% of total bookings, indicating higher demand for equipment resources</li>
                    <?php elseif ($facPercent > $equipPercent): ?>
                    <li>Facility bookings represent <?= number_format($facPercent, 1) ?>% of total bookings, indicating higher demand for facility spaces</li>
                    <?php else: ?>
                    <li>Equipment and facility bookings are evenly distributed at <?= number_format($equipPercent, 1) ?>% each</li>
                    <?php endif; ?>
                    <?php if ($totalWalkin > 0): ?>
                    <li>Walk-in bookings account for <?= $totalAll ? number_format(round(($totalWalkin / $totalAll) * 100, 1), 1) : 0 ?>% of total bookings, demonstrating on-demand usage patterns</li>
                    <?php endif; ?>
                    <?php else: ?>
                    <li>No booking activity was recorded during this reporting period</li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="bg-gray-50 border-l-4 border-gray-600 p-4">
                <h3 class="font-semibold text-gray-900 mb-2 text-sm uppercase">Recommendations</h3>
                <ul class="list-disc ml-6 text-gray-700 text-sm space-y-2">
                    <li>Review high-utilization items identified in this report to ensure adequate inventory levels are maintained</li>
                    <li>Consider capacity planning for facilities showing consistent high booking rates</li>
                    <li>Monitor booking trends over multiple reporting periods to identify seasonal patterns</li>
                    <li>Evaluate the effectiveness of current booking policies and procedures based on status distribution data</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="pt-8 mt-8 border-t-2 border-gray-800">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 text-sm">
            <div>
                <p class="font-semibold text-gray-900 mb-2">Report Prepared By:</p>
                <div class="border-b-2 border-gray-400 pb-1 mb-6" style="min-height: 40px;">
                    <p class="text-gray-800"><?= htmlspecialchars($fullname) ?></p>
                </div>
                <p class="text-gray-600 text-xs">Signature</p>
            </div>
            <div>
                <p class="font-semibold text-gray-900 mb-2">Date:</p>
                <div class="border-b-2 border-gray-400 pb-1 mb-6" style="min-height: 40px;">
                    <p class="text-gray-800"><?= date("F d, Y") ?></p>
                </div>
            </div>
        </div>
        <div class="mt-6 pt-4 border-t border-gray-300 text-xs text-gray-600 text-center">
            <p>This report was generated automatically by the Facilities and Equipment Management System (EFMS)</p>
            <p class="mt-1">Report ID: <?= strtoupper(substr(md5($from_date . $to_date . date('Y-m-d')), 0, 8)) ?> | Generated: <?= date("Y-m-d H:i:s") ?></p>
        </div>
    </footer>
</div>
<?php endif; ?>

<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selected_month !== ''): ?>
<script>
// Wait for page to load before creating charts
document.addEventListener('DOMContentLoaded', function() {
    // Configure Chart.js defaults for print
    Chart.defaults.font.family = 'Arial, sans-serif';
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#374151';
    Chart.defaults.plugins.legend.display = true;
    Chart.defaults.plugins.legend.position = 'bottom';
    Chart.defaults.responsive = true;
    Chart.defaults.maintainAspectRatio = true;
    
    // Booking Distribution Chart (Pie Chart)
    <?php if ($totalAll > 0): ?>
    const bookingDistributionCtx = document.getElementById('bookingDistributionChart');
    if (bookingDistributionCtx) {
        new Chart(bookingDistributionCtx, {
            type: 'pie',
            data: {
                labels: ['Equipment Bookings', 'Facility Bookings'],
                datasets: [{
                    data: [<?= $totalEquipment ?>, <?= $totalFacility ?>],
                    backgroundColor: ['#10B981', '#3B82F6'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            font: { size: 12 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                let value = context.parsed || 0;
                                let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                let percentage = ((value / total) * 100).toFixed(1);
                                return label + ': ' + value + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    }
    <?php endif; ?>
    
    // Equipment Status Breakdown Chart
    <?php if (!empty($equipmentStatusBreakdown)): ?>
    const equipmentStatusCtx = document.getElementById('equipmentStatusChart');
    if (equipmentStatusCtx) {
        const equipStatusLabels = <?= json_encode(array_keys($equipmentStatusBreakdown)) ?>;
        const equipStatusData = <?= json_encode(array_values($equipmentStatusBreakdown)) ?>;
        const equipStatusColors = ['#F59E0B', '#10B981', '#EF4444', '#3B82F6', '#059669', '#9CA3AF', '#06B6D4', '#8B5CF6'];
        
        new Chart(equipmentStatusCtx, {
            type: 'doughnut',
            data: {
                labels: equipStatusLabels,
                datasets: [{
                    data: equipStatusData,
                    backgroundColor: equipStatusColors.slice(0, equipStatusLabels.length),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 10,
                            font: { size: 10 },
                            boxWidth: 12
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                let value = context.parsed || 0;
                                let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                let percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return label + ': ' + value + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    }
    <?php endif; ?>
    
    // Facility Status Breakdown Chart
    <?php if (!empty($facilityStatusBreakdown)): ?>
    const facilityStatusCtx = document.getElementById('facilityStatusChart');
    if (facilityStatusCtx) {
        const facStatusLabels = <?= json_encode(array_keys($facilityStatusBreakdown)) ?>;
        const facStatusData = <?= json_encode(array_values($facilityStatusBreakdown)) ?>;
        const facStatusColors = ['#F59E0B', '#10B981', '#EF4444', '#3B82F6', '#059669', '#9CA3AF', '#06B6D4', '#8B5CF6'];
        
        new Chart(facilityStatusCtx, {
            type: 'doughnut',
            data: {
                labels: facStatusLabels,
                datasets: [{
                    data: facStatusData,
                    backgroundColor: facStatusColors.slice(0, facStatusLabels.length),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 10,
                            font: { size: 10 },
                            boxWidth: 12
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                let value = context.parsed || 0;
                                let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                let percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return label + ': ' + value + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    }
    <?php endif; ?>
    
    // Equipment Utilization Bar Chart
    <?php if (!empty($equipmentTop)): ?>
    const equipmentUtilCtx = document.getElementById('equipmentUtilizationChart');
    if (equipmentUtilCtx) {
        <?php 
        $equipLabels = array_column($equipmentTop, 'name');
        $equipData = array_column($equipmentTop, 'total_booked');
        ?>
        const equipLabels = <?= json_encode($equipLabels) ?>;
        const equipData = <?= json_encode($equipData) ?>;
        
        new Chart(equipmentUtilCtx, {
            type: 'bar',
            data: {
                labels: equipLabels,
                datasets: [{
                    label: 'Number of Bookings',
                    data: equipData,
                    backgroundColor: '#10B981',
                    borderColor: '#059669',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Bookings: ' + context.parsed.x;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        },
                        title: {
                            display: true,
                            text: 'Number of Bookings',
                            font: { size: 12 }
                        }
                    },
                    y: {
                        ticks: {
                            font: { size: 10 }
                        },
                        title: {
                            display: true,
                            text: 'Equipment',
                            font: { size: 12 }
                        }
                    }
                }
            }
        });
    }
    <?php endif; ?>
    
    // Facility Utilization Bar Chart
    <?php if (!empty($facilityTop)): ?>
    const facilityUtilCtx = document.getElementById('facilityUtilizationChart');
    if (facilityUtilCtx) {
        <?php 
        $facLabels = array_column($facilityTop, 'name');
        $facData = array_column($facilityTop, 'total_booked');
        ?>
        const facLabels = <?= json_encode($facLabels) ?>;
        const facData = <?= json_encode($facData) ?>;
        
        new Chart(facilityUtilCtx, {
            type: 'bar',
            data: {
                labels: facLabels,
                datasets: [{
                    label: 'Number of Bookings',
                    data: facData,
                    backgroundColor: '#3B82F6',
                    borderColor: '#2563EB',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Bookings: ' + context.parsed.x;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        },
                        title: {
                            display: true,
                            text: 'Number of Bookings',
                            font: { size: 12 }
                        }
                    },
                    y: {
                        ticks: {
                            font: { size: 10 }
                        },
                        title: {
                            display: true,
                            text: 'Facility',
                            font: { size: 12 }
                        }
                    }
                }
            }
        });
    }
    <?php endif; ?>
    
    // Ensure charts are ready before print
    window.addEventListener('beforeprint', function() {
        // Force chart resize for print
        Chart.helpers.each(Chart.instances, function(instance) {
            instance.resize();
        });
    });
    
    // Also handle after print to restore
    window.addEventListener('afterprint', function() {
        Chart.helpers.each(Chart.instances, function(instance) {
            instance.resize();
        });
    });
});
</script>
<?php endif; ?>

</main>
</div>
</body>
</html>
