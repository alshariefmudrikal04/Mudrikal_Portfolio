<?php
declare(strict_types=1);

/* -------------------------------------------------------------------------
 * Output escaping
 * ---------------------------------------------------------------------- */

/** Escape a value before printing it into HTML. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* -------------------------------------------------------------------------
 * Environment
 * ---------------------------------------------------------------------- */

/** Read a value loaded from .env (or the real environment). */
function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return (string) $value;
}

/* -------------------------------------------------------------------------
 * CSRF protection
 * ---------------------------------------------------------------------- */

/** Get the current session's CSRF token, creating it on first use. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to place inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Check the token submitted with a POST request. */
function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

/* -------------------------------------------------------------------------
 * Flash messages (shown once on the next page load)
 * ---------------------------------------------------------------------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

/** Print the pending flash message as accessible HTML, if there is one. */
function render_flash(): string
{
    $flash = get_flash();
    if ($flash === null) {
        return '';
    }

    $isError = ($flash['type'] ?? '') === 'error';
    $class = $isError ? 'flash flash--error' : 'flash flash--success';
    $role = $isError ? 'alert' : 'status';

    return '<div class="' . $class . '" role="' . $role . '">' . e((string) ($flash['message'] ?? '')) . '</div>';
}

/* -------------------------------------------------------------------------
 * Auth and redirects
 * ---------------------------------------------------------------------- */

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

/** Call at the top of every admin page (except login). */
function require_admin(): void
{
    if (!is_admin_logged_in()) {
        redirect('login.php');
    }
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/* -------------------------------------------------------------------------
 * Input helpers and validation
 * ---------------------------------------------------------------------- */

/** Trimmed string from $_POST, or '' when missing / not a string. */
function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Empty is allowed; otherwise the URL must be a full http(s) URL. */
function valid_http_url(string $url): bool
{
    if ($url === '') {
        return true;
    }
    $scheme = parse_url($url, PHP_URL_SCHEME);
    $isUrl = filter_var($url, FILTER_VALIDATE_URL) !== false;
    return $isUrl && in_array(strtolower((string) $scheme), ['http', 'https'], true);
}

/** Empty is allowed; otherwise the value must be a real YYYY-MM-DD date. */
function valid_date(string $date): bool
{
    if ($date === '') {
        return true;
    }
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

function text_length(string $value): int
{
    return mb_strlen($value, 'UTF-8');
}

/** Turn a title into a URL-friendly slug: "My Project!" -> "my-project". */
function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'project';
}

/** "React, MySQL,  Figma" -> ['React', 'MySQL', 'Figma'] */
function parse_tech_tags(string $tags): array
{
    $clean = [];
    foreach (explode(',', $tags) as $tag) {
        $tag = trim($tag);
        if ($tag !== '' && !in_array($tag, $clean, true)) {
            $clean[] = $tag;
        }
    }
    return $clean;
}

/** Save tech tags in one consistent comma-separated format. */
function clean_tech_tags(string $tags): string
{
    return implode(', ', parse_tech_tags($tags));
}

/** Split a stored tag string into tags for display. */
function tech_tags_list(?string $tags): array
{
    return parse_tech_tags((string) $tags);
}

/** Format a YYYY-MM-DD date for display, e.g. "Jan 2026". */
function format_month(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $timestamp = strtotime($date);
    return $timestamp !== false ? date('M Y', $timestamp) : $date;
}

/* -------------------------------------------------------------------------
 * Public display helpers
 * ---------------------------------------------------------------------- */

/** The single profile row, with safe defaults if the table is still empty. */
function get_profile(): array
{
    $defaults = [
        'name' => 'Alsharief Mudrikal',
        'title' => 'Software Developer',
        'bio' => '',
        'photo_url' => null,
        'email' => '',
        'github_url' => null,
        'linkedin_url' => null,
    ];

    $row = db()->query('SELECT * FROM profile ORDER BY id ASC LIMIT 1')->fetch();
    return is_array($row) ? array_merge($defaults, $row) : $defaults;
}

/** Up to two initials for the avatar fallback, e.g. "Alsharief Mudrikal" -> "AM". */
function initials(string $name): string
{
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $words = array_values(array_filter($words, static fn (string $word): bool => $word !== ''));
    if ($words === []) {
        return '?';
    }

    $first = mb_substr($words[0], 0, 1, 'UTF-8');
    $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1, 'UTF-8') : '';
    return mb_strtoupper($first . $last, 'UTF-8');
}

/** Short name for the navbar brand, e.g. "Alsharief Mudrikal" -> "A. Mudrikal". */
function brand_name(string $name): string
{
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $words = array_values(array_filter($words, static fn (string $word): bool => $word !== ''));
    if ($words === []) {
        return 'Portfolio';
    }
    if (count($words) === 1) {
        return $words[0];
    }
    return mb_strtoupper(mb_substr($words[0], 0, 1, 'UTF-8'), 'UTF-8') . '. ' . $words[count($words) - 1];
}

/** Read a positive integer ID from request data; returns 0 when missing or invalid. */
function positive_int(mixed $value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? 0 : (int) $id;
}

/**
 * A profile photo may be blank, a full http(s) image URL, a local file
 * placed in assets/images/ (for example "assets/images/profile.jpg"), or
 * a file uploaded through the admin panel into assets/images/uploads/.
 */
function valid_photo_source(string $value): bool
{
    if ($value === '') {
        return true;
    }
    if (valid_http_url($value)) {
        return true;
    }
    return (bool) preg_match('#^assets/images/(?:uploads/)?[A-Za-z0-9._-]+\.(?:jpe?g|png|webp|gif|svg)$#i', $value);
}
