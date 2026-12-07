<?php
// Shared helpers for submit.php, update.php and delete.php.

function respond(int $code, string $status, string $message, array $extra = []): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['status' => $status, 'message' => $message] + $extra);
    exit;
}

/** Require a POST request with a JSON body and return the decoded array. */
function requireJsonPost(): array
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        respond(405, 'error', 'POST required.');
    }
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        respond(400, 'error', 'Invalid request body.');
    }
    return $input;
}

/**
 * Reduce a URL to the form we compare for duplicates:
 * lowercase host, strip "www.", ignore scheme, trim trailing slash.
 */
function normalizeUrl(string $url): string
{
    $parts = parse_url($url);
    $host  = strtolower($parts['host'] ?? '');
    $host  = preg_replace('/^www\./', '', $host);
    $path  = rtrim($parts['path'] ?? '', '/');
    return $host . $path;
}

/** Returns [urlWithScheme, normalizedUrl], or responds with a 422. */
function validateUrl(string $url): array
{
    $url = trim($url);
    if ($url === '') {
        respond(422, 'error', 'URL is required.');
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        respond(422, 'error', 'That URL does not look valid.');
    }
    $normalized = normalizeUrl($url);
    if ($normalized === '') {
        respond(422, 'error', 'That URL does not look valid.');
    }
    return [$url, $normalized];
}

/**
 * Turn the submitted category (existing id OR new name) into an existing row,
 * creating the category if needed. Call inside a transaction.
 * Returns ['id' => int, 'name' => string, 'created' => bool].
 * Throws InvalidArgumentException for bad input.
 */
function resolveCategory(PDO $pdo, int $categoryId, string $newCategory): array
{
    if ($newCategory !== '') {
        if (mb_strlen($newCategory) > 100) {
            throw new InvalidArgumentException('Category name must be 100 characters or fewer.');
        }

        // Reuse an existing category if the name matches (case-insensitive collation).
        $stmt = $pdo->prepare('SELECT id, name FROM categories WHERE name = :name');
        $stmt->execute([':name' => $newCategory]);
        if ($row = $stmt->fetch()) {
            return ['id' => (int)$row['id'], 'name' => $row['name'], 'created' => false];
        }

        try {
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
            $stmt->execute([':name' => $newCategory]);
            return ['id' => (int)$pdo->lastInsertId(), 'name' => $newCategory, 'created' => true];
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) !== 1062) {
                throw $e;
            }
            // Another request created it a moment ago. FOR UPDATE forces a read of
            // the latest committed row (a plain SELECT could miss it inside this
            // transaction's snapshot).
            $stmt = $pdo->prepare('SELECT id, name FROM categories WHERE name = :name FOR UPDATE');
            $stmt->execute([':name' => $newCategory]);
            $row = $stmt->fetch();
            return ['id' => (int)$row['id'], 'name' => $row['name'], 'created' => false];
        }
    }

    if ($categoryId <= 0) {
        throw new InvalidArgumentException('Please choose or add a category.');
    }

    $stmt = $pdo->prepare('SELECT id, name FROM categories WHERE id = :id');
    $stmt->execute([':id' => $categoryId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new InvalidArgumentException('That category no longer exists.');
    }
    return ['id' => (int)$row['id'], 'name' => $row['name'], 'created' => false];
}
