<?php
declare(strict_types=1);

/*
 * Contact form handler.
 * The form on index.php posts here. After checking the input, this script
 * saves the message and redirects back to index.php#contact with a flash message.
 */

require __DIR__ . '/app/config/bootstrap.php';

$returnUrl = 'index.php#contact';

// Only POST requests are accepted; anything else goes back to the form.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($returnUrl);
}

// 1. CSRF token check.
if (!verify_csrf()) {
    flash('error', 'Your session expired or the form token was invalid. Please try again.');
    redirect($returnUrl);
}

// 2. Honeypot check. Real visitors never see or fill this field.
if (post_string('website') !== '') {
    // Quietly pretend it worked so bots get no useful feedback.
    flash('success', 'Thanks for reaching out! Your message has been sent.');
    redirect($returnUrl);
}

// 3. Read and validate the fields.
$name = post_string('name');
$email = post_string('email');
$message = post_string('message');

$errors = [];

if ($name === '') {
    $errors[] = 'Please enter your name.';
} elseif (text_length($name) > 150) {
    $errors[] = 'Name must be 150 characters or fewer.';
}

if ($email === '') {
    $errors[] = 'Please enter your email address.';
} elseif (text_length($email) > 254 || !valid_email($email)) {
    $errors[] = 'Please enter a valid email address.';
}

if ($message === '') {
    $errors[] = 'Please enter a message.';
} elseif (text_length($message) > 5000) {
    $errors[] = 'Message must be 5000 characters or fewer.';
}

if ($errors !== []) {
    // Keep what was typed so the visitor does not have to retype it.
    $_SESSION['contact_old'] = ['name' => $name, 'email' => $email, 'message' => $message];
    flash('error', implode(' ', $errors));
    redirect($returnUrl);
}

// 4. Save the message with a prepared statement.
$statement = db()->prepare('INSERT INTO messages (name, email, message) VALUES (?, ?, ?)');
$statement->execute([$name, $email, $message]);

unset($_SESSION['contact_old']);
flash('success', 'Thanks for reaching out! Your message has been sent.');
redirect($returnUrl);
