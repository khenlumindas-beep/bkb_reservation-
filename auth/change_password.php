<?php
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/validation.php';
app_session_start();
send_security_headers();

$reset_user = $_SESSION['reset_verified'] ?? null;
$reset_at = (int) ($_SESSION['reset_verified_at'] ?? 0);
if ($reset_user && (time() - $reset_at) > 600) {
    unset($_SESSION['reset_verified'], $_SESSION['reset_verified_at']);
    $reset_user = null;
}
$is_reset = $reset_user !== null;
$user_id = $reset_user;

if (!$user_id) {
    log_event($pdo, 'RESET_REQUESTED', '', null, 'change-password opened without verification');
    http_response_code(403);
    $page_css = '';
    $page_title = 'Access denied - ' . APP_NAME;
    include __DIR__ . '/../includes/header.php';
    ?>
    <main class="auth-shell">
        <div class="auth-main">
            <h1 class="auth-heading">Access denied</h1>
            <p class="form-subtitle">You must complete Forgot Password before you can change your password.</p>
            <a class="btn" href="forgot_password.php">Start Forgot Password</a>
        </div>
    </main>
    <?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    unset($_SESSION['reset_verified'], $_SESSION['reset_verified_at']);
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', $user['username'], $user_id, 'change password');
        $error = 'Your session expired. Please try again.';
    } else {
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
                $stmt->execute([$user_id]);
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
                $pdo->prepare('UPDATE users SET password = ? WHERE registration_id = ?')->execute([$hash, $user_id]);
                $pdo->prepare('INSERT INTO password_history (user_id, password_hash) VALUES (?, ?)')->execute([$user_id, $hash]);

                $stmt = $pdo->prepare('SELECT id FROM password_history WHERE user_id = ? ORDER BY id DESC');
                $stmt->execute([$user_id]);
                $ids = array_column($stmt->fetchAll(), 'id');
                foreach (array_slice($ids, 3) as $old_id) {
                    $pdo->prepare('DELETE FROM password_history WHERE id = ?')->execute([$old_id]);
                }

                send_alert_email($pdo, $user, 'Your password was changed', 0);
                log_event($pdo, 'PASSWORD_CHANGED', $user['username'], $user_id);

                unset($_SESSION['reset_verified'], $_SESSION['reset_verified_at']);

                set_flash('success', 'Successfully Change Password. You can log in now.');
                header('Location: login.php');
                exit;
            }
        }
    }
}

$page_css = '';
$page_title = 'Change Password - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>
<main class="auth-shell">
    <div class="auth-main">
    <h1 class="auth-heading">Change Password</h1>

    <?php if ($error !== ''): ?>
        <div class="card alert-card alert-card-error"><p><?php echo esc($error); ?></p></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="card alert-card alert-card-success"><p><?php echo esc($success); ?></p></div>
    <?php endif; ?>

    <section class="card">
        <p class="form-subtitle">Choose a new password. Weak passwords are not accepted.</p>
        <form method="post" action="change_password.php" novalidate>
            <?php echo csrf_field(); ?>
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
        <p class="form-note form-note-center"><a class="link-primary" href="login.php">Cancel</a></p>
    </section>
    </div>
    <aside class="auth-aside" aria-hidden="true">
        <div class="auth-aside-text">
            <strong>Set a strong password.</strong>
            <span>Pick something long and unique. Reusing a recent password is blocked.</span>
        </div>
    </aside>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
