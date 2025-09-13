<?php
// otp_service.php - Updated for Hostinger Email

require_once 'db_connect.php';

// For PHPMailer (make sure it's installed via Composer)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Configuration constants
define('OTP_EXPIRY', 300); // 5 minutes in seconds
define('OTP_SECRET', 'FEU_EFMS_2025_Xk9mN3pQ7rT2vB5zL8wY6aF4jH1sD0gE'); // Secure key

// Email configuration - UPDATED FOR HOSTINGER
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_USERNAME', 'feuroosevelt.efms@feurconnect.org'); // Your Hostinger email
define('SMTP_PASSWORD', 'b77vq?zXP5l&'); // Your Hostinger email password
define('SMTP_PORT', 587); // Hostinger uses 587 for TLS
define('SMTP_FROM_EMAIL', 'feuroosevelt.efms@feurconnect.org'); // From address
define('SMTP_FROM_NAME', 'FEU Roosevelt EFMS');

/**
 * Generate a secure random OTP
 * @param int $length Length of OTP (default: 6)
 * @return string Generated OTP
 */
function generateOTP($length = 6) {
    $min = pow(10, $length - 1);
    $max = pow(10, $length) - 1;
    return strval(random_int($min, $max));
}

/**
 * Hash OTP for secure storage
 * @param string $otp Plain OTP
 * @param string $email User email
 * @return string Hashed OTP
 */
function hashOTP($otp, $email) {
    return hash('sha256', $otp . $email . OTP_SECRET);
}

/**
 * Save OTP to database
 * @param mysqli $conn Database connection
 * @param string $email User email  
 * @param string $otp Generated OTP
 * @param int $userId User ID
 * @return bool Success status
 */
function saveOTP($conn, $email, $otp, $userId) {
    // If email is empty, get it from the user record
    if (empty($email)) {
        $stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $email = $row['email'];
        }
        $stmt->close();
        
        // If still no email, return false
        if (empty($email)) {
            error_log("No email found for user ID: $userId");
            return false;
        }
    }
    
    // Hash the OTP for secure storage
    $hashedOTP = hashOTP($otp, $email);
    
    // Calculate expiry time
    $expiryTime = date('Y-m-d H:i:s', time() + OTP_EXPIRY);
    
    // Check if otps table exists, if not create it
    $createTableQuery = "
    CREATE TABLE IF NOT EXISTS `otps` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `email` varchar(255) NOT NULL,
        `otp` varchar(255) NOT NULL,
        `expires_at` datetime NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_email` (`email`),
        KEY `idx_user_id` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";
    
    $conn->query($createTableQuery);
    
    // Create rate limiting table if it doesn't exist
    $createRateLimitTableQuery = "
    CREATE TABLE IF NOT EXISTS `otp_rate_limits` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `identifier` varchar(255) NOT NULL,
        `attempt_count` int(11) NOT NULL DEFAULT 0,
        `first_attempt_at` datetime NOT NULL,
        `last_attempt_at` datetime NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `idx_identifier` (`identifier`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";
    
    $conn->query($createRateLimitTableQuery);
    
    // Delete any existing OTPs for this user
    $deleteStmt = $conn->prepare("DELETE FROM otps WHERE user_id = ?");
    $deleteStmt->bind_param("i", $userId);
    $deleteStmt->execute();
    $deleteStmt->close();
    
    // Insert new OTP
    $insertStmt = $conn->prepare("INSERT INTO otps (user_id, email, otp, expires_at, created_at) VALUES (?, ?, ?, ?, NOW())");
    $insertStmt->bind_param("isss", $userId, $email, $hashedOTP, $expiryTime);
    
    $success = $insertStmt->execute();
    if (!$success) {
        error_log("Failed to save OTP: " . $insertStmt->error);
    }
    $insertStmt->close();
    
    return $success;
}

/**
 * Send OTP via email - Updated for Hostinger
 * @param string $email Recipient email
 * @param string $otp OTP to send
 * @param string $fname First name (optional)
 * @return bool Success status
 */
function sendOTPEmail($email, $otp, $fname = 'User') {
    // Check if PHPMailer is available
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        // Try to load via Composer
        if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
            require __DIR__ . '/../vendor/autoload.php';
        } else {
            error_log("PHPMailer not found. Please install via Composer or include manually.");
            return false;
        }
    }
    
    $mail = new PHPMailer(true);
    
    try {
        // Server settings for Hostinger
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        
        // Additional Hostinger-specific settings
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($email, $fname);
        $mail->addReplyTo(SMTP_FROM_EMAIL, 'No Reply');
        
        // Content
        $expiryMinutes = OTP_EXPIRY / 60;
        $mail->isHTML(true);
        $mail->Subject = 'Your Authentication Code - FEU Roosevelt Marikina EFMS';
        
        $mail->Body = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e4e4e4; border-radius: 10px; }
                .header { text-align: center; margin-bottom: 30px; }
                .logo { color: #15803d; }
                .otp-box { background-color: #f5f5f5; padding: 20px; font-size: 32px; font-weight: bold; text-align: center; letter-spacing: 8px; border-radius: 8px; margin: 30px 0; color: #15803d; border: 2px solid #15803d; }
                .warning { color: #dc2626; font-weight: bold; margin: 20px 0; padding: 10px; background-color: #fef2f2; border-left: 4px solid #dc2626; }
                .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e4e4e4; color: #777; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 class='logo'>FEU Roosevelt Marikina</h1>
                    <h3>Equipment & Facility Management System</h3>
                </div>
                
                <h2>Hello, {$fname}!</h2>
                <p>Your one-time password for logging into EFMS is:</p>
                
                <div class='otp-box'>{$otp}</div>
                
                <p>This code will expire in <strong>{$expiryMinutes} minutes</strong>.</p>
                
                <div class='warning'>
                    ⚠️ Security Notice: Never share this code with anyone. FEU staff will never ask for your OTP.
                </div>
                
                <div class='footer'>
                    <p>If you didn't request this code, please ignore this message and consider changing your password.</p>
                    <p>This is an automated message, please do not reply to this email.</p>
                    <p>&copy; 2025 FEU Roosevelt Marikina. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // Plain text alternative
        $mail->AltBody = "Your OTP for FEU Roosevelt EFMS is: {$otp}\n\nThis code expires in {$expiryMinutes} minutes.\n\nIf you didn't request this, please ignore this message.";
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("PHPMailer Error: {$mail->ErrorInfo}");
        error_log("Exception: " . $e->getMessage());
        return false;
    }
}

/**
 * Verify OTP
 * @param mysqli $conn Database connection
 * @param string $email User email
 * @param string $userOTP OTP entered by user
 * @return array Result with success status and message
 */
function verifyOTP($conn, $email, $userOTP) {
    // Hash the user-provided OTP
    $hashedUserOTP = hashOTP($userOTP, $email);
    
    // Retrieve stored OTP
    $stmt = $conn->prepare("
        SELECT otp, expires_at
        FROM otps 
        WHERE email = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        return ['success' => false, 'message' => 'No OTP found. Please request a new one.'];
    }
    
    $row = $result->fetch_assoc();
    $stmt->close();
    
    // Check if OTP has expired
    $expiryTime = strtotime($row['expires_at']);
    $currentTime = time();
    
    if ($currentTime > $expiryTime) {
        return ['success' => false, 'message' => 'OTP has expired. Please request a new one.', 'expired' => true];
    }
    
    // Compare OTPs
    if ($hashedUserOTP !== $row['otp']) {
        return ['success' => false, 'message' => 'Invalid OTP. Please try again.'];
    }
    
    // OTP is valid - delete it to prevent reuse
    $deleteStmt = $conn->prepare("DELETE FROM otps WHERE email = ?");
    $deleteStmt->bind_param("s", $email);
    $deleteStmt->execute();
    $deleteStmt->close();
    
    return ['success' => true, 'message' => 'OTP verified successfully'];
}

/**
 * Resend OTP
 * @param mysqli $conn Database connection
 * @param string $email User email
 * @return array Result with success status and message
 */
function resendOTP($conn, $email) {
    // Check rate limiting first
    if (!checkOTPRateLimit($conn, $email)) {
        return ['success' => false, 'message' => 'Too many OTP requests. Please wait 15 minutes before requesting again.'];
    }
    
    // Check if user exists
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        // Don't reveal if email exists (security)
        return ['success' => true, 'message' => 'If your email exists in our system, a new OTP has been sent.'];
    }
    
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Generate new OTP
    $otp = generateOTP();
    
    // Save OTP
    if (saveOTP($conn, $email, $otp, $user['id'])) {
        // Send email
        if (sendOTPEmail($email, $otp)) {
            return ['success' => true, 'message' => 'New OTP has been sent to your email.'];
        } else {
            return ['success' => false, 'message' => 'Failed to send OTP email. Please check email configuration.'];
        }
    }
    
    return ['success' => false, 'message' => 'Failed to generate OTP. Please try again.'];
}

/**
 * Check rate limiting for OTP requests
 * @param mysqli $conn Database connection
 * @param string $email User email
 * @param int $maxAttempts Maximum attempts allowed
 * @param int $windowMinutes Time window in minutes
 * @return bool True if rate limit not exceeded
 */
function checkOTPRateLimit($conn, $email, $maxAttempts = 5, $windowMinutes = 15) {
    // First, clean up old entries
    $cleanupStmt = $conn->prepare("DELETE FROM otp_rate_limits WHERE last_attempt_at < DATE_SUB(NOW(), INTERVAL ? MINUTE)");
    $cleanupStmt->bind_param("i", $windowMinutes);
    $cleanupStmt->execute();
    $cleanupStmt->close();
    
    // Check current attempts
    $stmt = $conn->prepare("SELECT attempt_count, TIMESTAMPDIFF(MINUTE, first_attempt_at, NOW()) as minutes_passed FROM otp_rate_limits WHERE identifier = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // First attempt - create entry
        $insertStmt = $conn->prepare("INSERT INTO otp_rate_limits (identifier, attempt_count, first_attempt_at, last_attempt_at) VALUES (?, 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE attempt_count = 1, first_attempt_at = NOW(), last_attempt_at = NOW()");
        $insertStmt->bind_param("s", $email);
        $insertStmt->execute();
        $insertStmt->close();
        $stmt->close();
        return true;
    }
    
    $row = $result->fetch_assoc();
    $stmt->close();
    
    // If window has passed, reset the counter
    if ($row['minutes_passed'] >= $windowMinutes) {
        $resetStmt = $conn->prepare("UPDATE otp_rate_limits SET attempt_count = 1, first_attempt_at = NOW(), last_attempt_at = NOW() WHERE identifier = ?");
        $resetStmt->bind_param("s", $email);
        $resetStmt->execute();
        $resetStmt->close();
        return true;
    }
    
    // Check if under limit
    if ($row['attempt_count'] < $maxAttempts) {
        $updateStmt = $conn->prepare("UPDATE otp_rate_limits SET attempt_count = attempt_count + 1, last_attempt_at = NOW() WHERE identifier = ?");
        $updateStmt->bind_param("s", $email);
        $updateStmt->execute();
        $updateStmt->close();
        return true;
    }
    
    return false;
}

/**
 * Clean up expired OTPs (run as cron job)
 */
function cleanupExpiredOTPs($conn) {
    $stmt = $conn->prepare("DELETE FROM otps WHERE expires_at < NOW()");
    $affectedRows = $stmt->execute() ? $stmt->affected_rows : 0;
    $stmt->close();
    
    error_log("Cleaned up {$affectedRows} expired OTPs");
    return $affectedRows;
}

/**
 * Test email configuration
 * @return bool Success status
 */
function testEmailConfiguration() {
    $testEmail = SMTP_USERNAME; // Send test to yourself
    $testOTP = "123456";
    
    echo "Testing email configuration...\n";
    echo "SMTP Host: " . SMTP_HOST . "\n";
    echo "SMTP Username: " . SMTP_USERNAME . "\n";
    echo "SMTP Port: " . SMTP_PORT . "\n";
    
    $result = sendOTPEmail($testEmail, $testOTP, "Test User");
    
    if ($result) {
        echo "✅ Email configuration test PASSED\n";
        return true;
    } else {
        echo "❌ Email configuration test FAILED\n";
        return false;
    }
}

?>