<?php
/**
 * CafeSign - Internationalization & Localization Manager (I18n)
 * Supports Arabic (RTL) and English (LTR) with dynamic fallback and dictionary caching.
 */

declare(strict_types=1);

namespace App\Core;

class I18n
{
    private const SESSION_LANG_KEY = '_app_locale';
    private static ?string $currentLocale = null;
    private static array $dictionary = [];

    /**
     * Initialize locale from session, query string, or config default
     */
    public static function init(): void
    {
        Session::start();
        $config = require __DIR__ . '/../../config/config.php';
        $supported = $config['i18n']['supported_langs'] ?? ['ar', 'en'];
        $default = $config['i18n']['default_lang'] ?? 'ar';

        // Check if user is requesting a language change via ?lang=
        if (isset($_GET['lang']) && in_array($_GET['lang'], $supported, true)) {
            self::setLocale($_GET['lang']);
            return;
        }

        // Check session
        $sessionLang = Session::get(self::SESSION_LANG_KEY);
        if ($sessionLang && in_array($sessionLang, $supported, true)) {
            self::$currentLocale = $sessionLang;
        } else {
            self::setLocale($default);
        }

        self::loadDictionary();
    }

    /**
     * Explicitly set the active locale
     */
    public static function setLocale(string $lang): void
    {
        $config = require __DIR__ . '/../../config/config.php';
        $supported = $config['i18n']['supported_langs'] ?? ['ar', 'en'];

        if (!in_array($lang, $supported, true)) {
            $lang = $config['i18n']['default_lang'] ?? 'ar';
        }

        self::$currentLocale = $lang;
        Session::set(self::SESSION_LANG_KEY, $lang);
        self::loadDictionary();
    }

    /**
     * Get the current active locale ('ar' or 'en')
     */
    public static function getLocale(): string
    {
        if (self::$currentLocale === null) {
            self::init();
        }
        return self::$currentLocale;
    }

    /**
     * Check if the current locale is Right-to-Left (RTL)
     */
    public static function isRtl(): bool
    {
        $config = require __DIR__ . '/../../config/config.php';
        $rtlLangs = $config['i18n']['rtl_langs'] ?? ['ar'];
        return in_array(self::getLocale(), $rtlLangs, true);
    }

    /**
     * Return 'rtl' or 'ltr' attribute value for HTML dir tag
     */
    public static function dir(): string
    {
        return self::isRtl() ? 'rtl' : 'ltr';
    }

    /**
     * Translate a given key with optional placeholders
     */
    public static function translate(string $key, array $params = []): string
    {
        if (self::$currentLocale === null) {
            self::init();
        }

        $text = self::$dictionary[$key] ?? $key;

        if (!empty($params)) {
            foreach ($params as $paramKey => $val) {
                $text = str_replace(':' . $paramKey, (string)$val, $text);
            }
        }

        return $text;
    }

    /**
     * Format a monetary amount with the configured currency
     */
    public static function formatPrice(float|string $amount): string
    {
        $config = require __DIR__ . '/../../config/config.php';
        $num = number_format((float)$amount, 2);

        if (self::isRtl()) {
            $sym = $config['cafe']['currency_ar'] ?? 'ر.س';
            return $num . ' ' . $sym;
        }

        $sym = $config['cafe']['currency'] ?? 'SAR';
        return $num . ' ' . $sym;
    }

    /**
     * Load language dictionary file into memory
     */
    private static function loadDictionary(): void
    {
        $locale = self::$currentLocale ?? 'ar';
        $file = __DIR__ . '/../../lang/' . $locale . '.php';

        if (file_exists($file)) {
            self::$dictionary = require $file;
        } else {
            self::$dictionary = [];
        }
    }
}
