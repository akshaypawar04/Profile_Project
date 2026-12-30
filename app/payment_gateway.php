<?php
declare(strict_types=1);

use Razorpay\Api\Api;
use Razorpay\Api\Errors\Error as RazorpayError;
use Razorpay\Api\Errors\SignatureVerificationError;
use WpOrg\Requests\Exception as RazorpayTransportError;

require_once __DIR__ . '/timezone.php';

function ce_payment_private_values(): array
{
    static $values;
    if (isset($values)) {
        return $values;
    }

    $configuredPath = getenv('CE_PAYMENT_CONFIG_FILE');
    $path = is_string($configuredPath) && $configuredPath !== ''
        ? $configuredPath
        : dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'classic-events-payment.env';
    $resolvedPath = realpath($path);
    if ($resolvedPath === false) {
        return $values = [];
    }

    $documentRoot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($documentRoot !== false) {
        $root = rtrim(str_replace('\\', '/', $documentRoot), '/') . '/';
        $candidate = str_replace('\\', '/', $resolvedPath);
        if (strncasecmp($candidate, $root, strlen($root)) === 0) {
            error_log('Payment configuration must be stored outside the public document root.');
            return $values = [];
        }
    }

    $lines = file($resolvedPath, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        error_log('Payment configuration file could not be read.');
        return $values = [];
    }

    $values = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || $line[0] === ';') {
            continue;
        }
        if (!preg_match('/^([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/', $line, $match)) {
            continue;
        }
        $value = trim($match[2]);
        if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"')
            || ($value[0] === "'" && substr($value, -1) === "'"))) {
            $value = substr($value, 1, -1);
        }
        $values[$match[1]] = $value;
    }

    return $values;
}

function ce_payment_config(string $key, string $default = ''): string
{
    $environmentValue = getenv($key);
    if (is_string($environmentValue) && $environmentValue !== '') {
        return $environmentValue;
    }

    return ce_payment_private_values()[$key] ?? $default;
}

function ce_payment_mode(): string
{
    return strtolower(ce_payment_config('RAZORPAY_MODE', 'test')) === 'test' ? 'test' : 'disabled';
}

function ce_payment_razorpay_configured(): bool
{
    return ce_payment_mode() === 'test'
        && preg_match('/^rzp_test_[A-Za-z0-9]+$/', ce_payment_config('RAZORPAY_KEY_ID')) === 1
        && ce_payment_config('RAZORPAY_KEY_SECRET') !== ''
        && ce_payment_config('RAZORPAY_WEBHOOK_SECRET') !== '';
}

function ce_payment_load_sdk(): void
{
    $autoload = __DIR__ . '/../third_party/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('The Razorpay PHP SDK is not installed.');
    }
    require_once $autoload;
}

function ce_payment_api(): Api
{
    if (!ce_payment_razorpay_configured()) {
        throw new RuntimeException('Razorpay test payments are not configured.');
    }

    ce_payment_load_sdk();
    return new Api(ce_payment_config('RAZORPAY_KEY_ID'), ce_payment_config('RAZORPAY_KEY_SECRET'));
}

function ce_payment_amount_to_paise(string $amount, bool $allowZero = false): int
{
    $amount = trim($amount);
    if (!preg_match('/^(0|[1-9][0-9]{0,9})(?:\.([0-9]{1,2}))?$/', $amount, $matches)) {
        throw new DomainException('The stored booking amount is invalid.');
    }

    $rupees = (int)$matches[1];
    if ($rupees > intdiv(PHP_INT_MAX - 99, 100)) {
        throw new DomainException('The stored booking amount is outside the supported range.');
    }
    $fraction = str_pad($matches[2] ?? '', 2, '0');
    $paise = ($rupees * 100) + (int)$fraction;
    if ($paise < 1 && !$allowZero) {
        throw new DomainException('The booking amount must be greater than zero.');
    }

    return $paise;
}

function ce_payment_db_prepare(mysqli $con, string $sql): mysqli_stmt
{
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        error_log('Payment database statement could not be prepared.');
        throw new RuntimeException('Payment information is temporarily unavailable.');
    }
    return $stmt;
}

function ce_payment_db_execute(mysqli_stmt $stmt): void
{
    if (!mysqli_stmt_execute($stmt)) {
        error_log('Payment database statement failed.');
        throw new RuntimeException('Payment information is temporarily unavailable.');
    }
}

function ce_payment_booking_for_customer(mysqli $con, int $bookingId, int $customerId): ?array
{
    $stmt = ce_payment_db_prepare($con, 'SELECT id,customer_id,nm,email,mo,thm_nm,event_type,price,date,status,payment_status,payment_method,reservation_expires_at,cancel_requested_at
        FROM booking WHERE id=? AND customer_id=?');
    mysqli_stmt_bind_param($stmt, 'ii', $bookingId, $customerId);
    ce_payment_db_execute($stmt);
    $booking = mysqli_stmt_get_result($stmt)->fetch_assoc();
    return $booking ?: null;
}

function ce_payment_booking_amount(mysqli $con, int $bookingId): int
{
    $stmt = ce_payment_db_prepare($con, 'SELECT b.price,COALESCE(SUM(a.line_total),0) AS add_on_total
        FROM booking b LEFT JOIN booking_catalogue_addons a ON a.booking_id=b.id
        WHERE b.id=? GROUP BY b.id');
    mysqli_stmt_bind_param($stmt, 'i', $bookingId);
    ce_payment_db_execute($stmt);
    $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
    if (!$row) {
        throw new DomainException('The booking could not be found.');
    }

    $totalPaise = ce_payment_amount_to_paise((string)$row['price']);
    $addonsPaise = ce_payment_amount_to_paise((string)$row['add_on_total'], true);
    if ($addonsPaise > $totalPaise) {
        throw new DomainException('The stored booking total does not match its service charges.');
    }
    return $totalPaise;
}

function ce_payment_record_event(
    mysqli $con,
    int $orderRowId,
    ?int $attemptRowId,
    string $eventType,
    string $status,
    ?int $amountPaise,
    ?string $providerEventId,
    string $idempotencySeed
): void {
    $idempotencyKey = hash('sha256', $idempotencySeed);
    $stmt = ce_payment_db_prepare($con, 'INSERT IGNORE INTO ce_payment_events
        (payment_order_id,payment_attempt_id,idempotency_key,provider_event_id,event_type,status,amount_paise)
        VALUES (?,?,?,?,?,?,?)');
    mysqli_stmt_bind_param($stmt, 'iissssi', $orderRowId, $attemptRowId, $idempotencyKey, $providerEventId, $eventType, $status, $amountPaise);
    ce_payment_db_execute($stmt);
}

function ce_payment_expire_reservations(mysqli $con): bool
{
    if (!mysqli_begin_transaction($con)) {
        error_log('Payment reservation expiry transaction could not be started.');
        return false;
    }

    $committed = false;
    try {
        $expiredOrders = mysqli_query($con, "SELECT id,booking_id,provider_order_id,amount_paise
            FROM ce_payment_orders WHERE status='Created' AND expires_at IS NOT NULL AND expires_at<=NOW() FOR UPDATE");
        if (!$expiredOrders) {
            throw new RuntimeException('Expired payment orders could not be loaded.');
        }
        while ($order = mysqli_fetch_assoc($expiredOrders)) {
            $update = ce_payment_db_prepare($con, "UPDATE ce_payment_orders SET status='Expired'
                WHERE id=? AND status='Created'");
            $orderRowId = (int)$order['id'];
            mysqli_stmt_bind_param($update, 'i', $orderRowId);
            ce_payment_db_execute($update);
            if (mysqli_stmt_affected_rows($update) === 1) {
                ce_payment_record_event(
                    $con,
                    $orderRowId,
                    null,
                    'payment.order.expired',
                    'Expired',
                    (int)$order['amount_paise'],
                    null,
                    'expiry|' . $order['provider_order_id']
                );
            }
        }

        $expiredBookings = mysqli_query($con, "UPDATE booking b
            SET b.status='Cancelled',b.payment_status='Payment Expired',b.cancel_requested_at=NULL
            WHERE b.payment_method='Razorpay' AND b.reservation_expires_at IS NOT NULL
              AND b.reservation_expires_at<=NOW() AND b.status='Pending' AND b.payment_status IN ('Payment Pending','Payment Failed')
              AND NOT EXISTS (
                SELECT 1 FROM ce_payment_orders o
                JOIN ce_payment_attempts a ON a.payment_order_id=o.id
                WHERE o.booking_id=b.id AND a.status='Captured'
              )");
        if (!$expiredBookings) {
            throw new RuntimeException('Expired payment reservations could not be released.');
        }

        if (!mysqli_commit($con)) {
            throw new RuntimeException('Payment reservation expiry could not be committed.');
        }
        $committed = true;
        return true;
    } catch (RuntimeException $error) {
        error_log('Payment reservation expiry failed.');
        return false;
    } finally {
        if (!$committed) {
            mysqli_rollback($con);
        }
    }
}

function ce_payment_create_order(mysqli $con, int $bookingId, int $customerId): array
{
    if (!ce_payment_razorpay_configured()) {
        throw new DomainException('Online payment is unavailable until Razorpay TEST credentials are configured.');
    }

    $api = ce_payment_api();
    if (!mysqli_begin_transaction($con)) {
        error_log('Payment order transaction could not be started.');
        throw new RuntimeException('The payment order could not be created. Please try again.');
    }

    $committed = false;
    try {
        $bookingStmt = ce_payment_db_prepare($con, 'SELECT id,customer_id,price,status,payment_status,payment_method,reservation_expires_at,cancel_requested_at
            FROM booking WHERE id=? AND customer_id=? FOR UPDATE');
        mysqli_stmt_bind_param($bookingStmt, 'ii', $bookingId, $customerId);
        ce_payment_db_execute($bookingStmt);
        $booking = mysqli_stmt_get_result($bookingStmt)->fetch_assoc();
        if (!$booking) {
            throw new DomainException('This booking is unavailable.');
        }
        if (in_array($booking['status'], ['Cancelled','Rejected'], true)) {
            throw new DomainException('Cancelled bookings cannot be paid.');
        }
        if ($booking['cancel_requested_at'] !== null || $booking['payment_status'] === 'Payment Expired') {
            throw new DomainException('Payment is unavailable while your booking is closed or under cancellation review.');
        }
        if (in_array($booking['payment_status'], ['Paid','Recorded'], true)) {
            throw new DomainException('This booking is already paid.');
        }
        if (in_array($booking['payment_status'], ['Refunded','Partially Refunded','Refund Required'], true)) {
            throw new DomainException('This booking requires administrator payment review before another charge.');
        }

        $capturedStmt = ce_payment_db_prepare($con, "SELECT a.status FROM ce_payment_orders o
            JOIN ce_payment_attempts a ON a.payment_order_id=o.id
            WHERE o.booking_id=? AND a.status IN ('Captured','Authorized') LIMIT 1 FOR UPDATE");
        mysqli_stmt_bind_param($capturedStmt, 'i', $bookingId);
        ce_payment_db_execute($capturedStmt);
        if (mysqli_stmt_get_result($capturedStmt)->fetch_row()) {
            throw new DomainException('A payment for this booking is already authorized or captured. Check the payment history before retrying.');
        }

        $amountPaise = ce_payment_booking_amount($con, $bookingId);
        $activeStmt = ce_payment_db_prepare($con, "SELECT id,provider_order_id,amount_paise,expires_at
            FROM ce_payment_orders WHERE booking_id=? AND status='Created' AND expires_at>NOW()
            ORDER BY id DESC LIMIT 1 FOR UPDATE");
        mysqli_stmt_bind_param($activeStmt, 'i', $bookingId);
        ce_payment_db_execute($activeStmt);
        $activeOrder = mysqli_stmt_get_result($activeStmt)->fetch_assoc();
        if ($activeOrder) {
            if ((int)$activeOrder['amount_paise'] !== $amountPaise) {
                throw new DomainException('The booking amount changed. Contact support before paying.');
            }
            if ($booking['payment_method'] !== 'Razorpay') {
                $method = 'Razorpay';
                $expiry = $booking['status'] === 'Pending' ? $activeOrder['expires_at'] : null;
                $updateBooking = ce_payment_db_prepare($con, "UPDATE booking
                    SET payment_method=?,payment_status='Payment Pending',reservation_expires_at=?
                    WHERE id=?");
                mysqli_stmt_bind_param($updateBooking, 'ssi', $method, $expiry, $bookingId);
                ce_payment_db_execute($updateBooking);
            }
            if (!mysqli_commit($con)) {
                throw new RuntimeException('The payment order could not be confirmed.');
            }
            $committed = true;
            return [
                'order_id' => (string)$activeOrder['provider_order_id'],
                'amount_paise' => $amountPaise,
                'currency' => 'INR',
                'reused' => true,
            ];
        }

        $now = time();
        $reservationExpiry = $booking['status'] === 'Pending' && $booking['reservation_expires_at'] !== null
            ? strtotime((string)$booking['reservation_expires_at'])
            : false;
        if ($reservationExpiry !== false && $reservationExpiry <= $now) {
            throw new DomainException('This online reservation has expired. Create a new booking to try again.');
        }
        $expiresAt = date('Y-m-d H:i:s', $reservationExpiry === false ? $now + 1800 : min($now + 1800, $reservationExpiry));
        $receipt = 'CE-' . $bookingId . '-' . bin2hex(random_bytes(8));
        try {
            $providerOrder = $api->order->create([
                'receipt' => substr($receipt, 0, 40),
                'amount' => $amountPaise,
                'currency' => 'INR',
                'partial_payment' => false,
                'notes' => ['booking_id' => (string)$bookingId],
            ])->toArray();
        } catch (RazorpayError | RazorpayTransportError $error) {
            error_log('Razorpay test order request failed.');
            throw new RuntimeException('Razorpay could not create the payment order. Please try again.');
        }

        $providerOrderId = (string)($providerOrder['id'] ?? '');
        if (!preg_match('/^order_[A-Za-z0-9]+$/', $providerOrderId)
            || (int)($providerOrder['amount'] ?? 0) !== $amountPaise
            || strtoupper((string)($providerOrder['currency'] ?? '')) !== 'INR'
            || (string)($providerOrder['status'] ?? '') !== 'created') {
            error_log('Razorpay returned an invalid test order response.');
            throw new RuntimeException('Razorpay returned an invalid payment order. Please try again.');
        }

        $insert = ce_payment_db_prepare($con, "INSERT INTO ce_payment_orders
            (booking_id,provider_order_id,amount_paise,currency,status,expires_at)
            VALUES (?,?,?,'INR','Created',?)");
        mysqli_stmt_bind_param($insert, 'isis', $bookingId, $providerOrderId, $amountPaise, $expiresAt);
        ce_payment_db_execute($insert);
        $orderRowId = mysqli_insert_id($con);

        $method = 'Razorpay';
        $paymentStatus = 'Payment Pending';
        $updateBooking = ce_payment_db_prepare($con, 'UPDATE booking
            SET payment_method=?,payment_status=?,reservation_expires_at=? WHERE id=?');
        // An online payment attempt must never expire a previously confirmed event.
        $holdUntil = $booking['status'] === 'Pending' ? $expiresAt : null;
        mysqli_stmt_bind_param($updateBooking, 'sssi', $method, $paymentStatus, $holdUntil, $bookingId);
        ce_payment_db_execute($updateBooking);
        ce_payment_record_event($con, $orderRowId, null, 'payment.order.created', 'Created', $amountPaise, null, 'order|' . $providerOrderId);

        if (!mysqli_commit($con)) {
            throw new RuntimeException('The payment order could not be confirmed.');
        }
        $committed = true;

        return [
            'order_id' => $providerOrderId,
            'amount_paise' => $amountPaise,
            'currency' => 'INR',
            'reused' => false,
        ];
    } finally {
        if (!$committed) {
            mysqli_rollback($con);
        }
    }
}

function ce_payment_checkout_order_for_customer(mysqli $con, string $providerOrderId, int $bookingId, int $customerId): ?array
{
    $stmt = ce_payment_db_prepare($con, 'SELECT o.id,o.booking_id,o.provider_order_id,o.amount_paise,o.currency,o.status,o.expires_at,
            b.customer_id,b.status AS booking_status,b.payment_status,b.payment_method,b.reservation_expires_at
        FROM ce_payment_orders o JOIN booking b ON b.id=o.booking_id
        WHERE o.provider_order_id=? AND o.booking_id=? AND b.customer_id=?');
    mysqli_stmt_bind_param($stmt, 'sii', $providerOrderId, $bookingId, $customerId);
    ce_payment_db_execute($stmt);
    $order = mysqli_stmt_get_result($stmt)->fetch_assoc();
    return $order ?: null;
}

function ce_payment_provider_state(
    mysqli $con,
    array $payment,
    string $source,
    ?string $providerEventId,
    bool $transactionAlreadyOpen = false,
    ?int $providerEventCreatedAt = null
): array
{
    $providerOrderId = (string)($payment['order_id'] ?? '');
    $providerPaymentId = (string)($payment['id'] ?? '');
    $providerStatus = strtolower((string)($payment['status'] ?? ''));
    $providerCurrency = strtoupper((string)($payment['currency'] ?? ''));
    $providerAmount = filter_var($payment['amount'] ?? null, FILTER_VALIDATE_INT);
    if (!preg_match('/^order_[A-Za-z0-9]{1,184}$/D', $providerOrderId)
        || !preg_match('/^pay_[A-Za-z0-9]{1,186}$/D', $providerPaymentId)
        || !preg_match('/^[A-Z]{3}$/D', $providerCurrency)
        || !in_array($providerStatus, ['captured','authorized','created','failed'], true)
        || $providerAmount === false || $providerAmount < 1) {
        throw new DomainException('The provider payment details are incomplete.');
    }

    $ownsTransaction = !$transactionAlreadyOpen;
    if ($ownsTransaction && !mysqli_begin_transaction($con)) {
        error_log('Payment verification transaction could not be started.');
        throw new RuntimeException('Payment status is temporarily unavailable.');
    }
    $committed = false;
    try {
        $orderStmt = ce_payment_db_prepare($con, 'SELECT o.id,o.booking_id,o.provider_order_id,o.amount_paise,o.currency,o.status,o.expires_at,
                b.status AS booking_status,b.payment_status,b.reservation_expires_at,b.price
            FROM ce_payment_orders o JOIN booking b ON b.id=o.booking_id
            WHERE o.provider_order_id=? FOR UPDATE');
        mysqli_stmt_bind_param($orderStmt, 's', $providerOrderId);
        ce_payment_db_execute($orderStmt);
        $order = mysqli_stmt_get_result($orderStmt)->fetch_assoc();
        if (!$order || !hash_equals((string)$order['provider_order_id'], $providerOrderId)) {
            throw new DomainException('This provider order does not match a local booking.');
        }
        $orderRowId = (int)$order['id'];
        $expectedAmount = (int)$order['amount_paise'];
        $bookingId = (int)$order['booking_id'];
        $amountMatches = $providerAmount === $expectedAmount
            && ce_payment_amount_to_paise((string)$order['price']) === $expectedAmount
            && $providerCurrency === (string)$order['currency']
            && $providerCurrency === 'INR';

        $attemptStmt = ce_payment_db_prepare($con, 'SELECT id,payment_order_id,provider_payment_id,status,reconciliation_status,currency,captured_amount_paise
            FROM ce_payment_attempts WHERE provider_payment_id=? FOR UPDATE');
        mysqli_stmt_bind_param($attemptStmt, 's', $providerPaymentId);
        ce_payment_db_execute($attemptStmt);
        $attempt = mysqli_stmt_get_result($attemptStmt)->fetch_assoc();
        if ($attempt && ((int)$attempt['payment_order_id'] !== $orderRowId || $attempt['provider_payment_id'] !== $providerPaymentId)) {
            throw new DomainException('This payment ID is already linked to a different order.');
        }

        if (!$amountMatches && $providerStatus !== 'captured') {
            throw new DomainException('The provider payment amount or currency does not match the booking.');
        }

        if (!$attempt) {
            $initialStatus = $providerStatus === 'captured' ? 'Captured'
                : ($providerStatus === 'authorized' ? 'Authorized'
                    : ($providerStatus === 'created' ? 'Created' : 'Failed'));
            $insertAttempt = ce_payment_db_prepare($con, 'INSERT INTO ce_payment_attempts
                (payment_order_id,provider_payment_id,amount_paise,captured_amount_paise,currency,status,method,transaction_reference,failure_code,captured_at)
                VALUES (?,?,?,?,?,?,?,?,?,?)');
            $method = substr((string)($payment['method'] ?? ''), 0, 40);
            $transactionReference = $providerPaymentId;
            $failureCode = $providerStatus === 'failed' ? substr((string)($payment['error_code'] ?? ''), 0, 100) : null;
            $capturedAmount = $providerStatus === 'captured' ? $providerAmount : null;
            $capturedAt = null;
            mysqli_stmt_bind_param($insertAttempt, 'isiissssss', $orderRowId, $providerPaymentId, $expectedAmount, $capturedAmount, $providerCurrency, $initialStatus, $method, $transactionReference, $failureCode, $capturedAt);
            ce_payment_db_execute($insertAttempt);
            $attemptRowId = (int)mysqli_insert_id($con);
            $attemptStatus = $initialStatus;
            $reconciliationStatus = 'None';
        } else {
            $attemptRowId = (int)$attempt['id'];
            $attemptStatus = (string)$attempt['status'];
            $reconciliationStatus = (string)$attempt['reconciliation_status'];
        }

        $resultStatus = strtolower($attemptStatus);
        if ($attempt && $attemptStatus === 'Captured') {
            // Provider retries can arrive after a refund or a different payment. Keep the original
            // capture immutable. A new capture on a different transaction is reviewed below.
            if ($providerStatus === 'captured' && ((int)$attempt['captured_amount_paise'] !== $providerAmount
                || $attempt['currency'] !== $providerCurrency)) {
                throw new DomainException('The incoming payment conflicts with a saved capture.');
            }
            $resultStatus = $reconciliationStatus !== 'None' ? 'review'
                : (in_array($order['payment_status'], ['Refunded','Partially Refunded'], true) ? 'refunded' : 'paid');
        } elseif ($providerStatus === 'captured') {
            $reservationExpiry = $order['reservation_expires_at'] !== null
                ? strtotime((string)$order['reservation_expires_at'])
                : false;
            // Payment creation can predate capture. Only signed event time proves an earlier capture.
            $captureTimestamp = $providerEventCreatedAt ?? time();
            $paymentWasOnTime = $reservationExpiry === false
                || ($captureTimestamp > 0 && $captureTimestamp <= $reservationExpiry);
            $bookingActive = !in_array($order['booking_status'], ['Cancelled','Rejected'], true);

            $otherCaptureStmt = ce_payment_db_prepare($con, "SELECT a.id FROM ce_payment_attempts a
                JOIN ce_payment_orders o ON o.id=a.payment_order_id
                WHERE o.booking_id=? AND a.status='Captured' AND a.id<>? LIMIT 1 FOR UPDATE");
            mysqli_stmt_bind_param($otherCaptureStmt, 'ii', $bookingId, $attemptRowId);
            ce_payment_db_execute($otherCaptureStmt);
            $otherCapturedAttempt = mysqli_stmt_get_result($otherCaptureStmt)->fetch_assoc();
            $alreadyRefunded = in_array($order['payment_status'], ['Refunded','Partially Refunded'], true);
            $needsReview = !$amountMatches || !$bookingActive || !$paymentWasOnTime
                || $reconciliationStatus === 'Refund Required' || (bool)$otherCapturedAttempt
                || in_array($order['payment_status'], ['Recorded','Refund Required'], true)
                || $alreadyRefunded;
            $reconciliationStatus = $needsReview ? 'Refund Required' : 'None';
            $method = substr((string)($payment['method'] ?? ''), 0, 40);
            $capturedAt = date('Y-m-d H:i:s', $captureTimestamp);
            $updateAttempt = ce_payment_db_prepare($con, "UPDATE ce_payment_attempts
                SET status='Captured',captured_amount_paise=?,currency=?,method=?,transaction_reference=?,
                    reconciliation_status=?,captured_at=COALESCE(captured_at,?)
                WHERE id=?");
            mysqli_stmt_bind_param($updateAttempt, 'isssssi', $providerAmount, $providerCurrency, $method, $providerPaymentId, $reconciliationStatus, $capturedAt, $attemptRowId);
            ce_payment_db_execute($updateAttempt);
            $updateOrder = ce_payment_db_prepare($con, "UPDATE ce_payment_orders SET status='Paid' WHERE id=?");
            mysqli_stmt_bind_param($updateOrder, 'i', $orderRowId);
            ce_payment_db_execute($updateOrder);

            if (!$needsReview) {
                $paid = 'Paid';
                $updateBooking = ce_payment_db_prepare($con, "UPDATE booking SET payment_status=?
                    WHERE id=? AND status NOT IN ('Cancelled','Rejected')");
                mysqli_stmt_bind_param($updateBooking, 'si', $paid, $bookingId);
                ce_payment_db_execute($updateBooking);
                $resultStatus = 'paid';
            } else {
                if (!in_array($order['payment_status'], ['Paid','Refunded','Partially Refunded'], true)) {
                    $review = 'Refund Required';
                    $updateBooking = ce_payment_db_prepare($con, 'UPDATE booking SET payment_status=? WHERE id=?');
                    mysqli_stmt_bind_param($updateBooking, 'si', $review, $bookingId);
                    ce_payment_db_execute($updateBooking);
                }
                if (!$paymentWasOnTime && $order['booking_status'] === 'Pending') {
                    $cancel = ce_payment_db_prepare($con, "UPDATE booking SET status='Cancelled',payment_status='Refund Required'
                        WHERE id=? AND status='Pending' AND payment_status NOT IN ('Paid','Refunded','Partially Refunded')");
                    mysqli_stmt_bind_param($cancel, 'i', $bookingId);
                    ce_payment_db_execute($cancel);
                }
                $resultStatus = 'review';
            }
            ce_payment_record_event($con, $orderRowId, $attemptRowId, 'payment.captured', $reconciliationStatus === 'None' ? 'Captured' : 'Refund Required', $providerAmount, $providerEventId, $source . '|' . ($providerEventId ?? $providerPaymentId) . '|captured');
        } elseif ($attemptStatus !== 'Captured') {
            if (in_array($providerStatus, ['authorized','created'], true)) {
                if (!in_array($attemptStatus, ['Failed','Captured'], true)) {
                    $method = substr((string)($payment['method'] ?? ''), 0, 40);
                    if ($providerStatus === 'authorized' || $attemptStatus === 'Created') {
                        $nextStatus = $providerStatus === 'authorized' ? 'Authorized' : 'Created';
                        $updateAttempt = ce_payment_db_prepare($con, "UPDATE ce_payment_attempts SET status=?,method=?
                            WHERE id=? AND status NOT IN ('Failed','Captured')");
                        mysqli_stmt_bind_param($updateAttempt, 'ssi', $nextStatus, $method, $attemptRowId);
                        ce_payment_db_execute($updateAttempt);
                        $attemptStatus = $nextStatus;
                    }
                }
                if ($attemptStatus !== 'Failed' && !in_array($order['booking_status'], ['Cancelled','Rejected'], true)) {
                    $pending = 'Payment Pending';
                    $updateBooking = ce_payment_db_prepare($con, "UPDATE booking SET payment_status=?
                        WHERE id=? AND payment_status NOT IN ('Paid','Refunded','Partially Refunded','Refund Required')");
                    mysqli_stmt_bind_param($updateBooking, 'si', $pending, $bookingId);
                    ce_payment_db_execute($updateBooking);
                }
                $resultStatus = $attemptStatus === 'Failed' ? 'failed' : 'pending';
            } else {
                $failureCode = substr((string)($payment['error_code'] ?? ''), 0, 100);
                $updateAttempt = ce_payment_db_prepare($con, "UPDATE ce_payment_attempts SET status='Failed',failure_code=?
                    WHERE id=? AND status<>'Captured'");
                mysqli_stmt_bind_param($updateAttempt, 'si', $failureCode, $attemptRowId);
                ce_payment_db_execute($updateAttempt);
                if (!in_array($order['booking_status'], ['Cancelled','Rejected'], true)
                    && $order['payment_status'] !== 'Payment Expired') {
                    $failed = 'Payment Failed';
                    $updateBooking = ce_payment_db_prepare($con, "UPDATE booking SET payment_status=?
                        WHERE id=? AND payment_status NOT IN ('Paid','Refunded','Partially Refunded','Refund Required')");
                    mysqli_stmt_bind_param($updateBooking, 'si', $failed, $bookingId);
                    ce_payment_db_execute($updateBooking);
                }
                $resultStatus = 'failed';
            }
            ce_payment_record_event($con, $orderRowId, $attemptRowId, 'payment.' . $providerStatus, ucfirst($providerStatus), (int)$providerAmount, $providerEventId, $source . '|' . ($providerEventId ?? $providerPaymentId) . '|' . $providerStatus);
        }

        if ($ownsTransaction) {
            if (!mysqli_commit($con)) {
                throw new RuntimeException('Payment status could not be committed.');
            }
            $committed = true;
        }
        return ['status' => $resultStatus, 'booking_id' => $bookingId, 'order_id' => $providerOrderId];
    } finally {
        if ($ownsTransaction && !$committed) {
            mysqli_rollback($con);
        }
    }
}

function ce_payment_update_booking_refund_status(mysqli $con, int $bookingId): void
{
    $stmt = ce_payment_db_prepare($con, "SELECT b.payment_status,b.price,
        (SELECT COALESCE(SUM(a.captured_amount_paise),0)
            FROM ce_payment_orders o JOIN ce_payment_attempts a ON a.payment_order_id=o.id
            WHERE o.booking_id=? AND a.status='Captured') AS captured_paise,
        (SELECT COALESCE(SUM(r.amount_paise),0)
            FROM ce_payment_orders o JOIN ce_payment_attempts a ON a.payment_order_id=o.id
            JOIN ce_payment_refunds r ON r.payment_attempt_id=a.id
            WHERE o.booking_id=? AND a.status='Captured' AND r.status='Processed') AS refunded_paise,
        (SELECT COUNT(*) FROM ce_payment_orders o JOIN ce_payment_attempts a ON a.payment_order_id=o.id
            WHERE o.booking_id=? AND a.status='Captured' AND a.reconciliation_status='Refund Required'
                AND a.captured_amount_paise > (SELECT COALESCE(SUM(r.amount_paise),0) FROM ce_payment_refunds r
                    WHERE r.payment_attempt_id=a.id AND r.status='Processed')) AS review_count
        FROM booking b WHERE b.id=? FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'iiii', $bookingId, $bookingId, $bookingId, $bookingId);
    ce_payment_db_execute($stmt);
    $booking = mysqli_stmt_get_result($stmt)->fetch_assoc();
    if (!$booking || (int)$booking['captured_paise'] < 1 || (int)$booking['refunded_paise'] < 1
        || $booking['payment_status'] === 'Recorded') {
        return;
    }

    $capturedPaise = (int)$booking['captured_paise'];
    $refundedPaise = (int)$booking['refunded_paise'];
    if ($refundedPaise >= $capturedPaise) {
        $status = 'Refunded';
    } elseif ((int)$booking['review_count'] > 0) {
        $status = 'Refund Required';
    } elseif ($capturedPaise - $refundedPaise === ce_payment_amount_to_paise((string)$booking['price'])) {
        // Only a duplicate capture was returned. The accepted payment still covers the invoice.
        $status = 'Paid';
    } else {
        $status = 'Partially Refunded';
    }

    $update = ce_payment_db_prepare($con, 'UPDATE booking SET payment_status=? WHERE id=?');
    mysqli_stmt_bind_param($update, 'si', $status, $bookingId);
    ce_payment_db_execute($update);
}

function ce_payment_refund_provider_state(
    mysqli $con,
    array $refund,
    ?string $providerEventId = null,
    bool $transactionAlreadyOpen = false
): array {
    $providerRefundId = (string)($refund['id'] ?? '');
    $providerPaymentId = (string)($refund['payment_id'] ?? '');
    $receipt = (string)($refund['receipt'] ?? '');
    $amount = filter_var($refund['amount'] ?? null, FILTER_VALIDATE_INT);
    $currency = strtoupper((string)($refund['currency'] ?? ''));
    $providerStatus = strtolower((string)($refund['status'] ?? ''));
    if (!preg_match('/^rfnd_[A-Za-z0-9]+$/', $providerRefundId)
        || !preg_match('/^pay_[A-Za-z0-9]+$/', $providerPaymentId)
        || ($receipt !== '' && !preg_match('/^[A-Za-z0-9_-]{1,40}$/', $receipt))
        || $amount === false || $amount < 1 || $currency !== 'INR'
        || !in_array($providerStatus, ['created','pending','processed','failed'], true)) {
        throw new DomainException('The provider refund details are incomplete.');
    }

    $ownsTransaction = !$transactionAlreadyOpen;
    if ($ownsTransaction && !mysqli_begin_transaction($con)) {
        error_log('Refund verification transaction could not be started.');
        throw new RuntimeException('Refund status is temporarily unavailable.');
    }
    $committed = false;
    try {
        $stmt = ce_payment_db_prepare($con, 'SELECT r.id,r.payment_attempt_id,r.provider_refund_id,r.receipt,
                r.amount_paise,r.currency,r.status,a.provider_payment_id,o.id AS payment_order_id,o.booking_id
            FROM ce_payment_refunds r
            JOIN ce_payment_attempts a ON a.id=r.payment_attempt_id
            JOIN ce_payment_orders o ON o.id=a.payment_order_id
            WHERE r.receipt=? OR r.provider_refund_id=? FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'ss', $receipt, $providerRefundId);
        ce_payment_db_execute($stmt);
        $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
        if (!$row
            || (string)$row['provider_payment_id'] !== $providerPaymentId
            || (int)$row['amount_paise'] !== $amount
            || (string)$row['currency'] !== $currency
            || ($row['provider_refund_id'] !== null && (string)$row['provider_refund_id'] !== $providerRefundId)
            || ($receipt !== '' && (string)$row['receipt'] !== $receipt)) {
            throw new DomainException('The provider refund does not match a local refund request.');
        }

        $currentStatus = (string)$row['status'];
        $incomingStatus = $providerStatus === 'processed' ? 'Processed'
            : ($providerStatus === 'failed' ? 'Failed' : 'Pending');
        if ($currentStatus === 'Processed' || ($currentStatus === 'Failed' && $incomingStatus !== 'Processed')) {
            $nextStatus = $currentStatus;
        } else {
            $nextStatus = $incomingStatus;
        }
        $processedAt = $nextStatus === 'Processed' ? date('Y-m-d H:i:s') : null;
        $update = ce_payment_db_prepare($con, 'UPDATE ce_payment_refunds
            SET provider_refund_id=COALESCE(provider_refund_id,?),status=?,failure_code=?,processed_at=COALESCE(processed_at,?)
            WHERE id=?');
        $failureCode = $nextStatus === 'Failed' ? substr((string)($refund['error_code'] ?? 'PROVIDER_REFUND_FAILED'), 0, 100) : null;
        $refundRowId = (int)$row['id'];
        mysqli_stmt_bind_param($update, 'ssssi', $providerRefundId, $nextStatus, $failureCode, $processedAt, $refundRowId);
        ce_payment_db_execute($update);

        if ($nextStatus !== $currentStatus) {
            $eventStatus = strtolower($nextStatus);
            ce_payment_record_event(
                $con,
                (int)$row['payment_order_id'],
                (int)$row['payment_attempt_id'],
                'refund.' . $eventStatus,
                $nextStatus,
                $amount,
                $providerEventId,
                'refund|' . $providerRefundId . '|' . $eventStatus
            );
        }
        if ($nextStatus === 'Processed') {
            ce_payment_update_booking_refund_status($con, (int)$row['booking_id']);
        }

        if ($ownsTransaction) {
            if (!mysqli_commit($con)) {
                throw new RuntimeException('Refund status could not be committed.');
            }
            $committed = true;
        }
        return ['status' => strtolower($nextStatus), 'refund_id' => $providerRefundId];
    } finally {
        if ($ownsTransaction && !$committed) {
            mysqli_rollback($con);
        }
    }
}

function ce_payment_reserve_refund(
    mysqli $con,
    int $attemptId,
    int $amountPaise,
    int $adminId,
    string $reason,
    string $requestToken
): array {
    $reason = trim($reason);
    if ($attemptId < 1 || $amountPaise < 1 || $adminId < 1
        || $reason === '' || strlen($reason) > 255 || preg_match('/[\x00-\x1F\x7F]/', $reason)
        || !preg_match('/^[a-f0-9]{32}$/i', $requestToken)) {
        throw new DomainException('Enter a valid refund amount, reason, and request token.');
    }

    $requestKey = hash('sha256', 'classic-events-refund|' . strtolower($requestToken));
    if (!mysqli_begin_transaction($con)) {
        error_log('Refund request transaction could not be started.');
        throw new RuntimeException('The refund request could not be prepared.');
    }
    $committed = false;
    try {
        $existingStmt = ce_payment_db_prepare($con, 'SELECT id,payment_attempt_id,amount_paise,status,receipt
            FROM ce_payment_refunds WHERE request_key=? FOR UPDATE');
        mysqli_stmt_bind_param($existingStmt, 's', $requestKey);
        ce_payment_db_execute($existingStmt);
        $existing = mysqli_stmt_get_result($existingStmt)->fetch_assoc();
        if ($existing) {
            if ((int)$existing['payment_attempt_id'] !== $attemptId
                || (int)$existing['amount_paise'] !== $amountPaise) {
                throw new DomainException('This refund request token has already been used.');
            }
            if (!mysqli_commit($con)) {
                throw new RuntimeException('Refund request status could not be confirmed.');
            }
            $committed = true;
            return [
                'id' => (int)$existing['id'],
                'receipt' => (string)$existing['receipt'],
                'status' => (string)$existing['status'],
                'existing' => true,
            ];
        }

        $attemptStmt = ce_payment_db_prepare($con, 'SELECT a.id,a.provider_payment_id,a.status,a.captured_amount_paise,
                a.currency,o.id AS payment_order_id,o.booking_id,b.payment_status
            FROM ce_payment_attempts a
            JOIN ce_payment_orders o ON o.id=a.payment_order_id
            JOIN booking b ON b.id=o.booking_id
            WHERE a.id=? FOR UPDATE');
        mysqli_stmt_bind_param($attemptStmt, 'i', $attemptId);
        ce_payment_db_execute($attemptStmt);
        $attempt = mysqli_stmt_get_result($attemptStmt)->fetch_assoc();
        if (!$attempt || $attempt['status'] !== 'Captured'
            || $attempt['captured_amount_paise'] === null || $attempt['currency'] !== 'INR'
            || !preg_match('/^pay_[A-Za-z0-9]+$/', (string)$attempt['provider_payment_id'])
            || $attempt['payment_status'] === 'Recorded') {
            throw new DomainException('Only a verified captured Razorpay payment can be refunded.');
        }

        $refundTotalStmt = ce_payment_db_prepare($con, "SELECT
                COALESCE(SUM(CASE WHEN status IN ('Pending','Processed') THEN amount_paise ELSE 0 END),0) AS reserved_paise,
                COALESCE(SUM(CASE WHEN status='Pending' THEN 1 ELSE 0 END),0) AS pending_count
            FROM ce_payment_refunds WHERE payment_attempt_id=? FOR UPDATE");
        mysqli_stmt_bind_param($refundTotalStmt, 'i', $attemptId);
        ce_payment_db_execute($refundTotalStmt);
        $refundTotals = mysqli_stmt_get_result($refundTotalStmt)->fetch_assoc();
        $capturedPaise = (int)$attempt['captured_amount_paise'];
        $reservedPaise = (int)$refundTotals['reserved_paise'];
        if ((int)$refundTotals['pending_count'] > 0) {
            throw new DomainException('A refund is already pending. Reconcile it before submitting another request.');
        }
        if ($amountPaise > $capturedPaise - $reservedPaise) {
            throw new DomainException('The refund amount exceeds the remaining captured balance.');
        }

        $receipt = 'CE-RF-' . bin2hex(random_bytes(16));
        $insert = ce_payment_db_prepare($con, "INSERT INTO ce_payment_refunds
            (payment_attempt_id,receipt,request_key,amount_paise,currency,status,reason,requested_by_admin_id)
            VALUES (?,?,?,?,'INR','Pending',?,?)");
        mysqli_stmt_bind_param($insert, 'issisi', $attemptId, $receipt, $requestKey, $amountPaise, $reason, $adminId);
        ce_payment_db_execute($insert);
        $refundId = (int)mysqli_insert_id($con);

        if (!mysqli_commit($con)) {
            throw new RuntimeException('Refund request could not be recorded.');
        }
        $committed = true;
        return [
            'id' => $refundId,
            'receipt' => $receipt,
            'status' => 'Pending',
            'existing' => false,
            'payment_id' => (string)$attempt['provider_payment_id'],
            'captured_paise' => $capturedPaise,
            'booking_id' => (int)$attempt['booking_id'],
        ];
    } finally {
        if (!$committed) {
            mysqli_rollback($con);
        }
    }
}

function ce_payment_mark_refund_failed(mysqli $con, int $refundId, string $failureCode): void
{
    $stmt = ce_payment_db_prepare($con, "UPDATE ce_payment_refunds
        SET status='Failed',failure_code=?
        WHERE id=? AND status='Pending' AND provider_refund_id IS NULL");
    $failureCode = substr($failureCode, 0, 100);
    mysqli_stmt_bind_param($stmt, 'si', $failureCode, $refundId);
    ce_payment_db_execute($stmt);
}

function ce_payment_request_refund(
    mysqli $con,
    int $attemptId,
    int $amountPaise,
    int $adminId,
    string $reason,
    string $requestToken
): array {
    if (!ce_payment_razorpay_configured()) {
        throw new DomainException('Razorpay TEST credentials are not configured.');
    }
    $api = ce_payment_api();
    $reserved = ce_payment_reserve_refund($con, $attemptId, $amountPaise, $adminId, $reason, $requestToken);
    if ($reserved['existing']) {
        return ['status' => strtolower((string)$reserved['status']), 'message' => 'This request was already recorded. Reconcile its provider status before retrying.'];
    }

    try {
        $paymentEntity = $api->payment->fetch($reserved['payment_id']);
        $payment = $paymentEntity->toArray();
    } catch (RazorpayError | RazorpayTransportError $error) {
        ce_payment_mark_refund_failed($con, (int)$reserved['id'], 'PAYMENT_LOOKUP_FAILED');
        error_log('Razorpay refund payment lookup failed.');
        return ['status' => 'failed', 'message' => 'The captured payment could not be confirmed. No refund was submitted.'];
    }
    if ((string)($payment['id'] ?? '') !== $reserved['payment_id']
        || strtolower((string)($payment['status'] ?? '')) !== 'captured'
        || strtoupper((string)($payment['currency'] ?? '')) !== 'INR'
        || (int)($payment['amount'] ?? 0) !== (int)$reserved['captured_paise']) {
        ce_payment_mark_refund_failed($con, (int)$reserved['id'], 'PAYMENT_NOT_REFUNDABLE');
        return ['status' => 'failed', 'message' => 'The provider payment is not a matching captured INR payment. No refund was submitted.'];
    }

    try {
        $providerRefund = $paymentEntity->refund([
            'amount' => $amountPaise,
            'speed' => 'normal',
            'receipt' => $reserved['receipt'],
            'notes' => ['booking_id' => (string)$reserved['booking_id']],
        ])->toArray();
    } catch (RazorpayError | RazorpayTransportError $error) {
        error_log('Razorpay refund request outcome requires reconciliation.');
        return ['status' => 'pending', 'message' => 'The refund outcome is not confirmed. Reconcile this receipt before attempting another refund.'];
    }

    try {
        $result = ce_payment_refund_provider_state($con, $providerRefund);
    } catch (DomainException $error) {
        error_log('Razorpay refund response did not match its local request.');
        return ['status' => 'pending', 'message' => 'Razorpay returned an unverified refund response. Reconcile this receipt before retrying.'];
    }
    return [
        'status' => $result['status'],
        'message' => $result['status'] === 'processed'
            ? 'Razorpay confirmed the refund.'
            : ($result['status'] === 'failed' ? 'Razorpay reported a failed refund. Check the payment details.'
                : 'Razorpay accepted the refund request. Its status remains pending until provider confirmation.'),
    ];
}

function ce_payment_reconcile_refund(mysqli $con, int $refundId): array
{
    $api = ce_payment_api();
    $stmt = ce_payment_db_prepare($con, "SELECT r.id,r.receipt,r.status,r.provider_refund_id,
            a.provider_payment_id,r.amount_paise
        FROM ce_payment_refunds r
        JOIN ce_payment_attempts a ON a.id=r.payment_attempt_id
        WHERE r.id=?");
    mysqli_stmt_bind_param($stmt, 'i', $refundId);
    ce_payment_db_execute($stmt);
    $refund = mysqli_stmt_get_result($stmt)->fetch_assoc();
    if (!$refund) {
        throw new DomainException('Refund request not found.');
    }
    if ($refund['status'] !== 'Pending') {
        return ['status' => strtolower((string)$refund['status']), 'message' => 'This refund already has a provider status.'];
    }

    try {
        $payment = $api->payment->fetch((string)$refund['provider_payment_id']);
        if ($refund['provider_refund_id'] !== null) {
            $providerRefund = $payment->fetchRefund((string)$refund['provider_refund_id'])->toArray();
            $collection = null;
        } else {
            $collection = $payment->fetchMultipleRefund(['count' => 100])->toArray();
            $providerRefund = null;
        }
    } catch (RazorpayError | RazorpayTransportError $error) {
        error_log('Razorpay refund reconciliation request failed.');
        return ['status' => 'pending', 'message' => 'Razorpay refund status could not be fetched. No new refund was submitted.'];
    }
    if ($providerRefund !== null) {
        if ((string)($providerRefund['receipt'] ?? '') !== (string)$refund['receipt']) {
            throw new DomainException('The provider refund receipt does not match the local request.');
        }
        $result = ce_payment_refund_provider_state($con, $providerRefund);
        return ['status' => $result['status'], 'message' => 'Refund status was reconciled with Razorpay.'];
    }
    foreach (($collection['items'] ?? []) as $providerRefund) {
        if ((string)($providerRefund['receipt'] ?? '') === (string)$refund['receipt']) {
            $result = ce_payment_refund_provider_state($con, $providerRefund);
            return ['status' => $result['status'], 'message' => 'Refund status was reconciled with Razorpay.'];
        }
    }
    return ['status' => 'pending', 'message' => 'No matching refund is visible yet. Do not submit another refund for this payment.'];
}

/** Refresh local attempts from a server-fetched order. Never creates a charge or refund. */
function ce_payment_reconcile_order(mysqli $con, int $orderId): array
{
    $stmt = ce_payment_db_prepare($con, 'SELECT provider_order_id,amount_paise,currency FROM ce_payment_orders WHERE id=?');
    $stmt->bind_param('i', $orderId);
    ce_payment_db_execute($stmt);
    $order = $stmt->get_result()->fetch_assoc();
    if (!$order || !preg_match('/^order_[A-Za-z0-9]+$/D', $order['provider_order_id'])) {
        throw new DomainException('Select a saved Razorpay order.');
    }
    try {
        $entity = ce_payment_api()->order->fetch($order['provider_order_id']);
        $provider = $entity->toArray();
        if (($provider['id'] ?? '') !== $order['provider_order_id']
            || ($provider['currency'] ?? '') !== $order['currency']
            || ($provider['amount'] ?? null) !== (int)$order['amount_paise']) {
            throw new DomainException('Razorpay order details differ from the saved order. Check the provider dashboard.');
        }
        $payments = $entity->payments()->toArray();
    } catch (RazorpayError | RazorpayTransportError $error) {
        throw new RuntimeException('Razorpay order lookup failed.');
    }
    if (!is_array($payments['items'] ?? null)) {
        throw new DomainException('The provider returned an incomplete payment list.');
    }
    $review = false;
    $checked = 0;
    foreach ($payments['items'] as $payment) {
        if (!is_array($payment) || ($payment['order_id'] ?? null) !== $order['provider_order_id']) {
            throw new DomainException('An incoming payment belongs to another order.');
        }
        if (($payment['status'] ?? '') === 'refunded' || (int)($payment['amount_refunded'] ?? 0) > 0) {
            // Refunds have their own local request identity and provider verification.
            $review = true;
            continue;
        }
        $result = ce_payment_provider_state($con, $payment, 'reconcile', null);
        $review = $review || $result['status'] === 'review';
        $checked++;
    }
    return ['status' => $review ? 'review' : 'processed', 'message' =>
        $checked . ' payment attempts checked with Razorpay.' . ($review ? ' Review the payment and reconcile any outstanding refunds separately.' : '')];
}

function ce_payment_process_webhook(mysqli $con, string $body, string $signature, string $eventId): array
{
    if (!ce_payment_razorpay_configured()) {
        return ['http_status' => 503, 'message' => 'Webhook verification is not configured.'];
    }
    if ($body === '' || strlen($body) > 524288 || $eventId === '' || strlen($eventId) > 190) {
        return ['http_status' => 400, 'message' => 'Invalid webhook request.'];
    }

    try {
        ce_payment_load_sdk();
        $api = new Api(ce_payment_config('RAZORPAY_KEY_ID'), ce_payment_config('RAZORPAY_KEY_SECRET'));
        $api->utility->verifyWebhookSignature($body, $signature, ce_payment_config('RAZORPAY_WEBHOOK_SECRET'));
    } catch (SignatureVerificationError $error) {
        error_log('Razorpay webhook signature verification failed.');
        return ['http_status' => 400, 'message' => 'Invalid webhook signature.'];
    } catch (RuntimeException $error) {
        error_log('Razorpay webhook SDK is unavailable.');
        return ['http_status' => 503, 'message' => 'Webhook verification is temporarily unavailable.'];
    }

    try {
        $payload = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        return ['http_status' => 400, 'message' => 'Invalid webhook payload.'];
    }
    if (!is_array($payload) || !is_string($payload['event'] ?? null)) {
        return ['http_status' => 400, 'message' => 'Invalid webhook payload.'];
    }

    $eventType = (string)$payload['event'];
    $expectedStatus = [
        'payment.authorized' => 'authorized',
        'payment.captured' => 'captured',
        'payment.failed' => 'failed',
    ][$eventType] ?? null;
    $expectedRefundStatus = [
        'refund.created' => 'created',
        'refund.processed' => 'processed',
        'refund.failed' => 'failed',
    ][$eventType] ?? null;

    if (!mysqli_begin_transaction($con)) {
        error_log('Razorpay webhook transaction could not be started.');
        return ['http_status' => 503, 'message' => 'Webhook processing is temporarily unavailable.'];
    }
    $committed = false;
    try {
        $hash = hash('sha256', $body);
        $provider = 'Razorpay';
        $insertEvent = ce_payment_db_prepare($con, "INSERT IGNORE INTO ce_payment_webhook_events
            (provider,event_id,event_type,payload_hash,processing_status)
            VALUES (?,?,?,?,'Received')");
        mysqli_stmt_bind_param($insertEvent, 'ssss', $provider, $eventId, $eventType, $hash);
        ce_payment_db_execute($insertEvent);

        $eventStmt = ce_payment_db_prepare($con, 'SELECT id,payload_hash,processing_status
            FROM ce_payment_webhook_events WHERE provider=? AND event_id=? FOR UPDATE');
        mysqli_stmt_bind_param($eventStmt, 'ss', $provider, $eventId);
        ce_payment_db_execute($eventStmt);
        $webhookEvent = mysqli_stmt_get_result($eventStmt)->fetch_assoc();
        if (!$webhookEvent || !hash_equals((string)$webhookEvent['payload_hash'], $hash)) {
            throw new DomainException('The webhook event could not be verified.');
        }
        if (in_array($webhookEvent['processing_status'], ['Processed','Ignored'], true)) {
            if (!mysqli_commit($con)) {
                throw new RuntimeException('Webhook state could not be confirmed.');
            }
            $committed = true;
            return ['http_status' => 200, 'message' => 'Duplicate event acknowledged.'];
        }

        if ($expectedStatus === null && $expectedRefundStatus === null) {
            $updateIgnored = ce_payment_db_prepare($con, "UPDATE ce_payment_webhook_events
                SET processing_status='Ignored',processed_at=NOW(),processing_error=NULL WHERE id=?");
            $eventRowId = (int)$webhookEvent['id'];
            mysqli_stmt_bind_param($updateIgnored, 'i', $eventRowId);
            ce_payment_db_execute($updateIgnored);
            if (!mysqli_commit($con)) {
                throw new RuntimeException('Webhook state could not be committed.');
            }
            $committed = true;
            return ['http_status' => 200, 'message' => 'Unsupported event acknowledged.'];
        }

        try {
            if ($expectedStatus !== null) {
                $payment = $payload['payload']['payment']['entity'] ?? null;
                if (!is_array($payment) || strtolower((string)($payment['status'] ?? '')) !== $expectedStatus) {
                    throw new DomainException('The webhook payment status is invalid.');
                }
                $eventCreatedAt = filter_var($payload['created_at'] ?? null, FILTER_VALIDATE_INT);
                ce_payment_provider_state(
                    $con,
                    $payment,
                    'webhook',
                    $eventId,
                    true,
                    $eventCreatedAt !== false && $eventCreatedAt > 0 ? $eventCreatedAt : null
                );
            } else {
                $refund = $payload['payload']['refund']['entity'] ?? null;
                if (!is_array($refund) || strtolower((string)($refund['status'] ?? '')) !== $expectedRefundStatus) {
                    throw new DomainException('The webhook refund status is invalid.');
                }
                ce_payment_refund_provider_state($con, $refund, $eventId, true);
            }
        } catch (DomainException $error) {
            $updateIgnored = ce_payment_db_prepare($con, "UPDATE ce_payment_webhook_events
                SET processing_status='Ignored',processed_at=NOW(),processing_error='Provider payment did not match a local order.'
                WHERE id=?");
            $eventRowId = (int)$webhookEvent['id'];
            mysqli_stmt_bind_param($updateIgnored, 'i', $eventRowId);
            ce_payment_db_execute($updateIgnored);
            if (!mysqli_commit($con)) {
                throw new RuntimeException('Webhook state could not be committed.');
            }
            $committed = true;
            error_log('Razorpay webhook entity did not match a local payment record.');
            return ['http_status' => 200, 'message' => 'Unmatched event acknowledged.'];
        }

        $updateEvent = ce_payment_db_prepare($con, "UPDATE ce_payment_webhook_events
            SET processing_status='Processed',processed_at=NOW(),processing_error=NULL WHERE id=?");
        $eventRowId = (int)$webhookEvent['id'];
        mysqli_stmt_bind_param($updateEvent, 'i', $eventRowId);
        ce_payment_db_execute($updateEvent);
        if (!mysqli_commit($con)) {
            throw new RuntimeException('Webhook state could not be committed.');
        }
        $committed = true;
        return ['http_status' => 200, 'message' => 'Webhook processed.'];
    } catch (DomainException $error) {
        error_log('Razorpay webhook validation failed.');
        return ['http_status' => 400, 'message' => 'Webhook event could not be validated.'];
    } catch (RuntimeException $error) {
        error_log('Razorpay webhook processing failed.');
        return ['http_status' => 503, 'message' => 'Webhook processing is temporarily unavailable.'];
    } finally {
        if (!$committed) {
            mysqli_rollback($con);
        }
    }
}
