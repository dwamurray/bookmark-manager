<?php
require __DIR__ . '/auth.php';
requireAuth();

require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';

$input = requireJsonPost();

$id = (int)($input['id'] ?? 0);
if ($id <= 0) {
    respond(422, 'error', 'Invalid bookmark id.');
}

[$url, $normalized] = validateUrl((string)($input['url'] ?? ''));
$categoryId  = (int)($input['category_id'] ?? 0);
$newCategory = trim((string)($input['new_category'] ?? ''));
$description = trim((string)($input['description'] ?? ''));

try {
    $pdo->beginTransaction();

    // Check the row exists first: MySQL reports 0 affected rows when an UPDATE
    // changes nothing, so rowCount() can't tell "missing" from "unchanged".
    $stmt = $pdo->prepare('SELECT id FROM links WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $id]);
    if (!$stmt->fetch()) {
        $pdo->rollBack();
        respond(404, 'error', 'That bookmark no longer exists.');
    }

    $category = resolveCategory($pdo, $categoryId, $newCategory);

    // The unique index ignores this row's own old value, so saving without
    // changing the URL (or switching between www / non-www) is fine. Colliding
    // with a *different* bookmark raises 1062, handled below.
    $stmt = $pdo->prepare(
        'UPDATE links
            SET url = :url, normalized_url = :normalized_url,
                category_id = :category_id, description = :description
          WHERE id = :id'
    );
    $stmt->execute([
        ':url'            => $url,
        ':normalized_url' => $normalized,
        ':category_id'    => $category['id'],
        ':description'    => $description !== '' ? $description : null,
        ':id'             => $id,
    ]);

    $pdo->commit();
    respond(200, 'success', 'Bookmark updated.', ['category' => $category]);
} catch (InvalidArgumentException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    respond(422, 'error', $e->getMessage());
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if (($e->errorInfo[1] ?? null) === 1062) {
        respond(200, 'warning', 'Another bookmark with this URL already exists.');
    }
    respond(500, 'error', 'Something went wrong updating this bookmark.');
}
