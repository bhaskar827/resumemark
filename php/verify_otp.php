<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/otp_helper.php';

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$userId = (int)($body['user_ref'] ?? 0);
$otpCode = trim((string)($body['otp_code'] ?? ''));
$purpose = trim((string)($body['purpose'] ?? 'login'));

$verification = verifyOTP($userId, $otpCode, $purpose);
if (!$verification['success']) json_out(['success' => false, 'error' => $verification['error']]);

try {
    $pdo = get_pdo();
    if ($purpose === 'recovery') {
        $update = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $update->execute([$_SESSION['temp_reset_hash'], $userId]);
        unset($_SESSION['temp_reset_hash'], $_SESSION['temp_reset_uid']);
        json_out(['success' => true, 'action' => 'password_updated']);
    } else {
        $stmt = $pdo->prepare('SELECT id, username, is_admin FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        session_regenerate_id(true);
        $_SESSION['user_id']  = (int)$user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['is_admin'] = !empty($user['is_admin']);
        json_out(['success' => true, 'action' => 'session_authorized']);
    }
} catch (PDOException $e) { json_out(['success' => false, 'error' => 'Transaction failure.'], 500); }