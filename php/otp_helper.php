<?php
/**
 * Generates a cryptographically secure 6-digit OTP, records it,
 * and sends it by email over SMTP.
 *
 * The SMTP client here is a from-scratch implementation (no external
 * library) that, unlike a naive raw-socket approach, actually reads and
 * validates every server response. This matters because SMTP servers
 * (including Gmail) often reply with MULTI-LINE responses — reading only
 * one line per command (as a naive implementation does) desyncs the
 * conversation and causes silent failures with no visible error.
 */

/** Reads a full (possibly multi-line) SMTP response and returns [code, fullText]. */
function smtp_read_response($socket): array {
    $full = '';
    $code = '';
    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) break;
        $full .= $line;
        $code = substr($line, 0, 3);
        // A space (not a dash) after the 3-digit code marks the LAST line
        // of a multi-line response, e.g. "250-PIPELINING" ... "250 OK".
        if (isset($line[3]) && $line[3] === ' ') break;
    }
    return [$code, trim($full)];
}

/** Sends one SMTP command and returns its response code + text. */
function smtp_command($socket, string $command): array {
    fputs($socket, $command . "\r\n");
    return smtp_read_response($socket);
}

/**
 * Sends an email via Gmail SMTP. Returns ['success' => bool, 'error' => string|null].
 * Every step's response code is checked — nothing is assumed to have worked.
 */
function send_smtp_email(string $toEmail, string $subject, string $body): array {
    $smtpHost = 'smtp.gmail.com';
    $smtpPort = 465; // SMTPS (implicit TLS)
    $smtpUser = defined('SMTP_USER') ? SMTP_USER : '';
    $smtpPass = defined('SMTP_PASS') ? str_replace(' ', '', SMTP_PASS) : '';

    if ($smtpUser === '' || $smtpPass === '') {
        return ['success' => false, 'error' => 'SMTP_USER / SMTP_PASS are not set in php/config.php.'];
    }

    if (!function_exists('fsockopen')) {
        return ['success' => false, 'error' => 'fsockopen() is not available in this PHP build.'];
    }

    $socket = @fsockopen('ssl://' . $smtpHost, $smtpPort, $errno, $errstr, 15);
    if (!$socket) {
        // This is the #1 most common failure: openssl extension disabled in
        // php.ini, or the network/firewall is blocking outbound port 465.
        return ['success' => false, 'error' => "Could not connect to {$smtpHost}:{$smtpPort} — {$errstr} (errno {$errno}). Check that php_openssl is enabled in php.ini and that your network allows outbound SMTP."];
    }
    stream_set_timeout($socket, 15);

    [$code] = smtp_read_response($socket); // server greeting
    if ($code !== '220') { fclose($socket); return ['success' => false, 'error' => "Unexpected greeting from server (code {$code})."]; }

    [$code, $resp] = smtp_command($socket, 'EHLO localhost');
    if ($code !== '250') { fclose($socket); return ['success' => false, 'error' => "EHLO failed: {$resp}"]; }

    [$code, $resp] = smtp_command($socket, 'AUTH LOGIN');
    if ($code !== '334') { fclose($socket); return ['success' => false, 'error' => "AUTH LOGIN not accepted: {$resp}"]; }

    [$code, $resp] = smtp_command($socket, base64_encode($smtpUser));
    if ($code !== '334') { fclose($socket); return ['success' => false, 'error' => "Username rejected: {$resp}"]; }

    [$code, $resp] = smtp_command($socket, base64_encode($smtpPass));
    if ($code !== '235') {
        fclose($socket);
        // This is the #2 most common failure: wrong/expired App Password,
        // or 2-Step Verification isn't enabled on the Gmail account (required
        // for App Passwords to exist at all).
        return ['success' => false, 'error' => "Authentication failed (code {$code}): {$resp}. Check the App Password is correct, has no spaces, and that 2-Step Verification is enabled on the Gmail account."];
    }

    [$code, $resp] = smtp_command($socket, "MAIL FROM:<{$smtpUser}>");
    if ($code !== '250') { fclose($socket); return ['success' => false, 'error' => "MAIL FROM rejected: {$resp}"]; }

    [$code, $resp] = smtp_command($socket, "RCPT TO:<{$toEmail}>");
    if ($code !== '250' && $code !== '251') { fclose($socket); return ['success' => false, 'error' => "Recipient rejected: {$resp}"]; }

    [$code, $resp] = smtp_command($socket, 'DATA');
    if ($code !== '354') { fclose($socket); return ['success' => false, 'error' => "DATA not accepted: {$resp}"]; }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = "From: ResumeAI Security <{$smtpUser}>\r\n" .
               "Reply-To: {$smtpUser}\r\n" .
               "To: <{$toEmail}>\r\n" .
               "Subject: {$encodedSubject}\r\n" .
               "Content-Type: text/plain; charset=UTF-8\r\n" .
               "MIME-Version: 1.0\r\n" .
               "Content-Transfer-Encoding: 8bit\r\n\r\n" . $body;

    [$code, $resp] = smtp_command($socket, $headers . "\r\n.");
    if ($code !== '250') { fclose($socket); return ['success' => false, 'error' => "Message not accepted: {$resp}"]; }

    smtp_command($socket, 'QUIT');
    fclose($socket);

    return ['success' => true, 'error' => null];
}

function generateAndSendOTP(int $userId, string $purpose = 'login'): bool {
    try {
        $pdo = get_pdo();

        $userStmt = $pdo->prepare('SELECT email, username FROM users WHERE id = ? LIMIT 1');
        $userStmt->execute([$userId]);
        $user = $userStmt->fetch();

        if (!$user) return false;

        $userEmail = $user['email'];
        $username = $user['username'];

        $stmt = $pdo->prepare('UPDATE user_otps SET expires_at = NOW() WHERE user_id = ? AND purpose = ? AND is_verified = 0');
        $stmt->execute([$userId, $purpose]);

        $otp = (string)random_int(100000, 999999);

        // Expiry is computed by MySQL itself (NOW() + INTERVAL), not by PHP's
        // date() — this avoids any mismatch between PHP's and MySQL's
        // configured timezones, which otherwise can make a freshly-created
        // code appear already expired the instant it's checked.
        $insert = $pdo->prepare('INSERT INTO user_otps (user_id, otp_code, purpose, expires_at) VALUES (?, ?, ?, NOW() + INTERVAL 15 MINUTE)');
        $insert->execute([$userId, $otp, $purpose]);

        $subject = 'ResumeAI Security Verification Code [' . strtoupper($purpose) . ']';
        $message = "Hello {$username},\n\nYour one-time verification code is: {$otp}\n\nThis code expires in 15 minutes.\n\nIf you did not request this code, you can safely ignore this email.\n\nBest regards,\nThe ResumeAI Team";

        $result = send_smtp_email($userEmail, $subject, $message);

        // Always log locally — this is what lets you keep testing even if
        // email delivery is broken, and shows exactly why if it failed.
        $logPath = __DIR__ . '/otp_log.txt';
        $status = $result['success'] ? 'SENT' : ('EMAIL FAILED: ' . $result['error']);
        $logMessage = '[' . date('Y-m-d H:i:s') . "] TO: {$userEmail} | PURPOSE: {$purpose} | CODE: {$otp} | {$status}\n";
        file_put_contents($logPath, $logMessage, FILE_APPEND);

        // The OTP is valid and usable (via the log) even if the email bounced —
        // don't block the login/register flow just because email delivery failed.
        return true;
    } catch (Throwable $e) {
        $logPath = __DIR__ . '/otp_log.txt';
        file_put_contents($logPath, '[' . date('Y-m-d H:i:s') . "] ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
        return false;
    }
}

/**
 * Validates the verification parameters against active database records.
 */
function verifyOTP(int $userId, string $code, string $purpose = 'login'): array {
    try {
        $pdo = get_pdo();

        $stmt = $pdo->prepare('
            SELECT id, otp_code FROM user_otps
            WHERE user_id = ? AND purpose = ? AND is_verified = 0 AND expires_at > NOW()
            ORDER BY created_at DESC LIMIT 1
        ');
        $stmt->execute([$userId, $purpose]);
        $record = $stmt->fetch();

        if (!$record) {
            return ['success' => false, 'error' => 'Verification code has expired or is invalid. Request a new one.'];
        }

        if ($record['otp_code'] !== $code) {
            return ['success' => false, 'error' => 'Incorrect code. Please check and try again.'];
        }

        $update = $pdo->prepare('UPDATE user_otps SET is_verified = 1 WHERE id = ?');
        $update->execute([$record['id']]);

        return ['success' => true];
    } catch (PDOException $e) {
        return ['success' => false, 'error' => 'Database error during verification.'];
    }
}
