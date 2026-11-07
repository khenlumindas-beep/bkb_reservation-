<?php
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/validation.php';
app_session_start();
send_security_headers();

// Live username availability (section 4.9). The form asks this same file with
// ?username=..., so there is no second endpoint to keep in sync.
if (isset($_GET['username'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    $candidate = trim((string) $_GET['username']);
    $format_error = validate_username($candidate);

    // Only answer once the format is valid - the format rules are the field's job.
    if ($format_error !== null) {
        echo json_encode(['available' => null, 'message' => $format_error]);
        exit;
    }

    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$candidate]);
    $taken = (bool) $stmt->fetchColumn();

    echo json_encode([
        'available' => !$taken,
        'message'   => $taken ? 'That username is already taken.' : 'Username is available.',
    ]);
    exit;
}

$errors = [];
$values = [];
$answers = [];
$info = take_flash('info');
$pending_id = $_SESSION['pending_verify_id'] ?? null;
$step = $pending_id ? 'verify' : 'form';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', '', null, 'registration form');
        $errors['general'] = 'Your session expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? 'register';

        if ($action === 'verify' && $pending_id) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
            $stmt->execute([$pending_id]);
            $user = $stmt->fetch();

            if (!$user) {
                unset($_SESSION['pending_verify_id']);
                $step = 'form';
            } else {
                $result = otp_verify($pdo, $pending_id, $user['username'], 'register', trim($_POST['otp'] ?? ''));
                if ($result['ok']) {
                    $pdo->prepare('UPDATE users SET email_verified = 1 WHERE registration_id = ?')->execute([$pending_id]);
                    log_event($pdo, 'ACCOUNT_VERIFIED', $user['username'], $pending_id);
                    otp_resend_clear();
                    unset($_SESSION['pending_verify_id'], $_SESSION['pending_verify_email']);
                    set_flash('success', 'Your account is verified. You can log in now.');
                    header('Location: login.php');
                    exit;
                }
                $errors['general'] = $result['msg'];
                $step = 'verify';
            }
        } elseif ($action === 'resend' && $pending_id) {
            $gate = otp_resend_state();
            if ($gate['wait'] > 0) {
                $info = 'Please wait ' . $gate['wait'] . ' seconds before resending.';
            } elseif ($gate['left'] <= 0) {
                $info = 'You have reached the resend limit. Try again in 15 minutes.';
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE registration_id = ?');
                $stmt->execute([$pending_id]);
                $user = $stmt->fetch();
                if ($user) {
                    otp_create($pdo, $pending_id, $user['username'], 'register', $user['email']);
                    otp_resend_mark();
                    $info = 'A new code was sent to your email.';
                }
            }
            $step = 'verify';
        } else {
            /* ------------------------------------------------ register ---- */
            $values = [
                'registration_id'  => trim($_POST['registration_id'] ?? ''),
                'first_name'       => trim($_POST['first_name'] ?? ''),
                'middle_name'      => trim($_POST['middle_name'] ?? ''),
                'family_name'      => trim($_POST['family_name'] ?? ''),
                'extension_choice' => trim($_POST['extension_choice'] ?? ''),
                'extension_other'  => trim($_POST['extension_other'] ?? ''),
                'birthdate'        => trim($_POST['birthdate'] ?? ''),
                'purok_street'     => trim($_POST['purok_street'] ?? ''),
                'barangay'         => trim($_POST['barangay'] ?? ''),
                'municipal_city'   => trim($_POST['municipal_city'] ?? ''),
                'province'         => trim($_POST['province'] ?? ''),
                'country'          => trim($_POST['country'] ?? ''),
                'zip_code'         => trim($_POST['zip_code'] ?? ''),
                'email'            => strtolower(trim($_POST['email'] ?? '')),
                'username'         => trim($_POST['username'] ?? ''),
                'jersey_number'    => trim($_POST['jersey_number'] ?? ''),
                'skill_level'      => trim($_POST['skill_level'] ?? ''),
                'emergency_contact'=> trim($_POST['emergency_contact'] ?? ''),
                'gov_id'           => trim($_POST['gov_id'] ?? ''),
            ];
            // Jr. / Sr. are stored as picked; "Other" stores what was typed.
            $values['extension'] = $values['extension_choice'] === 'Other'
                ? $values['extension_other']
                : $values['extension_choice'];
            $password = $_POST['password'] ?? '';
            $password_confirm = $_POST['password_confirm'] ?? '';
            foreach ([1, 2, 3] as $slot) {
                $answers['answer' . $slot] = trim($_POST['answer' . $slot] ?? '');
            }

            // Honeypot: bots fill hidden fields, humans never see them.
            if (trim($_POST['website'] ?? '') !== '') {
                log_event($pdo, 'CSRF_REJECTED', '', null, 'honeypot triggered');
                $step = 'done';
            } elseif (!captcha_verify($_POST['captcha'] ?? '')) {
                log_event($pdo, 'CAPTCHA_FAILED', $values['username'], null, 'registration');
                $errors['captcha'] = 'Please solve the CAPTCHA correctly.';
            } else {
                $errors['registration_id'] = validate_id_number($values['registration_id']);
                $errors['first_name'] = validate_name($values['first_name'], 'First Name');
                $errors['middle_name'] = validate_name($values['middle_name'], 'Middle Name', false);
                $errors['family_name'] = validate_name($values['family_name'], 'Family Name');
                $errors['extension'] = validate_extension($values['extension']);
                if ($errors['extension'] === null
                    && $values['extension_choice'] === 'Other'
                    && $values['extension_other'] === '') {
                    $errors['extension'] = 'Please type your name extension.';
                }

                [$birth_error, $age] = validate_birthdate($values['birthdate']);
                $errors['birthdate'] = $birth_error;
                $errors['purok_street'] = validate_purok_street($values['purok_street']);
                $errors['barangay'] = validate_titlecase($values['barangay'], 'Barangay');
                $errors['municipal_city'] = validate_titlecase($values['municipal_city'], 'Municipality / City');
                $errors['province'] = validate_titlecase($values['province'], 'Province');
                $errors['country'] = validate_titlecase($values['country'], 'Country');
                $errors['zip_code'] = validate_zip($values['zip_code']);
                $errors['email'] = validate_email_field($values['email']);
                $errors['username'] = validate_username($values['username']);
                $errors['password'] = validate_password($password);
                if ($password !== $password_confirm) {
                    $errors['password_confirm'] = 'Passwords do not match.';
                }
                $errors['jersey_number'] = validate_jersey($values['jersey_number']);
                $errors['skill_level'] = validate_skill_level($values['skill_level']);
                $errors['emergency_contact'] = validate_emergency_contact($values['emergency_contact']);
                $errors['gov_id'] = validate_gov_id($values['gov_id']);
                foreach ([1, 2, 3] as $slot) {
                    $errors['answer' . $slot] = validate_answer($answers['answer' . $slot], 'Security answer ' . $slot);
                }
                if (empty($_POST['consent'])) {
                    $errors['consent'] = 'You must agree to the Privacy Notice to register.';
                }

                // Trim away nulls (valid fields).
                $errors = array_filter($errors, static fn($v) => $v !== null && $v !== '');

                if (!$errors) {
                    $check = $pdo->prepare('SELECT 1 FROM users WHERE registration_id = ?');
                    $check->execute([$values['registration_id']]);
                    if ($check->fetchColumn()) {
                        $errors['registration_id'] = 'This ID Number is already registered.';
                    }
                    $check = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
                    $check->execute([$values['username']]);
                    if ($check->fetchColumn()) {
                        $errors['username'] = 'This username is already taken.';
                    }
                    $check = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
                    $check->execute([$values['email']]);
                    if ($check->fetchColumn()) {
                        $errors['email'] = 'This email is already registered.';
                    }
                }

                if (!$errors) {
                    try {
                        $pdo->beginTransaction();
                        $insert = $pdo->prepare(
                            'INSERT INTO users
                             (registration_id, username, password, first_name, middle_name, family_name, extension,
                              birthdate, age, purok_street, barangay, municipal_city, province, country, zip_code,
                              email, role, email_verified, consent_at, jersey_number, skill_level,
                              emergency_contact, gov_id_enc)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NOW(), ?, ?, ?, ?)'
                        );
                        $insert->execute([
                            $values['registration_id'],
                            $values['username'],
                            password_hash($password, PASSWORD_DEFAULT),
                            $values['first_name'],
                            $values['middle_name'] !== '' ? $values['middle_name'] : null,
                            $values['family_name'],
                            $values['extension'] !== '' ? $values['extension'] : null,
                            $values['birthdate'],
                            $age,
                            $values['purok_street'],
                            $values['barangay'],
                            $values['municipal_city'],
                            $values['province'],
                            $values['country'],
                            $values['zip_code'],
                            $values['email'],
                            'user',
                            $values['jersey_number'],
                            $values['skill_level'],
                            $values['emergency_contact'],
                            encrypt_field($values['gov_id']),
                        ]);

                        // The three questions fixed by the seed (section 2.2);
                        // every answer is kept as a one-way hash.
                        $pdo->prepare(
                            "INSERT INTO security_questions
                             (registration_id, question1, answer1, question2, answer2, question3, answer3)
                             VALUES (?, ?, ?, ?, ?, ?, ?)"
                        )->execute([
                            $values['registration_id'],
                            SEED_QUESTIONS[0], hash_answer($answers['answer1']),
                            SEED_QUESTIONS[1], hash_answer($answers['answer2']),
                            SEED_QUESTIONS[2], hash_answer($answers['answer3']),
                        ]);

                        $pdo->prepare('INSERT INTO password_history (user_id, password_hash) VALUES (?, ?)')
                            ->execute([$values['registration_id'], password_hash($password, PASSWORD_DEFAULT)]);

                        $pdo->commit();

                        log_event($pdo, 'REGISTERED', $values['username'], $values['registration_id']);
                        otp_create($pdo, $values['registration_id'], $values['username'], 'register', $values['email']);
                        $_SESSION['pending_verify_id'] = $values['registration_id'];
                        $_SESSION['pending_verify_email'] = $values['email'];
                        otp_resend_reset();
                        $pending_id = $values['registration_id'];
                        $step = 'verify';
                    } catch (Throwable $e) {
                        $pdo->rollBack();
                        error_log('Registration failed: ' . $e->getMessage());
                        $errors['general'] = 'Registration could not be completed. Please try again.';
                    }
                }
            }
        }
    }
}

/*
 * Tabs are layout only. Every field still posts in the same form and is
 * validated by PHP; this map only decides which tab opens first.
 */
$form_tabs = [
    'details' => [
        'registration_id', 'first_name', 'middle_name', 'family_name', 'extension', 'birthdate',
        'purok_street', 'barangay', 'municipal_city', 'province', 'country', 'zip_code',
        'jersey_number', 'skill_level', 'emergency_contact', 'gov_id',
    ],
    'account' => [
        'email', 'username', 'password', 'password_confirm',
        'answer1', 'answer2', 'answer3', 'consent', 'captcha',
    ],
];

$tab_labels = [
    'details' => 'Your Details',
    'account' => 'Account & Security',
];

$tab_errors = [];
foreach ($form_tabs as $tab => $fields) {
    foreach ($fields as $field) {
        if (!empty($errors[$field])) {
            $tab_errors[$tab] = true;
        }
    }
}

// Open the first tab that has an error, otherwise start at the beginning.
$active_tab = 'details';
foreach (array_keys($form_tabs) as $tab) {
    if (!empty($tab_errors[$tab])) {
        $active_tab = $tab;
        break;
    }
}

$tab_class = static function (string $tab) use ($active_tab, $tab_errors): string {
    $class = 'tab-link';
    if ($tab === $active_tab) {
        $class .= ' is-active';
    }
    if (!empty($tab_errors[$tab])) {
        $class .= ' has-error';
    }
    return $class;
};

$page_css = '';
// The form is laid out to fill the viewport, so the page itself never scrolls.
$body_class = ($step === 'form') ? 'page-fit' : '';
$page_title = 'Register - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>
<?php $wide = ($step === 'form'); ?>
<main class="<?php echo $wide ? 'register-shell' : 'auth-shell'; ?>">
    <div class="<?php echo $wide ? 'register-card auth-main' : 'auth-main'; ?>">
    <header class="register-head">
        <h1 class="auth-heading">Create your account</h1>
        <p class="form-subtitle">All fields marked <span class="required-star">*</span> are required.</p>
    </header>

    <?php if (!empty($errors['general'])): ?>
        <div class="card alert-card alert-card-error"><p><?php echo esc($errors['general']); ?></p></div>
    <?php endif; ?>
    <?php if ($info): ?>
        <div class="card alert-card alert-card-success"><p><?php echo esc($info); ?></p></div>
    <?php endif; ?>

    <?php if ($step === 'done'): ?>
        <section class="card">
            <h2>Registration received</h2>
            <p>Thank you. Please check your email for the verification code.</p>
            <a class="btn" href="login.php">Go to Log-in</a>
        </section>
    <?php elseif ($step === 'verify'): $resend_gate = otp_resend_state(); ?>
        <section class="card">
            <h2>Verify your email</h2>
            <p>We sent a 6-digit code to <strong><?php echo esc($_SESSION['pending_verify_email'] ?? 'your email'); ?></strong>.
               It expires in <?php echo OTP_EXPIRY_MINUTES; ?> minutes.</p>
            <form method="post" action="register.php">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="verify">
                <div class="form-group">
                    <label>Verification code <span class="required-star">*</span></label>
                    <input type="text" name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
                </div>
                <button type="submit" class="btn">Verify account</button>
            </form>
            <form method="post" action="register.php" class="auth-actions">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="resend">
                <button type="submit" class="btn btn-secondary" data-resend
                        data-wait="<?php echo $resend_gate['wait']; ?>" data-resend-label="Resend code"
                        <?php echo $resend_gate['left'] <= 0 ? 'disabled' : ''; ?>>Resend code</button>
            </form>
            <p class="field-hint">
                The code expires in <?php echo OTP_EXPIRY_MINUTES; ?> minutes. One resend every minute,
                up to three resends per 15 minutes.
                <?php if (SMTP_ENABLED): ?>
                    Check the inbox for that address, and the spam folder if it is not there.
                <?php else: ?>
                    No SMTP account is set up yet, so the code is also written to <code>logs/mail.log</code>.
                <?php endif; ?>
            </p>
        </section>
    <?php else: ?>
        <form class="register-form" method="post" action="register.php" novalidate
              data-tabs data-active="<?php echo $active_tab; ?>"
              data-min-username="<?php echo MIN_USERNAME_LENGTH; ?>"
              data-max-username="<?php echo MAX_USERNAME_LENGTH; ?>"
              data-min-password="<?php echo MIN_PASSWORD_LENGTH; ?>"
              data-max-name="<?php echo MAX_NAME_LENGTH; ?>"
              data-username-endpoint="<?php echo $base; ?>/auth/register.php">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="register">
            <div class="hp-field" aria-hidden="true">
                <label>Website</label>
                <input type="text" name="website" tabindex="-1" autocomplete="off">
            </div>

            <nav class="tab-bar" role="tablist" aria-label="Registration sections">
                <?php $tab_number = 0; foreach ($tab_labels as $tab => $label): $tab_number++; ?>
                    <button type="button" class="<?php echo $tab_class($tab); ?>" role="tab" data-tab="<?php echo $tab; ?>"
                            id="tabbtn-<?php echo $tab; ?>" aria-controls="tab-<?php echo $tab; ?>"
                            aria-selected="<?php echo $active_tab === $tab ? 'true' : 'false'; ?>">
                        <span class="tab-step"><?php echo $tab_number; ?></span>
                        <span class="tab-name"><?php echo $label; ?></span>
                    </button>
                <?php endforeach; ?>
            </nav>

            <div class="tab-panels">
            <section class="tab-panel" id="tab-details" role="tabpanel" aria-labelledby="tabbtn-details" data-panel="details">
                <div class="form-grid form-grid-details">
                    <div class="form-group">
                        <label>ID Number <span class="required-star">*</span></label>
                        <input type="text" name="registration_id" placeholder="xxxx-xxxx" maxlength="9" value="<?php echo esc($values['registration_id'] ?? ''); ?>" required>
                        <div class="field-hint">Use your student number, for example 2025-0055.</div>
                        <?php if (!empty($errors['registration_id'])): ?><div class="field-error"><?php echo esc($errors['registration_id']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>First Name <span class="required-star">*</span></label>
                        <input type="text" name="first_name" value="<?php echo esc($values['first_name'] ?? ''); ?>" required>
                        <?php if (!empty($errors['first_name'])): ?><div class="field-error"><?php echo esc($errors['first_name']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Middle Name <span class="optional-tag">optional</span></label>
                        <input type="text" name="middle_name" value="<?php echo esc($values['middle_name'] ?? ''); ?>">
                        <?php if (!empty($errors['middle_name'])): ?><div class="field-error"><?php echo esc($errors['middle_name']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Family Name <span class="required-star">*</span></label>
                        <input type="text" name="family_name" value="<?php echo esc($values['family_name'] ?? ''); ?>" required>
                        <?php if (!empty($errors['family_name'])): ?><div class="field-error"><?php echo esc($errors['family_name']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Name Extension <span class="optional-tag">optional</span></label>
                        <select name="extension_choice">
                            <option value="">None</option>
                            <?php foreach (['Jr.', 'Sr.', 'Other'] as $ext_option): ?>
                                <option value="<?php echo esc($ext_option); ?>" <?php echo (($values['extension_choice'] ?? '') === $ext_option) ? 'selected' : ''; ?>><?php echo esc($ext_option); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="extension_other" maxlength="5" placeholder="I, II, III, IV, IX, X"
                               value="<?php echo esc($values['extension_other'] ?? ''); ?>"
                               <?php echo (($values['extension_choice'] ?? '') === 'Other') ? '' : 'hidden'; ?>>
                        <?php if (!empty($errors['extension'])): ?><div class="field-error"><?php echo esc($errors['extension']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Birthdate <span class="required-star">*</span></label>
                        <input type="date" id="birthdate" name="birthdate" value="<?php echo esc($values['birthdate'] ?? ''); ?>" required>
                        <?php if (!empty($errors['birthdate'])): ?><div class="field-error"><?php echo esc($errors['birthdate']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Age (calculated)</label>
                        <input type="text" id="age_display" value="" readonly>
                    </div>
                    <div class="form-group">
                        <label>Purok / Street <span class="required-star">*</span></label>
                        <input type="text" name="purok_street" value="<?php echo esc($values['purok_street'] ?? ''); ?>" required>
                        <?php if (!empty($errors['purok_street'])): ?><div class="field-error"><?php echo esc($errors['purok_street']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Barangay <span class="required-star">*</span></label>
                        <input type="text" name="barangay" value="<?php echo esc($values['barangay'] ?? ''); ?>" required>
                        <?php if (!empty($errors['barangay'])): ?><div class="field-error"><?php echo esc($errors['barangay']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Municipality / City <span class="required-star">*</span></label>
                        <input type="text" name="municipal_city" value="<?php echo esc($values['municipal_city'] ?? ''); ?>" required>
                        <?php if (!empty($errors['municipal_city'])): ?><div class="field-error"><?php echo esc($errors['municipal_city']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Province <span class="required-star">*</span></label>
                        <input type="text" name="province" value="<?php echo esc($values['province'] ?? ''); ?>" required>
                        <?php if (!empty($errors['province'])): ?><div class="field-error"><?php echo esc($errors['province']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Country <span class="required-star">*</span></label>
                        <input type="text" name="country" value="<?php echo esc($values['country'] ?? 'Philippines'); ?>" required>
                        <?php if (!empty($errors['country'])): ?><div class="field-error"><?php echo esc($errors['country']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>ZIP Code <span class="required-star">*</span></label>
                        <input type="text" name="zip_code" inputmode="numeric" maxlength="4" value="<?php echo esc($values['zip_code'] ?? ''); ?>" required>
                        <?php if (!empty($errors['zip_code'])): ?><div class="field-error"><?php echo esc($errors['zip_code']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Jersey Number <span class="required-star">*</span></label>
                        <input type="text" name="jersey_number" inputmode="numeric" maxlength="2" value="<?php echo esc($values['jersey_number'] ?? ''); ?>" required>
                        <?php if (!empty($errors['jersey_number'])): ?><div class="field-error"><?php echo esc($errors['jersey_number']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Skill Level <span class="required-star">*</span></label>
                        <select name="skill_level" required>
                            <option value="">Choose your level</option>
                            <?php foreach (SKILL_LEVELS as $level): ?>
                                <option value="<?php echo esc($level); ?>"<?php echo ($values['skill_level'] ?? '') === $level ? ' selected' : ''; ?>><?php echo esc($level); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['skill_level'])): ?><div class="field-error"><?php echo esc($errors['skill_level']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Emergency Contact Number <span class="required-star">*</span></label>
                        <input type="text" name="emergency_contact" inputmode="numeric" maxlength="11" placeholder="09xxxxxxxxx" value="<?php echo esc($values['emergency_contact'] ?? ''); ?>" required>
                        <?php if (!empty($errors['emergency_contact'])): ?><div class="field-error"><?php echo esc($errors['emergency_contact']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Government ID <span class="required-star">*</span></label>
                        <input type="text" name="gov_id" placeholder="xxxx-xxxx-xxxx" maxlength="14" value="<?php echo esc($values['gov_id'] ?? ''); ?>" required>
                        <div class="field-hint">Encrypted in the database. Shown only to you.</div>
                        <?php if (!empty($errors['gov_id'])): ?><div class="field-error"><?php echo esc($errors['gov_id']); ?></div><?php endif; ?>
                    </div>
                </div>
                <div class="tab-nav">
                    <button type="button" class="btn" data-tab-next>Continue</button>
                </div>
            </section>

            <section class="tab-panel" id="tab-account" role="tabpanel" aria-labelledby="tabbtn-account" data-panel="account">
                <div class="form-grid form-grid-details">
                    <div class="form-group">
                        <label>Email <span class="required-star">*</span></label>
                        <input type="email" name="email" value="<?php echo esc($values['email'] ?? ''); ?>" required>
                        <?php if (!empty($errors['email'])): ?><div class="field-error"><?php echo esc($errors['email']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Username <span class="required-star">*</span></label>
                        <input type="text" name="username" value="<?php echo esc($values['username'] ?? ''); ?>" required>
                        <div class="field-hint"><?php echo MIN_USERNAME_LENGTH; ?>&ndash;<?php echo MAX_USERNAME_LENGTH; ?> characters, starts with a letter.</div>
                        <?php if (!empty($errors['username'])): ?><div class="field-error"><?php echo esc($errors['username']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Password <span class="required-star">*</span></label>
                        <input type="password" id="password" name="password" data-min="<?php echo MIN_PASSWORD_LENGTH; ?>" required>
                        <div class="strength-meter" id="strengthMeter"></div>
                        <?php if (!empty($errors['password'])): ?><div class="field-error"><?php echo esc($errors['password']); ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Re-enter Password <span class="required-star">*</span></label>
                        <input type="password" name="password_confirm" required>
                        <?php if (!empty($errors['password_confirm'])): ?><div class="field-error"><?php echo esc($errors['password_confirm']); ?></div><?php endif; ?>
                    </div>
                </div>

                <div class="form-grid form-grid-details security-questions">
                    <?php foreach (SEED_QUESTIONS as $slot => $question): $key = 'answer' . ($slot + 1); ?>
                        <div class="form-group">
                            <label for="<?php echo $key; ?>"><?php echo esc($question); ?> <span class="required-star">*</span></label>
                            <input type="text" id="<?php echo $key; ?>" name="<?php echo $key; ?>" maxlength="50"
                                   autocomplete="off" value="<?php echo esc($answers[$key] ?? ''); ?>" required>
                            <?php if (!empty($errors[$key])): ?><div class="field-error"><?php echo esc($errors[$key]); ?></div><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="field-hint">Security answers: 2&ndash;50 characters, letters and spaces only. Stored as one-way hashes.</p>

                <div class="finish-bottom">
                    <div class="form-group">
                        <div class="check-row">
                            <input type="checkbox" name="consent" value="1" <?php echo !empty($_POST['consent']) ? 'checked' : ''; ?>>
                            <label>I have read the <a href="<?php echo $base; ?>/privacy.php" target="_blank" rel="noopener">Privacy Notice</a> and agree to the collection and processing of my personal data in accordance with the Data Privacy Act of 2012 (RA 10173). <span class="required-star">*</span></label>
                        </div>
                        <?php if (!empty($errors['consent'])): ?><div class="field-error"><?php echo esc($errors['consent']); ?></div><?php endif; ?>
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
                        <?php if (!empty($errors['captcha'])): ?><div class="field-error"><?php echo esc($errors['captcha']); ?></div><?php endif; ?>
                    </div>
                </div>

                <div class="tab-nav">
                    <button type="button" class="btn btn-secondary" data-tab-prev>Back</button>
                    <button type="submit" class="btn btn-lg">Register</button>
                </div>
            </section>
            </div>
        </form>
        <p class="form-note form-note-center">Already have an account? <a class="link-primary" href="login.php">Log in</a></p>
    <?php endif; ?>
    </div>
    <?php if (!$wide): ?>
    <aside class="auth-aside" aria-hidden="true">
        <div class="auth-aside-text">
            <strong>Join the roster.</strong>
            <span>Verified player accounts only &mdash; that is what keeps the schedule honest.</span>
        </div>
    </aside>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
