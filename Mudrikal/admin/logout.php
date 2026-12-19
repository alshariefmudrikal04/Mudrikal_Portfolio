<?php
declare(strict_types=1);

/*
 * Logs the admin out. The "Log out" button in the admin header posts here
 * with a CSRF token, so a random link cannot sign the admin out.
 */

require __DIR__ . '/../app/config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(is_admin_logged_in() ? 'index.php' : 'login.php');
}

if (!verify_csrf()) {
    flash('error', 'Your session expired. Please try logging out again.');
    redirect(is_admin_logged_in() ? 'index.php' : 'login.php');
}

// Clear all login data and give the browser a fresh session ID.
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'You have been logged out.');
redirect('login.php');
