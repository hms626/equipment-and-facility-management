# Return Processing Debug Guide

## Issue
"Invalid booking ID" error appears when clicking "Manage" button on return requests.

## Root Cause Investigation

The code has been updated with comprehensive logging. Here's what to do:

### Step 1: Reproduce the Error
1. Go to Admin → Manage Returns
2. Click on the "Requests" tab
3. Click the "Manage" button on any return request
4. You should see "Failed to load booking details" or "Invalid booking ID" error

### Step 2: Check the PHP Error Log

Navigate to the XAMPP PHP error log:
```
C:\xampp\php\logs\php_error_log
```

Or view it in real-time:
```powershell
cd C:\xampp\php\logs
Get-Content php_error_log -Wait -Tail 50
```

### Step 3: Look for These Debug Lines

After clicking "Manage", you should see log entries like:

```
GET_EQUIPMENT_BOOKING DEBUG: {"timestamp":"2025-11-23 14:30:15","session_username":"admin_user","session_role":"admin","get_id":"123","get_id_numeric":true,"cookies":["PHPSESSID"],"request_method":"GET"}
```

### What the Log Tells You

#### If you see this pattern:
```
GET_EQUIPMENT_BOOKING DEBUG: {...,"session_username":"NOT_SET",...}
```
**Problem**: Session is not being maintained across the fetch request
**Solution**: Cookies not being sent or session cookie expired

#### If you see this pattern:
```
ERROR: No session username set. Session vars: {}
```
**Problem**: Session is completely empty
**Solution**: PHP session not initialized properly or credentials not being sent

#### If you see this pattern:
```
Processing booking_id: 123
Executing query with booking_id: 123
No booking found for id: 123
```
**Problem**: Booking with that ID doesn't exist
**Solution**: Either the ID wasn't passed correctly or the booking was deleted

#### If you see this pattern:
```
Processing booking_id: 123
Executing query with booking_id: 123
Booking found: {"id":"123",...}
```
**Success**: Everything is working!

### Step 4: Browser Console Debugging

Open your browser's Developer Tools (F12) and check the Console tab. You should see:

```javascript
// When clicking Manage:
Sending return request: {booking_id: 123, return_qty: 1, mark_status: "Returned", booking_source: "regular", ...}
FormData contents:
booking_id: 123 (type: string)
return_qty: 1 (type: string)
...
```

If you see errors here, they'll appear before the PHP errors.

### Step 5: Network Tab Analysis

In DevTools, go to Network tab:

1. Click "Manage" button
2. Look for the fetch request to `get_equipment_booking.php?id=###`
3. Check the Response:
   - If it says `{"success":false,"message":"Unauthorized"}` → Session problem
   - If it says `{"success":false,"message":"Invalid booking ID"}` → ID not passed
   - If it says `{"success":true,"booking":{...}}` → It's working!

### Step 6: Check XAMPP Session Directory

Sessions are stored here:
```
C:\xampp\tmp\
```

Or check in PHP config (php.ini):
```ini
session.save_path = "C:\xampp\tmp"
```

Look for files like `sess_abc123def456...` that match your PHPSESSID cookie.

## What Might Be Wrong

### Scenario A: Session Credentials Issue
- **Symptom**: Session username is NOT_SET in logs
- **Cause**: `credentials: 'same-origin'` not working
- **Fix**: Check that manage_returns.php has the credentials parameter

### Scenario B: SameSite Cookie Issue
- **Symptom**: Session exists but seems to refresh on each request
- **Cause**: PHP session cookie has SameSite=Lax but needs Strict for same-origin fetch
- **Fix**: Check session configuration in php.ini or db_connect.php

### Scenario C: Booking Not Found Despite Existing
- **Symptom**: Booking shows in list but not found when fetched
- **Cause**: User or Equipment foreign key was deleted
- **Fix**: Check if equipment_bookings has JOIN issues (should be LEFT JOIN)

### Scenario D: ID Not Being Passed
- **Symptom**: get_id is "NOT_SET" in logs
- **Cause**: JavaScript didn't pass ID to fetch URL
- **Fix**: Check browser console for JavaScript errors

## How to Enable More Verbose Logging

Add this to the top of get_equipment_booking.php after the initial debug:

```php
// Enable query logging
if ($stmt->execute()) {
    error_log("Query executed successfully");
} else {
    error_log("Query execution failed: " . $stmt->error);
}
```

Or enable MySQL logging:

```php
$conn->query("SET SESSION sql_mode='TRADITIONAL'");
$conn->query("SET SESSION debug=1");
```

## Next Steps

1. **Clear browser cache** (Ctrl+Shift+R)
2. **Look at the error logs** - most information will be there
3. **Check Network tab** to see actual HTTP response
4. **Report specific log entries** when asking for help

## Quick Commands

Check PHP error log (last 100 lines):
```powershell
Get-Content C:\xampp\php\logs\php_error_log -Tail 100
```

Search for specific errors:
```powershell
Select-String "GET_EQUIPMENT_BOOKING" C:\xampp\php\logs\php_error_log
```

Real-time monitoring (press Ctrl+C to stop):
```powershell
Get-Content C:\xampp\php\logs\php_error_log -Wait
```
