<?php
require __DIR__ . '/auth.php';
requireAuth();
// Creates a category (no id) or renames one (id given).

require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';

$input = requireJsonPost();

$id   = (int)($input['id'] ?? 0);
$name = trim((string)($input['name'] ?? ''));

if ($name === '') {
    respond(422, 'error', 'Category name is required.');
}
if (mb_strlen($name) > 100) {
    respond(422, 'error', 'Category name must be 100 characters or fewer.');
}

try {
    if ($id > 0) {
        // --- Rename ---
        $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) {
            respond(404, 'error', 'That category no longer exists.');
        }

        // The unique index ignores this row's own old name, so changing only the
        // capitalisation ("php" -> "PHP") is fine. Colliding with a *different*
        // category raises 1062, handled below.
        $stmt = $pdo->prepare('UPDATE categories SET name = :name WHERE id = :id');
        $stmt->execute([':name' => $name, ':id' => $id]);

        respond(200, 'success', 'Category renamed.', ['category' => ['id' => $id, 'name' => $name]]);
    }

    // --- Create ---
    $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
    $stmt->execute([':name' => $name]);

    respond(200, 'success', 'Category added.', [
        'category' => ['id' => (int)$pdo->lastInsertId(), 'name' => $name],
    ]);
} catch (PDOException $e) {
    // MySQL 1062 = duplicate entry (names are unique, case-insensitively).
    if (($e->errorInfo[1] ?? null) === 1062) {
        respond(200, 'warning', 'A category with that name already exists.');
    }
    respond(500, 'error', 'Something went wrong saving this category.');
}
