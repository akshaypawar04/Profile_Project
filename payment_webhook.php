<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/payment_gateway.php';
header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$body = file_get_contents('php://input', false, null, 0, 524289);
if (!is_string($body)) {
    http_response_code(400);
    exit('Invalid webhook request.');
}
$signature = (string)($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');
$eventId = trim((string)($_SERVER['HTTP_X_RAZORPAY_EVENT_ID'] ?? ''));
$result = ce_payment_process_webhook($con, $body, $signature, $eventId);
http_response_code((int)$result['http_status']);
echo (string)$result['message'];
