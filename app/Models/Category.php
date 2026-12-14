<?php
/**
 * CafeSign - Category Model (MENU-01)
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\I18n;
use PDO;

class Category
{
    /**
     * Get all active categories ordered by sort_order
     */
    public static function getAllActive(): array
    {
        $db = Database::getConnection();
        $stmt = $db->query('SELECT id, name_ar, name_en, sort_order FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
        $categories = $stmt->fetchAll();

        $locale = I18n::getLocale();
        foreach ($categories as &$cat) {
            $cat['name'] = ($locale === 'ar') ? $cat['name_ar'] : $cat['name_en'];
        }

        return $categories;
    }

    /**
     * Get all categories (including inactive) for Admin management
     */
    public static function getAll(): array
    {
        $db = Database::getConnection();
        $stmt = $db->query('SELECT id, name_ar, name_en, sort_order, is_active FROM categories ORDER BY sort_order ASC, id ASC');
        return $stmt->fetchAll();
    }

    /**
     * Create or update a category
     */
    public static function save(int $id, string $nameAr, string $nameEn, int $sortOrder, int $isActive): void
    {
        $db = Database::getConnection();
        if ($id > 0) {
            $stmt = $db->prepare('UPDATE categories SET name_ar = :nar, name_en = :nen, sort_order = :sort, is_active = :act WHERE id = :id');
            $stmt->execute(['id' => $id, 'nar' => $nameAr, 'nen' => $nameEn, 'sort' => $sortOrder, 'act' => $isActive]);
        } else {
            $stmt = $db->prepare('INSERT INTO categories (name_ar, name_en, sort_order, is_active) VALUES (:nar, :nen, :sort, :act)');
            $stmt->execute(['nar' => $nameAr, 'nen' => $nameEn, 'sort' => $sortOrder, 'act' => $isActive]);
        }
    }

    /**
     * Delete a category if it has no menu items
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();
        $check = $db->prepare('SELECT COUNT(*) FROM menu_items WHERE category_id = :id');
        $check->execute(['id' => $id]);
        if ((int)$check->fetchColumn() > 0) {
            return false;
        }
        $stmt = $db->prepare('DELETE FROM categories WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
