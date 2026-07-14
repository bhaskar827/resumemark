<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/otp_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$username = trim($body['username'] ?? '');
$email    = trim($body['email'] ?? '');
$password = (string)($body['password'] ?? '');

if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
    json_out(['success' => false, 'error' => 'Username must be 3-50 characters: letters, numbers, underscore.']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_out(['success' => false, 'error' => 'Enter a valid email address.']);
}
if (strlen($password) < 8) {
    json_out(['success' => false, 'error' => 'Password must be at least 8 characters.']);
}

try {
    $pdo = get_pdo();
    
    $check = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
    $check->execute([$username, $email]);
    if ($check->fetch()) {
        json_out(['success' => false, 'error' => 'That username or email is already registered.']);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
    $insert->execute([$username, $email, $hash]);
    
    $newUid = (int)$pdo->lastInsertId();
    
    // Attempt generation and routing dispatch
    if (generateAndSendOTP($newUid, 'register')) {
        json_out(['success' => true, 'requires_otp' => true, 'purpose' => 'register', 'user_ref' => $newUid]);
    } else {
        // Fallback message instead of returning a blank page
        json_out(['success' => false, 'error' => 'Account created, but OTP generation failed. Please verify that the user_otps table exists in your database.']);
    }
} catch (PDOException $e) { 
    json_out(['success' => false, 'error' => 'Database error: ' . $e->getMessage()], 500); 
}