<?php
require_once __DIR__ . '/config.php';

$user = require_login();

try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare(
        'SELECT id, file_name, overall_score, created_at
         FROM resume_ratings
         WHERE user_id = ?
         ORDER BY created_at DESC
         LIMIT 20'
    );
    $stmt->execute([$user['id']]);
    $rows = $stmt->fetchAll();

    json_out(['success' => true, 'history' => $rows]);
} catch (PDOException $e) {
    json_out(['success' => false, 'error' => 'Could not load history.'], 500);
}
