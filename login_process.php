<?php
session_start();
require 'db_connect.php';
require 'otp_service.php';
require 'security_functions.php';

// Security Headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['login_error'] = "Invalid request method";
    header("Location: login.php");
    exit();
}

// Get client IP
$client_ip = getClientIP();

// Check if IP is temporarily blocked
if (isIPBlocked($conn, $client_ip)) {
    $_SESSION['login_error'] = "Access temporarily blocked due to suspicious activity";
    header("Location: login.php");
    exit();
}

// Check rate limiting
if (isRateLimited($conn, $client_ip, 'login_attempt')) {
    $_SESSION['login_error'] = "Too many login attempts. Please wait before trying again.";
    header("Location: login.php");
    exit();
}

// Log the login attempt
logSecurityEvent($conn, 'login_attempt', $client_ip);

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || 
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['login_error'] = "Security token mismatch. Please try again.";
    logSecurityEvent($conn, 'csrf_violation', $client_ip, 0, 'Invalid CSRF token');
    header("Location: login.php");
    exit();
}

// Check honeypot field
if (isset($_POST['website']) && !empty(trim($_POST['website']))) {
    // Bot detected
    logSecurityEvent($conn, 'bot_detected', $client_ip, 0, 'Honeypot field filled');
    // Don't give away that we detected a bot
    sleep(2); // Add delay to slow down bots
    $_SESSION['login_error'] = "Invalid credentials";
    header("Location: login.php");
    exit();
}

// Check form timestamp (prevent instant submissions)
if (isset($_POST['form_timestamp'])) {
    $form_time = intval($_POST['form_timestamp']);
    $current_time = time();
    
    // Form should be filled for at least 2 seconds but not older than 30 minutes
    if (($current_time - $form_time) < 2 || ($current_time - $form_time) > 1800) {
        $_SESSION['login_error'] = "Session expired. Please try again.";
        logSecurityEvent($conn, 'suspicious_timing', $client_ip, 0, 'Form submitted too quickly or too slowly');
        header("Location: login.php");
        exit();
    }
}

// Validate and sanitize inputs
$username = validateAndSanitizeInput($_POST['username'], 'username');
$password = validateAndSanitizeInput($_POST['password'], 'password');

if (!$username || !$password) {
    $_SESSION['login_error'] = "Invalid input format";
    logSecurityEvent($conn, 'invalid_input', $client_ip, 0, 'Username or password validation failed');
    header("Location: login.php");
    exit();
}

// Check CAPTCHA if required
$failed_attempts_ip = getFailedAttemptsForIP($conn, $client_ip);
if ($failed_attempts_ip >= 2) {
    if (!isset($_POST['captcha_input']) || !isset($_POST['captcha_answer'])) {
        $_SESSION['login_error'] = "CAPTCHA verification required";
        header("Location: login.php");
        exit();
    }
    
    $captcha_input = strtoupper(trim($_POST['captcha_input']));
    $captcha_answer = trim($_POST['captcha_answer']);
    
    if (!hash_equals($captcha_answer, $captcha_input)) {
        $_SESSION['login_error'] = "Invalid CAPTCHA code";
        logSecurityEvent($conn, 'captcha_failed', $client_ip, 0, 'CAPTCHA verification failed');
        recordFailedAttempt($conn, $client_ip);
        header("Location: login.php");
        exit();
    }
}

// Fetch user info with enhanced security
$stmt = $conn->prepare("
    SELECT id, password, role, fname, mname, lname, email, failed_attempts, 
           account_status, last_login_ip, login_attempts_today, created_at,
           TIMESTAMPDIFF(MINUTE, last_failed_login, NOW()) as minutes_since_last_failed
    FROM users 
    WHERE username = ? AND account_status != 'deleted'
    LIMIT 1
");

if (!$stmt) {
    error_log("Database prepare failed: " . $conn->error);
    $_SESSION['login_error'] = "System error. Please try again later.";
    header("Location: login.php");
    exit();
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Username not found - use generic error message
    $_SESSION['login_error'] = "Invalid credentials";
    recordFailedAttempt($conn, $client_ip);
    logSecurityEvent($conn, 'login_failed', $client_ip, 0, 'Username not found: ' . $username);
    
    // Add delay to slow down brute force attempts
    sleep(1);
    
    header("Location: login.php");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Check if account is locked
if ($user['account_status'] === 'locked') {
    $_SESSION['login_error'] = "Account is locked. Please contact the administrator.";
    logSecurityEvent($conn, 'locked_account_attempt', $client_ip, $user['id'], 'Attempted to login to locked account');
    header("Location: login.php");
    exit();
}

// Check if account is suspended
if ($user['account_status'] === 'suspended') {
    $_SESSION['login_error'] = "Account is suspended. Please contact the administrator.";
    logSecurityEvent($conn, 'suspended_account_attempt', $client_ip, $user['id'], 'Attempted to login to suspended account');
    header("Location: login.php");
    exit();
}

// Check for suspicious login patterns
if ($user['last_login_ip'] && $user['last_login_ip'] !== $client_ip) {
    // Different IP - could be legitimate but worth noting
    logSecurityEvent($conn, 'different_ip_login', $client_ip, $user['id'], 'Login from different IP: ' . $user['last_login_ip'] . ' -> ' . $client_ip);
}

// Check daily login attempts
if ($user['login_attempts_today'] >= 10) {
    $_SESSION['login_error'] = "Too many login attempts today. Please try again tomorrow.";
    logSecurityEvent($conn, 'daily_limit_exceeded', $client_ip, $user['id'], 'Exceeded daily login attempts');
    header("Location: login.php");
    exit();
}

// Verify password with timing attack protection
$password_valid = password_verify($password, $user['password']);

// Add consistent delay regardless of password validity
usleep(100000); // 100ms delay

if (!$password_valid) {
    // Incorrect password
    $failed_attempts = $user['failed_attempts'] + 1;
    $login_attempts_today = $user['login_attempts_today'] + 1;
    
    // Update failed attempts and daily counter
    $updateStmt = $conn->prepare("
        UPDATE users 
        SET failed_attempts = ?, 
            login_attempts_today = ?,
            last_failed_login = NOW(),
            account_status = CASE 
                WHEN ? >= 5 AND role IN ('student', 'faculty') THEN 'locked'
                ELSE account_status 
            END
        WHERE id = ?
    ");
    $updateStmt->bind_param("iiii", $failed_attempts, $login_attempts_today, $failed_attempts, $user['id']);
    $updateStmt->execute();
    $updateStmt->close();
    
    // Record failed attempt for IP
    recordFailedAttempt($conn, $client_ip);
    
    // Check if account should be locked
    if ($failed_attempts >= 5 && in_array($user['role'], ['student', 'faculty'])) {
        $_SESSION['login_error'] = "Too many failed attempts. Your account has been locked. Please contact the administrator.";
        $action = "Account locked due to failed attempts";
        logSecurityEvent($conn, 'account_locked', $client_ip, $user['id'], $action);
    } else {
        // Generic error message to prevent username enumeration
        $_SESSION['login_error'] = "Invalid credentials";
        $remaining = 5 - $failed_attempts;
        if ($remaining > 0 && in_array($user['role'], ['student', 'faculty'])) {
            logSecurityEvent($conn, 'login_failed', $client_ip, $user['id'], "Incorrect password (attempt $failed_attempts/5)");
        } else {
            logSecurityEvent($conn, 'login_failed', $client_ip, $user['id'], "Incorrect password");
        }
    }
    
    header("Location: login.php");
    exit();
}

// Password is correct - proceed with login process

// Check if user has email for OTP
if (empty($user['email'])) {
    // If no email, complete login directly (for backward compatibility)
    completeLogin($conn, $user, $client_ip, false);
    exit();
}

// Generate and send OTP
if (!checkOTPRateLimit($conn, $user['email'])) {
    $_SESSION['login_error'] = "Too many OTP requests. Please try again after 15 minutes.";
    logSecurityEvent($conn, 'otp_rate_limited', $client_ip, $user['id'], 'OTP rate limit exceeded');
    header("Location: login.php");
    exit();
}

// Generate OTP
$otp = generateOTP();

// Save OTP to database
if (!saveOTP($conn, $user['email'], $otp, $user['id'])) {
    $_SESSION['login_error'] = "System error. Please try again later.";
    logSecurityEvent($conn, 'otp_save_failed', $client_ip, $user['id'], 'Failed to save OTP');
    header("Location: login.php");
    exit();
}

// Send OTP via email
if (!sendOTPEmail($user['email'], $otp, $user['fname'])) {
    $_SESSION['login_error'] = "Failed to send verification code. Please try again later.";
    logSecurityEvent($conn, 'otp_send_failed', $client_ip, $user['id'], 'Failed to send OTP email');
    header("Location: login.php");
    exit();
}

// Store user data in session temporarily for OTP verification
$_SESSION['otp_pending'] = true;
$_SESSION['otp_user_id'] = $user['id'];
$_SESSION['otp_username'] = $username;
$_SESSION['otp_email'] = $user['email'];
$_SESSION['otp_role'] = $user['role'];
$_SESSION['otp_fname'] = $user['fname'];
$_SESSION['otp_mname'] = $user['mname'];
$_SESSION['otp_lname'] = $user['lname'];
$_SESSION['otp_time'] = time();
$_SESSION['otp_ip'] = $client_ip;

// Clear any existing login messages
unset($_SESSION['login_error']);
unset($_SESSION['login_success']);

// Set success message for OTP page
$_SESSION['login_message'] = "Verification code sent to your email.";

// Log successful password verification
logSecurityEvent($conn, 'password_verified', $client_ip, $user['id'], 'Password verified, OTP sent');

// Regenerate session ID for security
session_regenerate_id(true);

// Redirect to OTP verification page
header("Location: verify_otp.php");
exit();

// Function to complete login process
function completeLogin($conn, $user, $client_ip, $with_otp = true) {
    // Reset failed attempts and update login info
    $updateStmt = $conn->prepare("
        UPDATE users 
        SET failed_attempts = 0, 
            last_login = NOW(),
            last_login_ip = ?,
            login_attempts_today = login_attempts_today + 1
        WHERE id = ?
    ");
    $updateStmt->bind_param("si", $client_ip, $user['id']);
    $updateStmt->execute();
    $updateStmt->close();
    
    // Set session variables
    $_SESSION['username'] = $user['username'] ?? '';
    $_SESSION['role'] = $user['role'];
    $_SESSION['fname'] = $user['fname'];
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['fullname'] = trim($user['fname'] . ' ' . $user['mname'] . ' ' . $user['lname']);
    $_SESSION['login_success'] = "Welcome back, " . $user['fname'] . "!";
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    $_SESSION['login_ip'] = $client_ip;
    
    // Log successful login
    $otp_text = $with_otp ? 'with OTP' : 'without OTP';
    logSecurityEvent($conn, 'login_success', $client_ip, $user['id'], "Login successful $otp_text");
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Redirect based on role
    $redirect_url = getRoleBasedRedirect($user['role']);
    header("Location: $redirect_url");
}
?>