<?php
require __DIR__ . '/config.php';

header('Content-Type: application/json');

try {
    $rows = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
    echo json_encode(['status' => 'success', 'categories' => $rows]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Could not load categories.']);
}
