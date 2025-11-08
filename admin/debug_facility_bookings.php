<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die('Unauthorized');
}

// Get all recent facility bookings with full details
$query = "
    SELECT 
        fb.id,
        fb.user_id,
        fb.facility_id,
        fb.faculty_id,
        fb.from_date,
        fb.to_date,
        fb.start_time,
        fb.end_time,
        fb.status,
        fb.faculty_approved,
        fb.purpose,
        fb.created_at,
        u.username AS user_username,
        f.name AS facility_name,
        fu.username AS faculty_username
    FROM facility_bookings fb
    JOIN users u ON fb.user_id = u.id
    JOIN facilities f ON fb.facility_id = f.id
    LEFT JOIN users fu ON fb.faculty_id = fu.id
    ORDER BY fb.created_at DESC
    LIMIT 20
";

$result = $conn->query($query);

echo "<h2>Recent Facility Bookings (Last 20)</h2>";
echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr style='background: #ccc;'>
    <th>ID</th>
    <th>User</th>
    <th>Facility</th>
    <th>Faculty ID</th>
    <th>Faculty User</th>
    <th>Status</th>
    <th>Faculty Approved</th>
    <th>Date</th>
    <th>Time</th>
    <th>Created At</th>
</tr>";

while ($row = $result->fetch_assoc()) {
    $statusClass = strtolower($row['status']) === 'pending' ? 'color: green; font-weight: bold;' : '';
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['user_username']}</td>";
    echo "<td>{$row['facility_name']}</td>";
    echo "<td>" . ($row['faculty_id'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['faculty_username'] ?? 'NULL') . "</td>";
    echo "<td style='{$statusClass}'>{$row['status']}</td>";
    echo "<td>" . ($row['faculty_approved'] ?? 'NULL') . "</td>";
    echo "<td>{$row['from_date']}</td>";
    echo "<td>{$row['start_time']} - {$row['end_time']}</td>";
    echo "<td>{$row['created_at']}</td>";
    echo "</tr>";
}

echo "</table>";

// Check pending count
$pendingQuery = "SELECT COUNT(*) as count FROM facility_bookings WHERE status = 'Pending'";
$pendingResult = $conn->query($pendingQuery);
$pendingRow = $pendingResult->fetch_assoc();
echo "<p><strong>Total Pending Bookings:</strong> {$pendingRow['count']}</p>";

// Check by faculty
if (isset($_GET['faculty_id'])) {
    $facultyId = intval($_GET['faculty_id']);
    $facultyQuery = "
        SELECT COUNT(*) as count 
        FROM facility_bookings 
        WHERE faculty_id = ? AND status = 'Pending' AND (faculty_approved IS NULL OR faculty_approved = '' OR LOWER(faculty_approved) IN ('no','pending'))
    ";
    $facultyStmt = $conn->prepare($facultyQuery);
    $facultyStmt->bind_param('i', $facultyId);
    $facultyStmt->execute();
    $facultyResult = $facultyStmt->get_result();
    $facultyRow = $facultyResult->fetch_assoc();
    echo "<p><strong>Pending Bookings for Faculty ID {$facultyId} (matching approval query):</strong> {$facultyRow['count']}</p>";
    
    // Also show the exact query
    $facultyQuery2 = "
        SELECT id, status, faculty_id, faculty_approved, from_date 
        FROM facility_bookings 
        WHERE faculty_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ";
    $facultyStmt2 = $conn->prepare($facultyQuery2);
    $facultyStmt2->bind_param('i', $facultyId);
    $facultyStmt2->execute();
    $facultyResult2 = $facultyStmt2->get_result();
    echo "<h3>All Recent Bookings for Faculty ID {$facultyId}:</h3>";
    echo "<table border='1' cellpadding='5'><tr><th>ID</th><th>Status</th><th>Faculty ID</th><th>Faculty Approved</th><th>Date</th></tr>";
    while ($row2 = $facultyResult2->fetch_assoc()) {
        echo "<tr><td>{$row2['id']}</td><td>{$row2['status']}</td><td>{$row2['faculty_id']}</td><td>{$row2['faculty_approved']}</td><td>{$row2['from_date']}</td></tr>";
    }
    echo "</table>";
    $facultyStmt2->close();
    $facultyStmt->close();
}

$conn->close();
?>
