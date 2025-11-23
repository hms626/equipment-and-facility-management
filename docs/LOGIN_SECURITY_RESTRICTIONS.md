# Login Security Restrictions & Configuration

This document outlines all security restrictions, IP blocking rules, CAPTCHA requirements, and other login security measures implemented in the system.

## Table of Contents
1. [Failed Login Attempt Restrictions](#failed-login-attempt-restrictions)
2. [IP Blocking System](#ip-blocking-system)
3. [CAPTCHA Requirements](#captcha-requirements)
4. [Rate Limiting](#rate-limiting)
5. [Account-Level Security](#account-level-security)
6. [Additional Security Measures](#additional-security-measures)
7. [Configuration Settings](#configuration-settings)

---

## Failed Login Attempt Restrictions

### IP-Based Failed Attempts
- **Threshold**: 3 failed attempts trigger CAPTCHA requirement
- **Blocking**: 10 failed attempts in 1 hour = IP blocked for 30 minutes
- **Tracking Window**: Last 1 hour (3600 seconds)
- **Reset**: Failed attempts are cleared after successful login from the same IP

### Account-Level Failed Attempts
- **5 Failed Attempts**: 5-minute delay before next attempt
- **7 Failed Attempts**: 15-minute delay before next attempt
- **10 Failed Attempts**: 30-minute delay before next attempt
- **Tracking**: Failed attempts are stored per user account
- **Reset**: Failed attempts reset to 0 after successful login

### Progressive Delays
Instead of permanent lockouts, the system uses progressive delays:
- After 5 attempts: Wait 5 minutes
- After 7 attempts: Wait 15 minutes
- After 10 attempts: Wait 30 minutes

---

## IP Blocking System

### Automatic IP Blocking
- **Trigger**: 10 failed login attempts from same IP within 1 hour
- **Block Duration**: 30 minutes (1800 seconds)
- **Scope**: Blocks all login attempts from that IP
- **Auto-Expiry**: Blocks automatically expire after the duration

### Manual IP Blocking
Administrators can manually block IPs through the admin panel:
- Permanent blocks
- Temporary blocks with custom duration
- Reason tracking for audit purposes

### IP Block Status Check
The system checks IP blocks on every login attempt:
```php
if (isIPBlocked($conn, $client_ip)) {
    // Access denied
}
```

### Block Expiration
- Expired blocks are automatically cleaned up
- Blocks can be manually removed by administrators
- Block history is logged for security auditing

---

## CAPTCHA Requirements

### When CAPTCHA is Required
- **Trigger**: 3 or more failed login attempts from same IP
- **Exception**: Not required if there was a successful login in the last 15 minutes
- **Scope**: IP-based, not account-based

### CAPTCHA Generation
- **Type**: Enhanced 6-character alphanumeric code
- **Characters**: A-Z, 2-9 (excludes ambiguous characters: 0, O, I, 1)
- **Expiry**: 5 minutes (300 seconds)
- **Max Attempts**: 3 attempts per CAPTCHA code

### CAPTCHA Validation
- Case-insensitive matching
- Timing attack protection using `hash_equals()`
- Automatic expiry after 5 minutes
- Invalid attempts are logged as security events

### CAPTCHA Reset
- Automatically cleared after successful login
- Can be manually reset by administrators
- Reset via URL parameter: `?reset_captcha=1`

---

## Rate Limiting

### Login Attempt Rate Limits
- **Limit**: 30 login attempts per 5 minutes (300 seconds)
- **Scope**: Per IP address
- **Action**: Blocks further attempts for 5 minutes
- **Message**: "Too many rapid login attempts. Please wait 5 minutes before trying again."

### OTP Rate Limits
- **Limit**: Configurable (default: 3 OTP requests per 15 minutes)
- **Scope**: Per email address
- **Action**: Blocks OTP generation for 15 minutes

### Rate Limit Tracking
- Tracks attempts in `security_logs` table
- Uses sliding window approach
- Automatically resets after time window expires

---

## Account-Level Security

### Account Status Checks
The system checks account status before allowing login:
- **Active**: Normal login allowed
- **Locked**: Login denied - "Account is locked. Please contact the administrator."
- **Suspended**: Login denied - "Account is suspended. Please contact the administrator."
- **Deleted**: Account not found (same message as invalid credentials)

### Progressive Account Delays
After multiple failed attempts on a specific account:
- **5 attempts**: 5-minute delay
- **7 attempts**: 15-minute delay
- **10 attempts**: 30-minute delay

### Daily Login Attempt Limits
- **Tracking**: `login_attempts_today` field tracks daily attempts
- **Note**: Currently no hard limit (removed for better UX)
- **Monitoring**: Logged for security analysis

---

## Additional Security Measures

### CSRF Protection
- **Token**: 32-byte random token stored in session
- **Validation**: Required on all login form submissions
- **Expiry**: Token regenerated on each page load
- **Violation**: Logged as security event

### Honeypot Field
- **Field Name**: `website` (hidden from users)
- **Purpose**: Bot detection
- **Action**: If filled, treated as bot and blocked
- **Response**: Generic "Invalid credentials" message

### Form Timing Protection
- **Minimum Time**: 2 seconds (prevents instant bot submissions)
- **Maximum Time**: 30 minutes (1800 seconds) - prevents stale form submissions
- **Validation**: Checks `form_timestamp` field
- **Violation**: Logged as suspicious activity

### Password Verification
- **Method**: `password_verify()` with timing attack protection
- **Delay**: 100ms (`usleep(100000)`) to prevent timing attacks
- **Logging**: All failed password attempts are logged

### Session Security
- **Regeneration**: Session ID regenerated after successful login
- **HTTP Only**: Cookies marked as HTTP-only
- **Secure Flag**: Set when HTTPS is enabled
- **SameSite**: Strict cookie policy
- **Timeout**: 24 hours (86400 seconds)

### Input Validation
- **Username**: 3-50 characters, alphanumeric with @, ., _, -
- **Password**: 8-128 characters
- **Sanitization**: HTML entity encoding for all user inputs
- **Format Validation**: Regex patterns for username format

### Security Headers
All pages include security headers:
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `X-XSS-Protection: 1; mode=block`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Content-Security-Policy` (configured per page)

### IP Address Detection
The system uses multiple methods to detect real client IP:
1. `HTTP_CF_CONNECTING_IP` (Cloudflare)
2. `HTTP_CLIENT_IP`
3. `HTTP_X_FORWARDED_FOR`
4. `HTTP_X_FORWARDED`
5. `HTTP_X_CLUSTER_CLIENT_IP`
6. `HTTP_FORWARDED_FOR`
7. `HTTP_FORWARDED`
8. `REMOTE_ADDR` (fallback)

### Security Event Logging
All security events are logged to `security_logs` table:
- Login attempts (success/failure)
- CAPTCHA failures
- CSRF violations
- Bot detection
- IP blocking events
- Account lockout attempts
- Suspicious patterns

---

## Configuration Settings

### Current Security Thresholds

```php
// IP Blocking
IP_BLOCK_THRESHOLD = 10 failed attempts in 1 hour
IP_BLOCK_DURATION = 30 minutes (1800 seconds)

// CAPTCHA
CAPTCHA_TRIGGER = 3 failed attempts
CAPTCHA_EXPIRY = 5 minutes (300 seconds)
CAPTCHA_MAX_ATTEMPTS = 3 per code

// Rate Limiting
LOGIN_RATE_LIMIT = 30 attempts per 5 minutes
OTP_RATE_LIMIT = 3 requests per 15 minutes

// Account Delays
DELAY_5_ATTEMPTS = 5 minutes
DELAY_7_ATTEMPTS = 15 minutes
DELAY_10_ATTEMPTS = 30 minutes

// Session
SESSION_TIMEOUT = 24 hours (86400 seconds)
SESSION_REGENERATE = true (after login)

// Input Validation
USERNAME_MIN_LENGTH = 3
USERNAME_MAX_LENGTH = 50
PASSWORD_MIN_LENGTH = 8
PASSWORD_MAX_LENGTH = 128
```

### Database Tables

#### `ip_blocks`
Stores IP blocking information:
- `ip_address` (VARCHAR)
- `reason` (TEXT)
- `expires_at` (DATETIME)
- `status` (ENUM: 'active', 'expired')
- `attempt_count` (INT)
- `created_at` (DATETIME)
- `updated_at` (DATETIME)

#### `security_logs`
Stores all security events:
- `id` (INT, AUTO_INCREMENT)
- `user_id` (INT, nullable)
- `ip_address` (VARCHAR)
- `action` (VARCHAR) - e.g., 'login_attempt', 'login_failed', 'login_success', 'captcha_failed', etc.
- `details` (TEXT)
- `user_agent` (TEXT)
- `referer` (TEXT)
- `created_at` (DATETIME)

#### `users` (Security Fields)
- `failed_attempts` (INT) - Count of failed login attempts
- `last_failed_login` (DATETIME) - Timestamp of last failed attempt
- `login_attempts_today` (INT) - Daily login attempt counter
- `last_login` (DATETIME) - Last successful login
- `last_login_ip` (VARCHAR) - IP of last successful login
- `account_status` (ENUM) - 'active', 'locked', 'suspended', 'deleted'

---

## Security Best Practices

### For Administrators
1. **Monitor Security Logs**: Regularly review `security_logs` for suspicious patterns
2. **IP Block Management**: Review and manage IP blocks regularly
3. **Account Status**: Monitor account lockouts and suspensions
4. **Rate Limit Adjustments**: Adjust limits based on legitimate traffic patterns
5. **CAPTCHA Configuration**: Adjust CAPTCHA thresholds if needed

### For Users
1. **Strong Passwords**: Use passwords with 8+ characters, mixed case, numbers, and symbols
2. **Account Security**: Report suspicious login attempts immediately
3. **CAPTCHA**: Complete CAPTCHA when prompted after failed attempts
4. **Wait Periods**: Respect delay periods after multiple failed attempts

### For Developers
1. **Security Headers**: Always include security headers on all pages
2. **Input Validation**: Validate and sanitize all user inputs
3. **CSRF Tokens**: Include CSRF tokens on all forms
4. **Logging**: Log all security-relevant events
5. **Testing**: Test security measures regularly

---

## Troubleshooting

### User Cannot Login
1. Check if IP is blocked: `SELECT * FROM ip_blocks WHERE ip_address = 'X.X.X.X'`
2. Check failed attempts: `SELECT * FROM security_logs WHERE ip_address = 'X.X.X.X' AND action = 'login_failed'`
3. Check account status: `SELECT account_status, failed_attempts FROM users WHERE username = 'X'`
4. Check rate limits: Review recent `login_attempt` actions in security_logs

### CAPTCHA Not Showing
1. Verify failed attempts count: Should be >= 3
2. Check recent successful login: Should be none in last 15 minutes
3. Check session: Verify CAPTCHA session variables are set
4. Check IP block status: IP should not be blocked

### IP Blocked Incorrectly
1. Check block reason in `ip_blocks` table
2. Review security logs for that IP
3. Manually remove block: `UPDATE ip_blocks SET status = 'expired' WHERE ip_address = 'X.X.X.X'`
4. Clear failed attempts: Use `clearFailedAttemptsForIP()` function

---

## Security Event Types

The system logs the following security event types:
- `login_attempt` - Login form submission
- `login_failed` - Failed login attempt
- `login_success` - Successful login
- `captcha_failed` - CAPTCHA verification failed
- `captcha_force_reset` - CAPTCHA manually reset
- `csrf_violation` - CSRF token mismatch
- `bot_detected` - Honeypot field filled
- `suspicious_timing` - Form submitted too quickly/slowly
- `invalid_input` - Input validation failed
- `ip_blocked` - IP blocked due to excessive attempts
- `locked_account_attempt` - Attempt to login to locked account
- `suspended_account_attempt` - Attempt to login to suspended account
- `different_ip_login` - Login from different IP than usual
- `progressive_delay_5` - Account in 5-minute delay
- `progressive_delay_7` - Account in 15-minute delay
- `progressive_delay_10` - Account in 30-minute delay
- `failed_attempts_cleared` - Failed attempts cleared after success

---

## Maintenance

### Cleanup Tasks
Run these periodically to maintain database performance:

```sql
-- Remove old security logs (keep 30 days)
DELETE FROM security_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);

-- Remove expired IP blocks
DELETE FROM ip_blocks WHERE expires_at < NOW() AND status = 'expired';

-- Reset daily login counters (run daily at midnight)
UPDATE users SET login_attempts_today = 0 WHERE login_attempts_today > 0;
```

### Monitoring Queries

```sql
-- Top 10 IPs with most failed attempts (last 24 hours)
SELECT ip_address, COUNT(*) as attempts 
FROM security_logs 
WHERE action = 'login_failed' 
AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
GROUP BY ip_address 
ORDER BY attempts DESC 
LIMIT 10;

-- Currently blocked IPs
SELECT ip_address, reason, expires_at, attempt_count 
FROM ip_blocks 
WHERE status = 'active' 
AND expires_at > NOW()
ORDER BY expires_at DESC;

-- Accounts with high failed attempts
SELECT username, failed_attempts, last_failed_login, account_status 
FROM users 
WHERE failed_attempts >= 5 
ORDER BY failed_attempts DESC;
```

---

**Last Updated**: 2025-01-23
**Version**: 1.0
**Maintained By**: System Administrator

