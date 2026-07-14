<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/otp_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['success' => false, 'error' => 'Invalid method.'], 405);
$body = json_decode(file_get_contents('php://input'), true) ?? [];
$username = trim($body['username'] ?? '');
$password = (string)($body['password'] ?? '');

try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT id, password_hash, username FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_out(['success' => false, 'error' => 'Invalid structural identifier values or password configuration.']);
    }

    if (generateAndSendOTP((int)$user['id'], 'login')) {
        json_out(['success' => true, 'requires_otp' => true, 'user_ref' => (int)$user['id']]);
    } else {
        json_out(['success' => false, 'error' => 'Failed to allocate tokens.']);
    }
} catch (PDOException $e) { json_out(['success' => false, 'error' => 'Server database execution engine fault.'], 500); }