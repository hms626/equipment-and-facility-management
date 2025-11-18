<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

// Prepare SQL with search filter
$sql = "
SELECT 
    f.id, 
    f.name, 
    f.description, 
    f.capacity, 
    f.floor,
    f.type AS facility_type,
    f.image,
    COALESCE(GROUP_CONCAT(DISTINCT dates.booking_date SEPARATOR ','), '') AS booked_dates
FROM facilities f
LEFT JOIN (
    SELECT DISTINCT b.facility_id, DATE_FORMAT(b.from_date, '%Y-%m-%d') AS booking_date
    FROM facility_bookings b
    WHERE b.status IN ('Approved', 'Pending')
    UNION
    SELECT DISTINCT wb.item_id AS facility_id, DATE_FORMAT(wb.from_date, '%Y-%m-%d') AS booking_date
    FROM walkin_bookings wb
    WHERE wb.booking_type = 'facility' AND wb.status = 'Walk-in'
) dates ON f.id = dates.facility_id
WHERE f.name LIKE ? OR f.description LIKE ?
GROUP BY f.id, f.name, f.description, f.capacity, f.floor, f.type, f.image
ORDER BY f.name ASC
";

$stmt = $conn->prepare($sql);
$search = "%$q%";
$stmt->bind_param("ss", $search, $search);
$stmt->execute();
$result = $stmt->get_result();

<?php
// Helper function to get facility category
function getFacilityCategory($name) {
    $nameLower = strtolower($name);
    if (strpos($nameLower, 'gym') !== false || strpos($nameLower, 'sports') !== false || strpos($nameLower, 'court') !== false) {
        return 'outdoor';
    } elseif (strpos($nameLower, 'lab') !== false || strpos($nameLower, 'library') !== false || strpos($nameLower, 'classroom') !== false) {
        return 'indoor';
    }
    return 'special';
}

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Get facility type from query result
        $facilityType = $row['facility_type'] ?? 'Basic';
        
        // Modern badge styling by type
        $typeClass = ($facilityType === 'Advanced') 
            ? 'gradient-accent text-white' 
            : 'gradient-bg text-white';
        $category = getFacilityCategory($row['name']);
        $today = date('Y-m-d');
        $isBookedToday = ($row['booked_dates'] && strpos($row['booked_dates'], $today) !== false);
        ?>
        <div class="bg-white dm-card rounded-3xl shadow-lg hover:shadow-2xl transform hover:-translate-y-1 transition-all duration-300 flex flex-col overflow-hidden border border-gray-200" data-category="<?= htmlspecialchars($category) ?>">
          
          <!-- Image -->
          <div class="relative h-56">
            <img src="uploads/<?= htmlspecialchars($row['image']) ?>" 
                 alt="<?= htmlspecialchars($row['name']) ?>" 
                 class="w-full h-full object-cover rounded-t-3xl">
            <div class="absolute top-3 left-3 bg-white bg-opacity-80 text-gray-800 text-xs font-semibold px-2 py-1 rounded-full shadow">
              Floor: <?= htmlspecialchars($row['floor']) ?>
            </div>
            <div class="absolute top-3 right-3 <?= $typeClass ?> text-xs font-semibold px-2 py-1 rounded-full shadow backdrop-blur-sm">
              <?= ucfirst(htmlspecialchars($facilityType)) ?>
            </div>
            <div class="absolute bottom-3 right-3 bg-green-600 text-white text-xs font-semibold px-3 py-1 rounded-full shadow">Capacity: <?= $row['capacity'] ?></div>
            <div class="absolute bottom-3 left-3 <?= $isBookedToday ? 'bg-red-600' : 'bg-green-600' ?> text-white text-xs font-semibold px-3 py-1 rounded-full shadow">
              <?= $isBookedToday ? 'Booked Today' : 'Available Today' ?>
            </div>
          </div>
          
          <!-- Content -->
          <div class="p-5 flex-1 flex flex-col">
            <h2 class="text-xl font-bold text-gray-800 dm-text mb-2 truncate"><?= htmlspecialchars($row['name']) ?></h2>
            <p class="text-gray-600 dm-muted text-sm mb-3 line-clamp-4"><?= htmlspecialchars($row['description']) ?></p>

            <!-- Action Buttons -->
            <div class="mt-auto flex flex-col sm:flex-row gap-2 relative">
              <button class="flex-1 flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-sm text-white"
                      style="background-color:#2563eb;"
                      onclick="openTimeSlotModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>', 'facility')">
                <i data-lucide="clock" class="w-4 h-4"></i> View Booking
              </button>

              <!-- Manage Dropdown -->
              <div class="flex-1" style="position: relative;">
                <button class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-sm text-white manage-trigger"
                        style="background-color:#E65100;"
                        data-menu='{"items":[
                          {"label":"View Details","icon":"info","action":"view_fac","args":["<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>","<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>",<?= (int)$row['capacity'] ?>,"<?= htmlspecialchars($row['floor'], ENT_QUOTES) ?>","<?= htmlspecialchars($facilityType, ENT_QUOTES) ?>"]},
                          {"label":"Edit","icon":"edit-3","action":"edit_fac","args":[<?= $row['id'] ?>,"<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>","<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>",<?= $row['capacity'] ?>,"<?= htmlspecialchars($row['image'], ENT_QUOTES) ?>","<?= htmlspecialchars($row['floor'], ENT_QUOTES) ?>","<?= htmlspecialchars($facilityType, ENT_QUOTES) ?>"]},
                          {"label":"Maintenance Mode","icon":"wrench","action":"maint","args":[<?= $row['id'] ?>,"<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"]},
                          {"label":"Delete","icon":"trash-2","action":"del_fac","args":[<?= $row['id'] ?>],"danger":true}
                        ]}'>
                  <i data-lucide="settings" class="w-4 h-4"></i> Manage ▼
                </button>
              </div>
            </div>
          </div>

        </div>
        <?php
    }
} else {
    echo "<p class='text-gray-500 col-span-full text-center py-8'>No facilities found.</p>";
}
