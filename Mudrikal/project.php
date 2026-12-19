<?php
declare(strict_types=1);

require __DIR__ . '/app/config/bootstrap.php';

$pdo = db();
$profile = get_profile();
$profileName = $profile['name'];

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? trim($_GET['slug']) : '';
$project = null;

if ($slug !== '') {
    $statement = $pdo->prepare('SELECT * FROM projects WHERE slug = ? LIMIT 1');
    $statement->execute([$slug]);
    $row = $statement->fetch();
    if (is_array($row)) {
        $project = $row;
    }
}

$activeNav = 'projects';

if ($project === null) {
    http_response_code(404);
    $pageTitle = 'Project not found — ' . $profileName;
    $metaDescription = 'The requested project could not be found.';
    require __DIR__ . '/partials/header.php';
    ?>
    <main id="main">
        <section class="section">
            <div class="container narrow">
                <p class="section-label">404</p>
                <h1>Project not found</h1>
                <p class="section-lead">That project may have been moved or removed. Take a look at the other projects instead.</p>
                <p class="not-found-actions">
                    <a class="btn btn-primary" href="index.php#projects">Back to projects</a>
                </p>
            </div>
        </section>
    </main>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

$pageTitle = $project['title'] . ' — ' . $profileName;
$metaDescription = (string) $project['short_description'];

// Split the long description into paragraphs at blank lines.
$paragraphs = preg_split('/\R{2,}/', trim((string) $project['long_description'])) ?: [];
$paragraphs = array_values(array_filter($paragraphs, static fn (string $p): bool => trim($p) !== ''));

$tags = tech_tags_list($project['tech_tags'] ?? '');
$githubUrl = trim((string) ($project['github_url'] ?? ''));
$demoUrl = trim((string) ($project['demo_url'] ?? ''));
$hasGithub = $githubUrl !== '' && valid_http_url($githubUrl);
$hasDemo = $demoUrl !== '' && valid_http_url($demoUrl);
$coverImage = trim((string) ($project['cover_image'] ?? ''));
$hasCover = $coverImage !== '' && valid_photo_source($coverImage);

require __DIR__ . '/partials/header.php';
?>
    <main id="main">
        <article class="project-detail">
            <div class="container">
                <a class="back-link" href="index.php#projects"><span aria-hidden="true">&larr;</span> Back to projects</a>

                <header class="project-detail-head">
                    <p class="section-label">Project</p>
                    <h1><?= e($project['title']) ?></h1>
                    <p class="project-detail-lead"><?= e($project['short_description']) ?></p>

                    <?php if ($tags !== []): ?>
                        <ul class="tag-list" aria-label="Technologies used">
                            <?php foreach ($tags as $tag): ?>
                                <li class="tag"><?= e($tag) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </header>

                <?php if ($hasCover): ?>
                    <figure class="project-detail-cover">
                        <img src="<?= e($coverImage) ?>" alt="Screenshot of <?= e($project['title']) ?>" decoding="async">
                    </figure>
                <?php endif; ?>

                <div class="project-detail-body">
                    <?php foreach ($paragraphs as $paragraph): ?>
                        <p><?= nl2br(e($paragraph)) ?></p>
                    <?php endforeach; ?>
                </div>

                <?php if ($hasGithub || $hasDemo): ?>
                    <div class="project-detail-actions">
                        <?php if ($hasGithub): ?>
                            <a class="btn btn-primary" href="<?= e($githubUrl) ?>" target="_blank" rel="noopener noreferrer">
                                View on GitHub<span aria-hidden="true"> &#8599;</span><span class="sr-only"> (opens in a new tab)</span>
                            </a>
                        <?php endif; ?>
                        <?php if ($hasDemo): ?>
                            <a class="btn btn-secondary" href="<?= e($demoUrl) ?>" target="_blank" rel="noopener noreferrer">
                                Live demo<span aria-hidden="true"> &#8599;</span><span class="sr-only"> (opens in a new tab)</span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </main>
<?php require __DIR__ . '/partials/footer.php'; ?>
