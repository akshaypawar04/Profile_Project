<?php
require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/payment_gateway.php';
ce_require_admin();
require_once __DIR__ . '/layout.php';

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId || $orderId < 1) {
    ce_staff_failure(400, 'A valid payment order is required.');
}
$stmt = mysqli_prepare($con, 'SELECT o.id,o.booking_id,o.provider_order_id,o.amount_paise,o.currency,
        o.status AS order_status,o.expires_at,o.created_at AS order_created_at,b.nm,b.email,b.thm_nm,
        b.event_type,b.date,b.price,b.status AS booking_status,b.payment_status,b.payment_method
    FROM ce_payment_orders o JOIN booking b ON b.id=o.booking_id WHERE o.id=?');
if (!$stmt) {
    error_log('Admin payment detail query could not be prepared.');
    ce_staff_failure(503, 'Payment details are temporarily unavailable.');
}
mysqli_stmt_bind_param($stmt, 'i', $orderId);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Admin payment detail query failed.');
    ce_staff_failure(503, 'Payment details are temporarily unavailable.');
}
$order = mysqli_stmt_get_result($stmt)->fetch_assoc();
if (!$order) {
    ce_staff_failure(404, 'Payment order not found.');
}

$attemptStmt = mysqli_prepare($con, 'SELECT id,provider_payment_id,amount_paise,captured_amount_paise,currency,
        status,reconciliation_status,method,transaction_reference,failure_code,captured_at,created_at
    FROM ce_payment_attempts WHERE payment_order_id=? ORDER BY id DESC');
mysqli_stmt_bind_param($attemptStmt, 'i', $orderId);
if (!mysqli_stmt_execute($attemptStmt)) {
    error_log('Admin payment attempts query failed.');
    ce_staff_failure(503, 'Payment details are temporarily unavailable.');
}
$attempts = mysqli_stmt_get_result($attemptStmt);

$eventStmt = mysqli_prepare($con, 'SELECT event_type,status,amount_paise,provider_event_id,created_at
    FROM ce_payment_events WHERE payment_order_id=? ORDER BY id DESC');
mysqli_stmt_bind_param($eventStmt, 'i', $orderId);
if (!mysqli_stmt_execute($eventStmt)) {
    error_log('Admin payment event query failed.');
    ce_staff_failure(503, 'Payment details are temporarily unavailable.');
}
$events = mysqli_stmt_get_result($eventStmt);
$refundStmt = mysqli_prepare($con, 'SELECT r.id,r.payment_attempt_id,r.provider_refund_id,r.receipt,r.amount_paise,
        r.currency,r.status,r.reason,r.failure_code,r.created_at,r.processed_at
    FROM ce_payment_refunds r
    JOIN ce_payment_attempts a ON a.id=r.payment_attempt_id
    WHERE a.payment_order_id=? ORDER BY r.id DESC');
if (!$refundStmt) {
    error_log('Admin payment refund query could not be prepared.');
    ce_staff_failure(503, 'Payment details are temporarily unavailable.');
}
mysqli_stmt_bind_param($refundStmt, 'i', $orderId);
if (!mysqli_stmt_execute($refundStmt)) {
    error_log('Admin payment refund query failed.');
    ce_staff_failure(503, 'Payment details are temporarily unavailable.');
}
$refundRows = mysqli_stmt_get_result($refundStmt);
$refunds = [];
$refundTotals = [];
while ($refund = mysqli_fetch_assoc($refundRows)) {
    $refunds[] = $refund;
    $attemptId = (int)$refund['payment_attempt_id'];
    $refundTotals[$attemptId]['reserved'] = ($refundTotals[$attemptId]['reserved'] ?? 0)
        + (in_array($refund['status'], ['Pending','Processed'], true) ? (int)$refund['amount_paise'] : 0);
    if ($refund['status'] === 'Pending') {
        $refundTotals[$attemptId]['pending'] = $refund;
    }
}
$flash = $_SESSION['ce_payment_flash'] ?? null;
unset($_SESSION['ce_payment_flash']);
include __DIR__ . '/header.php';
?>
<section class="ce-admin-dashboard ce-admin-payment-details">
  <p><a href="payments.php">← Payment management</a></p>
  <h1 class="ce-admin-heading">Payment order #<?=(int)$order['id']?></h1>
  <?php if (is_array($flash)): ?><div class="alert alert-<?=ce_e($flash['status'] ?? 'info')?>" role="status"><?=ce_e($flash['message'] ?? '')?></div><?php endif ?>
  <div class="ce-premium-card">
    <h2>Booking #<?=(int)$order['booking_id']?> · <?=ce_e($order['thm_nm'])?></h2>
    <dl>
      <dt>Customer</dt><dd><?=ce_e($order['nm'])?> · <?=ce_e($order['email'])?></dd>
      <dt>Event</dt><dd><?=ce_e($order['event_type'])?> · <?=ce_e($order['date'])?></dd>
      <dt>Booking status</dt><dd><?=ce_staff_status($order['booking_status'])?>  <?=ce_staff_status($order['payment_status'])?></dd>
      <dt>Booking payment method</dt><dd><?=ce_e($order['payment_method'])?></dd>
      <dt>Order reference</dt><dd><?=ce_e($order['provider_order_id'])?></dd>
      <dt>Order amount</dt><dd>₹<?=number_format(((int)$order['amount_paise']) / 100, 2)?> <?=ce_e($order['currency'])?></dd>
      <dt>Order status</dt><dd><?=ce_staff_status($order['order_status'])?></dd>
      <dt>Reservation expiry</dt><dd><?=ce_e($order['expires_at'] ?: 'Not set')?></dd>
      <dt>Created</dt><dd><?=ce_e($order['order_created_at'])?></dd>
    </dl>
    <?php if (ce_payment_razorpay_configured()): ?>
      <form method="post" action="payment_refund.php">
        <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
        <input type="hidden" name="action" value="sync_order">
        <input type="hidden" name="order_id" value="<?=(int)$orderId?>">
        <button type="submit">Reconcile with Razorpay TEST</button>
      </form>
    <?php endif ?>
  </div>
  <h2>Payment attempts</h2>
  <div class="ce-admin-table-wrap"><table class="table ce-admin-table">
    <thead><tr><th>Payment ID</th><th>Status</th><th>Captured</th><th>Method</th><th>Transaction reference</th><th>Reconciliation</th><th>Created</th></tr></thead>
    <tbody>
    <?php if (mysqli_num_rows($attempts) === 0): ?><tr><td colspan="7">No payment attempt has been recorded.</td></tr><?php endif ?>
    <?php while ($attempt = mysqli_fetch_assoc($attempts)):
      $attemptId = (int)$attempt['id'];
      $capturedPaise = (int)($attempt['captured_amount_paise'] ?? 0);
      $reservedPaise = (int)($refundTotals[$attemptId]['reserved'] ?? 0);
      $remainingPaise = max(0, $capturedPaise - $reservedPaise);
      $pendingRefund = $refundTotals[$attemptId]['pending'] ?? null;
    ?>
      <tr>
        <td><?=ce_e($attempt['provider_payment_id'])?></td><td><?=ce_staff_status($attempt['status'])?></td>
        <td>₹<?=number_format($capturedPaise / 100, 2)?></td>
        <td><?=ce_e($attempt['method'] ?: '-')?></td><td><?=ce_e($attempt['transaction_reference'] ?: '-')?></td>
        <td><?=ce_e($attempt['reconciliation_status'])?><?= $attempt['failure_code'] ? '<br>' . ce_e($attempt['failure_code']) : '' ?></td>
        <td><?=ce_e($attempt['captured_at'] ?: $attempt['created_at'])?></td>
      </tr>
      <?php if ($attempt['status'] === 'Captured' && $attempt['currency'] === 'INR' && ce_payment_razorpay_configured()): ?>
        <tr><td colspan="7">
          <?php if ($pendingRefund): ?>
            <p>Refund request <?=ce_e($pendingRefund['receipt'])?> is pending. Reconcile it before requesting another refund.</p>
            <form method="post" action="payment_refund.php" class="ce-inline-form">
              <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
              <input type="hidden" name="action" value="reconcile">
              <input type="hidden" name="refund_id" value="<?=(int)$pendingRefund['id']?>">
              <button class="ce-button ce-button-outline" type="submit">Reconcile refund with Razorpay</button>
            </form>
          <?php elseif ($remainingPaise > 0): ?>
            <p>Remaining refundable balance: ₹<?=number_format($remainingPaise / 100, 2)?></p>
            <form method="post" action="payment_refund.php" class="ce-payment-filters" data-confirm="Submit this refund to Razorpay TEST?">
              <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
              <input type="hidden" name="action" value="request">
              <input type="hidden" name="attempt_id" value="<?=$attemptId?>">
              <input type="hidden" name="request_token" value="<?=ce_e(bin2hex(random_bytes(16)))?>">
              <label>Refund amount (INR)<input type="number" name="amount" min="0.01" max="<?=number_format($remainingPaise / 100, 2, '.', '')?>" step="0.01" required></label>
              <label>Reason<input type="text" name="reason" maxlength="255" required></label>
              <button class="ce-button ce-button-gold" type="submit">Request TEST refund</button>
            </form>
          <?php else: ?>
            <p>No refundable balance remains.</p>
          <?php endif ?>
        </td></tr>
      <?php endif ?>
    <?php endwhile ?>
    </tbody>
  </table></div>
  <h2>Refund history</h2>
  <div class="ce-admin-table-wrap"><table class="table ce-admin-table">
    <thead><tr><th>Receipt / gateway ID</th><th>Amount</th><th>Status</th><th>Reason</th><th>Failure code</th><th>Created / processed</th></tr></thead>
    <tbody>
    <?php if (!$refunds): ?><tr><td colspan="6">No refund requests recorded.</td></tr><?php endif ?>
    <?php foreach ($refunds as $refund): ?>
      <tr>
        <td><?=ce_e($refund['receipt'])?><small><?=ce_e($refund['provider_refund_id'] ?: 'Awaiting provider ID')?></small></td>
        <td>₹<?=number_format(((int)$refund['amount_paise']) / 100, 2)?> <?=ce_e($refund['currency'])?></td>
        <td><?=ce_staff_status($refund['status'])?></td><td><?=ce_e($refund['reason'])?></td>
        <td><?=ce_e($refund['failure_code'] ?: '-')?></td><td><?=ce_e($refund['processed_at'] ?: $refund['created_at'])?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
  <h2>Payment event timeline</h2>
  <div class="ce-admin-table-wrap"><table class="table ce-admin-table">
    <thead><tr><th>Event</th><th>Status</th><th>Amount</th><th>Provider event ID</th><th>Recorded</th></tr></thead>
    <tbody>
    <?php if (mysqli_num_rows($events) === 0): ?><tr><td colspan="5">No payment events recorded.</td></tr><?php endif ?>
    <?php while ($event = mysqli_fetch_assoc($events)): ?>
      <tr><td><?=ce_e($event['event_type'])?></td><td><?=ce_staff_status($event['status'])?></td>
        <td><?=$event['amount_paise'] === null ? '-' : '₹' . number_format(((int)$event['amount_paise']) / 100, 2)?></td>
        <td><?=ce_e($event['provider_event_id'] ?: '-')?></td><td><?=ce_e($event['created_at'])?></td>
      </tr>
    <?php endwhile ?>
    </tbody>
  </table></div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
