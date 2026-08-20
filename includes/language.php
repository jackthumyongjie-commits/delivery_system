<?php
declare(strict_types=1);

// Initialize language from session, cookie, or default
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get current language
function get_language(): string
{
    // 1. Check POST/GET request (language switch)
    if (!empty($_GET['lang']) && in_array($_GET['lang'], ['en', 'zh', 'zh_TW'], true)) {
        $_SESSION['language'] = $_GET['lang'];
        setcookie('language', $_GET['lang'], time() + (86400 * 365), '/', '', false, true);
        return $_GET['lang'];
    }
    
    // 2. Check session
    if (!empty($_SESSION['language'])) {
        return $_SESSION['language'];
    }
    
    // 3. Check cookie
    if (!empty($_COOKIE['language'])) {
        $_SESSION['language'] = $_COOKIE['language'];
        return $_COOKIE['language'];
    }
    
    // 4. Default to English
    $_SESSION['language'] = 'en';
    return 'en';
}

// Load translation file
function load_translations(string $language): array
{
    $translationFile = __DIR__ . "/../i18n/{$language}.php";
    if (file_exists($translationFile)) {
        return require $translationFile;
    }
    // Fallback to English
    return require __DIR__ . '/../i18n/en.php';
}

// Get current language and load translations
$GLOBALS['current_language'] = get_language();
$GLOBALS['translations'] = load_translations($GLOBALS['current_language']);

// Translation function
function t(string $key, array $replacements = []): string
{
    $translations = $GLOBALS['translations'] ?? [];
    $text = $translations[$key] ?? $key;
    
    // Replace placeholders like {name}, {value}, etc.
    foreach ($replacements as $placeholder => $value) {
        $text = str_replace('{' . $placeholder . '}', htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'), $text);
    }
    
    return $text;
}

// Get language list
function get_available_languages(): array
{
    return [
        'en' => 'English',
        'zh' => '中文 (简体)',
        'zh_TW' => '繁體中文'
    ];
}

// Get current language name
function get_current_language_name(): string
{
    $languages = get_available_languages();
    return $languages[$GLOBALS['current_language']] ?? 'English';
}

