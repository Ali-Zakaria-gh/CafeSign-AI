<?php
/**
 * CafeSign - Cart Controller (ORD-01, ORD-02)
 *
 * Manages customer shopping cart state in session with options aggregation.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Request;
use App\Core\I18n;
use App\Models\MenuItem;

class CartController extends Controller
{
    private const SESSION_CART_KEY = '_cafe_cart';

    /**
     * Get cart details as JSON (for AJAX updates and drawer)
     */
    public function get(): void
    {
        $cart = self::getCartData();
        $this->json($cart);
    }

    /**
     * Add item with selected options and quantity to cart
     */
    public function add(): void
    {
        $itemId    = (int)Request::input('item_id');
        $quantity  = max(1, (int)Request::input('quantity', 1));
        $optionIds = Request::input('option_ids', []);
        $notes     = trim((string)Request::input('notes', ''));

        if (!is_array($optionIds)) {
            $optionIds = !empty($optionIds) ? [(int)$optionIds] : [];
        } else {
            $optionIds = array_map('intval', $optionIds);
        }

        // Also collect any radio option inputs like option_size, option_milk, option_sugar, etc.
        foreach ($_POST as $postKey => $postVal) {
            if (str_starts_with((string)$postKey, 'option_') && $postKey !== 'option_ids') {
                if (!empty($postVal)) {
                    $optionIds[] = (int)$postVal;
                }
            }
        }
        $optionIds = array_values(array_unique(array_filter($optionIds)));


        $item = MenuItem::findById($itemId);
        if (!$item || (int)$item['is_available'] !== 1) {
            $this->json(null, 400, __('item_sold_out'));
            return;
        }

        // Calculate option prices and descriptions
        sort($optionIds);
        $optionsList = [];
        $optionsPriceAdd = 0.00;

        if (!empty($optionIds)) {
            $db = \App\Core\Database::getConnection();
            $inClause = implode(',', array_fill(0, count($optionIds), '?'));
            $stmt = $db->prepare("SELECT id, name_ar, name_en, price_change FROM item_options WHERE id IN ($inClause)");
            $stmt->execute($optionIds);
            $options = $stmt->fetchAll();

            $locale = I18n::getLocale();
            foreach ($options as $opt) {
                $optName = ($locale === 'ar') ? $opt['name_ar'] : $opt['name_en'];
                $priceChange = (float)$opt['price_change'];
                $optionsPriceAdd += $priceChange;
                $optionsList[] = [
                    'id'           => (int)$opt['id'],
                    'name'         => $optName,
                    'price_change' => $priceChange,
                ];
            }
        }

        $unitPrice = (float)$item['price'] + $optionsPriceAdd;
        $uniqueKey = md5($itemId . '_' . implode('_', $optionIds) . '_' . $notes);

        $cart = Session::get(self::SESSION_CART_KEY, []);

        if (isset($cart[$uniqueKey])) {
            $cart[$uniqueKey]['quantity'] += $quantity;
            $cart[$uniqueKey]['line_total'] = $cart[$uniqueKey]['quantity'] * $cart[$uniqueKey]['unit_price'];
        } else {
            $cart[$uniqueKey] = [
                'unique_key'  => $uniqueKey,
                'item_id'     => $itemId,
                'name'        => $item['name'],
                'image'       => $item['image'],
                'base_price'  => (float)$item['price'],
                'option_ids'  => $optionIds,
                'options'     => $optionsList,
                'unit_price'  => $unitPrice,
                'quantity'    => $quantity,
                'line_total'  => $unitPrice * $quantity,
                'notes'       => $notes,
            ];
        }

        Session::set(self::SESSION_CART_KEY, $cart);

        if (Request::isAjax()) {
            $this->json(self::getCartData());
            return;
        }

        Session::setFlash('success', __('cart_item_added'));
        $this->redirect('/menu');
    }

    /**
     * Update quantity of an existing item in cart
     */
    public function update(): void
    {
        $uniqueKey = (string)Request::input('unique_key');
        $quantity  = (int)Request::input('quantity', 1);

        $cart = Session::get(self::SESSION_CART_KEY, []);

        if (isset($cart[$uniqueKey])) {
            if ($quantity <= 0) {
                unset($cart[$uniqueKey]);
            } else {
                $cart[$uniqueKey]['quantity']   = $quantity;
                $cart[$uniqueKey]['line_total'] = $quantity * $cart[$uniqueKey]['unit_price'];
            }
            Session::set(self::SESSION_CART_KEY, $cart);
        }

        if (Request::isAjax()) {
            $this->json(self::getCartData());
            return;
        }

        $this->redirect('/checkout');
    }

    /**
     * Remove item completely from cart
     */
    public function remove(): void
    {
        $uniqueKey = (string)Request::input('unique_key');
        $cart = Session::get(self::SESSION_CART_KEY, []);

        if (isset($cart[$uniqueKey])) {
            unset($cart[$uniqueKey]);
            Session::set(self::SESSION_CART_KEY, $cart);
            Session::setFlash('success', __('cart_item_removed'));
        }

        if (Request::isAjax()) {
            $this->json(self::getCartData());
            return;
        }

        $this->redirect('/checkout');
    }

    /**
     * Helper to compute cart totals and item counts
     */
    public static function getCartData(): array
    {
        Session::start();
        $cart = Session::get(self::SESSION_CART_KEY, []);
        $total = 0.00;
        $totalItemsCount = 0;

        foreach ($cart as $it) {
            $total += (float)$it['line_total'];
            $totalItemsCount += (int)$it['quantity'];
        }

        return [
            'items'       => array_values($cart),
            'total'       => round($total, 2),
            'total_formatted' => I18n::formatPrice($total),
            'count'       => $totalItemsCount,
            'is_empty'    => empty($cart),
        ];
    }

    /**
     * Clear all items in cart
     */
    public static function clearCart(): void
    {
        Session::start();
        Session::remove(self::SESSION_CART_KEY);
    }
}
