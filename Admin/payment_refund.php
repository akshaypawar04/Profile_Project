<?php
require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/payment_gateway.php';
ce_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ce_csrf_verify()) {
    http_response_code(400);
    exit('Invalid refund request.');
}

$action = (string)($_POST['action'] ?? '');
$message = '';
$status = 'error';
$orderRowId = 0;
try {
    if (!ce_rate_allowed('admin-payment-' . (int)$_SESSION['admin_id'], 30)) {
        throw new DomainException('Please wait a few minutes before trying another payment request.');
    }
    if ($action === 'sync_order') {
        $orderRowId = (int)filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$orderRowId) throw new DomainException('Choose an order to reconcile.');
        $result = ce_payment_reconcile_order($con, $orderRowId);
    } elseif ($action === 'request') {
        $attemptId = filter_var($_POST['attempt_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $amount = $_POST['amount'] ?? null;
        $reason = $_POST['reason'] ?? null;
        $requestToken = $_POST['request_token'] ?? null;
        if ($attemptId === false || !is_string($amount) || !is_string($reason) || !is_string($requestToken)) {
            throw new DomainException('Enter a valid refund amount and reason.');
        }
        $result = ce_payment_request_refund(
            $con,
            (int)$attemptId,
            ce_payment_amount_to_paise($amount),
            (int)$_SESSION['admin_id'],
            $reason,
            $requestToken
        );
        $orderStmt = ce_payment_db_prepare($con, 'SELECT payment_order_id FROM ce_payment_attempts WHERE id=?');
        mysqli_stmt_bind_param($orderStmt, 'i', $attemptId);
        ce_payment_db_execute($orderStmt);
        $orderRowId = (int)(mysqli_stmt_get_result($orderStmt)->fetch_assoc()['payment_order_id'] ?? 0);
    } elseif ($action === 'reconcile') {
        $refundId = filter_var($_POST['refund_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($refundId === false) {
            throw new DomainException('Choose a valid refund request.');
        }
        $result = ce_payment_reconcile_refund($con, (int)$refundId);
        $orderStmt = ce_payment_db_prepare($con, 'SELECT a.payment_order_id FROM ce_payment_refunds r
            JOIN ce_payment_attempts a ON a.id=r.payment_attempt_id WHERE r.id=?');
        mysqli_stmt_bind_param($orderStmt, 'i', $refundId);
        ce_payment_db_execute($orderStmt);
        $orderRowId = (int)(mysqli_stmt_get_result($orderStmt)->fetch_assoc()['payment_order_id'] ?? 0);
    } else {
        throw new DomainException('Choose a supported refund action.');
    }
    $status = $result['status'] === 'processed'
        ? 'success'
        : ($result['status'] === 'failed' ? 'danger' : 'warning');
    $message = (string)$result['message'];
} catch (DomainException $exception) {
    $message = $exception->getMessage();
} catch (Throwable $exception) {
    error_log('Payment operation could not be confirmed.');
    $message = 'We could not verify the result. Reconcile this order before submitting a new request.';
}

if ($orderRowId > 0) {
    $_SESSION['ce_payment_flash'] = ['status' => $status, 'message' => $message];
    ce_redirect('payment_details.php?id=' . $orderRowId);
}

http_response_code(400);
echo ce_e($message !== '' ? $message : 'Refund status could not be confirmed.');
