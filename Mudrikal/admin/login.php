<?php
declare(strict_types=1);

/*
 * Admin login.
 * Checks the username and password against the admins table using
 * password_verify(), then stores the admin id in the session.
 */

require __DIR__ . '/../app/config/bootstrap.php';

// Already signed in? Go straight to the dashboard.
if (is_admin_logged_in()) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('error', 'Your session expired or the form token was invalid. Please try again.');
        redirect('login.php');
    }

    $username = post_string('username');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if ($username === '' || $password === '') {
        flash('error', 'Please enter your username and password.');
        redirect('login.php');
    }

    $statement = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
    $statement->execute([$username]);
    $admin = $statement->fetch();

    if (is_array($admin) && password_verify($password, (string) $admin['password_hash'])) {
        // New session ID on login to prevent session fixation.
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_username'] = (string) $admin['username'];
        // Start with a fresh CSRF token after signing in.
        unset($_SESSION['csrf_token']);

        flash('success', 'Welcome back, ' . $admin['username'] . '.');
        redirect('index.php');
    }

    // Same message for a wrong username or a wrong password.
    flash('error', 'Invalid username or password.');
    redirect('login.php');
}

$pageTitle = 'Admin login — Portfolio';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?></title>

    <script>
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

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body admin-login-body">
    <main class="login-wrap" id="main">
        <div class="login-card">
            <p class="section-label">Portfolio admin</p>
            <h1>Sign in</h1>
            <p class="login-lead">Use the admin account created with <code>setup-admin.php</code>.</p>

            <?= render_flash() ?>

            <form class="admin-form" action="login.php" method="post">
                <?= csrf_field() ?>

                <div class="form-field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" maxlength="80" autocomplete="username" required autofocus>
                </div>

                <div class="form-field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn btn-primary">Sign in</button>
            </form>

            <p class="login-back"><a class="back-link" href="../index.php"><span aria-hidden="true">&larr;</span> Back to portfolio</a></p>
        </div>
    </main>
</body>
</html>
