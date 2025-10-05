<?php
// verify_otp_ajax.php - AJAX handler for OTP verification
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/otp_service.php';
require_once __DIR__ . '/../includes/security_functions.php';
require_once __DIR__ . '/../includes/enhanced_otp_security_updated.php';

// Set JSON header
header('Content-Type: application/json');

// Enhanced security check
$securityCheck = enhancedOTPSecurityCheck($conn);
if (!$securityCheck['success']) {
    echo json_encode($securityCheck);
    exit();
}

// Check if this is an AJAX request
if (!isset($_POST['ajax'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

// Check if user has pending OTP verification
if (!isset($_SESSION['otp_pending']) || !$_SESSION['otp_pending']) {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid session. Please login again.',
        'redirect' => '../login.php'
    ]);
    exit();
}

// Check if OTP session has expired (15 minutes)
if (time() - $_SESSION['otp_time'] > 900) {
    session_destroy();
    session_start();
    echo json_encode([
        'success' => false,
        'message' => 'Session expired. Please login again.',
        'redirect' => '../login.php'
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userOTP = isset($_POST['otp']) ? trim($_POST['otp']) : '';
    $email = $_SESSION['otp_email'];
    $userId = $_SESSION['otp_user_id'];
    $username = $_SESSION['otp_username'];
    $role = $_SESSION['otp_role'];
    $fname = $_SESSION['otp_fname'];
    $mname = isset($_SESSION['otp_mname']) ? $_SESSION['otp_mname'] : '';
    $lname = $_SESSION['otp_lname'];
    
    // Validate OTP format
    if (!preg_match('/^\d{6}$/', $userOTP)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid OTP format. Please enter 6 digits.'
        ]);
        exit();
    }
    
    // Verify OTP
    $result = verifyOTP($conn, $email, $userOTP);
    
    if ($result['success']) {
        // OTP verified successfully - complete login
        
        // Clear ALL OTP session data first
        unset($_SESSION['otp_pending']);
        unset($_SESSION['otp_user_id']);
        unset($_SESSION['otp_username']);
        unset($_SESSION['otp_email']);
        unset($_SESSION['otp_role']);
        unset($_SESSION['otp_fname']);
        unset($_SESSION['otp_mname']);
        unset($_SESSION['otp_lname']);
        unset($_SESSION['otp_time']);
        unset($_SESSION['otp_error']);
        unset($_SESSION['login_message']);
        unset($_SESSION['login_error']);
        
        // Set actual session data for logged in user
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $role;
        $_SESSION['fname'] = $fname;
        $_SESSION['user_id'] = $userId;
        $_SESSION['fullname'] = trim($fname . ' ' . $mname . ' ' . $lname);
        $_SESSION['login_success'] = "Welcome back, $fname!";
        $_SESSION['logged_in'] = true;
        
        // Update last activity
        $updateActivityStmt = $conn->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
        if ($updateActivityStmt) {
            $updateActivityStmt->bind_param("i", $userId);
            $updateActivityStmt->execute();
            $updateActivityStmt->close();
        }
        
        // Reset failed attempts
        $resetAttemptsStmt = $conn->prepare("UPDATE users SET failed_attempts = 0 WHERE id = ?");
        if ($resetAttemptsStmt) {
            $resetAttemptsStmt->bind_param("i", $userId);
            $resetAttemptsStmt->execute();
            $resetAttemptsStmt->close();
        }
        
        // Log successful login
        $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
        if ($logStmt) {
            $action = "Login successful (2FA verified)";
            $logStmt->bind_param("isss", $userId, $username, $role, $action);
            $logStmt->execute();
            $logStmt->close();
        }
        
        // Determine redirect URL
        $redirectUrl = '../dashboard.php';
        if ($role === 'admin') {
            $redirectUrl = '../admin/dashboard.php';
        } elseif ($role === 'student') {
            $redirectUrl = '../student/dashboard.php';
        } elseif ($role === 'faculty') {
            $redirectUrl = '../faculty/dashboard.php';
        }
        
        echo json_encode([
            'success' => true,
            'message' => "Welcome back, $fname!",
            'redirect' => $redirectUrl
        ]);
        exit();
        
    } else {
        // OTP verification failed
        
        // Log failed OTP attempt
        $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
        if ($logStmt) {
            $action = "OTP verification failed: " . $result['message'];
            $logStmt->bind_param("isss", $userId, $username, $role, $action);
            $logStmt->execute();
            $logStmt->close();
        }
        
        // If OTP expired
        if (isset($result['expired']) && $result['expired']) {
            // Clean up expired OTP
            $deleteStmt = $conn->prepare("DELETE FROM otps WHERE email = ?");
            if ($deleteStmt) {
                $deleteStmt->bind_param("s", $email);
                $deleteStmt->execute();
                $deleteStmt->close();
            }
            
            // Destroy session
            session_destroy();
            
            echo json_encode([
                'success' => false,
                'message' => 'OTP has expired. Please login again.',
                'redirect' => '../login.php'
            ]);
            exit();
        } else {
            // Invalid OTP
            echo json_encode([
                'success' => false,
                'message' => $result['message']
            ]);
            exit();
        }
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit();
}
?>