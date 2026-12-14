-- ==============================================================================
-- CafeSign Database Migration: 003_order_number_counter.sql
-- Adds atomic sequential order number counter starting at 1001
-- (preserving any existing CS-... orders).
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `order_counters` (
    `name` VARCHAR(50) NOT NULL,
    `next_number` BIGINT UNSIGNED NOT NULL DEFAULT 1001,
    PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `order_counters` (`name`, `next_number`)
SELECT
    'order_number',
    GREATEST(
        1001,
        COALESCE(
            (SELECT MAX(CAST(order_number AS UNSIGNED)) + 1 FROM orders WHERE order_number REGEXP '^[0-9]+$'),
            1001
        )
    );
