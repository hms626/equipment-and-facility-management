<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/security_functions.php';

// Set JSON header
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Rate limiting for CAPTCHA generation
$client_ip = getClientIP();
if (isRateLimited($conn ?? null, $client_ip, 'captcha_generate', 20, 300)) {
    http_response_code(429);
    echo json_encode([
        'error' => 'Too many CAPTCHA requests',
        'message' => 'Please wait before requesting a new code'
    ]);
    exit();
}

// Log CAPTCHA generation for rate limiting
if (isset($conn)) {
    logSecurityEvent($conn, 'captcha_generate', $client_ip);
}

try {
    // Generate new enhanced CAPTCHA
    $captcha = generateEnhancedCaptcha();
    
    // Return JSON response
    echo json_encode([
        'success' => true,
        'captcha' => $captcha,
        'answer' => $captcha, // For the hidden field
        'generated_at' => time()
    ]);
    
} catch (Exception $e) {
    error_log("CAPTCHA generation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to generate CAPTCHA',
        'message' => 'Please refresh the page and try again'
    ]);
}

exit();
?>