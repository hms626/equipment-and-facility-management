# Booking Cleanup Instructions

## Purpose
Clear all active (pending/approved/rejected) bookings while preserving history records to resolve potential data corruption issues.

## What Gets Cleared
- ✅ **Equipment Bookings**: All pending, approved, and rejected bookings
- ✅ **Facility Bookings**: All pending, approved, and rejected bookings
- ❌ **History Records**: Preserved (not cleared)

## What Happens
- Bookings are **soft deleted** (not permanently removed)
- Status changed to "Admin Cleared"
- All records moved to History tab
- Backup file created automatically (optional but recommended)

## How to Run

### Step 1: Access the Cleanup Page
Navigate to:
```
http://your-domain/admin/cleanup_active_bookings.php
```

### Step 2: Review Counts
The page will show you:
- Current pending bookings count
- Current approved bookings count
- Current rejected bookings count
- History records that will be preserved
- Total bookings to be cleared

### Step 3: Confirm and Execute
1. ✅ Check "Create backup SQL file" (recommended)
2. ✅ Check the confirmation checkbox
3. Click "Clear Active Bookings"

### Step 4: Verify Results
After completion, you'll see:
- Number of equipment bookings cleared
- Number of facility bookings cleared
- Backup file location (if created)
- Links to view booking pages

## Backup Location
Backups are saved to:
```
admin/backups/bookings_backup_YYYY-MM-DD_HHMMSS.sql
```

## Safety Features
1. **Admin Only**: Only admin users can access this page
2. **Soft Delete**: Records moved to history, not permanently deleted
3. **Automatic Backup**: Creates SQL backup before clearing
4. **Confirmation Required**: Must check confirmation box
5. **Detailed Logging**: Action logged in user_logs table

## After Cleanup
- All cleared bookings visible in History tab with "Admin Cleared" status
- Badge counts reset to 0 for pending/approved/rejected
- System ready for fresh bookings
- Backup file available if rollback needed

## Rollback (If Needed)
If you need to restore:
1. Locate backup file in `admin/backups/`
2. Use phpMyAdmin or MySQL command line
3. Run the backup SQL file

## Important Notes
- ⚠️ This is irreversible (unless you restore from backup)
- ⚠️ Users will lose their active bookings
- ⚠️ Notify users before running cleanup
- ✅ History records are completely safe
- ✅ Run during maintenance window if possible

## File Created
- `admin/cleanup_active_bookings.php` - The cleanup utility

## After Running Cleanup
The system will be clean and ready for new bookings. All previous issues with corrupted data should be resolved since you're starting fresh.

