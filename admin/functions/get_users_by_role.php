<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_GET['role'])) {
    echo json_encode([]);
    exit();
}

$role = $_GET['role'];

// Validate role
if (!in_array($role, ['student', 'faculty'])) {
    echo json_encode([]);
    exit();
}

$stmt = $conn->prepare("SELECT id, username, fname, lname, department FROM users WHERE role = ? AND account_status = 'active' ORDER BY fname, lname");
$stmt->bind_param("s", $role);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

echo json_encode($users);
$stmt->close();
$conn->close();
?>
