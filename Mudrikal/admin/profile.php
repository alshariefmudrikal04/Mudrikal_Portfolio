<?php
declare(strict_types=1);

require __DIR__ . '/../app/config/bootstrap.php';
require_admin();

$pdo = db();

/* -------------------------------------------------------------------------
 * Handle the submitted form
 * ---------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Your session expired or the form token was invalid. Please try again.');
        redirect('profile.php');
    }

    $name = post_string('name');
    $title = post_string('title');
    $bio = post_string('bio');
    $photoUrl = post_string('photo_url');
    $email = post_string('email');
    $githubUrl = post_string('github_url');
    $linkedinUrl = post_string('linkedin_url');

    $errors = [];

    /*
     * Optional photo upload. The file is checked to be a real JPG, PNG, WebP,
     * or GIF under 5 MB, then saved under a random name in
     * assets/images/uploads/. The stored filename never comes from the browser.
     */
    $uploadedPhotoPath = null;
    $photoUploadError = null;
    $uploadsDir = __DIR__ . '/../assets/images/uploads';

    if (isset($_FILES['photo_file']) && is_array($_FILES['photo_file'])) {
        $file = $_FILES['photo_file'];
        $uploadCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($uploadCode !== UPLOAD_ERR_NO_FILE) {
            if ($uploadCode !== UPLOAD_ERR_OK) {
                $uploadMessages = [
                    UPLOAD_ERR_INI_SIZE => 'The uploaded photo is larger than the server allows.',
                    UPLOAD_ERR_FORM_SIZE => 'The uploaded photo is too large.',
                    UPLOAD_ERR_PARTIAL => 'The photo upload was interrupted. Please try again.',
                ];
                $photoUploadError = $uploadMessages[$uploadCode] ?? 'The photo could not be uploaded. Please try again.';
            } elseif (!is_uploaded_file((string) $file['tmp_name'])) {
                $photoUploadError = 'The photo could not be uploaded. Please try again.';
            } elseif ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
                $photoUploadError = 'Photo must be 5 MB or smaller.';
            } else {
                $imageInfo = @getimagesize((string) $file['tmp_name']);
                $mime = $imageInfo !== false ? (string) ($imageInfo['mime'] ?? '') : '';
                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    'image/gif' => 'gif',
                ];

                if (!isset($allowedTypes[$mime]) || (int) $imageInfo[0] < 1 || (int) $imageInfo[1] < 1) {
                    $photoUploadError = 'Photo must be a JPG, PNG, WebP, or GIF image.';
                } else {
                    if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0755, true) && !is_dir($uploadsDir)) {
                        $photoUploadError = 'Could not save the uploaded photo. The uploads folder is missing.';
                    } else {
                        $newFilename = 'photo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $allowedTypes[$mime];
                        if (move_uploaded_file((string) $file['tmp_name'], $uploadsDir . '/' . $newFilename)) {
                            $uploadedPhotoPath = 'assets/images/uploads/' . $newFilename;
                            // The uploaded file replaces whatever is in the Photo field.
                            $photoUrl = $uploadedPhotoPath;
                        } else {
                            $photoUploadError = 'Could not save the uploaded photo. Check that assets/images/uploads is writable.';
                        }
                    }
                }
            }
        }
    }

    if ($photoUploadError !== null) {
        $errors[] = $photoUploadError;
    }

    if ($name === '') {
        $errors[] = 'Name is required.';
    } elseif (text_length($name) > 150) {
        $errors[] = 'Name must be 150 characters or fewer.';
    }

    if ($title === '') {
        $errors[] = 'Title is required.';
    } elseif (text_length($title) > 180) {
        $errors[] = 'Title must be 180 characters or fewer.';
    }

    if ($bio === '') {
        $errors[] = 'Bio is required.';
    } elseif (text_length($bio) > 5000) {
        $errors[] = 'Bio must be 5000 characters or fewer.';
    }

    if (text_length($photoUrl) > 1000) {
        $errors[] = 'Photo must be 1000 characters or fewer.';
    } elseif (!valid_photo_source($photoUrl)) {
        $errors[] = 'Photo must be an http(s) image URL or a local path like assets/images/profile.jpg.';
    }

    if ($email !== '' && (text_length($email) > 254 || !valid_email($email))) {
        $errors[] = 'Please enter a valid email address, or leave it blank.';
    }

    if (text_length($githubUrl) > 1000 || !valid_http_url($githubUrl)) {
        $errors[] = 'GitHub URL must start with http:// or https://, or be left blank.';
    }

    if (text_length($linkedinUrl) > 1000 || !valid_http_url($linkedinUrl)) {
        $errors[] = 'LinkedIn URL must start with http:// or https://, or be left blank.';
    }

    if ($errors !== []) {
        // Do not keep a newly uploaded file when another field failed validation.
        if ($uploadedPhotoPath !== null) {
            $newFile = __DIR__ . '/../' . $uploadedPhotoPath;
            if (is_file($newFile)) {
                @unlink($newFile);
            }
        }

        // Keep what was typed so the form can be shown again with the values.
        $_SESSION['form_old'] = [
            'name' => $name,
            'title' => $title,
            'bio' => $bio,
            'photo_url' => $photoUrl,
            'email' => $email,
            'github_url' => $githubUrl,
            'linkedin_url' => $linkedinUrl,
        ];
        flash('error', implode(' ', $errors));
        redirect('profile.php');
    }

    // Make sure the single profile row exists.
    $row = $pdo->query('SELECT id, photo_url FROM profile ORDER BY id ASC LIMIT 1')->fetch();
    $oldPhotoUrl = is_array($row) ? trim((string) ($row['photo_url'] ?? '')) : '';
    if (!is_array($row)) {
        $insert = $pdo->prepare('INSERT INTO profile (name, title, bio, email) VALUES (?, ?, ?, ?)');
        $insert->execute([$name, $title, $bio, $email]);
        $profileId = (int) $pdo->lastInsertId();
    } else {
        $profileId = (int) $row['id'];
    }

    $statement = $pdo->prepare(
        'UPDATE profile SET name = ?, title = ?, bio = ?, photo_url = ?, email = ?, github_url = ?, linkedin_url = ? WHERE id = ?'
    );
    $statement->execute([
        $name,
        $title,
        $bio,
        $photoUrl !== '' ? $photoUrl : null,
        $email,
        $githubUrl !== '' ? $githubUrl : null,
        $linkedinUrl !== '' ? $linkedinUrl : null,
        $profileId,
    ]);

    // Remove an older uploaded file once it has been replaced or cleared.
    if (
        $oldPhotoUrl !== ''
        && str_starts_with($oldPhotoUrl, 'assets/images/uploads/')
        && $oldPhotoUrl !== $photoUrl
    ) {
        $oldFile = __DIR__ . '/../' . $oldPhotoUrl;
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    flash('success', $uploadedPhotoPath !== null ? 'Profile updated and photo uploaded.' : 'Profile updated.');
    redirect('profile.php');
}

/* -------------------------------------------------------------------------
 * Show the form
 * ---------------------------------------------------------------------- */
$old = $_SESSION['form_old'] ?? null;
unset($_SESSION['form_old']);

$profile = get_profile();
$values = [
    'name' => (string) $profile['name'],
    'title' => (string) $profile['title'],
    'bio' => (string) $profile['bio'],
    'photo_url' => (string) ($profile['photo_url'] ?? ''),
    'email' => (string) $profile['email'],
    'github_url' => (string) ($profile['github_url'] ?? ''),
    'linkedin_url' => (string) ($profile['linkedin_url'] ?? ''),
];
if (is_array($old)) {
    $values = array_merge($values, $old);
}

$pageTitle = 'Profile — Portfolio Admin';
$activeAdmin = 'profile';

require __DIR__ . '/../partials/admin-header.php';
?>
<div class="admin-page-head">
    <div>
        <h1>Profile</h1>
        <p class="admin-lead">Edit the hero, about section, photo, and contact links.</p>
    </div>
    <a class="btn btn-secondary" href="../index.php">View site</a>
</div>

<?= render_flash() ?>

<div class="admin-card">
    <form class="admin-form" action="profile.php" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-field">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="<?= e((string) $values['name']) ?>" maxlength="150" required>
            </div>

            <div class="form-field">
                <label for="title">Title / role</label>
                <input type="text" id="title" name="title" value="<?= e((string) $values['title']) ?>" maxlength="180" required>
            </div>

            <div class="form-field form-field--full">
                <label for="bio">Bio</label>
                <textarea id="bio" name="bio" rows="7" maxlength="5000" required><?= e((string) $values['bio']) ?></textarea>
                <p class="admin-hint">Line breaks are kept. The bio appears in the About section.</p>
            </div>

            <div class="form-field form-field--full">
                <label for="photo_file">Upload photo</label>
                <input type="file" id="photo_file" name="photo_file" accept="image/jpeg,image/png,image/webp,image/gif">
                <p class="admin-hint">JPG, PNG, WebP, or GIF, up to 5 MB. Shown as the large portrait in the hero &mdash; square photos work best. Leave this blank to keep your current photo.</p>
            </div>

            <div class="form-field form-field--full">
                <label for="photo_url">Photo URL or path <span class="label-optional">(optional)</span></label>
                <input type="text" id="photo_url" name="photo_url" value="<?= e((string) $values['photo_url']) ?>" maxlength="1000"
                       placeholder="assets/images/uploads/photo-....jpg">
                <p class="admin-hint">Filled in automatically after an upload. You can also paste an https:// image URL instead. Clear this field and save to remove the photo and show your initials.</p>
            </div>

            <div class="form-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e((string) $values['email']) ?>" maxlength="254" placeholder="you@example.com">
                <p class="admin-hint">Optional. Shown as a contact link in About.</p>
            </div>

            <div class="form-field">
                <label for="github_url">GitHub URL</label>
                <input type="url" id="github_url" name="github_url" value="<?= e((string) $values['github_url']) ?>" maxlength="1000" placeholder="https://github.com/username">
            </div>

            <div class="form-field form-field--full">
                <label for="linkedin_url">LinkedIn URL</label>
                <input type="url" id="linkedin_url" name="linkedin_url" value="<?= e((string) $values['linkedin_url']) ?>" maxlength="1000" placeholder="https://www.linkedin.com/in/username">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save profile</button>
            <a class="btn btn-secondary" href="index.php">Cancel</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../partials/admin-footer.php'; ?>
