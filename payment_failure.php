<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/payment_gateway.php';
ce_require_customer();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ce_csrf_verify()) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid payment status request.']);
    exit;
}

$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$orderId = trim((string)($_POST['razorpay_order_id'] ?? ''));
$paymentId = trim((string)($_POST['razorpay_payment_id'] ?? ''));
if (!$bookingId || $bookingId < 1
    || !preg_match('/^order_[A-Za-z0-9]+$/', $orderId)
    || !preg_match('/^pay_[A-Za-z0-9]+$/', $paymentId)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid payment status details.']);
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
$order = ce_payment_checkout_order_for_customer($con, $orderId, $bookingId, (int)$_SESSION['customer_id']);
if (!$order) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'This payment order does not belong to your booking.']);
    exit;
}

try {
    $api = ce_payment_api();
    $providerPayment = $api->payment->fetch($paymentId)->toArray();
    if ((string)($providerPayment['id'] ?? '') !== $paymentId
        || (string)($providerPayment['order_id'] ?? '') !== (string)$order['provider_order_id']) {
        throw new DomainException('The provider payment does not match the stored order.');
    }
    $result = ce_payment_provider_state($con, $providerPayment, 'failure-check', null);
} catch (DomainException $exception) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $exception->getMessage()]);
    exit;
} catch (\Razorpay\Api\Errors\Error | \WpOrg\Requests\Exception $exception) {
    error_log('Razorpay failure status request failed.');
    http_response_code(503);
    echo json_encode(['status' => 'pending', 'message' => 'Payment status is not confirmed yet. Check your receipt shortly.']);
    exit;
} catch (RuntimeException $exception) {
    error_log('Payment failure status could not be retrieved.');
    http_response_code(503);
    echo json_encode(['status' => 'pending', 'message' => 'Payment status is not confirmed yet. Check your receipt shortly.']);
    exit;
}

$messages = [
    'failed' => 'Razorpay confirmed that the payment failed. You may retry.',
    'pending' => 'Razorpay has not confirmed capture. Do not pay again until the status updates.',
    'paid' => 'Payment captured and verified.',
    'refunded' => 'A refund is on file for this payment. Check your booking statement.',
    'review' => 'Payment was captured but requires administrator review. Do not pay again.',
];
echo json_encode([
    'status' => $result['status'],
    'message' => $messages[$result['status']] ?? 'Payment status is pending.',
    'receipt' => 'receipt.php?id=' . (int)$bookingId,
]);
