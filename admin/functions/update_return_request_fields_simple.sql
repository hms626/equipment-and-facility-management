-- Add fields to track return request details in equipment_bookings table
-- This script should be run in phpMyAdmin or via MySQL command line
-- Run each ALTER TABLE statement separately - if column exists, it will show an error which you can ignore

-- Add return_requested_qty column
ALTER TABLE `equipment_bookings` 
ADD COLUMN `return_requested_qty` INT UNSIGNED DEFAULT NULL COMMENT 'Quantity user requested to return';

-- Add return_request_notes column
ALTER TABLE `equipment_bookings` 
ADD COLUMN `return_request_notes` TEXT DEFAULT NULL COMMENT 'User notes/remarks for return request';

-- Add return_requested_at column
ALTER TABLE `equipment_bookings` 
ADD COLUMN `return_requested_at` DATETIME DEFAULT NULL COMMENT 'Timestamp when return request was submitted';

-- Add original_quantity column
ALTER TABLE `equipment_bookings` 
ADD COLUMN `original_quantity` INT UNSIGNED DEFAULT NULL COMMENT 'Original borrowed quantity when return request was made';

-- For existing bookings with returnStatus='requests', set return_requested_at to updated_at if not set
UPDATE `equipment_bookings`
SET `return_requested_at` = `updated_at`
WHERE `returnStatus` = 'requests' AND `return_requested_at` IS NULL;

-- For existing bookings with returnStatus='requests', set original_quantity to current quantity if not set
-- (This is a fallback - ideally original_quantity should be set when request is made)
UPDATE `equipment_bookings`
SET `original_quantity` = `quantity`
WHERE `returnStatus` = 'requests' AND `original_quantity` IS NULL;

