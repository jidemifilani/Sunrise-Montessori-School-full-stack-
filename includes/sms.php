<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

// Sends an SMS via Termii (popular with Nigerian numbers; swap the endpoint/payload
// for any other provider — Africa's Talking, Twilio, etc. — the call sites don't care).
// Silently no-ops (logged, not fatal) when SMS_API_KEY isn't set in .env, exactly like
// send_mail() falls back gracefully when SMTP isn't configured.
function send_sms($toPhone, $message) {
    $toPhone = trim((string)$toPhone);
    if ($toPhone === '') return false;

    $apiKey = env('SMS_API_KEY');
    if (!$apiKey) {
        error_log("SMS not sent (SMS_API_KEY not configured) to $toPhone: $message");
        return false;
    }

    $payload = json_encode([
        'to' => $toPhone,
        'from' => env('SMS_SENDER_ID', SCHOOL_NAME),
        'sms' => $message,
        'type' => 'plain',
        'channel' => 'generic',
        'api_key' => $apiKey,
    ]);

    $ch = curl_init('https://api.ng.termii.com/api/sms/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 15,
    ]);
    $raw = curl_exec($ch);
    if ($raw === false) {
        error_log('SMS send curl error: ' . curl_error($ch));
        curl_close($ch);
        return false;
    }
    curl_close($ch);

    $res = json_decode($raw, true);
    $ok = is_array($res) && (isset($res['message_id']) || (($res['code'] ?? '') === 'ok'));
    if (!$ok) error_log('SMS send failed for ' . $toPhone . ': ' . substr($raw, 0, 300));
    return $ok;
}