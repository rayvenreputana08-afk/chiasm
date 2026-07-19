<?php
/**
 * SMS configuration and delivery helper for Twilio.
 * Set the following environment variables before using SMS:
 * - TWILIO_ACCOUNT_SID
 * - TWILIO_AUTH_TOKEN
 * - TWILIO_FROM_NUMBER
 */

function getSmsConfig() {
    if (file_exists(__DIR__ . '/sms_config.php')) {
        require_once __DIR__ . '/sms_config.php';
    }

    $sid = getenv('TWILIO_ACCOUNT_SID') ?: getenv('TWILIO_SID') ?: '';
    $token = getenv('TWILIO_AUTH_TOKEN') ?: '';
    $from = getenv('TWILIO_FROM_NUMBER') ?: '';

    return [
        'sid' => $sid,
        'token' => $token,
        'from' => $from
    ];
}

function normalizePhoneNumber($phone) {
    $phone = preg_replace('/[^0-9+]/', '', (string) $phone);

    if (preg_match('/^0[0-9]{10}$/', $phone)) {
        return '+63' . substr($phone, 1);
    }

    if (preg_match('/^\+63[0-9]{10}$/', $phone)) {
        return $phone;
    }

    return $phone;
}

function sendSmsMessage($to, $message) {
    $config = getSmsConfig();
    $to = normalizePhoneNumber($to);

    if (empty($config['sid']) || empty($config['token']) || empty($config['from'])) {
        return [
            'success' => false,
            'status' => 'not_configured',
            'message' => 'Twilio credentials are not configured.'
        ];
    }

    if (empty($to)) {
        return [
            'success' => false,
            'status' => 'invalid_number',
            'message' => 'No valid phone number was provided.'
        ];
    }

    $url = 'https://api.twilio.com/2010-04-01/Accounts/' . $config['sid'] . '/Messages.json';
    $postFields = http_build_query([
        'To' => $to,
        'From' => $config['from'],
        'Body' => $message
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $config['sid'] . ':' . $config['token']);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        return [
            'success' => true,
            'status' => 'sent',
            'message' => $response
        ];
    }

    return [
        'success' => false,
        'status' => 'failed',
        'message' => $response,
        'http_code' => $httpCode
    ];
}
