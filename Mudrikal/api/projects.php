<?php
declare(strict_types=1);

/*
 * Projects REST API (JSON), for testing in Postman.
 *
 *   GET    api/projects.php           -> list all projects
 *   GET    api/projects.php?id=1      -> one project
 *   POST   api/projects.php           -> create a project      (needs API key)
 *   PUT    api/projects.php?id=1      -> update a project      (needs API key)
 *   DELETE api/projects.php?id=1      -> delete a project      (needs API key)
 *
 * POST and PUT take a JSON body. Write requests must send the API_KEY from
 * .env in an "X-API-Key" header (or "Authorization: Bearer <key>").
 */

require __DIR__ . '/../app/config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

/** Send a JSON response and stop. */
function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/** Convert a database row into the API's JSON shape. */
function project_json(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'title' => $row['title'],
        'slug' => $row['slug'],
        'short_description' => $row['short_description'],
        'long_description' => $row['long_description'],
        'cover_image' => $row['cover_image'],
        'tech_tags' => tech_tags_list($row['tech_tags'] ?? ''),
        'github_url' => $row['github_url'],
        'demo_url' => $row['demo_url'],
        'featured' => (int) $row['featured'] === 1,
    ];
}

/** True when the request carries the API key from .env. */
function api_key_ok(): bool
{
    $expected = (string) env('API_KEY', '');
    if ($expected === '') {
        return false; // No key configured: writes stay disabled.
    }

    $given = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if ($given === '') {
        $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/^Bearer\s+(\S+)$/i', (string) $auth, $match)) {
            $given = $match[1];
        }
    }

    return is_string($given) && $given !== '' && hash_equals($expected, $given);
}

function find_project(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare('SELECT * FROM projects WHERE id = ? LIMIT 1');
    $statement->execute([$id]);
    $row = $statement->fetch();
    return is_array($row) ? $row : null;
}

/** Read the JSON request body as an array. */
function json_body(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw === false ? '' : $raw, true);
    if (!is_array($data)) {
        respond(400, ['error' => 'Send a JSON object in the request body (Body > raw > JSON in Postman).']);
    }
    return $data;
}

/**
 * Validate project fields. $current holds the existing values when updating,
 * so a PUT may send only the fields that change.
 */
function validated_project(PDO $pdo, array $data, array $current, int $id): array
{
    $text = static function (string $key) use ($data, $current): string {
        if (array_key_exists($key, $data)) {
            $value = $data[$key];
            if (is_array($value) && $key === 'tech_tags') {
                $value = implode(', ', array_map('strval', $value));
            }
            return is_scalar($value) || $value === null ? trim((string) $value) : '';
        }
        return trim((string) ($current[$key] ?? ''));
    };

    $title = $text('title');
    $slug = strtolower($text('slug'));
    $short = $text('short_description');
    $long = $text('long_description');
    $tags = clean_tech_tags($text('tech_tags'));
    $github = $text('github_url');
    $demo = $text('demo_url');
    $cover = $text('cover_image');
    $featured = array_key_exists('featured', $data)
        ? (filter_var($data['featured'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0)
        : (int) ($current['featured'] ?? 0);

    if ($slug === '' && $title !== '') {
        $slug = slugify($title);
    }

    $errors = [];
    if ($title === '' || text_length($title) > 180) {
        $errors['title'] = 'Required, up to 180 characters.';
    }
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || text_length($slug) > 200) {
        $errors['slug'] = 'Lowercase letters, numbers, and single hyphens only.';
    } else {
        $duplicate = $pdo->prepare('SELECT id FROM projects WHERE slug = ? AND id <> ? LIMIT 1');
        $duplicate->execute([$slug, $id]);
        if ($duplicate->fetch() !== false) {
            $errors['slug'] = 'Already used by another project.';
        }
    }
    if ($short === '' || text_length($short) > 500) {
        $errors['short_description'] = 'Required, up to 500 characters.';
    }
    if ($long === '' || text_length($long) > 20000) {
        $errors['long_description'] = 'Required, up to 20,000 characters.';
    }
    if (text_length($tags) > 500) {
        $errors['tech_tags'] = 'Up to 500 characters.';
    }
    if (text_length($github) > 1000 || !valid_http_url($github)) {
        $errors['github_url'] = 'Must be an http(s) URL or empty.';
    }
    if (text_length($demo) > 1000 || !valid_http_url($demo)) {
        $errors['demo_url'] = 'Must be an http(s) URL or empty.';
    }
    if (text_length($cover) > 1000 || !valid_photo_source($cover)) {
        $errors['cover_image'] = 'Must be an https:// image URL, a path like assets/images/name.webp, or empty.';
    }

    if ($errors !== []) {
        respond(422, ['error' => 'Validation failed.', 'fields' => $errors]);
    }

    return [
        $title, $slug, $short, $long,
        $cover !== '' ? $cover : null,
        $tags,
        $github !== '' ? $github : null,
        $demo !== '' ? $demo : null,
        $featured,
    ];
}

/* -------------------------------------------------------------------------
 * Route the request
 * ---------------------------------------------------------------------- */
$pdo = db();
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$id = isset($_GET['id']) ? positive_int($_GET['id']) : 0;

if (isset($_GET['id']) && $id === 0) {
    respond(400, ['error' => 'id must be a positive whole number.']);
}

if ($method !== 'GET' && !api_key_ok()) {
    respond(401, ['error' => 'Missing or wrong API key. Send it in the X-API-Key header.']);
}

switch ($method) {
    case 'GET':
        if ($id > 0) {
            $project = find_project($pdo, $id);
            if ($project === null) {
                respond(404, ['error' => 'Project not found.']);
            }
            respond(200, ['data' => project_json($project)]);
        }
        $rows = $pdo->query('SELECT * FROM projects ORDER BY featured DESC, id ASC')->fetchAll();
        respond(200, ['count' => count($rows), 'data' => array_map('project_json', $rows)]);

    case 'POST':
        $values = validated_project($pdo, json_body(), [], 0);
        $statement = $pdo->prepare(
            'INSERT INTO projects (title, slug, short_description, long_description, cover_image, tech_tags, github_url, demo_url, featured)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute($values);
        $newId = (int) $pdo->lastInsertId();
        respond(201, ['message' => 'Project created.', 'data' => project_json((array) find_project($pdo, $newId))]);

    case 'PUT':
    case 'PATCH':
        if ($id === 0) {
            respond(400, ['error' => 'Add ?id= to the URL to choose the project to update.']);
        }
        $current = find_project($pdo, $id);
        if ($current === null) {
            respond(404, ['error' => 'Project not found.']);
        }
        $values = validated_project($pdo, json_body(), $current, $id);
        $statement = $pdo->prepare(
            'UPDATE projects
             SET title = ?, slug = ?, short_description = ?, long_description = ?, cover_image = ?, tech_tags = ?, github_url = ?, demo_url = ?, featured = ?
             WHERE id = ?'
        );
        $statement->execute([...$values, $id]);
        respond(200, ['message' => 'Project updated.', 'data' => project_json((array) find_project($pdo, $id))]);

    case 'DELETE':
        if ($id === 0) {
            respond(400, ['error' => 'Add ?id= to the URL to choose the project to delete.']);
        }
        $statement = $pdo->prepare('DELETE FROM projects WHERE id = ?');
        $statement->execute([$id]);
        if ($statement->rowCount() === 0) {
            respond(404, ['error' => 'Project not found.']);
        }
        respond(200, ['message' => 'Project deleted.', 'id' => $id]);

    default:
        header('Allow: GET, POST, PUT, PATCH, DELETE');
        respond(405, ['error' => 'Method not allowed.']);
}
