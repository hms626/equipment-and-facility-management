<?php
// Set headers first
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

// Error reporting (log errors but don't display to user)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../../includes/db_connect.php';

// Log request for debugging
error_log("get_users_by_role.php called - Role: " . ($_GET['role'] ?? 'not set') . ", REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'unknown'));

if (!isset($_GET['role'])) {
    error_log("get_users_by_role.php - No role parameter");
    echo json_encode([]);
    exit();
}

$role = trim($_GET['role']);

// Validate role
if (!in_array($role, ['student', 'faculty'])) {
    error_log("get_users_by_role.php - Invalid role: " . $role);
    echo json_encode([]);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT id, username, fname, lname, department FROM users WHERE role = ? AND account_status = 'active' ORDER BY fname, lname");
    if (!$stmt) {
        error_log("get_users_by_role.php - Prepare failed: " . $conn->error);
        echo json_encode(['error' => 'Database error']);
        exit();
    }
    
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $result = $stmt->get_result();

    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    
    error_log("get_users_by_role.php - Found " . count($users) . " users for role: " . $role);
    
    echo json_encode($users);
    $stmt->close();
} catch (Exception $e) {
    error_log("get_users_by_role.php - Exception: " . $e->getMessage());
    echo json_encode(['error' => 'Database error']);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
