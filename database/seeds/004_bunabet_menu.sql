-- ==============================================================================
-- CafeSign - Buna Bet Menu Seed (Aligned with Menu_v2_19.html + ASL Codes)
-- Safely deactivates old unrelated items and installs the exact Buna Bet menu
-- with extracted product photos (public/images/menu/*.jpg) and prices.
-- ==============================================================================

UPDATE `categories` SET `is_active` = 0;
UPDATE `menu_items` SET `is_available` = 0;

-- 1. Categories
INSERT INTO `categories` (`name_ar`, `name_en`, `sort_order`, `is_active`)
SELECT 'المخبوزات', 'Bakery', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `name_en` = 'Bakery');
UPDATE `categories` SET `sort_order` = 1, `is_active` = 1 WHERE `name_en` = 'Bakery';

INSERT INTO `categories` (`name_ar`, `name_en`, `sort_order`, `is_active`)
SELECT 'V60', 'V60', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `name_en` = 'V60');
UPDATE `categories` SET `sort_order` = 2, `is_active` = 1 WHERE `name_en` = 'V60';

INSERT INTO `categories` (`name_ar`, `name_en`, `sort_order`, `is_active`)
SELECT 'إسبريسو وحليب', 'Espresso & Milk', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `name_en` = 'Espresso & Milk');
UPDATE `categories` SET `sort_order` = 3, `is_active` = 1 WHERE `name_en` = 'Espresso & Milk';

INSERT INTO `categories` (`name_ar`, `name_en`, `sort_order`, `is_active`)
SELECT 'أخرى', 'Other Drinks', 4, 1
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `name_en` = 'Other Drinks');
UPDATE `categories` SET `sort_order` = 4, `is_active` = 1 WHERE `name_en` = 'Other Drinks';

SET @cat_bakery   = (SELECT `id` FROM `categories` WHERE `name_en` = 'Bakery' LIMIT 1);
SET @cat_v60      = (SELECT `id` FROM `categories` WHERE `name_en` = 'V60' LIMIT 1);
SET @cat_espresso = (SELECT `id` FROM `categories` WHERE `name_en` = 'Espresso & Milk' LIMIT 1);
SET @cat_other    = (SELECT `id` FROM `categories` WHERE `name_en` = 'Other Drinks' LIMIT 1);

-- 2. Bakery (8 items from Menu_v2_19.html)
INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_bakery, 'سينابون زعتر', 'Cinnabon Zaatar', 'عجينة طرية بالزعتر وزيت الزيتون، مغطاة بلبنة كريمية.', 'Soft roll with zaatar & olive oil, topped with creamy labneh. (500 kcal)', 14.00, 'public/images/menu/cinnabon-zaatar.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cinnabon Zaatar');
UPDATE `menu_items` SET `category_id` = @cat_bakery, `name_ar` = 'سينابون زعتر', `description_en` = 'Soft roll with zaatar & olive oil, topped with creamy labneh. (500 kcal)', `price` = 14.00, `image` = 'public/images/menu/cinnabon-zaatar.jpg', `is_available` = 1 WHERE `name_en` = 'Cinnabon Zaatar';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_bakery, 'سينابون كلاسيك', 'Cinnabon Classic', 'سينابون القرفة مع كريمة ناعمة وصوص كراميل ومكسرات مقرمشة.', 'Cinnamon roll with smooth frosting, caramel drizzle & crunchy nuts. (450 kcal)', 16.00, 'public/images/menu/cinnabon-classic.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cinnabon Classic');
UPDATE `menu_items` SET `category_id` = @cat_bakery, `name_ar` = 'سينابون كلاسيك', `description_en` = 'Cinnamon roll with smooth frosting, caramel drizzle & crunchy nuts. (450 kcal)', `price` = 16.00, `image` = 'public/images/menu/cinnabon-classic.jpg', `is_available` = 1 WHERE `name_en` = 'Cinnabon Classic';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_bakery, 'سينابون تشوكليت', 'Cinnabon Chocolate', 'سينابون القرفة مع كريمة وصوص شوكولاتة وفيوتين مقرمش.', 'Cinnamon roll with frosting, chocolate sauce & crunchy feuilletine. (500 kcal)', 16.00, 'public/images/menu/cinnabon-chocolate.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cinnabon Chocolate');
UPDATE `menu_items` SET `category_id` = @cat_bakery, `name_ar` = 'سينابون تشوكليت', `description_en` = 'Cinnamon roll with frosting, chocolate sauce & crunchy feuilletine. (500 kcal)', `price` = 16.00, `image` = 'public/images/menu/cinnabon-chocolate.jpg', `is_available` = 1 WHERE `name_en` = 'Cinnabon Chocolate';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_bakery, 'سينابون بيكان', 'Cinnabon Pecan', 'مغطى بصوص البيكان والكراميل، وفوقه حبة بيكان محمصة.', 'Smothered in pecan caramel sauce, finished with a toasted pecan. (480 kcal)', 17.00, 'public/images/menu/cinnabon-pecan.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cinnabon Pecan');
UPDATE `menu_items` SET `category_id` = @cat_bakery, `name_ar` = 'سينابون بيكان', `description_en` = 'Smothered in pecan caramel sauce, finished with a toasted pecan. (480 kcal)', `price` = 17.00, `image` = 'public/images/menu/cinnabon-pecan.jpg', `is_available` = 1 WHERE `name_en` = 'Cinnabon Pecan';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_bakery, 'سينابون إنسيمادا', 'Cinnabon Ensaimada', 'حلو ومالح بنفس الوقت: كريمة ناعمة وجبن مبشور.', 'Sweet meets savory: smooth frosting and grated cheese. (350 kcal)', 16.00, 'public/images/menu/cinnabon-ensaimada.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cinnabon Ensaimada');
UPDATE `menu_items` SET `category_id` = @cat_bakery, `name_ar` = 'سينابون إنسيمادا', `description_en` = 'Sweet meets savory: smooth frosting and grated cheese. (350 kcal)', `price` = 16.00, `image` = 'public/images/menu/cinnabon-ensaimada.jpg', `is_available` = 1 WHERE `name_en` = 'Cinnabon Ensaimada';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_bakery, 'كوكيز', 'Cookies', 'كوكيز طري بالشوكولاتة.', 'Soft, chewy chocolate cookie. (300 kcal)', 10.00, 'public/images/menu/cookies.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cookies');
UPDATE `menu_items` SET `category_id` = @cat_bakery, `name_ar` = 'كوكيز', `description_en` = 'Soft, chewy chocolate cookie. (300 kcal)', `price` = 10.00, `image` = 'public/images/menu/cookies.jpg', `is_available` = 1 WHERE `name_en` = 'Cookies';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_bakery, 'كعك جوز الهند', 'Coconut Cake', 'مربعات كيك مغطاة بالشوكولاتة وجوز الهند.', 'Sponge squares coated in chocolate & coconut. (240 kcal)', 10.00, 'public/images/menu/coconut-cake.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Coconut Cake');
UPDATE `menu_items` SET `category_id` = @cat_bakery, `name_ar` = 'كعك جوز الهند', `description_en` = 'Sponge squares coated in chocolate & coconut. (240 kcal)', `price` = 10.00, `image` = 'public/images/menu/coconut-cake.jpg', `is_available` = 1 WHERE `name_en` = 'Coconut Cake';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_bakery, 'جرانولا', 'Granola', 'علبة جرانولا محمصة عندنا.', 'A jar of our house-toasted granola. (350 kcal)', 35.00, 'public/images/menu/granola.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Granola');
UPDATE `menu_items` SET `category_id` = @cat_bakery, `name_ar` = 'جرانولا', `description_en` = 'A jar of our house-toasted granola. (350 kcal)', `price` = 35.00, `image` = 'public/images/menu/granola.jpg', `is_available` = 1 WHERE `name_en` = 'Granola';

-- 3. V60 (3 items)
INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_v60, 'V60 إثيوبي', 'V60 Ethiopia', 'قهوة مقطّرة تبرز نكهات البن المختص.', 'Filter coffee that shows off Ethiopian origin. Hot or Cold (5 kcal)', 14.00, 'public/images/menu/v60.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'V60 Ethiopia');
UPDATE `menu_items` SET `category_id` = @cat_v60, `name_ar` = 'V60 إثيوبي', `description_en` = 'Filter coffee that shows off Ethiopian origin. Hot or Cold (5 kcal)', `price` = 14.00, `image` = 'public/images/menu/v60.jpg', `is_available` = 1 WHERE `name_en` = 'V60 Ethiopia';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_v60, 'V60 سيلفادور', 'V60 El Salvador', 'قهوة مقطّرة تبرز نكهات البن المختص.', 'Filter coffee that shows off El Salvador origin. Hot or Cold (5 kcal)', 14.00, 'public/images/menu/v60.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'V60 El Salvador');
UPDATE `menu_items` SET `category_id` = @cat_v60, `name_ar` = 'V60 سيلفادور', `description_en` = 'Filter coffee that shows off El Salvador origin. Hot or Cold (5 kcal)', `price` = 14.00, `image` = 'public/images/menu/v60.jpg', `is_available` = 1 WHERE `name_en` = 'V60 El Salvador';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_v60, 'V60 يمني', 'V60 Yemen', 'قهوة مقطّرة تبرز نكهات البن المختص.', 'Filter coffee that shows off Yemeni origin. Hot or Cold (5 kcal)', 15.00, 'public/images/menu/v60.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'V60 Yemen');
UPDATE `menu_items` SET `category_id` = @cat_v60, `name_ar` = 'V60 يمني', `description_en` = 'Filter coffee that shows off Yemeni origin. Hot or Cold (5 kcal)', `price` = 15.00, `image` = 'public/images/menu/v60.jpg', `is_available` = 1 WHERE `name_en` = 'V60 Yemen';

-- 4. Espresso & Milk
INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'إسبريسو برازيلي', 'Espresso Brazil', 'شوت مركّز من محاصيل مختصة.', 'A concentrated shot from specialty Brazilian origin. (5 kcal)', 9.00, 'public/images/menu/espresso.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Espresso Brazil');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'إسبريسو برازيلي', `description_en` = 'A concentrated shot from specialty Brazilian origin. (5 kcal)', `price` = 9.00, `image` = 'public/images/menu/espresso.jpg', `is_available` = 1 WHERE `name_en` = 'Espresso Brazil';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'إسبريسو حميد أنانادوش', 'Espresso Hamid Ananadosh', 'شوت مركّز من محاصيل مختصة.', 'A concentrated shot from specialty Hamid Ananadosh origin. (5 kcal)', 12.00, 'public/images/menu/espresso.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Espresso Hamid Ananadosh');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'إسبريسو حميد أنانادوش', `description_en` = 'A concentrated shot from specialty Hamid Ananadosh origin. (5 kcal)', `price` = 12.00, `image` = 'public/images/menu/espresso.jpg', `is_available` = 1 WHERE `name_en` = 'Espresso Hamid Ananadosh';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'أمريكانو', 'Americano', 'إسبريسو مع ماء، حار أو بارد.', 'Espresso and water, hot or iced. (5 kcal)', 12.00, 'public/images/menu/americano.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Americano');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'أمريكانو', `description_en` = 'Espresso and water, hot or iced. (5 kcal)', `price` = 12.00, `image` = 'public/images/menu/americano.jpg', `is_available` = 1 WHERE `name_en` = 'Americano';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'الفريدو', 'Alfredo', 'شوت إسبريسو فاخر مع ماء مبخّر، يُقدَّم بارد على الثلج.', 'A premium espresso shot with steamed water, served over ice. (5 kcal)', 14.00, 'public/images/menu/alfredo.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Alfredo');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'الفريدو', `description_en` = 'A premium espresso shot with steamed water, served over ice. (5 kcal)', `price` = 14.00, `image` = 'public/images/menu/alfredo.jpg', `is_available` = 1 WHERE `name_en` = 'Alfredo';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'كورتادو', 'Cortado', 'إسبريسو مع كمية قليلة من الحليب الدافئ، صغير وقوي.', 'Espresso cut with a little warm milk. Small and strong. (100 kcal)', 12.00, 'public/images/menu/cortado.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cortado');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'كورتادو', `description_en` = 'Espresso cut with a little warm milk. Small and strong. (100 kcal)', `price` = 12.00, `image` = 'public/images/menu/cortado.jpg', `is_available` = 1 WHERE `name_en` = 'Cortado';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'فلات وايت', 'Flat White', 'إسبريسو مع حليب مخملي ورغوة رقيقة، وطعم القهوة فيه واضح.', 'Espresso with velvety milk and a thin foam; the coffee shines through. (130 kcal)', 13.00, 'public/images/menu/flat-white.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Flat White');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'فلات وايت', `description_en` = 'Espresso with velvety milk and a thin foam; the coffee shines through. (130 kcal)', `price` = 13.00, `image` = 'public/images/menu/flat-white.jpg', `is_available` = 1 WHERE `name_en` = 'Flat White';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'كابتشينو', 'Cappuccino', 'إسبريسو مع حليب ورغوة كثيفة.', 'Espresso with milk and a thick layer of foam. (120 kcal)', 15.00, 'public/images/menu/cappuccino.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cappuccino');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'كابتشينو', `description_en` = 'Espresso with milk and a thick layer of foam. (120 kcal)', `price` = 15.00, `image` = 'public/images/menu/cappuccino.jpg', `is_available` = 1 WHERE `name_en` = 'Cappuccino';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'لاتيه', 'Latte', 'إسبريسو مع حليب مخملي ورغوة خفيفة، أنعم وأخف.', 'Espresso with velvety milk and light foam. Smoother and milder. (150 kcal)', 15.00, 'public/images/menu/latte.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Latte');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'لاتيه', `description_en` = 'Espresso with velvety milk and light foam. Smoother and milder. (150 kcal)', `price` = 15.00, `image` = 'public/images/menu/latte.jpg', `is_available` = 1 WHERE `name_en` = 'Latte';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'آيس لاتيه', 'Iced Latte', 'إسبريسو مع حليب بارد على الثلج.', 'Espresso with cold milk over ice. (110 kcal)', 15.00, 'public/images/menu/iced-latte.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Iced Latte');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'آيس لاتيه', `description_en` = 'Espresso with cold milk over ice. (110 kcal)', `price` = 15.00, `image` = 'public/images/menu/iced-latte.jpg', `is_available` = 1 WHERE `name_en` = 'Iced Latte';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'آيس سبانيش لاتيه', 'Iced Spanish Latte', 'إسبريسو مع حليب محلّى على الثلج.', 'Espresso and sweetened milk over ice. (250 kcal)', 17.00, 'public/images/menu/iced-spanish-latte.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Iced Spanish Latte');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'آيس سبانيش لاتيه', `description_en` = 'Espresso and sweetened milk over ice. (250 kcal)', `price` = 17.00, `image` = 'public/images/menu/iced-spanish-latte.jpg', `is_available` = 1 WHERE `name_en` = 'Iced Spanish Latte';

-- Keep Spanish Latte active for ASL S+L compatibility
INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_espresso, 'سبانيش لاتيه', 'Spanish Latte', 'إسبريسو مع حليب محلّى دافئ.', 'Espresso and sweetened warm milk.', 16.00, 'public/images/menu/latte.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Spanish Latte');
UPDATE `menu_items` SET `category_id` = @cat_espresso, `name_ar` = 'سبانيش لاتيه', `description_en` = 'Espresso and sweetened warm milk.', `price` = 16.00, `image` = 'public/images/menu/latte.jpg', `is_available` = 1 WHERE `name_en` = 'Spanish Latte';

-- 5. Other Drinks (Matcha, Hibiscus + ASL Coffee of the Day & Water)
INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_other, 'ماتشا', 'Matcha', 'ماتشا مع حليب وفانيلا على الثلج.', 'Matcha with milk & vanilla over ice. (160 kcal)', 17.00, 'public/images/menu/matcha.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Matcha');
UPDATE `menu_items` SET `category_id` = @cat_other, `name_ar` = 'ماتشا', `description_en` = 'Matcha with milk & vanilla over ice. (160 kcal)', `price` = 17.00, `image` = 'public/images/menu/matcha.jpg', `is_available` = 1 WHERE `name_en` = 'Matcha';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_other, 'كركديه', 'Hibiscus', 'كركديه بارد ومنعش، بدون كافيين.', 'Chilled, refreshing hibiscus. Caffeine-free. (90 kcal)', 14.00, 'public/images/menu/hibiscus.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Hibiscus');
UPDATE `menu_items` SET `category_id` = @cat_other, `name_ar` = 'كركديه', `description_en` = 'Chilled, refreshing hibiscus. Caffeine-free. (90 kcal)', `price` = 14.00, `image` = 'public/images/menu/hibiscus.jpg', `is_available` = 1 WHERE `name_en` = 'Hibiscus';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_other, 'قهوة اليوم', 'Coffee of the Day', 'قهوة اليوم، حار أو بارد.', 'Freshly brewed daily coffee, hot or cold.', 9.00, 'public/images/menu/americano.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Coffee of the Day');
UPDATE `menu_items` SET `category_id` = @cat_other, `name_ar` = 'قهوة اليوم', `description_en` = 'Freshly brewed daily coffee, hot or cold.', `price` = 9.00, `image` = 'public/images/menu/americano.jpg', `is_available` = 1 WHERE `name_en` = 'Coffee of the Day';

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT @cat_other, 'ماء', 'Water', 'مياه شرب نقية.', 'Chilled bottled water.', 1.00, 'public/images/menu/water.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Water');
UPDATE `menu_items` SET `category_id` = @cat_other, `name_ar` = 'ماء', `description_en` = 'Chilled bottled water.', `price` = 1.00, `image` = 'public/images/menu/water.jpg', `is_available` = 1 WHERE `name_en` = 'Water';

-- 6. Hot / Cold options
INSERT INTO `item_options` (`item_id`, `type`, `name_ar`, `name_en`, `price_change`)
SELECT m.id, 'temperature', 'ساخن', 'Hot', 0.00
FROM `menu_items` m
WHERE m.name_en IN ('V60 Ethiopia', 'V60 El Salvador', 'V60 Yemen', 'Americano', 'Coffee of the Day')
  AND NOT EXISTS (
      SELECT 1 FROM `item_options` o WHERE o.item_id = m.id AND o.type = 'temperature' AND o.name_en = 'Hot'
  );

INSERT INTO `item_options` (`item_id`, `type`, `name_ar`, `name_en`, `price_change`)
SELECT m.id, 'temperature', 'بارد', 'Cold', 0.00
FROM `menu_items` m
WHERE m.name_en IN ('V60 Ethiopia', 'V60 El Salvador', 'V60 Yemen', 'Americano', 'Coffee of the Day')
  AND NOT EXISTS (
      SELECT 1 FROM `item_options` o WHERE o.item_id = m.id AND o.type = 'temperature' AND o.name_en = 'Cold'
  );
