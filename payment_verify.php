<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/payment_gateway.php';
ce_require_customer();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ce_csrf_verify()) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid payment verification request.']);
    exit;
}

$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$orderId = trim((string)($_POST['razorpay_order_id'] ?? ''));
$paymentId = trim((string)($_POST['razorpay_payment_id'] ?? ''));
$signature = trim((string)($_POST['razorpay_signature'] ?? ''));
if (!$bookingId || $bookingId < 1
    || !preg_match('/^order_[A-Za-z0-9]+$/', $orderId)
    || !preg_match('/^pay_[A-Za-z0-9]+$/', $paymentId)
    || !preg_match('/^[a-fA-F0-9]{64}$/', $signature)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid payment verification details.']);
    exit;
}

if (!ce_rate_allowed('payment-status-' . (int)$_SESSION['customer_id'], 40)) {
    http_response_code(429);
    echo json_encode(['status'=>'pending','message'=>'Please check your booking history shortly.']);
    exit;
}
if (!ce_payment_expire_reservations($con)) {
    http_response_code(503);
    echo json_encode(['status' => 'pending', 'message' => 'Payment status is temporarily unavailable.']);
    exit;
}
$uid = (int)$_SESSION['customer_id'];
$order = ce_payment_checkout_order_for_customer($con, $orderId, $bookingId, $uid);
if (!$order) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'This payment order does not belong to your booking.']);
    exit;
}

try {
    $api = ce_payment_api();
    $api->utility->verifyPaymentSignature([
        'razorpay_order_id' => (string)$order['provider_order_id'],
        'razorpay_payment_id' => $paymentId,
        'razorpay_signature' => $signature,
    ]);
} catch (\Razorpay\Api\Errors\SignatureVerificationError $exception) {
    error_log('Razorpay checkout signature verification failed.');
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Payment signature could not be verified.']);
    exit;
} catch (RuntimeException $exception) {
    http_response_code(503);
    echo json_encode(['status' => 'pending', 'message' => 'Payment confirmation is pending. Check your receipt shortly.']);
    exit;
}

try {
    $providerPayment = $api->payment->fetch($paymentId)->toArray();
    if ((string)($providerPayment['id'] ?? '') !== $paymentId
        || (string)($providerPayment['order_id'] ?? '') !== (string)$order['provider_order_id']) {
        throw new DomainException('The provider payment does not match the stored order.');
    }
    $result = ce_payment_provider_state($con, $providerPayment, 'checkout', null);
} catch (DomainException $exception) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $exception->getMessage()]);
    exit;
} catch (\Razorpay\Api\Errors\Error | \WpOrg\Requests\Exception $exception) {
    error_log('Razorpay payment status request failed.');
    http_response_code(503);
    echo json_encode(['status' => 'pending', 'message' => 'Payment confirmation is pending. Check your receipt shortly.']);
    exit;
} catch (RuntimeException $exception) {
    error_log('Payment verification could not be completed.');
    http_response_code(503);
    echo json_encode(['status' => 'pending', 'message' => 'Payment confirmation is pending. Check your receipt shortly.']);
    exit;
}

$messages = [
    'paid' => 'Payment captured and verified.',
    'refunded' => 'A refund is on file for this payment. Check your booking statement.',
    'review' => 'Payment was captured but requires administrator review. Do not pay again.',
    'pending' => 'Payment is not captured yet. You can check the receipt for updates.',
    'failed' => 'Payment failed. You can retry while the reservation is active.',
];
echo json_encode([
    'status' => $result['status'],
    'message' => $messages[$result['status']] ?? 'Payment status is pending.',
    'receipt' => 'receipt.php?id=' . (int)$bookingId,
]);
