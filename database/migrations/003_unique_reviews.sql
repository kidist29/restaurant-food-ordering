-- =========================================================
-- Migration: enforce one review per user per food item
-- Run this ONLY if you already imported restaurant_db.sql in a
-- previous session. Fresh installs already get this constraint from
-- restaurant_db.sql directly.
--
-- NOTE: if any user already has more than one review for the same
-- food item (from before this fix), adding the constraint will fail.
-- This query finds any such duplicates so you can remove the extras
-- first, keeping the most recent one:
--
--   SELECT user_id, food_id, COUNT(*) c FROM reviews
--   GROUP BY user_id, food_id HAVING c > 1;
--
-- Usage:
--   mysql -u root -p restaurant_db < database/migrations/003_unique_reviews.sql
-- =========================================================

USE restaurant_db;

SET @idx_exists := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reviews' AND INDEX_NAME = 'unique_review'
);
SET @sql := IF(@idx_exists = 0,
  'ALTER TABLE reviews ADD UNIQUE KEY unique_review (user_id, food_id)',
  'SELECT "unique_review constraint already exists, skipping"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
