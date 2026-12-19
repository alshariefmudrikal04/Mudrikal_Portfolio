<?php
declare(strict_types=1);

require __DIR__ . '/../app/config/bootstrap.php';
require_admin();

$pdo = db();

// Row counts for the dashboard tiles.
$counts = [
    'projects' => (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn(),
    'skills' => (int) $pdo->query('SELECT COUNT(*) FROM skills')->fetchColumn(),
    'experience' => (int) $pdo->query('SELECT COUNT(*) FROM experience')->fetchColumn(),
    'messages' => (int) $pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn(),
];

$tiles = [
    [
        'label' => 'Profile',
        'value' => '1',
        'desc' => 'Name, title, bio, photo, and links',
        'href' => 'profile.php',
        'link' => 'Manage profile',
    ],
    [
        'label' => 'Projects',
        'value' => (string) $counts['projects'],
        'desc' => 'Project cards and detail pages',
        'href' => 'projects.php',
        'link' => 'Manage projects',
    ],
    [
        'label' => 'Skills',
        'value' => (string) $counts['skills'],
        'desc' => 'Skill groups shown on the home page',
        'href' => 'skills.php',
        'link' => 'Manage skills',
    ],
    [
        'label' => 'Experience',
        'value' => (string) $counts['experience'],
        'desc' => 'Internships, projects, and roles',
        'href' => 'experience.php',
        'link' => 'Manage experience',
    ],
    [
        'label' => 'Messages',
        'value' => (string) $counts['messages'],
        'desc' => 'Messages sent through the contact form',
        'href' => 'messages.php',
        'link' => 'View messages',
    ],
];

$pageTitle = 'Dashboard — Portfolio Admin';
$activeAdmin = 'dashboard';

require __DIR__ . '/../partials/admin-header.php';
?>
<div class="admin-page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="admin-lead">Signed in as <?= e($_SESSION['admin_username'] ?? 'admin') ?>. Choose what you would like to manage.</p>
    </div>
</div>

<?= render_flash() ?>

<div class="stat-grid">
    <?php foreach ($tiles as $tile): ?>
        <a class="stat-card" href="<?= e($tile['href']) ?>">
            <span class="stat-label"><?= e($tile['label']) ?></span>
            <span class="stat-value"><?= e($tile['value']) ?></span>
            <span class="stat-desc"><?= e($tile['desc']) ?></span>
            <span class="stat-link"><?= e($tile['link']) ?> <span aria-hidden="true">&rarr;</span></span>
        </a>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../partials/admin-footer.php'; ?>
