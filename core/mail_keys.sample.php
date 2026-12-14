<?php
// SMTP credentials belong in the ignored mail_keys.php file. Keep email disabled until configured.

const MAIL_ENABLED   = false;

const SMTP_HOST      = 'smtp.gmail.com';
const SMTP_PORT      = 587;            // 587 with 'tls', or 465 with 'ssl'
const SMTP_SECURE    = 'tls';
const SMTP_USER      = '[your.address@gmail.com]';
const SMTP_PASS      = '[16-letter app password]';

const MAIL_FROM      = '[your.address@gmail.com]';  // Gmail requires this to be the same account
