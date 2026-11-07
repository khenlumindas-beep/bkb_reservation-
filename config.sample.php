<?php
/**
 * Sample configuration (SAFE to commit).
 *
 * Copy this file to C:/xampp/bkb_config/config.php (OUTSIDE the web root)
 * and put your real values there. The app loads that external file first.
 *
 * This is the student number the project belongs to. The seed takes its last
 * two digits: D2 = last digit, D1 = second-to-last digit (2025-0055 gives
 * D1 = 5, D2 = 5), so the number is typed once, here, and nothing repeats it.
 */
return [
    'app_name'        => 'Basketball Court Reservation',
    'student_number'  => '2025-0055',

    'db_host'         => 'localhost',
    'db_name'         => 'court_reservation_db',
    'db_user'         => 'root',
    'db_pass'         => '',

    // AES-256 key for the encrypted system field (Government ID).
    // This is only a placeholder: put a long random string in the real config.
    // app_config.php logs a warning for as long as this placeholder is the key
    // in use, so a missing override cannot pass silently.
    'encryption_key'  => 'change-this-to-a-long-random-secret-string',

    // Handout 6.4: mail leaves through PHPMailer + this SMTP account.
    // csucc.edu.ph is hosted on Google Workspace, so the mailbox below needs
    // a 16-character Google app password (2-Step Verification must be on).
    // The password belongs in C:/xampp/bkb_config/config.php, never here.
    'smtp_enabled'    => false,
    'smtp_host'       => 'smtp.gmail.com',
    'smtp_port'       => 587,           // 587 = STARTTLS, 465 = SSL
    'smtp_secure'     => 'tls',         // '' = none, 'tls' = STARTTLS, 'ssl' = port 465
    'smtp_user'       => 'khen.lumindas@csucc.edu.ph',
    'smtp_pass'       => '',
    'mail_from'       => 'khen.lumindas@csucc.edu.ph',
    'mail_from_name'  => 'Basketball Court Reservation',
];
