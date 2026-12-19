<?php
declare(strict_types=1);

/*
 * Loads settings from the project's .env file with a tiny parser:
 * one KEY=VALUE per line, blank lines and # comments ignored, optional quotes.
 */
$envFile = dirname(__DIR__, 2) . '/.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // Strip matching single or double quotes around a value.
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        if ($key !== '') {
            $_ENV[$key] = $value;
        }
    }
}

// Only show PHP error details while developing.
$appEnv = $_ENV['APP_ENV'] ?? 'production';
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('display_errors', $appEnv === 'development' ? '1' : '0');

// Start the session used for admin login, flash messages, and CSRF tokens.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_name('portfolio_session');
    session_start();
}

require_once __DIR__ . '/../helpers/functions.php';
require_once __DIR__ . '/database.php';
