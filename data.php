<?php

require __DIR__ . '/config.php';

header('Content-Type: application/json');

try {
    // id and category_id are needed by the edit/delete buttons.
    $stmt = $pdo->query(
        'SELECT l.id, l.url, l.category_id, c.name AS category, l.description
         FROM links l
         JOIN categories c ON c.id = l.category_id
         ORDER BY l.created_at DESC'
    );
    echo json_encode(['data' => $stmt->fetchAll()]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['data' => [], 'error' => 'Could not load bookmarks.']);
}
