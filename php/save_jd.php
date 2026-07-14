<?php
require_once __DIR__ . '/config.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['success' => false, 'error' => 'Bad method.'], 405);
$body = json_decode(file_get_contents('php://input'), true) ?? [];
$title = trim((string)($body['title'] ?? ''));
$description = trim((string)($body['description'] ?? ''));

if (strlen($title) < 3 || strlen($description) < 30) {
    json_out(['success' => false, 'error' => 'Input array values fall below minimum length constraints.']);
}

try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('INSERT INTO custom_job_descriptions (user_id, title, description) VALUES (?, ?, ?)');
    $stmt->execute([$user['id'], $title, $description]);
    json_out(['success' => true]);
} catch (PDOException $e) { json_out(['success' => false, 'error' => 'Database failure saving target details.'], 500); }