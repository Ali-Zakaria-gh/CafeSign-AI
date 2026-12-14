-- ==============================================================================
-- CafeSign Seed Data
-- Migration / Seed: 001_seed_data.sql
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM `order_item_options`;
DELETE FROM `order_items`;
DELETE FROM `payments`;
DELETE FROM `orders`;
DELETE FROM `gesture_samples`;
DELETE FROM `sign_sessions`;
DELETE FROM `sign_vocabulary`;
DELETE FROM `model_versions`;
DELETE FROM `item_options`;
DELETE FROM `menu_items`;
DELETE FROM `categories`;
DELETE FROM `users`;

-- 1. Users (Admin, Cashier, Kitchen, Customer)
-- Passwords:
-- admin@cafesign.local    => admin123
-- cashier@cafesign.local  => cashier123
-- kitchen@cafesign.local  => kitchen123
-- customer@cafesign.local => customer123
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `demo_balance`, `created_at`) VALUES
(1, 'System Administrator', 'admin@cafesign.local', '$2y$10$X7bmsD6aX2NO91lngVr7Ke.aNZuL/f0tLFgKmPVr7XKr5dNcoAmZG', 'admin', 0.00, NOW()),
(2, 'Main Counter Cashier', 'cashier@cafesign.local', '$2y$10$rA.pjtg1iQueyvYdVUYySOySJtDadw0pbSC53MY35PNdhWIFx9b12', 'cashier', 0.00, NOW()),
(3, 'Barista & Kitchen Display', 'kitchen@cafesign.local', '$2y$10$mOPZyt/k90NmxSM49NLep.Vo03S7IiTh3vcBetNXTgQmY4dBLw.em', 'kitchen', 0.00, NOW()),
(4, 'Test Customer Account', 'customer@cafesign.local', '$2y$10$kc4lX56mTonpSJ/G6rg5keY73260HyqYDJj6P3NU0QpupBJntu4la', 'customer', 150.00, NOW());

-- 2. Categories (MENU-01)
INSERT INTO `categories` (`id`, `name_ar`, `name_en`, `sort_order`, `is_active`) VALUES
(1, 'مشروبات ساخنة', 'Hot Drinks', 1, 1),
(2, 'مشروبات باردة', 'Cold Drinks', 2, 1),
(3, 'مأكولات وسندويشات', 'Food & Sandwiches', 3, 1),
(4, 'حلويات ومخبوزات', 'Desserts & Pastries', 4, 1);

-- 3. Menu Items (MENU-01, MENU-02, MENU-04)
INSERT INTO `menu_items` (`id`, `category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`) VALUES
-- Hot Drinks
(1, 1, 'إسبريسو مزدوج', 'Double Espresso', 'مستخلص من حبوب بن مختصة غنية بنكهة الشوكولاتة الداكنة والمكسرات', 'Extracted from specialty beans with rich dark chocolate and nut notes', 12.00, 'public/images/espresso.jpg', 1),
(2, 1, 'أمريكانو كلاسيك', 'Classic Americano', 'شوت إسبريسو مزدوج مع الماء الساخن لنكهة قهوة نقية ومتوازنة', 'Double shot of espresso diluted with hot water for a crisp balanced flavor', 15.00, 'public/images/americano.jpg', 1),
(3, 1, 'سبانش لاتيه ساخن', 'Hot Spanish Latte', 'إسبريسو مميز ممزوج بالحليب المبخر ولمسة حلاوة كراميلية لطيفة', 'Specialty espresso blended with textured steamed milk and delicate sweetened condensed milk', 22.00, 'public/images/spanish_latte_hot.jpg', 1),
(4, 1, 'شاي كرك سعودي بالزعفران', 'Saudi Karak Tea with Saffron', 'شاي مركز غني بالحليب والهيل والزعفران الطبيعي مطبوخ على نار هادئة', 'Simmered spiced black tea with rich milk, green cardamom, and natural saffron', 10.00, 'public/images/karak.jpg', 1),

-- Cold Drinks
(5, 2, 'آيس سبانش لاتيه', 'Iced Spanish Latte', 'المشروب الأكثر طلباً: حليب بارد مع حلاوة متوازنة وإسبريسو طازج مثلج', 'Our bestseller: chilled milk with balanced sweetness, poured over fresh espresso and ice', 24.00, 'public/images/iced_spanish.jpg', 1),
(6, 2, 'كولد برو منقوع بارد', 'Signature Cold Brew', 'قهوة مقطرة ببطء على البارد لمدة 18 ساعة لنكهة سلسة وبحموضة منخفضة', 'Slow-steeped for 18 hours cold, producing a naturally sweet and silky finish', 20.00, 'public/images/cold_brew.jpg', 1),
(7, 2, 'كركديه بارد بالرمان', 'Iced Hibiscus Pomegranate', 'شاي كركديه طبيعي منعش ممزوج بخلاصة الرمان والليمون المنعش', 'Infused hibiscus tea with fresh pomegranate syrup and a dash of lime', 16.00, 'public/images/hibiscus.jpg', 1),

-- Food & Sandwiches
(8, 3, 'سندويش حلومي بالبيستو', 'Grilled Halloumi Pesto', 'جبنة حلومي مشوية مع صلصة البيستو الإيطالية والطماطم المجففة بخبز الساوردو', 'Grilled Cypriot halloumi, aromatic basil pesto, and sun-dried tomatoes on toasted sourdough', 26.00, 'public/images/halloumi.jpg', 1),
(9, 3, 'كرواسون ديك رومي وجبن شيدر', 'Turkey & Cheddar Croissant', 'كرواسون فرنسي زبدي محشو بشرائح الديك الرومي المدخن وجبن الشيدر الذائب', 'Flaky butter croissant filled with premium smoked turkey breast and melted aged cheddar', 22.00, 'public/images/croissant_turkey.jpg', 1),
(10, 3, 'بروش بيض بالترفل', 'Truffle Scrambled Egg Brioche', 'بيض مخفوق كريمي بزيت الترفل الأسود في خبز بريوش طازج ومحمص', 'Velvety scrambled eggs infused with black truffle oil served inside a golden toasted brioche bun', 28.00, 'public/images/truffle_egg.jpg', 1),

-- Desserts & Pastries
(11, 4, 'تشيز كيك سان سيباستيان', 'San Sebastian Cheesecake', 'كيكة الجبن الباسكية الشهيرة بقوامها الكريمي الذائب وطبقتها العلوية المكرملة', 'Famous Basque burnt cheesecake with a luscious molten center and caramelized crust', 28.00, 'public/images/san_sebastian.jpg', 1),
(12, 4, 'كوكيز شوكولاتة بلجيكية دافئ', 'Warm Belgian Chocolate Cookie', 'كوكيز طري ومخبوز طازجاً محشو بقطع الشوكولاتة البلجيكية الغنية', 'Freshly baked soft cookie generously loaded with melted Belgian dark chocolate chunks', 14.00, 'public/images/cookie.jpg', 1);

-- 4. Item Options (MENU-03: size, milk, sugar, temperature, extra)
INSERT INTO `item_options` (`id`, `item_id`, `type`, `name_ar`, `name_en`, `price_change`) VALUES
-- Options for Americano (item_id = 2)
(1, 2, 'size', 'حجم صغير (8 أونصة)', 'Small (8oz)', 0.00),
(2, 2, 'size', 'حجم وسط (12 أونصة)', 'Medium (12oz)', 3.00),
(3, 2, 'size', 'حجم كبير (16 أونصة)', 'Large (16oz)', 6.00),
(4, 2, 'temperature', 'ساخن معتدل', 'Hot', 0.00),
(5, 2, 'temperature', 'ساخن جداً', 'Extra Hot', 0.00),
(6, 2, 'extra', 'شوت إسبريسو إضافي', 'Extra Espresso Shot', 5.00),

-- Options for Hot Spanish Latte (item_id = 3)
(7, 3, 'size', 'حجم صغير (8 أونصة)', 'Small (8oz)', 0.00),
(8, 3, 'size', 'حجم وسط (12 أونصة)', 'Medium (12oz)', 3.00),
(9, 3, 'size', 'حجم كبير (16 أونصة)', 'Large (16oz)', 6.00),
(10, 3, 'milk', 'حليب كامل الدسم', 'Whole Milk', 0.00),
(11, 3, 'milk', 'حليب شوفان عضوي', 'Organic Oat Milk', 4.00),
(12, 3, 'milk', 'حليب لوز خفيف', 'Almond Milk', 4.00),
(13, 3, 'sugar', 'حلاوة معتدلة (عادية)', 'Regular Sweetness', 0.00),
(14, 3, 'sugar', 'حلاوة خفيفة', 'Less Sweet', 0.00),
(15, 3, 'sugar', 'بدون حلاوة إضافية', 'No Added Sweetener', 0.00),

-- Options for Iced Spanish Latte (item_id = 5)
(16, 5, 'size', 'حجم وسط (12 أونصة)', 'Medium (12oz)', 0.00),
(17, 5, 'size', 'حجم كبير (16 أونصة)', 'Large (16oz)', 4.00),
(18, 5, 'milk', 'حليب كامل الدسم', 'Whole Milk', 0.00),
(19, 5, 'milk', 'حليب شوفان عضوي', 'Organic Oat Milk', 4.00),
(20, 5, 'milk', 'حليب لوز خفيف', 'Almond Milk', 4.00),
(21, 5, 'sugar', 'حلاوة معتدلة', 'Regular Sweetness', 0.00),
(22, 5, 'sugar', 'حلاوة خفيفة', 'Less Sweet', 0.00),
(23, 5, 'extra', 'شوت إسبريسو إضافي', 'Extra Espresso Shot', 5.00),

-- Options for Karak Tea (item_id = 4)
(24, 4, 'sugar', 'سكر عادي', 'Regular Sugar', 0.00),
(25, 4, 'sugar', 'سكر خفيف', 'Less Sugar', 0.00),
(26, 4, 'sugar', 'بدون سكر', 'No Sugar', 0.00),
(27, 4, 'extra', 'زعفران إضافي', 'Extra Saffron', 4.00),

-- Options for San Sebastian Cheesecake (item_id = 11)
(28, 11, 'extra', 'صوص شوكولاتة بلجيكية سائلة', 'Warm Belgian Chocolate Sauce', 6.00),
(29, 11, 'extra', 'صوص كراميل مملح', 'Salted Caramel Sauce', 5.00);

-- 5. American Sign Language (ASL) Closed Cafe Vocabulary - 21 Signs (ASL Citizen dataset)
INSERT INTO `sign_vocabulary` (`id`, `label_ar`, `label_en`, `word_type`, `mapped_item_id`, `mapped_option_id`) VALUES
(1, 'قهوة', 'coffee', 'item', 2, NULL),
(2, 'شاي', 'tea', 'item', 4, NULL),
(3, 'حليب', 'milk', 'option', NULL, 10),
(4, 'ماء', 'water', 'item', NULL, NULL),
(5, 'عصير', 'juice', 'item', 7, NULL),
(6, 'إسبريسو', 'espresso', 'item', 1, NULL),
(7, 'كابتشينو', 'cappuccino', 'item', 3, NULL),
(8, 'لاتيه', 'latte', 'item', 3, NULL),
(9, 'حار', 'hot', 'option', NULL, 4),
(10, 'بارد', 'cold', 'option', NULL, NULL),
(11, 'ثلج', 'ice', 'option', NULL, NULL),
(12, 'صغير', 'small', 'size', NULL, 1),
(13, 'كبير', 'large', 'size', NULL, 3),
(14, 'المزيد / إضافي', 'more', 'quantity', NULL, NULL),
(15, 'كيك', 'cake', 'item', 10, NULL),
(16, 'بسكويت', 'biscuit', 'item', 8, NULL),
(17, 'شوكولاتة', 'chocolate', 'option', NULL, 28),
(18, 'نعم', 'yes', 'control', NULL, NULL),
(19, 'لا', 'no', 'control', NULL, NULL),
(20, 'الفاتورة', 'bill', 'control', NULL, NULL),
(21, 'شكراً', 'thank you', 'intent', NULL, NULL);

-- 6. Initial Model Version Record (ASL Citizen Public Dataset - In-Browser Only)
INSERT INTO `model_versions` (`id`, `version`, `accuracy_report`, `latency_ms`, `is_active`, `created_at`) VALUES
(1, 'v0.1-asl-citizen', JSON_OBJECT('dataset', 'ASL Citizen', 'signs_count', 21, 'in_browser', true, 'records_user_data', false, 'notes', 'Closed 21-sign ASL cafe vocabulary'), 45, 1, NOW());

SET FOREIGN_KEY_CHECKS = 1;
