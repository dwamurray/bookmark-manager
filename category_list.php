<?php

require __DIR__ . '/config.php';

header('Content-Type: application/json');

try {
    // LEFT JOIN so categories with no bookmarks still appear (total = 0).
    $rows = $pdo->query(
        'SELECT c.id, c.name, COUNT(l.id) AS total
         FROM categories c
         LEFT JOIN links l ON l.category_id = c.id
         GROUP BY c.id, c.name
         ORDER BY c.name'
    )->fetchAll();

    echo json_encode(['status' => 'success', 'categories' => $rows]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Could not load categories.']);
}
