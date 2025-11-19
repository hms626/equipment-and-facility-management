# Overdue Bookings Auto-Archive Fix

## Issues Found and Fixed

### 1. ✅ **Facility Bookings - Approved Not Being Archived**
**Problem**: Only Pending facility bookings were being moved to history. Approved facility bookings that became overdue were NOT being archived.

**Fix**: Updated `autoMoveUnapprovedFacility()` function to:
- Move Pending bookings → 'Admin did not Approved'
- Move Approved bookings → 'Completed' (when overdue)

**File**: `admin/bookings/facility_bookings.php`

### 2. ✅ **Equipment Bookings - Standardized Logic**
**Problem**: Used different condition format than facility bookings, and had duplicate return statement.

**Fix**: 
- Standardized to use TIMESTAMP comparison (same as facility bookings)
- Fixed duplicate return statement
- Improved status matching to handle case variations

**File**: `admin/bookings/equipment_bookings.php`

### 3. ✅ **Walk-in Bookings - Standardized Logic**
**Problem**: Used different condition format than other booking types.

**Fix**: Updated to use TIMESTAMP comparison for consistency

**File**: `admin/bookings/walk-in_bookings.php`

## How Overdue Detection Works Now

All booking types now use the same robust logic:

```sql
TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), 
          COALESCE(NULLIF(end_time,'00:00:00'), '23:59:59')) < NOW()
```

This checks:
- If `to_date` exists and is valid → uses `to_date` + `end_time`
- Otherwise → uses `from_date` + `end_time`
- If `end_time` is missing/empty → defaults to `23:59:59`
- Compares the computed end datetime with current server time

## Auto-Archive Behavior by Booking Type

### Equipment Bookings
- **Pending** (overdue) → 'Admin did not Approved'
- **Approved** (overdue) → 'Completed'

### Facility Bookings  
- **Pending** (overdue) → 'Admin did not Approved'
- **Approved** (overdue) → 'Completed' ✅ **NEW - Was missing before!**

### Walk-in Bookings
- **Walk-in** (overdue) → 'Completed'

## When Auto-Archive Runs

- **Admin dashboards**: Runs automatically on every page load
- **Student/Faculty dashboards**: Bookings are filtered by date, but don't auto-archive (they rely on admin pages being visited)

## Testing

To test the fix:
1. Create a booking with date/time in the past
2. Visit the corresponding admin booking page
3. Check that the booking has been moved to History tab
4. Verify the status is correct:
   - Pending → 'Admin did not Approved'
   - Approved → 'Completed'
   - Walk-in → 'Completed'

## Example Scenario

**Before Fix:**
- Nov 19, 2025 booking at 07:30 AM - 09:30 AM
- Current time: Nov 19, 2025 at 11:58 AM
- Status: Still shows as "Approved" in active tabs ❌

**After Fix:**
- Same booking
- Current time: Nov 19, 2025 at 11:58 AM  
- Status: Automatically moved to History with "Completed" status ✅

## Notes

- Auto-archive runs on every page load of admin booking pages
- Uses server time (Asia/Manila timezone)
- Handles edge cases: missing dates, missing times, NULL values
- Case-insensitive status matching for robustness

