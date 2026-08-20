# Internationalization (i18n) Guide

## Overview

The parcel delivery system supports three languages: English, Simplified Chinese, and Traditional Chinese.

## Architecture

### Core files

- **`includes/language.php`** — language bootstrap and `t()` translation helper
- **`i18n/en.php`** — English strings
- **`i18n/zh.php`** — Simplified Chinese strings
- **`i18n/zh_TW.php`** — Traditional Chinese strings

### Updated pages

- `includes/admin_layout.php` — admin layout (language switcher)
- `includes/rider_layout.php` — rider layout (language switcher)
- `admin/index.php` — admin dashboard
- `admin/parcels.php` — parcel management
- `rider/index.php` — rider dashboard
- `rider/profile.php` — rider profile
- `rider/history.php` — delivery history

## Using translations

### Basic usage

Call `t()` in PHP:

```php
<!-- Simple string -->
<?= t('common.dashboard') ?>

<!-- With parameters -->
<?= t('admin.welcome', ['name' => $user['name']]) ?>

<!-- In conditionals -->
<?php if ($error): ?>
    <div><?= t('auth.invalid_credentials') ?></div>
<?php endif; ?>
```

### Key naming

Keys use dot notation: `module.key`

- **common.*** — shared UI (Dashboard, Save, Delete, etc.)
- **admin.*** — admin branding and navigation
- **admin_dashboard.*** — dashboard-specific copy
- **admin_parcels.*** — parcel management
- **admin_riders.*** — rider management
- **rider.*** — rider branding and navigation
- **rider_dashboard.*** — rider dashboard
- **rider_profile.*** — rider profile
- **rider_history.*** — delivery history
- **auth.*** — authentication messages

## Language switching

Users switch language from the sidebar selector. The choice is stored in:

1. `$_SESSION['language']`
2. `language` cookie (365 days)

### Helpers

**Current language code**

```php
$currentLang = $GLOBALS['current_language']; // 'en', 'zh', or 'zh_TW'
```

**Available languages**

```php
$languages = get_available_languages();
// ['en' => 'English', 'zh' => '中文 (简体)', 'zh_TW' => '繁體中文']
```

**Current language label**

```php
$langName = get_current_language_name(); // e.g. 'English'
```

## Adding new strings

### Step 1: Add keys to locale files

In `i18n/en.php`:

```php
'admin_parcels.new_feature' => 'New Feature Label',
```

In `i18n/zh.php`:

```php
'admin_parcels.new_feature' => '新功能标签',
```

In `i18n/zh_TW.php`:

```php
'admin_parcels.new_feature' => '新功能標籤',
```

### Step 2: Use in templates

```php
<?= t('admin_parcels.new_feature') ?>
```

## Translation parameters

Placeholders use `{key}` in the string.

**Locale file**

```php
'admin.welcome' => 'Welcome, {name}',
```

**Template**

```php
<?= t('admin.welcome', ['name' => 'John Doe']) ?>
```

Rules:

- Pass parameters as an associative array
- Values are escaped with `htmlspecialchars()` to reduce XSS risk
- Keys are case-sensitive

## Technical details

### Language resolution order

1. `?lang=` query parameter
2. `$_SESSION['language']`
3. `language` cookie
4. Default: `en`

### Lookup behavior

1. Load `/i18n/{language}.php` if it exists
2. Fall back to English
3. If a key is missing, return the key itself

### Encoding

- Locale files are UTF-8
- Output is escaped with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`

## Migrating a page to i18n

1. Add strings to `i18n/en.php`, `i18n/zh.php`, and `i18n/zh_TW.php`
2. Replace hard-coded text with `t()` calls

Example:

```php
<!-- Before -->
<h1>Reports</h1>
<p>View delivery reports and analytics.</p>

<!-- After -->
<h1><?= t('admin.reports') ?></h1>
<p><?= t('admin_reports.subtitle') ?></p>
```

## FAQ

### Force a language for testing

```php
$_SESSION['language'] = 'zh'; // or 'en', 'zh_TW'
setcookie('language', 'zh', time() + (86400 * 365), '/', '', false, true);
```

### Garbled text?

- Save PHP files as UTF-8
- Ensure `<meta charset="UTF-8">` is present

### Add another language (e.g. Japanese)

1. Create `i18n/ja.php` based on `i18n/en.php`
2. Register it in `get_available_languages()` inside `includes/language.php`

```php
return [
    'en' => 'English',
    'zh' => '中文 (简体)',
    'zh_TW' => '繁體中文',
    'ja' => '日本語',
];
```

## Performance

- Locale files load once per request into `$GLOBALS['translations']`
- Session and cookie store the user preference

## Security

- Parameters are escaped automatically
- Locale files are static PHP arrays
- Only whitelisted language codes are accepted (`en`, `zh`, `zh_TW`)

## Support

Follow the steps above to extend translations or add new languages.

---

Admin and rider pages are ready for production use in English, Simplified Chinese, and Traditional Chinese.
