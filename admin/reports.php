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
body { font-family: 'Poppins', sans-serif; }
.chart-center-text {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-weight: bold;
    font-size: 1.25rem;
    color: #111827;
}
.efms-card { background:#ffffff; border-radius: 0.75rem; padding: 1.5rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -4px rgba(0,0,0,0.1); transition: box-shadow 150ms ease; }
.efms-card:hover { box-shadow: 0 12px 20px -4px rgba(0,0,0,0.12), 0 6px 8px -6px rgba(0,0,0,0.12); }
.efms-card h2 { font-weight: 700; font-size: 1.125rem; margin-bottom: 1rem; }
.efms-subtle { color:#374151; }
.efms-header { display:flex; align-items:center; justify-content: space-between; margin-bottom: 1.5rem; }
.efms-title { font-size: 1.5rem; font-weight: 700; color:#064e3b; }
.efms-primary-btn { display:flex; align-items:center; gap:0.5rem; background:#10B981; color:#fff; font-weight:600; padding:0.5rem 1rem; border-radius:0.5rem; box-shadow: 0 6px 14px rgba(16,185,129,0.25); }
.efms-primary-btn:hover { background:#059669; }
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-6">

<div class="efms-header">
    <h1 class="efms-title">Analytics</h1>
    <a href="generate_report.php" class="efms-primary-btn">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 12v8m0 0l-4-4m4 4l4-4M12 4v8"/>
        </svg>
        Generate
    </a>
</div>


<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

    <!-- Booking Distribution Donut -->
    <div class="efms-card relative text-center">
        <h2 class="font-bold text-xl mb-4">Booking Distribution</h2>
        <canvas id="bookingDistributionDonut"></canvas>
        <div class="chart-center-text"><?= $equipmentRate ?>%</div>
        <p class="mt-4 text-left font-semibold">Breakdown:</p>
        <ul class="mt-2 space-y-1">
            <li class="flex justify-between"><span>Equipment</span><span class="text-green-700 font-semibold"><?= $basicEquipmentTotal + $advancedEquipmentTotal ?></span></li>
            <li class="flex justify-between"><span>Facilities</span><span class="text-blue-700 font-semibold"><?= $advancedFacilityTotal ?></span></li>
        </ul>
    </div>

    <!-- Equipment Donut (Basic + Advanced) -->
    <div class="efms-card text-center">
        <h2 class="font-bold text-xl mb-4">Equipment Bookings</h2>
        <canvas id="equipmentDonut"></canvas>
        <p class="mt-4 font-semibold">Top Booked Items:</p>
        <ul class="mt-2 space-y-1 text-left">
            <?php foreach(array_merge($basicTop,$advancedTop) as $item): ?>
                <li class="flex justify-between px-2 py-1 bg-green-50 rounded">
                    <span><?= $item['name'] ?></span>
                    <span class="font-semibold text-green-700"><?= $item['total_booked'] ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- Advanced Facility Donut -->
    <div class="efms-card text-center">
        <h2 class="font-bold text-xl mb-4">Facilities</h2>
        <canvas id="facilityDonut"></canvas>
        <p class="mt-4 font-semibold">Top Floors:</p>
        <ul class="mt-2 space-y-1 text-left">
            <?php foreach ($floorTop as $item): ?>
                <li class="flex justify-between px-2 py-1 bg-blue-50 rounded">
                    <span>Floor <?= $item['floor'] ?></span>
                    <span class="font-semibold text-blue-700"><?= $item['total_booked'] ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

</div>

<script>
// Booking Distribution Donut (center text + tooltip percentage)
new Chart(document.getElementById('bookingDistributionDonut').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Equipment','Facilities'],
        datasets: [{
            data: [<?= $basicEquipmentTotal + $advancedEquipmentTotal ?>, <?= $advancedFacilityTotal ?>],
            backgroundColor: ['#10B981','#3B82F6']
        }]
    },
    options: {
        responsive: true,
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
new Chart(document.getElementById('equipmentDonut').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_merge($basicLabels,$advancedLabels)) ?>,
        datasets: [{
            data: <?= json_encode(array_merge($basicData,$advancedData)) ?>,
            backgroundColor: ['#34D399','#10B981','#059669','#047857','#065F46','#064E3B','#FACC15','#F59E0B','#D97706','#B45309','#78350F','#451A03']
        }]
    },
    options: {
        responsive: true,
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
new Chart(document.getElementById('facilityDonut').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($floorLabels) ?>,
        datasets: [{
            data: <?= json_encode($floorData) ?>,
            backgroundColor: ['#60A5FA','#3B82F6','#2563EB','#1D4ED8','#1E40AF','#1E3A8A']
        }]
    },
    options: {
        responsive: true,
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
</script>


</main>
</body>
</html>
