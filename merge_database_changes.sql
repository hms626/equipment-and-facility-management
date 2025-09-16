-- =====================================================
-- EFMS Database Merge Script
-- Merges new branch features into current database
-- =====================================================

-- Add extras column to event table for additional event details
ALTER TABLE `event` ADD COLUMN IF NOT EXISTS `extras` TEXT NULL;

-- Create event_facilities table to link events with facilities
CREATE TABLE IF NOT EXISTS `event_facilities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `event_id` (`event_id`),
  KEY `facility_id` (`facility_id`),
  CONSTRAINT `event_facilities_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_facilities_ibfk_2` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create event_equipment table to link events with equipment and quantities
CREATE TABLE IF NOT EXISTS `event_equipment` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `event_id` (`event_id`),
  KEY `equipment_id` (`equipment_id`),
  CONSTRAINT `event_equipment_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_equipment_ibfk_2` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Update equipment table to ensure it has the correct column name for stock
-- (Some versions might use 'stock' instead of 'quantity')
ALTER TABLE `equipment` ADD COLUMN IF NOT EXISTS `stock` int(10) UNSIGNED DEFAULT 0;
UPDATE `equipment` SET `stock` = `quantity` WHERE `stock` = 0 AND `quantity` > 0;

-- Add missing columns to equipment_bookings if they don't exist
ALTER TABLE `equipment_bookings` ADD COLUMN IF NOT EXISTS `return_date` date DEFAULT NULL;
ALTER TABLE `equipment_bookings` ADD COLUMN IF NOT EXISTS `equipment_status` enum('Borrowed','Returned','Lost','Damaged') DEFAULT 'Borrowed';

-- Ensure equipment table has the necessary columns for the new features
ALTER TABLE `equipment` ADD COLUMN IF NOT EXISTS `damaged_count` int(10) UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE `equipment` ADD COLUMN IF NOT EXISTS `lost_count` int(10) UNSIGNED NOT NULL DEFAULT 0;

-- Update existing equipment records to have stock = quantity if stock is 0
UPDATE `equipment` SET `stock` = `quantity` WHERE `stock` = 0;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS `idx_event_facilities_event_id` ON `event_facilities` (`event_id`);
CREATE INDEX IF NOT EXISTS `idx_event_facilities_facility_id` ON `event_facilities` (`facility_id`);
CREATE INDEX IF NOT EXISTS `idx_event_equipment_event_id` ON `event_equipment` (`event_id`);
CREATE INDEX IF NOT EXISTS `idx_event_equipment_equipment_id` ON `event_equipment` (`equipment_id`);

-- Add indexes for better query performance on event table
CREATE INDEX IF NOT EXISTS `idx_event_date_from` ON `event` (`date_from`);
CREATE INDEX IF NOT EXISTS `idx_event_date_to` ON `event` (`date_to`);
CREATE INDEX IF NOT EXISTS `idx_event_start_time` ON `event` (`start_time`);
CREATE INDEX IF NOT EXISTS `idx_event_end_time` ON `event` (`end_time`);

-- Add indexes for equipment_bookings performance
CREATE INDEX IF NOT EXISTS `idx_equipment_bookings_booking_date` ON `equipment_bookings` (`booking_date`);
CREATE INDEX IF NOT EXISTS `idx_equipment_bookings_return_date` ON `equipment_bookings` (`return_date`);
CREATE INDEX IF NOT EXISTS `idx_equipment_bookings_status` ON `equipment_bookings` (`status`);

-- =====================================================
-- Sample data for testing (optional - remove if not needed)
-- =====================================================

-- Insert sample event-facility relationships (uncomment if needed)
-- INSERT IGNORE INTO `event_facilities` (`event_id`, `facility_id`) VALUES
-- (1, 1), (1, 3), (3, 5);

-- Insert sample event-equipment relationships (uncomment if needed)
-- INSERT IGNORE INTO `event_equipment` (`event_id`, `equipment_id`, `quantity`) VALUES
-- (1, 5, 2), (1, 7, 1), (3, 8, 1);

-- =====================================================
-- Verification queries (run these to check the merge)
-- =====================================================

-- Check if new tables exist
-- SELECT 'event_facilities' as table_name, COUNT(*) as record_count FROM event_facilities
-- UNION ALL
-- SELECT 'event_equipment' as table_name, COUNT(*) as record_count FROM event_equipment;

-- Check if event table has extras column
-- SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
-- WHERE TABLE_SCHEMA = 'booking_system_db' 
-- AND TABLE_NAME = 'event' 
-- AND COLUMN_NAME = 'extras';

-- Check equipment table structure
-- DESCRIBE equipment;

-- =====================================================
-- End of merge script
-- =====================================================
