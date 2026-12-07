<?php
require __DIR__ . '/auth.php';
requireAuth();
// Deletes a category. If it still has bookmarks, they must be moved to another
// category first (move_to), which makes this double as a "merge".

require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';

$input = requireJsonPost();

$id     = (int)($input['id'] ?? 0);
$moveTo = (int)($input['move_to'] ?? 0);

if ($id <= 0) {
    respond(422, 'error', 'Invalid category id.');
}

try {
    $pdo->beginTransaction();

    // Lock the category so nobody can add bookmarks to it while we work.
    $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $id]);
    if (!$stmt->fetch()) {
        $pdo->rollBack();
        respond(404, 'error', 'That category no longer exists.');
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM links WHERE category_id = :id');
    $stmt->execute([':id' => $id]);
    $count = (int)$stmt->fetchColumn();

    if ($count > 0) {
        if ($moveTo <= 0 || $moveTo === $id) {
            $pdo->rollBack();
            respond(422, 'error', 'Please choose another category to move the bookmarks to.');
        }

        $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $moveTo]);
        if (!$stmt->fetch()) {
            $pdo->rollBack();
            respond(422, 'error', 'The category you chose no longer exists.');
        }

        $stmt = $pdo->prepare('UPDATE links SET category_id = :to WHERE category_id = :id');
        $stmt->execute([':to' => $moveTo, ':id' => $id]);
    }

    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
    $stmt->execute([':id' => $id]);

    $pdo->commit();

    $message = 'Category deleted.';
    if ($count > 0) {
        $message = 'Category deleted; ' . $count . ' bookmark' . ($count === 1 ? '' : 's') . ' moved.';
    }
    respond(200, 'success', $message);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // 1451 = a foreign key still points at it (a bookmark slipped in at the last moment).
    if (($e->errorInfo[1] ?? null) === 1451) {
        respond(409, 'error', 'This category just received new bookmarks. Reload and try again.');
    }
    respond(500, 'error', 'Something went wrong deleting this category.');
}
