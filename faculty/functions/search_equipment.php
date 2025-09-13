<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    echo json_encode([]);
    exit();
}

// Fetch search term from GET
$searchTerm = $_GET['search'] ?? '';

// Prepare query
$sql = "
SELECT 
    e.id,
    e.name,
    e.description,
    e.quantity,
    e.image,
    COALESCE(SUM(CASE WHEN b.status='Approved' THEN b.quantity ELSE 0 END), 0) AS booked_quantity,
    MAX(b.booking_date) AS booking_date,
    MAX(b.from_date) AS from_date,
    MAX(b.to_date) AS to_date
FROM equipment e
LEFT JOIN equipment_bookings b ON e.id = b.equipment_id
";

$params = [];
$types = '';
if (!empty($searchTerm)) {
    $sql .= " WHERE e.name LIKE ? OR e.description LIKE ? ";
    $params[] = "%$searchTerm%";
    $params[] = "%$searchTerm%";
    $types = "ss";
}

$sql .= " GROUP BY e.id, e.name, e.description, e.quantity, e.image
          ORDER BY e.name ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $row['name'] = htmlspecialchars($row['name'], ENT_QUOTES);
    $row['description'] = htmlspecialchars($row['description'], ENT_QUOTES);
    $data[] = $row;
}

echo json_encode($data);
?>
