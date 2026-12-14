<?php
/**
 * CafeSign - Menu Controller (MENU-01, MENU-02, MENU-03, MENU-04)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Category;
use App\Models\MenuItem;

class MenuController extends Controller
{
    /**
     * Render bilingual mobile-first menu catalog
     */
    public function index(): void
    {
        $selectedCatId = Request::input('category') !== null ? (int)Request::input('category') : null;

        $categories = Category::getAllActive();
        $items      = MenuItem::getAll($selectedCatId);

        $this->render('menu/index', [
            'pageTitle'     => __('menu_title'),
            'categories'    => $categories,
            'items'         => $items,
            'selectedCatId' => $selectedCatId,
        ], 'customer');
    }

    /**
     * API endpoint returning menu JSON
     */
    public function api(): void
    {
        $selectedCatId = Request::input('category') !== null ? (int)Request::input('category') : null;
        $items = MenuItem::getAll($selectedCatId);
        $this->json($items);
    }
}
