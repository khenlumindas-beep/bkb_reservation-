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

/* One fixed-height error slot per field. The message appears inside a lane that
   is already reserved, so showing or clearing it never changes the card height
   (and never pops the page scrollbar in while the player types). */
function field_error_slot(array $errors, string $key, ?string $fieldName = null): string
{
    $name = $fieldName ?? $key;
    $message = $errors[$key] ?? '';
    $html = '<div class="field-error-slot" data-error-for="' . esc($name) . '">';
    if ($message !== '') {
        $html .= '<div class="field-error">' . esc($message) . '</div>';
    }
    return $html . '</div>';
}

$values = [];
$answers = [];
$questions = [];
$info = take_flash('info');
$pending_id = $_SESSION['pending_verify_id'] ?? null;
$step = $pending_id ? 'verify' : 'form';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        log_event($pdo, 'CSRF_REJECTED', '', null, 'registration form');
        // Same as the log-in form: no "session expired" alert, the form just
        // comes back with a fresh token.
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
                $questions['question' . $slot] = trim($_POST['question' . $slot] ?? '');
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
                $errors['middle_name'] = validate_middle_name($values['middle_name']);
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
                // Three different questions, chosen by the account owner from the
                // bank; the answer is checked only once its question is valid.
                $chosen_questions = [];
                foreach ([1, 2, 3] as $slot) {
                    $question_key = 'question' . $slot;
                    $answer_key = 'answer' . $slot;
                    $question = $questions[$question_key];
                    if ($question === '') {
                        $errors[$question_key] = 'Please choose a security question.';
                    } elseif (!in_array($question, QUESTION_BANK, true)) {
                        $errors[$question_key] = 'Please choose a question from the list.';
                    } elseif (in_array($question, $chosen_questions, true)) {
                        $errors[$question_key] = 'Please choose three different questions.';
                    } else {
                        $chosen_questions[$slot] = $question;
                    }
                    $errors[$answer_key] = validate_answer($answers[$answer_key], 'Security answer ' . $slot);
                }
                if (empty($_POST['consent'])) {
                    $errors['consent'] = 'You must agree to the Privacy Notice to register.';
                }

                // No field may carry two spaces in a row. The individual rules
                // above already say so; this catch-all keeps a future text box
                // from quietly losing the check. The two extension boxes are
                // reported to the user as "extension", and Middle Name has its
                // own double-space rule, so they are skipped here.
                foreach (array_merge($values, $answers) as $key => $value) {
                    if ($key === 'extension_choice' || $key === 'extension_other' || $key === 'middle_name') {
                        continue;
                    }
                    if (is_string($value) && strpos($value, '  ') !== false && !isset($errors[$key])) {
                        $errors[$key] = 'Double space is not allowed.';
                    }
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

                        // The three questions the account owner picked, with every
                        // answer kept as a one-way hash.
                        $pdo->prepare(
                            "INSERT INTO security_questions
                             (registration_id, question1, answer1, question2, answer2, question3, answer3)
                             VALUES (?, ?, ?, ?, ?, ?, ?)"
                        )->execute([
                            $values['registration_id'],
                            $questions['question1'], hash_answer($answers['answer1']),
                            $questions['question2'], hash_answer($answers['answer2']),
                            $questions['question3'], hash_answer($answers['answer3']),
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
    'personal' => [
        'registration_id', 'first_name', 'middle_name', 'family_name', 'extension', 'birthdate',
        'purok_street', 'barangay', 'municipal_city', 'province', 'country', 'zip_code',
        'jersey_number', 'skill_level', 'emergency_contact', 'gov_id',
    ],
    'security' => [
        'email', 'username', 'password', 'password_confirm',
        'question1', 'question2', 'question3',
        'answer1', 'answer2', 'answer3', 'consent', 'captcha',
    ],
];

$tab_labels = [
    'personal' => 'Personal Details',
    'security' => 'Account Security',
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
$active_tab = 'personal';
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
// The form is laid out in a landscape view to fill the viewport without vertical scrolling.
$body_class = 'page-fit login-page-theme register-page-theme' . (($step === 'form') ? ' page-fit-register' : '');
$page_title = 'Register - ' . APP_NAME;
include __DIR__ . '/../includes/header.php';
?>
<?php $wide = ($step === 'form'); ?>
<main class="register-shell">
    <div class="register-card auth-main<?php echo $wide ? ' register-card-landscape register-card-split' : ' register-card-compact'; ?>">
        <?php if ($wide): ?>
        <aside class="register-banner" aria-label="Registration highlights">
            <div class="register-banner-slide is-active slide-arena-hero"></div>
            <div class="register-banner-slide slide-arena-clean"></div>
            <div class="register-banner-slide slide-arena-bg"></div>
            <div class="register-banner-shade"></div>
            <div class="register-banner-copy">
                <strong>Join the roster.</strong>
                <span>Verified player accounts only &mdash; that is what keeps the schedule honest.</span>
                <div class="register-banner-dots" data-banner-dots>
                    <button type="button" class="is-active" data-banner-dot="0" aria-label="Show banner 1"></button>
                    <button type="button" data-banner-dot="1" aria-label="Show banner 2"></button>
                    <button type="button" data-banner-dot="2" aria-label="Show banner 3"></button>
                </div>
            </div>
        </aside>
        <div class="register-panel">
        <?php endif; ?>
        <header class="register-landscape-header">
            <a class="mockup-logo-link register-top-logo" href="<?php echo $base; ?>/index.php" title="Home">
                <img src="<?php echo $base; ?>/assets/bkb_logo_hd.png" alt="BasketCourt Reservation" class="mockup-logo-img">
            </a>
            <div class="register-header-text">
                <h1 class="auth-heading">Create your account</h1>
                <p class="form-subtitle">All fields marked <span class="required-star">*</span> are required. Your details first, then your account.</p>
            </div>
        </header>

    <?php if (!empty($errors['general'])): ?>
        <?php notice('error', $errors['general']); ?>
    <?php endif; ?>
    <?php if ($info): ?>
        <?php notice('success', $info); ?>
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

            <!-- Feature Tabs Navigation Bar -->
            <nav class="tab-bar tab-bar-landscape" role="tablist" aria-label="Registration feature sections">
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
            <!-- TAB 1: Personal Details Feature -->
            <section class="tab-panel" id="tab-personal" role="tabpanel" aria-labelledby="tabbtn-personal" data-panel="personal" <?php echo $active_tab !== 'personal' ? 'hidden' : ''; ?>>
                <div class="personal-form-stack">
                    <!-- Row 1: ID Number alone on its own line -->
                    <div class="form-grid-landscape form-grid-4col">
                        <div class="form-group span-2">
                            <label>ID Number <span class="required-star required-star-blue">*</span> <em class="label-note">(Student ID number)</em></label>
                            <input type="text" name="registration_id" placeholder="xxxx-xxxx" maxlength="9" inputmode="numeric" value="<?php echo esc($values['registration_id'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'registration_id'); ?>
                        </div>
                    </div>

                    <!-- Row 2: the four name fields side by side -->
                    <div class="form-grid-landscape form-grid-4col">
                        <div class="form-group">
                            <label>First Name <span class="required-star">*</span></label>
                            <input type="text" name="first_name" placeholder="Juan" value="<?php echo esc($values['first_name'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'first_name'); ?>
                        </div>
                        <div class="form-group">
                            <label>Middle Name <span class="optional-tag">(optional)</span></label>
                            <input type="text" name="middle_name" placeholder="Santos" value="<?php echo esc($values['middle_name'] ?? ''); ?>">
                            <?php echo field_error_slot($errors, 'middle_name'); ?>
                        </div>
                        <div class="form-group">
                            <label>Family Name <span class="required-star">*</span></label>
                            <input type="text" name="family_name" placeholder="Dela Cruz" value="<?php echo esc($values['family_name'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'family_name'); ?>
                        </div>
                        <div class="form-group">
                            <label>Name Extension <span class="optional-tag">(optional)</span></label>
                            <div class="extension-wrap">
                                <select name="extension_choice">
                                    <option value="">None</option>
                                    <?php foreach (['Jr.', 'Sr.', 'Other'] as $ext_option): ?>
                                        <option value="<?php echo esc($ext_option); ?>" <?php echo (($values['extension_choice'] ?? '') === $ext_option) ? 'selected' : ''; ?>><?php echo esc($ext_option); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="extension_other" maxlength="5" placeholder="I, II, III"
                                       value="<?php echo esc($values['extension_other'] ?? ''); ?>"
                                       <?php echo (($values['extension_choice'] ?? '') === 'Other') ? '' : 'hidden'; ?>>
                            </div>
                            <?php echo field_error_slot($errors, 'extension', 'extension_other'); ?>
                        </div>
                    </div>

                    <!-- Row 3: birthdate and the age it gives -->
                    <div class="form-grid-landscape form-grid-4col">
                        <div class="form-group">
                            <label>Birthdate <span class="required-star">*</span></label>
                            <input type="date" id="birthdate" name="birthdate" value="<?php echo esc($values['birthdate'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'birthdate'); ?>
                        </div>
                        <div class="form-group">
                            <label>Age</label>
                            <input type="text" id="age_display" value="" readonly>
                        </div>
                    </div>

                    <!-- Address, then the player/system fields -->
                    <div class="form-grid-landscape form-grid-4col">
                        <div class="form-group">
                            <label>Purok / Street <span class="required-star">*</span></label>
                            <input type="text" name="purok_street" placeholder="Purok 1, Mabini Street" value="<?php echo esc($values['purok_street'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'purok_street'); ?>
                        </div>
                        <div class="form-group">
                            <label>Barangay <span class="required-star">*</span></label>
                            <input type="text" name="barangay" placeholder="Barangay name" value="<?php echo esc($values['barangay'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'barangay'); ?>
                        </div>
                        <div class="form-group">
                            <label>Municipality / City <span class="required-star">*</span></label>
                            <input type="text" name="municipal_city" placeholder="Davao City" value="<?php echo esc($values['municipal_city'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'municipal_city'); ?>
                        </div>
                        <div class="form-group">
                            <label>Province <span class="required-star">*</span></label>
                            <input type="text" name="province" placeholder="Davao del Sur" value="<?php echo esc($values['province'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'province'); ?>
                        </div>
                        <div class="form-group">
                            <label>Country <span class="required-star">*</span></label>
                            <input type="text" name="country" placeholder="Philippines" value="<?php echo esc($values['country'] ?? 'Philippines'); ?>" required>
                            <?php echo field_error_slot($errors, 'country'); ?>
                        </div>
                        <div class="form-group">
                            <label>ZIP Code <span class="required-star">*</span></label>
                            <input type="text" name="zip_code" inputmode="numeric" maxlength="4" placeholder="8000" value="<?php echo esc($values['zip_code'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'zip_code'); ?>
                        </div>
                        <div class="form-group">
                            <label>Jersey Number <span class="required-star">*</span></label>
                            <input type="text" name="jersey_number" inputmode="numeric" maxlength="2" placeholder="00-99" value="<?php echo esc($values['jersey_number'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'jersey_number'); ?>
                        </div>
                        <div class="form-group">
                            <label>Skill Level <span class="required-star">*</span></label>
                            <select name="skill_level" required>
                                <option value="">Choose your level</option>
                                <?php foreach (SKILL_LEVELS as $level): ?>
                                    <option value="<?php echo esc($level); ?>"<?php echo ($values['skill_level'] ?? '') === $level ? ' selected' : ''; ?>><?php echo esc($level); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php echo field_error_slot($errors, 'skill_level'); ?>
                        </div>
                        <div class="form-group">
                            <label>Emergency Contact Number <span class="required-star">*</span></label>
                            <input type="text" name="emergency_contact" inputmode="numeric" maxlength="11" placeholder="09xxxxxxxxx" value="<?php echo esc($values['emergency_contact'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'emergency_contact'); ?>
                        </div>
                        <div class="form-group">
                            <label>Government ID <span class="required-star">*</span></label>
                            <input type="text" name="gov_id" placeholder="xxxx-xxxx-xxxx" maxlength="14" value="<?php echo esc($values['gov_id'] ?? ''); ?>" required>
                            <?php echo field_error_slot($errors, 'gov_id'); ?>
                        </div>
                    </div>
                </div>
                <div class="tab-nav tab-nav-landscape">
                    <button type="button" class="btn" data-tab-next>Continue &rarr;</button>
                </div>
            </section>

            <!-- TAB 2: Account Security Feature -->
            <section class="tab-panel" id="tab-security" role="tabpanel" aria-labelledby="tabbtn-security" data-panel="security" <?php echo $active_tab !== 'security' ? 'hidden' : ''; ?>>
                <div class="security-top">
                    <h3 class="form-subcol-title">Account Credentials</h3>
                    <div class="form-grid-landscape form-grid-4col account-grid">
                            <div class="form-group">
                                <label>Email <span class="required-star">*</span></label>
                                <input type="email" name="email" placeholder="juan.delacruz@gmail.com" value="<?php echo esc($values['email'] ?? ''); ?>" required>
                                <?php echo field_error_slot($errors, 'email'); ?>
                            </div>
                            <div class="form-group">
                                <label>Username <span class="required-star">*</span></label>
                                <input type="text" name="username" placeholder="juandelacruz23" value="<?php echo esc($values['username'] ?? ''); ?>" required>
                                <div class="field-hint"><?php echo MIN_USERNAME_LENGTH; ?>&ndash;<?php echo MAX_USERNAME_LENGTH; ?> chars, starts with a letter.</div>
                                <?php echo field_error_slot($errors, 'username'); ?>
                            </div>
                            <div class="form-group">
                                <label>Password <span class="required-star">*</span></label>
                                <div class="password-wrap">
                                    <input type="password" id="password" name="password" placeholder="At least 8 characters" data-min="<?php echo MIN_PASSWORD_LENGTH; ?>" required>
                                    <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <div class="strength-meter" id="strengthMeter"></div>
                                <?php echo field_error_slot($errors, 'password'); ?>
                            </div>
                            <div class="form-group">
                                <label>Re-enter Password <span class="required-star">*</span></label>
                                <div class="password-wrap">
                                    <input type="password" id="password_confirm" name="password_confirm" placeholder="Re-type your password" required>
                                    <button type="button" class="toggle-password" data-target="password_confirm" aria-label="Show password">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <?php echo field_error_slot($errors, 'password_confirm'); ?>
                            </div>
                        </div>
                </div>
                <h3 class="form-subcol-title security-questions-title">Security Recovery Questions</h3>
                <div class="security-questions-landscape questions-row">
                            <?php foreach ([1, 2, 3] as $slot):
                                $question_key = 'question' . $slot;
                                $answer_key = 'answer' . $slot;
                            ?>
                                <div class="form-group form-group-compact">
                                    <label for="<?php echo $question_key; ?>">Question <?php echo $slot; ?> <span class="required-star">*</span></label>
                                    <select id="<?php echo $question_key; ?>" name="<?php echo $question_key; ?>" required>
                                        <option value="">Choose a question</option>
                                        <?php foreach (QUESTION_BANK as $bank_question): ?>
                                            <option value="<?php echo esc($bank_question); ?>" <?php echo (($questions[$question_key] ?? '') === $bank_question) ? 'selected' : ''; ?>><?php echo esc($bank_question); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php echo field_error_slot($errors, $question_key); ?>
                                    <input type="text" id="<?php echo $answer_key; ?>" name="<?php echo $answer_key; ?>" maxlength="50"
                                           aria-label="Answer to question <?php echo $slot; ?>" placeholder="Your answer"
                                           autocomplete="off" value="<?php echo esc($answers[$answer_key] ?? ''); ?>" required>
                                    <?php echo field_error_slot($errors, $answer_key); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                <!-- Bottom Horizontal Finish Bar: Consent, CAPTCHA, Buttons -->
                <div class="finish-landscape-bar">
                    <div class="finish-left">
                        <div class="consent-field">
                            <div class="check-row">
                                <input type="checkbox" name="consent" id="consent" value="1" <?php echo !empty($_POST['consent']) ? 'checked' : ''; ?>>
                                <label for="consent">I have read the <a href="<?php echo $base; ?>/privacy.php" target="_blank" rel="noopener">Privacy Notice</a> and agree to the collection and processing of my personal data in accordance with the Data Privacy Act of 2012 (RA 10173).&nbsp;<span class="required-star">*</span></label>
                            </div>
                            <?php echo field_error_slot($errors, 'consent'); ?>
                        </div>

                        <div class="captcha-landscape-row">
                            <div class="captcha-row">
                                <img src="<?php echo $base; ?>/auth/captcha_image.php?t=<?php echo uniqid(); ?>"
                                     alt="CAPTCHA image" class="captcha-img" data-captcha>
                                <button type="button" class="captcha-refresh" data-captcha-refresh>New code</button>
                            </div>
                            <input type="text" name="captcha" maxlength="6" autocomplete="off"
                                   autocapitalize="characters" spellcheck="false"
                                   placeholder="Type the code" required class="captcha-input-compact">
                            <?php echo field_error_slot($errors, 'captcha'); ?>
                        </div>
                    </div>

                    <div class="tab-nav tab-nav-landscape">
                        <button type="button" class="btn btn-secondary" data-tab-prev>&larr; Back</button>
                        <button type="submit" class="btn btn-lg">Register</button>
                    </div>
                </div>
            </section>
            </div>
        </form>
        <p class="form-note form-note-center">Already have an account? <a class="link-primary" href="login.php">Log in</a></p>
    <?php endif; ?>
    <?php if ($wide): ?>
        </div>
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
