<?php
/**
 * CafeSign - MenuItem Model (MENU-01, MENU-02, MENU-03, MENU-04)
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\I18n;
use PDO;

class MenuItem
{
    /**
     * Get all items, optionally filtered by category, with category info
     */
    public static function getAll(?int $categoryId = null): array
    {
        $db = Database::getConnection();

        $sql = 'SELECT m.id, m.category_id, m.name_ar, m.name_en, m.description_ar, m.description_en,
                       m.price, m.image, m.is_available,
                       c.name_ar AS category_name_ar, c.name_en AS category_name_en
                FROM menu_items m
                INNER JOIN categories c ON m.category_id = c.id
                WHERE c.is_active = 1';

        $params = [];
        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND m.category_id = :cat_id';
            $params['cat_id'] = $categoryId;
        }

        $sql .= ' ORDER BY c.sort_order ASC, m.id ASC';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        $locale = I18n::getLocale();
        foreach ($items as &$item) {
            $item['name'] = ($locale === 'ar') ? $item['name_ar'] : $item['name_en'];
            $item['description'] = ($locale === 'ar') ? $item['description_ar'] : $item['description_en'];
            $item['category_name'] = ($locale === 'ar') ? $item['category_name_ar'] : $item['category_name_en'];
            // Fetch options for item
            $item['options'] = self::getOptionsForItem((int)$item['id']);
        }

        return $items;
    }

    /**
     * Get single menu item with options
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM menu_items WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $item = $stmt->fetch();
        if (!$item) {
            return null;
        }

        $locale = I18n::getLocale();
        $item['name'] = ($locale === 'ar') ? $item['name_ar'] : $item['name_en'];
        $item['description'] = ($locale === 'ar') ? $item['description_ar'] : $item['description_en'];
        $item['options'] = self::getOptionsForItem($id);

        return $item;
    }

    /**
     * Retrieve options associated with a menu item grouped by type
     */
    public static function getOptionsForItem(int $itemId): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, type, name_ar, name_en, price_change FROM item_options WHERE item_id = :item_id ORDER BY id ASC');
        $stmt->execute(['item_id' => $itemId]);
        $rows = $stmt->fetchAll();

        $locale = I18n::getLocale();
        $grouped = [];

        foreach ($rows as $row) {
            $type = $row['type'];
            if (!isset($grouped[$type])) {
                $grouped[$type] = [];
            }
            $row['name'] = ($locale === 'ar') ? $row['name_ar'] : $row['name_en'];
            $grouped[$type][] = $row;
        }

        return $grouped;
    }
}
