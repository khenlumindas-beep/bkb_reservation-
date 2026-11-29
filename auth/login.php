<?php
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/validation.php';
app_session_start();
send_security_headers();

$error = '';

// "End session" and the idle timeout both land here, so the visitor is told
// plainly that the session was closed instead of just seeing the form again.
// The message is stored as a one-use flash and the query string is dropped, so
// refreshing the page does not bring it back.
if (isset($_GET['ended']) && empty($_SESSION['user_id'])) {
    if (empty($_SESSION['flash_info']) && empty($_SESSION['flash_success'])) {
        $_SESSION['flash_info'] = 'Your session has ended. Please log in again.';
    }
    // The session-ended message gets a longer life on the log-in screen:
    // it stays ten seconds even if the visitor moves the mouse or clicks.
    $_SESSION['ended_notice_stay'] = true;
    header('Location: login.php');
    exit;
}

$info = take_flash('success');
if ($info === null) {
    $info = take_flash('info');
}
$notice_stay = !empty($_SESSION['ended_notice_stay']);
unset($_SESSION['ended_notice_stay']);
$step = 'credentials';
$lock_remaining = 0;
$show_forgot = false;

$pending = $_SESSION['pending_login_id'] ?? null;
$remembered_username = trim((string) ($_POST['username'] ?? ($_COOKIE['bkb_remember_username'] ?? '')));
if ($pending && (time() - (int) ($_SESSION['pending_login_at'] ?? 0)) > 600) {
    unset($_SESSION['pending_login_id'], $_SESSION['pending_login_at'], $_SESSION['pending_login_username']);
    $pending = null;
    $info = 'Your log-in code expired. Please start again.';
}
if ($pending) {
    $step = 'otp';
}

$fail_count = (int) ($_SESSION['login_fail_count'] ?? 0);
// The reset link is part of an attempt, not of the page: a fresh load (or a
// refresh) shows only "Remember username", and the link appears with the
// message that says the attempt went wrong. The POST branches below set it.
$show_forgot = false;
$pw_dots = 0;   // filled attempt dots on the "Wrong password" banner
$pw_left = 0;   // attempts left before the 15-second lock
$pw_show = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', '', null, 'login form');
        // A stale page is simply re-shown with a fresh token: the visitor never
        // gets a "session expired" alert pinned above the form.
        $error = '';
    } else {
        $action = $_POST['action'] ?? 'credentials';

        if ($action === 'otp' && $pending) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
            $stmt->execute([$pending]);
            $user = $stmt->fetch();

            if (!$user) {
                unset($_SESSION['pending_login_id']);
                $pending = null;
                $step = 'credentials';
                $error = 'Please log in again.';
            } else {
                $result = otp_verify($pdo, $pending, $user['username'], 'login', trim($_POST['otp'] ?? ''));
                if ($result['ok']) {
                    reset_lockout($pdo, $pending);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['registration_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'] ?? 'user';
                    $_SESSION['full_name'] = trim($user['first_name'] . ' ' . $user['family_name']);
                    $_SESSION['last_activity'] = time();
                    unset(
                        $_SESSION['pending_login_id'], $_SESSION['pending_login_at'], $_SESSION['pending_login_username'],
                        $_SESSION['login_fail_count'], $_SESSION['lock_until'], $_SESSION['otp_last_sent'], $_SESSION['otp_resend_count']
                    );
                    $pdo->prepare('UPDATE users SET last_login = NOW() WHERE registration_id = ?')->execute([$pending]);
                    log_event($pdo, 'LOGIN_SUCCESS', $user['username'], $pending);

                    // "Remember username" only stores the name for next time; it
                    // never creates a persistent signed-in session.
                    if (!empty($_SESSION['pending_remember'])) {
                        setcookie('bkb_remember_username', $user['username'], [
                            'expires'  => time() + (30 * 24 * 60 * 60),
                            'path'     => '/',
                            'httponly' => true,
                            'samesite' => 'Lax',
                        ]);
                    } else {
                        setcookie('bkb_remember_username', '', [
                            'expires'  => time() - 3600,
                            'path'     => '/',
                            'httponly' => true,
                            'samesite' => 'Lax',
                        ]);
                    }
                    unset($_SESSION['pending_remember']);

                    // Figure 1 ends at the dashboard: admins go straight there.
                    header('Location: ' . ($_SESSION['role'] === 'admin' ? '../admin/dashboard.php' : '../index.php'));
                    exit;
                }
                $error = $result['msg'];
                $step = 'otp';
            }
        } elseif ($action === 'resend' && $pending) {
            $gate = otp_resend_state();
            if ($gate['wait'] > 0) {
                $info = 'Please wait ' . $gate['wait'] . ' seconds before resending.';
            } elseif ($gate['left'] <= 0) {
                $info = 'You have reached the resend limit. Try again in 15 minutes.';
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
                $stmt->execute([$pending]);
                $user = $stmt->fetch();
                if ($user) {
                    otp_create($pdo, $pending, $user['username'], 'login', $user['email']);
                    otp_resend_mark();
                    $info = 'A new code was sent to your email.';
                }
            }
            $step = 'otp';
        } else {
            /* ------------------------------------------------ credentials -- */
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (!captcha_verify($_POST['captcha'] ?? '')) {
                log_event($pdo, 'CAPTCHA_FAILED', $username, null, 'login');
                $error = 'Please solve the CAPTCHA correctly.';
            } elseif (ip_is_blocked($pdo, client_ip())) {
                $error = 'Too many failed attempts from your network. Please try again later.';
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                if (!$user) {
                    log_event($pdo, 'LOGIN_FAILED', $username, null);
                    ip_record_failure($pdo, client_ip());
                    $_SESSION['login_fail_count'] = ++$fail_count;
                    $show_forgot = $fail_count >= FORGOT_AFTER_FAILURES;
                    $error = 'Invalid username or password. Failed attempt #' . $fail_count . '.';
                } else {
                    $remaining = lockout_remaining_seconds($user);
                    if ($remaining > 0) {
                        $lock_remaining = $remaining;
                        $_SESSION['lock_until'] = time() + $remaining;
                        $error = 'Too many failed attempts. Please wait ' . $remaining . ' seconds.';
                    } elseif (!password_verify($password, $user['password'])) {
                        $pdo->prepare('UPDATE users SET failed_logins = failed_logins + 1 WHERE registration_id = ?')
                            ->execute([$user['registration_id']]);
                        log_event($pdo, 'LOGIN_FAILED', $username, $user['registration_id']);
                        ip_record_failure($pdo, client_ip());
                        $_SESSION['login_fail_count'] = ++$fail_count;
                        $show_forgot = $fail_count >= FORGOT_AFTER_FAILURES;

                        $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
                        $stmt->execute([$user['registration_id']]);
                        $fresh = $stmt->fetch();
                        $seconds = apply_lockout($pdo, $fresh);
                        if ($seconds !== null) {
                            $lock_remaining = $seconds;
                            $_SESSION['lock_until'] = time() + $seconds;
                            $show_forgot = true;
                            $error = 'Too many failed attempts (' . (int) $fresh['failed_logins'] . '). This account is locked for ' . $seconds . ' seconds.';
                        } else {
                            // The top notice stays plain; the attempt banner
                            // below it shows the dots and how many tries are
                            // left before the 15-second lock.
                            $attempts = (int) $fresh['failed_logins'];
                            $pw_dots = (($attempts - 1) % 3) + 1;
                            $pw_left = 3 - $pw_dots;
                            $pw_show = true;
                            $error = 'Invalid username or password.';
                        }
                    } elseif (empty($user['email_verified'])) {
                        $error = 'Please verify your email address before logging in.';
                    } else {
                        otp_create($pdo, $user['registration_id'], $user['username'], 'login', $user['email']);
                        $_SESSION['pending_login_id'] = $user['registration_id'];
                        $_SESSION['pending_login_at'] = time();
                        $_SESSION['pending_login_username'] = $user['username'];
                        otp_resend_reset();
                        $pending = $user['registration_id'];
                        $_SESSION['pending_remember'] = !empty($_POST['remember_me']);
                        $info = 'A 6-digit code was sent to your email. It expires in ' . OTP_EXPIRY_MINUTES . ' minutes.';
                        $step = 'otp';
                    }
                }
            }
        }
    }
}

if (isset($_GET['resend']) && $pending) {
    $gate = otp_resend_state();
    if ($gate['wait'] > 0) {
        $info = 'Please wait ' . $gate['wait'] . ' seconds before resending.';
    } elseif ($gate['left'] <= 0) {
        $info = 'You have reached the resend limit. Try again in 15 minutes.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
        $stmt->execute([$pending]);
        $user = $stmt->fetch();
        if ($user) {
            otp_create($pdo, $pending, $user['username'], 'login', $user['email']);
            otp_resend_mark();
            $info = 'A new code was sent to your email.';
        }
    }
    $step = 'otp';
}

if ($step === 'otp' && !$pending) {
    $step = 'credentials';
}
if ($step === 'credentials') {
    $lock_remaining = max($lock_remaining, max(0, (int) ($_SESSION['lock_until'] ?? 0) - time()));
    if ($lock_remaining > 0 && $error === '') {
        $error = 'Too many failed attempts. Please wait ' . $lock_remaining . ' seconds.';
    }
}
// While the account is locked the form is printed dead: the button and every
// field carry disabled, so the lock holds even before security.js runs.
$locked = $lock_remaining > 0;
$lock_attr = $locked ? ' disabled' : '';

$page_title = 'Log in - ' . APP_NAME;
// Header, panel and footer share one screen; see body.page-fit in style.css
$body_class = 'page-fit login-page-theme';
include __DIR__ . '/../includes/header.php';
?>

<main class="login-stage">
    <section class="login-card login-card-landscape">
        <div class="login-landscape-inner">
            <!-- Left Branding Column in Landscape Card -->
            <div class="login-brand-col">
                <a class="mockup-logo-link" href="<?php echo $base; ?>/index.php" aria-label="Basketball Court Reservation home">
                    <img src="<?php echo $base; ?>/assets/bkb_logo_hd.png" alt="BasketCourt Reservation - Book. Play. Enjoy." class="mockup-logo-img">
                </a>
                <div class="login-brand-tagline">
                    <p class="login-brand-quote">Book. Play. Enjoy.</p>
                    <p class="login-brand-desc">Reserve your court anytime, anywhere. Play your game!</p>
                </div>
                <div class="login-brand-badge" aria-hidden="true">
                    <span class="badge-dot"></span>
                    <span>Official Reservation Portal</span>
                </div>
            </div>

            <!-- Right Form Column in Landscape Card -->
            <div class="login-form-col">
                <?php
                /* Every message is printed in one slot, and the slot sits right
                   under the field it belongs to: the password, or the code.
                   When more than one arrives they take turns inside the same
                   box instead of stacking, so the card keeps its height
                   (assets/security.js). */
                $login_messages = function () use ($error, $pw_show, $pw_dots, $pw_left, $lock_remaining, $info, $notice_stay) {
                    ?>
                    <div class="notice-slot" data-notice-slot>
                        <?php if ($lock_remaining > 0): ?>
                            <?php notice('error', 'Too many failed attempts. Try again in <strong><span id="lockCountdown">' . (int) $lock_remaining . '</span>s</strong>.', [
                                'id'         => 'lockBanner',
                                'raw'        => true,
                                'attributes' => 'data-seconds="' . (int) $lock_remaining . '"'
                                    . ' data-icon-ok="' . esc(notice_icon('success')) . '"',
                            ]); ?>
                        <?php endif; ?>
                        <?php /* One message per attempt: while the attempt banner is
                                 showing, this line would only repeat "invalid password". */ ?>
                        <?php if ($error !== '' && $lock_remaining <= 0 && !$pw_show): ?>
                            <?php notice('error', $error); ?>
                        <?php endif; ?>
                        <?php if ($pw_show): ?>
                            <div class="notice notice-error pw-attempt-banner" role="alert">
                                <span class="notice-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?php echo notice_icon('error'); ?></svg></span>
                                <p class="notice-text">Wrong password.</p>
                                <span class="pw-dots" role="img" aria-label="<?php echo $pw_dots; ?> of 3 attempts used">
                                    <?php for ($dot = 1; $dot <= 3; $dot++): ?><span class="pw-dot<?php echo $dot <= $pw_dots ? ' is-filled' : ''; ?>"></span><?php endfor; ?>
                                </span>
                                <span class="pw-attempt-count"><?php echo $pw_dots; ?> of 3 &middot; <?php echo $pw_left; ?> left</span>
                            </div>
                        <?php endif; ?>
                        <?php if ($info): ?>
                            <?php notice('success', $info, ['attributes' => $notice_stay ? 'data-auto-dismiss="10000"' : '']); ?>
                        <?php endif; ?>
                    </div>
                    <?php
                };
                ?>
                <?php $login_messages(); ?>

                <?php if ($step === 'otp'): ?>
                    <h2 class="otp-heading">Check your email</h2>
                    <p class="login-sub">Enter the 6-digit code we sent to finish logging in.</p>
                    <form method="post" action="login.php">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="otp">
                        <div class="login-field">
                            <label class="login-label" for="otp">Verification code</label>
                            <div class="login-control capsule-control">
                                <span class="login-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                                <input class="field-input capsule-input otp-input" type="text" id="otp" name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
                            </div>
                        </div>
                        <button type="submit" class="login-submit capsule-btn">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="btn-arrow-icon"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                            Verify and log in
                        </button>
                    </form>
                    <form method="post" action="login.php" class="login-resend">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="resend">
                        <?php $resend_gate = otp_resend_state(); ?>
                        <button type="submit" class="resend-link" data-resend
                                data-wait="<?php echo $resend_gate['wait']; ?>" data-resend-label="Resend code"
                                <?php echo $resend_gate['left'] <= 0 ? 'disabled' : ''; ?>>Resend code</button>
                    </form>
                    <p class="login-note">The code expires in <?php echo OTP_EXPIRY_MINUTES; ?> minutes. One resend every minute, up to three per 15 minutes.</p>
                <?php else: ?>
                    <form method="post" action="login.php" id="loginForm" data-lock="<?php echo (int) $lock_remaining; ?>" novalidate>
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="credentials">
                        <div class="login-field">
                            <label class="login-label sr-only" for="username">Username</label>
                            <div class="login-control capsule-control">
                                <span class="login-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.6"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg></span>
                                <input class="field-input capsule-input" type="text" id="username" name="username" maxlength="<?php echo MAX_USERNAME_LENGTH; ?>" autocomplete="username" placeholder="Username" value="<?php echo esc($remembered_username); ?>"<?php echo $lock_attr; ?> required>
                            </div>
                        </div>
                        <div class="login-field">
                            <label class="login-label sr-only" for="password">Password</label>
                            <div class="login-control capsule-control has-toggle">
                                <span class="login-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span>
                                <input class="field-input capsule-input" type="password" id="password" name="password" autocomplete="current-password" placeholder="Password"<?php echo $lock_attr; ?> required>
                                <button type="button" class="toggle-password" data-target="password" aria-label="Show password"<?php echo $lock_attr; ?>>
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="login-field">
                            <label class="login-label sr-only" for="captcha">Security check</label>
                            <div class="captcha-row">
                                <img src="<?php echo $base; ?>/auth/captcha_image.php?t=<?php echo uniqid(); ?>"
                                     alt="CAPTCHA image" class="captcha-img" data-captcha>
                                <button type="button" class="captcha-refresh capsule-refresh" data-captcha-refresh<?php echo $lock_attr; ?>>New code</button>
                            </div>
                            <div class="login-control capsule-control">
                                <span class="login-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v6c0 4 3 7.4 7 9 4-1.6 7-5 7-9V6z"/><path d="m9.5 12 1.8 1.8 3.4-3.6"/></svg></span>
                                <input class="field-input capsule-input" type="text" id="captcha" name="captcha" maxlength="6"
                                       autocomplete="off" autocapitalize="characters" spellcheck="false"
                                       placeholder="Security check"<?php echo $lock_attr; ?> required>
                            </div>
                        </div>

                        <div class="login-options-row">
                            <label class="remember-label">
                                <input type="checkbox" name="remember_me" value="1" class="remember-checkbox"<?php echo $lock_attr; ?> <?php echo (!empty($_COOKIE['bkb_remember_username']) || !empty($_POST['remember_me'])) ? 'checked' : ''; ?>>
                                <span class="remember-text">Remember username</span>
                            </label>
                            <?php if ($show_forgot || $pw_show || $lock_remaining > 0): ?>
                                <a href="forgot_password.php" class="forgot-link">Forgot Password? Reset Here</a>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="login-submit capsule-btn"<?php echo $lock_attr; ?>>
                            Log in
                        </button>
                    </form>
                    <div class="login-divider"><span>or</span></div>
                    <p class="login-foot">No account yet? <a href="register.php">Please register here</a></p>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
