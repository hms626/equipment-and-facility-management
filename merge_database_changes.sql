-- Add grade_level column to users for precise mapping of academic events
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS grade_level ENUM('K-12','TED','All','') NULL AFTER department;

CREATE INDEX IF NOT EXISTS idx_users_grade_level ON users (grade_level);
