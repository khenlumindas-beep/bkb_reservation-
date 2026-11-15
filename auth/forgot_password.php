<?php
/**
 * Forgot Password - the whole reset flow in one file, one stage at a time:
 *
 *   identify   username + CAPTCHA (an unknown account is never revealed)
 *   questions  one stored security question, with the usual lockout on failure
 *   otp        the 6-digit code emailed to the account
 *   change     the new password, checked against password history
 *
 * $stage lives in the session, so a later step cannot be reached by typing its
 * URL; the last step also requires $_SESSION['reset_verified'].
 */
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/validation.php';

/**
 * The question step always offers three choices. For an unknown username the
 * server shows this fixed set instead of the whole bank, so the number of
 * questions cannot tell an attacker whether the account exists. The keys are
 * the answer slots (1-3) so the form posts the same field names either way.
 */
function reset_decoy_questions(): array
{
    return [1 => SEED_QUESTIONS[0], 2 => SEED_QUESTIONS[1], 3 => SEED_QUESTIONS[2]];
}
app_session_start();
send_security_headers();

$error = '';
$info = take_flash('info');
$stage = $_SESSION['reset_stage'] ?? 'identify';
$reset_id = $_SESSION['reset_id'] ?? null;
$reset_questions = $_SESSION['reset_questions'] ?? reset_decoy_questions();

// The last step needs proof that the emailed code was passed. The proof lives
// in the session (never in a form field), is tied to the account id the server
// verified, and expires after ten minutes.
$reset_user = $_SESSION['reset_verified'] ?? null;
if ($reset_user && (time() - (int) ($_SESSION['reset_verified_at'] ?? 0)) > 600) {
    unset($_SESSION['reset_verified'], $_SESSION['reset_verified_at']);
    $reset_user = null;
}

// Typing this page's URL only ever reaches step one: without the proof the
// change-password form is not offered at all (handout section 10, Figure 1).
if ($stage === 'change' && $reset_user === null) {
    $stage = 'identify';
    $_SESSION['reset_stage'] = 'identify';
}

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
                // An unknown username gets the same fixed three questions, so
                // the page cannot betray that the account does not exist
                // (handout section 10: behave exactly as if it did).
                $reset_questions = reset_decoy_questions();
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
                    } else {
                        // No question row at all: keep the page shape identical.
                        $reset_questions = reset_decoy_questions();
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
                    unset($_SESSION['reset_id'], $_SESSION['reset_questions']);
                    // Step 4 is drawn by this same file, one stage later.
                    $_SESSION['reset_stage'] = 'change';
                    header('Location: forgot_password.php');
                    exit;
                }
                $error = $result['msg'];
                $stage = 'otp';
            }
        } elseif ($action === 'change') {
            // Step 4 runs only with the verified reset from step 3 behind it.
            if ($stage !== 'change' || $reset_user === null) {
                log_event($pdo, 'RESET_REFUSED', '', null, 'change password without a verified reset');
                $stage = 'identify';
                $_SESSION['reset_stage'] = 'identify';
                $error = 'Please start the password reset again.';
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
                $stmt->execute([$reset_user]);
                $user = $stmt->fetch();

                if (!$user) {
                    unset($_SESSION['reset_verified'], $_SESSION['reset_verified_at'], $_SESSION['reset_stage']);
                    header('Location: login.php');
                    exit;
                }

                $new = $_POST['password'] ?? '';
                $confirm = $_POST['password_confirm'] ?? '';

                $error = validate_password($new);
                if ($error === null && $new !== $confirm) {
                    $error = 'Mismatch Password.';
                }

                if ($error === null) {
                    $reused = password_verify($new, $user['password']);
                    if (!$reused) {
                        $stmt = $pdo->prepare('SELECT password_hash FROM password_history WHERE user_id = ? ORDER BY id DESC LIMIT 3');
                        $stmt->execute([$reset_user]);
                        foreach ($stmt->fetchAll() as $row) {
                            if (password_verify($new, $row['password_hash'])) {
                                $reused = true;
                                break;
                            }
                        }
                    }

                    if ($reused) {
                        $error = 'You cannot reuse a recent password.';
                    } else {
                        $hash = password_hash($new, PASSWORD_DEFAULT);
                        $pdo->prepare('UPDATE users SET password = ? WHERE registration_id = ?')->execute([$hash, $reset_user]);
                        $pdo->prepare('INSERT INTO password_history (user_id, password_hash) VALUES (?, ?)')->execute([$reset_user, $hash]);

                        $stmt = $pdo->prepare('SELECT id FROM password_history WHERE user_id = ? ORDER BY id DESC');
                        $stmt->execute([$reset_user]);
                        $ids = array_column($stmt->fetchAll(), 'id');
                        foreach (array_slice($ids, 3) as $old_id) {
                            $pdo->prepare('DELETE FROM password_history WHERE id = ?')->execute([$old_id]);
                        }

                        send_alert_email($pdo, $user, 'Your password was changed', 0);
                        log_event($pdo, 'PASSWORD_CHANGED', $user['username'], $reset_user);

                        // One-use: the proof and the whole flow state go away.
                        unset($_SESSION['reset_verified'], $_SESSION['reset_verified_at'], $_SESSION['reset_stage'],
                            $_SESSION['reset_id'], $_SESSION['reset_questions']);

                        set_flash('success', 'Successfully Change Password. You can log in now.');
                        header('Location: login.php');
                        exit;
                    }
                }
            }
        }
    }
}

$page_css = '';
$page_title = ($stage === 'change' ? 'Change Password' : 'Forgot Password') . ' - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>
<main class="auth-shell">
    <div class="auth-main">
    <h1 class="auth-heading"><?php echo $stage === 'change' ? 'Change Password' : 'Forgot Password'; ?></h1>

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

        <?php elseif ($stage === 'otp'): ?>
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

        <?php else: ?>
            <p class="form-subtitle">Choose a new password. Weak passwords are not accepted.</p>
            <form method="post" action="forgot_password.php" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="change">
                <div class="form-group">
                    <label>Enter Password <span class="required-star">*</span></label>
                    <input type="password" id="password" name="password" data-min="<?php echo MIN_PASSWORD_LENGTH; ?>" required>
                    <div class="strength-meter" id="strengthMeter"></div>
                    <div class="field-hint"><?php echo MIN_PASSWORD_LENGTH; ?>&ndash;64 characters, with letters and numbers.</div>
                </div>
                <div class="form-group">
                    <label>Re-enter Password <span class="required-star">*</span></label>
                    <input type="password" name="password_confirm" required>
                </div>
                <button type="submit" class="btn">Change Password</button>
            </form>
        <?php endif; ?>

        <p class="form-note form-note-center"><a class="link-primary" href="login.php"><?php echo $stage === 'change' ? 'Cancel' : 'Back to log-in'; ?></a></p>
    </section>
    </div>
    <aside class="auth-aside" aria-hidden="true">
        <div class="auth-aside-text">
            <?php if ($stage === 'change'): ?>
                <strong>Set a strong password.</strong>
                <span>Pick something long and unique. Reusing a recent password is blocked.</span>
            <?php else: ?>
                <strong>Get back on the court.</strong>
                <span>Answer your security question and we will verify it is really you.</span>
            <?php endif; ?>
        </div>
    </aside>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
