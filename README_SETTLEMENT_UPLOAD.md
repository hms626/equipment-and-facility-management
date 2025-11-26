# Settlement Receipt Upload - Setup Instructions

## Database Updates Required

Run the SQL script to update your database:

```sql
-- File: database/add_settlement_receipt_column.sql
```

This will:
1. Add `pending_settlement` to the status enum
2. Add `moderate` to the severity enum (if not already present)
3. Add `settlement_receipt` column to store the file path

## File Upload Directory Setup

The system will automatically create the upload directory if it doesn't exist. However, for hosted environments, ensure:

1. **Directory Permissions**: The `uploads/` directory and its subdirectories should have write permissions (755 or 775)
2. **Directory Path**: The system uses `$_SERVER['DOCUMENT_ROOT']` to determine the correct path for hosted environments
3. **Directory Structure**: 
   ```
   /uploads/
     /settlement_receipts/
   ```

## Hosted Server Configuration

### For cPanel/Hostinger/Similar:
1. Create the directory structure via File Manager or FTP:
   - Navigate to your public_html (or document root)
   - Create `uploads` folder
   - Create `settlement_receipts` folder inside `uploads`
   - Set permissions to 755 for both folders

2. Or let the system create it automatically (requires write permissions on parent directory)

### File Access:
- Files are stored with relative paths: `uploads/settlement_receipts/receipt_[id]_[timestamp]_[uniqid].[ext]`
- Access via: `https://yourdomain.com/uploads/settlement_receipts/filename.ext`

## Security Features

- File type validation (images and PDFs only)
- File size limit: 5MB
- MIME type checking
- Sanitized filenames
- Unique file names to prevent conflicts

## Troubleshooting

### Upload Fails:
1. Check directory permissions (should be 755 or 775)
2. Check PHP `upload_max_filesize` and `post_max_size` in php.ini
3. Check error logs for specific error messages
4. Verify `$_SERVER['DOCUMENT_ROOT']` is set correctly

### Files Not Accessible:
1. Ensure files are in the correct directory relative to document root
2. Check web server configuration allows access to `/uploads/` directory
3. Verify file paths in database match actual file locations

## Testing

After setup, test by:
1. Creating an incident (mark item as damaged/lost)
2. Requesting settlement from user dashboard
3. Uploading a test receipt
4. Verifying file appears in admin dashboard

