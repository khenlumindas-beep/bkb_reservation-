<?php
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/validation.php';
app_session_start();
send_security_headers();

$error = '';
$info = take_flash('info');
$stage = $_SESSION['reset_stage'] ?? 'identify';
$reset_id = $_SESSION['reset_id'] ?? null;
$reset_questions = $_SESSION['reset_questions'] ?? QUESTION_BANK;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', '', null, 'forgot password');
        $error = 'Your session expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? 'identify';

        if ($action === 'identify') {
            $username = trim($_POST['username'] ?? '');
            if (!captcha_verify($_POST['captcha'] ?? '')) {
                log_event($pdo, 'CAPTCHA_FAILED', $username, null, 'forgot password');
                $error = 'Please solve the CAPTCHA correctly.';
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                // Never reveal whether the username exists.
                $reset_id = $user['registration_id'] ?? null;
                // Only the questions this account actually stored: one for new
                // accounts, three for anyone who registered before the change.
                $reset_questions = QUESTION_BANK;
                if ($user) {
                    $stmt = $pdo->prepare('SELECT question1, question2, question3 FROM security_questions WHERE registration_id = ?');
                    $stmt->execute([$user['registration_id']]);
                    $row = $stmt->fetch();
                    if ($row) {
                        $stored = [];
                        foreach ([1, 2, 3] as $slot) {
                            if (trim((string) $row['question' . $slot]) !== '') {
                                $stored[$slot] = $row['question' . $slot];
                            }
                        }
                        if ($stored) {
                            $reset_questions = $stored;
                        }
                    }
                }
                $_SESSION['reset_id'] = $reset_id;
                $_SESSION['reset_questions'] = $reset_questions;
                $_SESSION['reset_stage'] = 'questions';
                $stage = 'questions';
            }
        } elseif ($action === 'questions') {
            $index = (int) ($_POST['question_index'] ?? 0);
            $answer = trim($_POST['answer'] ?? '');
            $confirm = trim($_POST['answer_confirm'] ?? '');

            if (!is_array($reset_questions) || !isset($reset_questions[$index])) {
                $error = 'Please choose one of your security questions.';
            } elseif ($answer !== $confirm) {
                $error = 'Answers do not match.';
            } else {
                $user = null;
                if ($reset_id) {
                    $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
                    $stmt->execute([$reset_id]);
                    $user = $stmt->fetch();
                }

                $locked = $user ? lockout_remaining_seconds($user) : 0;
                if ($locked > 0) {
                    $error = 'Too many failed attempts. Please wait ' . $locked . ' seconds.';
                } else {
                    $ok = false;
                    if ($user) {
                        $stmt = $pdo->prepare('SELECT question1, question2, question3, answer1, answer2, answer3 FROM security_questions WHERE registration_id = ?');
                        $stmt->execute([$user['registration_id']]);
                        $row = $stmt->fetch();
                        if ($row) {
                            $hash = $row['answer' . $index];
                            $ok = verify_answer($answer, $hash);
                        }
                    }

                    if (!$ok) {
                        if ($user) {
                            $pdo->prepare('UPDATE users SET failed_logins = failed_logins + 1 WHERE registration_id = ?')
                                ->execute([$user['registration_id']]);
                            log_event($pdo, 'LOGIN_FAILED', $user['username'], $user['registration_id'], 'forgot-password answer');
                            ip_record_failure($pdo, client_ip());
                            $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
                            $stmt->execute([$user['registration_id']]);
                            $fresh = $stmt->fetch();
                            $seconds = apply_lockout($pdo, $fresh);
                            if ($seconds !== null) {
                                $error = 'Too many failed attempts. Please wait ' . $seconds . ' seconds.';
                            }
                        }
                        if ($error === '') {
                            $error = 'The answer is incorrect.';
                        }
                    } else {
                        otp_create($pdo, $user['registration_id'], $user['username'], 'reset', $user['email']);
                        $_SESSION['reset_stage'] = 'otp';
                        otp_resend_reset();
                        $_SESSION['reset_id'] = $user['registration_id'];
                        $reset_id = $user['registration_id'];
                        $stage = 'otp';
                        $info = 'A 6-digit reset code was sent to your email.';
                        log_event($pdo, 'RESET_REQUESTED', $user['username'], $user['registration_id']);
                    }
                }
            }
        } elseif ($action === 'resend' && $stage === 'otp' && $reset_id) {
            $gate = otp_resend_state();
            if ($gate['wait'] > 0) {
                $info = 'Please wait ' . $gate['wait'] . ' seconds before resending.';
            } elseif ($gate['left'] <= 0) {
                $info = 'You have reached the resend limit. Try again in 15 minutes.';
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
                $stmt->execute([$reset_id]);
                $user = $stmt->fetch();
                if ($user) {
                    otp_create($pdo, $reset_id, $user['username'], 'reset', $user['email']);
                    otp_resend_mark();
                    $info = 'A new code was sent to your email.';
                }
            }
            $stage = 'otp';
        } elseif ($action === 'otp' && $stage === 'otp' && $reset_id) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
            $stmt->execute([$reset_id]);
            $user = $stmt->fetch();
            if (!$user) {
                $error = 'Please start the reset again.';
                $stage = 'identify';
                unset($_SESSION['reset_stage'], $_SESSION['reset_id'], $_SESSION['reset_questions']);
            } else {
                $result = otp_verify($pdo, $reset_id, $user['username'], 'reset', trim($_POST['otp'] ?? ''));
                if ($result['ok']) {
                    $_SESSION['reset_verified'] = $reset_id;
                    $_SESSION['reset_verified_at'] = time();
                    otp_resend_clear();
                    unset($_SESSION['reset_stage'], $_SESSION['reset_id'], $_SESSION['reset_questions']);
                    header('Location: change_password.php');
                    exit;
                }
                $error = $result['msg'];
                $stage = 'otp';
            }
        }
    }
}

$page_css = '';
$page_title = 'Forgot Password - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>
<main class="auth-shell">
    <div class="auth-main">
    <h1 class="auth-heading">Forgot Password</h1>

    <?php if ($error !== ''): ?>
        <div class="card alert-card alert-card-error"><p><?php echo esc($error); ?></p></div>
    <?php endif; ?>
    <?php if ($info): ?>
        <div class="card alert-card alert-card-success"><p><?php echo esc($info); ?></p></div>
    <?php endif; ?>

    <section class="card">
        <?php if ($stage === 'identify'): ?>
            <p class="form-subtitle">Enter your username and solve the CAPTCHA.</p>
            <form method="post" action="forgot_password.php" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="identify">
                <div class="form-group">
                    <label>Username <span class="required-star">*</span></label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>CAPTCHA <span class="required-star">*</span></label>
                    <div class="captcha-row">
                        <img src="<?php echo $base; ?>/auth/captcha_image.php?t=<?php echo uniqid(); ?>"
                             alt="CAPTCHA image" class="captcha-img" data-captcha>
                        <button type="button" class="captcha-refresh" data-captcha-refresh>New code</button>
                    </div>
                    <input type="text" name="captcha" maxlength="6" autocomplete="off"
                           autocapitalize="characters" spellcheck="false"
                           placeholder="Type the characters shown" required>
                </div>
                <button type="submit" class="btn">Continue</button>
            </form>

        <?php elseif ($stage === 'questions'): ?>
            <p class="form-subtitle"><?php echo count($reset_questions) === 1 ? 'Answer your security question.' : 'Choose one of your security questions and answer it.'; ?></p>
            <form method="post" action="forgot_password.php" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="questions">
                <?php if (count($reset_questions) === 1): ?>
                    <?php $only = array_key_first($reset_questions); ?>
                    <div class="question-block">
                        <div class="field-label"><?php echo esc($reset_questions[$only]); ?></div>
                        <input type="hidden" name="question_index" value="<?php echo (int) $only; ?>">
                    </div>
                <?php else: ?>
                    <?php $checked = true; foreach ($reset_questions as $slot => $question): ?>
                        <div class="question-block">
                            <label class="check-row">
                                <input type="radio" name="question_index" value="<?php echo (int) $slot; ?>" <?php echo $checked ? 'checked' : ''; ?>>
                                <span><?php echo esc($question); ?></span>
                            </label>
                        </div>
                    <?php $checked = false; endforeach; ?>
                <?php endif; ?>
                <div class="form-group">
                    <label>Your Answer <span class="required-star">*</span></label>
                    <input type="text" name="answer" required>
                </div>
                <div class="form-group">
                    <label>Re-enter Answer <span class="required-star">*</span></label>
                    <input type="text" name="answer_confirm" required>
                </div>
                <button type="submit" class="btn">Verify answer</button>
            </form>

        <?php else: ?>
            <p class="form-subtitle">Enter the 6-digit code sent to your email. It expires in <?php echo OTP_EXPIRY_MINUTES; ?> minutes.</p>
            <form method="post" action="forgot_password.php">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="otp">
                <div class="form-group">
                    <label>Reset code <span class="required-star">*</span></label>
                    <input type="text" name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
                </div>
                <button type="submit" class="btn">Verify code</button>
            </form>
            <form method="post" action="forgot_password.php" class="auth-actions">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="resend">
                <?php $resend_gate = otp_resend_state(); ?>
                <button type="submit" class="btn btn-secondary" data-resend
                        data-wait="<?php echo $resend_gate['wait']; ?>" data-resend-label="Resend code"
                        <?php echo $resend_gate['left'] <= 0 ? 'disabled' : ''; ?>>Resend code</button>
            </form>
            <p class="field-hint">The code expires in <?php echo OTP_EXPIRY_MINUTES; ?> minutes. One resend every minute, up to three per 15 minutes.</p>
        <?php endif; ?>

        <p class="form-note form-note-center"><a class="link-primary" href="login.php">Back to log-in</a></p>
    </section>
    </div>
    <aside class="auth-aside" aria-hidden="true">
        <div class="auth-aside-text">
            <strong>Get back on the court.</strong>
            <span>Answer your security question and we will verify it is really you.</span>
        </div>
    </aside>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
