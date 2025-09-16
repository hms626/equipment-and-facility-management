-- =====================================================
-- Verification Script - Run this AFTER the main merge script
-- =====================================================

-- Check if new tables exist and have records
SELECT 'event_facilities' as table_name, COUNT(*) as record_count FROM event_facilities
UNION ALL
SELECT 'event_equipment' as table_name, COUNT(*) as record_count FROM event_equipment;

-- Check if event table has the new columns
SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = 'booking_system_db' 
AND TABLE_NAME = 'event' 
AND COLUMN_NAME IN ('extras', 'end_time');

-- Check equipment table structure (run this separately if needed)
-- DESCRIBE equipment;
