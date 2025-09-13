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
    f.image,
    COALESCE(GROUP_CONCAT(DATE_FORMAT(b.booking_date, '%Y-%m-%d') SEPARATOR ','), '') AS booked_dates
FROM facilities f
LEFT JOIN facility_bookings b 
    ON f.id = b.facility_id AND b.status = 'Approved'
WHERE f.name LIKE ? OR f.description LIKE ?
GROUP BY f.id, f.name, f.description, f.capacity, f.floor, f.image
ORDER BY f.name ASC
";

$stmt = $conn->prepare($sql);
$search = "%$q%";
$stmt->bind_param("ss", $search, $search);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        ?>
        <div class="bg-white rounded-2xl shadow-md hover:shadow-xl transform hover:-translate-y-1 transition-all duration-300 flex flex-col overflow-hidden">
          
          <!-- Image -->
          <div class="relative h-52">
            <img src="uploads/<?= htmlspecialchars($row['image']) ?>" 
                 alt="<?= htmlspecialchars($row['name']) ?>" 
                 class="w-full h-full object-cover">
            <span class="absolute bottom-2 right-2 bg-green-600 text-white text-xs font-semibold px-3 py-1 rounded-full shadow">
              Capacity: <?= $row['capacity'] ?>
            </span>
          </div>
          
          <!-- Content -->
          <div class="p-5 flex-1 flex flex-col">
            <h2 class="text-lg font-bold text-gray-800 truncate"><?= htmlspecialchars($row['name']) ?></h2>
            <p class="text-gray-500 text-sm mt-1">Floor: <?= htmlspecialchars($row['floor']) ?></p>
            <p class="text-gray-600 text-sm mt-2 line-clamp-3"><?= htmlspecialchars($row['description']) ?></p>
            
            <!-- Action Buttons -->
            <div class="mt-4 flex items-center justify-between">
              <div class="flex gap-2 w-full">
                <button class="flex-1 flex items-center justify-center gap-1 px-3 py-2 bg-green-600 text-white rounded-lg text-sm hover:bg-green-700 transition"
                        onclick="viewAvailability('<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['booked_dates'], ENT_QUOTES) ?>')">
                  <i data-lucide="calendar" class="w-4 h-4"></i> View
                </button>
                <button class="flex-1 flex items-center justify-center gap-1 px-3 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700 transition"
                        onclick="openEditModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>', <?= $row['capacity'] ?>, '<?= htmlspecialchars($row['image'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['floor'], ENT_QUOTES) ?>')">
                  <i data-lucide="edit-3" class="w-4 h-4"></i> Edit
                </button>
                <button class="flex-1 flex items-center justify-center gap-1 px-3 py-2 bg-red-600 text-white rounded-lg text-sm hover:bg-red-700 transition"
                        onclick="confirmDelete(<?= $row['id'] ?>)">
                  <i data-lucide="trash-2" class="w-4 h-4"></i> Delete
                </button>
              </div>
            </div>
          </div>
        </div>
        <?php
    }
} else {
    echo "<p class='text-gray-500 col-span-full text-center'>No facilities found.</p>";
}
