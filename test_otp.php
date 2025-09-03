<?php
require_once 'otp_service.php';

// Test email sending
$testResult = sendOTPEmail('your-test-email@gmail.com', '123456', 'Test User');

if ($testResult) {
    echo "Email sent successfully!";
} else {
    echo "Email sending failed. Check error logs.";
}
?>