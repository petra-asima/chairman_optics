<?php
// Email settings for PHPMailer (core/mailer.php).
// 1. Copy this file to core/mail_keys.php (that file is git-ignored).
// 2. Fill in an SMTP account. A free option is a Gmail account with
//    2-step verification on and an "App password" (Google Account >
//    Security > App passwords). Gmail allows about 500 emails a day.
// 3. Set MAIL_ENABLED to true.
// While MAIL_ENABLED is false, emails are not sent: they are saved on the
// Messages page so staff can see what would have gone out.
// NEVER commit core/mail_keys.php or paste the password in chat.

const MAIL_ENABLED   = false;

const SMTP_HOST      = 'smtp.gmail.com';
const SMTP_PORT      = 587;            // 587 with 'tls', or 465 with 'ssl'
const SMTP_SECURE    = 'tls';
const SMTP_USER      = '[your.address@gmail.com]';
const SMTP_PASS      = '[16-letter app password]';

const MAIL_FROM      = '[your.address@gmail.com]';  // Gmail requires this to be the same account
// The sender name is the business name, set on Business Settings.
