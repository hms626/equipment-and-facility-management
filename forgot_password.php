<?php
// Enable error logging for debugging
ini_set('display_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);

// Custom logging function
function logForgotPassword($message) {
    $logFile = __DIR__ . '/forgot_password_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}" . PHP_EOL;
    @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    error_log($message); // Also log to PHP error log
}

logForgotPassword("=== FORGOT PASSWORD PAGE LOADED ===");
logForgotPassword("REQUEST_METHOD: " . ($_SERVER['REQUEST_METHOD'] ?? 'NOT SET'));
logForgotPassword("POST data: " . print_r($_POST, true));

session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/security_functions.php';

logForgotPassword("Database connection established");

// Rate limiting function for forgot password requests
function checkForgotPasswordRateLimit($conn, $ip, $email = null, $username = null) {
    // New limits:
    // - Max 3 requests per username per hour
    // - Max 5 requests per IP address per hour
    $maxPerHourPerUser = 3;
    $maxPerHourPerIP = 5;

    // Check IP-based rate limit (last 1 hour)
    $ipStmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM password_reset_requests 
        WHERE ip_address = ? 
          AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    if ($ipStmt) {
        $ipStmt->bind_param("s", $ip);
        $ipStmt->execute();
        $ipResult = $ipStmt->get_result();
        $ipRow = $ipResult->fetch_assoc();
        $ipStmt->close();

        if (($ipRow['count'] ?? 0) >= $maxPerHourPerIP) {
            return [
                'allowed' => false,
                'reason' => "Too many password reset requests from your IP address. Please wait an hour before trying again.",
                'retry_after' => '1 hour'
            ];
        }
    }

    // Check username-based rate limit (last 1 hour)
    if (!empty($username)) {
        $userStmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM password_reset_requests 
            WHERE username = ? 
              AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        if ($userStmt) {
            $userStmt->bind_param("s", $username);
            $userStmt->execute();
            $userResult = $userStmt->get_result();
            $userRow = $userResult->fetch_assoc();
            $userStmt->close();

            if (($userRow['count'] ?? 0) >= $maxPerHourPerUser) {
                return [
                    'allowed' => false,
                    'reason' => "Too many password reset requests for this account. Please wait an hour before trying again.",
                    'retry_after' => '1 hour'
                ];
            }
        }
    }

    return ['allowed' => true];
}

// If user is already logged in, redirect them
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $redirect_url = '../' . ($_SESSION['role'] === 'admin' ? 'admin' : ($_SESSION['role'] === 'faculty' ? 'faculty' : 'student')) . '/dashboard.php';
    header("Location: $redirect_url");
    exit();
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    logForgotPassword("POST request received");
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $reason = trim($_POST['reason'] ?? '');
    
    logForgotPassword("Username: {$username}, Email: {$email}");
    
    if (empty($username) || empty($email)) {
        logForgotPassword("ERROR: Username or email is empty");
        $error = 'Please provide both username and email address.';
    } else {
        // Get IP address for rate limiting
        $ip_address = getClientIP();
        logForgotPassword("Client IP: {$ip_address}");
        
        // Check rate limits BEFORE processing
        $rateLimitCheck = checkForgotPasswordRateLimit($conn, $ip_address, $email, $username);
        if (!$rateLimitCheck['allowed']) {
            logForgotPassword("RATE LIMIT EXCEEDED - IP: {$ip_address}, Email: {$email}, Username: {$username}");
            $error = $rateLimitCheck['reason'];
        } else {
        logForgotPassword("Starting user lookup...");
        // Check if user exists - support both new format (just access ID) and old format (access ID + @feuroosevelt.edu.ph)
        // Also allow matching by email for backward compatibility
        $query = "SELECT id, username, email, CONCAT(fname, ' ', COALESCE(mname, ''), ' ', lname) AS fullname, role 
                  FROM users 
                  WHERE ((username = ? OR username = ?) AND email = ?) 
                     OR (username = ?) 
                     OR (email = ?)
                  LIMIT 1";
        logForgotPassword("Preparing query: " . $query);
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            $dbError = $conn->error;
            logForgotPassword("ERROR: Failed to prepare statement: " . $dbError);
            $error = 'Database error: ' . $dbError;
            $stmt = null;
        } else {
            logForgotPassword("Binding parameters: username={$username}, email={$email}");
            // Bind: new format username, old format username (with @feuroosevelt.edu.ph), email, email (for OR username match), email (for OR email match)
            $username_old = $username . '@feuroosevelt.edu.ph';
            $stmt->bind_param("sssss", $username, $username_old, $email, $email, $email);
            if (!$stmt->execute()) {
                $stmtError = $stmt->error;
                logForgotPassword("ERROR: Failed to execute query: " . $stmtError);
                $error = 'Database error. Please try again.';
                $stmt->close();
            } else {
                logForgotPassword("Query executed successfully");
                $result = $stmt->get_result();
                
                if ($result->num_rows === 0) {
                    // Don't reveal if user exists (security)
                    logForgotPassword("No user found matching username: {$username} and email: {$email}");
                    
                    // Debug: Check if username exists separately
                    $debugStmt = $conn->prepare("SELECT username, email FROM users WHERE username = ? LIMIT 1");
                    if ($debugStmt) {
                        $debugStmt->bind_param("s", $username);
                        $debugStmt->execute();
                        $debugResult = $debugStmt->get_result();
                        if ($debugResult->num_rows > 0) {
                            $debugUser = $debugResult->fetch_assoc();
                            logForgotPassword("DEBUG: Username '{$username}' exists but email is '{$debugUser['email']}' (not '{$email}')");
                        } else {
                            logForgotPassword("DEBUG: Username '{$username}' does NOT exist in database");
                        }
                        $debugStmt->close();
                    }
                    
                    // Check if table exists for debugging
                    $tableCheck = $conn->query("SHOW TABLES LIKE 'password_reset_requests'");
                    if ($tableCheck && $tableCheck->num_rows > 0) {
                        logForgotPassword("password_reset_requests table EXISTS");
                    } else {
                        logForgotPassword("ERROR: password_reset_requests table does NOT exist!");
                    }
                    $success = 'If the provided information matches our records, a password reset request has been sent to the administrator.';
                    $stmt->close();
                } else {
                    $user = $result->fetch_assoc();
                    $stmt->close();
                    
                    logForgotPassword("USER FOUND - ID: {$user['id']}, Username: {$user['username']}, Email: {$user['email']}, Fullname: {$user['fullname']}");
                    
                    // Get user agent (IP already retrieved for rate limiting)
                    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
                    
                    logForgotPassword("IP: {$ip_address}, User Agent: " . substr($user_agent, 0, 50));
                    
                    // Save password reset request to database
                    $insertQuery = "INSERT INTO password_reset_requests (user_id, username, email, reason, ip_address, user_agent, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')";
                    logForgotPassword("Preparing insert query");
                    $insertStmt = $conn->prepare($insertQuery);
                    if (!$insertStmt) {
                        $dbError = $conn->error;
                        logForgotPassword("ERROR: Failed to prepare insert statement: " . $dbError);
                        $error = 'Failed to process request. Please try again.';
                    } else {
                        logForgotPassword("Binding insert parameters - user_id: {$user['id']}, username: {$username}, email: {$email}");
                        $insertStmt->bind_param("isssss", $user['id'], $username, $email, $reason, $ip_address, $user_agent);
                        if (!$insertStmt->execute()) {
                            $insertError = $insertStmt->error;
                            logForgotPassword("ERROR: Failed to save password reset request: " . $insertError);
                            logForgotPassword("ERROR Details - User ID: {$user['id']}, Username: {$username}, Email: {$email}");
                            $error = 'Failed to save password reset request. Please try again.';
                            $insertStmt->close();
                        } else {
                            $request_id = $conn->insert_id;
                            $insertStmt->close();
                            logForgotPassword("SUCCESS: Password reset request saved with ID: {$request_id} for user ID: {$user['id']}");
                        
                        // Create confirmation URL with secure token.
                        // NOTE: We embed the token in the PATH instead of query string to avoid environments that strip ?token=.
                        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
                        $basePath = dirname(dirname($_SERVER['PHP_SELF']));
                        $baseUrlWithPath = rtrim($baseUrl . $basePath, '/');
                        // Token for "YES, I requested this" confirmation path
                        $confirmToken = base64_encode($request_id . '|' . hash('sha256', $user['email'] . $request_id . 'EFMS_RESET_CONFIRM_2025'));
                        // URL like: https://feurconnect.org/auth/confirm_password_reset.php/{token}
                        $confirmUrl = $baseUrlWithPath . "/auth/confirm_password_reset.php/" . rawurlencode($confirmToken);
                        logForgotPassword("Generated confirm URL: " . $confirmUrl);
                        
                            // Send email to user with "did you request" confirmation (confirm or ignore)
                            logForgotPassword("Loading email functions...");
                            if (!function_exists('getForgotPasswordSecurityCheckEmailBody')) {
                                require_once __DIR__ . '/includes/email_functions.php';
                            }
                            
                            if (!function_exists('getForgotPasswordSecurityCheckEmailBody')) {
                                logForgotPassword("ERROR: getForgotPasswordSecurityCheckEmailBody function not found!");
                                $error = 'Email functions not available. Please contact administrator.';
                            } else {
                                logForgotPassword("Email functions loaded successfully");
                                logForgotPassword("Generating confirm URL...");

                                // Send confirmation email to the user
                                $emailBody = getForgotPasswordSecurityCheckEmailBody($user['fullname'], $user['username'], $confirmUrl);
                                logForgotPassword("Sending email to user: {$user['email']}");
                                $emailSent = sendEmailNotification($user['email'], $user['fullname'], "Password Reset Request for Your EFMS Account", $emailBody);
                                
                                if (!$emailSent) {
                                    logForgotPassword("ERROR: Failed to send email to user: {$user['email']} for request #{$request_id}");
                                    // Still show success message but log the error
                                } else {
                                    logForgotPassword("SUCCESS: Email sent to user: {$user['email']} for request #{$request_id}");
                                }

                                // Also notify all admins that a forgot password request was submitted
                                logForgotPassword("Sending admin notification emails for forgot password request...");
                                $adminEmailBody = getForgotPasswordAdminEmailBody($user['fullname'], $user['username'], $user['email'], $reason);
                                $adminEmailsSent = sendEmailToAdmins($conn, "Password Reset Request Submitted - {$user['fullname']}", $adminEmailBody);
                                logForgotPassword("Admin notification emails sent: {$adminEmailsSent}");
                                
                                $success = 'Your password reset request has been submitted. Please check your email and click the confirmation button if you requested this reset. If you did NOT request this, you can ignore the email and your password will remain unchanged.';
                                logForgotPassword("Process completed successfully");
                            }
                        }
                    }
                }
            }
        }
        } // Close rate limit check else block
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Forgot Password | EFMS</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; }
  .fade-in { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s forwards; }
  @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body class="bg-gradient-to-br from-green-50 via-white to-blue-50 min-h-screen flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8 fade-in">
    <div class="text-center mb-6">
      <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 rounded-full mb-4">
        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
        </svg>
      </div>
      <h1 class="text-2xl font-bold text-gray-800 mb-2">Forgot Password?</h1>
      <p class="text-gray-600 text-sm">Request a password reset from an administrator</p>
    </div>

    <?php if ($error): ?>
    <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm">
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-green-700 text-sm">
      <?= htmlspecialchars($success) ?>
    </div>
    <div class="text-center mt-6">
      <a href="login.php" class="text-green-600 hover:text-green-700 font-semibold">Back to Login</a>
    </div>
    <?php else: ?>

    <form method="POST" action="" class="space-y-4">
      <div>
        <label for="username" class="block mb-1 font-semibold text-gray-700">Username / Access ID</label>
        <input type="text" id="username" name="username" required
          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none"
          placeholder="Enter your username"
          value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>

      <div>
        <label for="email" class="block mb-1 font-semibold text-gray-700">Email Address</label>
        <input type="email" id="email" name="email" required
          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none"
          placeholder="Enter your email address"
          value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>

      <div>
        <label for="reason" class="block mb-1 font-semibold text-gray-700">Reason for Reset (Optional)</label>
        <textarea id="reason" name="reason" rows="3"
          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none"
          placeholder="Please provide a reason for the password reset request..."><?= htmlspecialchars($_POST['reason'] ?? '') ?></textarea>
        <p class="text-xs text-gray-500 mt-1">This information will help administrators verify your request.</p>
      </div>

      <button type="submit" 
        class="w-full bg-green-600 text-white py-3 rounded-xl font-semibold hover:bg-green-700 transition-colors shadow-lg hover:shadow-xl">
        Submit Reset Request
      </button>
    </form>

    <div class="mt-6 text-center">
      <a href="login.php" class="text-sm text-gray-600 hover:text-gray-800">Back to Login</a>
    </div>
    <?php endif; ?>
  </div>
</body>
</html>

