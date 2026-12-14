-- ==============================================================================
-- CafeSign Production Catalog Seed: 001_catalog_seed.sql
-- Safe for production: 5 categories, 25 bilingual menu items, item options,
-- and baseline sign vocabulary. Contains NO demo user accounts or passwords.
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM `sign_vocabulary`;
DELETE FROM `model_versions`;
DELETE FROM `item_options`;
DELETE FROM `menu_items`;
DELETE FROM `categories`;

-- 1. Categories (5 categories)
INSERT INTO `categories` (`id`, `name_ar`, `name_en`, `sort_order`, `is_active`) VALUES
(1, 'مشروبات ساخنة', 'Hot Drinks', 1, 1),
(2, 'مشروبات باردة', 'Cold Drinks', 2, 1),
(3, 'شاي وعصائر وماء', 'Tea, Juice & Water', 3, 1),
(4, 'مأكولات ومخبوزات', 'Bakery & Sandwiches', 4, 1),
(5, 'حلويات وشوكولاتة', 'Desserts & Chocolate', 5, 1);

-- 2. Menu Items (25 bilingual items)
INSERT INTO `menu_items` (`id`, `category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`) VALUES
-- Category 1: Hot Drinks (6 items)
(1, 1, 'إسبريسو مزدوج', 'Double Espresso', 'مستخلص من حبوب بن مختصة غنية بنكهة الشوكولاتة الداكنة', 'Rich double shot of specialty espresso', 12.00, 'public/images/espresso.jpg', 1),
(2, 1, 'قهوة أمريكانو', 'Americano Coffee', 'شوت إسبريسو مزدوج مع الماء الساخن لنكهة قهوة متوازنة', 'Double espresso diluted with hot water for a crisp coffee', 15.00, 'public/images/americano.jpg', 1),
(3, 1, 'سبانش لاتيه ساخن', 'Hot Spanish Latte', 'إسبريسو ممزوج بالحليب المبخر والحليب المكثف المحلى', 'Espresso with steamed milk and sweetened condensed milk', 22.00, 'public/images/spanish_latte_hot.jpg', 1),
(4, 1, 'كابتشينو كلاسيك', 'Classic Cappuccino', 'توازن مثالي بين الإسبريسو والحليب المبخر والرغوة الغنية', 'Equal balance of espresso, steamed milk, and thick microfoam', 19.00, 'public/images/cappuccino.jpg', 1),
(5, 1, 'لاتيه ساخن', 'Hot Latte', 'إسبريسو مميز ممزوج بالحليب المبخر ورغوة ناعمة', 'Specialty espresso blended with textured steamed milk', 20.00, 'public/images/spanish_latte_hot.jpg', 1),
(6, 1, 'شوكولاتة ساخنة', 'Hot Chocolate', 'شوكولاتة بلجيكية داكنة مذابة في الحليب المبخر', 'Melted Belgian dark chocolate whisked into steamed milk', 18.00, 'public/images/hot_chocolate.jpg', 1),

-- Category 2: Cold Drinks (5 items)
(7, 2, 'آيس لاتيه', 'Iced Latte', 'إسبريسو طازج مع الحليب البارد ومكعبات الثلج', 'Fresh espresso poured over chilled milk and ice', 21.00, 'public/images/iced_latte.jpg', 1),
(8, 2, 'آيس سبانش لاتيه', 'Iced Spanish Latte', 'حليب بارد مع حلاوة متوازنة وإسبريسو طازج مثلج', 'Chilled milk with balanced sweetness over fresh espresso and ice', 24.00, 'public/images/iced_spanish.jpg', 1),
(9, 2, 'كولد برو منقوع بارد', 'Signature Cold Brew', 'قهوة مقطرة ببطء على البارد لمدة 18 ساعة', 'Slow-steeped 18-hour cold brew coffee with a silky finish', 20.00, 'public/images/cold_brew.jpg', 1),
(10, 2, 'موكا مثلجة', 'Iced Mocha', 'إسبريسو مع صوص الشوكولاتة والحليب البارد والثلج', 'Espresso, chocolate sauce, chilled milk, and ice', 23.00, 'public/images/iced_mocha.jpg', 1),
(11, 2, 'حليب بارد بالعسل', 'Chilled Honey Milk', 'حليب طازج مبرد محلى بعسل الزهور الطبيعي', 'Fresh chilled milk lightly sweetened with blossom honey', 14.00, 'public/images/milk.jpg', 1),

-- Category 3: Tea, Juice & Water (5 items)
(12, 3, 'شاي أسود كلاسيك', 'Classic Black Tea', 'شاي أسود فاخر محضر طازجاً على الطريقة التقليدية', 'Freshly brewed classic black tea', 10.00, 'public/images/tea.jpg', 1),
(13, 3, 'شاي كرك بالزعفران', 'Saffron Karak Tea', 'شاي مركز غني بالحليب والهيل والزعفران الطبيعي', 'Simmered spiced tea with milk, cardamom, and saffron', 12.00, 'public/images/karak.jpg', 1),
(14, 3, 'كركديه بارد بالرمان', 'Iced Hibiscus Tea', 'شاي كركديه طبيعي منعش ممزوج بخلاصة الرمان', 'Chilled hibiscus tea with pomegranate and lime', 16.00, 'public/images/hibiscus.jpg', 1),
(15, 3, 'عصير برتقال طازج', 'Fresh Orange Juice', 'عصير برتقال طبيعي معصور طازجاً بدون إضافات', '100% freshly squeezed natural orange juice', 16.00, 'public/images/orange_juice.jpg', 1),
(16, 3, 'مياه معدنية', 'Mineral Water', 'مياه شرب معدنية نقية ومبردة (330 مل)', 'Pure chilled bottled mineral water (330ml)', 4.00, 'public/images/water.jpg', 1),

-- Category 4: Bakery & Sandwiches (4 items)
(17, 4, 'بسكويت الزبدة الكلاسيك', 'Classic Butter Biscuit', 'بسكويت مقرمش بالزبدة الفرنسية يقدم مع القهوة أو الشاي', 'Crisp French butter biscuit ideal with coffee or tea', 9.00, 'public/images/biscuit.jpg', 1),
(18, 4, 'سندويش حلومي بالبيستو', 'Grilled Halloumi Pesto', 'جبنة حلومي مشوية مع صلصة البيستو بخبز الساوردو', 'Grilled halloumi and basil pesto on toasted sourdough', 26.00, 'public/images/halloumi.jpg', 1),
(19, 4, 'كرواسون ديك رومي وجبن', 'Turkey & Cheddar Croissant', 'كرواسون فرنسي محشو بالديك الرومي المدخن وجبن الشيدر', 'Flaky butter croissant with smoked turkey and cheddar', 22.00, 'public/images/croissant_turkey.jpg', 1),
(20, 4, 'بريوش بيض بالترفل', 'Truffle Egg Brioche', 'بيض مخفوق كريمي بزيت الترفل في خبز بريوش محمص', 'Creamy scrambled eggs with truffle oil on toasted brioche', 28.00, 'public/images/truffle_egg.jpg', 1),

-- Category 5: Desserts & Chocolate (5 items)
(21, 5, 'تشيز كيك سان سيباستيان', 'San Sebastian Cheesecake', 'كيكة الجبن الباسكية الشهيرة بقوامها الكريمي الذائب', 'Basque burnt cheesecake with a creamy molten center', 28.00, 'public/images/san_sebastian.jpg', 1),
(22, 5, 'كيك شوكولاتة غني', 'Rich Chocolate Cake', 'طبقات كيك الشوكولاتة الداكنة مع جناش الكاكاو', 'Moist dark chocolate layer cake with cocoa ganache', 24.00, 'public/images/chocolate_cake.jpg', 1),
(23, 5, 'كيكة العسل الروسية', 'Honey Layer Cake', 'طبقات كيك العسل الطرية مع كريمة الفانيليا', 'Delicate honey sponge layers with vanilla cream', 25.00, 'public/images/honey_cake.jpg', 1),
(24, 5, 'كوكيز شوكولاتة بلجيكية', 'Belgian Chocolate Cookie', 'كوكيز طري محشو بقطع الشوكولاتة البلجيكية الدافئة', 'Soft-baked cookie loaded with Belgian chocolate chunks', 14.00, 'public/images/cookie.jpg', 1),
(25, 5, 'براوني شوكولاتة داكنة', 'Dark Chocolate Brownie', 'براوني غني بالشوكولاتة الداكنة والمكسرات المحمصة', 'Fudgy dark chocolate brownie with roasted walnuts', 16.00, 'public/images/brownie.jpg', 1);

-- 3. Item Options (Sizes, Temperature, Milk, Sugar, Extras)
INSERT INTO `item_options` (`id`, `item_id`, `type`, `name_ar`, `name_en`, `price_change`) VALUES
-- Coffee / Americano (item_id = 2)
(1, 2, 'size', 'صغير (8 أونصة)', 'Small (8oz)', 0.00),
(2, 2, 'size', 'وسط (12 أونصة)', 'Medium (12oz)', 3.00),
(3, 2, 'size', 'كبير (16 أونصة)', 'Large (16oz)', 6.00),
(4, 2, 'temperature', 'ساخن', 'Hot', 0.00),
(5, 2, 'temperature', 'بارد مع ثلج', 'Iced / Cold', 1.00),
(6, 2, 'extra', 'شوت إسبريسو إضافي', 'Extra Espresso Shot', 5.00),

-- Hot Spanish Latte (item_id = 3)
(7, 3, 'size', 'صغير (8 أونصة)', 'Small (8oz)', 0.00),
(8, 3, 'size', 'وسط (12 أونصة)', 'Medium (12oz)', 3.00),
(9, 3, 'size', 'كبير (16 أونصة)', 'Large (16oz)', 6.00),
(10, 3, 'milk', 'حليب كامل الدسم', 'Whole Milk', 0.00),
(11, 3, 'milk', 'حليب شوفان عضوي', 'Organic Oat Milk', 4.00),
(12, 3, 'milk', 'حليب لوز خفيف', 'Almond Milk', 4.00),
(13, 3, 'sugar', 'حلاوة معتدلة', 'Regular Sweetness', 0.00),
(14, 3, 'sugar', 'بدون سكر', 'No Sugar', 0.00),

-- Cappuccino (item_id = 4)
(15, 4, 'size', 'صغير (8 أونصة)', 'Small (8oz)', 0.00),
(16, 4, 'size', 'كبير (16 أونصة)', 'Large (16oz)', 5.00),
(17, 4, 'milk', 'حليب كامل الدسم', 'Whole Milk', 0.00),
(18, 4, 'milk', 'حليب شوفان عضوي', 'Organic Oat Milk', 4.00),

-- Iced Latte (item_id = 7)
(19, 7, 'size', 'صغير (8 أونصة)', 'Small (8oz)', 0.00),
(20, 7, 'size', 'كبير (16 أونصة)', 'Large (16oz)', 5.00),
(21, 7, 'temperature', 'بارد مع ثلج', 'Cold with Ice', 0.00),
(22, 7, 'milk', 'حليب كامل الدسم', 'Whole Milk', 0.00),
(23, 7, 'milk', 'حليب شوفان', 'Oat Milk', 4.00),

-- Black Tea (item_id = 12)
(24, 12, 'sugar', 'سكر عادي', 'Regular Sugar', 0.00),
(25, 12, 'sugar', 'بدون سكر', 'No Sugar', 0.00),

-- Chocolate Cake (item_id = 22)
(26, 22, 'extra', 'صوص شوكولاتة إضافي', 'Extra Chocolate Sauce', 5.00);

-- 4. Sign Vocabulary (unchanged pending final dictionary confirmation)
INSERT INTO `sign_vocabulary` (`id`, `label_ar`, `label_en`, `word_type`, `mapped_item_id`, `mapped_option_id`) VALUES
(1, 'قهوة', 'coffee', 'item', 2, NULL),
(2, 'شاي', 'tea', 'item', 12, NULL),
(3, 'حليب', 'milk', 'option', NULL, 10),
(4, 'ماء', 'water', 'item', 16, NULL),
(5, 'عصير', 'juice', 'item', 15, NULL),
(6, 'إسبريسو', 'espresso', 'item', 1, NULL),
(7, 'كابتشينو', 'cappuccino', 'item', 4, NULL),
(8, 'لاتيه', 'latte', 'item', 5, NULL),
(9, 'حار', 'hot', 'option', NULL, 4),
(10, 'بارد', 'cold', 'option', NULL, 5),
(11, 'ثلج', 'ice', 'option', NULL, 21),
(12, 'صغير', 'small', 'size', NULL, 1),
(13, 'كبير', 'large', 'size', NULL, 3),
(14, 'المزيد / إضافي', 'more', 'quantity', NULL, NULL),
(15, 'كيك', 'cake', 'item', 22, NULL),
(16, 'بسكويت', 'biscuit', 'item', 17, NULL),
(17, 'شوكولاتة', 'chocolate', 'option', NULL, 26),
(18, 'نعم', 'yes', 'control', NULL, NULL),
(19, 'لا', 'no', 'control', NULL, NULL),
(20, 'الفاتورة', 'bill', 'control', NULL, NULL),
(21, 'شكراً', 'thank you', 'intent', NULL, NULL);

-- 5. Initial Model Version Record
INSERT INTO `model_versions` (`id`, `version`, `accuracy_report`, `latency_ms`, `is_active`, `created_at`) VALUES
(1, 'v0.1-asl-citizen', JSON_OBJECT('dataset', 'ASL Citizen', 'signs_count', 21, 'in_browser', true, 'records_user_data', false), 45, 1, NOW());

SET FOREIGN_KEY_CHECKS = 1;
