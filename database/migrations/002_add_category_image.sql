-- =========================================================
-- Migration: add optional image field to categories
-- Run this ONLY if you already imported restaurant_db.sql in a
-- previous session. Fresh installs already get this column from
-- restaurant_db.sql directly.
--
-- Usage:
--   mysql -u root -p restaurant_db < database/migrations/002_add_category_image.sql
-- =========================================================

USE restaurant_db;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'image'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE categories ADD COLUMN image VARCHAR(500) DEFAULT NULL AFTER icon',
  'SELECT "categories.image already exists, skipping"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
