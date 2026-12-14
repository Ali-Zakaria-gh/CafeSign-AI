-- ==============================================================================
-- CafeSign Demo / Development Seed: 002_demo_seed.sql
-- DO NOT IMPORT IN PRODUCTION! Contains demo test accounts and sample orders.
-- Import 001_catalog_seed.sql first.
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM `sign_sessions`;
DELETE FROM `order_item_options`;
DELETE FROM `order_items`;
DELETE FROM `payments`;
DELETE FROM `orders`;
DELETE FROM `users`;

-- 1. Demo Users (see local DEMO_ACCOUNTS.md for development login credentials)
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `demo_balance`, `is_active`, `created_at`) VALUES
(1, 'System Administrator', 'admin@cafesign.local', '$2y$10$X7bmsD6aX2NO91lngVr7Ke.aNZuL/f0tLFgKmPVr7XKr5dNcoAmZG', 'admin', 0.00, 1, NOW()),
(2, 'Main Counter Cashier', 'cashier@cafesign.local', '$2y$10$rA.pjtg1iQueyvYdVUYySOySJtDadw0pbSC53MY35PNdhWIFx9b12', 'cashier', 0.00, 1, NOW()),
(3, 'Barista & Kitchen Display', 'kitchen@cafesign.local', '$2y$10$mOPZyt/k90NmxSM49NLep.Vo03S7IiTh3vcBetNXTgQmY4dBLw.em', 'kitchen', 0.00, 1, NOW()),
(4, 'Test Customer Account', 'customer@cafesign.local', '$2y$10$kc4lX56mTonpSJ/G6rg5keY73260HyqYDJj6P3NU0QpupBJntu4la', 'customer', 150.00, 1, NOW());

-- 2. Sample Orders (15 orders across statuses, including 2 sign language orders)
INSERT INTO `orders` (`id`, `order_number`, `guest_token`, `user_id`, `order_type`, `source`, `status`, `total`, `notes`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 'CS-DEMO-0001', 'tok_demo_0001_a1b2c3d4', 4, 'dine_in', 'touch', 'completed', 27.00, 'Table 3', DATE_SUB(NOW(), INTERVAL 3 HOUR), DATE_SUB(NOW(), INTERVAL 3 HOUR), DATE_SUB(NOW(), INTERVAL 170 MINUTE)),
(2, 'CS-DEMO-0002', 'tok_demo_0002_a1b2c3d4', NULL, 'takeaway', 'sign', 'completed', 26.00, 'Sign Language (ASL): Large hot latte', DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_SUB(NOW(), INTERVAL 110 MINUTE)),
(3, 'CS-DEMO-0003', 'tok_demo_0003_a1b2c3d4', 4, 'dine_in', 'touch', 'completed', 38.00, NULL, DATE_SUB(NOW(), INTERVAL 90 MINUTE), DATE_SUB(NOW(), INTERVAL 90 MINUTE), DATE_SUB(NOW(), INTERVAL 80 MINUTE)),
(4, 'CS-DEMO-0004', 'tok_demo_0004_a1b2c3d4', NULL, 'takeaway', 'touch', 'cancelled', 15.00, 'Customer changed mind', NULL, DATE_SUB(NOW(), INTERVAL 85 MINUTE), DATE_SUB(NOW(), INTERVAL 82 MINUTE)),
(5, 'CS-DEMO-0005', 'tok_demo_0005_a1b2c3d4', 4, 'takeaway', 'touch', 'completed', 24.00, NULL, DATE_SUB(NOW(), INTERVAL 70 MINUTE), DATE_SUB(NOW(), INTERVAL 70 MINUTE), DATE_SUB(NOW(), INTERVAL 60 MINUTE)),
(6, 'CS-DEMO-0006', 'tok_demo_0006_a1b2c3d4', NULL, 'dine_in', 'touch', 'ready', 29.00, 'Table 5', DATE_SUB(NOW(), INTERVAL 25 MINUTE), DATE_SUB(NOW(), INTERVAL 25 MINUTE), DATE_SUB(NOW(), INTERVAL 10 MINUTE)),
(7, 'CS-DEMO-0007', 'tok_demo_0007_a1b2c3d4', 4, 'takeaway', 'touch', 'ready', 20.00, NULL, DATE_SUB(NOW(), INTERVAL 20 MINUTE), DATE_SUB(NOW(), INTERVAL 20 MINUTE), DATE_SUB(NOW(), INTERVAL 8 MINUTE)),
(8, 'CS-DEMO-0008', 'tok_demo_0008_a1b2c3d4', NULL, 'dine_in', 'sign', 'preparing', 24.00, 'Sign Language (ASL): Small iced chocolate cake', DATE_SUB(NOW(), INTERVAL 15 MINUTE), DATE_SUB(NOW(), INTERVAL 15 MINUTE), DATE_SUB(NOW(), INTERVAL 7 MINUTE)),
(9, 'CS-DEMO-0009', 'tok_demo_0009_a1b2c3d4', 4, 'takeaway', 'touch', 'preparing', 19.00, 'Extra foam', DATE_SUB(NOW(), INTERVAL 12 MINUTE), DATE_SUB(NOW(), INTERVAL 12 MINUTE), DATE_SUB(NOW(), INTERVAL 5 MINUTE)),
(10, 'CS-DEMO-0010', 'tok_demo_0010_a1b2c3d4', NULL, 'dine_in', 'touch', 'preparing', 36.00, 'Table 2', NULL, DATE_SUB(NOW(), INTERVAL 10 MINUTE), DATE_SUB(NOW(), INTERVAL 4 MINUTE)),
(11, 'CS-DEMO-0011', 'tok_demo_0011_a1b2c3d4', 4, 'takeaway', 'touch', 'received', 12.00, NULL, DATE_SUB(NOW(), INTERVAL 6 MINUTE), DATE_SUB(NOW(), INTERVAL 6 MINUTE), DATE_SUB(NOW(), INTERVAL 6 MINUTE)),
(12, 'CS-DEMO-0012', 'tok_demo_0012_a1b2c3d4', NULL, 'dine_in', 'touch', 'received', 26.00, 'Table 8 - Pay cash', NULL, DATE_SUB(NOW(), INTERVAL 5 MINUTE), DATE_SUB(NOW(), INTERVAL 5 MINUTE)),
(13, 'CS-DEMO-0013', 'tok_demo_0013_a1b2c3d4', NULL, 'takeaway', 'touch', 'received', 18.00, NULL, DATE_SUB(NOW(), INTERVAL 4 MINUTE), DATE_SUB(NOW(), INTERVAL 4 MINUTE), DATE_SUB(NOW(), INTERVAL 4 MINUTE)),
(14, 'CS-DEMO-0014', 'tok_demo_0014_a1b2c3d4', 4, 'takeaway', 'touch', 'received', 28.00, NULL, DATE_SUB(NOW(), INTERVAL 2 MINUTE), DATE_SUB(NOW(), INTERVAL 2 MINUTE), DATE_SUB(NOW(), INTERVAL 2 MINUTE)),
(15, 'CS-DEMO-0015', 'tok_demo_0015_a1b2c3d4', NULL, 'dine_in', 'touch', 'received', 14.00, 'Table 1 - Pay cash', NULL, DATE_SUB(NOW(), INTERVAL 1 MINUTE), DATE_SUB(NOW(), INTERVAL 1 MINUTE));

-- 3. Sign Sessions for the 2 sign language orders
INSERT INTO `sign_sessions` (`id`, `order_id`, `recognized_words`, `final_sentence`, `corrections`, `model_version_id`, `created_at`) VALUES
(1, 2, '["large", "hot", "latte"]', 'Large hot latte', 0, 1, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, 8, '["small", "ice", "chocolate", "cake"]', 'Small iced chocolate cake', 0, 1, DATE_SUB(NOW(), INTERVAL 15 MINUTE));

-- 4. Sample Order Items
INSERT INTO `order_items` (`id`, `order_id`, `item_id`, `quantity`, `unit_price`, `notes`) VALUES
(1, 1, 2, 1, 15.00, NULL),
(2, 1, 1, 1, 12.00, NULL),
(3, 2, 3, 1, 26.00, 'Large + Hot'),
(4, 3, 18, 1, 26.00, NULL),
(5, 3, 13, 1, 12.00, NULL),
(6, 4, 2, 1, 15.00, NULL),
(7, 5, 8, 1, 24.00, NULL),
(8, 6, 4, 1, 19.00, NULL),
(9, 6, 12, 1, 10.00, NULL),
(10, 7, 9, 1, 20.00, NULL),
(11, 8, 22, 1, 24.00, NULL),
(12, 9, 4, 1, 19.00, NULL),
(13, 10, 15, 1, 16.00, NULL),
(14, 10, 7, 1, 20.00, NULL),
(15, 11, 1, 1, 12.00, NULL),
(16, 12, 18, 1, 26.00, NULL),
(17, 13, 6, 1, 18.00, NULL),
(18, 14, 21, 1, 28.00, NULL),
(19, 15, 24, 1, 14.00, NULL);

-- 5. Sample Payments
INSERT INTO `payments` (`id`, `order_id`, `method`, `amount`, `status`, `created_at`) VALUES
(1, 1, 'demo_balance', 27.00, 'paid', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(2, 2, 'demo_balance', 26.00, 'paid', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(3, 3, 'demo_balance', 38.00, 'paid', DATE_SUB(NOW(), INTERVAL 90 MINUTE)),
(4, 4, 'cash', 15.00, 'failed', DATE_SUB(NOW(), INTERVAL 85 MINUTE)),
(5, 5, 'demo_balance', 24.00, 'paid', DATE_SUB(NOW(), INTERVAL 70 MINUTE)),
(6, 6, 'cash', 29.00, 'paid', DATE_SUB(NOW(), INTERVAL 25 MINUTE)),
(7, 7, 'demo_balance', 20.00, 'paid', DATE_SUB(NOW(), INTERVAL 20 MINUTE)),
(8, 8, 'demo_balance', 24.00, 'paid', DATE_SUB(NOW(), INTERVAL 15 MINUTE)),
(9, 9, 'demo_balance', 19.00, 'paid', DATE_SUB(NOW(), INTERVAL 12 MINUTE)),
(10, 10, 'cash', 36.00, 'pending', DATE_SUB(NOW(), INTERVAL 10 MINUTE)),
(11, 11, 'demo_balance', 12.00, 'paid', DATE_SUB(NOW(), INTERVAL 6 MINUTE)),
(12, 12, 'cash', 26.00, 'pending', DATE_SUB(NOW(), INTERVAL 5 MINUTE)),
(13, 13, 'demo_balance', 18.00, 'paid', DATE_SUB(NOW(), INTERVAL 4 MINUTE)),
(14, 14, 'demo_balance', 28.00, 'paid', DATE_SUB(NOW(), INTERVAL 2 MINUTE)),
(15, 15, 'cash', 14.00, 'pending', DATE_SUB(NOW(), INTERVAL 1 MINUTE));

SET FOREIGN_KEY_CHECKS = 1;
