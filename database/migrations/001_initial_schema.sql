-- ==============================================================================
-- CafeSign Database Schema
-- Migration: 001_initial_schema.sql
-- Character Set: utf8mb4 (Arabic & English full Unicode support)
-- Engine: InnoDB (Foreign Key constraints and transaction safety)
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Users Table (AUTH-01, AUTH-02, AUTH-03)
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('customer', 'cashier', 'kitchen', 'admin') NOT NULL DEFAULT 'customer',
    `demo_balance` DECIMAL(10,2) NOT NULL DEFAULT 100.00,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_users_email` (`email`),
    INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Categories Table (MENU-01)
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name_ar` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(100) NOT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_categories_order` (`sort_order`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Menu Items Table (MENU-01, MENU-02, MENU-04)
DROP TABLE IF EXISTS `menu_items`;
CREATE TABLE `menu_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT UNSIGNED NOT NULL,
    `name_ar` VARCHAR(150) NOT NULL,
    `name_en` VARCHAR(150) NOT NULL,
    `description_ar` TEXT NULL,
    `description_en` TEXT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `image` VARCHAR(255) NULL,
    `is_available` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE,
    INDEX `idx_menu_items_cat` (`category_id`, `is_available`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Item Options Table (MENU-03)
DROP TABLE IF EXISTS `item_options`;
CREATE TABLE `item_options` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `item_id` INT UNSIGNED NOT NULL,
    `type` ENUM('size', 'milk', 'sugar', 'temperature', 'extra') NOT NULL,
    `name_ar` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(100) NOT NULL,
    `price_change` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE,
    INDEX `idx_item_options_item_type` (`item_id`, `type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Orders Table (ORD-01 to ORD-05, OPS-01 to OPS-05)
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(30) NOT NULL,
    `user_id` INT UNSIGNED NULL,
    `order_type` ENUM('dine_in', 'takeaway') NOT NULL DEFAULT 'dine_in',
    `source` ENUM('touch', 'sign') NOT NULL DEFAULT 'touch',
    `status` ENUM('received', 'preparing', 'ready', 'completed', 'cancelled') NOT NULL DEFAULT 'received',
    `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_orders_number` (`order_number`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_orders_status_date` (`status`, `created_at`),
    INDEX `idx_orders_source` (`source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Order Items Table
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `item_id` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `notes` VARCHAR(255) NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE,
    INDEX `idx_order_items_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Order Item Options Table
DROP TABLE IF EXISTS `order_item_options`;
CREATE TABLE `order_item_options` (
    `order_item_id` INT UNSIGNED NOT NULL,
    `option_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`order_item_id`, `option_id`),
    FOREIGN KEY (`order_item_id`) REFERENCES `order_items`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`option_id`) REFERENCES `item_options`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Payments Table (PAY-01, PAY-02)
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `method` ENUM('demo_balance', 'cash') NOT NULL DEFAULT 'demo_balance',
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'paid',
    `balance_after` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    INDEX `idx_payments_order` (`order_id`),
    INDEX `idx_payments_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Model Versions Table (SCHEMA ONLY - SL-19)
DROP TABLE IF EXISTS `model_versions`;
CREATE TABLE `model_versions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `version` VARCHAR(50) NOT NULL,
    `accuracy_report` JSON NULL,
    `latency_ms` INT UNSIGNED NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_model_versions_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Sign Vocabulary Table (SCHEMA ONLY - SL-05, ADM-05)
DROP TABLE IF EXISTS `sign_vocabulary`;
CREATE TABLE `sign_vocabulary` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `label_ar` VARCHAR(100) NOT NULL,
    `label_en` VARCHAR(100) NOT NULL,
    `word_type` ENUM('intent', 'item', 'option', 'size', 'quantity', 'control') NOT NULL,
    `mapped_item_id` INT UNSIGNED NULL,
    `mapped_option_id` INT UNSIGNED NULL,
    FOREIGN KEY (`mapped_item_id`) REFERENCES `menu_items`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`mapped_option_id`) REFERENCES `item_options`(`id`) ON DELETE SET NULL,
    INDEX `idx_sign_vocab_type` (`word_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Sign Sessions Table (SCHEMA ONLY - SL-09, SL-10, ADM-04)
DROP TABLE IF EXISTS `sign_sessions`;
CREATE TABLE `sign_sessions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NULL,
    `recognized_words` TEXT NULL,
    `final_sentence` TEXT NULL,
    `corrections` INT NOT NULL DEFAULT 0,
    `model_version_id` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`model_version_id`) REFERENCES `model_versions`(`id`) ON DELETE SET NULL,
    INDEX `idx_sign_sessions_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Gesture Samples Table (SCHEMA ONLY - SL-18)
DROP TABLE IF EXISTS `gesture_samples`;
CREATE TABLE `gesture_samples` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `vocabulary_id` INT UNSIGNED NOT NULL,
    `landmark_sequence` JSON NOT NULL,
    `signer_code` VARCHAR(50) NOT NULL,
    `consent` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`vocabulary_id`) REFERENCES `sign_vocabulary`(`id`) ON DELETE CASCADE,
    INDEX `idx_gesture_samples_vocab` (`vocabulary_id`),
    INDEX `idx_gesture_samples_signer` (`signer_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
