<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/otp_helper.php';

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$username = trim($body['username'] ?? '');
$email = trim($body['email'] ?? '');
$password = (string)($body['password'] ?? '');

try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND email = ? LIMIT 1');
    $stmt->execute([$username, $email]);
    $user = $stmt->fetch();
    if (!$user) json_out(['success' => false, 'error' => 'No operational profiles locate matching details.']);

    $_SESSION['temp_reset_hash'] = password_hash($password, PASSWORD_DEFAULT);
    $_SESSION['temp_reset_uid'] = (int)$user['id'];

    if (generateAndSendOTP((int)$user['id'], 'recovery')) {
        json_out(['success' => true, 'requires_otp' => true, 'purpose' => 'recovery', 'user_ref' => (int)$user['id']]);
    }
} catch (PDOException $e) { json_out(['success' => false, 'error' => 'Database mapping failure.'], 500); }