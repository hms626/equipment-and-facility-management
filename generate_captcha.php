<?php
session_start();
require 'security_functions.php';

// Set JSON header
header('Content-Type: application/json');

// Generate new CAPTCHA
$captcha = generateCaptcha();

// Return JSON response
echo json_encode([
    'captcha' => $captcha,
    'answer' => $captcha // For the hidden field
]);
exit();
?>