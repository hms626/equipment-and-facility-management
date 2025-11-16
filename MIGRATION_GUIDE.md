# Migration Guide for Hostinger

## Pre-Migration Checklist

### 1. Database Configuration
- Update `.htaccess` file with production database credentials
- Ensure database is created on Hostinger
- Update environment variables in `.htaccess`:
  ```
  SetEnv DB_HOST "your_hostinger_db_host"
  SetEnv DB_USERNAME "your_db_username"
  SetEnv DB_PASSWORD "your_db_password"
  SetEnv DB_NAME "your_database_name"
  SetEnv APP_ENV "production"
  ```

### 2. File Uploads
- Ensure `uploads/` directory exists and has write permissions (755 or 775)
- Ensure `admin/uploads/` directory exists and has write permissions
- Check that image paths are relative (not absolute)

### 3. Email Configuration
- Update SMTP settings in `otp_service.php` and `includes/otp_service.php` if needed
- Verify email credentials are correct for production

### 4. File Permissions
- Set directory permissions: 755
- Set file permissions: 644
- Ensure PHP files are executable: 644

### 5. PHP Configuration
- Ensure PHP version is 7.4 or higher
- Enable required PHP extensions:
  - mysqli
  - mbstring
  - openssl
  - curl
  - gd (for image handling)

### 6. Security
- Remove or secure any debug/log files
- Ensure `.htaccess` files are in place
- Verify error reporting is disabled in production (APP_ENV="production")

### 7. Database Migration
- Export database from local using phpMyAdmin or mysqldump
- Import to Hostinger database
- Verify all tables are created correctly
- Test database connection

### 8. Path Configuration
- All paths in the codebase use relative paths (good for migration)
- No hardcoded absolute paths found
- Database connection uses environment variables (portable)

### 9. Testing After Migration
- Test user login
- Test booking creation (equipment and facility)
- Test walk-in bookings
- Test email notifications
- Test file uploads
- Test all admin functions

## Post-Migration Steps

1. Update `.htaccess` with production database credentials
2. Test database connection
3. Verify file uploads work
4. Test email functionality
5. Clear any cached files
6. Update APP_ENV to "production" in `.htaccess`

## Notes
- The system uses environment variables for database configuration (portable)
- All file paths are relative (no hardcoded paths)
- Email configuration may need updating for Hostinger SMTP
- Ensure Composer dependencies are installed (vendor/ directory)

