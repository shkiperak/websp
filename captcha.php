<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$config_path = __DIR__ . '/config.php';
if (!is_file($config_path)) {
    http_response_code(500);
    echo json_encode(['error' => 'Config missing'], JSON_UNESCAPED_UNICODE);
    exit;
}

$config = require $config_path;
$secret = isset($config['captcha_secret']) ? (string)$config['captcha_secret'] : '';
if ($secret === '') {
    http_response_code(500);
    echo json_encode(['error' => 'Secret missing'], JSON_UNESCAPED_UNICODE);
    exit;
}

$icons = [
    'cup'   => 'чашку',
    'heart' => 'сердце',
    'flag'  => 'флаг',
    'star'  => 'звезду',
    'home'  => 'дом',
    'key'   => 'ключ',
];

$keys = array_keys($icons);
shuffle($keys);
$options = array_slice($keys, 0, 3);
$answer = $options[random_int(0, 2)];

$issued_at = time();
$nonce = bin2hex(random_bytes(8));
$payload = $issued_at . '|' . $answer . '|' . $nonce;
$payload_b64 = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
$sig = hash_hmac('sha256', $payload_b64, $secret);
$token = $payload_b64 . '.' . $sig;

echo json_encode([
    'prompt'  => $icons[$answer],
    'options' => $options,
    'token'   => $token,
], JSON_UNESCAPED_UNICODE);
