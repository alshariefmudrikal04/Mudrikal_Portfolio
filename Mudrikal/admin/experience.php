<?php
declare(strict_types=1);

require __DIR__ . '/../app/config/bootstrap.php';
require_admin();

$pdo = db();
$listUrl = 'experience.php';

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
            $statement = $pdo->prepare('DELETE FROM experience WHERE id = ?');
            $statement->execute([$id]);
            if ($statement->rowCount() > 0) {
                flash('success', 'Experience entry deleted.');
            } else {
                flash('error', 'Experience entry not found.');
            }
        } else {
            flash('error', 'Invalid experience entry.');
        }
        redirect($listUrl);
    }

    if ($postAction === 'save') {
        $id = positive_int($_POST['id'] ?? null);
        $title = post_string('title');
        $organization = post_string('organization');
        $startDate = post_string('start_date');
        $endDate = post_string('end_date');
        $description = post_string('description');

        if ($id > 0) {
            $exists = $pdo->prepare('SELECT id FROM experience WHERE id = ? LIMIT 1');
            $exists->execute([$id]);
            if ($exists->fetch() === false) {
                flash('error', 'Experience entry not found.');
                redirect($listUrl);
            }
        }

        $errors = [];

        if ($title === '') {
            $errors[] = 'Title is required.';
        } elseif (text_length($title) > 180) {
            $errors[] = 'Title must be 180 characters or fewer.';
        }

        if (text_length($organization) > 180) {
            $errors[] = 'Organization must be 180 characters or fewer.';
        }

        if (!valid_date($startDate)) {
            $errors[] = 'Start date must be a valid date.';
        }

        if (!valid_date($endDate)) {
            $errors[] = 'End date must be a valid date.';
        }

        if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
            $errors[] = 'Start date cannot be after the end date.';
        }

        if ($description === '') {
            $errors[] = 'Description is required.';
        } elseif (text_length($description) > 5000) {
            $errors[] = 'Description must be 5000 characters or fewer.';
        }

        if ($errors !== []) {
            $_SESSION['form_old'] = [
                'title' => $title,
                'organization' => $organization,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'description' => $description,
            ];
            flash('error', implode(' ', $errors));
            redirect($id > 0 ? 'experience.php?action=edit&id=' . $id : 'experience.php?action=new');
        }

        $startValue = $startDate !== '' ? $startDate : null;
        $endValue = $endDate !== '' ? $endDate : null;

        if ($id > 0) {
            $statement = $pdo->prepare(
                'UPDATE experience SET title = ?, organization = ?, start_date = ?, end_date = ?, description = ? WHERE id = ?'
            );
            $statement->execute([$title, $organization, $startValue, $endValue, $description, $id]);
            flash('success', 'Experience entry updated.');
        } else {
            $statement = $pdo->prepare(
                'INSERT INTO experience (title, organization, start_date, end_date, description) VALUES (?, ?, ?, ?, ?)'
            );
            $statement->execute([$title, $organization, $startValue, $endValue, $description]);
            flash('success', 'Experience entry added.');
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
        'organization' => '',
        'start_date' => '',
        'end_date' => '',
        'description' => '',
    ];

    if ($view === 'edit') {
        if ($editId === 0) {
            flash('error', 'Experience entry not found.');
            redirect($listUrl);
        }
        $statement = $pdo->prepare('SELECT * FROM experience WHERE id = ? LIMIT 1');
        $statement->execute([$editId]);
        $entry = $statement->fetch();
        if (!is_array($entry)) {
            flash('error', 'Experience entry not found.');
            redirect($listUrl);
        }
        $values = array_merge($values, array_map(static fn ($value): string => (string) ($value ?? ''), $entry));
        $values['id'] = $editId;
    }

    if (is_array($old)) {
        $values = array_merge($values, $old);
    }

    $isEdit = $view === 'edit';
    $pageTitle = ($isEdit ? 'Edit experience' : 'Add experience') . ' — Portfolio Admin';
    $activeAdmin = 'experience';

    require __DIR__ . '/../partials/admin-header.php';
    ?>
    <div class="admin-page-head">
        <div>
            <p class="section-label">Experience</p>
            <h1><?= $isEdit ? 'Edit experience' : 'Add experience' ?></h1>
        </div>
        <a class="btn btn-secondary" href="experience.php">Back to experience</a>
    </div>

    <?= render_flash() ?>

    <div class="admin-card">
        <form class="admin-form" action="experience.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $values['id'] ?>">

            <div class="form-grid">
                <div class="form-field">
                    <label for="title">Title / role</label>
                    <input type="text" id="title" name="title" value="<?= e((string) $values['title']) ?>" maxlength="180"
                           placeholder="Software Engineering Project" required>
                </div>

                <div class="form-field">
                    <label for="organization">Organization</label>
                    <input type="text" id="organization" name="organization" value="<?= e((string) $values['organization']) ?>" maxlength="180"
                           placeholder="ACT">
                    <p class="admin-hint">Optional. Leave blank if it does not apply.</p>
                </div>

                <div class="form-field">
                    <label for="start_date">Start date</label>
                    <input type="date" id="start_date" name="start_date" value="<?= e((string) $values['start_date']) ?>">
                    <p class="admin-hint">Optional.</p>
                </div>

                <div class="form-field">
                    <label for="end_date">End date</label>
                    <input type="date" id="end_date" name="end_date" value="<?= e((string) $values['end_date']) ?>">
                    <p class="admin-hint">Leave blank to show "Present" when a start date is set.</p>
                </div>

                <div class="form-field form-field--full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="5" maxlength="5000" required><?= e((string) $values['description']) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Add experience' ?></button>
                <a class="btn btn-secondary" href="experience.php">Cancel</a>
            </div>
        </form>
    </div>
    <?php
    require __DIR__ . '/../partials/admin-footer.php';
    exit;
}

/* -------------------------------------------------------------------------
 * Experience list
 * ---------------------------------------------------------------------- */
$experience = $pdo->query(
    'SELECT * FROM experience ORDER BY (start_date IS NULL) ASC, start_date DESC, id ASC'
)->fetchAll();

$pageTitle = 'Experience — Portfolio Admin';
$activeAdmin = 'experience';

require __DIR__ . '/../partials/admin-header.php';
?>
<div class="admin-page-head">
    <div>
        <h1>Experience</h1>
        <p class="admin-lead">Manage internships, projects, and other experience entries.</p>
    </div>
    <a class="btn btn-primary" href="experience.php?action=new">Add experience</a>
</div>

<?= render_flash() ?>

<?php if ($experience === []): ?>
    <p class="empty-state">No experience entries yet. Use "Add experience" to add the first one.</p>
<?php else: ?>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Title</th>
                    <th scope="col">Organization</th>
                    <th scope="col">Dates</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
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
                    <tr>
                        <td class="cell-title"><?= e($item['title']) ?></td>
                        <td><?= trim((string) $item['organization']) !== '' ? e($item['organization']) : '<span class="cell-muted">—</span>' ?></td>
                        <td class="cell-nowrap"><?= $dates !== '' ? e($dates) : '<span class="cell-muted">—</span>' ?></td>
                        <td>
                            <div class="table-actions">
                                <a href="experience.php?action=edit&amp;id=<?= (int) $item['id'] ?>" aria-label="Edit <?= e($item['title']) ?>">Edit</a>
                                <form action="experience.php" method="post" onsubmit="return confirm('Delete this experience entry? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                    <button type="submit" class="link-button" aria-label="Delete <?= e($item['title']) ?>">Delete</button>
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
