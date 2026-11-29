<?php
/**
 * Configuration loader + security settings.
 *
 * Loads config.sample.php for safe defaults, then overrides with the real
 * secrets from C:/xampp/bkb_config/config.php (outside the web root) when
 * that file exists.
 */
$APP = require dirname(__DIR__) . '/config.sample.php';

if (!is_array($APP)) {
    $APP = [];
}

$external_config = 'C:/xampp/bkb_config/config.php';
if (is_file($external_config)) {
    $override = require $external_config;
    if (is_array($override)) {
        $APP = array_merge($APP, $override);
    }
}

date_default_timezone_set('Asia/Manila');

// Never show internal errors to a user; log them to the server instead.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

define('APP_NAME', $APP['app_name']);
define('DB_HOST', $APP['db_host']);
define('DB_NAME', $APP['db_name']);
define('DB_USER', $APP['db_user']);
define('DB_PASS', $APP['db_pass']);
define('APP_ENCRYPTION_KEY', $APP['encryption_key']);

// The sample file ships a placeholder key. If the real config does not override
// it, the Government ID would be encrypted with a value printed in this repo,
// so say so in the log instead of protecting nothing quietly.
if (!defined('APP_USING_SAMPLE_KEY')) {
    define('APP_USING_SAMPLE_KEY', APP_ENCRYPTION_KEY === 'change-this-to-a-long-random-secret-string');
}
if (APP_USING_SAMPLE_KEY) {
    error_log('BKB: encryption_key is still the sample placeholder - set it in C:/xampp/bkb_config/config.php');
}

/* Mail - PHPMailer over SMTP (section 6.4) */
define('SMTP_ENABLED', !empty($APP['smtp_enabled']));
define('SMTP_HOST', (string) ($APP['smtp_host'] ?? '127.0.0.1'));
define('SMTP_PORT', (int) ($APP['smtp_port'] ?? 1025));
define('SMTP_SECURE', (string) ($APP['smtp_secure'] ?? ''));
define('SMTP_USER', (string) ($APP['smtp_user'] ?? ''));
define('SMTP_PASS', (string) ($APP['smtp_pass'] ?? ''));
define('MAIL_FROM', (string) ($APP['mail_from'] ?? 'no-reply@localhost'));
define('MAIL_FROM_NAME', (string) ($APP['mail_from_name'] ?? APP_NAME));

define('APP_LOG_DIR', dirname(__DIR__) . '/logs');

/* Security settings - the fixed values from the final-project instructions.
   They no longer come from a student number or a seed formula. */
define('MIN_USERNAME_LENGTH', 6);
define('MAX_USERNAME_LENGTH', 20);
define('MIN_PASSWORD_LENGTH', 8);
define('MAX_NAME_LENGTH', 50);
define('FORGOT_AFTER_FAILURES', 2);
define('LOCKOUT_TIER_1', 15);
define('LOCKOUT_TIER_2', 30);
define('LOCKOUT_TIER_3', 60);
define('OTP_EXPIRY_MINUTES', 5);
define('IDLE_TIMEOUT_MINUTES', 15);
define('IP_BLOCK_THRESHOLD', 10);

/* Section 4.2: the system's own fields. Skill Level is the dropdown kind, so the
   server checks every posted value against this list - a dropdown can be faked. */
define('SKILL_LEVELS', ['Beginner', 'Intermediate', 'Advanced']);

/* Security question bank - section 5 */
$question_bank = [
    1 => 'What was the name of your first pet?',
    2 => 'Who was your best friend in elementary school?',
    3 => 'Who was your favorite teacher in high school?',
    4 => 'What is your mother\'s maiden first name?',
    5 => 'What street did you live on in Grade 1?',
    6 => 'What was the first song you learned by heart?',
    7 => 'What was the name of your elementary school?',
    8 => 'What dish did you cook for the first time?',
];
define('QUESTION_BANK', $question_bank);

/* Forgotten-password decoys: a fixed first three so an unknown username shows
   the same page shape as a real one. Accounts store whichever questions their
   owner picked at registration. */
define('DECOY_QUESTIONS', [
    1 => $question_bank[1],
    2 => $question_bank[2],
    3 => $question_bank[3],
]);
