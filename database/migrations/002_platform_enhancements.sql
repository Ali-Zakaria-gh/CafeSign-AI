-- ==============================================================================
-- CafeSign Database Migration: 002_platform_enhancements.sql
-- Idempotent migration for order tracking tokens, cash tracking,
-- user account status & security locks, and catalog sort order.
-- Compatible with MariaDB, MySQL 8.0+, and phpMyAdmin (no CREATE DATABASE/USE).
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Orders: guest_token
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'guest_token'),
    'SELECT 1',
    'ALTER TABLE `orders` ADD COLUMN `guest_token` VARCHAR(64) NULL AFTER `order_number`'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 1b. Orders: paid_at
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'paid_at'),
    'SELECT 1',
    'ALTER TABLE `orders` ADD COLUMN `paid_at` DATETIME NULL AFTER `notes`'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 1c. Orders: idx_orders_status_updated
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND INDEX_NAME = 'idx_orders_status_updated'),
    'SELECT 1',
    'ALTER TABLE `orders` ADD INDEX `idx_orders_status_updated` (`status`, `updated_at`)'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 1d. Orders: idx_orders_token
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND INDEX_NAME = 'idx_orders_token'),
    'SELECT 1',
    'ALTER TABLE `orders` ADD INDEX `idx_orders_token` (`order_number`, `guest_token`)'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. Users: is_active
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_active'),
    'SELECT 1',
    'ALTER TABLE `users` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role`'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2b. Users: failed_login_attempts
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'failed_login_attempts'),
    'SELECT 1',
    'ALTER TABLE `users` ADD COLUMN `failed_login_attempts` INT NOT NULL DEFAULT 0 AFTER `demo_balance`'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2c. Users: locked_until
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'locked_until'),
    'SELECT 1',
    'ALTER TABLE `users` ADD COLUMN `locked_until` DATETIME NULL AFTER `failed_login_attempts`'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2d. Users: idx_users_active
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_users_active'),
    'SELECT 1',
    'ALTER TABLE `users` ADD INDEX `idx_users_active` (`is_active`)'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. Menu items: sort_order
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'menu_items' AND COLUMN_NAME = 'sort_order'),
    'SELECT 1',
    'ALTER TABLE `menu_items` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0 AFTER `category_id`'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3b. Menu items: idx_menu_sort
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'menu_items' AND INDEX_NAME = 'idx_menu_sort'),
    'SELECT 1',
    'ALTER TABLE `menu_items` ADD INDEX `idx_menu_sort` (`category_id`, `sort_order`)'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. Item options: is_active
SET @q = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'item_options' AND COLUMN_NAME = 'is_active'),
    'SELECT 1',
    'ALTER TABLE `item_options` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `price_change`'
));
PREPARE stmt FROM @q; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET FOREIGN_KEY_CHECKS = 1;
