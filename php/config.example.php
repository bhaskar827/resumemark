<?php
// Copy this file to config.php and fill in your real values.
// config.php is gitignored — it never gets committed, so your credentials stay private.

// ---- Database credentials ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'resumemark');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- OCR engine ----
define('TESSERACT_CMD', 'tesseract'); // or full path on Windows, e.g. 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe'
define('OCR_LANGS', 'eng');

// ---- SMTP (OTP emails) ----
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-16-char-app-password'); // Gmail App Password, no spaces

function get_pdo(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function json_out($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function require_login(): array {
    if (empty($_SESSION['user_id'])) {
        json_out(['success' => false, 'error' => 'Not signed in.'], 401);
    }
    $user = ['id' => $_SESSION['user_id'], 'username' => $_SESSION['username']];
    session_write_close();
    return $user;
}
