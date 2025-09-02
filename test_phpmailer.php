<?php
// test_phpmailer.php - Test if PHPMailer works

require 'vendor/autoload.php';
require 'db_connect.php';
require 'otp_service.php';

use PHPMailer\PHPMailer\PHPMailer;

echo "<h2>PHPMailer OTP Test</h2>";
echo "<hr>";

// 1. Check PHPMailer installation
echo "<h3>1. PHPMailer Installation</h3>";
if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo "✅ PHPMailer is installed correctly<br>";
} else {
    echo "❌ PHPMailer NOT found. Run: composer require phpmailer/phpmailer<br>";
    exit;
}

// 2. Check vendor folder
echo "<h3>2. Vendor Folder</h3>";
if (file_exists('vendor/autoload.php')) {
    echo "✅ Vendor autoload found<br>";
} else {
    echo "❌ Vendor folder missing. Run composer install<br>";
    exit;
}

// 3. Test OTP Generation
echo "<h3>3. OTP Generation</h3>";
$testOTP = generateOTP();
echo "✅ Generated OTP: <strong>$testOTP</strong><br>";

// 4. Test Email Sending
echo "<h3>4. Email Sending Test</h3>";
$testEmail = SMTP_USERNAME; // Send to yourself for testing
echo "Sending to: <strong>$testEmail</strong><br>";
echo "Using Gmail: <strong>" . SMTP_USERNAME . "</strong><br><br>";

if (sendOTPEmail($testEmail, $testOTP)) {
    echo "✅ <strong style='color:green;font-size:20px;'>SUCCESS! Email sent!</strong><br>";
    echo "📧 Check your inbox for an email with OTP: <strong>$testOTP</strong><br>";
} else {
    echo "❌ <strong style='color:red;'>Email failed!</strong><br>";
    echo "Check your credentials in otp_service.php<br>";
    echo "Make sure:<br>";
    echo "- 2-Step Verification is ON in Gmail<br>";
    echo "- You're using App Password (not regular password)<br>";
    echo "- The App Password is copied correctly with spaces<br>";
}

// 5. Show configuration (hidden password)
echo "<h3>5. Current Configuration</h3>";
echo "<pre>";
echo "SMTP Host: " . SMTP_HOST . "\n";
echo "SMTP Port: " . SMTP_PORT . "\n";
echo "SMTP Username: " . SMTP_USERNAME . "\n";
echo "SMTP Password: " . (defined('SMTP_PASSWORD') ? '***hidden***' : 'NOT SET') . "\n";
echo "</pre>";
?>