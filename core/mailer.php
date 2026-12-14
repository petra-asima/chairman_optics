<?php
// Sends one email with PHPMailer (lib/PHPMailer, version 7.5.0, LGPL licence).
// Settings come from core/mail_keys.php (see core/mail_keys.sample.php).
//
// send_email() never throws and never stops the page: a failed email is
// reported back so it can be saved as 'Failed' on the Messages page and
// tried again later. The customer's action (booking, paying) still works.

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

if (is_file(__DIR__ . '/mail_keys.php')) {
    require_once __DIR__ . '/mail_keys.php';
}

/** Is email set up and switched on? */
function mail_ready(): bool
{
    return defined('MAIL_ENABLED') && MAIL_ENABLED === true
        && defined('SMTP_PASS') && strpos(SMTP_PASS, '[') !== 0;
}

/**
 * Send one email.
 * @param string $html  the message as HTML (already escaped by the caller)
 * @param string $text  the same message as plain text, for email apps without HTML
 * @param array  $attachments  files made in memory: [['name' => 'INV-2026-00001.pdf', 'data' => ..., 'type' => 'application/pdf']]
 * @return array ['status' => 'Sent' | 'Queued' | 'Failed', 'response' => text]
 *               Queued means email is not set up, so nothing was sent.
 */
function send_email(string $to, string $toName, string $subject, string $html, string $text, array $attachments = []): array
{
    if (!mail_ready()) {
        return ['status' => 'Queued', 'response' => 'Email is not set up yet (core/mail_keys.php), so it was not sent.'];
    }

    $mail = new PHPMailer(true); // true = report problems as exceptions
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        // 'tls' (port 587) or 'ssl' (port 465). '' means no encryption, only
        // for a mail server on the same machine (e.g. a test server).
        if (SMTP_SECURE === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif (SMTP_SECURE === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }
        $mail->Timeout    = 10;      // seconds; a slow mail server must not freeze the page
        $mail->CharSet    = PHPMailer::CHARSET_UTF8;

        $mail->setFrom(MAIL_FROM, SITE_NAME); // the sender name is the business name from Business Settings
        $mail->addAddress($to, $toName);
        if (filter_var(SITE_EMAIL, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo(SITE_EMAIL, SITE_NAME);
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text;

        // Files made in memory, e.g. the invoice PDF: [['name' => ..., 'data' => ..., 'type' => ...]]
        foreach ($attachments as $file) {
            $mail->addStringAttachment($file['data'], $file['name'], PHPMailer::ENCODING_BASE64, $file['type']);
        }

        $mail->send();
        return ['status' => 'Sent', 'response' => 'Accepted by ' . SMTP_HOST];
    } catch (MailException $ex) {
        // ErrorInfo explains what went wrong (wrong password, port blocked ...)
        log_error('Email to ' . $to . ' failed: ' . $mail->ErrorInfo);
        return ['status' => 'Failed', 'response' => mb_substr($mail->ErrorInfo, 0, 500)];
    }
}
