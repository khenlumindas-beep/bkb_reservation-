<?php
/**
 * Shared security helpers: sessions, CSRF, logging, OTP, lockout,
 * IP blocking, encryption, mail and CAPTCHA.
 */
require_once __DIR__ . '/app_config.php';
require_once __DIR__ . '/mailer.php';

function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => false,
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();

    $idle = IDLE_TIMEOUT_MINUTES * 60;
    if (!empty($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $idle) {
        $was_logged_in = !empty($_SESSION['user_id']);
        $_SESSION = [];
        session_regenerate_id(true);
        // Only tell people off for idling if they were actually signed in.
        if ($was_logged_in) {
            $_SESSION['flash_info'] = 'You were logged out because you were inactive.';
            // The log-out notice gets the same ten-second life on the log-in
            // screen whether the visitor ends the session or the idle timer does.
            $_SESSION['ended_notice_stay'] = true;
        }
    }
    $_SESSION['last_activity'] = time();
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');

    // Back-button protection: never let the browser cache a logged-in page.
    if (!empty($_SESSION['user_id'])) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

function esc($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . esc(csrf_token()) . '">';
}

function csrf_check(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], (string) $_POST['csrf_token']);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_' . $type] = $message;
}

function take_flash(string $type): ?string
{
    $message = $_SESSION['flash_' . $type] ?? null;
    unset($_SESSION['flash_' . $type]);
    return $message;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/* ---------------------------------------------------------------- logging */

function log_event(PDO $pdo, string $type, string $usernameTyped = '', ?string $userId = null, string $details = ''): void
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $type,
            mb_substr($usernameTyped, 0, 100),
            $userId,
            client_ip(),
            mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            $details,
        ]);
    } catch (Throwable $e) {
        error_log('log_event failed: ' . $e->getMessage());
    }
}

/* ------------------------------------------------------------------- mail */

/**
 * Absolute URL of a page, so links inside emails are clickable (handout 9.2).
 */
function app_url(string $path = ''): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $doc_root = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $app_root = str_replace('\\', '/', (string) realpath(dirname(__DIR__)));
    $base = $doc_root !== '' ? rtrim(str_replace($doc_root, '', $app_root), '/') : '';

    return $scheme . '://' . $host . $base . '/' . ltrim($path, '/');
}

/* -------------------------------------------------------------- hashing */

function hash_answer(string $answer): string
{
    return password_hash(mb_strtolower(trim($answer)), PASSWORD_DEFAULT);
}

function verify_answer(string $answer, string $hash): bool
{
    return password_verify(mb_strtolower(trim($answer)), $hash);
}

/* ---------------------------------------------------------- encryption */

function encrypt_field(string $plain): string
{
    $key = hash('sha256', APP_ENCRYPTION_KEY, true);
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $cipher);
}

function decrypt_field(?string $encoded): string
{
    if ($encoded === null || $encoded === '') {
        return '';
    }
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 17) {
        return '';
    }
    $key = hash('sha256', APP_ENCRYPTION_KEY, true);
    $plain = openssl_decrypt(substr($raw, 16), 'AES-256-CBC', $key, OPENSSL_RAW_DATA, substr($raw, 0, 16));
    return $plain === false ? '' : $plain;
}

/* ------------------------------------------------------------------- OTP */

function otp_generate(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function otp_create(PDO $pdo, string $userId, string $username, string $purpose, string $email): string
{
    $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE user_id = ? AND purpose = ? AND used = 0')
        ->execute([$userId, $purpose]);

    $code = otp_generate();
    $expires = date('Y-m-d H:i:s', time() + OTP_EXPIRY_MINUTES * 60);
    $pdo->prepare(
        'INSERT INTO otp_codes (user_id, purpose, code_hash, attempts, used, expires_at)
         VALUES (?, ?, ?, 0, 0, ?)'
    )->execute([$userId, $purpose, password_hash($code, PASSWORD_DEFAULT), $expires]);

    // Section 6.3: the email carries the system name and the purpose, in the
    // wording the handout names for each of the three flows.
    $otp_purposes = [
        'register' => 'Verify your account',
        'login'    => 'Your log-in code',
        'reset'    => 'Password reset code',
    ];
    $otp_purpose_text = $otp_purposes[$purpose] ?? (ucfirst($purpose) . ' code');

    $body = "Hello {$username},\n\n"
          . "{$otp_purpose_text}\n"
          . "Code: {$code}\n"
          . "It expires in " . OTP_EXPIRY_MINUTES . " minutes (" . date('g:i A', strtotime($expires)) . " PHT).\n\n"
          . "If you did not request this code, ignore this email and consider changing your password.\n\n"
          . APP_NAME . "\n" . app_url('auth/login.php');
    send_app_mail($email, APP_NAME . ' - ' . $otp_purpose_text, $body);
    log_event($pdo, 'OTP_SENT', $username, $userId, 'purpose=' . $purpose);

    return $code;
}

function otp_verify(PDO $pdo, string $userId, string $username, string $purpose, string $code): array
{
    $stmt = $pdo->prepare(
        'SELECT * FROM otp_codes WHERE user_id = ? AND purpose = ? AND used = 0 ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$userId, $purpose]);
    $row = $stmt->fetch();

    if (!$row) {
        return ['ok' => false, 'msg' => 'Please request a new code.'];
    }
    if (strtotime($row['expires_at']) < time()) {
        $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE id = ?')->execute([$row['id']]);
        log_event($pdo, 'OTP_FAILED', $username, $userId, 'purpose=' . $purpose . ' reason=expired');
        return ['ok' => false, 'msg' => 'This code has expired. Please request a new one.'];
    }
    if ((int) $row['attempts'] >= 3) {
        $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE id = ?')->execute([$row['id']]);
        log_event($pdo, 'OTP_FAILED', $username, $userId, 'purpose=' . $purpose . ' reason=max-attempts');
        return ['ok' => false, 'msg' => 'Too many wrong attempts. Please request a new code.'];
    }
    if (password_verify(trim($code), $row['code_hash'])) {
        $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE id = ?')->execute([$row['id']]);
        return ['ok' => true, 'msg' => 'OK'];
    }

    $pdo->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
    log_event($pdo, 'OTP_FAILED', $username, $userId, 'purpose=' . $purpose . ' reason=wrong');
    return ['ok' => false, 'msg' => 'The code is incorrect.'];
}

/* ------------------------------------------------------- otp resend rules */

/**
 * Handout 6.2: 60 seconds between sends and at most 3 resends per 15 minutes.
 * Returns how long the user must still wait and how many resends are left.
 */
function otp_resend_state(): array
{
    $now = time();
    $window = (int) ($_SESSION['otp_resend_window'] ?? 0);
    if ($window === 0 || $now - $window >= 900) {
        $_SESSION['otp_resend_window'] = $now;
        $_SESSION['otp_resend_count'] = 0;
    }

    return [
        'wait' => max(0, 60 - ($now - (int) ($_SESSION['otp_last_sent'] ?? 0))),
        'left' => max(0, 3 - (int) ($_SESSION['otp_resend_count'] ?? 0)),
    ];
}

/** The first code of a flow: fresh timer, nothing counted as a resend yet. */
function otp_resend_reset(): void
{
    $_SESSION['otp_last_sent'] = time();
    $_SESSION['otp_resend_count'] = 0;
    $_SESSION['otp_resend_window'] = time();
}

/** A resent code: restarts the 60 second wait and spends one of the three. */
function otp_resend_mark(): void
{
    if (empty($_SESSION['otp_resend_window'])) {
        $_SESSION['otp_resend_window'] = time();
    }
    $_SESSION['otp_last_sent'] = time();
    $_SESSION['otp_resend_count'] = (int) ($_SESSION['otp_resend_count'] ?? 0) + 1;
}

function otp_resend_clear(): void
{
    unset($_SESSION['otp_last_sent'], $_SESSION['otp_resend_count'], $_SESSION['otp_resend_window']);
}

/* ------------------------------------------------------- IP slow-down */

function ip_is_blocked(PDO $pdo, string $ip): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM ip_blocks WHERE ip_address = ? AND blocked_until > NOW() LIMIT 1');
    $stmt->execute([$ip]);
    return (bool) $stmt->fetchColumn();
}

function ip_record_failure(PDO $pdo, string $ip): void
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND ip_address = ? AND created_at >= (NOW() - INTERVAL 10 MINUTE)"
    );
    $stmt->execute([$ip]);
    $failures = (int) $stmt->fetchColumn();

    if ($failures >= IP_BLOCK_THRESHOLD) {
        $pdo->prepare(
            "INSERT INTO ip_blocks (ip_address, reason, blocked_until)
             VALUES (?, 'Too many failures in 10 minutes', DATE_ADD(NOW(), INTERVAL 10 MINUTE))"
        )->execute([$ip]);
        log_event($pdo, 'IP_BLOCKED', '', null, 'ip=' . $ip . ' failures=' . $failures);
    }
}

/* --------------------------------------------------------------- lockout */

function lockout_remaining_seconds(array $user): int
{
    if (empty($user['lockout_until'])) {
        return 0;
    }
    $remaining = strtotime($user['lockout_until']) - time();
    return $remaining > 0 ? $remaining : 0;
}

function apply_lockout(PDO $pdo, array $user): ?int
{
    $failures = (int) $user['failed_logins'];
    if ($failures <= 0 || $failures % 3 !== 0) {
        return null;
    }

    $tier = min(3, intdiv($failures, 3));
    $seconds = [1 => LOCKOUT_TIER_1, 2 => LOCKOUT_TIER_2, 3 => LOCKOUT_TIER_3][$tier];
    $until = date('Y-m-d H:i:s', time() + $seconds);

    $pdo->prepare('UPDATE users SET lockout_until = ? WHERE registration_id = ?')
        ->execute([$until, $user['registration_id']]);

    // Tiers 1-3 are reached at failures 3, 6 and 9. Later failures keep the
    // account in Tier 3, but 9.1 says the owner is warned once per tier, never
    // once per attempt, so only the first arrival at each tier logs and mails.
    if ($failures <= 9) {
        log_event($pdo, 'LOCKOUT_TIER_' . $tier, $user['username'], $user['registration_id'], 'seconds=' . $seconds);
        send_alert_email($pdo, $user, 'Failed sign-in attempts on your account', $failures);
    }

    return $seconds;
}

function reset_lockout(PDO $pdo, string $userId): void
{
    $pdo->prepare('UPDATE users SET failed_logins = 0, lockout_until = NULL WHERE registration_id = ?')
        ->execute([$userId]);
}

function send_alert_email(PDO $pdo, array $user, string $subject, int $attempts): void
{
    $email = $user['email'] ?? '';
    if ($email === '') {
        return;
    }
    $body = "{$subject}\n\n"
          . "Account: {$user['username']}\n"
          . "Failed attempts: {$attempts}\n"
          . 'Time: ' . date('Y-m-d g:i A') . " PHT\n"
          . 'IP address: ' . client_ip() . "\n"
          . 'Browser: ' . ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown') . "\n\n"
          . "If this was not you, reset your password now:\n"
          . app_url('auth/forgot_password.php') . "\n\n"
          . 'Never reply to this message; it was sent by the court reservation system.';
    send_app_mail($email, APP_NAME . ' - ' . $subject, $body);
    log_event($pdo, 'ALERT_EMAIL_SENT', $user['username'], $user['registration_id'], $subject);
}

/* ------------------------------------------------------------- strength */

function password_strength(string $password): string
{
    $length = strlen($password);
    $classes = 0;
    if (preg_match('/[a-z]/', $password)) {
        $classes++;
    }
    if (preg_match('/[A-Z]/', $password)) {
        $classes++;
    }
    if (preg_match('/[0-9]/', $password)) {
        $classes++;
    }
    if (preg_match('/[^A-Za-z0-9]/', $password)) {
        $classes++;
    }

    if ($length >= MIN_PASSWORD_LENGTH + 4 && $classes >= 3) {
        return 'Strong';
    }
    if ($length >= MIN_PASSWORD_LENGTH && $classes >= 2) {
        return 'Medium';
    }
    return 'Weak';
}

/* -------------------------------------------------------------- CAPTCHA */

/*
 * Section 07 of the handout: a 5-6 character code, drawn as a distorted
 * image, kept in the session and compared case-insensitively.
 * auth/captcha_image.php draws the picture; captcha_verify() throws the code
 * away after one use so it cannot be replayed.
 */

function captcha_new_code(): string
{
    // No 0/O/1/I - too easy to misread on a noisy image.
    $pool = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $length = random_int(5, 6);
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $pool[random_int(0, strlen($pool) - 1)];
    }
    $_SESSION['captcha_answer'] = $code;
    return $code;
}

function captcha_verify(?string $answer): bool
{
    $given = strtoupper(trim((string) $answer));
    $ok = !empty($_SESSION['captcha_answer'])
        && hash_equals($_SESSION['captcha_answer'], $given);
    unset($_SESSION['captcha_answer']);
    return $ok;
}

/* ---------------------------------------------------- access control */

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ../auth/login.php');
        exit;
    }
}

function require_admin(PDO $pdo): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ../auth/login.php');
        exit;
    }
    if (($_SESSION['role'] ?? '') !== 'admin') {
        log_event($pdo, 'ADMIN_ACCESS_DENIED', $_SESSION['username'] ?? '', $_SESSION['user_id'] ?? null, 'admin area');
        http_response_code(403);
        exit('Access denied');
    }
}
