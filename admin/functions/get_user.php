<?php
require_once '../../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'User ID is required.']);
    exit();
}

$id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT id, fname, mname, lname, username, email, role, department, grade_level, program FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'User not found.']);
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

echo json_encode(['success' => true, 'data' => $user]);
?>