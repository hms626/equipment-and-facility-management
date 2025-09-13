<?php
// resend_otp.php - Handle OTP resend requests via AJAX
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/otp_service.php';
require_once __DIR__ . '/../includes/security_functions.php';
header('Content-Type: application/json');

// Check if user has pending OTP verification
if (!isset($_SESSION['otp_pending']) || !$_SESSION['otp_pending']) {
    echo json_encode(['success' => false, 'message' => 'Invalid session. Please login again.']);
    exit();
}

// Check if OTP session has expired (15 minutes)
if (time() - $_SESSION['otp_time'] > 900) {
    session_destroy();
    echo json_encode(['success' => false, 'message' => 'Session expired. Please login again.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_SESSION['otp_email'];
    $userId = $_SESSION['otp_user_id'];
    $username = $_SESSION['otp_username'];
    $role = $_SESSION['otp_role'];
    
    // Check rate limiting
    if (!checkOTPRateLimit($conn, $email)) {
        echo json_encode(['success' => false, 'message' => 'Too many OTP requests. Please try again after 15 minutes.']);
        exit();
    }
    
    // Generate new OTP
    $otp = generateOTP();
    
    // Save OTP to database
    if (saveOTP($conn, $email, $otp, $userId)) {
        // Send OTP via email
        if (sendOTPEmail($email, $otp)) {
            // Update session time
            $_SESSION['otp_time'] = time();
            
            // Log the resend action
            $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
            $action = "OTP resent to email";
            $logStmt->bind_param("isss", $userId, $username, $role, $action);
            $logStmt->execute();
            $logStmt->close();
            
            echo json_encode(['success' => true, 'message' => 'New OTP sent to your email.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to send OTP email. Please check email configuration.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to generate new OTP. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>