<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/reservation_view.php';
require_once __DIR__ . '/app/payment_gateway.php';
require_once __DIR__ . '/app/service_catalogue.php';
ce_require_customer();
$expiryChecked = ce_payment_expire_reservations($con);
if (!$expiryChecked) {
    http_response_code(503);
    ce_reservation_unavailable('The booking receipt is temporarily unavailable.');
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$customerId = (int)$_SESSION['customer_id'];
$stmt = mysqli_prepare($con, 'SELECT id,nm,email,mo,thm_nm,event_type,price,date,status,payment_status,
    payment_method,reservation_expires_at,created_at,guest_count,venue,location,requirements,cancel_requested_at
    FROM booking WHERE id=? AND customer_id=?');
if (!$stmt) {
    error_log('Receipt booking lookup could not be prepared.');
    http_response_code(503);
    ce_reservation_unavailable('The booking receipt is temporarily unavailable.');
}
mysqli_stmt_bind_param($stmt, 'ii', $id, $customerId);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Receipt booking lookup failed.');
    http_response_code(503);
    ce_reservation_unavailable('The booking receipt is temporarily unavailable.');
}
$booking = mysqli_stmt_get_result($stmt)->fetch_assoc();
if (!$booking) http_response_code(404);
$serviceAddons = [];
$serviceAddonTotal = 0.0;
$paymentAttempts = [];
$refunds = [];
$capturedPaise = 0;
$refundedPaise = 0;
if ($booking) {
    $addonStmt = mysqli_prepare($con, 'SELECT item_name,quantity,unit_price_snapshot,line_total FROM booking_catalogue_addons WHERE booking_id=? ORDER BY id');
    if (!$addonStmt) {
        error_log('Receipt service lookup prepare failed: ' . mysqli_error($con));
        http_response_code(503);
        ce_reservation_unavailable('The booking receipt is temporarily unavailable.');
    }
    mysqli_stmt_bind_param($addonStmt, 'i', $id);
    if (!mysqli_stmt_execute($addonStmt)) {
        error_log('Receipt service lookup failed: ' . mysqli_stmt_error($addonStmt));
        http_response_code(503);
        ce_reservation_unavailable('The booking receipt is temporarily unavailable.');
    }
    $addonRows = mysqli_stmt_get_result($addonStmt);
    while ($addon = mysqli_fetch_assoc($addonRows)) {
        $serviceAddons[] = $addon;
        $serviceAddonTotal += (float)$addon['line_total'];
    }
    $paymentStmt = mysqli_prepare($con, 'SELECT o.provider_order_id,o.status AS order_status,a.provider_payment_id,
            a.amount_paise,a.captured_amount_paise,a.status AS attempt_status,a.reconciliation_status,a.method,
            a.transaction_reference,a.failure_code,a.captured_at,a.created_at
        FROM ce_payment_orders o LEFT JOIN ce_payment_attempts a ON a.payment_order_id=o.id
        WHERE o.booking_id=? ORDER BY o.id DESC,a.id DESC');
    if (!$paymentStmt) {
        error_log('Receipt payment lookup could not be prepared.');
        http_response_code(503);
        ce_reservation_unavailable('The booking receipt is temporarily unavailable.');
    }
    mysqli_stmt_bind_param($paymentStmt, 'i', $id);
    if (!mysqli_stmt_execute($paymentStmt)) {
        error_log('Receipt payment lookup failed.');
        http_response_code(503);
        ce_reservation_unavailable('The booking receipt is temporarily unavailable.');
    }
    $paymentRows = mysqli_stmt_get_result($paymentStmt);
    while ($payment = mysqli_fetch_assoc($paymentRows)) {
        $paymentAttempts[] = $payment;
        if ($payment['attempt_status'] === 'Captured' && $payment['reconciliation_status'] === 'None') {
            $capturedPaise += (int)$payment['captured_amount_paise'];
        }
    }
    $refundStmt = mysqli_prepare($con, "SELECT r.provider_refund_id,r.receipt,r.amount_paise,r.status,r.reason,r.created_at,r.processed_at
        FROM ce_payment_refunds r
        JOIN ce_payment_attempts a ON a.id=r.payment_attempt_id
        JOIN ce_payment_orders o ON o.id=a.payment_order_id
        WHERE o.booking_id=? ORDER BY r.id DESC");
    if (!$refundStmt) {
        error_log('Receipt refund lookup could not be prepared.');
        http_response_code(503);
        ce_reservation_unavailable('The booking receipt is temporarily unavailable.');
    }
    mysqli_stmt_bind_param($refundStmt, 'i', $id);
    if (!mysqli_stmt_execute($refundStmt)) {
        error_log('Receipt refund lookup failed.');
        http_response_code(503);
        ce_reservation_unavailable('The booking receipt is temporarily unavailable.');
    }
    $refundRows = mysqli_stmt_get_result($refundStmt);
    $refunds = [];
    while ($refund = mysqli_fetch_assoc($refundRows)) {
        $refunds[] = $refund;
        if ($refund['status'] === 'Processed') {
            $refundedPaise += (int)$refund['amount_paise'];
        }
    }
}
$totalPaise = $booking ? ce_payment_amount_to_paise((string)$booking['price'], true) : 0;
if ($booking && in_array($booking['payment_status'], ['Paid','Recorded'], true)) {
    $paidPaise = $totalPaise;
    $balancePaise = 0;
} else {
    $paidPaise = max(0, $capturedPaise - $refundedPaise);
    $balancePaise = max(0, $totalPaise - min($totalPaise, $paidPaise));
}
$closed = $booking && (in_array($booking['status'], ['Cancelled','Rejected'], true)
    || in_array($booking['payment_status'], ['Payment Expired','Refunded','Partially Refunded'], true));
if ($closed) $balancePaise = 0;
$canPayOnline = $booking && $balancePaise > 0 && !$booking['cancel_requested_at']
    && in_array($booking['payment_status'], ['Pay Later','Payment Pending','Payment Failed','Unpaid'], true);
include __DIR__ . '/header.php';
?>
<main class="rs-page rs-receipt-page">
  <div class="rs-wrap rs-compact">
    <?php if (!$booking): ?>
      <section class="rs-panel rs-empty">
        <i class="fa fa-file-text-o" aria-hidden="true"></i>
        <h1>Receipt unavailable</h1>
        <p role="alert">This booking could not be found or does not belong to you.</p>
        <a class="ce-button ce-button-outline" href="profile.php">My bookings</a>
      </section>
    <?php else:
      $latestAttempt = $paymentAttempts[0]['attempt_status'] ?? '';
      $authorized = $latestAttempt === 'Authorized' && $booking['payment_status'] === 'Payment Pending';
      $online = $booking['payment_method'] === 'Razorpay';
    ?>
      <header class="rs-header">
        <div>
          <a class="rs-link" href="profile.php"><i class="fa fa-angle-left" aria-hidden="true"></i> My bookings</a>
          <h1>Booking receipt</h1>
        </div>
        <?php ce_reservation_steps('Receipt', $online) ?>
      </header>
      <article class="rs-panel rs-receipt">
        <header class="rs-slate">
          <div class="rs-brand"><img src="images/monogram.svg" width="44" height="44" alt=""><h2>Classic Events</h2></div>
          <div>
            <strong>Booking #<?= (int)$booking['id'] ?></strong>
            <p>Booked <?= ce_reservation_date($booking['created_at']) ?></p>
          </div>
        </header>
        <div class="rs-inset">
          <div class="rs-receipt-status">
            <div>Booking status <?php ce_reservation_status($booking['status']) ?></div>
            <div>Payment status <?php ce_reservation_status($booking['payment_status']) ?></div>
          </div>
          <?php if ($booking['cancel_requested_at']): ?>
            <div class="ce-alert" role="status">Your cancellation request is under review. Online payment is paused.</div>
          <?php elseif ($booking['payment_status'] === 'Paid' && $capturedPaise === $totalPaise && $totalPaise > 0): ?>
            <div class="ce-alert success" role="status">Razorpay TEST payment captured and verified.</div>
          <?php elseif ($booking['payment_status'] === 'Recorded'): ?>
            <div class="ce-alert" role="status">An administrator recorded this payment.</div>
          <?php elseif ($booking['payment_status'] === 'Refund Required'): ?>
            <div class="ce-alert error" role="status">This payment needs review. Please contact us before making another payment.</div>
          <?php elseif (in_array($booking['status'], ['Cancelled', 'Rejected'], true) || $booking['payment_status'] === 'Payment Expired'): ?>
            <div class="ce-alert" role="status">This reservation has closed. No further payment is required.</div>
          <?php elseif ($booking['payment_status'] === 'Payment Failed'): ?>
            <div class="ce-alert error" role="status">Payment failed. You can retry while the reservation is active.</div>
          <?php elseif ($authorized): ?>
            <div class="ce-alert" role="status">Payment authorized. Please wait for confirmation and avoid paying again.</div>
          <?php elseif ($booking['payment_status'] === 'Payment Pending'): ?>
            <div class="ce-alert" role="status">Payment is pending. If you already paid, check this receipt again before retrying.</div>
          <?php elseif ($booking['payment_status'] === 'Pay Later' && !$paymentAttempts): ?>
            <div class="ce-alert" role="status"><?= $booking['status'] === 'Confirmed' ? 'Your booking is confirmed.' : ($booking['status'] === 'Pending' ? 'Your booking request is saved and awaiting confirmation.' : 'Your booking is on file.') ?> You selected Pay Later. No online payment has been recorded.</div>
          <?php endif ?>
          <div class="rs-receipt-info">
            <div>
              <h3>Customer</h3>
              <strong><?= ce_e($booking['nm']) ?></strong>
              <span><?= ce_e($booking['email']) ?></span>
              <span><?= ce_e($booking['mo']) ?></span>
            </div>
            <div>
              <h3><?= ce_e($booking['event_type'] ?: 'Event') ?></h3>
              <strong><?= ce_e($booking['thm_nm']) ?></strong>
              <span>Event date · <?= ce_reservation_date($booking['date']) ?></span>
              <?php if ($booking['guest_count']): ?><span><?=number_format((int)$booking['guest_count'])?> guests</span><?php endif ?>
              <span>Payment method · <?= ce_e($booking['payment_method']) ?></span>
            </div>
            <?php if ($booking['venue'] || $booking['location']): ?>
              <div><h3>Venue</h3><strong><?=ce_e($booking['venue'])?></strong><span><?=ce_e($booking['location'])?></span></div>
            <?php endif ?>
            <?php if ($booking['requirements']): ?>
              <div><h3>Special requests</h3><span><?=nl2br(ce_e($booking['requirements']))?></span></div>
            <?php endif ?>
          </div>
          <dl class="rs-lines">
            <div><dt>Event package</dt><dd>₹<?= ce_service_rupees(max(0, (float)$booking['price'] - $serviceAddonTotal)) ?></dd></div>
            <?php foreach ($serviceAddons as $addon): ?>
              <div>
                <dt><?= ce_e($addon['item_name']) ?> × <?= (int)$addon['quantity'] ?></dt>
                <dd>₹<?= ce_service_rupees((float)$addon['line_total']) ?></dd>
              </div>
            <?php endforeach ?>
            <div class="rs-total"><dt>Total</dt><dd>₹<?= ce_service_rupees((float)$booking['price']) ?></dd></div>
            <div><dt>Paid amount</dt><dd>₹<?= number_format($paidPaise / 100, 2) ?></dd></div>
            <div><dt>Balance</dt><dd>₹<?= number_format($balancePaise / 100, 2) ?></dd></div>
          </dl>
          <?php if ($paymentAttempts): ?>
            <section class="rs-activity">
              <h3>Online payment attempts</h3>
              <?php foreach ($paymentAttempts as $payment): ?>
                <article>
                  <div class="rs-row">
                    <?php ce_reservation_status($payment['attempt_status'] ?: $payment['order_status']) ?>
                    <?php if ($payment['attempt_status']): ?>
                      <strong>₹<?= number_format(((int)($payment['captured_amount_paise'] ?? $payment['amount_paise'])) / 100, 2) ?></strong>
                    <?php endif ?>
                  </div>
                  <?php if ($payment['attempt_status']): ?>
                    <span><?= ce_e($payment['method'] ?: 'Razorpay') ?> · Reference <?= ce_e($payment['transaction_reference'] ?: $payment['provider_payment_id']) ?></span>
                    <?php if ($payment['captured_at']): ?><span>Captured <?= ce_reservation_date($payment['captured_at'], true) ?></span><?php endif ?>
                    <?php if ($payment['reconciliation_status'] === 'Refund Required'): ?><span class="ce-payment-review">Administrator review required. Please avoid paying again.</span><?php endif ?>
                  <?php endif ?>
                </article>
              <?php endforeach ?>
            </section>
          <?php endif ?>
          <?php if ($refunds): ?>
            <section class="rs-activity">
              <h3>Refund history</h3>
              <?php foreach ($refunds as $refund): ?>
                <article>
                  <div class="rs-row">
                    <?php ce_reservation_status($refund['status']) ?>
                    <strong>₹<?= number_format(((int)$refund['amount_paise']) / 100, 2) ?> INR</strong>
                  </div>
                  <span><?= ce_e($refund['reason']) ?></span>
                  <?php if ($refund['provider_refund_id']): ?><span>Refund reference <?= ce_e($refund['provider_refund_id']) ?></span><?php endif ?>
                  <?php if ($refund['processed_at']): ?><span>Processed <?= ce_reservation_date($refund['processed_at'], true) ?></span><?php endif ?>
                </article>
              <?php endforeach ?>
            </section>
          <?php endif ?>
          <?php if ($canPayOnline && $online && $booking['reservation_expires_at'] && !$authorized): ?>
            <p class="rs-note">Reservation deadline <strong><?= ce_reservation_date($booking['reservation_expires_at'], true) ?></strong></p>
          <?php endif ?>
          <div class="rs-actions">
            <?php if ($canPayOnline && !$authorized): ?>
              <?php if (ce_payment_razorpay_configured()): ?>
                <a class="ce-button ce-button-gold" href="payment_checkout.php?id=<?= (int)$booking['id'] ?>"><?= $booking['payment_status'] === 'Payment Failed' ? 'Retry online payment' : 'Pay Online' ?> · TEST</a>
              <?php else: ?>
                <p class="rs-note">Razorpay TEST checkout is currently unavailable.</p>
              <?php endif ?>
            <?php endif ?>
            <button type="button" class="ce-button ce-button-outline" onclick="window.print()"><i class="fa fa-print" aria-hidden="true"></i> Print / Save as PDF</button>
            <?php if ($booking['payment_status'] === 'Payment Pending'): ?>
              <a class="rs-link" href="receipt.php?id=<?= (int)$booking['id'] ?>">Refresh status</a>
            <?php endif ?>
          </div>
        </div>
      </article>
    <?php endif ?>
  </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>
