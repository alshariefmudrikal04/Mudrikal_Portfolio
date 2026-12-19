<?php
declare(strict_types=1);

require __DIR__ . '/../app/config/bootstrap.php';
require_admin();

$pdo = db();
$listUrl = 'skills.php';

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
            $statement = $pdo->prepare('DELETE FROM skills WHERE id = ?');
            $statement->execute([$id]);
            if ($statement->rowCount() > 0) {
                flash('success', 'Skill deleted.');
            } else {
                flash('error', 'Skill not found.');
            }
        } else {
            flash('error', 'Invalid skill.');
        }
        redirect($listUrl);
    }

    if ($postAction === 'save') {
        $id = positive_int($_POST['id'] ?? null);
        $category = post_string('category');
        $name = post_string('name');

        if ($id > 0) {
            $exists = $pdo->prepare('SELECT id FROM skills WHERE id = ? LIMIT 1');
            $exists->execute([$id]);
            if ($exists->fetch() === false) {
                flash('error', 'Skill not found.');
                redirect($listUrl);
            }
        }

        $errors = [];

        if ($category === '') {
            $errors[] = 'Category is required.';
        } elseif (text_length($category) > 100) {
            $errors[] = 'Category must be 100 characters or fewer.';
        }

        if ($name === '') {
            $errors[] = 'Skill name is required.';
        } elseif (text_length($name) > 120) {
            $errors[] = 'Skill name must be 120 characters or fewer.';
        }

        if ($errors === []) {
            $duplicate = $pdo->prepare('SELECT id FROM skills WHERE category = ? AND name = ? AND id <> ? LIMIT 1');
            $duplicate->execute([$category, $name, $id]);
            if ($duplicate->fetch() !== false) {
                $errors[] = 'That skill already exists in this category.';
            }
        }

        if ($errors !== []) {
            $_SESSION['form_old'] = ['category' => $category, 'name' => $name];
            flash('error', implode(' ', $errors));
            redirect($id > 0 ? 'skills.php?action=edit&id=' . $id : 'skills.php?action=new');
        }

        if ($id > 0) {
            $statement = $pdo->prepare('UPDATE skills SET category = ?, name = ? WHERE id = ?');
            $statement->execute([$category, $name, $id]);
            flash('success', 'Skill updated.');
        } else {
            $statement = $pdo->prepare('INSERT INTO skills (category, name) VALUES (?, ?)');
            $statement->execute([$category, $name]);
            flash('success', 'Skill added.');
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
    $values = ['id' => $editId, 'category' => '', 'name' => ''];

    if ($view === 'edit') {
        if ($editId === 0) {
            flash('error', 'Skill not found.');
            redirect($listUrl);
        }
        $statement = $pdo->prepare('SELECT * FROM skills WHERE id = ? LIMIT 1');
        $statement->execute([$editId]);
        $skill = $statement->fetch();
        if (!is_array($skill)) {
            flash('error', 'Skill not found.');
            redirect($listUrl);
        }
        $values['category'] = (string) $skill['category'];
        $values['name'] = (string) $skill['name'];
    }

    if (is_array($old)) {
        $values = array_merge($values, $old);
    }

    $isEdit = $view === 'edit';
    $pageTitle = ($isEdit ? 'Edit skill' : 'Add skill') . ' — Portfolio Admin';
    $activeAdmin = 'skills';

    require __DIR__ . '/../partials/admin-header.php';
    ?>
    <div class="admin-page-head">
        <div>
            <p class="section-label">Skills</p>
            <h1><?= $isEdit ? 'Edit skill' : 'Add skill' ?></h1>
        </div>
        <a class="btn btn-secondary" href="skills.php">Back to skills</a>
    </div>

    <?= render_flash() ?>

    <div class="admin-card">
        <form class="admin-form" action="skills.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $values['id'] ?>">

            <div class="form-grid">
                <div class="form-field">
                    <label for="category">Category</label>
                    <input type="text" id="category" name="category" value="<?= e((string) $values['category']) ?>" maxlength="100"
                           placeholder="Languages" list="skill-categories" required>
                    <datalist id="skill-categories">
                        <?php foreach ($pdo->query('SELECT DISTINCT category FROM skills ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN) as $existingCategory): ?>
                            <option value="<?= e((string) $existingCategory) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                    <p class="admin-hint">Skills with the same category are grouped together on the home page.</p>
                </div>

                <div class="form-field">
                    <label for="name">Skill name</label>
                    <input type="text" id="name" name="name" value="<?= e((string) $values['name']) ?>" maxlength="120"
                           placeholder="Python" required>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Add skill' ?></button>
                <a class="btn btn-secondary" href="skills.php">Cancel</a>
            </div>
        </form>
    </div>
    <?php
    require __DIR__ . '/../partials/admin-footer.php';
    exit;
}

/* -------------------------------------------------------------------------
 * Skills list
 * ---------------------------------------------------------------------- */
$skills = $pdo->query('SELECT * FROM skills ORDER BY category ASC, id ASC')->fetchAll();

$pageTitle = 'Skills — Portfolio Admin';
$activeAdmin = 'skills';

require __DIR__ . '/../partials/admin-header.php';
?>
<div class="admin-page-head">
    <div>
        <h1>Skills</h1>
        <p class="admin-lead">Manage the skills shown in the toolbox section.</p>
    </div>
    <a class="btn btn-primary" href="skills.php?action=new">Add skill</a>
</div>

<?= render_flash() ?>

<?php if ($skills === []): ?>
    <p class="empty-state">No skills yet. Use "Add skill" to add the first one.</p>
<?php else: ?>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Category</th>
                    <th scope="col">Skill</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($skills as $skill): ?>
                    <tr>
                        <td><?= e($skill['category']) ?></td>
                        <td><span class="tag"><?= e($skill['name']) ?></span></td>
                        <td>
                            <div class="table-actions">
                                <a href="skills.php?action=edit&amp;id=<?= (int) $skill['id'] ?>" aria-label="Edit <?= e($skill['name']) ?>">Edit</a>
                                <form action="skills.php" method="post" onsubmit="return confirm('Delete this skill? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $skill['id'] ?>">
                                    <button type="submit" class="link-button" aria-label="Delete <?= e($skill['name']) ?>">Delete</button>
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
