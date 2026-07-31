<?php
/**
 * Multilingual helper. Default language: English.
 * Switch via ?lang=en|zh (stored in session + cookie).
 */

define('LANG_DEFAULT', 'en');
define('LANG_SUPPORTED', ['en', 'zh']);

function initLanguage() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_GET['lang']) && in_array($_GET['lang'], LANG_SUPPORTED, true)) {
        $_SESSION['lang'] = $_GET['lang'];
        setcookie('lang', $_GET['lang'], time() + 86400 * 365, '/');
    } elseif (!isset($_SESSION['lang'])) {
        if (isset($_COOKIE['lang']) && in_array($_COOKIE['lang'], LANG_SUPPORTED, true)) {
            $_SESSION['lang'] = $_COOKIE['lang'];
        } else {
            $_SESSION['lang'] = LANG_DEFAULT;
        }
    }
}

function getLang() {
    return $_SESSION['lang'] ?? LANG_DEFAULT;
}

function getTranslations() {
    static $cache = [];
    $lang = getLang();
    if (!isset($cache[$lang])) {
        $file = __DIR__ . '/' . $lang . '.php';
        if (!file_exists($file)) {
            $file = __DIR__ . '/' . LANG_DEFAULT . '.php';
        }
        $cache[$lang] = require $file;
    }
    return $cache[$lang];
}

/**
 * Translate a key. Supports sprintf placeholders.
 * Usage: __('welcome', $name) or __('room_code_label', $code)
 */
function __($key, ...$args) {
    $t = getTranslations();
    $text = $t[$key] ?? $key;
    if (!empty($args)) {
        return vsprintf($text, $args);
    }
    return $text;
}

/**
 * Translate a flash/message key from query string.
 * Falls back to raw text if key is unknown (legacy Chinese URLs).
 */
function flash_msg($key) {
    if ($key === null || $key === '') {
        return '';
    }
    $t = getTranslations();
    if (isset($t[$key])) {
        return $t[$key];
    }
    // Legacy: Chinese text passed in URL
    return $key;
}

/**
 * HTML lang attribute value
 */
function html_lang() {
    return getLang() === 'zh' ? 'zh-CN' : 'en';
}

/**
 * Language switcher HTML (compact)
 */
function lang_switcher_html() {
    $current = getLang();
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $parts = parse_url($uri);
    $path = $parts['path'] ?? '';
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    unset($query['lang']);

    $links = [];
    foreach (LANG_SUPPORTED as $code) {
        $q = $query;
        $q['lang'] = $code;
        $url = $path . '?' . http_build_query($q);
        $label = $code === 'en' ? __('lang_en') : __('lang_zh');
        $active = $current === $code ? ' class="lang-active"' : '';
        $links[] = '<a href="' . htmlspecialchars($url) . '"' . $active . '>' . htmlspecialchars($label) . '</a>';
    }
    return '<span class="lang-switcher">' . implode(' | ', $links) . '</span>';
}
