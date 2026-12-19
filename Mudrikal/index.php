<?php
declare(strict_types=1);

require __DIR__ . '/app/config/bootstrap.php';

$pdo = db();
$profile = get_profile();

// Featured projects first, then the rest in the order they were added.
$projects = $pdo->query('SELECT * FROM projects ORDER BY featured DESC, id ASC')->fetchAll();

// Group skills by category while keeping the order they appear in the database.
$skills = $pdo->query('SELECT category, name FROM skills ORDER BY id ASC')->fetchAll();
$skillGroups = [];
foreach ($skills as $skill) {
    $skillGroups[$skill['category']][] = $skill['name'];
}

// Dated experience first (newest first), then undated entries in the order added.
$experience = $pdo->query(
    'SELECT * FROM experience ORDER BY (start_date IS NULL) ASC, start_date DESC, id ASC'
)->fetchAll();

// Values saved after a failed contact form submission, shown once.
$contactOld = $_SESSION['contact_old'] ?? [];
unset($_SESSION['contact_old']);

// Profile links are only shown when they have been filled in.
$profileLinks = [];
$email = trim((string) ($profile['email'] ?? ''));
if ($email !== '') {
    $profileLinks[] = ['label' => $email, 'href' => 'mailto:' . $email, 'external' => false];
}
$githubUrl = trim((string) ($profile['github_url'] ?? ''));
if ($githubUrl !== '' && valid_http_url($githubUrl)) {
    $profileLinks[] = ['label' => 'GitHub', 'href' => $githubUrl, 'external' => true];
}
$linkedinUrl = trim((string) ($profile['linkedin_url'] ?? ''));
if ($linkedinUrl !== '' && valid_http_url($linkedinUrl)) {
    $profileLinks[] = ['label' => 'LinkedIn', 'href' => $linkedinUrl, 'external' => true];
}

$photoUrl = trim((string) ($profile['photo_url'] ?? ''));
$hasPhoto = valid_photo_source($photoUrl) && $photoUrl !== '';

$pageTitle = $profile['name'] . ' — Portfolio';
$metaDescription = 'Portfolio of ' . $profile['name'] . ' — ' . $profile['title'] . '. Projects, skills, experience, and contact information.';
$profileName = $profile['name'];
$activeNav = 'home';

require __DIR__ . '/partials/header.php';
?>
    <main id="main">
        <!-- Hero -->
        <section class="hero" id="home" aria-labelledby="hero-title">
            <div class="container">
                <div class="hero-grid">
                    <div class="hero-copy">
                        <p class="hero-eyebrow">Hello, I'm</p>
                        <h1 id="hero-title"><?= e($profile['name']) ?></h1>
                        <p class="hero-role"><?= e($profile['title']) ?></p>
                        <div class="hero-actions">
                            <a class="btn btn-primary" href="#projects">View projects</a>
                            <a class="btn btn-secondary" href="#contact">Get in touch</a>
                        </div>
                    </div>

                    <div class="hero-photo">
                        <?php if ($hasPhoto): ?>
                            <img src="<?= e($photoUrl) ?>" alt="Photo of <?= e($profile['name']) ?>"
                                 width="480" height="480" fetchpriority="high" decoding="async">
                        <?php else: ?>
                            <div class="hero-photo-fallback" role="img" aria-label="Photo of <?= e($profile['name']) ?>">
                                <span aria-hidden="true"><?= e(initials($profile['name'])) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- About -->
        <section class="section reveal" id="about" aria-labelledby="about-title">
            <div class="container">
                <div class="section-head">
                    <p class="section-label">About</p>
                    <h2 id="about-title">A little about me</h2>
                </div>

                <div class="about-grid">
                    <aside class="profile-card" aria-label="Profile summary">
                        <p class="profile-name"><?= e($profile['name']) ?></p>
                        <p class="profile-title"><?= e($profile['title']) ?></p>

                        <?php if ($profileLinks !== []): ?>
                            <ul class="profile-links" aria-label="Contact and social links">
                                <?php foreach ($profileLinks as $link): ?>
                                    <li>
                                        <a href="<?= e($link['href']) ?>"<?= $link['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                                            <?= e($link['label']) ?><?php if ($link['external']): ?><span aria-hidden="true"> &#8599;</span><span class="sr-only"> (opens in a new tab)</span><?php endif; ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </aside>

                    <div class="about-text">
                        <?php if (trim((string) $profile['bio']) !== ''): ?>
                            <p><?= nl2br(e($profile['bio'])) ?></p>
                        <?php else: ?>
                            <p>Bio coming soon.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- Projects -->
        <section class="section reveal" id="projects" aria-labelledby="projects-title">
            <div class="container">
                <div class="section-head">
                    <p class="section-label">Selected work</p>
                    <h2 id="projects-title">Projects</h2>
                    <p class="section-lead">Software I've built for real people and offices.</p>
                </div>

                <?php if ($projects === []): ?>
                    <p class="empty-state">Projects are coming soon.</p>
                <?php else: ?>
                    <div class="projects-grid">
                        <?php foreach ($projects as $project): ?>
                            <article class="project-card">
                                <?php $cover = trim((string) ($project['cover_image'] ?? '')); ?>
                                <?php if ($cover !== '' && valid_photo_source($cover)): ?>
                                    <div class="project-cover">
                                        <img src="<?= e($cover) ?>" alt="" loading="lazy" decoding="async">
                                    </div>
                                <?php endif; ?>
                                <div class="project-body">
                                    <h3 class="project-title">
                                        <a href="project.php?slug=<?= e(rawurlencode((string) $project['slug'])) ?>"><?= e($project['title']) ?></a>
                                    </h3>
                                    <p class="project-summary"><?= e($project['short_description']) ?></p>

                                    <?php $tags = tech_tags_list($project['tech_tags'] ?? ''); ?>
                                    <?php if ($tags !== []): ?>
                                        <ul class="tag-list" aria-label="Technologies used">
                                            <?php foreach ($tags as $tag): ?>
                                                <li class="tag"><?= e($tag) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>

                                    <a class="project-more" href="project.php?slug=<?= e(rawurlencode((string) $project['slug'])) ?>">
                                        View details<span aria-hidden="true"> &rarr;</span>
                                        <span class="sr-only"> for <?= e($project['title']) ?></span>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Skills -->
        <section class="section reveal" id="skills" aria-labelledby="skills-title">
            <div class="container">
                <div class="section-head">
                    <p class="section-label">Toolbox</p>
                    <h2 id="skills-title">Skills</h2>
                    <p class="section-lead">Technologies and tools I use to build mobile and web software.</p>
                </div>

                <?php if ($skillGroups === []): ?>
                    <p class="empty-state">Skills are coming soon.</p>
                <?php else: ?>
                    <div class="skills-grid">
                        <?php foreach ($skillGroups as $category => $names): ?>
                            <div class="skill-group">
                                <h3 class="skill-category"><?= e((string) $category) ?></h3>
                                <ul class="tag-list" aria-label="<?= e((string) $category) ?> skills">
                                    <?php foreach ($names as $name): ?>
                                        <li class="tag"><?= e($name) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Experience -->
        <section class="section reveal" id="experience" aria-labelledby="experience-title">
            <div class="container">
                <div class="section-head">
                    <p class="section-label">Journey</p>
                    <h2 id="experience-title">Experience</h2>
                    <p class="section-lead">Where I've learned and what I'm currently working on.</p>
                </div>

                <?php if ($experience === []): ?>
                    <p class="empty-state">Experience entries are coming soon.</p>
                <?php else: ?>
                    <ol class="timeline">
                        <?php foreach ($experience as $item): ?>
                            <?php
                            $start = format_month($item['start_date'] ?? null);
                            $end = format_month($item['end_date'] ?? null);
                            if ($start !== '' && $end !== '') {
                                $dates = $start . ' – ' . $end;
                            } elseif ($start !== '') {
                                $dates = $start . ' – Present';
                            } else {
                                $dates = $end;
                            }
                            ?>
                            <li class="timeline-item">
                                <div class="timeline-top">
                                    <h3><?= e($item['title']) ?></h3>
                                    <?php if ($dates !== ''): ?>
                                        <p class="timeline-date"><?= e($dates) ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if (trim((string) $item['organization']) !== ''): ?>
                                    <p class="timeline-org"><?= e($item['organization']) ?></p>
                                <?php endif; ?>
                                <?php if (trim((string) $item['description']) !== ''): ?>
                                    <p class="timeline-desc"><?= nl2br(e($item['description'])) ?></p>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
        </section>

        <!-- Contact -->
        <section class="section reveal" id="contact" aria-labelledby="contact-title">
            <div class="container">
                <div class="contact-grid">
                    <div class="contact-aside">
                        <div class="section-head">
                            <p class="section-label">Get in touch</p>
                            <h2 id="contact-title">Let's connect</h2>
                        </div>
                        <p>Have a question, a project idea, or an opportunity you'd like to share? Send a message using the form and I'll get back to you as soon as I can.</p>
                    </div>

                    <div class="contact-form-wrap">
                        <?= render_flash() ?>

                        <form class="contact-form" action="contact.php" method="post">
                            <?= csrf_field() ?>

                            <div class="form-field">
                                <label for="contact-name">Name</label>
                                <input type="text" id="contact-name" name="name" value="<?= e((string) ($contactOld['name'] ?? '')) ?>"
                                       maxlength="150" autocomplete="name" required>
                            </div>

                            <div class="form-field">
                                <label for="contact-email">Email</label>
                                <input type="email" id="contact-email" name="email" value="<?= e((string) ($contactOld['email'] ?? '')) ?>"
                                       maxlength="254" autocomplete="email" required>
                            </div>

                            <div class="form-field">
                                <label for="contact-message">Message</label>
                                <textarea id="contact-message" name="message" rows="6" maxlength="5000" required><?= e((string) ($contactOld['message'] ?? '')) ?></textarea>
                            </div>

                            <!-- Honeypot: hidden from people, bots often fill it in. -->
                            <div class="hp-field" aria-hidden="true">
                                <label for="contact-website">Leave this field empty</label>
                                <input type="text" id="contact-website" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <button type="submit" class="btn btn-primary">Send message</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>
<?php require __DIR__ . '/partials/footer.php'; ?>
