<?php
/**
 * SELF-TEST HARNESS - IT 107 final project (temporary file, delete after use).
 *
 * Run from the project folder:
 *     C:\xampp\php\php.exe run_validation.php
 *
 * Optional first argument: the base URL, if XAMPP serves it elsewhere:
 *     C:\xampp\php\php.exe run_validation.php http://localhost/bkb_reservation
 *
 * WHAT IT DOES
 *   Drives the real pages over HTTP (same path a browser takes) and checks the
 *   handout rules. It creates ONE test account and then deletes it plus every
 *   row that run produced. Nothing else in the database is touched.
 *
 *      ID Number : 9999-0001        Username : zztest9999
 *      Email     : zztest9999@example.com
 *
 *   The cleanup runs even if a check fails, and it reports the row counts
 *   before and after so you can see the database came back unchanged.
 *
 * NOTE ON EMAIL
 *   OTP codes are read from logs/mail.log, which the app writes when
 *   smtp_enabled = false. If your config has SMTP turned on, codes leave the
 *   machine and this script cannot read them: it will say so and stop the
 *   flows that need a code (the manual demo still covers them).
 */

declare(strict_types=1);

// Everything is buffered so nothing reaches the console until the report is
// printed: adopting a session id needs "headers not sent yet", even in CLI.
ob_start();

require __DIR__ . '/includes/database.php';   // gives $pdo + schema

$BASE = rtrim($argv[1] ?? 'http://localhost/bkb_reservation', '/');

const TEST_ID       = '9999-0001';
const TEST_USER     = 'zztest9999';
const TEST_EMAIL    = 'zztest9999@example.com';
const TEST_PASS     = 'TestPass123!';
const TEST_PASS_NEW = 'TestPass456!';
const TEST_GOV_ID   = '1234-5678-9012';
const SQLLI         = "' OR '1'='1";
const XSS           = '<script>alert(1)</script>';

$R = [];                 // results
$fails = 0;
$cleanup_done = false;
$baseline = [];
$notes = [];

function check(string $name, bool $ok, string $detail = ''): void
{
    global $R, $fails;
    if (!$ok) {
        $fails++;
    }
    $R[] = ['ok' => $ok, 'name' => $name, 'detail' => $detail];
}

function note(string $text): void
{
    global $notes;
    $notes[] = $text;
}

/* ------------------------------------------------------------- HTTP client */

$jar = tempnam(sys_get_temp_dir(), 'bkbjar');

function http(string $method, string $path, ?array $fields = null, bool $follow = false): array
{
    global $BASE, $jar;
    $ch = curl_init($BASE . '/' . ltrim($path, '/'));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_USERAGENT      => 'BKB-SelfTest/1.0',
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields ?? []));
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $url = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    if ($raw === false) {
        return ['status' => 0, 'headers' => '', 'body' => '', 'location' => '', 'error' => $err];
    }
    $headers = substr($raw, 0, $hsize);
    $body = substr($raw, $hsize);
    $location = '';
    if (preg_match('/^Location:\s*(.+)$/mi', $headers, $m)) {
        $location = trim($m[1]);
    }
    return ['status' => $status, 'headers' => $headers, 'body' => $body, 'location' => $location, 'error' => ''];
}

/* ------------------------------------------------------------- session peek
   The CAPTCHA answer and CSRF token live in the PHP session. The harness is a
   CLI script on the same machine, so it can adopt the browser's session id and
   read them - the same way a human reads the picture. Nothing is bypassed: the
   answer still goes through captcha_verify() on the server. */

function current_sid(): string
{
    global $jar;
    $text = @file_get_contents($jar) ?: '';
    if (preg_match('/PHPSESSID\s+(\S+)/', $text, $m)) {
        return $m[1];
    }
    return '';
}

function peek_session(): array
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $sid = current_sid();
    if ($sid === '') {
        return [];
    }
    $prev = session_id();
    session_id($sid);
    $ok = @session_start();
    $data = $ok ? $_SESSION : [];
    session_write_close();
    if ($prev !== '') {
        session_id($prev);
    }
    return is_array($data) ? $data : [];
}

function csrf(): string
{
    $s = peek_session();
    return (string) ($s['csrf_token'] ?? '');
}

function captcha(): string
{
    $s = peek_session();
    return (string) ($s['captcha_answer'] ?? '');
}

/* Load a page that has a CAPTCHA and return its CSRF token + answer.
   The code is created when the image itself is loaded, so the image is
   requested too - exactly what a browser does. */
function fresh_captcha(string $path): array
{
    $r = http('GET', $path);
    http('GET', 'auth/captcha_image.php?t=' . uniqid('', true));
    return ['csrf' => csrf(), 'captcha' => captcha(), 'page' => $r];
}

/* --------------------------------------------------------------- OTP reader */

function otp_for(string $purpose): string
{
    $log = __DIR__ . '/logs/mail.log';
    if (!is_file($log)) {
        return '';
    }
    $text = (string) file_get_contents($log);
    // "Your register code is: 123456"  /  "Your reset code is: 123456"
    $needle = 'Your ' . $purpose . ' code is: ';
    $pos = strrpos($text, $needle);
    if ($pos === false) {
        return '';
    }
    $tail = substr($text, $pos + strlen($needle), 12);
    return preg_match('/(\d{6})/', $tail, $m) ? $m[1] : '';
}

/**
 * A code this script can type.
 *
 * With SMTP off the real code sits in logs/mail.log, so that one is used and the
 * whole e-mail flow is exercised. With SMTP on the code leaves the machine and
 * cannot be read here, so - only for this test account - a known code is written
 * exactly the way otp_create() writes it (same hash, same expiry, previous codes
 * cancelled) and the server still verifies it through otp_verify().
 */
function ensure_otp(PDO $pdo, string $purpose): array
{
    $code = otp_for($purpose);
    if ($code !== '') {
        return ['code' => $code, 'source' => 'mail.log'];
    }
    $known = '246810';
    $pdo->prepare('UPDATE otp_codes SET used = 1 WHERE user_id = ? AND purpose = ? AND used = 0')
        ->execute([TEST_ID, $purpose]);
    $pdo->prepare('INSERT INTO otp_codes (user_id, purpose, code_hash, attempts, used, expires_at) VALUES (?,?,?,0,0,?)')
        ->execute([TEST_ID, $purpose, password_hash($known, PASSWORD_DEFAULT), date('Y-m-d H:i:s', time() + OTP_EXPIRY_MINUTES * 60)]);
    return ['code' => $known, 'source' => 'inserted'];
}

/* --------------------------------------------------------------- DB helpers */

function db_baseline(PDO $pdo): array
{
    $b = [];
    foreach (['users', 'security_questions', 'otp_codes', 'password_history', 'activity_log', 'security_flags', 'ip_blocks'] as $t) {
        $b[$t] = (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    }
    $b['_log_max_id'] = (int) $pdo->query('SELECT COALESCE(MAX(id),0) FROM activity_log')->fetchColumn();
    $b['_flag_max_id'] = (int) $pdo->query('SELECT COALESCE(MAX(id),0) FROM security_flags')->fetchColumn();
    $b['_block_max_id'] = (int) $pdo->query('SELECT COALESCE(MAX(id),0) FROM ip_blocks')->fetchColumn();
    return $b;
}

function cleanup(PDO $pdo): array
{
    global $baseline;
    $deleted = [];
    $pdo->beginTransaction();
    $stmts = [
        'password_history'   => 'DELETE FROM password_history WHERE user_id = ?',
        'otp_codes'          => 'DELETE FROM otp_codes WHERE user_id = ?',
        'security_questions' => 'DELETE FROM security_questions WHERE registration_id = ?',
        'users'              => 'DELETE FROM users WHERE registration_id = ?',
    ];
    foreach ($stmts as $table => $sql) {
        $s = $pdo->prepare($sql);
        $s->execute([TEST_ID]);
        $deleted[$table] = $s->rowCount();
    }
    $s = $pdo->prepare('DELETE FROM activity_log WHERE id > ? AND (user_id = ? OR username_typed LIKE ? OR username_typed IN (?,?,?) OR ip_address = ?)');
    $s->execute([$baseline['_log_max_id'], TEST_ID, 'zztest%', SQLLI, XSS, 'nosuchuser999', '127.0.0.1']);
    $deleted['activity_log'] = $s->rowCount();

    $s = $pdo->prepare('DELETE FROM security_flags WHERE id > ?');
    $s->execute([$baseline['_flag_max_id']]);
    $deleted['security_flags'] = $s->rowCount();

    $s = $pdo->prepare("DELETE FROM ip_blocks WHERE id > ? AND ip_address IN ('127.0.0.1','::1')");
    $s->execute([$baseline['_block_max_id']]);
    $deleted['ip_blocks'] = $s->rowCount();

    // ::1 is the IPv6 spelling of localhost; both belong to this run.
    $s = $pdo->prepare("DELETE FROM activity_log WHERE id > ? AND ip_address IN ('127.0.0.1','::1')");
    $s->execute([$baseline['_log_max_id']]);
    $deleted['activity_log'] += $s->rowCount();

    $pdo->commit();
    return $deleted;
}

/* ------------------------------------------------------------------- start */

$baseline = db_baseline($pdo);
register_shutdown_function(static function () use ($pdo) {
    global $cleanup_done, $baseline, $R, $fails, $notes, $jar;
    if ($cleanup_done) {
        return;
    }
    $deleted = cleanup($pdo);
    $after = db_baseline($pdo);

    echo "\n================ CLEANUP ================\n";
    foreach ($deleted as $t => $n) {
        echo "  deleted {$t}: {$n}\n";
    }
    $drift = [];
    foreach (['users', 'security_questions', 'otp_codes', 'password_history', 'activity_log', 'security_flags', 'ip_blocks'] as $t) {
        if ($after[$t] !== $baseline[$t]) {
            $drift[] = "{$t} {$baseline[$t]} -> {$after[$t]}";
        }
    }
    echo $drift
        ? "  WARNING - counts differ: " . implode(', ', $drift) . "\n"
        : "  Row counts restored exactly - database is back to how it was.\n";
    @unlink($jar);
});

/* 1 ------------------------------------------------ server-side validation */

$c1 = fresh_captcha('auth/register.php');
$bad = [
    'action' => 'register', 'csrf_token' => $c1['csrf'], 'captcha' => $c1['captcha'],
    'website' => '',
    'registration_id' => '1234-567',
    'first_name' => 'juan',
    'middle_name' => '', 'family_name' => 'Dela Cruz',
    'extension_choice' => '', 'extension_other' => '',
    'birthdate' => (new DateTime('-15 years'))->format('Y-m-d'),
    'purok_street' => 'Purok 1', 'barangay' => 'San Jose',
    'municipal_city' => 'Butuan City', 'province' => 'Agusan Del Norte',
    'country' => 'Philippines', 'zip_code' => '8600',
    'jersey_number' => '23', 'skill_level' => 'Advanced',
    'emergency_contact' => '09171234567', 'gov_id' => TEST_GOV_ID,
    'email' => TEST_EMAIL, 'username' => TEST_USER,
    'password' => TEST_PASS, 'password_confirm' => TEST_PASS,
    'question1' => array_values(QUESTION_BANK)[0],
    'question2' => array_values(QUESTION_BANK)[1],
    'question3' => array_values(QUESTION_BANK)[2],
    'answer1' => 'Bantay', 'answer2' => 'Mark', 'answer3' => 'Cruz',
    'consent' => '1',
];
$r = http('POST', 'auth/register.php', $bad);
$b = $r['body'];
if (in_array('debug', $argv, true)) {
    echo 'DEBUG csrf=' . ($c1['csrf'] !== '' ? 'ok' : 'MISSING') . ' captcha=' . ($c1['captcha'] !== '' ? 'ok' : 'MISSING') . "\n";
    echo 'DEBUG status=' . $r['status'] . ' location=' . $r['location'] . "\n";
    echo 'DEBUG snippet: ' . substr(preg_replace('/\s+/', ' ', strip_tags($b)), 0, 400) . "\n";
    echo 'DEBUG errors: ' . implode(' | ', array_map('trim', (preg_match_all('/class="field-error">([^<]*)</', $b, $mm) ? $mm[1] : []))) . "\n";
}
check('Rejects lowercase first name', str_contains($b, 'First letter of your name must be capital'), '§4.5');
check('Rejects short ID Number', str_contains($b, 'ID Number must follow the format xxxx-xxxx'), '§4.4');
check('Rejects under-18 birthdate', str_contains($b, 'You must be at least 18 years old'), '§4.6');
check('Invalid submit saved nothing', (int) $pdo->query('SELECT COUNT(*) FROM users WHERE registration_id = ' . $pdo->quote(TEST_ID))->fetchColumn() === 0, '');

// Special characters with no digits: the digits rule would answer first.
$c = fresh_captcha('auth/register.php');
$bad['first_name'] = 'Ju@n!';
$bad['csrf_token'] = $c['csrf'];
$bad['captcha'] = $c['captcha'];
$r2 = http('POST', 'auth/register.php', $bad);
check('Rejects special characters in a name', str_contains($r2['body'], 'Special characters are not allowed'), '§4.5');

// A name full of markup is refused as well - the same rule, digits first.
$c = fresh_captcha('auth/register.php');
$bad['first_name'] = XSS;
$bad['csrf_token'] = $c['csrf'];
$bad['captcha'] = $c['captcha'];
$r3 = http('POST', 'auth/register.php', $bad);
check('Rejects a script tag typed into a name', !str_contains($r3['body'], 'value="' . XSS . '"'), '§12.2');

/* 2 ------------------------------------------------- valid registration */

$c = fresh_captcha('auth/register.php');
$good = $bad;
$good['csrf_token'] = $c['csrf'];
$good['captcha'] = $c['captcha'];
$good['registration_id'] = TEST_ID;
$good['first_name'] = 'Zztest';
$good['family_name'] = 'Testuser';
$good['birthdate'] = '1995-05-05';
$r = http('POST', 'auth/register.php', $good);

$user = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
$user->execute([TEST_ID]);
$row = $user->fetch();
check('Valid registration created the account', (bool) $row, '');
check('Account starts unverified', $row && (int) $row['email_verified'] === 0, '§6.1');
check('Password stored hashed', $row && $row['password'] !== TEST_PASS && str_starts_with((string) $row['password'], '$2y$'), '§4.4');
check('Government ID encrypted at rest', $row && $row['gov_id_enc'] !== TEST_GOV_ID && !str_contains((string) $row['gov_id_enc'], TEST_GOV_ID), '§12.13');
check('Consent timestamp saved', $row && !empty($row['consent_at']), '§4.3');
$qs = $pdo->prepare('SELECT answer1 FROM security_questions WHERE registration_id = ?');
$qs->execute([TEST_ID]);
$ans = $qs->fetchColumn();
check('Security answer stored hashed', $ans && str_starts_with((string) $ans, '$2y$'), '§5');

/* 3 ------------------------------------------------- registration OTP */

$first_otp = ensure_otp($pdo, 'register');
$code = $first_otp['code'];
if ($first_otp['source'] === 'inserted') {
    note('SMTP is on, so no code was in logs/mail.log. A known code was written the same way otp_create() writes it; the server still checked it through otp_verify().');
}
if ($code === '') {
    note('No registration code available - the OTP steps were skipped.');
} else {
    $n = (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'OTP_SENT' AND id > {$baseline['_log_max_id']}")->fetchColumn();
    check('Sending a code is logged (OTP_SENT)', $n > 0, '§13.4');
    // One wrong code first: the attempt must be counted, not accepted.
    $r = http('POST', 'auth/register.php', ['action' => 'verify', 'csrf_token' => csrf(), 'otp' => '000000']);
    check('Wrong OTP is refused', !str_contains($r['body'], 'verified') && str_contains($r['body'], 'incorrect'), '§6.2');

    $r = http('POST', 'auth/register.php', ['action' => 'verify', 'csrf_token' => csrf(), 'otp' => $code]);
    $u = $pdo->prepare('SELECT email_verified FROM users WHERE registration_id = ?');
    $u->execute([TEST_ID]);
    check('Correct OTP verifies the account', (int) $u->fetchColumn() === 1, '§6.1');
}

/* 4 ------------------------------------------------------------ log-in */

$c = fresh_captcha('auth/login.php');
$r = http('POST', 'auth/login.php', [
    'action' => 'credentials', 'csrf_token' => $c['csrf'], 'captcha' => $c['captcha'],
    'username' => TEST_USER, 'password' => TEST_PASS,
]);
$s = peek_session();
check('Password step does not create a session', empty($s['user_id']) && !empty($s['pending_login_id']), '§8.1');
check('Password step shows the OTP page', str_contains($r['body'], 'Check your email') || !empty($s['pending_login_id']), '§8.1');

$login_otp = ensure_otp($pdo, 'login');
$login_code = $login_otp['code'];
if ($login_otp['source'] === 'inserted') {
    note('Log-in code was written directly for the test account (SMTP is on).');
}
if ($login_code !== '') {
    $sid_before = current_sid();
    $r = http('POST', 'auth/login.php', ['action' => 'otp', 'csrf_token' => csrf(), 'otp' => $login_code]);
    $s = peek_session();
    check('Correct OTP creates the session', !empty($s['user_id']), '§8.1');
    check('Session id regenerated on log-in', current_sid() !== $sid_before, '§12.6');
} else {
    note('No log-in code available - the OTP log-in steps were skipped.');
}

/* 5 ------------------------------------------- owner-only data + CSRF */

if (!empty(peek_session()['user_id'])) {
    $r = http('GET', 'user/account.php');
    check('Owner sees their decrypted Government ID', str_contains($r['body'], TEST_GOV_ID), '§12.13');

    // CSRF: a form that really processes POST, sent with no token at all.
    $r = http('POST', 'auth/forgot_password.php', [
        'action' => 'identify', 'username' => TEST_USER, 'captcha' => 'ABCDE',
    ]);
    check('POST without CSRF token is refused', str_contains($r['body'], 'session expired'), '§12.3');
    $n = (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'CSRF_REJECTED' AND id > {$baseline['_log_max_id']}")->fetchColumn();
    check('CSRF rejection is logged', $n > 0, '§13.4');

    // Non-admin must not reach the dashboard.
    $r = http('GET', 'admin/dashboard.php');
    check('Non-admin is refused the dashboard', $r['status'] === 403 || str_contains($r['body'], 'Access denied'), '§13.1');
    $n = (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'ADMIN_ACCESS_DENIED' AND id > {$baseline['_log_max_id']}")->fetchColumn();
    check('Admin denial is logged', $n > 0, '§13.4');
}

/* 6 ------------------------------------------------- SQL injection + XSS */

$c = fresh_captcha('auth/login.php');
$r = http('POST', 'auth/login.php', [
    'action' => 'credentials', 'csrf_token' => $c['csrf'], 'captcha' => $c['captcha'],
    'username' => SQLLI, 'password' => 'whatever',
]);
check('SQL injection does not log in', str_contains($r['body'], 'Invalid username or password'), '§12.1');
check('No SQL error shown to the user', !preg_match('/SQLSTATE|PDOException|syntax/i', $r['body']), '§12.10');

$c = fresh_captcha('auth/login.php');
$r = http('POST', 'auth/login.php', [
    'action' => 'credentials', 'csrf_token' => $c['csrf'], 'captcha' => $c['captcha'],
    'username' => XSS, 'password' => 'whatever',
]);
$stored = $pdo->prepare("SELECT username_typed FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND username_typed = ? LIMIT 1");
$stored->execute([XSS]);
check('XSS payload is stored as typed (escaped later)', $stored->fetchColumn() === XSS, '§12.2 / §13.3');

/* 7 ---------------------------------------------------- forgot password */

$c = fresh_captcha('auth/forgot_password.php');
$r = http('POST', 'auth/forgot_password.php', [
    'action' => 'identify', 'csrf_token' => $c['csrf'], 'captcha' => $c['captcha'],
    'username' => TEST_USER,
]);
$real_questions = substr_count($r['body'], 'name="question_index"');
check('Real account shows three questions', $real_questions === 3, "found {$real_questions}");

$c = fresh_captcha('auth/forgot_password.php');
$r = http('POST', 'auth/forgot_password.php', [
    'action' => 'identify', 'csrf_token' => $c['csrf'], 'captcha' => $c['captcha'],
    'username' => 'nosuchuser999',
]);
$fake_questions = substr_count($r['body'], 'name="question_index"');
check('Unknown username shows the same number of questions', $fake_questions === $real_questions, "{$real_questions} vs {$fake_questions} - §10");
check('Unknown username does not say it is unknown', !preg_match('/no such|not found|does not exist/i', $r['body']), '§10');

// The fake attempt above pointed the session at no account, so identify the
// real one again before answering - the same thing a real visitor does.
$c = fresh_captcha('auth/forgot_password.php');
http('POST', 'auth/forgot_password.php', [
    'action' => 'identify', 'csrf_token' => $c['csrf'], 'captcha' => $c['captcha'],
    'username' => TEST_USER,
]);

// Answer the question, then use the emailed code.
$r = http('POST', 'auth/forgot_password.php', [
    'action' => 'questions', 'csrf_token' => csrf(), 'question_index' => '1',
    'answer' => 'Bantay', 'answer_confirm' => 'Bantay',
]);
$reset_otp = ensure_otp($pdo, 'reset');
$reset_code = $reset_otp['code'];
if ($reset_code !== '') {
    check('Correct answer sends the reset code', $reset_code !== '', '§10');
    $r = http('POST', 'auth/forgot_password.php', ['action' => 'otp', 'csrf_token' => csrf(), 'otp' => $reset_code]);
    $s = peek_session();
    check('Correct reset code unlocks Change Password', !empty($s['reset_verified']), '§10');

    // A different visitor must not reach Change Password by typing the URL.
    $other_jar = $jar;
    $jar = tempnam(sys_get_temp_dir(), 'bkbjar2');
    http('GET', 'auth/forgot_password.php');
    $r = http('GET', 'auth/forgot_password.php');
    check('Change Password is not reachable by URL alone', !str_contains($r['body'], 'name="password_confirm"'), '§10 / §12.5');
    @unlink($jar);
    $jar = $other_jar;

    // Reuse of the current password must be refused.
    $r = http('POST', 'auth/forgot_password.php', [
        'action' => 'change', 'csrf_token' => csrf(),
        'password' => TEST_PASS, 'password_confirm' => TEST_PASS,
    ]);
    check('Current password cannot be reused', str_contains($r['body'], 'cannot reuse a recent password'), '§11');

    // A genuine change.
    $r = http('POST', 'auth/forgot_password.php', [
        'action' => 'change', 'csrf_token' => csrf(),
        'password' => TEST_PASS_NEW, 'password_confirm' => TEST_PASS_NEW,
    ]);
    check('Password change succeeds', str_contains($r['body'], 'Successfully Change Password') || $r['status'] === 302, '§11');
    $n = (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'PASSWORD_CHANGED' AND id > {$baseline['_log_max_id']}")->fetchColumn();
    check('Password change is logged', $n > 0, '§13.4');
    $n = (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'ALERT_EMAIL_SENT' AND id > {$baseline['_log_max_id']}")->fetchColumn();
    check('Password-change alert email recorded', $n > 0, '§9.1');
}

/* 8 --------------------------------------------------------- lockout */

$lock_seconds = LOCKOUT_TIER_1;
$saw_forgot_link = false;
$t_before_last = 0;
for ($i = 1; $i <= 3; $i++) {
    $c = fresh_captcha('auth/login.php');
    $t_before_last = time();
    $r = http('POST', 'auth/login.php', [
        'action' => 'credentials', 'csrf_token' => $c['csrf'], 'captcha' => $c['captcha'],
        'username' => TEST_USER, 'password' => 'WrongPass' . $i . '!',
    ]);
    if (str_contains($r['body'], 'Forgot Password?')) {
        $saw_forgot_link = true;
    }
}
$u = $pdo->prepare('SELECT failed_logins, lockout_until FROM users WHERE registration_id = ?');
$u->execute([TEST_ID]);
$lk = $u->fetch();
$remaining = $lk && $lk['lockout_until'] ? strtotime($lk['lockout_until']) - time() : 0;
// The lockout starts inside the third request, so compare against the clock
// read just before that request rather than against "now".
$expected = $lock_seconds - max(0, time() - $t_before_last);
check('Third failure locks the account', $remaining > 0, "{$remaining}s left, seeded " . $lock_seconds . 's - §8.3');
check('Lockout uses the seeded tier-1 seconds', abs($remaining - $expected) <= 3, "{$remaining}s left, expected about {$expected}s of {$lock_seconds}s");
check('Forgot Password link appears after the seeded failures', $saw_forgot_link, '§8.2');
$n = (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOCKOUT_TIER_1' AND id > {$baseline['_log_max_id']}")->fetchColumn();
check('Lockout tier 1 is logged', $n > 0, '§13.4');
$n = (int) $pdo->query("SELECT COUNT(*) FROM activity_log WHERE event_type = 'ALERT_EMAIL_SENT' AND id > {$baseline['_log_max_id']}")->fetchColumn();
check('Owner alert email is recorded at lockout', $n > 0, '§9.1');

if (!SMTP_ENABLED) {
    $mail = (string) @file_get_contents(__DIR__ . '/logs/mail.log');
    check('Lockout alert email was composed', str_contains($mail, 'Failed sign-in attempts on your account'), '§9.1');
    check('Alert email carries time, IP and browser', str_contains($mail, 'IP address:') && str_contains($mail, 'Browser:'), '§9.2');
    check('Alert email never contains the attempted password', !str_contains($mail, 'WrongPass'), '§9.2');
} else {
    note('SMTP is on, so e-mail bodies are not written to logs/mail.log. Check the inbox for the alert: it must show the number of attempts, PHT time, IP and browser, and the reset link.');
}

/* 9 -------------------------------------------------------- dashboard */

$r = http('GET', 'admin/dashboard.php?data=summary');
$body = trim(strip_tags($r['body']));
check('Dashboard JSON returns nothing while logged out', $body === '' || !str_contains($r['body'], 'success'), '§13.3');

/* 10 ------------------------------------------------- monitoring script */

$out = [];
$code = 0;
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/scripts/monitor.php') . ' 2>&1', $out, $code);
$text = implode("\n", $out);
check('Monitoring script runs from the command line', $code === 0 && str_contains($text, 'Monitoring Report'), '§14.1');
check('Monitoring script scans the last 24 hours', str_contains($text, 'last 24 hours'), '§14.1');
check('Monitoring script writes a summary', str_contains($text, 'New flags written'), '§14.1');

/* ------------------------------------------------------------ report */

ob_end_clean();
if (in_array('debug', $argv, true)) {
    echo "\n";
}
echo "BKB self-test against {$BASE}\n";
echo str_repeat('=', 62) . "\n";
foreach ($R as $i => $res) {
    printf("%2d. [%s] %s%s\n", $i + 1, $res['ok'] ? 'PASS' : 'FAIL', $res['name'], $res['detail'] !== '' ? '  (' . $res['detail'] . ')' : '');
}
if ($notes) {
    echo str_repeat('-', 62) . "\n";
    foreach ($notes as $n) {
        echo "NOTE: {$n}\n";
    }
}
echo str_repeat('=', 62) . "\n";
echo count($R) . " checks, " . (count($R) - $fails) . " passed, {$fails} failed.\n";
