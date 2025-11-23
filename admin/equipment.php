<?php
    session_start();
    require_once __DIR__ . '/../includes/db_connect.php';
    // Ensure new counters exist (idempotent)
    $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS damaged_count INT UNSIGNED NOT NULL DEFAULT 0");
    $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS lost_count INT UNSIGNED NOT NULL DEFAULT 0");
    // Ensure sub_category column exists for Basic/Advanced subcategories
    $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS sub_category VARCHAR(100) NULL");
    
// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Fetch all equipment with pre-aggregated counts (avoid row multiplication from joins)
$sql = "
SELECT 
    e.id,
    e.name,
    e.description,
    e.quantity,
    e.image,
    e.equipment_type AS type,
    e.sub_category AS sub_category,
    COALESCE(e.damaged_count, 0) AS damaged_count,
    COALESCE(e.lost_count, 0)     AS lost_count,
    /* Active bookings: Only Approved with end_date >= today (Pending should not reduce availability) */
    (
        COALESCE((
            SELECT SUM(b.quantity)
            FROM equipment_bookings b
            WHERE b.equipment_id = e.id
              AND b.status = 'Approved'
              AND COALESCE(NULLIF(b.to_date, '0000-00-00'), b.from_date) >= CURDATE()
        ),0) +
        COALESCE((
            SELECT SUM(COALESCE(w.quantity,1))
            FROM walkin_bookings w
            WHERE w.item_id = e.id AND w.booking_type='equipment'
              AND (w.status='Walk-in' OR (w.status IN ('Borrowed') AND w.equipment_status='Borrowed'))
              AND COALESCE(NULLIF(w.to_date, '0000-00-00'), w.from_date) >= CURDATE()
              AND COALESCE(w.quantity,1) > 0
        ),0)
    ) AS booked_quantity,
    /* Event allocations for upcoming/ongoing events */
    (
        SELECT COALESCE(SUM(ee.quantity),0)
        FROM event_equipment ee
        JOIN event ev ON ev.id = ee.event_id
        WHERE ee.equipment_id = e.id AND ev.status IN ('Upcoming','Ongoing')
    ) AS event_quantity,
    /* Compute available total from base minus active bookings/damaged/lost/event */
    GREATEST(
        e.quantity 
        - COALESCE(e.damaged_count,0)
        - COALESCE(e.lost_count,0)
        - (SELECT COALESCE(SUM(b2.quantity),0) FROM equipment_bookings b2 WHERE b2.equipment_id = e.id AND b2.status = 'Approved' AND COALESCE(NULLIF(b2.to_date, '0000-00-00'), b2.from_date) >= CURDATE())
        - (SELECT COALESCE(SUM(COALESCE(w2.quantity,1)),0) FROM walkin_bookings w2 WHERE w2.item_id = e.id AND w2.booking_type='equipment' AND (w2.status='Walk-in' OR (w2.status IN ('Borrowed') AND w2.equipment_status='Borrowed')) AND COALESCE(NULLIF(w2.to_date, '0000-00-00'), w2.from_date) >= CURDATE() AND COALESCE(w2.quantity,1) > 0)
        - (SELECT COALESCE(SUM(ee2.quantity),0) FROM event_equipment ee2 JOIN event ev2 ON ev2.id=ee2.event_id WHERE ee2.equipment_id = e.id AND ev2.status IN ('Upcoming','Ongoing')),
        0
    ) AS available_total
FROM equipment e
ORDER BY e.name ASC
";
$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>

<title>EFMS | Admin Equipments Page</title>
<!-- Favicon / logo for browser tab -->
<link rel="icon" type="image/png" href="../assets/logo.png">

  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #22c55e 0%, #16a34a 25%, #15803d 50%, #166534 75%, #14532d 100%);
      --secondary-gradient: linear-gradient(135deg, #fde047 0%, #facc15 25%, #eab308 50%, #ca8a04 75%, #a16207 100%);
      --accent-gradient: linear-gradient(135deg, #22c55e 0%, #fde047 100%);
      --card-gradient: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
      --shadow-primary: 0 20px 25px -5px rgba(34, 197, 94, 0.1), 0 10px 10px -5px rgba(34, 197, 94, 0.04);
      --shadow-secondary: 0 20px 25px -5px rgba(253, 224, 71, 0.1), 0 10px 10px -5px rgba(253, 224, 71, 0.04);
      --shadow-card: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
      --shadow-hover: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }
    
    body { 
      font-family: 'Inter', sans-serif; 
      background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 25%, #d1fae5 50%, #a7f3d0 75%, #6ee7b7 100%);
      min-height: 100vh;
    }
    
    .gradient-bg {
      background: var(--primary-gradient);
    }
    
    .gradient-accent {
      background: var(--accent-gradient);
    }
    
    .gradient-card {
      background: var(--card-gradient);
      box-shadow: var(--shadow-card);
    }
    
    .gradient-card:hover {
      box-shadow: var(--shadow-hover);
      transform: translateY(-8px);
    }
    
    .modern-button {
      background: var(--primary-gradient);
      box-shadow: var(--shadow-primary);
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .modern-button:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-hover);
    }
    
    .modern-button-secondary {
      background: var(--secondary-gradient);
      box-shadow: var(--shadow-secondary);
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .modern-button-secondary:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-hover);
    }
    
    .status-badge {
      backdrop-filter: blur(10px);
      background: rgba(255, 255, 255, 0.9);
      border: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .equipment-card {
      backdrop-filter: blur(10px);
      background: rgba(255, 255, 255, 0.95);
      border: 1px solid rgba(255, 255, 255, 0.2);
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .equipment-card:hover {
      transform: translateY(-12px) scale(1.02);
      box-shadow: var(--shadow-hover);
    }
    
    .search-modern {
      backdrop-filter: blur(10px);
      background: rgba(255, 255, 255, 0.9);
      border: 2px solid transparent;
      background-clip: padding-box;
      transition: all 0.3s ease;
    }
    
    .search-modern:focus {
      border-color: #10b981;
      box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }
    
    .filter-button {
      backdrop-filter: blur(10px);
      background: rgba(255, 255, 255, 0.8);
      border: 1px solid rgba(16, 185, 129, 0.2);
      transition: all 0.3s ease;
    }
    
    .filter-button.active {
      background: var(--primary-gradient);
      color: white;
      box-shadow: var(--shadow-primary);
    }
    
    .filter-button:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-primary);
    }
    
    @keyframes float {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-10px); }
    }
    
    .floating-animation {
      animation: float 6s ease-in-out infinite;
    }
    
    .glass-effect {
      backdrop-filter: blur(20px);
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.2);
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

<main class="bg-gray-100 min-h-screen p-6 w-full">
    <!-- Modern Header Bar -->
    <div class="gradient-card rounded-3xl p-8 mb-8 relative overflow-hidden">
        <!-- Decorative background elements -->
        <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-green-400/20 to-yellow-400/20 rounded-full -translate-y-16 translate-x-16 floating-animation"></div>
         <div class="absolute bottom-0 left-0 w-24 h-24 bg-gradient-to-tr from-emerald-400/20 to-yellow-400/20 rounded-full translate-y-12 -translate-x-12 floating-animation" style="animation-delay: -3s;"></div>
        
        <div class="flex items-center justify-between relative z-10">
            <div class="flex items-center gap-6">
                <div class="p-4 rounded-2xl gradient-bg shadow-lg">
                    <i data-lucide="package" class="w-8 h-8 text-white"></i>
                </div>
                <div>
                     <h1 class="text-4xl font-bold bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent mb-2">Equipment Management</h1>
                    <p class="text-gray-600 text-lg font-medium">Manage equipment inventory, availability, and maintenance with ease</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <button onclick="location.reload()" class="modern-button-secondary text-white px-6 py-3 rounded-2xl font-semibold flex items-center gap-3 shadow-lg">
                    <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                    Refresh
                </button>
                <button id="openModalBtn" class="modern-button text-white px-6 py-3 rounded-2xl font-semibold flex items-center gap-3 shadow-lg">
                    <i data-lucide="plus" class="w-5 h-5"></i> 
                    Add Equipment
                </button>
            </div>
        </div>
    </div>

<!-- Modern Search Bar -->
<div class="mb-8">
    <div class="relative">
        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
            <i data-lucide="search" class="w-5 h-5 text-gray-400"></i>
        </div>
        <input type="text" id="searchInput" placeholder="Search equipment by name or description..." 
            class="search-modern w-full pl-12 pr-4 py-4 rounded-2xl text-lg font-medium placeholder-gray-400 focus:outline-none">
    </div>
</div>
    
<!-- Modern Category Filter -->
<div class="mb-6">
    <div class="gradient-card rounded-2xl p-6">
         <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2">
             <i data-lucide="filter" class="w-5 h-5 text-green-500"></i>
             Filter by Category
         </h3>
        <div class="flex flex-wrap gap-3">
            <button id="filterAll" class="filter-button active px-6 py-3 rounded-xl text-sm font-semibold">All Equipment</button>
            <button id="filterBasic" class="filter-button px-6 py-3 rounded-xl text-sm font-semibold">Basic Equipment</button>
            <button id="filterAdvanced" class="filter-button px-6 py-3 rounded-xl text-sm font-semibold">Advanced Equipment</button>
        </div>
    </div>
</div>

<!-- Modern Basic Sub-Category Filter -->
<div id="basicSubFilters" class="mb-6 hidden">
    <div class="gradient-card rounded-2xl p-6">
         <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2">
             <i data-lucide="layers" class="w-5 h-5 text-green-500"></i>
             Basic Equipment Categories
         </h3>
        <div class="flex flex-wrap gap-3">
            <button id="subBasicAll" class="filter-button active px-5 py-2.5 rounded-xl text-sm font-medium">All Basic</button>
            <button id="subBasicSportsEquipment" class="filter-button px-5 py-2.5 rounded-xl text-sm font-medium">Sports Equipment</button>
            <button id="subBasicSportsGear" class="filter-button px-5 py-2.5 rounded-xl text-sm font-medium">Sports Gear</button>
            <button id="subBasicOther" class="filter-button px-5 py-2.5 rounded-xl text-sm font-medium">Other Equipment</button>
        </div>
    </div>
</div>

<!-- Modern Advanced Sub-Category Filter -->
<div id="advancedSubFilters" class="mb-6 hidden">
    <div class="gradient-card rounded-2xl p-6">
         <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2">
             <i data-lucide="cpu" class="w-5 h-5 text-yellow-500"></i>
             Advanced Equipment Categories
         </h3>
        <div class="flex flex-wrap gap-3">
            <button id="subAdvAll" class="filter-button active px-5 py-2.5 rounded-xl text-sm font-medium">All Advanced</button>
            <button id="subAdvAV" class="filter-button px-5 py-2.5 rounded-xl text-sm font-medium">Audio Visual</button>
            <button id="subAdvCables" class="filter-button px-5 py-2.5 rounded-xl text-sm font-medium">Cables</button>
            <button id="subAdvAudio" class="filter-button px-5 py-2.5 rounded-xl text-sm font-medium">Audio Equipment</button>
            <button id="subAdvOther" class="filter-button px-5 py-2.5 rounded-xl text-sm font-medium">Other Equipment</button>
        </div>
    </div>
</div>


<!-- Modern Equipment List -->
<div id="equipmentList" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
<?php while($row = $result->fetch_assoc()): 
    $damaged = intval($row['damaged_count'] ?? 0);
    $lost    = intval($row['lost_count'] ?? 0);
    $eventQty = intval($row['event_quantity'] ?? 0);
    $available = max(0, intval($row['quantity']) - intval($row['booked_quantity']) - $damaged - $lost - $eventQty);

    // Modern badge styling by type
    $typeClass = ($row['type'] === 'Advanced') 
        ? 'gradient-accent text-white' 
        : 'gradient-bg text-white';
?>
    <div class="equipment-card rounded-3xl shadow-lg flex flex-col overflow-hidden" data-category="<?= htmlspecialchars($row['type']) ?>" data-subcategory="<?= htmlspecialchars($row['sub_category'] ?? '') ?>">
        
        <!-- Modern Image Section -->
        <div class="relative h-64 overflow-hidden">
            <img src="uploads/<?= htmlspecialchars($row['image']) ?>" 
                 alt="<?= htmlspecialchars($row['name']) ?>" 
                 class="w-full h-full object-cover transition-transform duration-500 hover:scale-110">
            
            <!-- Modern Type Badge -->
            <div class="absolute top-4 right-4">
                <span class="<?= $typeClass ?> text-xs px-4 py-2 rounded-full font-bold shadow-lg backdrop-blur-sm">
                    <?= htmlspecialchars($row['type']) ?>
                </span>
            </div>
            
            <!-- Modern Status Badges -->
            <div class="absolute top-4 left-4 flex flex-col gap-2">
                <div class="status-badge text-xs px-3 py-1.5 rounded-full font-semibold text-green-700 shadow-lg">
                    <i data-lucide="check-circle" class="w-3 h-3 inline mr-1"></i>
                    Available: <?= intval($available) ?>
                </div>
                <?php if($damaged > 0): ?>
                <div class="status-badge text-xs px-3 py-1.5 rounded-full font-semibold text-red-700 shadow-lg">
                    <i data-lucide="alert-triangle" class="w-3 h-3 inline mr-1"></i>
                    Damaged: <?= $damaged ?>
                </div>
                <?php endif; ?>
                <?php if($lost > 0): ?>
                 <div class="status-badge text-xs px-3 py-1.5 rounded-full font-semibold text-yellow-700 shadow-lg">
                     <i data-lucide="help-circle" class="w-3 h-3 inline mr-1"></i>
                     Lost: <?= $lost ?>
                 </div>
                <?php endif; ?>
            </div>
            
            <!-- Gradient Overlay -->
            <div class="absolute inset-0 bg-gradient-to-t from-black/20 via-transparent to-transparent"></div>
        </div>

        <!-- Modern Content Section -->
        <div class="p-6 flex flex-col flex-1 bg-white">
            <div class="mb-4">
                <h2 class="text-xl font-bold text-gray-800 mb-3 line-clamp-2"><?= htmlspecialchars($row['name']) ?></h2>
                <p class="text-gray-600 text-sm leading-relaxed line-clamp-3"><?= htmlspecialchars($row['description']) ?></p>
            </div>

            <!-- Modern Action Buttons -->
            <div class="mt-auto space-y-3 relative">
                <div class="flex gap-2">
                    <button class="flex-1 text-white px-4 py-3 rounded-xl text-sm font-semibold flex items-center justify-center gap-2"
                            style="background-color:#2563eb;"
                            onclick="openTimeSlotModal(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>', 'equipment', <?= (int)$available ?>)">
                        <i data-lucide="clock" class="w-4 h-4"></i> 
                        View Booking
                    </button>
                </div>
                <div class="flex gap-2">
                    <div class="flex-1" style="position: relative;">
                        <button class="w-full text-white px-4 py-3 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 manage-trigger"
                                style="background-color:#E65100;"
                                data-menu='{"items":[
                                    {"label":"View Details","icon":"info","action":"view","args":["<?= addslashes($row['name']) ?>","<?= addslashes($row['description']) ?>",<?= (int)$row['quantity'] ?>,<?= (int)$available ?>,"<?= htmlspecialchars($row['type'], ENT_QUOTES) ?>"]},
                                    {"label":"Edit","icon":"edit-3","action":"edit","args":[<?= $row['id'] ?>,"<?= addslashes($row['name']) ?>","<?= addslashes($row['description']) ?>",<?= $row['quantity'] ?>,"<?= addslashes($row['type']) ?>"]},
                                    {"label":"Delete","icon":"trash-2","action":"delete","args":[<?= $row['id'] ?>],"danger":true}
                                ]}'>
                            <i data-lucide="settings" class="w-4 h-4"></i>
                            Manage ▼
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endwhile; ?>
</div>

<!-- Modern Calendar Modal -->
<div id="calendarModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50">
  <div id="calendarContainer" class="gradient-card rounded-3xl shadow-2xl w-auto max-w-lg p-8 relative">
    
    <!-- Modern Close Button -->
    <button onclick="closeCalendar()" class="absolute top-6 right-6 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
      <i data-lucide="x" class="w-6 h-6"></i>
    </button>
    
    <!-- Modern Month Navigation -->
    <div class="flex items-center justify-center mb-6 gap-4">
      <button id="prevMonthBtn" onclick="prevMonth()" class="modern-button-secondary text-white p-3 rounded-full shadow-lg">
        <i data-lucide="chevron-left" class="w-5 h-5"></i>
      </button>
      
       <h2 id="calendarTitle" class="text-2xl font-bold bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent">
         <!-- Month Year -->
       </h2>
      
      <button id="nextMonthBtn" onclick="nextMonth()" class="modern-button-secondary text-white p-3 rounded-full shadow-lg">
        <i data-lucide="chevron-right" class="w-5 h-5"></i>
      </button>
    </div>
    
    <!-- Modern Weekdays -->
    <div class="grid grid-cols-7 text-center font-semibold text-gray-600 mb-4">
      <div class="py-2">Sun</div><div class="py-2">Mon</div><div class="py-2">Tue</div><div class="py-2">Wed</div>
      <div class="py-2">Thu</div><div class="py-2">Fri</div><div class="py-2">Sat</div>
    </div>
    
    <!-- Modern Calendar Dates -->
    <div id="calendarGrid" class="grid grid-cols-7 gap-2"></div>
  </div>
</div>

<style>
  /* Modern Calendar date cells */
  #calendarGrid div {
    padding: 0.75rem;
    border-radius: 0.75rem;
    font-weight: 600;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    width: 100%;
    cursor: pointer;
    position: relative;
    overflow: hidden;
  }
  
  #calendarGrid div:hover {
    background: var(--primary-gradient);
    color: white;
    transform: scale(1.1);
    box-shadow: var(--shadow-primary);
  }
  
  #calendarGrid div.today {
    background: var(--accent-gradient);
    color: white;
    font-weight: bold;
    box-shadow: var(--shadow-primary);
  }
  
  #calendarGrid div.selected {
    background: var(--primary-gradient);
    color: white;
    box-shadow: var(--shadow-primary);
  }
  
  #calendarGrid div.booked {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
    font-weight: bold;
  }
  
  #calendarGrid div.available {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    font-weight: bold;
  }
</style>

<!-- Modern Add Equipment Modal -->
<div id="addEquipmentModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex justify-center items-center z-50">
    <div class="gradient-card rounded-3xl w-full max-w-lg p-8 relative">
        <div class="flex items-center gap-4 mb-6">
            <div class="p-3 rounded-2xl gradient-bg shadow-lg">
                <i data-lucide="plus" class="w-6 h-6 text-white"></i>
            </div>
             <h2 class="text-2xl font-bold bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent">Add New Equipment</h2>
        </div>
        
        <form action="functions/add_equipment.php" method="POST" enctype="multipart/form-data" class="space-y-6">
            
            <div class="space-y-2">
                <label class="block text-gray-700 font-semibold">Equipment Name</label>
                <input type="text" name="name" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300">
            </div>

            <div class="space-y-2">
                <label class="block text-gray-700 font-semibold">Description</label>
                <textarea name="description" rows="3" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300 resize-none"></textarea>
            </div>

            <div class="space-y-2">
                <label class="block text-gray-700 font-semibold">Quantity</label>
                <input type="number" name="quantity" min="1" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300">
            </div>

            <div class="space-y-2">
                <label class="block text-gray-700 font-semibold">Equipment Type</label>
                <select name="type" id="typeSelect" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300">
                    <option value="">-- Select Type --</option>
                    <option value="Basic">Basic</option>
                    <option value="Advanced">Advanced</option>
                </select>
            </div>

            <div class="space-y-2">
                <label class="block text-gray-700 font-semibold">Sub-Category</label>
                <select name="sub_category" id="subCategorySelect" required disabled
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300">
                    <option value="">-- Select Sub-Category --</option>
                </select>
                <p class="text-sm text-gray-500">Select a type first to choose a sub-category.</p>
            </div>

            <div class="space-y-2">
                <label class="block text-gray-700 font-semibold">Equipment Image</label>
                <input type="file" name="image" accept="image/*" required
                    class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100">
            </div>

            <div class="flex justify-end gap-4 mt-8">
                <button type="button" onclick="toggleModal()" 
                    class="px-6 py-3 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 transition-all duration-300">
                    Cancel
                </button>
                <button type="submit" name="add_equipment" 
                    class="modern-button text-white px-6 py-3 rounded-xl font-semibold shadow-lg">
                    <i data-lucide="plus" class="w-4 h-4 inline mr-2"></i>
                    Add Equipment
                </button>
            </div>
        </form>

        <button onclick="toggleModal()" class="absolute top-6 right-6 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>
</div>

<!-- Modern Edit Equipment Modal -->
<div id="editModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden items-center justify-center z-50">
  <div class="gradient-card rounded-3xl shadow-2xl w-full max-w-lg p-8">
    <div class="flex items-center gap-4 mb-6">
        <div class="p-3 rounded-2xl gradient-bg shadow-lg">
            <i data-lucide="edit-3" class="w-6 h-6 text-white"></i>
        </div>
         <h2 class="text-2xl font-bold bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent">Edit Equipment</h2>
    </div>

    <!-- Post directly to edit_equipment.php with ID -->
    <form id="editForm" method="POST" enctype="multipart/form-data" 
          action="functions/edit_equipment.php" class="space-y-6">
      <input type="hidden" name="id" id="edit_id">

      <!-- Name -->
      <div class="space-y-2">
        <label class="block text-gray-700 font-semibold">Equipment Name</label>
        <input type="text" name="name" id="edit_name" 
               class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300" required>
      </div>

      <!-- Description -->
      <div class="space-y-2">
        <label class="block text-gray-700 font-semibold">Description</label>
        <textarea name="description" id="edit_description" rows="3" 
                  class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300 resize-none" required></textarea>
      </div>

      <!-- Quantity -->
      <div class="space-y-2">
        <label class="block text-gray-700 font-semibold">Quantity</label>
        <input type="number" name="quantity" id="edit_quantity" 
               class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300" min="1" required>
      </div>

      <!-- Type -->
      <div class="space-y-2">
        <label class="block text-gray-700 font-semibold">Equipment Type</label>
        <select name="type" id="edit_type" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300">
          <option value="Basic">Basic</option>
          <option value="Advanced">Advanced</option>
        </select>
      </div>

      <!-- Image Upload -->
      <div class="space-y-2">
        <label class="block text-gray-700 font-semibold">Change Image (optional)</label>
        <input type="file" name="image" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 focus:outline-none transition-all duration-300 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100">
      </div>

      <!-- Actions -->
      <div class="flex justify-end gap-4 mt-8">
        <button type="button" onclick="closeEditModal()" 
                class="px-6 py-3 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 transition-all duration-300">
          Cancel
        </button>
        <button type="submit" 
                class="modern-button text-white px-6 py-3 rounded-xl font-semibold shadow-lg">
          <i data-lucide="save" class="w-4 h-4 inline mr-2"></i>
          Update Equipment
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Time Slot Booking Modal -->
<div id="timeSlotModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50">
  <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md p-8 relative">
    <button onclick="closeTimeSlotModal()" class="absolute top-6 right-6 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
      <i data-lucide="x" class="w-6 h-6"></i>
    </button>
    
    <div class="text-center mb-6">
      <h2 class="text-2xl font-bold text-gray-800 mb-2">View Booking</h2>
      <p id="modalItemName" class="text-gray-600"></p>
    </div>
    
    <div class="mb-6">
      <label class="block text-sm font-semibold text-gray-700 mb-2">Select a Date:</label>
      <div class="relative">
        <input type="date" id="slotDatePicker" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
      </div>
    </div>
    
    <div class="mb-6">
      <h3 class="text-lg font-semibold text-gray-800 mb-4">Available Time Slots</h3>
      <div id="timeSlotGrid" class="grid grid-cols-4 gap-1.5 max-h-64 overflow-y-auto">
        <!-- Time slots will be populated here -->
      </div>
    </div>
    
    <div class="mb-6">
      <h3 class="text-lg font-semibold text-gray-800 mb-2">Events</h3>
      <div class="bg-gray-50 rounded-xl p-4 mb-4">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-orange-500 text-white">
              <th class="px-3 py-2 rounded-l-lg">Date</th>
              <th class="px-3 py-2">Time</th>
              <th class="px-3 py-2 rounded-r-lg">Status</th>
            </tr>
          </thead>
          <tbody id="eventSlotsTable"></tbody>
        </table>
      </div>
      <h3 class="text-lg font-semibold text-gray-800 mb-2">Bookings</h3>
      <div class="bg-gray-50 rounded-xl p-4">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-purple-500 text-white">
              <th class="px-3 py-2 rounded-l-lg">Date</th>
              <th class="px-3 py-2">Time</th>
              <th class="px-3 py-2 rounded-r-lg">Status</th>
            </tr>
          </thead>
          <tbody id="bookedSlotsTable"></tbody>
        </table>
      </div>
    </div>
    
    <div class="flex justify-end gap-3">
      <button onclick="closeTimeSlotModal()" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
        Close
      </button>
    </div>
  </div>
</div>

<style>
  #timeSlotGrid .slot-tile {
    padding: 0.4rem;
    text-align: center;
    border-radius: 0.6rem;
    font-size: 0.75rem;
    font-weight: 600;
    transition: background 0.2s ease, color 0.2s ease;
  }
  #timeSlotGrid .slot-tile.state-available {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }
  #timeSlotGrid .slot-tile.state-partial {
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
  }
  #timeSlotGrid .slot-tile.state-full {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    cursor: not-allowed;
  }
  #timeSlotGrid .slot-tile.state-expired {
    background: #e5e7eb;
    color: #6b7280;
    border: 1px solid #d1d5db;
    cursor: not-allowed;
  }
  
  #timeSlotGrid .time-slot {
    cursor: pointer;
    position: relative;
    z-index: 1;
    user-select: none;
  }
  
  #timeSlotGrid .time-slot:hover:not(.state-expired):not(.state-full) {
    transform: scale(1.05);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
  }
</style>

</main>

<script>
    // Toggle modal
    const modal = document.getElementById('addEquipmentModal');
    const openBtn = document.getElementById('openModalBtn');

    function toggleModal() {
        modal.classList.toggle('hidden');
    }

    openBtn.addEventListener('click', toggleModal);

    // Initialize Lucide icons - ensure it runs after script is loaded
    function initLucideIcons() {
      if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
        lucide.createIcons();
      } else {
        // Retry if not loaded yet
        setTimeout(initLucideIcons, 100);
      }
    }
    
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initLucideIcons);
    } else {
      initLucideIcons();
    }
    
    // Also re-initialize after window load
    window.addEventListener('load', () => {
      setTimeout(() => {
        if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
          lucide.createIcons();
        }
      }, 100);
    });

    // Populate Sub-Category options based on Equipment Type in Add Equipment modal
    const typeSelect = document.getElementById('typeSelect');
    const subSelect = document.getElementById('subCategorySelect');

    const subcategories = {
        Basic: [
            'Sports Equipment',
            'Sports Gear',
            'Other Equipments'
        ],
        Advanced: [
            'Audio Visual Equipments',
            'Cables',
            'Audio Equipment',
            'Other Equipments'
        ]
    };

    function populateSubcategories(type) {
        if (!subSelect) return;
        // Reset options
        subSelect.innerHTML = '';
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '-- Select Sub-Category --';
        subSelect.appendChild(placeholder);

        const opts = subcategories[type] || [];
        opts.forEach(label => {
            const opt = document.createElement('option');
            opt.value = label;
            opt.textContent = label;
            subSelect.appendChild(opt);
        });

        const hasType = !!type;
        subSelect.disabled = !hasType;
        if (!hasType) subSelect.value = '';
    }

    if (typeSelect && subSelect) {
        typeSelect.addEventListener('change', (e) => {
            populateSubcategories(e.target.value);
        });
        // When opening the Add Equipment modal, reset Type/Sub-Category
        if (openBtn) {
            openBtn.addEventListener('click', () => {
                typeSelect.value = '';
                populateSubcategories('');
            });
        }
    }
</script>


<script>
// Initialize Lucide icons - ensure it runs after script is loaded
function initLucideIconsSecondary() {
  if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
    lucide.createIcons();
  } else {
    setTimeout(initLucideIconsSecondary, 100);
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initLucideIconsSecondary);
} else {
  initLucideIconsSecondary();
}

let currentFacility = '';
let bookedDatesArray = [];
let currentMonth, currentYear;
let today = new Date();
const startMonth = today.getMonth();
const startYear = today.getFullYear();

function viewAvailability(facilityName, bookedDatesStr) {
    const modal = document.getElementById('calendarModal');
    currentFacility = facilityName;
    bookedDatesArray = bookedDatesStr ? bookedDatesStr.split(',') : [];

    currentMonth = today.getMonth();
    currentYear = today.getFullYear();

    renderCalendar();
    modal.classList.remove('hidden');
}
function closeCalendar() {
    document.getElementById('calendarModal').classList.add('hidden');
}

  function renderCalendar() {
    const title = document.getElementById('calendarTitle');
    const grid = document.getElementById('calendarGrid');
    grid.innerHTML = '';
    
    title.textContent = `${new Date(currentYear, currentMonth).toLocaleString('default', { month: 'long' })} ${currentYear}`;
    
    // Disable prev month button if before current month
    const prevBtn = document.getElementById('prevMonthBtn');
    if (currentYear < startYear || (currentYear === startYear && currentMonth <= startMonth)) {
        prevBtn.disabled = true;
    } else {
        prevBtn.disabled = false;
    }

    // First day of the month
    const firstDay = new Date(currentYear, currentMonth, 1).getDay();
    const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

    // Empty slots
    for (let i = 0; i < firstDay; i++) {
        const emptyDiv = document.createElement('div');
        grid.appendChild(emptyDiv);
    }

    // Render days (no red days; all days are selectable; show subtle dot for booked)
    for (let day = 1; day <= daysInMonth; day++) {
        const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
        const isBooked = bookedDatesArray.includes(dateStr);

        const dayDiv = document.createElement('div');
        dayDiv.textContent = day;
        dayDiv.className = 'py-3 rounded-xl text-center cursor-pointer text-sm font-semibold transition-all duration-300 available';
        if (isBooked) {
            const dot = document.createElement('span');
            dot.style.display = 'block';
            dot.style.width = '6px';
            dot.style.height = '6px';
            dot.style.margin = '6px auto 0';
            dot.style.borderRadius = '9999px';
            dot.style.background = '#10b981';
            dayDiv.appendChild(dot);
        }
        grid.appendChild(dayDiv);
    }
}

function prevMonth() {
    if(currentYear > startYear || (currentYear === startYear && currentMonth > startMonth)){
        currentMonth--;
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        }
        renderCalendar();
    }
}

function nextMonth() {
    currentMonth++;
    if (currentMonth > 11) {
        currentMonth = 0;
        currentYear++;
    }
    renderCalendar();
}

// Draggable
const calendarModal = document.getElementById('calendarContainer');
let isDragging = false;
let offsetX, offsetY;

calendarModal.addEventListener('mousedown', function(e) {
    isDragging = true;
    offsetX = e.clientX - calendarModal.offsetLeft;
    offsetY = e.clientY - calendarModal.offsetTop;
    calendarModal.style.cursor = 'grabbing';
});

document.addEventListener('mousemove', function(e) {
    if (isDragging) {
        calendarModal.style.left = `${e.clientX - offsetX}px`;
        calendarModal.style.top = `${e.clientY - offsetY}px`;
        calendarModal.style.position = 'absolute';
    }
});

document.addEventListener('mouseup', function() {
    isDragging = false;
    calendarModal.style.cursor = 'grab';
});

// Combined Search + Category Filter
let selectedCategory = 'All';
let selectedSubBasic = 'all'; // all | sports_equipment | sports_gear | other
let selectedSubAdvanced = 'all'; // all | av | cables | audio | other

function applyFilters() {
    const text = document.getElementById('searchInput').value.toLowerCase();
    const cards = document.querySelectorAll('#equipmentList .equipment-card');

    // Keyword groups to include per main category
    // Basic sub-groups
    const basicSportsEquipmentKeywords = [
        'volleyball', 'badminton', 'table tennis', 'board game'
    ];
    const basicSportsGearKeywords = [
        'ball', 'bat', 'racket'
    ];
    const basicOtherKeywords = [
        'table', 'chair', 'ladder'
    ];
    // Flattened list for Basic (any of the above)
    const basicKeywords = [...basicSportsEquipmentKeywords, ...basicSportsGearKeywords, ...basicOtherKeywords];
    // Advanced sub-groups
    const advAVKeywords = [
        'projector', 'television', 'projector screen', 'monitor'
    ];
    const advCablesKeywords = [
        'hdmi', 'extension cord', 'charging cord'
    ];
    const advAudioKeywords = [
        'microphone', 'speaker', 'headphone'
    ];
    const advOtherKeywords = [
        'table', 'chair', 'ladder'
    ];
    // Flattened list for Advanced
    const advancedKeywords = [...advAVKeywords, ...advCablesKeywords, ...advAudioKeywords, ...advOtherKeywords];

    cards.forEach(card => {
        const name = card.querySelector('h2').textContent.toLowerCase();
        const desc = card.querySelector('p').textContent.toLowerCase();
        const category = (card.getAttribute('data-category') || '').toLowerCase();
        const subcat = (card.getAttribute('data-subcategory') || '').toLowerCase();

        const matchesText = name.includes(text) || desc.includes(text);
        // Check equipment type from database attribute
        const isBasicType = category === 'basic';
        const isAdvancedType = category === 'advanced';

        let matchesCategory = false;
        if (selectedCategory === 'All') {
            matchesCategory = true;
        } else if (selectedCategory === 'Basic') {
            // Only show items that are actually Basic type in the database
            if (!isBasicType) {
                matchesCategory = false;
            } else {
                // Then narrow by selected Basic sub-category
                if (selectedSubBasic === 'all') {
                    matchesCategory = true;
                } else if (selectedSubBasic === 'sports_equipment') {
                    matchesCategory = subcat === 'sports equipment' || basicSportsEquipmentKeywords.some(k => name.includes(k));
                } else if (selectedSubBasic === 'sports_gear') {
                    matchesCategory = subcat === 'sports gear' || basicSportsGearKeywords.some(k => name.includes(k));
                } else if (selectedSubBasic === 'other') {
                    matchesCategory = subcat === 'other equipments' || basicOtherKeywords.some(k => name.includes(k));
                }
            }
        } else if (selectedCategory === 'Advanced') {
            // Only show items that are actually Advanced type in the database
            if (!isAdvancedType) {
                matchesCategory = false;
            } else {
                // Then narrow by selected Advanced sub-category
                if (selectedSubAdvanced === 'all') {
                    matchesCategory = true;
                } else if (selectedSubAdvanced === 'av') {
                    matchesCategory = subcat === 'audio visual equipments' || advAVKeywords.some(k => name.includes(k));
                } else if (selectedSubAdvanced === 'cables') {
                    matchesCategory = subcat === 'cables' || advCablesKeywords.some(k => name.includes(k));
                } else if (selectedSubAdvanced === 'audio') {
                    matchesCategory = subcat === 'audio equipment' || advAudioKeywords.some(k => name.includes(k));
                } else if (selectedSubAdvanced === 'other') {
                    matchesCategory = subcat === 'other equipments' || advOtherKeywords.some(k => name.includes(k));
                }
            }
        }

        card.style.display = (matchesText && matchesCategory) ? 'flex' : 'none';
    });
}

document.getElementById('searchInput').addEventListener('keyup', applyFilters);

function setActiveButton(activeId) {
    const ids = ['filterAll', 'filterBasic', 'filterAdvanced'];
    ids.forEach(id => {
        const btn = document.getElementById(id);
        if (!btn) return;
        if (id === activeId) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });
}

// Helper: reset all filters to default (All)
function resetAllFilters() {
    selectedCategory = 'All';
    selectedSubBasic = 'all';
    selectedSubAdvanced = 'all';
    setActiveButton('filterAll');
    const basicBar = document.getElementById('basicSubFilters');
    const advBar = document.getElementById('advancedSubFilters');
    if (basicBar) basicBar.classList.add('hidden');
    if (advBar) advBar.classList.add('hidden');
}

// Helper: reset Basic sub-filters
function resetBasicSubFilters() {
    selectedSubBasic = 'all';
    setSubActiveButton('subBasicAll');
}

// Helper: reset Advanced sub-filters
function resetAdvancedSubFilters() {
    selectedSubAdvanced = 'all';
    setAdvSubActiveButton('subAdvAll');
}

document.getElementById('filterAll').addEventListener('click', () => {
    resetAllFilters();
    applyFilters();
});

document.getElementById('filterBasic').addEventListener('click', () => {
    selectedCategory = 'Basic';
    resetBasicSubFilters();
    selectedSubAdvanced = 'all';
    setActiveButton('filterBasic');
    const sub = document.getElementById('basicSubFilters');
    if (sub) sub.classList.remove('hidden');
    const subA = document.getElementById('advancedSubFilters');
    if (subA) subA.classList.add('hidden');
    applyFilters();
});

document.getElementById('filterAdvanced').addEventListener('click', () => {
    selectedCategory = 'Advanced';
    resetAdvancedSubFilters();
    selectedSubBasic = 'all';
    setActiveButton('filterAdvanced');
    const sub = document.getElementById('basicSubFilters');
    if (sub) sub.classList.add('hidden');
    const subA = document.getElementById('advancedSubFilters');
    if (subA) subA.classList.remove('hidden');
    applyFilters();
});

// Sub-category buttons for Advanced
function setAdvSubActiveButton(activeId) {
    const ids = ['subAdvAll', 'subAdvAV', 'subAdvCables', 'subAdvAudio', 'subAdvOther'];
    ids.forEach(id => {
        const btn = document.getElementById(id);
        if (!btn) return;
        if (id === activeId) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });
}

const btnAdvAll = document.getElementById('subAdvAll');
const btnAdvAV = document.getElementById('subAdvAV');
const btnAdvCables = document.getElementById('subAdvCables');
const btnAdvAudio = document.getElementById('subAdvAudio');
const btnAdvOther = document.getElementById('subAdvOther');

if (btnAdvAll) btnAdvAll.addEventListener('click', () => {
    selectedSubAdvanced = 'all';
    setAdvSubActiveButton('subAdvAll');
    applyFilters();
});
if (btnAdvAV) btnAdvAV.addEventListener('click', () => {
    selectedSubAdvanced = 'av';
    setAdvSubActiveButton('subAdvAV');
    applyFilters();
});
if (btnAdvCables) btnAdvCables.addEventListener('click', () => {
    selectedSubAdvanced = 'cables';
    setAdvSubActiveButton('subAdvCables');
    applyFilters();
});
if (btnAdvAudio) btnAdvAudio.addEventListener('click', () => {
    selectedSubAdvanced = 'audio';
    setAdvSubActiveButton('subAdvAudio');
    applyFilters();
});
if (btnAdvOther) btnAdvOther.addEventListener('click', () => {
    selectedSubAdvanced = 'other';
    setAdvSubActiveButton('subAdvOther');
    applyFilters();
});

// Sub-category buttons for Basic
function setSubActiveButton(activeId) {
    const ids = ['subBasicAll', 'subBasicSportsEquipment', 'subBasicSportsGear', 'subBasicOther'];
    ids.forEach(id => {
        const btn = document.getElementById(id);
        if (!btn) return;
        if (id === activeId) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });
}

const btnSubAll = document.getElementById('subBasicAll');
const btnSubSE = document.getElementById('subBasicSportsEquipment');
const btnSubSG = document.getElementById('subBasicSportsGear');
const btnSubOther = document.getElementById('subBasicOther');

if (btnSubAll) btnSubAll.addEventListener('click', () => {
    selectedSubBasic = 'all';
    setSubActiveButton('subBasicAll');
    applyFilters();
});
if (btnSubSE) btnSubSE.addEventListener('click', () => {
    selectedSubBasic = 'sports_equipment';
    setSubActiveButton('subBasicSportsEquipment');
    applyFilters();
});
if (btnSubSG) btnSubSG.addEventListener('click', () => {
    selectedSubBasic = 'sports_gear';
    setSubActiveButton('subBasicSportsGear');
    applyFilters();
});
if (btnSubOther) btnSubOther.addEventListener('click', () => {
    selectedSubBasic = 'other';
    setSubActiveButton('subBasicOther');
    applyFilters();
});

function deleteEquipment(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This will permanently delete the equipment.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "functions/delete_equipment.php?id=" + id;
        }
    });
}

// Floating popover for Manage actions
(function(){
    const POPOVER_Z = 9999;
    const BACKDROP_Z = 9998;
    const ANIM_MS = 150;

    function createBackdrop() {
        const el = document.createElement('div');
        el.style.position = 'fixed';
        el.style.inset = '0';
        el.style.background = 'transparent';
        el.style.zIndex = String(BACKDROP_Z);
        el.addEventListener('click', closeAll);
        return el;
    }

    function closeAll() {
        document.querySelectorAll('.floating-popover').forEach(n => n.remove());
        document.querySelectorAll('.floating-backdrop').forEach(n => n.remove());
    }

    function positionAt(trigger, menuEl) {
        const rect = trigger.getBoundingClientRect();
        const menuRect = menuEl.getBoundingClientRect();
        let top = rect.bottom + 8;
        let left = rect.right - menuRect.width;

        const vw = window.innerWidth;
        const vh = window.innerHeight;

        if (left < 8) left = 8;
        if (left + menuRect.width > vw - 8) left = vw - menuRect.width - 8;
        if (top + menuRect.height > vh - 8) top = rect.top - menuRect.height - 8;
        if (top < 8) top = 8;

        menuEl.style.top = `${Math.round(top)}px`;
        menuEl.style.left = `${Math.round(left)}px`;
    }

    function buildMenu(items) {
        const menu = document.createElement('div');
        menu.className = 'floating-popover';
        menu.style.position = 'fixed';
        menu.style.width = '200px';
        menu.style.background = 'white';
        menu.style.border = '1px solid #e5e7eb';
        menu.style.borderRadius = '8px';
        menu.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
        menu.style.zIndex = String(POPOVER_Z);
        menu.style.opacity = '0';
        menu.style.transform = 'scale(0.98)';
        menu.style.transition = `opacity ${ANIM_MS}ms ease, transform ${ANIM_MS}ms ease`;

        items.forEach((it, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.style.width = '100%';
            btn.style.textAlign = 'left';
            btn.style.display = 'flex';
            btn.style.alignItems = 'center';
            btn.style.gap = '8px';
            btn.style.padding = '8px 12px';
            btn.style.fontSize = '14px';
            btn.style.background = 'white';
            btn.style.border = 'none';
            btn.style.cursor = 'pointer';
            btn.addEventListener('mouseenter', () => btn.style.background = '#f9fafb');
            btn.addEventListener('mouseleave', () => btn.style.background = 'white');

            if (idx < items.length - 1) {
                btn.style.borderBottom = '1px solid #f3f4f6';
            }

            const icon = document.createElement('i');
            icon.setAttribute('data-lucide', it.icon || 'circle');
            icon.className = 'w-4 h-4';
            btn.appendChild(icon);

            const span = document.createElement('span');
            span.textContent = it.label;
            if (it.danger) span.style.color = '#B71C1C';
            btn.appendChild(span);

            btn.addEventListener('click', () => {
                closeAll();
                handleAction(it);
            });

            menu.appendChild(btn);
        });

        document.body.appendChild(menu);
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
        requestAnimationFrame(() => {
            menu.style.opacity = '1';
            menu.style.transform = 'scale(1)';
        });
        return menu;
    }

    function handleAction(item) {
        const [a,b,c,d,e] = item.args || [];
        switch(item.action){
            case 'view':
                return viewEquipmentDetails(a,b,c,d,e);
            case 'edit':
                return editEquipment(a,b,c,d,e);
            case 'delete':
                return deleteEquipment(a);
        }
    }

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('.manage-trigger');
        if (!trigger) return;
        e.preventDefault();
        closeAll();

        const config = trigger.getAttribute('data-menu');
        let items = [];
        try { items = JSON.parse(config).items || []; } catch (_) {}

        const menu = buildMenu(items);
        const backdrop = createBackdrop();
        backdrop.className = 'floating-backdrop';
        document.body.appendChild(backdrop);
        positionAt(trigger, menu);
        window.addEventListener('resize', () => positionAt(trigger, menu), { once: true });
        window.addEventListener('scroll', () => closeAll(), { once: true, passive: true });
    });
})();

function viewEquipmentDetails(name, description, qty, available, type){
    Swal.fire({
        title: name,
        html: `<div class="text-left">
                <p><strong>Type:</strong> ${type}</p>
                <p><strong>Quantity:</strong> ${qty}</p>
                <p><strong>Available:</strong> ${available}</p>
                <p class="mt-2"><strong>Description:</strong><br>${description || '—'}</p>
              </div>`,
        icon: 'info',
        confirmButtonText: 'Close'
    });
}

function markDamaged(id, name){
    Swal.fire({
        title: 'Mark Damaged',
        text: `Mark "${name}" as damaged?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes'
    }).then((res)=>{
        if(res.isConfirmed){
            window.location.href = `functions/edit_equipment.php?action=mark_damaged&id=${id}`;
        }
    });
}

function editEquipment(id, name, desc, qty, type) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_description').value = desc;
    document.getElementById('edit_quantity').value = qty;
    document.getElementById('edit_type').value = type;

    document.getElementById('editModal').classList.remove('hidden');
    document.getElementById('editModal').classList.add('flex');
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    document.getElementById('editModal').classList.remove('flex');
}

// Time Slot Modal Variables
let currentItemId = null;
let currentItemType = null;
let currentItemName = '';
let currentTrueAvailable = null;

function getTodayLocalISO() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

// Helper function to get selected date string
function getSelectedDateStr() {
    const datePicker = document.getElementById('slotDatePicker');
    return datePicker ? datePicker.value || getTodayLocalISO() : getTodayLocalISO();
}

function openTimeSlotModal(itemId, itemName, itemType, trueAvailableQty = null) {
    currentItemId = itemId;
    currentItemName = itemName;
    currentItemType = itemType;
    currentTrueAvailable = Number.isFinite(trueAvailableQty) ? trueAvailableQty : null;
    
    const modalNameEl = document.getElementById('modalItemName');
    const datePicker = document.getElementById('slotDatePicker');
    // Always use real-time today's date
    const todayIso = getTodayLocalISO();

    if (modalNameEl) modalNameEl.textContent = itemName;
    if (datePicker) {
        // Always set to today's date (real-time)
        datePicker.value = todayIso;
        datePicker.min = todayIso;
    }
    
    generateTimeSlots();
    loadBookedSlots();
    
    document.getElementById('timeSlotModal').classList.remove('hidden');
}

function closeTimeSlotModal() {
    document.getElementById('timeSlotModal').classList.add('hidden');
    currentItemId = null;
    currentItemType = null;
    currentItemName = '';
    currentTrueAvailable = null;
}

function parseSlotDate(selectedDate, timeLabel) {
    if (!selectedDate) return null;
    const [time, meridian] = timeLabel.split(' ');
    if (!time || !meridian) return null;
    const [hourStr, minuteStr] = time.split(':');
    let hours = parseInt(hourStr, 10);
    const minutes = parseInt(minuteStr, 10);
    if (meridian === 'PM' && hours !== 12) hours += 12;
    if (meridian === 'AM' && hours === 12) hours = 0;
    const hourFmt = String(hours).padStart(2, '0');
    const minFmt = String(minutes).padStart(2, '0');
    return new Date(`${selectedDate}T${hourFmt}:${minFmt}:00`);
}

function slotClassForState(state, isExpired) {
    const classes = ['slot-tile'];
    if (isExpired) {
        classes.push('state-expired');
        return classes.join(' ');
    }
    classes.push(`state-${state}`);
    return classes.join(' ');
}

function slotLabel(time, bookingCount) {
    if (bookingCount > 0) {
        return `${time} (${bookingCount} booked)`;
    }
    return `${time} (Available)`;
}

function generateTimeSlots() {
    const grid = document.getElementById('timeSlotGrid');
    grid.innerHTML = '';
    
    const timeSlots = [
        '7:30 AM', '8:00 AM', '8:30 AM', '9:00 AM', '9:30 AM', '10:00 AM', '10:30 AM', '11:00 AM', '11:30 AM',
        '12:00 PM', '12:30 PM', '1:00 PM', '1:30 PM', '2:00 PM', '2:30 PM', '3:00 PM', '3:30 PM', '4:00 PM', '4:30 PM', '5:00 PM', '5:30 PM'
    ];
    
    const selectedDate = document.getElementById('slotDatePicker').value || getTodayLocalISO();
    const now = new Date();
    
    fetchBookedSlotsForDate(selectedDate, currentItemId, currentItemType).then(data => {
        const slots = Array.isArray(data.slots) ? data.slots : [];
        const stockTotal = typeof data.stock === 'number' ? data.stock : 0;
        const byTime = Object.fromEntries(slots.map(s => [s.time, s]));

        timeSlots.forEach((time) => {
            const slotBase = byTime[time] || null;
            // Get slot-specific booking count (number of distinct bookings)
            const bookingCount = Math.max(0, slotBase && typeof slotBase.user_count === 'number' ? slotBase.user_count : 0);
            const rawBooked = Math.max(0, slotBase && typeof slotBase.booked === 'number' ? slotBase.booked : 0);
            const slotStock = slotBase && typeof slotBase.stock === 'number' ? slotBase.stock : stockTotal;
            
            // Determine state based on booked quantity (for color coding)
            // Green (available): booked = 0
            // Yellow (partial): 0 < booked < stock
            // Red (full): booked >= stock (all units are booked)
            let state = 'available';
            if (rawBooked === 0) {
                state = 'available'; // No bookings
            } else if (rawBooked >= slotStock) {
                state = 'full'; // Fully booked - all stock is reserved
            } else {
                state = 'partial'; // Partially booked - some stock available
            }
            
            const slotDate = parseSlotDate(selectedDate, time);
            const isExpired = slotDate ? slotDate.getTime() < now.getTime() : false;

            const slotDiv = document.createElement('div');
            slotDiv.className = slotClassForState(state, isExpired);
            slotDiv.classList.add('time-slot');
            slotDiv.textContent = slotLabel(time, bookingCount);
            slotDiv.setAttribute('data-slot', time);
            slotDiv.setAttribute('data-item-id', currentItemId);
            slotDiv.setAttribute('data-expired', isExpired ? 'true' : 'false');
            
            // Set cursor and tooltip for expired slots
            if (isExpired) {
                slotDiv.style.cursor = 'not-allowed';
                slotDiv.title = 'Expired slot';
            } else {
                slotDiv.style.cursor = 'pointer';
            }
            
            grid.appendChild(slotDiv);
        });
    }).catch(()=>{
        timeSlots.forEach((time)=>{
            const slotDate = parseSlotDate(selectedDate, time);
            const isExpired = slotDate ? slotDate.getTime() < now.getTime() : false;
            
            const slotDiv = document.createElement('div');
            slotDiv.className = slotClassForState('available', isExpired);
            slotDiv.classList.add('time-slot');
            slotDiv.textContent = `${time} (Available)`;
            slotDiv.setAttribute('data-slot', time);
            slotDiv.setAttribute('data-item-id', currentItemId);
            slotDiv.setAttribute('data-expired', isExpired ? 'true' : 'false');
            
            // Set cursor and tooltip for expired slots
            if (isExpired) {
                slotDiv.style.cursor = 'not-allowed';
                slotDiv.title = 'Expired slot';
            } else {
                slotDiv.style.cursor = 'pointer';
            }
            
            grid.appendChild(slotDiv);
        });
    });
    
    // Bind click listeners after rendering
    bindSlotClicks();
}

// Bind click listener using delegation
function bindSlotClicks() {
    const container = document.getElementById('timeSlotGrid');
    if (!container) return;
    
    // Remove existing listener if any
    if (container._slotClickHandler) {
        container.removeEventListener('click', container._slotClickHandler);
    }
    
    // Create and store handler
    container._slotClickHandler = function(e) {
        const slotDiv = e.target.closest('.time-slot');
        if (!slotDiv) return;
        
        // Prevent clicks on expired slots
        const isExpired = slotDiv.getAttribute('data-expired') === 'true';
        if (isExpired) {
            e.preventDefault();
            e.stopPropagation();
            return;
        }
        
        const slotTime = slotDiv.getAttribute('data-slot');
        const itemId = slotDiv.getAttribute('data-item-id');
        
        if (!slotTime || !itemId) return;
        
        e.preventDefault();
        e.stopPropagation();
        openBookingDetailModal(slotTime, itemId);
    };
    
    // Add new listener
    container.addEventListener('click', container._slotClickHandler);
}

// Normalize time from "7:30 AM" format to "07:30" (24-hour format)
function normalizeTime(slotTime) {
    if (!slotTime) return '';
    
    // If already in 24-hour format (HH:MM), return as is
    if (/^\d{2}:\d{2}$/.test(slotTime)) {
        return slotTime;
    }
    
    // Parse "7:30 AM" or "07:30 AM" format
    const [time, meridian] = slotTime.split(' ');
    if (!time || !meridian) return slotTime; // Return original if format is unexpected
    
    let [hour, minute] = time.split(':').map(Number);
    
    // Handle AM/PM conversion
    if (meridian === 'PM' && hour < 12) {
        hour += 12;
    }
    if (meridian === 'AM' && hour === 12) {
        hour = 0;
    }
    
    // Return in HH:MM format
    return `${hour.toString().padStart(2, '0')}:${minute.toString().padStart(2, '0')}`;
}

// Global state for booking modal
let bookingModalState = {
    slotTime: null,
    date: null,
    itemId: null,
    allBookings: [],
    isShowingAll: false,
    currentFilter: 'all'
};

// Filter functions
function applyBookingFilters(bookings) {
    if (!bookings || bookings.length === 0) return [];
    
    if (bookingModalState.currentFilter === 'walk-in') {
        return bookings.filter(b => b.booking_type === 'Walk-in');
    }
    if (bookingModalState.currentFilter === 'approved') {
        return bookings.filter(b => b.status === 'Approved');
    }
    return bookings;
}

function setBookingFilter(type) {
    bookingModalState.currentFilter = type;
    // Re-render modal with updated filter
    if (bookingModalState.slotTime && bookingModalState.itemId) {
        renderBookingDetailModal(
            bookingModalState.slotTime,
            bookingModalState.date,
            bookingModalState.allBookings,
            bookingModalState.itemId,
            null,
            null,
            bookingModalState.isShowingAll
        );
    }
}

// Fetch and display booking details for clicked slot
function openBookingDetailModal(slotTime, itemId) {
    const selectedDateStr = getSelectedDateStr();
    
    if (!slotTime || !itemId) {
        console.error('Invalid slot time or item ID');
        return;
    }
    
    // Hide View Booking modal
    const viewBookingModal = document.getElementById('timeSlotModal');
    if (viewBookingModal) {
        viewBookingModal.classList.add('hidden');
    }
    
    // Normalize slot time to 24-hour format before sending to backend
    const normalizedSlot = normalizeTime(slotTime);
    
    // Reset filter state
    bookingModalState.currentFilter = 'all';
    
    // Fetch bookings from API for the specific slot ONLY - don't fetch all bookings if slot is empty
    fetch(`functions/get_slot_bookings.php?date=${encodeURIComponent(selectedDateStr)}&item_id=${itemId}&type=equipment&slot_time=${encodeURIComponent(normalizedSlot)}`)
        .then(res => res.json())
        .then(data => {
            const slotBookings = data.bookings || [];
            
            // Don't change the date picker - keep it at today's date (real-time)
            // The bookings table will show bookings with their actual dates (d1/d2), but the date picker stays at today
            
            // Always show only bookings for the selected slot, even if empty
            bookingModalState.slotTime = slotTime;
            bookingModalState.date = selectedDateStr;
            bookingModalState.itemId = itemId;
            bookingModalState.allBookings = slotBookings;
            bookingModalState.isShowingAll = false;
            renderBookingDetailModal(slotTime, selectedDateStr, slotBookings, itemId, data.debug, normalizedSlot, false);
        })
        .catch(err => {
            console.error('Error fetching slot bookings:', err);
            bookingModalState.slotTime = slotTime;
            bookingModalState.date = selectedDateStr;
            bookingModalState.itemId = itemId;
            bookingModalState.allBookings = [];
            bookingModalState.isShowingAll = false;
            renderBookingDetailModal(slotTime, selectedDateStr, [], itemId, null, normalizedSlot, false);
        });
}

// Render the booking detail modal (read-only)
function renderBookingDetailModal(slotTime, date, bookings, itemId, debugInfo = null, normalizedSlot = null, isShowingAll = false) {
    // Remove existing modal if any
    const existingModal = document.querySelector('.booking-detail-modal-overlay');
    if (existingModal) {
        existingModal.remove();
    }
    
    const modal = document.createElement('div');
    modal.className = 'booking-detail-modal-overlay fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center';
    modal.style.zIndex = '9999';
    modal.onclick = function(e) {
        if (e.target === modal) {
            closeBookingDetailModal(itemId, date);
        }
    };
    
    // Filter overlapping bookings: if walk-in bookings exist for this slot, show only walk-in bookings
    // This prevents double display of walk-in and approved bookings for the same time slot
    // Applies to all equipment types and IDs
    let bookingsToShow = bookings;
    if (!isShowingAll && bookings && bookings.length > 0) {
        // First, filter out Returned bookings
        const activeBookings = bookings.filter(b => b.status !== 'Returned');
        
        // Check if walk-in bookings exist in the active bookings
        const hasWalkIn = activeBookings.some(b => b.booking_type === 'Walk-in');
        
        // If walk-in bookings exist, filter to show only walk-in bookings
        if (hasWalkIn) {
            bookingsToShow = activeBookings.filter(b => b.booking_type === 'Walk-in');
        } else {
            // If no walk-ins, show active bookings (excluding Returned)
            bookingsToShow = activeBookings;
        }
    } else if (isShowingAll && bookings && bookings.length > 0) {
        // For "all bookings" view, also filter out Returned bookings
        bookingsToShow = bookings.filter(b => b.status !== 'Returned');
    }
    
    // Apply filters
    const filteredBookings = applyBookingFilters(bookingsToShow);
    
    // Debug information section removed for production
    
    // Filter buttons
    const allFilterClass = bookingModalState.currentFilter === 'all' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300';
    const walkinFilterClass = bookingModalState.currentFilter === 'walk-in' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300';
    const approvedFilterClass = bookingModalState.currentFilter === 'approved' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300';
    
    const filterButtons = `
        <div class="mb-4 flex gap-2">
            <button onclick="setBookingFilter('all')" class="px-4 py-2 rounded-lg transition-colors font-medium ${allFilterClass}">
                All (${bookingsToShow.length})
            </button>
            <button onclick="setBookingFilter('walk-in')" class="px-4 py-2 rounded-lg transition-colors font-medium ${walkinFilterClass}">
                Walk-ins (${bookingsToShow.filter(b => b.booking_type === 'Walk-in').length})
            </button>
            <button onclick="setBookingFilter('approved')" class="px-4 py-2 rounded-lg transition-colors font-medium ${approvedFilterClass}">
                Approved (${bookingsToShow.filter(b => b.status === 'Approved').length})
            </button>
        </div>
    `;
    
    // Fallback message
    const fallbackMessage = isShowingAll && bookingsToShow.length > 0 
        ? '<p class="text-center text-amber-600 mb-4 bg-amber-50 p-3 rounded-lg border border-amber-200"><strong>No bookings for this slot.</strong> Showing all bookings for the day:</p>'
        : '';
    
    const bookingContent = filteredBookings.length === 0 
        ? '<p class="text-center text-gray-500">No bookings match the selected filter.</p>'
        : filteredBookings.map(b => {
            const role = b.role || 'N/A';
            const department = b.department || 'N/A';
            const booking_type = b.booking_type || (b.status === 'Walk-in' ? 'Walk-in' : 'Online');
            const status = b.status || 'Unknown';
            const quantity = b.quantity || 1;
            const start_time = b.start_time || 'N/A';
            const end_time = b.end_time || 'N/A';
            const d1 = b.d1 || '';
            const d2 = b.d2 || '';
            const dateRange = d1 ? (d2 && d2 !== d1 ? `${d1} to ${d2}` : d1) : 'N/A';
            const item_name = b.item_name || currentItemName || 'Equipment';
            const purpose = b.purpose || 'N/A';
            const user_name = b.user_name || 'Unknown User';
            
            return `
                <div class="p-5 rounded-xl bg-gray-50 border border-gray-200 mb-4">
                    <h3 class="font-semibold text-gray-800 mb-4 text-lg border-b border-gray-300 pb-2">${user_name}</h3>
                    
                    <div class="space-y-3 text-sm">
                        <div>
                            <h4 class="font-semibold text-gray-700 mb-2 text-base">Requester Info</h4>
                            <div class="pl-2 space-y-1">
                                <p><strong>Name:</strong> <span class="text-gray-700">${user_name}</span></p>
                                <p><strong>Role:</strong> <span class="text-gray-700">${role}</span></p>
                                <p><strong>Department:</strong> <span class="text-gray-700">${department}</span></p>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <h4 class="font-semibold text-gray-700 mb-2 text-base">Booking Info</h4>
                            <div class="pl-2 space-y-1">
                                <p><strong>Type:</strong> <span class="text-gray-700">${booking_type}</span></p>
                                <p><strong>Status:</strong> <span class="text-gray-700">${status}</span></p>
                                <p><strong>Quantity:</strong> <span class="text-gray-700">${quantity}</span></p>
                                <p><strong>Time:</strong> <span class="text-gray-700">${start_time} – ${end_time}</span></p>
                                <p><strong>Date:</strong> <span class="text-gray-700">${dateRange}</span></p>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <h4 class="font-semibold text-gray-700 mb-2 text-base">Equipment Details</h4>
                            <div class="pl-2 space-y-1">
                                <p><strong>Item:</strong> <span class="text-gray-700">${item_name}</span></p>
                                <p><strong>Purpose:</strong> <span class="text-gray-700">${purpose}</span></p>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    
    modal.innerHTML = `
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl p-8 relative" onclick="event.stopPropagation()">
            <button onclick="closeBookingDetailModal('${itemId}', '${date}')" class="absolute top-6 right-6 text-gray-400 hover:text-gray-600 p-2 rounded-full hover:bg-gray-100 transition-colors">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-800 mb-2">Bookings for ${slotTime}</h2>
                <p class="text-gray-600">${date}</p>
            </div>
            ${filterButtons}
            ${fallbackMessage}
            <div class="max-h-96 overflow-y-auto">
                ${bookingContent}
            </div>
            <div class="mt-6 flex justify-end">
                <button onclick="closeBookingDetailModal('${itemId}', '${date}')" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-6 py-2 rounded-lg transition-colors font-medium">Return</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Initialize Lucide icons if available
    if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
        lucide.createIcons();
    }
}

// Close booking detail modal and restore View Booking modal
function closeBookingDetailModal(itemId, date) {
    // Remove booking detail modal
    const bookingModal = document.querySelector('.booking-detail-modal-overlay');
    if (bookingModal) {
        bookingModal.remove();
    }
    
    // Restore View Booking modal
    const viewBookingModal = document.getElementById('timeSlotModal');
    if (viewBookingModal) {
        viewBookingModal.classList.remove('hidden');
    }
    
    // Re-render time slots to restore user booking counts
    // Use provided itemId or fall back to currentItemId
    const targetItemId = itemId || currentItemId;
    if (targetItemId && currentItemType) {
        generateTimeSlots();
    }
}

// Fetch booked slots for a specific date and item
async function fetchBookedSlotsForDate(date, itemId, itemType) {
    try {
        const response = await fetch(`functions/get_booked_slots.php?date=${date}&item_id=${itemId}&type=${itemType}`);
        const data = await response.json();
        return data; // return full payload including slots
    } catch (error) {
        console.error('Error fetching booked slots:', error);
        return {booked_slots:[], slots:[]};
    }
}

// Remove selectTimeSlot function since this is now read-only

function loadBookedSlots() {
    const tableBody = document.getElementById('bookedSlotsTable');
    const eventBody = document.getElementById('eventSlotsTable');
    tableBody.innerHTML = '';
    if (eventBody) eventBody.innerHTML = '';
    
    // Fetch actual booked slots for the current item (only upcoming/ongoing)
    fetchUpcomingBookedSlots(currentItemId, currentItemType).then(bookedSlots => {
        if (bookedSlots.length === 0) {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td colspan="3" class="px-3 py-4 text-center text-gray-500">No upcoming bookings</td>
            `;
            tableBody.appendChild(row);
            return;
        }
        
        bookedSlots.forEach(slot => {
            const row = document.createElement('tr');
            row.className = 'border-b border-gray-200';
            
            // Format status with appropriate colors
            let statusClass = 'bg-blue-100 text-blue-700';
            if (slot.status === 'Approved') statusClass = 'bg-green-100 text-green-700';
            if (slot.status === 'Pending') statusClass = 'bg-yellow-100 text-yellow-700';
            if (slot.status === 'Ongoing') statusClass = 'bg-purple-100 text-purple-700';
            if (slot.status === 'Event') statusClass = 'bg-orange-100 text-orange-700';
            
            row.innerHTML = `
                <td class="px-3 py-2">${slot.date}</td>
                <td class="px-3 py-2">${slot.time}</td>
                <td class="px-3 py-2"><span class="px-2 py-1 ${statusClass} rounded-full text-xs">${slot.status}${slot.is_event && slot.event_state ? ' - ' + slot.event_state : ''}</span></td>
            `;
            if (slot.is_event && eventBody) {
                eventBody.appendChild(row);
            } else {
                tableBody.appendChild(row);
            }
        });
    });
}

// Fetch upcoming booked slots for a specific item
async function fetchUpcomingBookedSlots(itemId, itemType) {
    try {
        const response = await fetch(`functions/get_upcoming_bookings.php?item_id=${itemId}&type=${itemType}`);
        const data = await response.json();
        return data.bookings || [];
    } catch (error) {
        console.error('Error fetching upcoming bookings:', error);
        return [];
    }
}

// Date picker change event
document.addEventListener('DOMContentLoaded', function() {
    const datePicker = document.getElementById('slotDatePicker');
    if (datePicker) {
        // Ensure date picker always starts with today's date (real-time) when page loads
        const todayStr = getTodayLocalISO();
        datePicker.value = todayStr;
        datePicker.setAttribute('min', todayStr);
        
        datePicker.addEventListener('change', function() {
            generateTimeSlots();
            // Note: equipment doesn't have loadBookedSlots, but if it did, call it here
        });
    }
});
</script>

<?php if (isset($_SESSION['success'])): ?>
<script>
Swal.fire({
    toast: true,
    icon: 'success',
    title: '<?= $_SESSION['success'] ?>',
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['success']); endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<script>
Swal.fire({
    toast: true,
    icon: 'error',
    title: '<?= $_SESSION['error'] ?>',
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['error']); endif; ?>

</main>
</div>
</body>
</html>
