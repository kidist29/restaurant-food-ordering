-- =========================================================
-- Migration 005 — Backend upgrade (non-destructive)
-- Run AFTER restaurant_db.sql (or on your existing database).
-- Safe to run more than once. Nothing is dropped or deleted.
-- Adds: chef role, addresses, order_status_history,
--       orders.address_id
-- =========================================================
USE restaurant_db;

-- 1) Chef role (existing values kept)
ALTER TABLE admins
  MODIFY role ENUM('super_admin','admin','chef') NOT NULL DEFAULT 'admin';

-- 2) Customer addresses
CREATE TABLE IF NOT EXISTS addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    label VARCHAR(50) NOT NULL DEFAULT 'Home',
    recipient_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address_line VARCHAR(255) NOT NULL,
    delivery_note VARCHAR(255) DEFAULT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_addr_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3) Order status history
CREATE TABLE IF NOT EXISTS order_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    old_status VARCHAR(30) DEFAULT NULL,
    new_status VARCHAR(30) NOT NULL,
    changed_by_type ENUM('customer','admin','chef','system') NOT NULL DEFAULT 'system',
    changed_by_id INT DEFAULT NULL,
    note VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_hist_order (order_id),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4) New order column (added only if missing)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'address_id');
SET @s := IF(@c = 0, 'ALTER TABLE orders ADD COLUMN address_id INT NULL, ADD CONSTRAINT fk_orders_address FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 5) Backfill: one address per customer that already has one saved
INSERT INTO addresses (user_id, label, recipient_name, phone, address_line, is_default)
SELECT u.id, 'Home', u.full_name, u.phone, u.address, 1
FROM users u
WHERE u.address IS NOT NULL AND u.address <> ''
  AND NOT EXISTS (SELECT 1 FROM addresses a WHERE a.user_id = u.id);

-- 6) Seed history for existing orders (once)
INSERT INTO order_status_history (order_id, old_status, new_status, changed_by_type, note)
SELECT o.id, NULL, o.status, 'system', 'Existing order (migrated)'
FROM orders o
WHERE NOT EXISTS (SELECT 1 FROM order_status_history h WHERE h.order_id = o.id);

-- 7) Demo chef account  (username: chef / password: Chef@123) — change after first login
INSERT INTO admins (full_name, username, email, password, role)
SELECT 'Head Chef', 'chef', 'chef@goldenfork.com',
       '$2y$10$rkmb7mtXTYaA8.1./QsBo.aiw/QaWkypPOj5pyuwJ.JkbE/JqQm0C', 'chef'
WHERE NOT EXISTS (SELECT 1 FROM admins WHERE username = 'chef');
