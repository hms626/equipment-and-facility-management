<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize all variables with default values
$basicEquipmentTotal = 0;
$advancedEquipmentTotal = 0;
$advancedFacilityTotal = 0;
$basicFacilityTotal = 0;
$basicLabels = [];
$basicData = [];
$advancedLabels = [];
$advancedData = [];
$floorLabels = [];
$floorData = [];
$basicTop = [];
$advancedTop = [];
$floorTop = [];
$topEquipment = [];
$walkinEquipTotal = 0;
$walkinFacTotal = 0;

// Initialize calculated variables to prevent undefined warnings
$totalBookings = 0;
$totalEquipmentBookings = 0;
$totalFacilityBookings = 0;
$equipmentRate = 0;
$facilityRate = 0;
$statusSummary = [
    'equipment' => [
        'pending' => 0, 'approved' => 0, 'rejected' => 0, 
        'ongoing' => 0, 'completed' => 0, 'walkin' => 0
    ],
    'facility' => [
        'pending' => 0, 'approved' => 0, 'rejected' => 0, 
        'ongoing' => 0, 'completed' => 0, 'walkin' => 0
    ]
];

try {
    // === UNIFIED BOOKING DATA INTEGRATION ===
    
    // 1. Equipment Bookings with Status Breakdown (count all bookings regardless of status)
    $equipmentStatusSql = "SELECT 
        e.name,
        e.equipment_type,
        COALESCE(eb.status, '') AS status,
        COUNT(eb.id) AS booking_count
        FROM equipment_bookings eb
        JOIN equipment e ON eb.equipment_id = e.id
        GROUP BY e.id, e.name, e.equipment_type, eb.status
        ORDER BY booking_count DESC";
    
    $equipmentStatusData = [];
    // Aggregate booking counts per equipment across statuses so per-item top lists reflect total bookings
    $equipmentTotals = [];
    $equipmentStatusResult = $conn->query($equipmentStatusSql);
    if ($equipmentStatusResult) {
        while ($row = $equipmentStatusResult->fetch_assoc()) {
            $equipmentStatusData[] = $row;
            $key = $row['name'];
            if (!isset($equipmentTotals[$key])) {
                $equipmentTotals[$key] = [
                    'name' => $row['name'],
                    'equipment_type' => $row['equipment_type'],
                    'total_booked' => 0
                ];
            }
            $equipmentTotals[$key]['total_booked'] += (int)$row['booking_count'];
        }

        // Compute totals and top lists from the aggregated equipment totals
        foreach ($equipmentTotals as $item) {
            if ($item['equipment_type'] == 'Basic') {
                $basicEquipmentTotal += $item['total_booked'];
                $basicTop[] = ['name' => $item['name'], 'total_booked' => $item['total_booked']];
            } else {
                $advancedEquipmentTotal += $item['total_booked'];
                $advancedTop[] = ['name' => $item['name'], 'total_booked' => $item['total_booked']];
            }
        }

        usort($basicTop, function($a, $b) { return $b['total_booked'] - $a['total_booked']; });
        usort($advancedTop, function($a, $b) { return $b['total_booked'] - $a['total_booked']; });
        $basicTop = array_slice($basicTop, 0, 5);
        $advancedTop = array_slice($advancedTop, 0, 5);
    }

    // 2. Facility Bookings with Status Breakdown (count all bookings regardless of status)
    $facilityStatusSql = "SELECT 
        f.name,
        f.floor,
        COALESCE(fb.status, '') AS status,
        COUNT(fb.id) AS booking_count
        FROM facility_bookings fb
        JOIN facilities f ON fb.facility_id = f.id
        GROUP BY f.id, f.name, f.floor, fb.status
        ORDER BY booking_count DESC";
    
    $facilityStatusData = [];
    // Aggregate booking counts per floor across statuses
    $facilityTotalsByFloor = [];
    $facilityTotalBookingsAcc = 0; // avoid double counting in totals
    $facilityStatusResult = $conn->query($facilityStatusSql);
    if ($facilityStatusResult) {
        while ($row = $facilityStatusResult->fetch_assoc()) {
            $facilityStatusData[] = $row;
            $facilityTotalBookingsAcc += (int)$row['booking_count'];
            $floor = $row['floor'];
            if (!isset($facilityTotalsByFloor[$floor])) {
                $facilityTotalsByFloor[$floor] = ['floor' => $floor, 'total_booked' => 0];
            }
            $facilityTotalsByFloor[$floor]['total_booked'] += (int)$row['booking_count'];
        }

        // Build floor labels/data and top floors from aggregated totals
        foreach ($facilityTotalsByFloor as $f) {
            $floorKey = 'Floor ' . $f['floor'];
            $floorLabels[] = $floorKey;
            $floorData[] = $f['total_booked'];
            $floorTop[] = ['floor' => $f['floor'], 'total_booked' => $f['total_booked']];
        }

        usort($floorTop, function($a, $b) { return $b['total_booked'] - $a['total_booked']; });
        $floorTop = array_slice($floorTop, 0, 5);
    }

    // 3. Walk-in Bookings Integration
    // Get walk-in equipment bookings
    $walkinEquipSql = "SELECT 
        e.name,
        e.equipment_type,
        COUNT(wb.id) as walkin_count
        FROM walkin_bookings wb
        JOIN equipment e ON wb.item_id = e.id
        WHERE wb.booking_type = 'equipment'
        AND wb.status IN ('Walk-in', 'Borrowed')
        GROUP BY e.id, e.name, e.equipment_type
        ORDER BY walkin_count DESC";
    
    $walkinEquipResult = $conn->query($walkinEquipSql);
    if ($walkinEquipResult) {
        while ($row = $walkinEquipResult->fetch_assoc()) {
            $walkinEquipTotal += $row['walkin_count'];
            // Add to top equipment list (merging with online bookings)
            if ($row['equipment_type'] == 'Basic') {
                // Check if equipment already exists in basicTop, if so update count, otherwise add
                $found = false;
                foreach ($basicTop as &$item) {
                    if ($item['name'] === $row['name']) {
                        $item['total_booked'] += $row['walkin_count'];
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $basicTop[] = ['name' => $row['name'], 'total_booked' => $row['walkin_count']];
                }
            } else {
                // Check if equipment already exists in advancedTop, if so update count, otherwise add
                $found = false;
                foreach ($advancedTop as &$item) {
                    if ($item['name'] === $row['name']) {
                        $item['total_booked'] += $row['walkin_count'];
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $advancedTop[] = ['name' => $row['name'], 'total_booked' => $row['walkin_count']];
                }
            }
        }
        // Re-sort and re-slice after merging walk-ins to ensure top 5 are correct
        usort($basicTop, function($a, $b) { return $b['total_booked'] - $a['total_booked']; });
        usort($advancedTop, function($a, $b) { return $b['total_booked'] - $a['total_booked']; });
        $basicTop = array_slice($basicTop, 0, 5);
        $advancedTop = array_slice($advancedTop, 0, 5);
    }
    
    // Get walk-in facility bookings
    $walkinFacSql = "SELECT 
        f.floor,
        COUNT(wb.id) as walkin_count
        FROM walkin_bookings wb
        JOIN facilities f ON wb.item_id = f.id
        WHERE wb.booking_type = 'facility'
        AND wb.status IN ('Walk-in', 'Borrowed')
        GROUP BY f.id, f.floor
        ORDER BY walkin_count DESC";
    
    $walkinFacResult = $conn->query($walkinFacSql);
    if ($walkinFacResult) {
        while ($row = $walkinFacResult->fetch_assoc()) {
            $walkinFacTotal += $row['walkin_count'];
            $floorKey = "Floor " . $row['floor'];
            if (!in_array($floorKey, $floorLabels)) {
                $floorLabels[] = $floorKey;
                $floorData[] = $row['walkin_count'];
                // Check if floor already exists in floorTop, if so update count, otherwise add
                $found = false;
                foreach ($floorTop as &$item) {
                    if ($item['floor'] == $row['floor']) {
                        $item['total_booked'] += $row['walkin_count'];
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $floorTop[] = ['floor' => $row['floor'], 'total_booked' => $row['walkin_count']];
                }
            } else {
                // Update existing floor data
                $index = array_search($floorKey, $floorLabels);
                if ($index !== false) {
                    $floorData[$index] += $row['walkin_count'];
                }
                // Also update floorTop if exists
                foreach ($floorTop as &$item) {
                    if ($item['floor'] == $row['floor']) {
                        $item['total_booked'] += $row['walkin_count'];
                        break;
                    }
                }
            }
        }
        // Re-sort and re-slice after merging walk-ins to ensure top 5 are correct
        usort($floorTop, function($a, $b) { return $b['total_booked'] - $a['total_booked']; });
        $floorTop = array_slice($floorTop, 0, 5);
    }
    
    // 4. Status Summary for Charts (include all statuses)
    $statusSummary = [
        'equipment' => [
            'pending' => 0, 'approved' => 0, 'rejected' => 0, 'ongoing' => 0, 'completed' => 0, 
            'cancelled' => 0, 'returned' => 0, 'deleted' => 0, 'walkin' => $walkinEquipTotal,
            'other' => 0  // For any other statuses not explicitly listed
        ],
        'facility' => [
            'pending' => 0, 'approved' => 0, 'rejected' => 0, 'ongoing' => 0, 'completed' => 0,
            'cancelled' => 0, 'returned' => 0, 'deleted' => 0, 'walkin' => $walkinFacTotal,
            'other' => 0  // For any other statuses not explicitly listed
        ]
    ];
    
    // Aggregate status counts (include all statuses)
    foreach ($equipmentStatusData as $item) {
        $status = strtolower(trim($item['status']));
        if (empty($status)) {
            $status = 'pending'; // Treat empty/null as pending
        }
        if (isset($statusSummary['equipment'][$status])) {
            $statusSummary['equipment'][$status] += $item['booking_count'];
        } else {
            // Add any other statuses to 'other' category
            $statusSummary['equipment']['other'] += $item['booking_count'];
        }
    }
    
    foreach ($facilityStatusData as $item) {
        $status = strtolower(trim($item['status']));
        if (empty($status)) {
            $status = 'pending'; // Treat empty/null as pending
        }
        if (isset($statusSummary['facility'][$status])) {
            $statusSummary['facility'][$status] += $item['booking_count'];
        } else {
            // Add any other statuses to 'other' category
            $statusSummary['facility']['other'] += $item['booking_count'];
        }
    }

    // --- Booking Distribution Percentage ---
    $totalEquipmentBookings = $basicEquipmentTotal + $advancedEquipmentTotal + $walkinEquipTotal;
    // Use the accumulated facility bookings (no type split) + walk-ins
    $totalFacilityBookings = $facilityTotalBookingsAcc + $walkinFacTotal;
    $totalBookings = $totalEquipmentBookings + $totalFacilityBookings;
    $equipmentRate = $totalBookings ? round($totalEquipmentBookings/$totalBookings*100,1) : 0;
    $facilityRate = $totalBookings ? round($totalFacilityBookings/$totalBookings*100,1) : 0;

    // Debug: Log the totals
    error_log("Debug Reports - Basic Equipment: $basicEquipmentTotal, Advanced Equipment: $advancedEquipmentTotal, Facility Total: $totalFacilityBookings, Total: $totalBookings");

} catch (Exception $e) {
    error_log("Reports Error: " . $e->getMessage());
}
?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EFMS | Analytics Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
    /* Prevent chart overlap on zoom by reserving space */
    .analytics-card {
        position: relative;
        overflow: visible;
        margin-bottom: 2rem;
    }
    .analytics-card canvas{
        max-width:100% !important;
        height:auto !important;
        image-rendering: -webkit-optimize-contrast;
        image-rendering: crisp-edges;
        image-rendering: pixelated;
        position: relative;
        z-index: 1;
    }
    .analytics-card .relative{
        min-height:240px;
        position: relative;
        overflow: visible;
    }
    /* Ensure all donut charts are the same size and aligned */
    .analytics-card .relative[class*="h-56"],
    .analytics-card .relative.h-56 {
        height: 14rem !important;
        width: 14rem !important;
        min-height: 14rem !important;
        min-width: 14rem !important;
        max-height: 14rem !important;
        max-width: 14rem !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    @media (min-width:1024px){
        .analytics-card .relative{min-height:260px;}
    }
    /* Fix overlapping content */
    .grid.grid-cols-1.lg\\:grid-cols-3 {
        gap: 1.5rem;
        align-items: start;
    }
    .analytics-card h2,
    .analytics-card p {
        position: relative;
        z-index: 2;
    }
    
    /* Ensure all donut charts align at the top */
    .analytics-card {
        display: flex;
        flex-direction: column;
    }
    
    /* Fix chart text rendering */
    canvas {
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        text-rendering: optimizeLegibility;
    }
    
    /* Zero-state styling */
    .zero-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 2rem;
        text-align: center;
        color: #6B7280;
    }

    .zero-state-icon {
        width: 48px;
        height: 48px;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .zero-state-text {
        font-size: 0.875rem;
        font-weight: 500;
        margin-bottom: 0.5rem;
    }

    .zero-state-subtext {
        font-size: 0.75rem;
        opacity: 0.7;
    }

    /* Enhanced hover states */
    .analytics-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
        transition: all 0.3s ease;
    }

    /* Better metric card styling */
    .stat-card::after {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100px;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        transform: translate(30px, -30px);
    }

    /* Enhanced typography hierarchy */
    .analytics-card h2 {
        font-weight: 700;
        letter-spacing: -0.025em;
        line-height: 1.2;
    }

    .analytics-card p {
        line-height: 1.5;
    }

    /* Improved metric display */
    .stat-card h3 {
        font-weight: 600;
        letter-spacing: -0.025em;
    }

    .stat-card p:first-of-type {
        font-weight: 700;
        letter-spacing: -0.05em;
        line-height: 1;
    }

    /* Better button and badge styling */
    .rounded-full {
        transition: all 0.2s ease;
    }

    .rounded-full:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    /* Animation enhancements */
    @keyframes fade-in {
        from { opacity: 0; transform: scale(0.9); }
        to { opacity: 1; transform: scale(1); }
    }

    @keyframes pulse-subtle {
        0%, 100% { opacity: 0.6; }
        50% { opacity: 0.8; }
    }

    .animate-fade-in {
        animation: fade-in 0.5s ease-out;
    }

    .animate-pulse-subtle {
        animation: pulse-subtle 2s ease-in-out infinite;
    }

    /* Responsive improvements */
    @media (min-width: 1280px) {
        .analytics-card .relative { min-height: 300px; }
    }

    @media (max-width: 768px) {
        .zero-state {
            padding: 1rem;
        }
        .zero-state-icon {
            width: 32px;
            height: 32px;
        }
        
        /* Compact status guide on mobile */
        .flex.items-center.gap-3 {
            flex-wrap: wrap;
            gap: 2px;
        }
        
        .flex.items-center.gap-1 span {
            display: none;
        }
    }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
    body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #16a34a 0%, #eab308 100%); }
    .chart-center-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-weight: bold;
        font-size: 1.5rem;
        color: #1f2937;
    }
    
    /* Ensure center text is visible */
    .analytics-card .relative .absolute {
        z-index: 10 !important;
    }
    
    .analytics-card .relative .absolute div {
        text-shadow: 0 1px 2px rgba(255, 255, 255, 0.8);
    }
    .analytics-card { 
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 1rem;
        padding: 1.75rem;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: all 0.3s ease;
    }
    .analytics-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }
    .stat-card {
        background: linear-gradient(135deg, #16a34a 0%, #eab308 100%);
        color: white;
        border-radius: 1rem;
        padding: 1.5rem;
        position: relative;
        overflow: hidden;
    }
    .stat-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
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

        <main class="min-h-screen p-6 w-full" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">

    <!-- Header Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-green-700">Analytics Dashboard</h1>
                <p class="text-gray-600 text-sm mt-1">Monitor your facility and equipment booking performance</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="generate_report.php" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16h8m-8-4h8m3 6V8.414A2 2 0 0 0 19.414 7L15 2.586A2 2 0 0 0 13.586 2H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2ZM13 3v4a1 1 0 0 0 1 1h4"/>
                    </svg>
                    Generate Report
                </a>
                <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Refresh
                </button>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="stat-card">
            <h3 class="text-lg font-semibold mb-2">Total Bookings</h3>
            <p class="text-4xl font-bold"><?= $totalBookings ?></p>
            <p class="text-sm opacity-90 mt-1">All time bookings</p>
        </div>
        <div class="stat-card">
            <h3 class="text-lg font-semibold mb-2">Equipment Rate</h3>
            <p class="text-4xl font-bold"><?= $equipmentRate ?>%</p>
            <p class="text-sm opacity-90 mt-1">Of total bookings</p>
        </div>
        <div class="stat-card">
            <h3 class="text-lg font-semibold mb-2">Facility Rate</h3>
            <p class="text-4xl font-bold"><?= $facilityRate ?>%</p>
            <p class="text-sm opacity-90 mt-1">Of total bookings</p>
        </div>
    </div>

    <!-- Compact Status Legend -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-semibold text-gray-800">Status Guide:</h3>
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-1 group relative">
                        <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                        <span class="text-xs text-gray-600">Pending</span>
                        <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-800 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                            Awaiting approval
                        </div>
                    </div>
                    <div class="flex items-center gap-1 group relative">
                        <div class="w-3 h-3 rounded-full bg-green-500"></div>
                        <span class="text-xs text-gray-600">Approved</span>
                        <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-800 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                            Confirmed booking
                        </div>
                    </div>
                    <div class="flex items-center gap-1 group relative">
                        <div class="w-3 h-3 rounded-full bg-red-500"></div>
                        <span class="text-xs text-gray-600">Rejected</span>
                        <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-800 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                            Booking declined
                        </div>
                    </div>
                    <div class="flex items-center gap-1 group relative">
                        <div class="w-3 h-3 rounded-full bg-blue-500"></div>
                        <span class="text-xs text-gray-600">Ongoing</span>
                        <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-800 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                            Currently active
                        </div>
                    </div>
                    <div class="flex items-center gap-1 group relative">
                        <div class="w-3 h-3 rounded-full bg-green-700"></div>
                        <span class="text-xs text-gray-600">Completed</span>
                        <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-800 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                            Finished booking
                        </div>
                    </div>
                    <div class="flex items-center gap-1 group relative">
                        <div class="w-3 h-3 rounded-full bg-purple-500"></div>
                        <span class="text-xs text-gray-600">Walk-in</span>
                        <div class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-2 py-1 bg-gray-800 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                            Direct booking
                        </div>
                    </div>
                </div>
            </div>
            <span class="text-xs text-gray-400">Hover for details</span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- Booking Distribution Donut -->
        <div class="analytics-card relative">
            <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
                <div>
                    <h2 class="font-bold text-xl text-gray-800">Booking Distribution</h2>
                    <p class="text-sm text-gray-500">Share of total bookings across equipment and facilities.</p>
                </div>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/80 text-xs font-semibold text-emerald-600 shadow">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    Updated <?= date('M d, Y') ?>
                </span>
            </div>

            <div class="mt-8 flex flex-col items-center space-y-6">
                <div class="relative h-56 w-56 flex-shrink-0 mx-auto">
                    <canvas id="bookingDistributionDonut"></canvas>
                </div>
                <div class="w-full space-y-3">
                    <div class="rounded-2xl border border-emerald-100 bg-gradient-to-r from-emerald-50 to-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-600">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6v12a2 2 0 0 0 2 2h3.5l1.5 1.5L12.5 20H18a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2Z" />
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-xs uppercase tracking-wide text-emerald-500">Equipment</p>
                                    <p class="text-lg font-semibold text-gray-800"><?= $totalEquipmentBookings ?> bookings</p>
                                </div>
                            </div>
                            <span class="text-sm font-semibold text-emerald-600 bg-emerald-500/10 px-3 py-1 rounded-full"><?= $equipmentRate ?>%</span>
                        </div>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-emerald-100">
                            <div class="h-full rounded-full bg-emerald-500" style="width: <?= min(100, $equipmentRate) ?>%"></div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-green-100 bg-gradient-to-r from-green-50 to-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-green-500/10 text-green-600">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.75 12 4l9 5.75M4.5 10.5v7.75A1.75 1.75 0 0 0 6.25 20H9.5v-4.25a2.25 2.25 0 0 1 4.5 0V20h3.25A1.75 1.75 0 0 0 19.5 18.25V10.5M8.25 20h7.5" />
                                    </svg>
                                </span>
                                <div>
                                    <p class="text-xs uppercase tracking-wide text-blue-500">Facilities</p>
                                    <p class="text-lg font-semibold text-gray-800"><?= $totalFacilityBookings ?> bookings</p>
                                </div>
                            </div>
                            <span class="text-sm font-semibold text-blue-600 bg-blue-500/10 px-3 py-1 rounded-full"><?= $facilityRate ?>%</span>
                        </div>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-blue-100">
                            <div class="h-full rounded-full bg-blue-500" style="width: <?= min(100, $facilityRate) ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Equipment Donut (Basic + Advanced) -->
        <?php 
            $topEquipment = array_merge($basicTop, $advancedTop);
            // Filter out invalid entries: must have name and total_booked > 0
            $topEquipment = array_filter($topEquipment, function($item) {
                return isset($item['name']) && 
                       !empty(trim($item['name'])) && 
                       isset($item['total_booked']) && 
                       (int)$item['total_booked'] > 0;
            });
            // Re-sort by total_booked descending
            usort($topEquipment, function($a, $b) {
                return $b['total_booked'] - $a['total_booked'];
            });
            // Take top 5
            $topEquipment = array_slice($topEquipment, 0, 5);
        ?>
        <div class="analytics-card">
            <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
                <div>
                    <h2 class="font-bold text-xl text-gray-800">Equipment Bookings</h2>
                    <p class="text-sm text-gray-500">Equipment booking activity and usage patterns.</p>
                </div>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/80 text-xs font-semibold text-emerald-600 shadow">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h10m-5 5h11" />
                    </svg>
                    <?= $totalEquipmentBookings ?> total bookings
                </span>
            </div>

            <div class="mt-8 flex flex-col items-center space-y-6">
                <div class="relative mx-auto h-56 w-56 flex-shrink-0">
                    <canvas id="equipmentDonut"></canvas>
                </div>
                <div class="w-full space-y-4">
                    <?php $totalEquipment = max(1, $totalEquipmentBookings); ?>
                    <?php if (empty($topEquipment)): ?>
                        <div class="text-center text-gray-500 py-4">
                            <p>No equipment bookings available</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($topEquipment as $index => $item): ?>
                            <?php 
                                $itemName = htmlspecialchars($item['name']);
                                $itemTotalBooked = (int)$item['total_booked'];
                                $percent = $totalEquipment > 0 ? round(($itemTotalBooked / $totalEquipment) * 100, 1) : 0;
                            ?>
                        <div class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3 flex-1 min-w-0">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-600 font-semibold flex-shrink-0">#<?= $index + 1 ?></span>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold text-gray-800 truncate" title="<?= $itemName ?>"><?= $itemName ?></p>
                                        <p class="text-xs text-gray-500"><?= $itemTotalBooked ?> bookings • <?= $percent ?>%</p>
                                    </div>
                                </div>
                                <span class="text-xs font-semibold text-emerald-600 bg-emerald-500/10 px-2.5 py-1 rounded-full flex-shrink-0 ml-2">Trending</span>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-emerald-100">
                                <div class="h-full rounded-full bg-emerald-500" style="width: <?= min(100, $percent) ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php 
            // Filter out invalid facility entries: must have floor and total_booked > 0
            $topFloors = array_filter($floorTop, function($item) {
                return isset($item['floor']) && 
                       !empty(trim($item['floor'])) && 
                       isset($item['total_booked']) && 
                       (int)$item['total_booked'] > 0;
            });
            // Re-sort by total_booked descending
            usort($topFloors, function($a, $b) {
                return $b['total_booked'] - $a['total_booked'];
            });
            // Take top 5
            $topFloors = array_slice($topFloors, 0, 5);
        ?>
        <div class="analytics-card">
            <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
                <div>
                    <h2 class="font-bold text-xl text-gray-800">Facility Utilization</h2>
                    <p class="text-sm text-gray-500">Facility booking activity and space utilization.</p>
                </div>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/80 text-xs font-semibold text-blue-600 shadow">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 3h16v18H4V3Zm5 0v18M4 8h16M4 14h16" />
                    </svg>
                    <?= $totalFacilityBookings ?> total bookings
                </span>
            </div>

            <div class="mt-8 flex flex-col items-center space-y-6">
                <div class="relative mx-auto h-56 w-56 flex-shrink-0">
                    <canvas id="facilityDonut"></canvas>
                </div>
                <div class="w-full space-y-3">
                    <?php $totalFacility = max(1, $totalFacilityBookings); ?>
                    <?php if (empty($topFloors)): ?>
                        <div class="text-center text-gray-500 py-4">
                            <p>No facility bookings available</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($topFloors as $index => $item): ?>
                            <?php 
                                $itemFloor = htmlspecialchars($item['floor']);
                                $itemTotalBooked = (int)$item['total_booked'];
                                $percent = $totalFacility > 0 ? round(($itemTotalBooked / $totalFacility) * 100, 1) : 0;
                            ?>
                            <div class="rounded-2xl border border-blue-100 bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3 flex-1 min-w-0">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-500/10 text-blue-600 font-semibold flex-shrink-0">#<?= $index + 1 ?></span>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-semibold text-gray-800">Floor <?= $itemFloor ?></p>
                                            <p class="text-xs text-gray-500"><?= $itemTotalBooked ?> bookings • <?= $percent ?>%</p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-semibold text-blue-600 bg-blue-500/10 px-2.5 py-1 rounded-full flex-shrink-0 ml-2">High usage</span>
                                </div>
                                <div class="mt-3 h-2 overflow-hidden rounded-full bg-blue-100">
                                    <div class="h-full rounded-full bg-blue-500" style="width: <?= min(100, $percent) ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

    <script>
    // Configure Chart.js defaults for better text rendering
    Chart.defaults.font.family = 'Poppins, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#374151';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.padding = 20;
    Chart.defaults.plugins.legend.labels.boxWidth = 12;
    Chart.defaults.plugins.legend.labels.boxHeight = 12;
    
    // Enhanced tooltip styling
    Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(0, 0, 0, 0.8)';
    Chart.defaults.plugins.tooltip.titleColor = '#FFFFFF';
    Chart.defaults.plugins.tooltip.bodyColor = '#FFFFFF';
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
    Chart.defaults.plugins.tooltip.padding = 12;
    
    // Booking Distribution Donut (center text + tooltip percentage)
    const totalBookings = <?= $totalBookings ?>;
    const equipmentBookings = <?= $totalEquipmentBookings ?>;
    const facilityBookings = <?= $totalFacilityBookings ?>;
    
    const chartBookingDistribution = new Chart(document.getElementById('bookingDistributionDonut').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: totalBookings > 0 ? ['Equipment','Facilities'] : ['No Data'],
            datasets: [{
                data: totalBookings > 0 ? [Math.max(1, equipmentBookings), Math.max(1, facilityBookings)] : [1],
                backgroundColor: totalBookings > 0 ? ['#10B981','#3B82F6'] : ['#E5E7EB'],
                borderWidth: totalBookings > 0 ? 0 : 2,
                borderColor: totalBookings > 0 ? 'transparent' : '#D1D5DB'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1,
            cutout: '65%',
            layout: {
                padding: {
                    top: 10,
                    bottom: 10,
                    left: 10,
                    right: 10
                }
            },
            plugins: {
                legend: { 
                    position: 'bottom',
                    display: totalBookings > 0,
                    labels: {
                        padding: 20,
                        boxWidth: 12,
                        boxHeight: 12,
                        font: {
                            size: 11
                        },
                        generateLabels: function(chart) {
                            // Always generate labels for both Equipment and Facilities
                            const data = chart.data;
                            const labels = [];
                            if (data.labels && data.labels.length > 0) {
                                data.labels.forEach((label, index) => {
                                    labels.push({
                                        text: label,
                                        fillStyle: data.datasets[0].backgroundColor[index],
                                        hidden: false,
                                        index: index
                                    });
                                });
                            }
                            return labels;
                        }
                    }
                },
                tooltip: {
                    enabled: totalBookings > 0,
                    callbacks: {
                        label: function(ctx) {
                            if (totalBookings === 0) return 'No bookings available';
                            let total = ctx.dataset.data.reduce((a,b)=>a+b,0);
                            let percent = ((ctx.raw / total) * 100).toFixed(1);
                            return ctx.label + ': ' + ctx.raw + ' bookings (' + percent + '%)';
                        }
                    }
                }
            }
        }
    });
    // Equipment Donut (slice percentages)
    const chartEquipment = new Chart(document.getElementById('equipmentDonut').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: <?php 
                $equipmentStatusLabels = [];
                $equipmentStatusValues = [];
                $equipmentStatusColors = [];
                $statusColors = [
                    'pending' => '#F59E0B', 
                    'approved' => '#10B981', 
                    'rejected' => '#EF4444', 
                    'ongoing' => '#3B82F6', 
                    'completed' => '#059669', 
                    'cancelled' => '#9CA3AF',
                    'returned' => '#06B6D4',
                    'deleted' => '#6B7280',
                    'walkin' => '#8B5CF6',
                    'other' => '#A78BFA'
                ];
                foreach ($statusSummary['equipment'] as $status => $count) {
                    if ($count > 0) {
                        $equipmentStatusLabels[] = ucfirst($status);
                        $equipmentStatusValues[] = $count;
                        $equipmentStatusColors[] = $statusColors[$status] ?? '#6B7280';
                    }
                }
                echo json_encode(empty($equipmentStatusLabels) ? ['No Data'] : $equipmentStatusLabels);
            ?>,
            datasets: [{
                data: <?= json_encode(empty($equipmentStatusValues) ? [1] : $equipmentStatusValues) ?>,
                backgroundColor: <?= json_encode(empty($equipmentStatusColors) ? ['#E5E7EB'] : $equipmentStatusColors) ?>
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1,
            cutout: '65%',
            animation: { animateRotate: true, animateScale: true },
            layout: {
                padding: {
                    top: 10,
                    bottom: 10,
                    left: 10,
                    right: 10
                }
            },
            plugins: {
                legend: { 
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        boxWidth: 12,
                        boxHeight: 12,
                        font: {
                            size: 11
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            let total = ctx.dataset.data.reduce((a,b)=>a+b,0);
                            let percent = ((ctx.raw / total) * 100).toFixed(1);
                            return ctx.label + ': ' + ctx.raw + ' bookings (' + percent + '%)';
                        }
                    }
                }
            }
        }
    });

    // Facility Donut (slice percentages)
    const chartFacility = new Chart(document.getElementById('facilityDonut').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: <?php 
                $facilityStatusLabels = [];
                $facilityStatusValues = [];
                $facilityStatusColors = [];
                $statusColors = [
                    'pending' => '#F59E0B', 
                    'approved' => '#10B981', 
                    'rejected' => '#EF4444', 
                    'ongoing' => '#3B82F6', 
                    'completed' => '#059669', 
                    'cancelled' => '#9CA3AF',
                    'returned' => '#06B6D4',
                    'deleted' => '#6B7280',
                    'walkin' => '#8B5CF6',
                    'other' => '#A78BFA'
                ];
                foreach ($statusSummary['facility'] as $status => $count) {
                    if ($count > 0) {
                        $facilityStatusLabels[] = ucfirst($status);
                        $facilityStatusValues[] = $count;
                        $facilityStatusColors[] = $statusColors[$status] ?? '#6B7280';
                    }
                }
                echo json_encode(empty($facilityStatusLabels) ? ['No Data'] : $facilityStatusLabels);
            ?>,
            datasets: [{
                data: <?= json_encode(empty($facilityStatusValues) ? [1] : $facilityStatusValues) ?>,
                backgroundColor: <?= json_encode(empty($facilityStatusColors) ? ['#E5E7EB'] : $facilityStatusColors) ?>
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1,
            cutout: '65%',
            animation: { animateRotate: true, animateScale: true },
            layout: {
                padding: {
                    top: 10,
                    bottom: 10,
                    left: 10,
                    right: 10
                }
            },
            plugins: {
                legend: { 
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        boxWidth: 12,
                        boxHeight: 12,
                        font: {
                            size: 11
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            let total = ctx.dataset.data.reduce((a,b)=>a+b,0);
                            let percent = ((ctx.raw / total) * 100).toFixed(1);
                            return ctx.label + ': ' + ctx.raw + ' (' + percent + '%)';
                        }
                    }
                }
            }
        }
    });

    // Improve responsiveness across zoom/resize
    window.addEventListener('resize', () => {
        try { chartBookingDistribution.resize(); } catch(e) {}
        try { chartEquipment.resize(); } catch(e) {}
        try { chartFacility.resize(); } catch(e) {}
    });
</script>


    </main>
    </div>
    </body>
    </html>
