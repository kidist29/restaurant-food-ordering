-- =========================================================
-- Migration: add coupon/discount support
-- Run this ONLY if you already imported restaurant_db.sql in a
-- previous session and don't want to lose existing data by
-- re-importing the full schema. Fresh installs already get
-- these columns/tables from restaurant_db.sql directly.
--
-- Usage:
--   mysql -u root -p restaurant_db < database/migrations/001_add_coupons.sql
-- =========================================================

USE restaurant_db;

CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) NOT NULL DEFAULT 0,
    max_uses INT DEFAULT NULL,
    used_count INT NOT NULL DEFAULT 0,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    expires_at DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO coupons (code, type, value, min_order, max_uses, status, expires_at) VALUES
('WELCOME10', 'percent', 10.00, 15.00, NULL, 'active', NULL),
('SAVE5', 'fixed', 5.00, 25.00, NULL, 'active', NULL),
('FEAST20', 'percent', 20.00, 50.00, 200, 'active', NULL);

-- Add columns to orders only if they don't already exist
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'coupon_code'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE orders ADD COLUMN coupon_code VARCHAR(40) DEFAULT NULL AFTER payment_method',
  'SELECT "coupon_code already exists, skipping"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'discount'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE orders ADD COLUMN discount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER subtotal',
  'SELECT "discount already exists, skipping"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
