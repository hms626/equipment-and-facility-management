<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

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

try {
    // Basic Equipment Analytics
    $basicSql = "SELECT e.name, COUNT(eb.id) AS total_booked
                 FROM equipment_bookings eb
                 JOIN equipment e ON eb.equipment_id = e.id
                 WHERE e.equipment_type = 'Basic' AND eb.status IN ('Pending','Approved','Ongoing','Completed')
                 GROUP BY e.id, e.name
                 ORDER BY total_booked DESC";
    
    $basicResult = $conn->query($basicSql);
    if ($basicResult) {
        while ($row = $basicResult->fetch_assoc()) {
            $basicEquipmentTotal += $row['total_booked'];
            $basicLabels[] = $row['name'];
            $basicData[] = $row['total_booked'];
        }
    }

    // Advanced Equipment Analytics
    $advancedEquipSql = "SELECT e.name, COUNT(eb.id) AS total_booked
                         FROM equipment_bookings eb
                         JOIN equipment e ON eb.equipment_id = e.id
                         WHERE e.equipment_type = 'Advanced' AND eb.status IN ('Pending','Approved','Ongoing','Completed')
                         GROUP BY e.id, e.name
                         ORDER BY total_booked DESC";
    
    $advancedEquipResult = $conn->query($advancedEquipSql);
    if ($advancedEquipResult) {
        while ($row = $advancedEquipResult->fetch_assoc()) {
            $advancedEquipmentTotal += $row['total_booked'];
            $advancedLabels[] = $row['name'];
            $advancedData[] = $row['total_booked'];
        }
    }

    // Advanced Facility Analytics
    $advancedSql = "SELECT f.floor, COUNT(fb.id) AS total_booked
                    FROM facility_bookings fb
                    JOIN facilities f ON fb.facility_id = f.id
                    WHERE f.facility_type = 'Advanced' AND fb.status IN ('Pending','Approved','Ongoing','Completed')
                    GROUP BY f.floor
                    ORDER BY total_booked DESC";
    
    $advancedResult = $conn->query($advancedSql);
    if ($advancedResult) {
        while ($row = $advancedResult->fetch_assoc()) {
            $advancedFacilityTotal += $row['total_booked'];
            $floorLabels[] = "Floor " . $row['floor'];
            $floorData[] = $row['total_booked'];
        }
    }

    // Basic Facility Analytics
    $basicFacilitySql = "SELECT f.name, COUNT(fb.id) AS total_booked
                         FROM facility_bookings fb
                         JOIN facilities f ON fb.facility_id = f.id
                         WHERE f.facility_type = 'Basic' AND fb.status IN ('Pending','Approved','Ongoing','Completed')
                         GROUP BY f.id, f.name
                         ORDER BY total_booked DESC";
    
    $basicFacilityResult = $conn->query($basicFacilitySql);
    if ($basicFacilityResult) {
        while ($row = $basicFacilityResult->fetch_assoc()) {
            $basicFacilityTotal += $row['total_booked'];
        }
    }

    // Add walk-in bookings to equipment totals
    $walkinEquipSql = "SELECT COUNT(*) as walkin_count FROM walkin_bookings WHERE booking_type = 'equipment' AND status = 'Walk-in'";
    $walkinEquipResult = $conn->query($walkinEquipSql);
    $walkinEquipTotal = 0;
    if ($walkinEquipResult) {
        $walkinEquipRow = $walkinEquipResult->fetch_assoc();
        $walkinEquipTotal = $walkinEquipRow['walkin_count'];
    }
    
    // Add walk-in bookings to facility totals
    $walkinFacSql = "SELECT COUNT(*) as walkin_count FROM walkin_bookings WHERE booking_type = 'facility' AND status = 'Walk-in'";
    $walkinFacResult = $conn->query($walkinFacSql);
    $walkinFacTotal = 0;
    if ($walkinFacResult) {
        $walkinFacRow = $walkinFacResult->fetch_assoc();
        $walkinFacTotal = $walkinFacRow['walkin_count'];
    }

} catch (Exception $e) {
    error_log("Reports Error: " . $e->getMessage());
}

// Calculate totals including walk-in bookings
$totalEquipmentBookings = $basicEquipmentTotal + $advancedEquipmentTotal + $walkinEquipTotal;
$totalFacilityBookings = $basicFacilityTotal + $advancedFacilityTotal + $walkinFacTotal;
$totalBookings = $totalEquipmentBookings + $totalFacilityBookings;
$equipmentRate = $totalBookings ? round($totalEquipmentBookings/$totalBookings*100,1) : 0;
$facilityRate = $totalBookings ? round($totalFacilityBookings/$totalBookings*100,1) : 0;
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
.analytics-card canvas{max-width:100% !important;height:auto !important;}
.analytics-card .relative{min-height:240px;}
@media (min-width:1024px){.analytics-card .relative{min-height:260px;}}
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
  width: 100% !important;
  max-width: 100% !important;
  box-sizing: border-box;
  margin: 0;
}
</style>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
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

<main class="flex-1 min-h-screen p-6" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">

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

<!-- Analytics Charts -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Booking Distribution -->
    <div class="analytics-card">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Booking Distribution</h3>
        <p class="text-sm text-gray-600 mb-4">Share of total bookings across equipment and facilities.</p>
        <div class="relative">
            <canvas id="bookingDistributionDonut"></canvas>
            <div class="chart-center-text">
                <div class="text-center">
                    <div class="text-2xl font-bold"><?= $totalBookings ?></div>
                    <div class="text-xs text-gray-500">Total</div>
                </div>
            </div>
        </div>
        <div class="mt-4 space-y-2">
            <div class="flex items-center justify-between text-sm">
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                    <span>Equipment</span>
                </div>
                <span class="font-semibold"><?= $totalEquipmentBookings ?> bookings</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <div class="flex items-center gap-2">
                    <div class="w-3 h-3 bg-blue-500 rounded-full"></div>
                    <span>Facilities</span>
                </div>
                <span class="font-semibold"><?= $totalFacilityBookings ?> bookings</span>
            </div>
        </div>
    </div>

    <!-- Equipment Bookings -->
    <div class="analytics-card">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Equipment Bookings</h3>
        <p class="text-sm text-gray-600 mb-4">Demand across most requested equipment categories.</p>
        <div class="relative">
            <canvas id="equipmentDonut"></canvas>
        </div>
        <div class="mt-4 text-center">
            <div class="text-sm text-gray-600">
                <span class="font-semibold text-green-600"><?= count(array_merge($basicLabels, $advancedLabels)) ?></span> tracked items
            </div>
        </div>
    </div>

    <!-- Facility Utilization -->
    <div class="analytics-card">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Facility Utilization</h3>
        <p class="text-sm text-gray-600 mb-4">Floors and spaces with the highest booking activity.</p>
        <div class="relative">
            <canvas id="facilityDonut"></canvas>
        </div>
        <div class="mt-4 text-center">
            <div class="text-sm text-gray-600">
                <span class="font-semibold text-blue-600"><?= count($floorLabels) ?></span> active floors
            </div>
        </div>
    </div>
</div>

</main>

<script>
// Booking Distribution Donut
const chartBookingDistribution = new Chart(document.getElementById('bookingDistributionDonut').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(empty([$totalEquipmentBookings, $totalFacilityBookings]) ? ['No Data'] : ['Equipment', 'Facilities']) ?>,
        datasets: [{
            data: <?= json_encode(empty([$totalEquipmentBookings, $totalFacilityBookings]) ? [1] : [$totalEquipmentBookings, $totalFacilityBookings]) ?>,
            backgroundColor: ['#10B981','#3B82F6'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        cutout: '70%',
        animation: { animateRotate: true, animateScale: true },
        plugins: {
            legend: { display: false },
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

// Equipment Donut
const chartEquipment = new Chart(document.getElementById('equipmentDonut').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(empty(array_merge($basicLabels,$advancedLabels)) ? ['No Data'] : array_merge($basicLabels,$advancedLabels)) ?>,
        datasets: [{
            data: <?= json_encode(empty(array_merge($basicData,$advancedData)) ? [1] : array_merge($basicData,$advancedData)) ?>,
            backgroundColor: ['#34D399','#10B981','#059669','#047857','#065F46','#064E3B','#FACC15','#F59E0B','#D97706','#B45309','#78350F','#451A03']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        animation: { animateRotate: true, animateScale: true },
        plugins: {
            legend: { position: 'bottom' },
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

// Facility Donut
const chartFacility = new Chart(document.getElementById('facilityDonut').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(empty($floorLabels) ? ['No Data'] : $floorLabels) ?>,
        datasets: [{
            data: <?= json_encode(empty($floorData) ? [1] : $floorData) ?>,
            backgroundColor: ['#60A5FA','#3B82F6','#2563EB','#1D4ED8','#1E40AF','#1E3A8A']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        animation: { animateRotate: true, animateScale: true },
        plugins: {
            legend: { position: 'bottom' },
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
