<?php
// SMS settings for core/sms_sender.php.
// 1. Copy this file to core/sms_keys.php (that file is git-ignored).
// 2. Choose a provider:
//    'none'           - free. No SMS is sent automatically. Each message waits
//                       on the Messages page with WhatsApp and SMS buttons, so
//                       the front desk can send it from the shop phone in one tap.
//    'africastalking' - free TEST mode (like Paystack test keys). Messages are
//                       sent automatically through the Africa's Talking Sandbox
//                       and appear on its online phone simulator
//                       (simulator.africastalking.com), NOT on real phones.
//                       Sign up at account.africastalking.com, open the Sandbox
//                       app and generate an API key under Settings > API Key.
//    'arkesel'        - a Ghanaian SMS gateway (arkesel.com). Messages go out
//                       automatically to real phones. Each SMS is paid for from
//                       prepaid credit. You need an API key and an approved
//                       sender ID from the Arkesel dashboard.
// NEVER commit core/sms_keys.php or paste any API key in chat.

const SMS_PROVIDER   = 'none';

// Only used when SMS_PROVIDER is 'africastalking'.
// The username must stay 'sandbox': the code refuses any other (live, paid) account.
const AFRICASTALKING_USERNAME = 'sandbox';
const AFRICASTALKING_API_KEY  = '[your Africa\'s Talking sandbox API key]';

// Only used when SMS_PROVIDER is 'arkesel'
const ARKESEL_API_KEY = '[your Arkesel API key]';
const SMS_SENDER_ID   = 'ChairmanOpt';   // up to 11 letters, approved by Arkesel first
