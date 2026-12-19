<?php
declare(strict_types=1);

require __DIR__ . '/../app/config/bootstrap.php';
require_admin();

$pdo = db();
$listUrl = 'messages.php';

/* -------------------------------------------------------------------------
 * Handle delete (POST)
 * ---------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Your session expired or the form token was invalid. Please try again.');
        redirect($listUrl);
    }

    if (post_string('action') === 'delete') {
        $id = positive_int($_POST['id'] ?? null);
        if ($id > 0) {
            $statement = $pdo->prepare('DELETE FROM messages WHERE id = ?');
            $statement->execute([$id]);
            if ($statement->rowCount() > 0) {
                flash('success', 'Message deleted.');
            } else {
                flash('error', 'Message not found.');
            }
        } else {
            flash('error', 'Invalid message.');
        }
    }

    redirect($listUrl);
}

/* -------------------------------------------------------------------------
 * Message list
 * ---------------------------------------------------------------------- */
$messages = $pdo->query('SELECT * FROM messages ORDER BY created_at DESC, id DESC')->fetchAll();

$pageTitle = 'Messages — Portfolio Admin';
$activeAdmin = 'messages';

require __DIR__ . '/../partials/admin-header.php';
?>
<div class="admin-page-head">
    <div>
        <h1>Messages</h1>
        <p class="admin-lead">Messages sent through the contact form, newest first.</p>
    </div>
</div>

<?= render_flash() ?>

<?php if ($messages === []): ?>
    <p class="empty-state">No messages yet.</p>
<?php else: ?>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">From</th>
                    <th scope="col">Message</th>
                    <th scope="col">Received</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($messages as $message): ?>
                    <?php
                    $timestamp = strtotime((string) $message['created_at']);
                    $received = $timestamp !== false ? date('M j, Y, g:i A', $timestamp) : (string) $message['created_at'];
                    ?>
                    <tr>
                        <td>
                            <div class="cell-title"><?= e($message['name']) ?></div>
                            <div class="cell-muted"><?= e($message['email']) ?></div>
                        </td>
                        <td>
                            <div class="message-text"><?= nl2br(e($message['message'])) ?></div>
                        </td>
                        <td class="cell-nowrap cell-muted">
                            <time datetime="<?= e((string) $message['created_at']) ?>"><?= e($received) ?></time>
                        </td>
                        <td>
                            <div class="table-actions">
                                <form action="messages.php" method="post" onsubmit="return confirm('Delete this message? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                                    <button type="submit" class="link-button" aria-label="Delete message from <?= e($message['name']) ?>">Delete</button>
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
