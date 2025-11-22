-- Add fields to track return request details in equipment_bookings table
-- This script should be run in phpMyAdmin or via MySQL command line
-- MySQL doesn't support IF NOT EXISTS in ALTER TABLE, so run each ALTER statement separately

-- Check and add return_requested_qty column
SET @exist := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'equipment_bookings' 
    AND COLUMN_NAME = 'return_requested_qty');
SET @sqlstmt := IF(@exist > 0, 'SELECT 1', 
    'ALTER TABLE `equipment_bookings` ADD COLUMN `return_requested_qty` INT UNSIGNED DEFAULT NULL COMMENT ''Quantity user requested to return''');
PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add return_request_notes column
SET @exist := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'equipment_bookings' 
    AND COLUMN_NAME = 'return_request_notes');
SET @sqlstmt := IF(@exist > 0, 'SELECT 1', 
    'ALTER TABLE `equipment_bookings` ADD COLUMN `return_request_notes` TEXT DEFAULT NULL COMMENT ''User notes/remarks for return request''');
PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add return_requested_at column
SET @exist := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'equipment_bookings' 
    AND COLUMN_NAME = 'return_requested_at');
SET @sqlstmt := IF(@exist > 0, 'SELECT 1', 
    'ALTER TABLE `equipment_bookings` ADD COLUMN `return_requested_at` DATETIME DEFAULT NULL COMMENT ''Timestamp when return request was submitted''');
PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check and add original_quantity column
SET @exist := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'equipment_bookings' 
    AND COLUMN_NAME = 'original_quantity');
SET @sqlstmt := IF(@exist > 0, 'SELECT 1', 
    'ALTER TABLE `equipment_bookings` ADD COLUMN `original_quantity` INT UNSIGNED DEFAULT NULL COMMENT ''Original borrowed quantity when return request was made''');
PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- For existing bookings with returnStatus='requests', set return_requested_at to updated_at if not set
UPDATE `equipment_bookings`
SET `return_requested_at` = `updated_at`
WHERE `returnStatus` = 'requests' AND `return_requested_at` IS NULL;

-- For existing bookings with returnStatus='requests', set original_quantity to current quantity if not set
-- (This is a fallback - ideally original_quantity should be set when request is made)
UPDATE `equipment_bookings`
SET `original_quantity` = `quantity`
WHERE `returnStatus` = 'requests' AND `original_quantity` IS NULL;

