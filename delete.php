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

try {
    $stmt = $pdo->prepare('DELETE FROM links WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        respond(404, 'error', 'That bookmark no longer exists.');
    }
    respond(200, 'success', 'Bookmark deleted.');
} catch (PDOException $e) {
    respond(500, 'error', 'Something went wrong deleting this bookmark.');
}
