<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/reservation_view.php';
require_once __DIR__ . '/app/payment_gateway.php';
ce_require_customer();

if (!ce_payment_expire_reservations($con)) {
    http_response_code(503);
    ce_reservation_unavailable('Payment history is temporarily unavailable.');
}

$customerId = (int)$_SESSION['customer_id'];
$stmt = mysqli_prepare($con, 'SELECT o.id,o.booking_id,o.provider_order_id,o.amount_paise,o.currency,o.status AS order_status,
        o.created_at AS order_created_at,a.provider_payment_id,a.captured_amount_paise,a.status AS attempt_status,
        a.reconciliation_status,a.method,a.transaction_reference,a.failure_code,a.captured_at,a.created_at AS attempt_created_at,
        b.thm_nm,b.event_type,b.date,b.payment_status
    FROM ce_payment_orders o
    JOIN booking b ON b.id=o.booking_id
    LEFT JOIN ce_payment_attempts a ON a.payment_order_id=o.id
    WHERE b.customer_id=? ORDER BY o.id DESC,a.id DESC');
if (!$stmt) {
    error_log('Customer payment history query could not be prepared.');
    http_response_code(503);
    ce_reservation_unavailable('Payment history is temporarily unavailable.');
}
mysqli_stmt_bind_param($stmt, 'i', $customerId);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Customer payment history query failed.');
    http_response_code(503);
    ce_reservation_unavailable('Payment history is temporarily unavailable.');
}
$payments = mysqli_stmt_get_result($stmt);
include __DIR__ . '/header.php';
?>
<main class="rs-page">
  <div class="rs-wrap rs-compact">
    <header class="rs-header">
      <div>
        <a class="rs-link" href="profile.php"><i class="fa fa-angle-left" aria-hidden="true"></i> My bookings</a>
        <h1>Payment history</h1>
      </div>
      <span class="rs-test">Razorpay TEST</span>
    </header>
    <?php if (mysqli_num_rows($payments) === 0): ?>
      <section class="rs-panel rs-empty">
        <i class="fa fa-credit-card" aria-hidden="true"></i>
        <h2>No online payments yet</h2>
        <p>You’ll find your Pay Later reservations in My bookings.</p>
        <a href="profile.php" class="ce-button ce-button-outline">View my bookings</a>
      </section>
    <?php else: ?>
      <div class="rs-history">
        <?php while ($payment = mysqli_fetch_assoc($payments)):
        $status = $payment['reconciliation_status'] === 'Refund Required'
            ? 'Refund Required'
            : ($payment['attempt_status'] ?: ($payment['order_status'] === 'Created' ? 'Pending' : $payment['order_status']));
        if ($status === 'Created') {
            $status = 'Pending';
        }
        $amountPaise = $payment['captured_amount_paise'] !== null
            ? (int)$payment['captured_amount_paise']
            : (int)$payment['amount_paise'];
      ?>
        <article class="rs-panel rs-inset rs-entry">
          <div class="rs-row">
            <p class="ce-kicker">Booking #<?= (int)$payment['booking_id'] ?></p>
            <?php ce_reservation_status($status) ?>
          </div>
          <h2><?= ce_e($payment['thm_nm']) ?></h2>
          <div class="rs-row">
            <span><?= ce_e($payment['event_type']) ?> · <?= ce_reservation_date($payment['date']) ?></span>
            <strong>₹<?= number_format($amountPaise / 100, 2) ?> <?= ce_e($payment['currency']) ?></strong>
          </div>
          <dl class="rs-lines">
            <div><dt>Started</dt><dd><?= ce_reservation_date($payment['attempt_created_at'] ?: $payment['order_created_at'], true) ?></dd></div>
            <?php if ($payment['method']): ?><div><dt>Method</dt><dd><?= ce_e($payment['method']) ?></dd></div><?php endif ?>
            <?php if ($payment['transaction_reference']): ?><div><dt>Reference</dt><dd><?= ce_e($payment['transaction_reference']) ?></dd></div><?php endif ?>
            <?php if ($payment['captured_at']): ?><div><dt>Captured</dt><dd><?= ce_reservation_date($payment['captured_at'], true) ?></dd></div><?php endif ?>
          </dl>
          <?php if ($status === 'Refund Required'): ?><div role="status" class="ce-alert error">Contact support before submitting another payment.</div><?php endif ?>
          <div class="rs-actions"><a class="ce-button ce-button-outline" href="receipt.php?id=<?= (int)$payment['booking_id'] ?>">View booking receipt</a></div>
        </article>
        <?php endwhile ?>
      </div>
    <?php endif ?>
  </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>
