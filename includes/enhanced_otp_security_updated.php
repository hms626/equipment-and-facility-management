<?php
// enhanced_otp_security_updated.php - Updated for existing database structure

/**
 * Enhanced IP-based rate limiting
 */
function checkIPRateLimit($conn, $ip, $maxAttempts = 10, $windowMinutes = 15) {
    // Clean up old entries
    $cleanupStmt = $conn->prepare("DELETE FROM otp_rate_limits WHERE last_attempt_at < DATE_SUB(NOW(), INTERVAL ? MINUTE)");
    $cleanupStmt->bind_param("i", $windowMinutes);
    $cleanupStmt->execute();
    $cleanupStmt->close();
    
    // Check IP attempts
    $stmt = $conn->prepare("SELECT attempt_count, TIMESTAMPDIFF(MINUTE, first_attempt_at, NOW()) as minutes_passed FROM otp_rate_limits WHERE identifier = ? AND type = 'ip'");
    $stmt->bind_param("s", $ip);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // First attempt
        $insertStmt = $conn->prepare("INSERT INTO otp_rate_limits (identifier, type, attempt_count, first_attempt_at, last_attempt_at) VALUES (?, 'ip', 1, NOW(), NOW())");
        if ($insertStmt) {
            $insertStmt->bind_param("s", $ip);
            $success = $insertStmt->execute();
            $insertStmt->close();
            $stmt->close();
            if (!$success) {
                error_log("Failed to insert IP rate limit record: " . $conn->error);
                return false;
            }
            return true;
        } else {
            error_log("Failed to prepare IP rate limit insert statement: " . $conn->error);
            $stmt->close();
            return false;
        }
    }
    
    $row = $result->fetch_assoc();
    $stmt->close();
    
    // Reset if window passed
    if ($row['minutes_passed'] >= $windowMinutes) {
        $resetStmt = $conn->prepare("UPDATE otp_rate_limits SET attempt_count = 1, first_attempt_at = NOW(), last_attempt_at = NOW() WHERE identifier = ? AND type = 'ip'");
        $resetStmt->bind_param("s", $ip);
        $resetStmt->execute();
        $resetStmt->close();
        return true;
    }
    
    // Check if limit exceeded
    if ($row['attempt_count'] >= $maxAttempts) {
        return false;
    }
    
    // Increment counter
    $updateStmt = $conn->prepare("UPDATE otp_rate_limits SET attempt_count = attempt_count + 1, last_attempt_at = NOW() WHERE identifier = ? AND type = 'ip'");
    $updateStmt->bind_param("s", $ip);
    $updateStmt->execute();
    $updateStmt->close();
    
    return true;
}

// Note: detectSuspiciousActivity() function is defined in security_functions.php

// Note: logSecurityEvent(), blockIP(), and isIPBlocked() functions are defined in security_functions.php

/**
 * Enhanced OTP security check
 */
function enhancedOTPSecurityCheck($conn) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    // Check if IP is blocked
    if (isIPBlocked($conn, $ip)) {
        logSecurityEvent($conn, 'BLOCKED_IP_ACCESS', $ip, 0, 'Attempted access from blocked IP');
        return ['success' => false, 'message' => 'Access denied. IP temporarily blocked.'];
    }
    
    // Check IP rate limiting
    if (!checkIPRateLimit($conn, $ip)) {
        logSecurityEvent($conn, 'RATE_LIMIT_EXCEEDED', $ip, 0, 'IP rate limit exceeded');
        blockIP($conn, $ip, 1800); // Block for 30 minutes (1800 seconds)
        return ['success' => false, 'message' => 'Too many requests from this IP. Access temporarily blocked.'];
    }
    
    // Check for suspicious activity
    if (detectSuspiciousActivity($conn, $ip, $userAgent)) {
        logSecurityEvent($conn, 'SUSPICIOUS_ACTIVITY', $ip, 0, 'Automated request detected');
        blockIP($conn, $ip, 3600); // Block for 1 hour (3600 seconds)
        return ['success' => false, 'message' => 'Suspicious activity detected. Access blocked.'];
    }
    
    return ['success' => true];
}

/**
 * Get attack monitoring data
 */
function getAttackMonitoring($conn) {
    $stmt = $conn->prepare("
        SELECT 
            ip_address,
            COUNT(*) as total_attempts,
            COUNT(DISTINCT action) as attack_types,
            MIN(created_at) as first_attempt,
            MAX(created_at) as last_attempt,
            GROUP_CONCAT(DISTINCT action) as events
        FROM security_logs 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        AND action IN ('RATE_LIMIT_EXCEEDED', 'SUSPICIOUS_ACTIVITY', 'BLOCKED_IP_ACCESS', 'OTP_ABUSE')
        GROUP BY ip_address
        HAVING total_attempts > 5
        ORDER BY total_attempts DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    $attacks = [];
    while ($row = $result->fetch_assoc()) {
        $attacks[] = $row;
    }
    $stmt->close();
    return $attacks;
}
?>
