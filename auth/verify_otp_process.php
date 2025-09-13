<?php
// verify_otp_process.php - Process OTP verification
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/otp_service.php';
require_once __DIR__ . '/../includes/security_functions.php';

// Check if user has pending OTP verification
if (!isset($_SESSION['otp_pending']) || !$_SESSION['otp_pending']) {
    $_SESSION['login_error'] = "Invalid session. Please login again.";
    header("Location: ../login.php");
    exit();
}

// Check if OTP session has expired (15 minutes)
if (time() - $_SESSION['otp_time'] > 900) {
    // Clean up session
    session_destroy();
    session_start();
    $_SESSION['login_error'] = "Session expired. Please login again.";
    header("Location: ../login.php");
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
        $_SESSION['otp_error'] = "Invalid OTP format. Please enter 6 digits.";
        header("Location: verify_otp.php");
        exit();
    }
    
    // Verify OTP using the fixed verifyOTP function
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
        $_SESSION['logged_in'] = true; // Add a logged_in flag
        
        // Update last activity in users table
        $updateActivityStmt = $conn->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
        if ($updateActivityStmt) {
            $updateActivityStmt->bind_param("i", $userId);
            $updateActivityStmt->execute();
            $updateActivityStmt->close();
        }
        
        // Reset failed attempts to 0 since login was successful
        $resetAttemptsStmt = $conn->prepare("UPDATE users SET failed_attempts = 0 WHERE id = ?");
        if ($resetAttemptsStmt) {
            $resetAttemptsStmt->bind_param("i", $userId);
            $resetAttemptsStmt->execute();
            $resetAttemptsStmt->close();
        }
        
        // Log successful login with OTP
        $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
        if ($logStmt) {
            $action = "Login successful (2FA verified)";
            $logStmt->bind_param("isss", $userId, $username, $role, $action);
            $logStmt->execute();
            $logStmt->close();
        }
        
        // Redirect based on role with absolute path
        if ($role === 'admin') {
            header("Location: ../admin/dashboard.php");
            exit();
        } elseif ($role === 'student') {
            header("Location: ../student/dashboard.php");
            exit();
        } elseif ($role === 'faculty') {
            header("Location: ../faculty/dashboard.php");
            exit();
        } else {
            // Default dashboard
            header("Location: dashboard.php");
            exit();
        }
        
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
        
        // If OTP expired, redirect to login
        if (isset($result['expired']) && $result['expired']) {
            // Clean up expired OTP
            $deleteStmt = $conn->prepare("DELETE FROM otps WHERE email = ?");
            if ($deleteStmt) {
                $deleteStmt->bind_param("s", $email);
                $deleteStmt->execute();
                $deleteStmt->close();
            }
            
            // Destroy session and redirect to login
            session_destroy();
            session_start();
            $_SESSION['login_error'] = "OTP expired. Please login again.";
            header("Location: ../login.php");
            exit();
        } else {
            // Invalid OTP - stay on verify page
            $_SESSION['otp_error'] = $result['message'];
            header("Location: verify_otp.php");
            exit();
        }
    }
} else {
    // Invalid request method - redirect to verify page
    header("Location: verify_otp.php");
    exit();
}

// If we somehow get here, redirect to login
header("Location: ../login.php");
exit();
?>