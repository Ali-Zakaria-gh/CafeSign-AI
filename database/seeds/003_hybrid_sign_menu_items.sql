-- ==============================================================================
-- CafeSign Hybrid Sign Language Menu Items Seed: 003_hybrid_sign_menu_items.sql
-- Idempotently inserts the specialty coffee, matcha, hibiscus, water,
-- cinnabon, coconut cake, and cookies items mapped to the 2-letter ASL codes.
-- Safe to run on an existing database (does not delete existing data).
-- ==============================================================================

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 1, 'V60 إثيوبيا', 'V60 Ethiopia', 'قهوة مقطرة إثيوبية بنكهات زهرية وفاكهية', 'Hand-poured Ethiopian V60 filter coffee with floral notes', 22.00, 'public/images/v60.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'V60 Ethiopia');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 1, 'V60 السلفادور', 'V60 El Salvador', 'قهوة مقطرة من السلفادور بقوام متوازن', 'Balanced El Salvador V60 pour-over coffee', 22.00, 'public/images/v60.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'V60 El Salvador');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 1, 'V60 اليمن', 'V60 Yemen', 'قهوة مقطرة يمنية فاخرة بنكهات غنية', 'Specialty Yemeni V60 pour-over with rich spice notes', 26.00, 'public/images/v60.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'V60 Yemen');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 1, 'إسبريسو السلفادور', 'Espresso El Salvador', 'شوت إسبريسو مختص من السلفادور', 'Single-origin El Salvador espresso shot', 14.00, 'public/images/espresso.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Espresso El Salvador');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 1, 'إسبريسو حميد أنانادوش', 'Espresso Hamid Ananadosh', 'إسبريسو مختص بإيحاءات الفواكه والشوكولاتة', 'Specialty Hamid Ananadosh espresso', 15.00, 'public/images/espresso.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Espresso Hamid Ananadosh');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 1, 'ألفريدو', 'Alfredo', 'مشروب قهوة كريمي مميز', 'Signature creamy Alfredo espresso drink', 20.00, 'public/images/espresso.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Alfredo');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 1, 'كورتادو', 'Cortado', 'إسبريسو مزدوج مع كمية متساوية من الحليب المبخر', 'Equal parts double espresso and warm steamed milk', 17.00, 'public/images/espresso.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cortado');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 1, 'فلات وايت', 'Flat White', 'إسبريسو ناعم مع رغوة حليب دقيقة', 'Velvety microfoam poured over double espresso', 18.00, 'public/images/espresso.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Flat White');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 1, 'قهوة اليوم', 'Coffee of the Day', 'قهوة اليوم المحضرة طازجاً', 'Freshly brewed daily batch filter coffee', 14.00, 'public/images/americano.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Coffee of the Day');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 3, 'ماتشا', 'Matcha', 'شاي ماتشا ياباني فاخر بالحليب', 'Ceremonial grade Japanese Matcha latte', 23.00, 'public/images/matcha.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Matcha');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 4, 'سينابون كلاسيك', 'Cinnabon Classic', 'سينابون دافئ بالقرفة وكريمة الجبن', 'Warm classic cinnamon roll with cream cheese frosting', 18.00, 'public/images/cinnabon.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cinnabon Classic');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 4, 'سينابون إنسيمادا', 'Cinnabon Ensaimada', 'سينابون إنسيمادا بالزبدة والسكر الناعم', 'Soft buttered Cinnabon Ensaimada pastry', 19.00, 'public/images/cinnabon.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cinnabon Ensaimada');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 4, 'سينابون بيكان', 'Cinnabon Pecan', 'سينابون بالكراميل وجوز البيكان المحمص', 'Caramel pecan-topped Cinnabon roll', 22.00, 'public/images/cinnabon.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cinnabon Pecan');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 4, 'سينابون زعتر', 'Cinnabon Zaatar', 'لفائف مخبوزة بالزعتر والجبن', 'Savory baked Zaatar roll', 16.00, 'public/images/cinnabon.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cinnabon Zaatar');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 5, 'سينابون شوكولاتة', 'Cinnabon Chocolate', 'سينابون مغطى بصوص الشوكولاتة الغنية', 'Warm Cinnabon drizzled with rich chocolate', 21.00, 'public/images/cinnabon.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Cinnabon Chocolate');

INSERT INTO `menu_items` (`category_id`, `name_ar`, `name_en`, `description_ar`, `description_en`, `price`, `image`, `is_available`)
SELECT 5, 'كيك جوز الهند', 'Coconut Cake', 'كيك طري بنكهة جوز الهند الفاخرة', 'Moist coconut cream layer cake', 24.00, 'public/images/cake.jpg', 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_items` WHERE `name_en` = 'Coconut Cake');
