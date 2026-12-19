<?php
/**
 * Shared header for admin pages (everything except login.php).
 * Set $pageTitle and $activeAdmin before including this file.
 */
$pageTitle = $pageTitle ?? 'Admin — Portfolio';
$activeAdmin = $activeAdmin ?? '';
$adminUsername = $_SESSION['admin_username'] ?? 'Admin';
$adminBrand = brand_name((string) (get_profile()['name'] ?? ''));

$adminNav = [
    'dashboard' => ['label' => 'Dashboard', 'href' => 'index.php'],
    'profile' => ['label' => 'Profile', 'href' => 'profile.php'],
    'projects' => ['label' => 'Projects', 'href' => 'projects.php'],
    'skills' => ['label' => 'Skills', 'href' => 'skills.php'],
    'experience' => ['label' => 'Experience', 'href' => 'experience.php'],
    'messages' => ['label' => 'Messages', 'href' => 'messages.php'],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?></title>

    <script>
        // Follow the light/dark choice saved on the public site.
        (function () {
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

    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
    <a class="skip-link" href="#admin-main">Skip to content</a>

    <header class="admin-header">
        <div class="admin-container admin-header-inner">
            <a class="brand" href="index.php"><?= e($adminBrand) ?><span class="brand-dot" aria-hidden="true">.</span> <span class="admin-brand-tag">Admin</span></a>

            <nav class="admin-nav" aria-label="Admin navigation">
                <ul>
                    <?php foreach ($adminNav as $key => $item): ?>
                        <?php $isActive = $activeAdmin === $key; ?>
                        <li>
                            <a class="admin-nav-link<?= $isActive ? ' is-active' : '' ?>"
                               href="<?= e($item['href']) ?>"
                               <?= $isActive ? 'aria-current="page"' : '' ?>>
                                <?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <li><a class="admin-nav-link" href="../index.php">View site</a></li>
                </ul>
            </nav>

            <div class="admin-user">
                <span class="admin-user-name"><?= e($adminUsername) ?></span>
                <form action="logout.php" method="post" class="logout-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="admin-logout">Log out</button>
                </form>
            </div>
        </div>
    </header>

    <main id="admin-main" class="admin-main">
        <div class="admin-container">
