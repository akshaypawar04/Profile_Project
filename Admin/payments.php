<?php
require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/payment_gateway.php';
ce_require_admin();
require_once __DIR__ . '/layout.php';

if (!ce_payment_expire_reservations($con)) {
    ce_staff_failure(503, 'Payment management is temporarily unavailable.');
}

$filter = (string)($_GET['status'] ?? '');
$search = trim((string)($_GET['q'] ?? ''));
$dateFrom = trim((string)($_GET['from'] ?? ''));
$dateTo = trim((string)($_GET['to'] ?? ''));
$allowedStatuses = ['Pending','Authorized','Captured','Failed','Expired','Refund Required'];
$errors = [];
if ($filter !== '' && !in_array($filter, $allowedStatuses, true)) {
    $errors[] = 'Choose a valid payment status.';
    $filter = '';
}
foreach (['from' => $dateFrom, 'to' => $dateTo] as $label => $dateValue) {
    if ($dateValue !== '') {
        $date = DateTime::createFromFormat('!Y-m-d', $dateValue);
        if (!$date || $date->format('Y-m-d') !== $dateValue) {
            $errors[] = 'Use valid dates for the date filters.';
            if ($label === 'from') {
                $dateFrom = '';
            } else {
                $dateTo = '';
            }
        }
    }
}
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    $errors[] = 'The start date must be on or before the end date.';
}

$metricsResult = mysqli_query($con, "SELECT
    COUNT(DISTINCT CASE WHEN a.status='Captured' AND a.reconciliation_status='None' THEN a.id END) AS verified_count,
    COALESCE(SUM(CASE WHEN a.status='Captured' THEN a.captured_amount_paise ELSE 0 END),0) AS collected_paise,
    COUNT(DISTINCT CASE WHEN o.status='Created' AND o.expires_at>NOW()
        AND (a.id IS NULL OR a.status IN ('Created','Authorized')) THEN o.id END) AS pending_count,
    COUNT(DISTINCT CASE WHEN a.status='Failed' THEN a.id END) AS failed_count
    FROM ce_payment_orders o LEFT JOIN ce_payment_attempts a ON a.payment_order_id=o.id");
if (!$metricsResult) {
    error_log('Admin payment summary query failed.');
    ce_staff_failure(503, 'Payment management is temporarily unavailable.');
}
$metrics = mysqli_fetch_assoc($metricsResult);

$conditions = [];
$params = [];
$types = '';
if ($filter === 'Pending') {
    $conditions[] = "o.status='Created' AND (a.id IS NULL OR a.status IN ('Created','Authorized'))";
} elseif ($filter === 'Refund Required') {
    $conditions[] = "a.reconciliation_status='Refund Required'";
} elseif ($filter === 'Expired') {
    $conditions[] = "o.status='Expired'";
} elseif ($filter !== '') {
    $conditions[] = 'a.status=?';
    $types .= 's';
    $params[] = $filter;
}
if ($search !== '') {
    $conditions[] = '(CAST(b.id AS CHAR) LIKE ? OR b.nm LIKE ? OR b.email LIKE ?
        OR o.provider_order_id LIKE ? OR a.provider_payment_id LIKE ? OR a.transaction_reference LIKE ?)';
    $like = '%' . $search . '%';
    $types .= 'ssssss';
    array_push($params, $like, $like, $like, $like, $like, $like);
}
if ($dateFrom !== '') {
    $conditions[] = 'DATE(COALESCE(a.created_at,o.created_at))>=?';
    $types .= 's';
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $conditions[] = 'DATE(COALESCE(a.created_at,o.created_at))<=?';
    $types .= 's';
    $params[] = $dateTo;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$page = max(1, min(100000, (int)filter_input(INPUT_GET,'page',FILTER_VALIDATE_INT)));
$size = 25;
$offset = ($page - 1) * $size;
$sql = "SELECT o.id AS order_row_id,o.booking_id,o.provider_order_id,o.amount_paise,o.currency,
        o.status AS order_status,o.created_at AS order_created_at,b.nm,b.email,b.payment_status,
        a.id AS attempt_id,a.provider_payment_id,a.status AS attempt_status,a.reconciliation_status,
        a.captured_amount_paise,a.method,a.transaction_reference,a.failure_code,a.captured_at,
        a.created_at AS attempt_created_at
    FROM ce_payment_orders o JOIN booking b ON b.id=o.booking_id
    LEFT JOIN ce_payment_attempts a ON a.payment_order_id=o.id
    $where ORDER BY COALESCE(a.created_at,o.created_at) DESC,o.id DESC,a.id DESC LIMIT 26 OFFSET $offset";
$rowsStmt = mysqli_prepare($con, $sql);
if (!$rowsStmt) {
    error_log('Admin payment history query could not be prepared.');
    ce_staff_failure(503, 'Payment management is temporarily unavailable.');
}
if ($params) {
    $bind = [$types];
    foreach ($params as $index => &$param) {
        $bind[] = &$param;
    }
    if (!call_user_func_array([$rowsStmt, 'bind_param'], $bind)) {
        error_log('Admin payment history filters could not be bound.');
        ce_staff_failure(503, 'Payment management is temporarily unavailable.');
    }
}
if (!mysqli_stmt_execute($rowsStmt)) {
    error_log('Admin payment history query failed.');
    ce_staff_failure(503, 'Payment management is temporarily unavailable.');
}
$payments = mysqli_stmt_get_result($rowsStmt);
include __DIR__ . '/header.php';
?>
<section class="ce-admin-dashboard ce-admin-payments">
  <h1 class="ce-admin-heading">Payment management</h1>
  <?php foreach ($errors as $error): ?><div class="alert alert-danger" role="alert"><?=ce_e($error)?></div><?php endforeach ?>
  <div class="ce-kpis" aria-label="Verified payment summary">
    <div class="ce-kpi"><span>Verified payments</span><strong><?=number_format((int)$metrics['verified_count'])?></strong></div>
    <div class="ce-kpi"><span>Total collected</span><strong>₹<?=number_format(((int)$metrics['collected_paise']) / 100, 2)?></strong></div>
    <div class="ce-kpi"><span>Pending payments</span><strong><?=number_format((int)$metrics['pending_count'])?></strong></div>
    <div class="ce-kpi"><span>Failed attempts</span><strong><?=number_format((int)$metrics['failed_count'])?></strong></div>
  </div>
  <form method="get" class="ce-payment-filters">
    <label>Search<input type="search" name="q" value="<?=ce_e($search)?>" placeholder="Booking, customer, order or transaction"></label>
    <label>Status<select name="status"><option value="">All</option><?php foreach ($allowedStatuses as $status): ?><option value="<?=ce_e($status)?>"<?=$filter === $status ? ' selected' : ''?>><?=ce_e($status)?></option><?php endforeach ?></select></label>
    <label>From<input type="date" name="from" value="<?=ce_e($dateFrom)?>"></label>
    <label>To<input type="date" name="to" value="<?=ce_e($dateTo)?>"></label>
    <button class="ce-button ce-button-gold">Apply filters</button>
    <a class="ce-button ce-button-outline" href="payments.php">Clear</a>
  </form>
  <nav aria-label="Payment pages">
    <?php if ($page > 1): ?><a href="?<?=ce_e(http_build_query(['page'=>$page-1]+$_GET))?>">← Previous</a><?php endif ?>
    Page <?= $page ?>
    <?php if ($payments->num_rows > $size): ?><a href="?<?=ce_e(http_build_query(['page'=>$page+1]+$_GET))?>">Next →</a><?php endif ?>
  </nav>
  <div class="ce-admin-table-wrap"><table class="table ce-admin-table">
    <thead><tr><th>Booking / customer</th><th>Order</th><th>Amount</th><th>Status</th><th>Transaction reference</th><th>Created</th><th>Details</th></tr></thead>
    <tbody>
    <?php if (mysqli_num_rows($payments) === 0): ?><tr><td colspan="7">No matching payments.</td></tr><?php endif ?>
    <?php while ($size-- > 0 && $payment = mysqli_fetch_assoc($payments)):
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
      <tr>
        <td>#<?=(int)$payment['booking_id']?> · <?=ce_e($payment['nm'])?><small><?=ce_e($payment['email'])?></small></td>
        <td><?=ce_e($payment['provider_order_id'])?><small><?=ce_e($payment['payment_status'])?></small></td>
        <td>₹<?=number_format($amountPaise / 100, 2)?> <?=ce_e($payment['currency'])?></td>
        <td><?=ce_staff_status($status)?><?php if ($payment['method']): ?><small><?=ce_e($payment['method'])?></small><?php endif ?></td>
        <td><?=ce_e($payment['transaction_reference'] ?: $payment['provider_payment_id'] ?: '-')?></td>
        <td><?=ce_e($payment['captured_at'] ?: $payment['attempt_created_at'] ?: $payment['order_created_at'])?></td>
        <td><a href="payment_details.php?id=<?=(int)$payment['order_row_id']?>">View details</a></td>
      </tr>
    <?php endwhile ?>
    </tbody>
  </table></div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
