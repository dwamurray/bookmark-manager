<?php
require __DIR__ . '/auth.php';
requireAuth();

require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';

$input = requireJsonPost();

[$url, $normalized] = validateUrl((string)($input['url'] ?? ''));
$categoryId  = (int)($input['category_id'] ?? 0);
$newCategory = trim((string)($input['new_category'] ?? ''));
$description = trim((string)($input['description'] ?? ''));

try {
    // Transaction so a duplicate URL doesn't leave a stray new category behind.
    $pdo->beginTransaction();

    $category = resolveCategory($pdo, $categoryId, $newCategory);

    $stmt = $pdo->prepare(
        'INSERT INTO links (url, normalized_url, category_id, description)
         VALUES (:url, :normalized_url, :category_id, :description)'
    );
    $stmt->execute([
        ':url'            => $url,
        ':normalized_url' => $normalized,
        ':category_id'    => $category['id'],
        ':description'    => $description !== '' ? $description : null,
    ]);

    $pdo->commit();
    respond(200, 'success', 'Link added successfully.', ['category' => $category]);
} catch (InvalidArgumentException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    respond(422, 'error', $e->getMessage());
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // MySQL 1062 = duplicate entry on a unique key (the only one left here is the URL).
    if (($e->errorInfo[1] ?? null) === 1062) {
        respond(200, 'warning', 'This URL already exists in the database.');
    }
    respond(500, 'error', 'Something went wrong saving this link.');
}
