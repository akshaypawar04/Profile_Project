<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/reservation_view.php';
require_once __DIR__ . '/app/payment_gateway.php';
ce_require_customer();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    ce_reservation_unavailable('A valid booking is required.');
}
if (!ce_payment_expire_reservations($con)) {
    http_response_code(503);
    ce_reservation_unavailable('Payment status is temporarily unavailable.');
}
$uid = (int)$_SESSION['customer_id'];
$booking = ce_payment_booking_for_customer($con, $id, $uid);
if (!$booking) {
    http_response_code(404);
    ce_reservation_unavailable('Booking unavailable.');
}
$error = '';
$checkoutData = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ce_csrf_verify()) {
        $error = 'Your session expired. Please try again.';
    } elseif (($_POST['action'] ?? '') !== 'pay_online') {
        $error = 'Choose a supported payment option.';
    } elseif (!ce_rate_allowed('checkout-' . $uid, 15)) {
        $error = 'Too many checkout requests. Wait a few minutes and check your payment history.';
    } else {
        try {
            $order = ce_payment_create_order($con, $id, $uid);
            $phone = preg_replace('/\D+/', '', (string)$booking['mo']);
            if (strlen($phone) === 10) {
                $phone = '+91' . $phone;
            } elseif (strlen($phone) === 12 && str_starts_with($phone, '91')) {
                $phone = '+' . $phone;
            } else {
                $phone = '';
            }
            $checkoutData = [
                'key' => ce_payment_config('RAZORPAY_KEY_ID'),
                'amount' => $order['amount_paise'],
                'currency' => 'INR',
                'name' => 'Classic Events',
                'description' => 'Event booking ' . $id,
                'order_id' => $order['order_id'],
                'prefill' => [
                    'name' => (string)$booking['nm'],
                    'email' => (string)$booking['email'],
                    'contact' => $phone,
                ],
                'theme' => ['color' => '#76562b'],
                'bookingId' => $id,
                'csrfToken' => ce_csrf_token(),
                'verifyUrl' => 'payment_verify.php',
                'failureUrl' => 'payment_failure.php',
                'receiptUrl' => 'receipt.php?id=' . $id,
            ];
            $booking = ce_payment_booking_for_customer($con, $id, $uid);
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Razorpay order could not be confirmed.');
            $error = 'Checkout is currently unavailable. Please check your booking before trying again.';
        }
    }
}
$displayAmount = ce_payment_amount_to_paise((string)$booking['price']);
$latestAttemptStatus = '';
$attemptStmt = ce_payment_db_prepare($con, 'SELECT a.status FROM ce_payment_orders o
    JOIN ce_payment_attempts a ON a.payment_order_id=o.id
    WHERE o.booking_id=? ORDER BY (a.status=\'Authorized\') DESC,a.id DESC LIMIT 1');
mysqli_stmt_bind_param($attemptStmt, 'i', $id);
ce_payment_db_execute($attemptStmt);
$latestAttempt = mysqli_stmt_get_result($attemptStmt)->fetch_assoc();
if ($latestAttempt) {
    $latestAttemptStatus = (string)$latestAttempt['status'];
}
include __DIR__ . '/header.php';
?>
<main class="rs-page">
  <div class="rs-wrap rs-compact">
    <header class="rs-header">
      <div><p class="ce-kicker">Booking #<?= (int)$id ?></p><h1>Payment options</h1></div>
      <?php ce_reservation_steps('Payment') ?>
    </header>
    <section class="rs-panel rs-checkout">
      <header class="rs-slate">
        <div>
          <p><?= ce_e($booking['event_type'] ?: 'Event') ?> · <?= ce_reservation_date($booking['date']) ?></p>
          <h2><?= ce_e($booking['thm_nm']) ?></h2>
        </div>
        <div><p>Total</p><strong>₹<?= number_format($displayAmount / 100, 2) ?></strong></div>
      </header>
      <div class="rs-inset">
        <div class="rs-row"><strong>Payment status</strong> <?php ce_reservation_status($booking['payment_status']) ?></div>
        <?php if ($error): ?><div class="ce-alert error" role="alert"><?= ce_e($error) ?></div><?php endif ?>
        <?php if ($booking['payment_status'] === 'Paid'): ?>
          <?php if ($latestAttemptStatus === 'Captured'): ?>
            <div class="ce-alert success" role="status">Payment captured and verified.</div>
          <?php else: ?>
            <div class="ce-alert" role="status">Check the receipt for details of this payment.</div>
          <?php endif ?>
        <?php elseif ($booking['payment_status'] === 'Recorded'): ?>
          <div class="ce-alert" role="status">An administrator recorded this payment.</div>
        <?php elseif (in_array($booking['payment_status'], ['Refunded','Partially Refunded','Refund Required'], true)): ?>
          <div class="ce-alert" role="status">Please contact us about this refund. Further payments are disabled.</div>
        <?php elseif (in_array($booking['status'], ['Cancelled','Rejected'], true) || $booking['payment_status'] === 'Payment Expired'): ?>
          <div class="ce-alert" role="status">This reservation has closed. Further payments are disabled.</div>
        <?php elseif ($booking['cancel_requested_at']): ?>
          <div class="ce-alert" role="status">Your cancellation is under review. Online payments are paused.</div>
        <?php elseif (!ce_payment_razorpay_configured()): ?>
          <div class="ce-alert" role="status">Razorpay TEST checkout is currently unavailable. Check your receipt for your latest payment status.</div>
        <?php elseif ($latestAttemptStatus === 'Authorized'): ?>
          <div class="ce-alert" role="status">Razorpay authorized this payment. Capture is pending. Please check your receipt before trying again.</div>
        <?php elseif ($checkoutData): ?>
          <div class="ce-alert" id="ce-payment-message" aria-live="polite" role="status" aria-busy="true">Opening Razorpay TEST checkout. We’ll show the result after verification.</div>
          <noscript>Enable JavaScript to use Razorpay TEST checkout.</noscript>
          <script id="ce-payment-data" type="application/json"><?=json_encode($checkoutData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR)?></script>
          <script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
          <script src="js/payment-checkout.js?v=20261226" defer></script>
        <?php else: ?>
          <div class="rs-information">
            <strong><i class="fa fa-lock" aria-hidden="true"></i> Razorpay <span class="rs-test">TEST</span></strong>
            <p>Use test payment details only. Available options may include UPI, cards and net banking. Classic Events doesn’t store card details.</p>
            <?php if ($booking['reservation_expires_at']): ?>
              <p>Reservation deadline <strong><?= ce_reservation_date($booking['reservation_expires_at'], true) ?></strong></p>
            <?php elseif ($booking['payment_method'] === 'Pay Later' && $booking['status'] === 'Pending'): ?>
              <p>Starting checkout will switch your booking from Pay Later to an online reservation with a 30-minute payment window.</p>
            <?php endif ?>
          </div>
          <?php if ($latestAttemptStatus === 'Failed'): ?>
            <div class="ce-alert error" role="alert">Your last payment attempt failed. You can retry while your reservation is active.</div>
          <?php endif ?>
          <form method="post" class="rs-payment-action">
            <input type="hidden" name="csrf_token" value="<?= ce_e(ce_csrf_token()) ?>">
            <input type="hidden" name="action" value="pay_online">
            <button class="ce-button ce-button-gold" type="submit"><?= $latestAttemptStatus === 'Failed' ? 'Retry payment' : 'Pay Online with Razorpay TEST' ?></button>
          </form>
        <?php endif ?>
        <div class="rs-actions">
          <a class="ce-button ce-button-outline" href="receipt.php?id=<?= (int)$id ?>"><?= $booking['payment_status'] === 'Pay Later' ? 'Keep Pay Later' : 'View receipt' ?></a>
          <a class="rs-link" href="contact.php">Get help</a>
        </div>
      </div>
    </section>
  </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>
