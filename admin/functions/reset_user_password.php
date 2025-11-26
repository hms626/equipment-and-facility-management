<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/email_functions.php';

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

// Get user info
$userStmt = $conn->prepare("SELECT username, email, CONCAT(fname, ' ', COALESCE(mname, ''), ' ', lname) AS fullname FROM users WHERE id = ? LIMIT 1");
$userStmt->bind_param('i', $user_id);
$userStmt->execute();
$userResult = $userStmt->get_result();
if ($userResult->num_rows === 0) {
    $userStmt->close();
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}
$user = $userResult->fetch_assoc();
$userStmt->close();

// generate a random 12-char temporary password (letters + digits + special chars)
function gen_temp_pw($len = 12){
    $uppercase = 'ABCDEFGHJKMNPQRSTUVWXYZ';
    $lowercase = 'abcdefghjkmnpqrstuvwxyz';
    $numbers = '23456789';
    $special = '!@#$%^&*';
    $all = $uppercase . $lowercase . $numbers . $special;
    
    // Ensure at least one of each type
    $password = '';
    $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
    $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
    $password .= $numbers[random_int(0, strlen($numbers) - 1)];
    $password .= $special[random_int(0, strlen($special) - 1)];
    
    // Fill the rest randomly
    for ($i = strlen($password); $i < $len; $i++) {
        $password .= $all[random_int(0, strlen($all) - 1)];
    }
    
    // Shuffle to randomize position
    return str_shuffle($password);
}

$temp = gen_temp_pw(12);
$hash = password_hash($temp, PASSWORD_DEFAULT);

// Update password and set must_change_password flag (using password_changed_at = NULL to indicate must change)
$stmt = $conn->prepare("UPDATE users SET password=?, password_changed_at = NULL WHERE id = ? LIMIT 1");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'DB prepare failed']);
    exit;
}
$stmt->bind_param('si', $hash, $user_id);
if (!$stmt->execute()) {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'DB update failed: ' . $conn->error]);
    exit;
}
$stmt->close();

// Send password reset email
$emailSent = false;
$emailError = '';
if (!empty($user['email'])) {
    try {
        $emailBody = getPasswordResetEmailBody($user['fullname'], $user['username'], $temp);
        $emailSent = sendEmailNotification($user['email'], $user['fullname'], "Password Reset - Action Required", $emailBody);
        
        if (!$emailSent) {
            $emailError = 'Password reset but email could not be sent.';
        }
    } catch (Exception $e) {
        error_log("Password reset email error: " . $e->getMessage());
        $emailError = 'Password reset but email could not be sent: ' . $e->getMessage();
    }
} else {
    $emailError = 'Password reset but user has no email address.';
}

$message = "Password reset successfully. ";
if ($emailSent) {
    $message .= "Reset email with temporary password sent to {$user['email']}.";
} else {
    $message .= $emailError;
}

echo json_encode([
    'success' => true,
    'message' => $message,
    'email_sent' => $emailSent
]);
exit;
?>
