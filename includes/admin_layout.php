<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';
require_role('admin');
$user = current_user();
$csrf = create_csrf_token();
$section = basename($_SERVER['PHP_SELF']);
$currentLang = $GLOBALS['current_language'] ?? 'en';
$availableLanguages = get_available_languages();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLang, ENT_QUOTES) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('admin.title') ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="../assets/js/admin.js"></script>
    <script>
        function toggleSidebar() {
            const sb = document.getElementById('main-sidebar');
            const ov = document.getElementById('sidebar-overlay');
            if (sb && ov) {
                sb.classList.toggle('active');
                ov.classList.toggle('active');
            }
        }
        function closeSidebar() {
            const sb = document.getElementById('main-sidebar');
            const ov = document.getElementById('sidebar-overlay');
            if (sb && ov) {
                sb.classList.remove('active');
                ov.classList.remove('active');
            }
        }
    </script>
</head>
<body>
    <header class="mobile-topbar">
        <button type="button" class="mobile-menu-toggle" aria-label="Menu" onclick="toggleSidebar()">&#9776;</button>
        <div class="brand">
            <h2><?= t('admin.brand') ?></h2>
            <p><?= t('admin.welcome', ['name' => htmlspecialchars($user['name'], ENT_QUOTES)]) ?></p>
        </div>
        <div style="width: 44px;"></div>
    </header>
    <nav class="mobile-page-nav" aria-label="<?= t('admin.brand') ?> navigation">
        <a href="index.php" class="<?= $section === 'index.php' ? 'active' : '' ?>"><?= t('admin.dashboard') ?></a>
        <a href="parcels.php" class="<?= $section === 'parcels.php' ? 'active' : '' ?>"><?= t('admin.parcels') ?></a>
        <a href="riders.php" class="<?= $section === 'riders.php' ? 'active' : '' ?>"><?= t('admin.riders') ?></a>
        <a href="reports.php" class="<?= $section === 'reports.php' ? 'active' : '' ?>"><?= t('admin.reports') ?></a>
        <a href="logs.php" class="<?= $section === 'logs.php' ? 'active' : '' ?>"><?= t('admin.activity_logs') ?></a>
        <label class="mobile-language-select">
            <span class="sr-only"><?= t('common.language') ?></span>
            <select onchange="window.location.href = '?lang=' + this.value" aria-label="<?= t('common.language') ?>">
                <?php foreach ($availableLanguages as $code => $name): ?>
                    <option value="<?= htmlspecialchars($code, ENT_QUOTES) ?>" <?= $code === $currentLang ? 'selected' : '' ?>><?= htmlspecialchars($name, ENT_QUOTES) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <a href="../logout.php" class="mobile-logout-link"><?= t('common.logout') ?></a>
    </nav>
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>
    <aside class="sidebar" id="main-sidebar">
        <button type="button" class="sidebar-close-btn" onclick="closeSidebar()" aria-label="Close">&times;</button>
        <div class="brand">
            <h2><?= t('admin.brand') ?></h2>
            <p><?= t('admin.welcome', ['name' => htmlspecialchars($user['name'], ENT_QUOTES)]) ?></p>
        </div>
        <nav>
            <a href="index.php" class="<?= $section === 'index.php' ? 'active' : '' ?>"><?= t('admin.dashboard') ?></a>
            <a href="parcels.php" class="<?= $section === 'parcels.php' ? 'active' : '' ?>"><?= t('admin.parcels') ?></a>
            <a href="riders.php" class="<?= $section === 'riders.php' ? 'active' : '' ?>"><?= t('admin.riders') ?></a>
            <a href="reports.php" class="<?= $section === 'reports.php' ? 'active' : '' ?>"><?= t('admin.reports') ?></a>
            <a href="logs.php" class="<?= $section === 'logs.php' ? 'active' : '' ?>"><?= t('admin.activity_logs') ?></a>
            <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1);">
                <div style="padding: 10px 0;">
                    <label style="display: block; margin-bottom: 8px; font-size: 12px; color: rgba(255,255,255,0.7);"><?= t('common.language') ?>:</label>
                    <select id="language-switcher" onchange="window.location.href = '?lang=' + this.value" style="width: 100%; padding: 8px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.2); background: rgba(255,255,255,0.1); color: white;">
                        <?php foreach ($availableLanguages as $code => $name): ?>
                            <option value="<?= htmlspecialchars($code, ENT_QUOTES) ?>" style="color: black; background: white;" <?= $code === $currentLang ? 'selected' : '' ?>><?= htmlspecialchars($name, ENT_QUOTES) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <a href="../logout.php" style="margin-top: 10px; display: block;"><?= t('common.logout') ?></a>
        </nav>
    </aside>
    <main class="page-content">
