<?php
/**
 * Public page header.
 * Set these variables before including this file:
 *   $pageTitle, $metaDescription, $activeNav ('home' or 'projects'), $profileName
 */
$profileName = $profileName ?? 'Alsharief Mudrikal';
$pageTitle = $pageTitle ?? $profileName . ' — Portfolio';
$metaDescription = $metaDescription ?? 'Portfolio of ' . $profileName . '.';
$activeNav = $activeNav ?? '';

$isHome = $activeNav === 'home';
$navPrefix = $isHome ? '' : 'index.php';
$navItems = [
    ['key' => 'home', 'label' => 'Home', 'href' => $isHome ? '#home' : 'index.php'],
    ['key' => 'about', 'label' => 'About', 'href' => $navPrefix . '#about'],
    ['key' => 'projects', 'label' => 'Projects', 'href' => $navPrefix . '#projects'],
    ['key' => 'skills', 'label' => 'Skills', 'href' => $navPrefix . '#skills'],
    ['key' => 'experience', 'label' => 'Experience', 'href' => $navPrefix . '#experience'],
    ['key' => 'contact', 'label' => 'Contact', 'href' => $navPrefix . '#contact'],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">

    <script>
        // Remember the theme and note that JavaScript is available (for the mobile menu and fade-in).
        (function () {
            document.documentElement.classList.add('js');
            try {
                var savedTheme = localStorage.getItem('portfolio-theme');
                if (savedTheme === 'light' || savedTheme === 'dark') {
                    document.documentElement.setAttribute('data-theme', savedTheme);
                }
            } catch (error) {
                // localStorage may be blocked; the default dark theme still works.
            }
        })();
    </script>

    <link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="site-header">
        <div class="container">
            <nav class="nav" aria-label="Main navigation">
                <a class="brand" href="index.php"><?= e(brand_name($profileName)) ?><span class="brand-dot" aria-hidden="true">.</span></a>

                <ul class="nav-links" id="nav-menu">
                    <?php foreach ($navItems as $item): ?>
                        <?php $isActive = $activeNav === $item['key']; ?>
                        <li>
                            <a class="nav-link<?= $isActive ? ' is-active' : '' ?>"
                               href="<?= e($item['href']) ?>"
                               <?= $isActive ? 'aria-current="page"' : '' ?>>
                                <?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="nav-actions">
                    <button type="button" class="icon-btn" id="theme-toggle" aria-label="Switch to light theme" aria-pressed="false">
                        <svg class="theme-icon theme-icon--sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="4"></circle>
                            <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"></path>
                        </svg>
                        <svg class="theme-icon theme-icon--moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                    </button>

                    <button type="button" class="icon-btn nav-toggle" id="nav-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="nav-menu">
                        <span class="nav-toggle-box" aria-hidden="true">
                            <span></span><span></span><span></span>
                        </span>
                    </button>
                </div>
            </nav>
        </div>
    </header>
