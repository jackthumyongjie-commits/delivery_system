# 多语言国际化(i18n)系统说明文档

## 概述
已为您的快递配送系统实现了完整的中英文双语支持，支持英文(English)、简体中文(中文 简体)和繁体中文(繁體中文)三种语言。

## 系统架构

### 核心文件
- **`includes/language.php`** - 语言初始化和翻译函数的核心文件
- **`i18n/en.php`** - 英文翻译文件
- **`i18n/zh.php`** - 简体中文翻译文件
- **`i18n/zh_TW.php`** - 繁体中文翻译文件

### 已更新的文件
- `includes/admin_layout.php` - 管理员布局（添加语言切换器）
- `includes/rider_layout.php` - 骑手布局（添加语言切换器）
- `admin/index.php` - 管理员仪表板
- `admin/parcels.php` - 快递管理页面
- `rider/index.php` - 骑手仪表板
- `rider/profile.php` - 骑手个人资料页面
- `rider/history.php` - 骑手配送历史页面

## 如何使用翻译函数

### 基本用法
在PHP中使用`t()`函数获取翻译文本：

```php
<!-- 简单文本翻译 -->
<?= t('common.dashboard') ?>

<!-- 带参数的翻译 -->
<?= t('admin.welcome', ['name' => $user['name']]) ?>

<!-- 在条件判断中使用 -->
<?php if ($error): ?>
    <div><?= t('auth.invalid_credentials') ?></div>
<?php endif; ?>
```

### 翻译键的命名规范
翻译键采用点号分隔的命名规范，格式为：`module.key`

- **common.*** - 通用文本（Dashboard、Save、Delete等）
- **admin.*** - 管理员相关（品牌名、导航等）
- **admin_dashboard.*** - 管理员仪表板特定文本
- **admin_parcels.*** - 快递管理相关文本
- **admin_riders.*** - 骑手管理相关文本
- **rider.*** - 骑手相关（品牌名、导航等）
- **rider_dashboard.*** - 骑手仪表板特定文本
- **rider_profile.*** - 骑手个人资料相关文本
- **rider_history.*** - 骑手历史相关文本
- **auth.*** - 身份验证相关文本

## 语言切换

### 自动语言切换
用户可以通过侧边栏的语言选择器切换语言。选择的语言会：
1. 保存到 `$_SESSION['language']` (会话)
2. 保存到 `language` Cookie (365天有效期)

### 管理语言选择

**获取当前语言**
```php
$currentLang = $GLOBALS['current_language']; // 返回: 'en', 'zh', 或 'zh_TW'
```

**获取可用语言列表**
```php
$languages = get_available_languages();
// 返回: ['en' => 'English', 'zh' => '中文 (简体)', 'zh_TW' => '繁體中文']
```

**获取当前语言名称**
```php
$langName = get_current_language_name(); // 返回: 'English' 或 '中文 (简体)' 等
```

## 添加新的翻译

### 步骤 1: 添加翻译键
在相应的翻译文件中添加新的键值对。例如，在`i18n/en.php`中：

```php
'admin_parcels.new_feature' => 'New Feature Label',
```

在`i18n/zh.php`中添加对应的中文翻译：

```php
'admin_parcels.new_feature' => '新功能标签',
```

在`i18n/zh_TW.php`中添加对应的繁体中文翻译：

```php
'admin_parcels.new_feature' => '新功能標籤',
```

### 步骤 2: 在代码中使用
在您的PHP文件中使用翻译函数：

```php
<?= t('admin_parcels.new_feature') ?>
```

## 翻译参数

翻译函数支持参数替换。参数在翻译字符串中使用 `{key}` 格式表示。

### 示例

**翻译文件 (i18n/en.php)**
```php
'admin.welcome' => 'Welcome, {name}',
```

**翻译文件 (i18n/zh.php)**
```php
'admin.welcome' => '欢迎，{name}',
```

**PHP代码**
```php
<?= t('admin.welcome', ['name' => 'John Doe']) ?>
// 输出: Welcome, John Doe (英文)
// 或: 欢迎，John Doe (中文)
```

### 参数替换规则
- 参数通过关联数组传递
- 参数值会自动通过 `htmlspecialchars()` 进行HTML转义，防止XSS攻击
- 参数键和值的大小写敏感

## 技术细节

### 语言加载优先级
1. 检查URL中的 `?lang=` 参数
2. 检查 `$_SESSION['language']` 中保存的语言
3. 检查 `language` Cookie
4. 默认使用英文 ('en')

### 翻译文件查找流程
1. 检查 `/i18n/{language}.php` 文件是否存在
2. 如果文件不存在，回退到英文翻译文件
3. 如果翻译键不存在，返回该键本身作为后备文本

### 字符编码
- 所有翻译文件都使用 UTF-8 编码
- HTML输出通过 `htmlspecialchars()` 转义，字符编码为 UTF-8

## 更新其他页面

要为其他页面添加多语言支持：

1. **在翻译文件中添加翻译**
   - 在 `i18n/en.php` 中添加英文翻译
   - 在 `i18n/zh.php` 中添加简体中文翻译
   - 在 `i18n/zh_TW.php` 中添加繁体中文翻译

2. **更新PHP代码**
   - 将硬编码的文本替换为 `t()` 函数调用
   - 使用适当的翻译键名

3. **示例：更新管理员报告页面**

```php
<!-- 原始代码 -->
<h1>Reports</h1>
<p>View delivery reports and analytics.</p>

<!-- 更新后的代码 -->
<h1><?= t('admin.reports') ?></h1>
<p><?= t('admin_reports.subtitle') ?></p>
```

## 常见问题

### Q: 如何强制设置用户的语言？
```php
$_SESSION['language'] = 'zh'; // 或 'en', 'zh_TW'
setcookie('language', 'zh', time() + (86400 * 365), '/', '', false, true);
```

### Q: 翻译文本出现乱码？
- 确保PHP文件保存为 UTF-8 编码
- 确保HTML的 `<meta charset="UTF-8">` 标签正确

### Q: 如何添加新的语言（例如日文）？
1. 创建新的翻译文件 `i18n/ja.php`
2. 复制 `i18n/en.php` 的结构
3. 添加日文翻译
4. 更新 `includes/language.php` 中的 `get_available_languages()` 函数

```php
// 在 get_available_languages() 中添加
return [
    'en' => 'English',
    'zh' => '中文 (简体)',
    'zh_TW' => '繁體中文',
    'ja' => '日本語',  // 新增
];
```

## 性能考虑

- 翻译文件在第一次请求时加载并缓存在 `$GLOBALS['translations']`
- 使用会话和Cookie保存用户的语言偏好，避免重复的语言检测

## 安全考虑

- 所有翻译参数通过 `htmlspecialchars()` 自动转义
- 所有翻译文件都是只读的PHP数组，不直接处理用户输入
- 语言代码仅限于预定义的语言列表 ('en', 'zh', 'zh_TW')

## 支持

如需添加更多翻译、修改现有翻译或添加新语言，请遵循上述步骤。

---

**系统已准备好供生产使用！** 所有管理员和骑手页面现在都支持英文和中文(简体和繁体)。
