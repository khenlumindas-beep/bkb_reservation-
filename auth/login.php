<?php
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/validation.php';
app_session_start();
send_security_headers();

$error = '';
$info = take_flash('success');
if ($info === null) {
    $info = take_flash('info');
}
$step = 'credentials';
$lock_remaining = 0;
$show_forgot = false;

$pending = $_SESSION['pending_login_id'] ?? null;
if ($pending && (time() - (int) ($_SESSION['pending_login_at'] ?? 0)) > 600) {
    unset($_SESSION['pending_login_id'], $_SESSION['pending_login_at'], $_SESSION['pending_login_username']);
    $pending = null;
    $info = 'Your log-in code expired. Please start again.';
}
if ($pending) {
    $step = 'otp';
}

$fail_count = (int) ($_SESSION['login_fail_count'] ?? 0);
$show_forgot = $fail_count >= FORGOT_AFTER_FAILURES;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', '', null, 'login form');
        $error = 'Your session expired. Please try again.';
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
                    $error = 'Invalid username or password.';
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
                            $error = 'Too many failed attempts. Please wait ' . $seconds . ' seconds.';
                        } else {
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

$page_title = 'Log in - ' . APP_NAME;
// Header, panel and footer share one screen; see body.page-fit in style.css
$body_class = 'page-fit';
include __DIR__ . '/../includes/header.php';
?>

<main class="auth-shell">
    <div class="auth-main">
            <h1 class="auth-heading"><?php echo $step === 'otp' ? 'Check your email' : 'Welcome back'; ?></h1>
            <p class="form-subtitle">
                <?php echo $step === 'otp'
                    ? 'Enter the 6-digit code we sent to finish logging in.'
                    : 'Log in to reserve your court.'; ?>
            </p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?php echo esc($error); ?></div>
            <?php endif; ?>
            <?php if ($info): ?>
                <div class="alert alert-success"><?php echo esc($info); ?></div>
            <?php endif; ?>

            <?php if ($step === 'otp'): ?>
                <form method="post" action="login.php">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="otp">
                    <div class="field">
                        <label class="field-label" for="otp">Verification code</label>
                        <div class="field-input-wrap">
                            <input class="field-input otp-input" type="text" id="otp" name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-login">Verify and log in</button>
                </form>
                <form method="post" action="login.php" class="form-links">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="resend">
                    <?php $resend_gate = otp_resend_state(); ?>
                    <button type="submit" class="resend-link" data-resend
                            data-wait="<?php echo $resend_gate['wait']; ?>" data-resend-label="Resend code"
                            <?php echo $resend_gate['left'] <= 0 ? 'disabled' : ''; ?>>Resend code</button>
                </form>
                <p class="form-note">The code expires in <?php echo OTP_EXPIRY_MINUTES; ?> minutes. One resend every minute, up to three per 15 minutes.</p>
            <?php else: ?>
                <?php if ($lock_remaining > 0): ?>
                    <div class="alert alert-error" id="lockBanner" data-seconds="<?php echo (int) $lock_remaining; ?>">
                        Too many failed attempts. Try again in <strong><span id="lockCountdown"><?php echo (int) $lock_remaining; ?></span>s</strong>.
                    </div>
                <?php endif; ?>
                <form method="post" action="login.php" id="loginForm" data-lock="<?php echo (int) $lock_remaining; ?>" novalidate>
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="credentials">
                    <div class="field">
                        <label class="field-label" for="username">Username</label>
                        <div class="field-input-wrap">
                            <input class="field-input" type="text" id="username" name="username" maxlength="<?php echo MAX_USERNAME_LENGTH; ?>" autocomplete="username" required>
                        </div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="password">Password</label>
                        <div class="field-input-wrap">
                            <input class="field-input" type="password" id="password" name="password" autocomplete="current-password" required>
                            <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="field">
                        <label class="field-label" for="captcha">CAPTCHA</label>
                        <div class="captcha-row">
                            <img src="<?php echo $base; ?>/auth/captcha_image.php?t=<?php echo uniqid(); ?>"
                                 alt="CAPTCHA image" class="captcha-img" data-captcha>
                            <button type="button" class="captcha-refresh" data-captcha-refresh>New code</button>
                        </div>
                        <div class="field-input-wrap">
                            <input class="field-input" type="text" id="captcha" name="captcha" maxlength="6"
                                   autocomplete="off" autocapitalize="characters" spellcheck="false"
                                   placeholder="Type the characters shown" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-login">Continue</button>
                </form>
                <?php if ($show_forgot): ?>
                    <div class="form-links"><a href="forgot_password.php">Forgot Password? Reset Here</a></div>
                <?php endif; ?>
                <div class="form-footer">No account? <a href="register.php">Register here</a></div>
            <?php endif; ?>
    </div>
    <aside class="auth-aside" aria-hidden="true">
        <div class="auth-aside-text">
            <strong>Reserve your court.</strong>
            <span>Verified accounts. Confirmed slots. No double bookings.</span>
        </div>
    </aside>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
