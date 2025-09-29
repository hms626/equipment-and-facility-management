<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// --- Basic Equipment Analytics ---
$basicEquipmentTotal = 0;
$basicLabels = [];
$basicData = [];
$basicTop = [];

$basicSql = "
    SELECT e.name, COUNT(b.id) AS total_booked
    FROM equipment_bookings b
    JOIN equipment e ON b.equipment_id = e.id
    WHERE e.equipment_type = 'Basic' AND b.status IN ('Pending','Approved')
    GROUP BY b.equipment_id
    ORDER BY total_booked DESC
";
$basicResult = $conn->query($basicSql);
if ($basicResult) {
    while ($row = $basicResult->fetch_assoc()) {
        $basicEquipmentTotal += $row['total_booked'];
        $basicLabels[] = $row['name'];
        $basicData[] = $row['total_booked'];
        if (count($basicTop) < 3) $basicTop[] = $row;
    }
}

// --- Advanced Equipment Analytics ---
$advancedEquipmentTotal = 0;
$advancedLabels = [];
$advancedData = [];
$advancedTop = [];

$advancedEquipSql = "
    SELECT e.name, COUNT(b.id) AS total_booked
    FROM equipment_bookings b
    JOIN equipment e ON b.equipment_id = e.id
    WHERE e.equipment_type = 'Advanced' AND b.status IN ('Pending','Approved')
    GROUP BY b.equipment_id
    ORDER BY total_booked DESC
";
$advancedEquipResult = $conn->query($advancedEquipSql);
if ($advancedEquipResult) {
    while ($row = $advancedEquipResult->fetch_assoc()) {
        $advancedEquipmentTotal += $row['total_booked'];
        $advancedLabels[] = $row['name'];
        $advancedData[] = $row['total_booked'];
        if (count($advancedTop) < 3) $advancedTop[] = $row;
    }
}

// --- Advanced Facility Analytics ---
$advancedFacilityTotal = 0;
$floorLabels = [];
$floorData = [];
$floorTop = [];

$advancedSql = "
    SELECT f.floor, COUNT(b.id) AS total_booked
    FROM facility_bookings b
    JOIN facilities f ON b.facility_id = f.id
    WHERE f.type = 'Advanced' AND b.status IN ('Pending','Approved')
    GROUP BY f.floor
    ORDER BY total_booked DESC
";
$advancedResult = $conn->query($advancedSql);
if ($advancedResult) {
    while ($row = $advancedResult->fetch_assoc()) {
        $advancedFacilityTotal += $row['total_booked'];
        $floorLabels[] = "Floor " . $row['floor'];
        $floorData[] = $row['total_booked'];
        if (count($floorTop) < 3) $floorTop[] = $row;
    }
}

// --- Booking Distribution Percentage ---
$totalBookings = $basicEquipmentTotal + $advancedEquipmentTotal + $advancedFacilityTotal;
$equipmentRate = $totalBookings ? round(($basicEquipmentTotal + $advancedEquipmentTotal)/$totalBookings*100,1) : 0;
$facilityRate = $totalBookings ? round($advancedFacilityTotal/$totalBookings*100,1) : 0;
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
.analytics-card canvas{max-width:100% !important;height:auto !important;}
.analytics-card .relative{min-height:240px;}
@media (min-width:1024px){.analytics-card .relative{min-height:260px;}}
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
</style>
</head>
<body class="flex min-h-screen">

<?php include 'sidebar.php'; ?>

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


<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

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

        <div class="mt-6 grid gap-6 items-start lg:grid-cols-[minmax(0,240px)_1fr]">
            <div class="relative mx-auto h-60 w-60">
                <canvas id="bookingDistributionDonut"></canvas>
                <div class="chart-center-text text-emerald-600 text-2xl pointer-events-none"><?= $equipmentRate ?>%</div>
            </div>
            <div class="space-y-4">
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
                                <p class="text-lg font-semibold text-gray-800"><?= $basicEquipmentTotal + $advancedEquipmentTotal ?> bookings</p>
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
                                <p class="text-lg font-semibold text-gray-800"><?= $advancedFacilityTotal ?> bookings</p>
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
    <?php $topEquipment = array_slice(array_merge($basicTop, $advancedTop), 0, 5); ?>
    <div class="analytics-card">
        <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
            <div>
                <h2 class="font-bold text-xl text-gray-800">Equipment Bookings</h2>
                <p class="text-sm text-gray-500">Demand across most requested equipment categories.</p>
            </div>
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/80 text-xs font-semibold text-emerald-600 shadow">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h10m-5 5h11" />
                </svg>
                <?= count($topEquipment) ?> tracked items
            </span>
        </div>

        <div class="mt-6 grid gap-6 items-center lg:grid-cols-[minmax(0,220px)_1fr]">
            <div class="relative mx-auto h-56 w-56">
                <canvas id="equipmentDonut"></canvas>
            </div>
            <div class="space-y-3">
                <?php $totalEquipment = max(1, $basicEquipmentTotal + $advancedEquipmentTotal); ?>
                <?php foreach ($topEquipment as $index => $item): ?>
                    <?php $percent = round(($item['total_booked'] / $totalEquipment) * 100, 1); ?>
                    <div class="rounded-2xl border border-emerald-100 bg-white p-3 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-600 font-semibold">#<?= $index + 1 ?></span>
                                <div>
                                    <p class="text-sm font-semibold text-gray-800 truncate" title="<?= htmlspecialchars($item['name']) ?>"><?= htmlspecialchars($item['name']) ?></p>
                                    <p class="text-xs text-gray-500"><?= $item['total_booked'] ?> bookings • <?= $percent ?>%</p>
                                </div>
                            </div>
                            <span class="text-xs font-semibold text-emerald-600 bg-emerald-500/10 px-2.5 py-1 rounded-full">Trending</span>
                        </div>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-emerald-100">
                            <div class="h-full rounded-full bg-emerald-500" style="width: <?= min(100, $percent) ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php $topFloors = array_slice($floorTop, 0, 5); ?>
    <div class="analytics-card">
        <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
            <div>
                <h2 class="font-bold text-xl text-gray-800">Facility Utilization</h2>
                <p class="text-sm text-gray-500">Floors and spaces with the highest booking activity.</p>
            </div>
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/80 text-xs font-semibold text-blue-600 shadow">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 3h16v18H4V3Zm5 0v18M4 8h16M4 14h16" />
                </svg>
                <?= count($topFloors) ?> active floors
            </span>
        </div>

        <div class="mt-6 grid gap-6 items-center lg:grid-cols-[minmax(0,220px)_1fr]">
            <div class="relative mx-auto h-56 w-56">
                <canvas id="facilityDonut"></canvas>
            </div>
            <div class="space-y-3">
                <?php $totalFacility = max(1, $advancedFacilityTotal); ?>
                <?php foreach ($topFloors as $index => $item): ?>
                    <?php $percent = round(($item['total_booked'] / $totalFacility) * 100, 1); ?>
                    <div class="rounded-2xl border border-blue-100 bg-white p-3 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-500/10 text-blue-600 font-semibold">#<?= $index + 1 ?></span>
                                <div>
                                    <p class="text-sm font-semibold text-gray-800">Floor <?= htmlspecialchars($item['floor']) ?></p>
                                    <p class="text-xs text-gray-500"><?= $item['total_booked'] ?> bookings • <?= $percent ?>%</p>
                                </div>
                            </div>
                            <span class="text-xs font-semibold text-blue-600 bg-blue-500/10 px-2.5 py-1 rounded-full">High usage</span>
                        </div>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-blue-100">
                            <div class="h-full rounded-full bg-blue-500" style="width: <?= min(100, $percent) ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>

<script>
// Booking Distribution Donut (center text + tooltip percentage)
const chartBookingDistribution = new Chart(document.getElementById('bookingDistributionDonut').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Equipment','Facilities'],
        datasets: [{
            data: [<?= max(1, $basicEquipmentTotal + $advancedEquipmentTotal) ?>, <?= max(1, $advancedFacilityTotal) ?>],
            backgroundColor: ['#10B981','#3B82F6']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        cutout: '70%',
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

// Equipment Donut (slice percentages)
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

// Facility Donut (slice percentages)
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
</body>
</html>
