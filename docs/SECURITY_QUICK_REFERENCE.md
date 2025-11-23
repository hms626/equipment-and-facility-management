# Login Security - Quick Reference Guide

## Quick Security Thresholds

| Security Feature | Threshold | Action |
|-----------------|-----------|--------|
| **Failed Attempts (IP)** | 3 attempts | CAPTCHA required |
| **Failed Attempts (IP)** | 10 attempts in 1 hour | IP blocked for 30 minutes |
| **Failed Attempts (Account)** | 5 attempts | 5-minute delay |
| **Failed Attempts (Account)** | 7 attempts | 15-minute delay |
| **Failed Attempts (Account)** | 10 attempts | 30-minute delay |
| **Rate Limiting** | 30 attempts in 5 minutes | Blocked for 5 minutes |
| **CAPTCHA** | 3 failed attempts | Required |
| **CAPTCHA Expiry** | 5 minutes | Code expires |
| **CAPTCHA Attempts** | 3 per code | New code required |

---

## Security Event Types

| Event Type | Description | Severity |
|------------|-------------|----------|
| `login_attempt` | Login form submitted | Info |
| `login_failed` | Failed login attempt | Warning |
| `login_success` | Successful login | Info |
| `captcha_failed` | CAPTCHA verification failed | Warning |
| `csrf_violation` | CSRF token mismatch | Critical |
| `bot_detected` | Honeypot field filled | Warning |
| `ip_blocked` | IP automatically blocked | Critical |
| `locked_account_attempt` | Attempt to login to locked account | Warning |
| `suspended_account_attempt` | Attempt to login to suspended account | Warning |

---

## Common SQL Queries

### Check if IP is blocked
```sql
SELECT * FROM ip_blocks 
WHERE ip_address = 'X.X.X.X' 
AND status = 'active' 
AND expires_at > NOW();
```

### View failed attempts for IP
```sql
SELECT * FROM security_logs 
WHERE ip_address = 'X.X.X.X' 
AND action = 'login_failed' 
ORDER BY created_at DESC 
LIMIT 20;
```

### Check account status
```sql
SELECT username, failed_attempts, account_status, last_failed_login 
FROM users 
WHERE username = 'USERNAME@feuroosevelt.edu.ph';
```

### Unblock an IP
```sql
UPDATE ip_blocks 
SET status = 'expired' 
WHERE ip_address = 'X.X.X.X';
```

### View recent security events
```sql
SELECT * FROM security_logs 
ORDER BY created_at DESC 
LIMIT 50;
```

---

## Security Functions Reference

### Check IP Block Status
```php
isIPBlocked($conn, $ip) // Returns true if IP is blocked
```

### Check Rate Limiting
```php
isRateLimited($conn, $ip, $action, $limit, $window)
// Example: isRateLimited($conn, $ip, 'login_attempt', 30, 300)
```

### Get Failed Attempts
```php
getActiveFailedAttemptsForIP($conn, $ip, $window = 3600)
```

### Block IP
```php
blockIP($conn, $ip, $duration = 3600) // Duration in seconds
```

### Log Security Event
```php
logSecurityEvent($conn, $action, $ip, $user_id, $details)
```

### Clear Failed Attempts
```php
clearFailedAttemptsForIP($conn, $ip)
```

---

## Troubleshooting Checklist

### User Cannot Login
- [ ] Check IP block status
- [ ] Check failed attempts count
- [ ] Check account status (locked/suspended)
- [ ] Check rate limiting
- [ ] Review security logs

### CAPTCHA Not Showing
- [ ] Verify failed attempts >= 3
- [ ] Check for recent successful login (should be none in 15 min)
- [ ] Verify session variables
- [ ] Check IP block status

### IP Blocked Incorrectly
- [ ] Review security logs for that IP
- [ ] Check block reason
- [ ] Manually unblock if needed
- [ ] Clear failed attempts

---

## Configuration Values

```php
// IP Blocking
IP_BLOCK_THRESHOLD = 10 attempts
IP_BLOCK_DURATION = 1800 seconds (30 minutes)

// CAPTCHA
CAPTCHA_TRIGGER = 3 attempts
CAPTCHA_EXPIRY = 300 seconds (5 minutes)
CAPTCHA_MAX_ATTEMPTS = 3

// Rate Limiting
LOGIN_RATE_LIMIT = 30 attempts
RATE_LIMIT_WINDOW = 300 seconds (5 minutes)

// Account Delays
DELAY_5_ATTEMPTS = 300 seconds (5 minutes)
DELAY_7_ATTEMPTS = 900 seconds (15 minutes)
DELAY_10_ATTEMPTS = 1800 seconds (30 minutes)
```

---

## Emergency Procedures

### Unblock IP Immediately
```sql
UPDATE ip_blocks SET status = 'expired' WHERE ip_address = 'X.X.X.X';
```

### Reset User Failed Attempts
```sql
UPDATE users SET failed_attempts = 0 WHERE username = 'USERNAME@feuroosevelt.edu.ph';
```

### Clear All Failed Attempts for IP
```php
clearFailedAttemptsForIP($conn, $ip);
```

### Force CAPTCHA Reset
```php
forceResetCaptchaForIP($conn, $ip);
```

---

**For detailed documentation, see**: `LOGIN_SECURITY_RESTRICTIONS.md`

