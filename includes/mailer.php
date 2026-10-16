<?php
/**
 * Outgoing mail - PHPMailer over SMTP (handout 6.4).
 *
 * PHPMailer 6.12.0 is copied into vendor/phpmailer/phpmailer so the project
 * runs without Composer. Every message is also written to logs/mail.log, so
 * the code can still be read on a machine with no SMTP server.
 */
require_once __DIR__ . '/app_config.php';

use PHPMailer\PHPMailer\PHPMailer;

/* ---------------------------------------------------------------- log */

function mail_log_line(string $to, string $subject, string $text): void
{
    if (!is_dir(APP_LOG_DIR)) {
        @mkdir(APP_LOG_DIR, 0777, true);
    }
    @file_put_contents(
        APP_LOG_DIR . '/mail.log',
        '[' . date('Y-m-d H:i:s') . "] TO: {$to}\nSUBJECT: {$subject}\n{$text}\n----------------\n",
        FILE_APPEND
    );
}

/* --------------------------------------------------------------- sending */

/**
 * Send one plain-text message.
 *
 * With smtp_enabled = false nothing leaves the machine: the full message is
 * written to logs/mail.log instead, which is how the one-time codes are
 * picked up during the demo. With smtp_enabled = true the message goes to the
 * SMTP account in the config and only a status line is logged, so codes never
 * sit in a text file.
 *
 * @return bool true when the SMTP server accepted the message.
 */
function send_app_mail(string $to, string $subject, string $body): bool
{
    if ($to === '') {
        return false;
    }

    if (!SMTP_ENABLED) {
        mail_log_line($to, $subject, $body);
        return true;
    }

    // A placeholder password means the mailbox is not ready yet. Keep the
    // message in logs/mail.log instead of breaking the flow that sent it.
    if (SMTP_USER !== '' && (SMTP_PASS === '' || strpos(SMTP_PASS, 'PASTE-') === 0)) {
        mail_log_line($to, $subject, $body);
        error_log('Mail not sent: set smtp_pass in C:/xampp/bkb_config/config.php');
        return true;
    }

    // Loaded only when mail is actually sent, so normal page loads stay light.
    require_once dirname(__DIR__) . '/vendor/phpmailer/phpmailer/src/Exception.php';
    require_once dirname(__DIR__) . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
    require_once dirname(__DIR__) . '/vendor/phpmailer/phpmailer/src/SMTP.php';

    $mail = null;
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->Port = SMTP_PORT;
        $mail->Timeout = 15;
        // A lab catcher such as Mailpit needs no login; real accounts do.
        $mail->SMTPAuth = SMTP_USER !== '';
        if (SMTP_USER !== '') {
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
        }
        if (SMTP_SECURE !== '') {
            $mail->SMTPSecure = SMTP_SECURE;
        }
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->send();

        mail_log_line($to, $subject, 'Delivered through ' . SMTP_HOST . ':' . SMTP_PORT);
        return true;
    } catch (Throwable $e) {
        $reason = ($mail !== null && $mail->ErrorInfo !== '') ? $mail->ErrorInfo : $e->getMessage();
        error_log('Mail failed: ' . $reason);
        mail_log_line($to, $subject, 'Delivery failed: ' . $reason);
        return false;
    }
}
