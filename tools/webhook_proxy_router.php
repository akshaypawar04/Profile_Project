<?php
declare(strict_types=1);

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
$requestPath = parse_url($requestUri, PHP_URL_PATH);
$requestQuery = parse_url($requestUri, PHP_URL_QUERY);
if ($requestPath !== '/webhook' || $requestQuery !== null) {
    http_response_code(404);
    exit('Not found.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$contentLength = filter_var($_SERVER['CONTENT_LENGTH'] ?? null, FILTER_VALIDATE_INT);
if ($contentLength !== false && $contentLength > 524288) {
    http_response_code(413);
    exit('Request too large.');
}
$body = file_get_contents('php://input', false, null, 0, 524289);
if (!is_string($body) || strlen($body) > 524288) {
    http_response_code(413);
    exit('Request too large.');
}

$signature = (string)($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');
$eventId = (string)($_SERVER['HTTP_X_RAZORPAY_EVENT_ID'] ?? '');
if (preg_match('/[\r\n]/', $signature . $eventId)
    || strlen($signature) > 256 || strlen($eventId) > 190) {
    http_response_code(400);
    exit('Invalid webhook headers.');
}

if (!function_exists('curl_init')) {
    error_log('Restricted webhook proxy requires the PHP cURL extension.');
    http_response_code(503);
    exit('Webhook proxy is unavailable.');
}

$upstream = curl_init('http://127.0.0.1/Event-Management-System-master/payment_webhook.php');
curl_setopt_array($upstream, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-Razorpay-Signature: ' . $signature,
        'X-Razorpay-Event-Id: ' . $eventId,
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 25,
]);
if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTP')) {
    curl_setopt($upstream, CURLOPT_PROTOCOLS, CURLPROTO_HTTP);
}

$responseBody = curl_exec($upstream);
$upstreamStatus = (int)curl_getinfo($upstream, CURLINFO_RESPONSE_CODE);
$failed = $responseBody === false;
curl_close($upstream);
if ($failed || $upstreamStatus < 100 || $upstreamStatus > 599) {
    error_log('Restricted webhook proxy upstream request failed.');
    http_response_code(502);
    exit('Webhook forwarding failed.');
}

header('Content-Type: text/plain; charset=utf-8');
http_response_code($upstreamStatus);
echo $responseBody;
