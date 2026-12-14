<?php
// SMS can run in manual, sandbox, or live provider mode.

if (is_file(__DIR__ . '/sms_keys.php')) {
    require_once __DIR__ . '/sms_keys.php';
}

function sms_key_missing(string $constant): bool
{
    return !defined($constant) || constant($constant) === '' || strpos(constant($constant), '[') === 0;
}

function sms_provider(): string
{
    $mode = defined('SMS_PROVIDER') ? SMS_PROVIDER : 'none';

    if ($mode === 'arkesel' && !sms_key_missing('ARKESEL_API_KEY')) {
        return 'arkesel';
    }
    // Test mode only: the username must be 'sandbox', so a live (paid)
    // Africa's Talking account can never be switched on here by mistake.
    if ($mode === 'africastalking' && !sms_key_missing('AFRICASTALKING_API_KEY')
        && defined('AFRICASTALKING_USERNAME') && AFRICASTALKING_USERNAME === 'sandbox') {
        return 'africastalking';
    }
    return 'none';
}

function sms_number(string $phone): string
{
    $digits = preg_replace('/\D/', '', $phone);
    if (preg_match('/^0(\d{9})$/', $digits, $m)) {
        $digits = '233' . $m[1];
    }
    return preg_match('/^233\d{9}$/', $digits) ? $digits : '';
}

/**
 * Send one SMS.
 * @return array ['status' => 'Sent' | 'Queued' | 'Failed', 'response' => text]
 *               Queued means it is waiting for staff to send it by hand.
 */
function send_sms(string $phone, string $message): array
{
    $number = sms_number($phone);
    if ($number === '') {
        return ['status' => 'Failed', 'response' => 'Not a Ghana mobile number: ' . $phone];
    }

    $provider = sms_provider();
    if ($provider === 'arkesel') {
        return sms_send_arkesel($number, $message);
    }
    if ($provider === 'africastalking') {
        return sms_send_africastalking($number, $message);
    }
    return ['status' => 'Queued', 'response' => 'Waiting to be sent by hand from the Messages page.'];
}

/**
 * One HTTPS POST with curl.
 * @return array [body or false, HTTP code, curl error text]
 */
function sms_post(string $url, string $body, array $headers): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $reply = curl_exec($ch);
    return [$reply, curl_getinfo($ch, CURLINFO_HTTP_CODE), curl_error($ch)];
}

function sms_send_arkesel(string $number, string $message): array
{
    $url = defined('ARKESEL_URL') ? ARKESEL_URL : 'https://sms.arkesel.com/api/v2/sms/send';
    [$body, $code, $error] = sms_post(
        $url,
        json_encode(['sender' => SMS_SENDER_ID, 'message' => $message, 'recipients' => [$number]]),
        ['api-key: ' . ARKESEL_API_KEY, 'Content-Type: application/json', 'Accept: application/json']
    );

    if ($body === false) {
        log_error('SMS to ' . $number . ' failed: ' . $error);
        return ['status' => 'Failed', 'response' => 'Could not reach Arkesel: ' . $error];
    }

    $reply = json_decode($body, true);
    $ok    = $code === 200 && is_array($reply) && ($reply['status'] ?? '') === 'success';
    if (!$ok) {
        log_error('SMS to ' . $number . ' refused (HTTP ' . $code . '): ' . $body);
    }
    return ['status' => $ok ? 'Sent' : 'Failed', 'response' => mb_substr('HTTP ' . $code . ': ' . $body, 0, 500)];
}

/** Africa's Talking Sandbox (free test mode: messages show on the online simulator). */
function sms_send_africastalking(string $number, string $message): array
{
    $url = defined('AFRICASTALKING_URL') ? AFRICASTALKING_URL
         : 'https://api.sandbox.africastalking.com/version1/messaging';
    [$body, $code, $error] = sms_post(
        $url,
        http_build_query(['username' => AFRICASTALKING_USERNAME, 'to' => '+' . $number, 'message' => $message]),
        ['apiKey: ' . AFRICASTALKING_API_KEY, 'Content-Type: application/x-www-form-urlencoded', 'Accept: application/json']
    );

    if ($body === false) {
        log_error('Sandbox SMS to ' . $number . ' failed: ' . $error);
        return ['status' => 'Failed', 'response' => "Could not reach Africa's Talking: " . $error];
    }

    $reply  = json_decode($body, true);
    $status = $reply['SMSMessageData']['Recipients'][0]['statusCode'] ?? 0;
    $ok     = $code === 201 && in_array((int) $status, [100, 101, 102], true);
    if (!$ok) {
        log_error('Sandbox SMS to ' . $number . ' refused (HTTP ' . $code . '): ' . $body);
    }
    return ['status' => $ok ? 'Sent' : 'Failed', 'response' => mb_substr('Sandbox, HTTP ' . $code . ': ' . $body, 0, 500)];
}
