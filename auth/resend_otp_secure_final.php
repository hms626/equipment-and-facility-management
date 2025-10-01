<?php
// resend_otp_secure_final.php - Enhanced security version for existing database
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/otp_service.php';
require_once __DIR__ . '/../includes/security_functions.php';
require_once __DIR__ . '/../includes/enhanced_otp_security_updated.php';

header('Content-Type: application/json');

// Enhanced security check
$securityCheck = enhancedOTPSecurityCheck($conn);
if (!$securityCheck['success']) {
    echo json_encode($securityCheck);
    exit();
}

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
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    // Check email-based rate limiting (existing)
    if (!checkOTPRateLimit($conn, $email)) {
        logSecurityEvent($conn, $ip, $userAgent, 'EMAIL_RATE_LIMIT', "Email: $email");
        echo json_encode(['success' => false, 'message' => 'Too many OTP requests for this email. Please try again after 15 minutes.']);
        exit();
    }
    
    // Additional security: Check for rapid successive requests
    if (isset($_SESSION['last_otp_request'])) {
        $timeDiff = time() - $_SESSION['last_otp_request'];
        if ($timeDiff < 30) { // Minimum 30 seconds between requests
            echo json_encode(['success' => false, 'message' => 'Please wait 30 seconds before requesting another OTP.']);
            exit();
        }
    }
    
    // Generate new OTP
    $otp = generateOTP();
    
    // Save OTP to database
    if (saveOTP($conn, $email, $otp, $userId)) {
        // Send OTP via email
        if (sendOTPEmail($email, $otp)) {
            // Update session time and last request time
            $_SESSION['otp_time'] = time();
            $_SESSION['last_otp_request'] = time();
            
            // Log the resend action in user_logs
            $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, ip_address, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $action = "OTP resent to email";
            $logStmt->bind_param("issss", $userId, $username, $role, $action, $ip);
            $logStmt->execute();
            $logStmt->close();
            
            // Log security event
            logSecurityEvent($conn, $ip, $userAgent, 'OTP_RESEND_SUCCESS', "Email: $email");
            
            echo json_encode(['success' => true, 'message' => 'New OTP sent to your email.']);
        } else {
            logSecurityEvent($conn, $ip, $userAgent, 'OTP_EMAIL_FAILED', "Email: $email");
            echo json_encode(['success' => false, 'message' => 'Failed to send OTP email. Please check email configuration.']);
        }
    } else {
        logSecurityEvent($conn, $ip, $userAgent, 'OTP_SAVE_FAILED', "Email: $email");
        echo json_encode(['success' => false, 'message' => 'Failed to generate new OTP. Please try again.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
