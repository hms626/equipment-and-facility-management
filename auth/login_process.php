<?php
// IMPROVED LOGIN_PROCESS.PHP with more reasonable security

session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/otp_service.php';
require_once __DIR__ . '/../includes/security_functions.php';

// Security Headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Only allow POST requests
// Check both REQUEST_METHOD and HTTP method (some servers may differ)
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? '';
$hasPostData = !empty($_POST);

// Log for debugging (remove in production)
error_log("Login attempt - REQUEST_METHOD: " . $requestMethod . ", POST data present: " . ($hasPostData ? 'yes' : 'no') . ", REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'unknown'));

// Some servers/proxies might not set REQUEST_METHOD correctly, so check POST data as fallback
if (empty($requestMethod) && $hasPostData) {
    $requestMethod = 'POST';
} elseif (empty($requestMethod)) {
    $requestMethod = 'GET';
}

if ($requestMethod !== 'POST' || !$hasPostData) {
    error_log("Login rejected - Method: " . $requestMethod . ", Has POST: " . ($hasPostData ? 'yes' : 'no'));
    $_SESSION['login_error'] = "Invalid request method. Please use the login form.";
    header("Location: ../login.php");
    exit();
}

// Get client IP
$client_ip = getClientIP();

// Check if IP is temporarily blocked
if (isIPBlocked($conn, $client_ip)) {
    $_SESSION['login_error'] = "Access temporarily blocked due to suspicious activity";
    header("Location: ../login.php");
    exit();
}

// IMPROVED: More reasonable rate limiting
// Allow more attempts but with increasing delays
if (isRateLimited($conn, $client_ip, 'login_attempt', 30, 300)) { // 30 attempts in 5 minutes
    $_SESSION['login_error'] = "Too many rapid login attempts. Please wait 5 minutes before trying again.";
    header("Location: ../login.php");
    exit();
}

// Log the login attempt
logSecurityEvent($conn, 'login_attempt', $client_ip);

// Validate CSRF token
if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || 
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    $_SESSION['login_error'] = "Security token mismatch. Please try again.";
    logSecurityEvent($conn, 'csrf_violation', $client_ip, 0, 'Invalid CSRF token');
    header("Location: ../login.php");
    exit();
}

// Check honeypot field
if (isset($_POST['website']) && !empty(trim($_POST['website']))) {
    logSecurityEvent($conn, 'bot_detected', $client_ip, 0, 'Honeypot field filled');
    sleep(2);
    $_SESSION['login_error'] = "Invalid credentials";
    header("Location: ../login.php");
    exit();
}

// Check form timestamp
if (isset($_POST['form_timestamp'])) {
    $form_time = intval($_POST['form_timestamp']);
    $current_time = time();
    
    if (($current_time - $form_time) < 2 || ($current_time - $form_time) > 1800) {
        $_SESSION['login_error'] = "Session expired. Please try again.";
        logSecurityEvent($conn, 'suspicious_timing', $client_ip, 0, 'Form submitted too quickly or too slowly');
        header("Location: ../login.php");
        exit();
    }
}

// Build username - try access ID first, then try with @feuroosevelt.edu.ph for backward compatibility
$access_id = isset($_POST['access_id']) ? trim($_POST['access_id']) : '';
if (!preg_match('/^[A-Z][0-9A-Za-z]+$/', $access_id)) {
    $_SESSION['login_error'] = "Invalid ID format";
    header("Location: ../login.php");
    exit();
}
// Username is now just the access ID (no @feuroosevelt.edu.ph suffix)
$username = $access_id;
$username = validateAndSanitizeInput($username, 'username');
$password = validateAndSanitizeInput($_POST['password'], 'password');

if (!$username || !$password) {
    $_SESSION['login_error'] = "Invalid input format";
    logSecurityEvent($conn, 'invalid_input', $client_ip, 0, 'Username or password validation failed');
    header("Location: ../login.php");
    exit();
}

// Fetch user info first to check user-specific failed attempts
// Support both new format (just access ID) and old format (access ID + @feuroosevelt.edu.ph) for backward compatibility
$stmt = $conn->prepare("
    SELECT id, password, role, fname, mname, lname, email, failed_attempts, 
           account_status, last_login_ip, login_attempts_today, created_at,
           last_failed_login, TIMESTAMPDIFF(MINUTE, last_failed_login, NOW()) as minutes_since_last_failed
    FROM users 
    WHERE (username = ? OR username = ?) AND account_status != 'deleted'
    LIMIT 1
");

if (!$stmt) {
    error_log("Database prepare failed: " . $conn->error);
    $_SESSION['login_error'] = "System error. Please try again later.";
    header("Location: ../login.php");
    exit();
}

// Bind both new format (just access ID) and old format (access ID + @feuroosevelt.edu.ph) for backward compatibility
$username_old = $access_id . '@feuroosevelt.edu.ph';
$stmt->bind_param("ss", $username, $username_old);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Store attempted username in session for CAPTCHA checking
    $_SESSION['last_attempted_username'] = $username;
    
    // Check user-specific failed attempts for CAPTCHA
    $failed_attempts_username = getActiveFailedAttemptsForUsername($conn, $username);
    $recent_success = hasRecentSuccessfulLogin($conn, $client_ip, 900);
    
    // Show CAPTCHA after 3 failed attempts for this specific username
    if ($failed_attempts_username >= 3 && !$recent_success) {
        if (!isset($_POST['captcha_input']) || !isset($_POST['captcha_answer'])) {
            $_SESSION['login_error'] = "Security verification required after multiple failed attempts";
            header("Location: ../login.php");
            exit();
        }
        
        $captcha_input = validateAndSanitizeInput($_POST['captcha_input'], 'otp');
        $captcha_answer = trim($_POST['captcha_answer']);
        
        if (!$captcha_input || !validateEnhancedCaptcha($captcha_input, $captcha_answer)) {
            $_SESSION['login_error'] = "Invalid or expired CAPTCHA code";
            logSecurityEvent($conn, 'captcha_failed', $client_ip, 0, 'CAPTCHA verification failed for username: ' . $username);
            recordFailedAttempt($conn, $client_ip);
            header("Location: ../login.php");
            exit();
        }
    }
    
    $_SESSION['login_error'] = "Invalid credentials";
    recordFailedAttempt($conn, $client_ip);
    logSecurityEvent($conn, 'login_failed', $client_ip, 0, 'Username not found: ' . $username);
    sleep(1);
    header("Location: ../login.php");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Store attempted username in session for CAPTCHA checking
$_SESSION['last_attempted_username'] = $username;

// IMPROVED: Check user-specific failed attempts for CAPTCHA (not IP-based)
$failed_attempts_user = getActiveFailedAttemptsForUser($conn, $user['id']);
$recent_success = hasRecentSuccessfulLogin($conn, $client_ip, 900);

// Show CAPTCHA after 3 failed attempts for this specific user
if ($failed_attempts_user >= 3 && !$recent_success) {
    if (!isset($_POST['captcha_input']) || !isset($_POST['captcha_answer'])) {
        $_SESSION['login_error'] = "Security verification required after multiple failed attempts";
        header("Location: ../login.php");
        exit();
    }
    
    $captcha_input = validateAndSanitizeInput($_POST['captcha_input'], 'otp');
    $captcha_answer = trim($_POST['captcha_answer']);
    
    if (!$captcha_input || !validateEnhancedCaptcha($captcha_input, $captcha_answer)) {
        $_SESSION['login_error'] = "Invalid or expired CAPTCHA code";
        logSecurityEvent($conn, 'captcha_failed', $client_ip, $user['id'], 'CAPTCHA verification failed');
        recordFailedAttempt($conn, $client_ip);
        header("Location: ../login.php");
        exit();
    }
}

// Check if account is locked
if ($user['account_status'] === 'locked') {
    $_SESSION['login_error'] = "Account is locked. Please contact the administrator.";
    logSecurityEvent($conn, 'locked_account_attempt', $client_ip, $user['id'], 'Attempted to login to locked account');
    header("Location: ../login.php");
    exit();
}

// Check if account is suspended
if ($user['account_status'] === 'suspended') {
    $_SESSION['login_error'] = "Account is suspended. Please contact the administrator.";
    logSecurityEvent($conn, 'suspended_account_attempt', $client_ip, $user['id'], 'Attempted to login to suspended account');
    header("Location: ../login.php");
    exit();
}

// IMPROVED: More reasonable account-level security
// Instead of "try again tomorrow", use progressive delays

// Check for recent failed attempts with progressive delays
if ($user['failed_attempts'] >= 5) {
    // After 5 failed attempts, implement increasing delays instead of daily lockout
    $minutes_since_last = $user['minutes_since_last_failed'] ?? 0;
    
    if ($user['failed_attempts'] >= 10) {
        // After 10 attempts: 30 minute delay
        if ($minutes_since_last < 30) {
            $wait_time = 30 - $minutes_since_last;
            $_SESSION['login_error'] = "Too many failed attempts. Please wait $wait_time minutes before trying again.";
            logSecurityEvent($conn, 'progressive_delay_10', $client_ip, $user['id'], "Account in 30-min delay period");
            header("Location: ../login.php");
            exit();
        }
    } elseif ($user['failed_attempts'] >= 7) {
        // After 7 attempts: 15 minute delay  
        if ($minutes_since_last < 15) {
            $wait_time = 15 - $minutes_since_last;
            $_SESSION['login_error'] = "Too many failed attempts. Please wait $wait_time minutes before trying again.";
            logSecurityEvent($conn, 'progressive_delay_7', $client_ip, $user['id'], "Account in 15-min delay period");
            header("Location: ../login.php");
            exit();
        }
    } elseif ($user['failed_attempts'] >= 5) {
        // After 5 attempts: 5 minute delay
        if ($minutes_since_last < 5) {
            $wait_time = 5 - $minutes_since_last;
            $_SESSION['login_error'] = "Too many failed attempts. Please wait $wait_time minutes before trying again.";
            logSecurityEvent($conn, 'progressive_delay_5', $client_ip, $user['id'], "Account in 5-min delay period");
            header("Location: ../login.php");
            exit();
        }
    }
}

// REMOVED: The harsh daily limit check
// Old code that we're removing:
// if ($user['login_attempts_today'] >= 10) {
//     $_SESSION['login_error'] = "Too many login attempts today. Please try again tomorrow.";
//     ...
// }

// Check for suspicious login patterns
if ($user['last_login_ip'] && $user['last_login_ip'] !== $client_ip) {
    logSecurityEvent($conn, 'different_ip_login', $client_ip, $user['id'], 'Login from different IP: ' . $user['last_login_ip'] . ' -> ' . $client_ip);
}

// Verify password with timing attack protection
$password_valid = password_verify($password, $user['password']);
usleep(100000); // 100ms delay

if (!$password_valid) {
    // Incorrect password
    $failed_attempts = $user['failed_attempts'] + 1;
    $login_attempts_today = $user['login_attempts_today'] + 1;
    
    // Update failed attempts
    $updateStmt = $conn->prepare("
        UPDATE users 
        SET failed_attempts = ?, 
            login_attempts_today = ?,
            last_failed_login = NOW()
        WHERE id = ?
    ");
    $updateStmt->bind_param("iii", $failed_attempts, $login_attempts_today, $user['id']);
    $updateStmt->execute();
    $updateStmt->close();
    
    // Store attempted username in session for CAPTCHA checking
    $_SESSION['last_attempted_username'] = $username;
    
    // Record failed attempt for IP
    recordFailedAttempt($conn, $client_ip);
    
    // Provide user-friendly error messages based on attempt count
    if ($failed_attempts >= 10) {
        $_SESSION['login_error'] = "Invalid credentials. Account temporarily delayed for security.";
    } elseif ($failed_attempts >= 7) {
        $_SESSION['login_error'] = "Invalid credentials. Please check your password carefully.";
    } elseif ($failed_attempts >= 5) {
        $_SESSION['login_error'] = "Invalid credentials. Multiple failed attempts detected.";
    } else {
        $_SESSION['login_error'] = "Invalid credentials";
    }
    
    logSecurityEvent($conn, 'login_failed', $client_ip, $user['id'], "Incorrect password (attempt $failed_attempts)");
    header("Location: ../login.php");
    exit();
}

// Password is correct - proceed with login
clearFailedAttemptsForIP($conn, $client_ip);

// Clear CAPTCHA session data and attempted username
unset($_SESSION['captcha_answer']);
unset($_SESSION['captcha_generated_at']);
unset($_SESSION['captcha_attempts']);
unset($_SESSION['last_attempted_username']);

// Check if user has email for OTP
if (empty($user['email'])) {
    completeLogin($conn, $user, $client_ip, false);
    exit();
}

// OTP generation and sending code...
// [Rest of OTP code remains the same]

// Generate and send OTP
if (!checkOTPRateLimit($conn, $user['email'])) {
    $_SESSION['login_error'] = "Too many OTP requests. Please try again after 15 minutes.";
    logSecurityEvent($conn, 'otp_rate_limited', $client_ip, $user['id'], 'OTP rate limit exceeded');
    header("Location: ../login.php");
    exit();
}

$otp = generateOTP();

if (!saveOTP($conn, $user['email'], $otp, $user['id'])) {
    $_SESSION['login_error'] = "System error. Please try again later.";
    logSecurityEvent($conn, 'otp_save_failed', $client_ip, $user['id'], 'Failed to save OTP');
    header("Location: ../login.php");
    exit();
}

if (!sendOTPEmail($user['email'], $otp, $user['fname'])) {
    $_SESSION['login_error'] = "Failed to send verification code. Please try again later.";
    logSecurityEvent($conn, 'otp_send_failed', $client_ip, $user['id'], 'Failed to send OTP email');
    header("Location: ../login.php");
    exit();
}

// Store user data in session for OTP verification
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

unset($_SESSION['login_error']);
unset($_SESSION['login_success']);

$_SESSION['login_message'] = "Verification code sent to your email.";

logSecurityEvent($conn, 'password_verified', $client_ip, $user['id'], 'Password verified, OTP sent - failed attempts cleared');

session_regenerate_id(true);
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
    
    $otp_text = $with_otp ? 'with OTP' : 'without OTP';
    logSecurityEvent($conn, 'login_success', $client_ip, $user['id'], "Login successful $otp_text - failed attempts cleared");
    
    clearFailedAttemptsForIP($conn, $client_ip);
    
    // Clear CAPTCHA session data and attempted username
    unset($_SESSION['captcha_answer']);
    unset($_SESSION['captcha_generated_at']);
    unset($_SESSION['captcha_attempts']);
    unset($_SESSION['last_attempted_username']);
    
    session_regenerate_id(true);
    
    $redirect_url = getRoleBasedRedirect($user['role']);
    header("Location: $redirect_url");
}
?>