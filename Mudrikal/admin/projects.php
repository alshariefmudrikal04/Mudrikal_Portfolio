<?php
declare(strict_types=1);

require __DIR__ . '/../app/config/bootstrap.php';
require_admin();

$pdo = db();
$listUrl = 'projects.php';

/* -------------------------------------------------------------------------
 * Handle delete and save actions (POST)
 * ---------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Your session expired or the form token was invalid. Please try again.');
        redirect($listUrl);
    }

    $postAction = post_string('action');

    if ($postAction === 'delete') {
        $id = positive_int($_POST['id'] ?? null);
        if ($id > 0) {
            $statement = $pdo->prepare('DELETE FROM projects WHERE id = ?');
            $statement->execute([$id]);
            if ($statement->rowCount() > 0) {
                flash('success', 'Project deleted.');
            } else {
                flash('error', 'Project not found.');
            }
        } else {
            flash('error', 'Invalid project.');
        }
        redirect($listUrl);
    }

    if ($postAction === 'save') {
        $id = positive_int($_POST['id'] ?? null);
        $title = post_string('title');
        $slugInput = strtolower(post_string('slug'));
        $shortDescription = post_string('short_description');
        $longDescription = post_string('long_description');
        $techTagsInput = post_string('tech_tags');
        $techTags = clean_tech_tags($techTagsInput);
        $githubUrl = post_string('github_url');
        $demoUrl = post_string('demo_url');
        $coverImage = post_string('cover_image');
        $featured = post_string('featured') === '1' ? 1 : 0;

        // Editing an existing project? Make sure it is really there.
        if ($id > 0) {
            $exists = $pdo->prepare('SELECT id FROM projects WHERE id = ? LIMIT 1');
            $exists->execute([$id]);
            if ($exists->fetch() === false) {
                flash('error', 'Project not found.');
                redirect($listUrl);
            }
        }

        $errors = [];

        if ($title === '') {
            $errors[] = 'Title is required.';
        } elseif (text_length($title) > 180) {
            $errors[] = 'Title must be 180 characters or fewer.';
        }

        // Use the entered slug or build one from the title.
        $slug = $slugInput !== '' ? $slugInput : slugify($title);
        if (text_length($slug) > 200) {
            $errors[] = 'Slug must be 200 characters or fewer.';
        } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            $errors[] = 'Slug may only contain lowercase letters, numbers, and single hyphens.';
        } else {
            $duplicate = $pdo->prepare('SELECT id FROM projects WHERE slug = ? AND id <> ? LIMIT 1');
            $duplicate->execute([$slug, $id]);
            if ($duplicate->fetch() !== false) {
                $errors[] = 'That slug is already used by another project.';
            }
        }

        if ($shortDescription === '') {
            $errors[] = 'Short description is required.';
        } elseif (text_length($shortDescription) > 500) {
            $errors[] = 'Short description must be 500 characters or fewer.';
        }

        if ($longDescription === '') {
            $errors[] = 'Long description is required.';
        } elseif (text_length($longDescription) > 20000) {
            $errors[] = 'Long description must be 20,000 characters or fewer.';
        }

        if (text_length($techTags) > 500) {
            $errors[] = 'Tech tags must be 500 characters or fewer.';
        }

        if (text_length($githubUrl) > 1000 || !valid_http_url($githubUrl)) {
            $errors[] = 'GitHub URL must start with http:// or https://, or be left blank.';
        }

        if (text_length($demoUrl) > 1000 || !valid_http_url($demoUrl)) {
            $errors[] = 'Demo URL must start with http:// or https://, or be left blank.';
        }

        if (text_length($coverImage) > 1000 || !valid_photo_source($coverImage)) {
            $errors[] = 'Cover image must be a full https:// image URL, a path like assets/images/your-image.webp, or left blank.';
        }

        if ($errors !== []) {
            $_SESSION['form_old'] = [
                'title' => $title,
                'slug' => $slugInput,
                'short_description' => $shortDescription,
                'long_description' => $longDescription,
                'tech_tags' => $techTagsInput,
                'github_url' => $githubUrl,
                'demo_url' => $demoUrl,
                'cover_image' => $coverImage,
                'featured' => (string) $featured,
            ];
            flash('error', implode(' ', $errors));
            redirect($id > 0 ? 'projects.php?action=edit&id=' . $id : 'projects.php?action=new');
        }

        $githubValue = $githubUrl !== '' ? $githubUrl : null;
        $demoValue = $demoUrl !== '' ? $demoUrl : null;
        $coverValue = $coverImage !== '' ? $coverImage : null;

        if ($id > 0) {
            $statement = $pdo->prepare(
                'UPDATE projects
                 SET title = ?, slug = ?, short_description = ?, long_description = ?, cover_image = ?, tech_tags = ?, github_url = ?, demo_url = ?, featured = ?
                 WHERE id = ?'
            );
            $statement->execute([$title, $slug, $shortDescription, $longDescription, $coverValue, $techTags, $githubValue, $demoValue, $featured, $id]);
            flash('success', 'Project updated.');
        } else {
            $statement = $pdo->prepare(
                'INSERT INTO projects (title, slug, short_description, long_description, cover_image, tech_tags, github_url, demo_url, featured)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([$title, $slug, $shortDescription, $longDescription, $coverValue, $techTags, $githubValue, $demoValue, $featured]);
            flash('success', 'Project created.');
        }

        redirect($listUrl);
    }

    redirect($listUrl);
}

/* -------------------------------------------------------------------------
 * Add / edit form
 * ---------------------------------------------------------------------- */
$view = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : 'list';
$editId = isset($_GET['id']) ? positive_int($_GET['id']) : 0;

$old = $_SESSION['form_old'] ?? null;
unset($_SESSION['form_old']);

if ($view === 'new' || $view === 'edit') {
    $values = [
        'id' => $editId,
        'title' => '',
        'slug' => '',
        'short_description' => '',
        'long_description' => '',
        'tech_tags' => '',
        'github_url' => '',
        'demo_url' => '',
        'cover_image' => '',
        'featured' => '0',
    ];

    if ($view === 'edit') {
        if ($editId === 0) {
            flash('error', 'Project not found.');
            redirect($listUrl);
        }
        $statement = $pdo->prepare('SELECT * FROM projects WHERE id = ? LIMIT 1');
        $statement->execute([$editId]);
        $project = $statement->fetch();
        if (!is_array($project)) {
            flash('error', 'Project not found.');
            redirect($listUrl);
        }
        $values = array_merge($values, array_map(static fn ($value): string => (string) ($value ?? ''), $project));
        $values['id'] = $editId;
    }

    if (is_array($old)) {
        $values = array_merge($values, $old);
    }

    $isEdit = $view === 'edit';
    $pageTitle = ($isEdit ? 'Edit project' : 'Add project') . ' — Portfolio Admin';
    $activeAdmin = 'projects';

    require __DIR__ . '/../partials/admin-header.php';
    ?>
    <div class="admin-page-head">
        <div>
            <p class="section-label">Projects</p>
            <h1><?= $isEdit ? 'Edit project' : 'Add project' ?></h1>
        </div>
        <a class="btn btn-secondary" href="projects.php">Back to projects</a>
    </div>

    <?= render_flash() ?>

    <div class="admin-card">
        <form class="admin-form" action="projects.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $values['id'] ?>">

            <div class="form-grid">
                <div class="form-field">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" value="<?= e((string) $values['title']) ?>" maxlength="180" required>
                </div>

                <div class="form-field">
                    <label for="slug">Slug</label>
                    <input type="text" id="slug" name="slug" value="<?= e((string) $values['slug']) ?>" maxlength="200"
                           placeholder="generated-from-title" pattern="[a-z0-9]+(?:-[a-z0-9]+)*">
                    <p class="admin-hint">Used in the URL: project.php?slug=your-slug. Leave blank to generate it from the title.</p>
                </div>

                <div class="form-field form-field--full">
                    <label for="short_description">Short description</label>
                    <textarea id="short_description" name="short_description" rows="2" maxlength="500" required><?= e((string) $values['short_description']) ?></textarea>
                    <p class="admin-hint">Shown on the project card. Up to 500 characters.</p>
                </div>

                <div class="form-field form-field--full">
                    <label for="long_description">Long description</label>
                    <textarea id="long_description" name="long_description" rows="9" maxlength="20000" required><?= e((string) $values['long_description']) ?></textarea>
                    <p class="admin-hint">Shown on the project page. Separate paragraphs with a blank line.</p>
                </div>

                <div class="form-field form-field--full">
                    <label for="tech_tags">Tech tags</label>
                    <input type="text" id="tech_tags" name="tech_tags" value="<?= e((string) $values['tech_tags']) ?>" maxlength="500"
                           placeholder="React, MySQL, Figma">
                    <p class="admin-hint">Separate tags with commas.</p>
                </div>

                <div class="form-field">
                    <label for="github_url">GitHub URL</label>
                    <input type="url" id="github_url" name="github_url" value="<?= e((string) $values['github_url']) ?>" maxlength="1000"
                           placeholder="https://github.com/username/repo">
                </div>

                <div class="form-field">
                    <label for="demo_url">Demo URL</label>
                    <input type="url" id="demo_url" name="demo_url" value="<?= e((string) $values['demo_url']) ?>" maxlength="1000"
                           placeholder="https://example.com/demo">
                </div>

                <div class="form-field form-field--full">
                    <label for="cover_image">Cover image</label>
                    <input type="text" id="cover_image" name="cover_image" value="<?= e((string) $values['cover_image']) ?>" maxlength="1000"
                           placeholder="assets/images/your-screenshot.webp">
                    <p class="admin-hint">Optional screenshot shown on the card and project page. Copy the file into assets/images/ and enter its path, or paste a full https:// image URL.</p>
                </div>

                <div class="form-field form-field--full">
                    <input type="hidden" name="featured" value="0">
                    <label class="checkbox-field" for="featured">
                        <input type="checkbox" id="featured" name="featured" value="1" <?= (string) $values['featured'] === '1' ? 'checked' : '' ?>>
                        Featured project (shown first on the home page)
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create project' ?></button>
                <a class="btn btn-secondary" href="projects.php">Cancel</a>
            </div>
        </form>
    </div>
    <?php
    require __DIR__ . '/../partials/admin-footer.php';
    exit;
}

/* -------------------------------------------------------------------------
 * Project list
 * ---------------------------------------------------------------------- */
$projects = $pdo->query('SELECT * FROM projects ORDER BY featured DESC, id ASC')->fetchAll();

$pageTitle = 'Projects — Portfolio Admin';
$activeAdmin = 'projects';

require __DIR__ . '/../partials/admin-header.php';
?>
<div class="admin-page-head">
    <div>
        <h1>Projects</h1>
        <p class="admin-lead">Add, edit, or delete the projects shown on the portfolio.</p>
    </div>
    <a class="btn btn-primary" href="projects.php?action=new">Add project</a>
</div>

<?= render_flash() ?>

<?php if ($projects === []): ?>
    <p class="empty-state">No projects yet. Use "Add project" to create the first one.</p>
<?php else: ?>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Project</th>
                    <th scope="col">Featured</th>
                    <th scope="col">Tech tags</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($projects as $project): ?>
                    <tr>
                        <td>
                            <div class="cell-title"><?= e($project['title']) ?></div>
                            <div class="cell-muted"><?= e($project['slug']) ?></div>
                        </td>
                        <td class="cell-nowrap"><?= (int) $project['featured'] === 1 ? 'Yes' : 'No' ?></td>
                        <td>
                            <?php $tags = tech_tags_list($project['tech_tags'] ?? ''); ?>
                            <?php if ($tags !== []): ?>
                                <ul class="tag-list">
                                    <?php foreach ($tags as $tag): ?>
                                        <li class="tag"><?= e($tag) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="cell-muted">None</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="projects.php?action=edit&amp;id=<?= (int) $project['id'] ?>" aria-label="Edit <?= e($project['title']) ?>">Edit</a>
                                <form action="projects.php" method="post" onsubmit="return confirm('Delete this project? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $project['id'] ?>">
                                    <button type="submit" class="link-button" aria-label="Delete <?= e($project['title']) ?>">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../partials/admin-footer.php'; ?>
