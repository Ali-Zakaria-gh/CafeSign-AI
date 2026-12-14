<?php
/**
 * CafeSign - Home Controller
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\I18n;
use App\Core\Auth;
use App\Core\Request;

class HomeController extends Controller
{
    /**
     * Customer welcome screen
     */
    public function index(): void
    {
        $user = Auth::check() ? Auth::user() : Auth::guest();

        $this->render('home/index', [
            'pageTitle' => 'Specialty Coffee & Cinnabon',
            'user'      => $user,
        ], 'customer');
    }

    /**
     * Polished hook screen for Sign Language (ASL) Ordering (Section 5)
     */
    public function signHook(): void
    {
        $this->render('home/sign_hook', [
            'pageTitle' => __('sign_hook_title'),
        ], 'customer');
    }

    /**
     * Switch application language
     */
    public function switchLang(string $lang): void
    {
        I18n::setLocale($lang);

        // Redirect back to referring page or homepage
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if (!empty($referer) && !str_contains($referer, 'lang/')) {
            header('Location: ' . $referer);
            exit;
        }

        $this->redirect('/');
    }
}
