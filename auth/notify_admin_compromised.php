<?php
// Security: No session start needed - this is a token-based endpoint
// Do NOT start session to prevent any potential session hijacking
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/email_functions.php';

// Security headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");

// Handle GET request with token
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    $token = $_GET['token'] ?? '';
    
    if (empty($token)) {
        die('Invalid request. Missing token.');
    }
    
    // Decode token
    $decoded = base64_decode($token, true); // strict mode
    if (!$decoded) {
        die('Invalid token format.');
    }
    
    // Parse token: request_id|hash
    $parts = explode('|', $decoded);
    if (count($parts) !== 2) {
        die('Invalid token format.');
    }
    
    $request_id = (int)$parts[0];
    $expected_hash = $parts[1];
    
    // Validate request_id is a positive integer
    if ($request_id <= 0) {
        die('Invalid request ID.');
    }
    
    // Get the password reset request - only allow if status is 'pending'
    $stmt = $conn->prepare("SELECT prr.*, u.fname, u.mname, u.lname, u.email FROM password_reset_requests prr 
                           INNER JOIN users u ON prr.user_id = u.id 
                           WHERE prr.id = ? AND prr.status = 'pending' LIMIT 1");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        // Show user-friendly HTML page without revealing details
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8" />
            <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
            <title>Request Already Processed | EFMS</title>
            <link rel="icon" type="image/png" href="../assets/logo.png">
            <script src="https://cdn.tailwindcss.com"></script>
            <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
            <style>
                body { font-family: 'Poppins', sans-serif; }
            </style>
        </head>
        <body class="bg-gradient-to-br from-yellow-50 via-white to-orange-50 min-h-screen flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
                <div class="text-center mb-6">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-yellow-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <h1 class="text-2xl font-bold text-gray-800 mb-2">Request Already Processed</h1>
                    <p class="text-gray-600 text-sm">This request has been handled</p>
                </div>

                <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-green-700 text-sm">
                    <p class="font-semibold mb-2">✅ No Action Needed</p>
                    <p>This password reset request has already been processed or cancelled. The administrator has been notified of your security concern.</p>
                </div>

                <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg text-blue-800 text-sm">
                    <p class="font-semibold mb-2">ℹ️ What This Means:</p>
                    <p>If you reported this as a security issue, the administrator has been notified and will take appropriate action to secure your account.</p>
                </div>

                <div class="text-center mt-6">
                    <a href="../login.php" class="text-blue-600 hover:text-blue-700 font-semibold">Back to Login</a>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
    
    $request = $result->fetch_assoc();
    $stmt->close();
    
    // Verify hash - prevent tampering
    $calculated_hash = hash('sha256', $request['email'] . $request_id . 'EFMS_SECRET_2025');
    if (!hash_equals($calculated_hash, $expected_hash)) {
        // Log potential security breach
        error_log("SECURITY WARNING: Invalid token hash attempted for password reset request #{$request_id}");
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8" />
            <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
            <title>Security Verification Failed | EFMS</title>
            <link rel="icon" type="image/png" href="../assets/logo.png">
            <script src="https://cdn.tailwindcss.com"></script>
            <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
            <style>
                body { font-family: 'Poppins', sans-serif; }
            </style>
        </head>
        <body class="bg-gradient-to-br from-red-50 via-white to-orange-50 min-h-screen flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
                <div class="text-center mb-6">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-red-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <h1 class="text-2xl font-bold text-gray-800 mb-2">Security Verification Failed</h1>
                    <p class="text-gray-600 text-sm">Invalid or tampered security token</p>
                </div>

                <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm">
                    <p class="font-semibold mb-2">🚨 Security Alert</p>
                    <p>The security token in this link is invalid or has been tampered with. For your safety, this request cannot be processed.</p>
                </div>

                <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg text-blue-800 text-sm">
                    <p class="font-semibold mb-2">💡 What to Do:</p>
                    <p>If you need to report a compromised email account, please use the link from your most recent password reset email, or contact an administrator directly.</p>
                </div>

                <div class="text-center mt-6 space-y-3">
                    <a href="../forgot_password.php" class="block w-full bg-green-600 text-white py-3 rounded-xl font-semibold hover:bg-green-700 transition-colors">
                        Request New Password Reset
                    </a>
                    <a href="../login.php" class="block text-blue-600 hover:text-blue-700 font-semibold">
                        Back to Login
                    </a>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
    
    // Mark request as compromised and notify admin (only if still pending)
    // Use SELECT ... FOR UPDATE to prevent race conditions
    $conn->begin_transaction();
    
    try {
        // Re-check status with lock to prevent duplicate processing
        $checkStmt = $conn->prepare("SELECT id, status FROM password_reset_requests WHERE id = ? FOR UPDATE");
        $checkStmt->bind_param("i", $request_id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows === 0 || $checkResult->fetch_assoc()['status'] !== 'pending') {
            $checkStmt->close();
            $conn->rollback();
            ?>
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8" />
                <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
                <title>Already Processed | EFMS</title>
                <link rel="icon" type="image/png" href="../assets/logo.png">
                <script src="https://cdn.tailwindcss.com"></script>
                <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
                <style>
                    body { font-family: 'Poppins', sans-serif; }
                </style>
            </head>
            <body class="bg-gradient-to-br from-green-50 via-white to-blue-50 min-h-screen flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
                    <div class="text-center mb-6">
                        <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 rounded-full mb-4">
                            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <h1 class="text-2xl font-bold text-gray-800 mb-2">Already Processed</h1>
                        <p class="text-gray-600 text-sm">No action needed</p>
                    </div>

                    <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-green-700 text-sm">
                        <p class="font-semibold mb-2">✅ Request Already Handled</p>
                        <p>This password reset request has already been processed. The administrator has been notified of your security concern and will take appropriate action.</p>
                    </div>

                    <div class="text-center mt-6">
                        <a href="../login.php" class="text-blue-600 hover:text-blue-700 font-semibold">Back to Login</a>
                    </div>
                </div>
            </body>
            </html>
            <?php
            exit();
        }
        $checkStmt->close();
        
        // Update status atomically
        $updateStmt = $conn->prepare("UPDATE password_reset_requests SET status = 'compromised', admin_notified = 1, processed_at = NOW() WHERE id = ? AND status = 'pending'");
        $updateStmt->bind_param("i", $request_id);
        $updateStmt->execute();
        $affectedRows = $updateStmt->affected_rows;
        $updateStmt->close();
        
        if ($affectedRows === 0) {
            // Another process may have updated it
            $conn->rollback();
            ?>
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8" />
                <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
                <title>Already Processed | EFMS</title>
                <link rel="icon" type="image/png" href="../assets/logo.png">
                <script src="https://cdn.tailwindcss.com"></script>
                <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
                <style>
                    body { font-family: 'Poppins', sans-serif; }
                </style>
            </head>
            <body class="bg-gradient-to-br from-green-50 via-white to-blue-50 min-h-screen flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
                    <div class="text-center mb-6">
                        <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 rounded-full mb-4">
                            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <h1 class="text-2xl font-bold text-gray-800 mb-2">Already Processed</h1>
                        <p class="text-gray-600 text-sm">No action needed</p>
                    </div>

                    <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-green-700 text-sm">
                        <p class="font-semibold mb-2">✅ Request Already Handled</p>
                        <p>This password reset request has already been processed. The administrator has been notified of your security concern and will take appropriate action.</p>
                    </div>

                    <div class="text-center mt-6">
                        <a href="../login.php" class="text-blue-600 hover:text-blue-700 font-semibold">Back to Login</a>
                    </div>
                </div>
            </body>
            </html>
            <?php
            exit();
        }
        
        $conn->commit();
        
        // Get user full name
        $fullName = trim($request['fname'] . ' ' . ($request['mname'] ?? '') . ' ' . $request['lname']);
        
        // Send urgent email to all admins
        $emailBody = getEmailCompromisedNotificationBody($fullName, $request['username'], $request['email']);
        sendEmailToAdmins($conn, "🚨 URGENT: Email Account Compromised - {$fullName}", $emailBody);
        
        // Create admin notification
        require_once __DIR__ . '/../includes/notification_functions.php';
        $adminStmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin'");
        $adminStmt->execute();
        $adminResult = $adminStmt->get_result();
        
        while ($admin = $adminResult->fetch_assoc()) {
            $title = "🚨 URGENT: Email Account Compromised";
            $message = "User {$fullName} ({$request['username']}) has reported that their email account may be compromised. Please review password reset request #{$request_id}.";
            createUserNotification($conn, $admin['id'], 'incident_created', $title, $message, $request['user_id'], 'user');
        }
        $adminStmt->close();
        
        // Show confirmation page (do NOT redirect - stay on this page)
        ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
        <title>Security Alert Sent | EFMS</title>
        <link rel="icon" type="image/png" href="../assets/logo.png">
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Poppins', sans-serif; }
        </style>
    </head>
    <body class="bg-gradient-to-br from-red-50 via-white to-orange-50 min-h-screen flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-red-100 rounded-full mb-4">
                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-gray-800 mb-2">Security Alert Sent</h1>
                <p class="text-gray-600 text-sm">Thank you for reporting this</p>
            </div>

            <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-green-700 text-sm">
                <p class="font-semibold mb-2">✅ Security Alert Confirmed</p>
                <p>The administrator has been notified that your email account may be compromised. They will review your password reset request and take appropriate security measures.</p>
            </div>

            <div class="mb-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-yellow-800 text-sm">
                <p class="font-semibold mb-2">⚠️ What to Do Next:</p>
                <ul class="list-disc list-inside space-y-1">
                    <li>Check your email account for suspicious activity</li>
                    <li>Change your email account password if possible</li>
                    <li>Wait for the administrator to contact you</li>
                    <li>Do not approve any password reset requests you did not make</li>
                </ul>
            </div>

            <div class="text-center mt-6">
                <a href="../login.php" class="text-blue-600 hover:text-blue-700 font-semibold">Back to Login</a>
            </div>
        </div>
    </body>
    </html>
        <?php
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error processing compromised email notification: " . $e->getMessage());
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8" />
            <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
            <title>Processing Error | EFMS</title>
            <link rel="icon" type="image/png" href="../assets/logo.png">
            <script src="https://cdn.tailwindcss.com"></script>
            <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
            <style>
                body { font-family: 'Poppins', sans-serif; }
            </style>
        </head>
        <body class="bg-gradient-to-br from-red-50 via-white to-orange-50 min-h-screen flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
                <div class="text-center mb-6">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-red-100 rounded-full mb-4">
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h1 class="text-2xl font-bold text-gray-800 mb-2">Processing Error</h1>
                    <p class="text-gray-600 text-sm">Unable to process your request</p>
                </div>

                <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm">
                    <p class="font-semibold mb-2">⚠️ Error Occurred</p>
                    <p>An error occurred while processing your security alert. Please try again or contact an administrator directly.</p>
                </div>

                <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg text-blue-800 text-sm">
                    <p class="font-semibold mb-2">💡 What to Do:</p>
                    <p>If you need to report a compromised email account urgently, please contact an administrator directly through your institution's IT support.</p>
                </div>

                <div class="text-center mt-6 space-y-3">
                    <a href="../forgot_password.php" class="block w-full bg-green-600 text-white py-3 rounded-xl font-semibold hover:bg-green-700 transition-colors">
                        Try Again
                    </a>
                    <a href="../login.php" class="block text-blue-600 hover:text-blue-700 font-semibold">
                        Back to Login
                    </a>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
}

// If no token or invalid request method, show a proper error page (do NOT redirect to prevent security issues)
http_response_code(400);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Invalid Request | EFMS</title>
    <link rel="icon" type="image/png" href="../assets/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-red-50 via-white to-orange-50 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-red-100 rounded-full mb-4">
                <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Invalid Request</h1>
            <p class="text-gray-600 text-sm">This link requires a valid security token</p>
        </div>

        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm">
            <p class="font-semibold mb-2">⚠️ Unable to Process Request</p>
            <p>This security link is invalid or has expired. This can happen if:</p>
            <ul class="list-disc list-inside space-y-1 mt-2">
                <li>You accessed this page directly without clicking the link from your email</li>
                <li>The link from the password reset email was copied incorrectly</li>
                <li>The link has expired or the password reset request has already been processed</li>
            </ul>
        </div>

        <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg text-blue-800 text-sm">
            <p class="font-semibold mb-2">📧 How to Get a Valid Token:</p>
            <p class="mb-2">A valid security token is automatically included in the email you receive after submitting a password reset request. To get a valid token:</p>
            <ol class="list-decimal list-inside space-y-1">
                <li>Go to the <strong>Forgot Password</strong> page</li>
                <li>Submit a password reset request with your username and email</li>
                <li>Check your email for a message titled "Did You Request a Password Reset?"</li>
                <li>Click the <strong>"Notify Administrator - Email Compromised"</strong> button in that email</li>
            </ol>
            <p class="mt-2 text-xs">The token is embedded in the link, so you must use the button in the email, not access this page directly.</p>
        </div>

        <div class="mb-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-yellow-800 text-sm">
            <p class="font-semibold mb-2">💡 Alternative:</p>
            <p>If you need to report a compromised email account urgently and don't have access to the email, please contact an administrator directly through your institution's IT support.</p>
        </div>

        <div class="text-center mt-6 space-y-3">
            <a href="../forgot_password.php" class="block w-full bg-green-600 text-white py-3 rounded-xl font-semibold hover:bg-green-700 transition-colors">
                Go to Forgot Password Page
            </a>
            <a href="../login.php" class="block text-blue-600 hover:text-blue-700 font-semibold">
                Back to Login
            </a>
        </div>
    </div>
</body>
</html>
<?php
exit();
?>
