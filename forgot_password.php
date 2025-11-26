<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';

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
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $reason = trim($_POST['reason'] ?? '');
    
    if (empty($username) || empty($email)) {
        $error = 'Please provide both username and email address.';
    } else {
        // Check if user exists with matching username and email
        $stmt = $conn->prepare("SELECT id, username, email, CONCAT(fname, ' ', COALESCE(mname, ''), ' ', lname) AS fullname, role FROM users WHERE username = ? AND email = ? LIMIT 1");
        if (!$stmt) {
            $error = 'Database error: ' . $conn->error;
            $stmt = null;
        } else {
            $stmt->bind_param("ss", $username, $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                // Don't reveal if user exists (security)
                $success = 'If the provided information matches our records, a password reset request has been sent to the administrator.';
                $stmt->close();
            } else {
                $user = $result->fetch_assoc();
                $stmt->close();
                
                // Get IP address and user agent
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
                
                // Save password reset request to database
                $insertStmt = $conn->prepare("INSERT INTO password_reset_requests (user_id, username, email, reason, ip_address, user_agent, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                if (!$insertStmt) {
                    error_log("Database error preparing password reset request: " . $conn->error);
                    $error = 'Failed to process request. Please try again.';
                } else {
                    $insertStmt->bind_param("isssss", $user['id'], $username, $email, $reason, $ip_address, $user_agent);
                    if (!$insertStmt->execute()) {
                        error_log("Failed to save password reset request: " . $insertStmt->error);
                        $error = 'Failed to save password reset request. Please try again.';
                        $insertStmt->close();
                    } else {
                        $request_id = $conn->insert_id;
                        $insertStmt->close();
                        
                        // Create admin notification for password reset request
                        require_once __DIR__ . '/includes/notification_functions.php';
                        
                        // Get all admin user IDs
                        $adminStmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin'");
                        $adminStmt->execute();
                        $adminResult = $adminStmt->get_result();
                        
                        $notificationCount = 0;
                        $reasonText = !empty($reason) ? htmlspecialchars($reason) : 'Not provided';
                        while ($admin = $adminResult->fetch_assoc()) {
                            $title = "Password Reset Request";
                            $message = "User {$user['fullname']} ({$user['username']}) has requested a password reset. Reason: {$reasonText}";
                            
                            // Use 'incident_created' type as workaround since password_reset_request may not be in enum
                            // The admin will see it in their notifications
                            if (createUserNotification($conn, $admin['id'], 'incident_created', $title, $message, $user['id'], 'user')) {
                                $notificationCount++;
                            }
                        }
                        $adminStmt->close();
                        
                        // Create notify admin URL with secure token
                        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
                        $basePath = dirname(dirname($_SERVER['PHP_SELF']));
                        $token = base64_encode($request_id . '|' . hash('sha256', $user['email'] . $request_id . 'EFMS_SECRET_2025'));
                        $notifyUrl = $baseUrl . $basePath . "/auth/notify_admin_compromised.php?token=" . urlencode($token);
                        
                        // Send email to user with "did you request" confirmation and notify admin option
                        require_once __DIR__ . '/includes/email_functions.php';
                        
                        $emailBody = getForgotPasswordSecurityCheckEmailBody($user['fullname'], $user['username'], $notifyUrl);
                        $emailSent = sendEmailNotification($user['email'], $user['fullname'], "Did You Request a Password Reset?", $emailBody);
                        
                        if (!$emailSent) {
                            error_log("Password Reset: Failed to send email to user: " . $user['email'] . " for request #{$request_id}");
                            // Still show success message but log the error
                        } else {
                            error_log("Password Reset: Email sent successfully to user: " . $user['email'] . " for request #{$request_id}");
                        }
                        
                        // Send email to all admins
                        $adminEmailBody = getForgotPasswordAdminEmailBody($user['fullname'], $user['username'], $user['email'], $reason);
                        $adminEmailsSent = sendEmailToAdmins($conn, "Password Reset Request - {$user['fullname']}", $adminEmailBody);
                        
                        if ($adminEmailsSent === 0) {
                            error_log("Password Reset: Failed to send admin notification emails for password reset request #{$request_id}");
                        } else {
                            error_log("Password Reset: Sent admin notification emails ({$adminEmailsSent} admins) for request #{$request_id}");
                        }
                        
                        $success = 'Your password reset request has been submitted. Please check your email - if you did NOT request this, please notify us immediately using the link in the email. An administrator will review your request and reset your password if approved.';
                    }
                }
            }
        }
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

