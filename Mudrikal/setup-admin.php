<?php
declare(strict_types=1);

/*
 * One-time admin account creator.
 *
 * Run from the command line after importing database/schema.sql:
 *   C:\xampp\php\php.exe setup-admin.php your_username
 *
 * It asks for a password once, stores a secure hash, and then locks itself:
 * once an admin exists, it refuses to create another one. Delete this file
 * after setup.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require __DIR__ . '/app/config/bootstrap.php';

echo "Portfolio admin setup\n";
echo "---------------------\n";

$pdo = db();

try {
    $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
} catch (PDOException $exception) {
    fwrite(STDERR, "Could not read the admins table. Import database/schema.sql first.\n");
    exit(1);
}

if ($adminCount > 0) {
    fwrite(STDERR, "An admin account already exists, so this script is locked.\n");
    fwrite(STDERR, "Delete setup-admin.php if you no longer need it.\n");
    exit(1);
}

$username = trim((string) ($argv[1] ?? ''));
if ($username === '') {
    echo "Admin username: ";
    $username = trim((string) fgets(STDIN));
}

if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
    fwrite(STDERR, "Username must be 3-50 characters: letters, numbers, dot, dash, or underscore.\n");
    exit(1);
}

echo "Choose a password (at least 12 characters). It will be visible while you type.\n";
echo "Password: ";
$password = trim((string) fgets(STDIN));

if (strlen($password) < 12) {
    fwrite(STDERR, "Password must be at least 12 characters. Nothing was saved.\n");
    exit(1);
}

$statement = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
$statement->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);

echo "Admin \"{$username}\" created.\n";
echo "Now delete setup-admin.php from the project folder.\n";
