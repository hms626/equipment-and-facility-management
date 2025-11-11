<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

// simple admin check
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$user_id = isset($data['user_id']) ? intval($data['user_id']) : 0;

if ($user_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user id']);
    exit;
}

// generate a random 8-char temporary password (letters + digits)
function gen_temp_pw($len = 8){
    $chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789'; // avoid ambiguous chars
    $out = '';
    $max = strlen($chars) - 1;
    for ($i=0;$i<$len;$i++){
        $out .= $chars[random_int(0, $max)];
    }
    return $out;
}

$temp = gen_temp_pw(8);
$hash = password_hash($temp, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password=?, password_changed_at = NOW() WHERE id = ? LIMIT 1");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'DB prepare failed']);
    exit;
}
$stmt->bind_param('si', $hash, $user_id);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'DB update failed: ' . $stmt->error]);
    exit;
}

echo json_encode(['success' => true, 'temp_password' => $temp, 'message' => 'Temporary password generated']);
exit;
?>
