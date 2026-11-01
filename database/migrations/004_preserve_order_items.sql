-- =========================================================
-- Migration: preserve order history when a food item is deleted
--
-- Previously, order_items.food_id had ON DELETE CASCADE, so deleting a
-- food from the admin panel silently deleted every past order line
-- item that referenced it — corrupting historical order records.
-- order_items already stores food_name/price/quantity/line_total as a
-- snapshot at time of purchase, so food_id can safely become NULL
-- instead of cascading.
--
-- Run this ONLY if you already imported restaurant_db.sql in a
-- previous session. Fresh installs already get this from
-- restaurant_db.sql directly.
--
-- Usage:
--   mysql -u root -p restaurant_db < database/migrations/004_preserve_order_items.sql
-- =========================================================

USE restaurant_db;

-- Find the existing foreign key constraint name on order_items.food_id
-- (auto-generated names vary, so look it up rather than hardcoding one).
SET @fk_name := (
  SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items'
    AND COLUMN_NAME = 'food_id' AND REFERENCED_TABLE_NAME = 'foods'
  LIMIT 1
);

SET @sql := IF(@fk_name IS NOT NULL,
  CONCAT('ALTER TABLE order_items DROP FOREIGN KEY `', @fk_name, '`'),
  'SELECT "no existing FK found on order_items.food_id, skipping drop"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE order_items MODIFY food_id INT DEFAULT NULL;
ALTER TABLE order_items ADD FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE SET NULL;
