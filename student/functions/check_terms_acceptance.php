<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['accepted' => false]);
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT terms_accepted, terms_version FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Check if user has accepted terms (current version is v1.0)
$accepted = ($user['terms_accepted'] == 1 && ($user['terms_version'] === 'v1.0' || $user['terms_version'] === null));

echo json_encode(['accepted' => $accepted]);

