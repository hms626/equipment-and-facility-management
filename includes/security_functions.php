<?php
/**
 * Security Functions for Enhanced Login Protection
 */

/**
 * Get the real client IP address
 */
function getClientIP() {
    $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
    
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                
                if (filter_var($ip, FILTER_VALIDATE_IP, 
                    FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

/**
 * Check if an IP address is temporarily blocked
 */
function isIPBlocked($conn, $ip) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) as block_count 
        FROM ip_blocks 
        WHERE ip_address = ? 
        AND expires_at > NOW() 
        AND status = 'active'
    ");
    
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param("s", $ip);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['block_count'] > 0;
}

/**
 * Check rate limiting for specific actions
 */
function isRateLimited($conn, $ip, $action, $limit = 10, $window = 300) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) as attempt_count 
        FROM security_logs 
        WHERE ip_address = ? 
        AND action = ? 
        AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
    ");
    
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param("ssi", $ip, $action, $window);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['attempt_count'] >= $limit;
}

/**
 * Get ACTIVE failed login attempts for an IP address (improved version)
 * This excludes attempts that have been "cleared" by successful logins
 */
function getActiveFailedAttemptsForIP($conn, $ip, $window = 3600) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) as failed_count 
        FROM security_logs 
        WHERE ip_address = ? 
        AND action IN ('login_failed', 'captcha_failed', 'invalid_input')
        AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        AND (details IS NULL OR details NOT LIKE '%[Cleared]%')
    ");
    
    if (!$stmt) {
        return 0;
    }
    
    $stmt->bind_param("si", $ip, $window);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return (int)$row['failed_count'];
}

/**
 * Get ACTIVE failed login attempts for a specific user (username or user_id)
 * This excludes attempts that have been "cleared" by successful logins
 */
function getActiveFailedAttemptsForUser($conn, $user_id, $window = 3600) {
    if ($user_id <= 0) {
        return 0;
    }
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) as failed_count 
        FROM security_logs 
        WHERE user_id = ? 
        AND action IN ('login_failed', 'captcha_failed', 'invalid_input')
        AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        AND (details IS NULL OR details NOT LIKE '%[Cleared]%')
    ");
    
    if (!$stmt) {
        return 0;
    }
    
    $stmt->bind_param("ii", $user_id, $window);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return (int)$row['failed_count'];
}

/**
 * Get ACTIVE failed login attempts for a username (by searching details field)
 * Used when user_id is not yet known (e.g., username not found)
 */
function getActiveFailedAttemptsForUsername($conn, $username, $window = 3600) {
    $username_pattern = '%Username not found: ' . $username . '%';
    $stmt = $conn->prepare("
        SELECT COUNT(*) as failed_count 
        FROM security_logs 
        WHERE details LIKE ? 
        AND action IN ('login_failed', 'captcha_failed', 'invalid_input')
        AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        AND (details IS NULL OR details NOT LIKE '%[Cleared]%')
    ");
    
    if (!$stmt) {
        return 0;
    }
    
    $stmt->bind_param("si", $username_pattern, $window);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return (int)$row['failed_count'];
}

/**
 * Get failed login attempts for an IP address (legacy function)
 */
function getFailedAttemptsForIP($conn, $ip, $window = 3600) {
    return getActiveFailedAttemptsForIP($conn, $ip, $window);
}

/**
 * Check if IP has recent successful login
 */
function hasRecentSuccessfulLogin($conn, $ip, $window = 300) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) as success_count 
        FROM security_logs 
        WHERE ip_address = ? 
        AND action = 'login_success'
        AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
    ");
    
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param("si", $ip, $window);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['success_count'] > 0;
}

/**
 * Record a failed login attempt
 */
function recordFailedAttempt($conn, $ip) {
    $failed_attempts = getActiveFailedAttemptsForIP($conn, $ip, 3600); // Last hour
    
    // Block IP after 10 failed attempts in 1 hour
    if ($failed_attempts >= 10) {
        blockIP($conn, $ip, 1800); // Block for 30 minutes
    }
}

/**
 * Block an IP address temporarily
 */
function blockIP($conn, $ip, $duration = 3600) {
    $expires_at = date('Y-m-d H:i:s', time() + $duration);
    
    $stmt = $conn->prepare("
        INSERT INTO ip_blocks (ip_address, reason, expires_at, created_at) 
        VALUES (?, 'Too many failed attempts', ?, NOW())
        ON DUPLICATE KEY UPDATE 
        expires_at = ?, 
        attempt_count = attempt_count + 1,
        updated_at = NOW()
    ");
    
    if ($stmt) {
        $stmt->bind_param("sss", $ip, $expires_at, $expires_at);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Log security events
 */
function logSecurityEvent($conn, $action, $ip, $user_id = 0, $details = '') {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    
    $stmt = $conn->prepare("
        INSERT INTO security_logs 
        (user_id, ip_address, action, details, user_agent, referer, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    if ($stmt) {
        $stmt->bind_param("isssss", $user_id, $ip, $action, $details, $user_agent, $referer);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Validate and sanitize input based on type
 */
function validateAndSanitizeInput($input, $type) {
    if (!isset($input) || $input === '') {
        return false;
    }
    
    $input = trim($input);
    
    switch ($type) {
        case 'username':
            // Username: 3-50 characters, allow email format
            if (strlen($input) < 3 || strlen($input) > 50) {
                return false;
            }
            if (!preg_match('/^[a-zA-Z0-9_.-@]+$/', $input)) {
                return false;
            }
            return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
            
        case 'password':
            // Password: 8-128 characters
            if (strlen($input) < 8 || strlen($input) > 128) {
                return false;
            }
            return $input; // Don't sanitize password, just validate length
            
        case 'email':
            if (!filter_var($input, FILTER_VALIDATE_EMAIL)) {
                return false;
            }
            if (strlen($input) > 254) { // RFC 5321 limit
                return false;
            }
            return strtolower($input);
            
        case 'otp':
            // OTP: exactly 6 digits/letters
            if (strlen($input) !== 6) {
                return false;
            }
            if (!preg_match('/^[A-Z0-9]{6}$/', strtoupper($input))) {
                return false;
            }
            return strtoupper($input);
            
        default:
            return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Generate basic CAPTCHA code (legacy function)
 */
function generateCaptcha() {
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Removed ambiguous characters
    $captcha = '';
    
    for ($i = 0; $i < 6; $i++) {
        $captcha .= $characters[random_int(0, strlen($characters) - 1)];
    }
    
    $_SESSION['captcha_answer'] = $captcha;
    return $captcha;
}

/**
 * Generate enhanced CAPTCHA code with better security
 */
function generateEnhancedCaptcha() {
    // Use a more diverse character set but avoid confusing characters
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $captcha = '';
    
    // Generate 6 character code
    for ($i = 0; $i < 6; $i++) {
        $captcha .= $chars[random_int(0, strlen($chars) - 1)];
    }
    
    // Store in session with additional security
    $_SESSION['captcha_answer'] = $captcha;
    $_SESSION['captcha_generated_at'] = time();
    $_SESSION['captcha_attempts'] = 0;
    
    return $captcha;
}

/**
 * Validate CAPTCHA with enhanced security
 */
function validateEnhancedCaptcha($input, $session_answer) {
    // Check if CAPTCHA exists
    if (!isset($_SESSION['captcha_answer']) || !isset($_SESSION['captcha_generated_at'])) {
        return false;
    }
    
    // Check CAPTCHA expiry (5 minutes)
    if ((time() - $_SESSION['captcha_generated_at']) > 300) {
        unset($_SESSION['captcha_answer']);
        unset($_SESSION['captcha_generated_at']);
        return false;
    }
    
    // Increment attempt counter
    $_SESSION['captcha_attempts'] = ($_SESSION['captcha_attempts'] ?? 0) + 1;
    
    // Max 3 attempts per CAPTCHA
    if ($_SESSION['captcha_attempts'] > 3) {
        unset($_SESSION['captcha_answer']);
        unset($_SESSION['captcha_generated_at']);
        unset($_SESSION['captcha_attempts']);
        return false;
    }
    
    // Validate input
    $input = strtoupper(trim($input));
    $result = hash_equals($session_answer, $input);
    
    // Clear CAPTCHA on success
    if ($result) {
        unset($_SESSION['captcha_answer']);
        unset($_SESSION['captcha_generated_at']);
        unset($_SESSION['captcha_attempts']);
    }
    
    return $result;
}

/**
 * Get role-based redirect URL
 */
function getRoleBasedRedirect($role) {
    switch ($role) {
        case 'admin':
            return 'admin/dashboard.php';
        case 'student':
            return 'student/dashboard.php';
        case 'faculty':
            return 'faculty/dashboard.php';
        default:
            return 'dashboard.php';
    }
}

/**
 * Check if session is valid and secure
 */
function isValidSession() {
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        return false;
    }
    
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        return false;
    }
    
    // Check session timeout (configurable, default 24 hours)
    $timeout = isset($_SESSION['login_time']) ? (int)$_SESSION['login_time'] : time();
    $session_duration = 86400; // Default 24 hours
    
    if ((time() - $timeout) > $session_duration) {
        return false;
    }
    
    // Check if session IP matches (basic session hijacking prevention)
    if (isset($_SESSION['login_ip'])) {
        $current_ip = getClientIP();
        if ($_SESSION['login_ip'] !== $current_ip) {
            // Log suspicious activity but don't immediately invalidate
            // (user might be on mobile/changing networks)
            error_log("Session IP mismatch: Expected {$_SESSION['login_ip']}, got {$current_ip}");
        }
    }
    
    return true;
}

/**
 * Clear failed attempts after successful login (IMPROVED VERSION)
 */
function clearFailedAttemptsForIP($conn, $ip) {
    // Mark failed attempts as cleared instead of deleting them
    $stmt = $conn->prepare("
        UPDATE security_logs 
        SET details = CASE 
            WHEN details IS NULL THEN '[Cleared after successful login]'
            WHEN details NOT LIKE '%[Cleared]%' THEN CONCAT(details, ' [Cleared]')
            ELSE details
        END
        WHERE ip_address = ? 
        AND action IN ('login_failed', 'captcha_failed', 'invalid_input')
        AND created_at > DATE_SUB(NOW(), INTERVAL 2 HOUR)
        AND (details IS NULL OR details NOT LIKE '%[Cleared]%')
    ");
    
    if ($stmt) {
        $stmt->bind_param("s", $ip);
        $result = $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        
        // Log the clearing action
        if ($affected_rows > 0) {
            logSecurityEvent($conn, 'failed_attempts_cleared', $ip, 0, "Cleared $affected_rows failed attempts");
        }
        
        return $result;
    }
    
    return false;
}

/**
 * Force reset CAPTCHA for an IP (for emergency reset)
 */
function forceResetCaptchaForIP($conn, $ip) {
    // Clear all failed attempts for this IP
    clearFailedAttemptsForIP($conn, $ip);
    
    // Clear session CAPTCHA data
    unset($_SESSION['captcha_answer']);
    unset($_SESSION['captcha_generated_at']);
    unset($_SESSION['captcha_attempts']);
    
    // Log the reset
    logSecurityEvent($conn, 'captcha_force_reset', $ip, 0, 'CAPTCHA manually reset');
    
    return true;
}

/**
 * Get CAPTCHA status for debugging
 */
function getCaptchaDebugInfo($conn, $ip) {
    $failed_attempts = getActiveFailedAttemptsForIP($conn, $ip);
    $recent_success = hasRecentSuccessfulLogin($conn, $ip, 900);
    $should_show = $failed_attempts >= 2 && !$recent_success;
    
    return [
        'ip' => $ip,
        'failed_attempts' => $failed_attempts,
        'recent_success' => $recent_success,
        'should_show_captcha' => $should_show,
        'captcha_in_session' => isset($_SESSION['captcha_answer']),
        'captcha_generated_at' => $_SESSION['captcha_generated_at'] ?? null,
        'captcha_attempts' => $_SESSION['captcha_attempts'] ?? 0
    ];
}

/**
 * Secure session start with enhanced security
 */
function secureSessionStart() {
    // Set secure session parameters
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', 1);
    
    // Set session timeout
    ini_set('session.gc_maxlifetime', 86400); // 24 hours
    ini_set('session.cookie_lifetime', 86400);
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Clean expired security data
 */
function cleanupSecurityData($conn) {
    // Remove old security logs (keep for 30 days)
    $stmt = $conn->prepare("DELETE FROM security_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    if ($stmt) {
        $stmt->execute();
        $stmt->close();
    }
    
    // Remove expired IP blocks
    $stmt = $conn->prepare("DELETE FROM ip_blocks WHERE expires_at < NOW()");
    if ($stmt) {
        $stmt->execute();
        $stmt->close();
    }
    
    // Remove old OTP records (keep for 1 hour)
    $stmt = $conn->prepare("DELETE FROM otp_codes WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    if ($stmt) {
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Detect suspicious patterns in login attempts
 */
function detectSuspiciousActivity($conn, $ip, $user_id = null) {
    $suspicious_patterns = [];
    
    // Check for rapid login attempts
    $stmt = $conn->prepare("
        SELECT COUNT(*) as rapid_attempts 
        FROM security_logs 
        WHERE ip_address = ? 
        AND action = 'login_attempt' 
        AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
    ");
    
    if ($stmt) {
        $stmt->bind_param("s", $ip);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        if ($row['rapid_attempts'] > 10) {
            $suspicious_patterns[] = 'rapid_login_attempts';
        }
    }
    
    // Check for multiple usernames from same IP
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT user_id) as unique_users 
        FROM security_logs 
        WHERE ip_address = ? 
        AND action = 'login_attempt' 
        AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        AND user_id > 0
    ");
    
    if ($stmt) {
        $stmt->bind_param("s", $ip);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        if ($row['unique_users'] > 5) {
            $suspicious_patterns[] = 'multiple_usernames';
        }
    }
    
    return $suspicious_patterns;
}

/**
 * Generate secure token
 */
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Hash sensitive data
 */
function hashSensitiveData($data) {
    return hash('sha256', $data . (defined('HASH_SALT') ? HASH_SALT : 'default_salt'));
}

/**
 * Check password strength
 */
function checkPasswordStrength($password) {
    $score = 0;
    $feedback = [];
    
    // Length check
    if (strlen($password) >= 8) $score += 1;
    else $feedback[] = "Use at least 8 characters";
    
    // Complexity checks
    if (preg_match('/[a-z]/', $password)) $score += 1;
    else $feedback[] = "Include lowercase letters";
    
    if (preg_match('/[A-Z]/', $password)) $score += 1;
    else $feedback[] = "Include uppercase letters";
    
    if (preg_match('/[0-9]/', $password)) $score += 1;
    else $feedback[] = "Include numbers";
    
    if (preg_match('/[^a-zA-Z0-9]/', $password)) $score += 1;
    else $feedback[] = "Include special characters";
    
    // Length bonus
    if (strlen($password) >= 12) $score += 1;
    
    return [
        'score' => $score,
        'max_score' => 6,
        'strength' => $score < 3 ? 'weak' : ($score < 5 ? 'medium' : 'strong'),
        'feedback' => $feedback
    ];
}
?>