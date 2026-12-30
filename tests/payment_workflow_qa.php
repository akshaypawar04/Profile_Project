<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
$testKey = bin2hex(random_bytes(24));
$webhookSecret = bin2hex(random_bytes(24));
putenv('RAZORPAY_MODE=test');
putenv('RAZORPAY_KEY_ID=rzp_test_QA123');
putenv('RAZORPAY_KEY_SECRET=' . $testKey);
putenv('RAZORPAY_WEBHOOK_SECRET=' . $webhookSecret);

require_once __DIR__ . '/../app/payment_gateway.php';

function qa_payment_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS " . $message . PHP_EOL;
}

function qa_payment_insert_booking(mysqli $con, string $amount, string $expiresAt): int
{
    $eventType = 'QA-' . bin2hex(random_bytes(4));
    $stmt = mysqli_prepare($con, "INSERT INTO booking
        (nm,email,mo,theme,thm_nm,event_type,package_id,price,date,status,payment_status,payment_method,reservation_expires_at)
        VALUES ('QA','qa@example.test','9999999999','qa.jpg','QA booking',?,1,?,'2099-01-01','Pending','Payment Pending','Razorpay',?)");
    mysqli_stmt_bind_param($stmt, 'sss', $eventType, $amount, $expiresAt);
    ce_payment_db_execute($stmt);
    return (int)mysqli_insert_id($con);
}

function qa_payment_insert_order(mysqli $con, int $bookingId, string $providerOrderId, int $amountPaise, string $expiresAt): int
{
    $stmt = mysqli_prepare($con, "INSERT INTO ce_payment_orders
        (booking_id,provider_order_id,amount_paise,currency,status,expires_at)
        VALUES (?,?,?,'INR','Created',?)");
    mysqli_stmt_bind_param($stmt, 'isis', $bookingId, $providerOrderId, $amountPaise, $expiresAt);
    ce_payment_db_execute($stmt);
    return (int)mysqli_insert_id($con);
}

function qa_payment_fetch_booking(mysqli $con, int $bookingId): array
{
    $stmt = mysqli_prepare($con, 'SELECT status,payment_status FROM booking WHERE id=?');
    mysqli_stmt_bind_param($stmt, 'i', $bookingId);
    ce_payment_db_execute($stmt);
    $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
    if (!$row) {
        throw new RuntimeException('QA booking was not found.');
    }
    return $row;
}

$host = getenv('CE_QA_DB_HOST') ?: '127.0.0.1';
$port = (int)(getenv('CE_QA_DB_PORT') ?: 3307);
$user = getenv('CE_QA_DB_USER') ?: 'root';
$password = getenv('CE_QA_DB_PASSWORD') ?: '';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$con = mysqli_connect($host, $user, $password, 'classic_events', $port);
if (!$con) {
    throw new RuntimeException('Could not connect to the source database to clone schema only.');
}
mysqli_set_charset($con, 'utf8mb4');
$databaseClock = mysqli_fetch_assoc(mysqli_query($con, 'SELECT NOW() AS database_now'));
$phpDatabaseTime = strtotime((string)$databaseClock['database_now']);
qa_payment_assert($phpDatabaseTime !== false && abs($phpDatabaseTime - time()) < 10,
    'PHP and MariaDB use matching application timezones for reservations');

$qaDatabase = 'classic_events_payment_qa_' . bin2hex(random_bytes(4));
$qaCreated = false;
$passed = false;
try {
    mysqli_query($con, "CREATE DATABASE `$qaDatabase` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $qaCreated = true;
    mysqli_query($con, "CREATE TABLE `$qaDatabase`.booking LIKE classic_events.booking");
    mysqli_query($con, "CREATE TABLE `$qaDatabase`.booking_catalogue_addons LIKE classic_events.booking_catalogue_addons");
    mysqli_query($con, "CREATE TABLE `$qaDatabase`.admin LIKE classic_events.admin");
    mysqli_select_db($con, $qaDatabase);
    mysqli_query($con, 'ALTER TABLE booking ADD COLUMN IF NOT EXISTS cancel_requested_at DATETIME NULL');
    putenv('RAZORPAY_MODE=live');
    qa_payment_assert(!ce_payment_razorpay_configured(), 'live configuration cannot enable the payment API');
    putenv('RAZORPAY_MODE=test');

    $paymentColumns = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM information_schema.columns
        WHERE table_schema=DATABASE() AND table_name='booking' AND column_name IN ('payment_method','reservation_expires_at')"));
    if ((int)$paymentColumns['n'] === 2) {
        mysqli_query($con, 'ALTER TABLE booking DROP INDEX idx_booking_payment_reservation,
            DROP COLUMN reservation_expires_at,DROP COLUMN payment_method');
    } elseif ((int)$paymentColumns['n'] !== 0) {
        throw new RuntimeException('The cloned booking table has a partial payment migration.');
    }
    $migration = file_get_contents(__DIR__ . '/../migrations/20261225_razorpay_test_payments.sql');
    if ($migration === false || !mysqli_multi_query($con, $migration)) {
        throw new RuntimeException('The QA payment migration could not be applied.');
    }
    do {
        $result = mysqli_store_result($con);
        if ($result instanceof mysqli_result) {
            mysqli_free_result($result);
        }
    } while (mysqli_more_results($con) && mysqli_next_result($con));
    if (mysqli_errno($con) !== 0) {
        throw new RuntimeException('The QA payment migration failed.');
    }
    mysqli_query($con, "INSERT INTO admin (id,nm,pswd) VALUES (1,'QA','qa-only-password-hash')");
    $refundMigration = file_get_contents(__DIR__ . '/../migrations/20261225_razorpay_refunds.sql');
    if ($refundMigration === false || !mysqli_multi_query($con, $refundMigration)) {
        throw new RuntimeException('The QA refund migration could not be applied.');
    }
    do {
        $result = mysqli_store_result($con);
        if ($result instanceof mysqli_result) {
            mysqli_free_result($result);
        }
    } while (mysqli_more_results($con) && mysqli_next_result($con));
    if (mysqli_errno($con) !== 0) {
        throw new RuntimeException('The QA refund migration failed.');
    }

    $emptyBookings = mysqli_fetch_assoc(mysqli_query($con, 'SELECT COUNT(*) AS total FROM booking'));
    qa_payment_assert((int)$emptyBookings['total'] === 0, 'QA clone starts with no customer bookings');
    qa_payment_assert(ce_payment_razorpay_configured(), 'dummy credentials enable TEST-mode logic only');
    $payLaterType = 'QA-LATER-' . bin2hex(random_bytes(3));
    $payLaterAmount = 95.00;
    $payLaterInsert = mysqli_prepare($con, "INSERT INTO booking
        (nm,email,mo,theme,thm_nm,event_type,package_id,price,date,status,payment_status)
        VALUES ('QA','qa@example.test','9999999999','qa.jpg','QA booking',?,1,?,'2099-01-01','Pending','Pay Later')");
    mysqli_stmt_bind_param($payLaterInsert, 'sd', $payLaterType, $payLaterAmount);
    ce_payment_db_execute($payLaterInsert);
    $payLaterId = (int)mysqli_insert_id($con);
    $payLaterLookup = mysqli_prepare($con, 'SELECT payment_method,reservation_expires_at FROM booking WHERE id=?');
    mysqli_stmt_bind_param($payLaterLookup, 'i', $payLaterId);
    ce_payment_db_execute($payLaterLookup);
    $payLaterRow = mysqli_stmt_get_result($payLaterLookup)->fetch_assoc();
    qa_payment_assert($payLaterRow['payment_method'] === 'Pay Later' && $payLaterRow['reservation_expires_at'] === null,
        'Pay Later remains the default and has no online reservation expiry');
    qa_payment_assert(ce_payment_booking_amount($con, qa_payment_insert_booking($con, '120.00', date('Y-m-d H:i:s', time() + 3600))) === 12000, 'zero add-on booking total converts to paise');

    $addonBookingId = qa_payment_insert_booking($con, '121.00', date('Y-m-d H:i:s', time() + 3600));
    $addon = mysqli_prepare($con, 'INSERT INTO booking_catalogue_addons
        (booking_id,item_id,item_code,item_name,quantity,unit_price_snapshot,line_total) VALUES (?,NULL,?,?,1,10.50,10.50)');
    $addonCode = 'QA-SERVICE';
    $addonName = 'QA service';
    mysqli_stmt_bind_param($addon, 'iss', $addonBookingId, $addonCode, $addonName);
    ce_payment_db_execute($addon);
    qa_payment_assert(ce_payment_booking_amount($con, $addonBookingId) === 12100, 'service-inclusive total uses the stored server amount once');

    $failureBookingId = qa_payment_insert_booking($con, '121.00', date('Y-m-d H:i:s', time() + 3600));
    $failureOrder = 'order_QAFAIL1';
    qa_payment_insert_order($con, $failureBookingId, $failureOrder, 12100, date('Y-m-d H:i:s', time() + 1800));
    $failure = ce_payment_provider_state($con, [
        'id' => 'pay_QAFAIL1',
        'order_id' => $failureOrder,
        'amount' => 12100,
        'currency' => 'INR',
        'status' => 'failed',
        'method' => 'upi',
        'error_code' => 'QA_FAILURE',
        'created_at' => time(),
    ], 'qa', null);
    qa_payment_assert($failure['status'] === 'failed'
        && qa_payment_fetch_booking($con, $failureBookingId)['payment_status'] === 'Payment Failed',
        'provider-confirmed failure is recorded without marking a booking paid');
    $staleAuthorization = ce_payment_provider_state($con, [
        'id' => 'pay_QAFAIL1',
        'order_id' => $failureOrder,
        'amount' => 12100,
        'currency' => 'INR',
        'status' => 'authorized',
        'method' => 'upi',
        'created_at' => time(),
    ], 'qa', null);
    qa_payment_assert($staleAuthorization['status'] === 'failed'
        && qa_payment_fetch_booking($con, $failureBookingId)['payment_status'] === 'Payment Failed',
        'stale authorization cannot downgrade a failed payment');

    $pendingBookingId = qa_payment_insert_booking($con, '100.00', date('Y-m-d H:i:s', time() + 3600));
    $pendingOrder = 'order_QAPENDING1';
    qa_payment_insert_order($con, $pendingBookingId, $pendingOrder, 10000, date('Y-m-d H:i:s', time() + 1800));
    $pending = ce_payment_provider_state($con, [
        'id' => 'pay_QAPENDING1',
        'order_id' => $pendingOrder,
        'amount' => 10000,
        'currency' => 'INR',
        'status' => 'created',
        'method' => 'upi',
        'created_at' => time(),
    ], 'qa', null);
    qa_payment_assert($pending['status'] === 'pending'
        && qa_payment_fetch_booking($con, $pendingBookingId)['payment_status'] === 'Payment Pending',
        'provider-created state remains pending until capture');

    $webhookBookingId = qa_payment_insert_booking($con, '250.00', date('Y-m-d H:i:s', time() + 3600));
    $webhookOrder = 'order_QACAPTURE1';
    qa_payment_insert_order($con, $webhookBookingId, $webhookOrder, 25000, date('Y-m-d H:i:s', time() + 1800));
    $payment = [
        'id' => 'pay_QACAPTURE1',
        'order_id' => $webhookOrder,
        'amount' => 25000,
        'currency' => 'INR',
        'status' => 'captured',
        'method' => 'upi',
        'created_at' => time(),
    ];
    $body = json_encode([
        'event' => 'payment.captured',
        'payload' => ['payment' => ['entity' => $payment]],
    ], JSON_THROW_ON_ERROR);
    $signature = hash_hmac('sha256', $body, $webhookSecret);
    $eventId = 'evt_QA' . bin2hex(random_bytes(6));
    $webhookResult = ce_payment_process_webhook($con, $body, $signature, $eventId);
    qa_payment_assert($webhookResult['http_status'] === 200
        && qa_payment_fetch_booking($con, $webhookBookingId)['payment_status'] === 'Paid',
        'signed mock webhook capture is verified and recorded only in disposable QA');
    $replayResult = ce_payment_process_webhook($con, $body, $signature, $eventId);
    qa_payment_assert($replayResult['http_status'] === 200
        && str_contains($replayResult['message'], 'Duplicate'),
        'replayed webhook event is idempotently acknowledged');

    $capturedAttemptStmt = mysqli_prepare($con, 'SELECT id FROM ce_payment_attempts WHERE provider_payment_id=?');
    mysqli_stmt_bind_param($capturedAttemptStmt, 's', $payment['id']);
    ce_payment_db_execute($capturedAttemptStmt);
    $capturedAttemptId = (int)mysqli_stmt_get_result($capturedAttemptStmt)->fetch_assoc()['id'];
    $firstRefundToken = bin2hex(random_bytes(16));
    $firstRefund = ce_payment_reserve_refund($con, $capturedAttemptId, 5000, 1, 'QA partial refund', $firstRefundToken);
    qa_payment_assert($firstRefund['status'] === 'Pending' && !$firstRefund['existing'],
        'admin refund request reserves only captured funds');
    $firstRefundReplay = ce_payment_reserve_refund($con, $capturedAttemptId, 5000, 1, 'QA partial refund', $firstRefundToken);
    qa_payment_assert($firstRefundReplay['existing'] && $firstRefundReplay['id'] === $firstRefund['id'],
        'replayed refund submission reuses its idempotency key');
    try {
        ce_payment_reserve_refund($con, $capturedAttemptId, 5000, 1, 'duplicate pending refund', bin2hex(random_bytes(16)));
        qa_payment_assert(false, 'a pending refund blocks duplicate submissions');
    } catch (DomainException $exception) {
        qa_payment_assert(true, 'a pending refund blocks duplicate submissions');
    }

    $firstRefundPayload = [
        'id' => 'rfnd_QAPARTIAL1',
        'payment_id' => $payment['id'],
        'amount' => 5000,
        'currency' => 'INR',
        'status' => 'processed',
        'receipt' => $firstRefund['receipt'],
    ];
    $firstRefundBody = json_encode([
        'event' => 'refund.processed',
        'created_at' => time(),
        'payload' => ['refund' => ['entity' => $firstRefundPayload]],
    ], JSON_THROW_ON_ERROR);
    $firstRefundEventId = 'evt_QAREFUND1';
    $firstRefundResult = ce_payment_process_webhook(
        $con,
        $firstRefundBody,
        hash_hmac('sha256', $firstRefundBody, $webhookSecret),
        $firstRefundEventId
    );
    qa_payment_assert($firstRefundResult['http_status'] === 200
        && qa_payment_fetch_booking($con, $webhookBookingId)['payment_status'] === 'Partially Refunded',
        'signed partial refund webhook updates the booking only after provider confirmation');
    $firstRefundReplayResult = ce_payment_process_webhook(
        $con,
        $firstRefundBody,
        hash_hmac('sha256', $firstRefundBody, $webhookSecret),
        $firstRefundEventId
    );
    qa_payment_assert($firstRefundReplayResult['http_status'] === 200
        && str_contains($firstRefundReplayResult['message'], 'Duplicate'),
        'replayed refund webhook is acknowledged without double processing');

    $secondRefund = ce_payment_reserve_refund(
        $con,
        $capturedAttemptId,
        20000,
        1,
        'QA remaining refund',
        bin2hex(random_bytes(16))
    );
    $secondRefundResult = ce_payment_refund_provider_state($con, [
        'id' => 'rfnd_QAFULL1',
        'payment_id' => $payment['id'],
        'amount' => 20000,
        'currency' => 'INR',
        'status' => 'processed',
        'receipt' => $secondRefund['receipt'],
    ]);
    qa_payment_assert($secondRefundResult['status'] === 'processed'
        && qa_payment_fetch_booking($con, $webhookBookingId)['payment_status'] === 'Refunded',
        'sequential partial refunds reconcile to a fully refunded booking');
    ce_payment_provider_state($con, $payment, 'qa-refund-replay', null);
    $captureRow = $con->query("SELECT reconciliation_status,currency FROM ce_payment_attempts WHERE id=" . (int)$capturedAttemptId)->fetch_assoc();
    qa_payment_assert($captureRow['currency'] === 'INR' && $captureRow['reconciliation_status'] === 'None',
        'replaying a refunded capture preserves the original payment and currency');
    qa_payment_assert(qa_payment_fetch_booking($con, $webhookBookingId)['payment_status'] === 'Refunded',
        'a replayed capture cannot regress a refunded booking to Paid or Refund Required');

    $failedRefundBookingId = qa_payment_insert_booking($con, '100.00', date('Y-m-d H:i:s', time() + 3600));
    $failedRefundOrder = 'order_QAREFUNDFAIL1';
    qa_payment_insert_order($con, $failedRefundBookingId, $failedRefundOrder, 10000, date('Y-m-d H:i:s', time() + 1800));
    $failedRefundPayment = [
        'id' => 'pay_QAREFUNDFAIL1',
        'order_id' => $failedRefundOrder,
        'amount' => 10000,
        'currency' => 'INR',
        'status' => 'captured',
        'method' => 'upi',
        'created_at' => time(),
    ];
    ce_payment_provider_state($con, $failedRefundPayment, 'qa', null);
    $failedAttemptStmt = mysqli_prepare($con, 'SELECT id FROM ce_payment_attempts WHERE provider_payment_id=?');
    mysqli_stmt_bind_param($failedAttemptStmt, 's', $failedRefundPayment['id']);
    ce_payment_db_execute($failedAttemptStmt);
    $failedAttemptId = (int)mysqli_stmt_get_result($failedAttemptStmt)->fetch_assoc()['id'];
    $failedRefund = ce_payment_reserve_refund($con, $failedAttemptId, 10000, 1, 'QA failed refund', bin2hex(random_bytes(16)));
    $failedRefundResult = ce_payment_refund_provider_state($con, [
        'id' => 'rfnd_QAFAILED1',
        'payment_id' => $failedRefundPayment['id'],
        'amount' => 10000,
        'currency' => 'INR',
        'status' => 'failed',
        'receipt' => $failedRefund['receipt'],
    ]);
    qa_payment_assert($failedRefundResult['status'] === 'failed'
        && qa_payment_fetch_booking($con, $failedRefundBookingId)['payment_status'] === 'Paid',
        'failed provider refund does not mark a booking refunded');
    $duplicateOrder = 'order_QADUPLICATE1';
    qa_payment_insert_order($con, $webhookBookingId, $duplicateOrder, 25000, date('Y-m-d H:i:s', time() + 1800));
    $duplicateCapture = ce_payment_provider_state($con, [
        'id' => 'pay_QADUPLICATE1',
        'order_id' => $duplicateOrder,
        'amount' => 25000,
        'currency' => 'INR',
        'status' => 'captured',
        'method' => 'upi',
        'created_at' => time(),
    ], 'qa', null);
    $duplicateRow = mysqli_fetch_assoc(mysqli_query($con, "SELECT reconciliation_status FROM ce_payment_attempts WHERE provider_payment_id='pay_QADUPLICATE1'"));
    qa_payment_assert($duplicateCapture['status'] === 'review'
        && $duplicateRow['reconciliation_status'] === 'Refund Required'
        && qa_payment_fetch_booking($con, $webhookBookingId)['payment_status'] === 'Refunded',
        'a second capture for one booking is flagged without regressing its refund state');

    $recordedBookingId = qa_payment_insert_booking($con, '80.00', date('Y-m-d H:i:s', time() + 3600));
    $recordedOrder = 'order_QARECORDED1';
    qa_payment_insert_order($con, $recordedBookingId, $recordedOrder, 8000, date('Y-m-d H:i:s', time() + 1800));
    $recordedUpdate = mysqli_prepare($con, "UPDATE booking SET customer_id=1,payment_status='Recorded' WHERE id=?");
    mysqli_stmt_bind_param($recordedUpdate, 'i', $recordedBookingId);
    ce_payment_db_execute($recordedUpdate);
    try {
        ce_payment_create_order($con, $recordedBookingId, 1);
        qa_payment_assert(false, 'manually recorded booking cannot create another online order');
    } catch (DomainException $exception) {
        qa_payment_assert(true, 'manually recorded booking cannot create another online order');
    }
    $recordedPayment = [
        'id' => 'pay_QARECORDED1',
        'order_id' => $recordedOrder,
        'amount' => 8000,
        'currency' => 'INR',
        'status' => 'captured',
        'method' => 'upi',
        'created_at' => time(),
    ];
    $recordedCapture = ce_payment_provider_state($con, $recordedPayment, 'qa', null);
    $recordedReplay = ce_payment_provider_state($con, $recordedPayment, 'qa-replay', null);
    qa_payment_assert($recordedCapture['status'] === 'review' && $recordedReplay['status'] === 'review'
        && qa_payment_fetch_booking($con, $recordedBookingId)['payment_status'] === 'Refund Required',
        'late online capture cannot override an administrator-recorded payment');

    $mismatchBookingId = qa_payment_insert_booking($con, '200.00', date('Y-m-d H:i:s', time() + 3600));
    $mismatchOrder = 'order_QAMISMATCH1';
    qa_payment_insert_order($con, $mismatchBookingId, $mismatchOrder, 20000, date('Y-m-d H:i:s', time() + 1800));
    $mismatch = ce_payment_provider_state($con, [
        'id' => 'pay_QAMISMATCH1',
        'order_id' => $mismatchOrder,
        'amount' => 10000,
        'currency' => 'INR',
        'status' => 'captured',
        'method' => 'card',
        'created_at' => time(),
    ], 'qa', null);
    $mismatchRow = mysqli_fetch_assoc(mysqli_query($con, "SELECT reconciliation_status FROM ce_payment_attempts WHERE provider_payment_id='pay_QAMISMATCH1'"));
    qa_payment_assert($mismatch['status'] === 'review'
        && $mismatchRow['reconciliation_status'] === 'Refund Required',
        'captured amount mismatch is held for refund review');
    $mismatchReplay = ce_payment_provider_state($con, [
        'id' => 'pay_QAMISMATCH1',
        'order_id' => $mismatchOrder,
        'amount' => 10000,
        'currency' => 'INR',
        'status' => 'captured',
        'method' => 'card',
        'created_at' => time(),
    ], 'qa-replay', null);
    qa_payment_assert($mismatchReplay['status'] === 'review',
        'replayed captured mismatch remains flagged for administrator review');

    $lateBookingId = qa_payment_insert_booking($con, '90.00', date('Y-m-d H:i:s', time() - 60));
    $lateOrder = 'order_QAEXPIRED1';
    qa_payment_insert_order($con, $lateBookingId, $lateOrder, 9000, date('Y-m-d H:i:s', time() - 60));
    qa_payment_assert(ce_payment_expire_reservations($con)
        && qa_payment_fetch_booking($con, $lateBookingId)['payment_status'] === 'Payment Expired',
        'expired online reservation is cancelled and unavailable for retry');

    $delayedBookingId = qa_payment_insert_booking($con, '75.00', date('Y-m-d H:i:s', time() - 60));
    $delayedOrder = 'order_QADELAYED1';
    qa_payment_insert_order($con, $delayedBookingId, $delayedOrder, 7500, date('Y-m-d H:i:s', time() - 60));
    $delayedPayment = [
        'id' => 'pay_QADELAYED1',
        'order_id' => $delayedOrder,
        'amount' => 7500,
        'currency' => 'INR',
        'status' => 'captured',
        'method' => 'upi',
        'created_at' => time() - 120,
    ];
    $delayedBody = json_encode([
        'event' => 'payment.captured',
        'created_at' => time() - 120,
        'payload' => ['payment' => ['entity' => $delayedPayment]],
    ], JSON_THROW_ON_ERROR);
    $delayedResult = ce_payment_process_webhook(
        $con,
        $delayedBody,
        hash_hmac('sha256', $delayedBody, $webhookSecret),
        'evt_QADELAYED1'
    );
    qa_payment_assert($delayedResult['http_status'] === 200
        && qa_payment_fetch_booking($con, $delayedBookingId)['payment_status'] === 'Paid',
        'delayed webhook accepts a capture provider-timestamped before reservation expiry');

    $lateWebhookBookingId = qa_payment_insert_booking($con, '65.00', date('Y-m-d H:i:s', time() - 60));
    $lateWebhookOrder = 'order_QALATE1';
    qa_payment_insert_order($con, $lateWebhookBookingId, $lateWebhookOrder, 6500, date('Y-m-d H:i:s', time() - 60));
    $latePayment = [
        'id' => 'pay_QALATE1',
        'order_id' => $lateWebhookOrder,
        'amount' => 6500,
        'currency' => 'INR',
        'status' => 'captured',
        'method' => 'upi',
        'created_at' => time(),
    ];
    $lateBody = json_encode([
        'event' => 'payment.captured',
        'created_at' => time(),
        'payload' => ['payment' => ['entity' => $latePayment]],
    ], JSON_THROW_ON_ERROR);
    $lateResult = ce_payment_process_webhook(
        $con,
        $lateBody,
        hash_hmac('sha256', $lateBody, $webhookSecret),
        'evt_QALATE1'
    );
    $lateBookingState = qa_payment_fetch_booking($con, $lateWebhookBookingId);
    qa_payment_assert($lateResult['http_status'] === 200
        && $lateBookingState['status'] === 'Cancelled'
        && $lateBookingState['payment_status'] === 'Refund Required',
        'post-expiry capture releases the booking and requires refund review');

    $authBooking = qa_payment_insert_booking($con, '99.00', date('Y-m-d H:i:s', time() + 1800));
    $con->query("UPDATE booking SET customer_id=1 WHERE id=" . (int)$authBooking);
    qa_payment_insert_order($con, $authBooking, 'order_QAAUTH', 9900, date('Y-m-d H:i:s', time() + 1800));
    $authPayment = ['id'=>'pay_QAAUTH','order_id'=>'order_QAAUTH','amount'=>9900,'currency'=>'INR','status'=>'authorized'];
    ce_payment_provider_state($con, $authPayment, 'qa', null);
    $authRow = $con->query("SELECT currency FROM ce_payment_attempts WHERE provider_payment_id='pay_QAAUTH'")->fetch_row();
    qa_payment_assert($authRow[0] === 'INR', 'provider authorization currency remains a string');
    qa_payment_assert(!ce_payment_checkout_order_for_customer($con, 'order_QAAUTH', $authBooking, 2),
        'another customer cannot retrieve the test order');
    try {
        ce_payment_create_order($con, $authBooking, 1);
        qa_payment_assert(false, 'pending authorizations block checkout retry');
    } catch (DomainException $exception) {
        qa_payment_assert(str_contains($exception->getMessage(), 'authorized'), 'pending authorizations block checkout retry');
    }
    $authPayment['status'] = 'captured';
    ce_payment_provider_state($con, $authPayment, 'qa', null);
    $authPayment['id'] = 'pay_QAEXTRA';
    ce_payment_provider_state($con, $authPayment, 'qa', null);
    $extraId = (int)$con->query("SELECT id FROM ce_payment_attempts WHERE provider_payment_id='pay_QAEXTRA'")->fetch_row()[0];
    $refund = ce_payment_reserve_refund($con, $extraId, 9900, 1, 'QA duplicate', bin2hex(random_bytes(16)));
    ce_payment_refund_provider_state($con, [
        'id'=>'rfnd_QAEXTRA','payment_id'=>'pay_QAEXTRA','amount'=>9900,'currency'=>'INR',
        'status'=>'processed','receipt'=>$refund['receipt']
    ]);
    qa_payment_assert(qa_payment_fetch_booking($con, $authBooking)['payment_status']==='Paid',
        'refunding only a duplicate preserves the valid payment');
    $api = ce_payment_api();
    $signatureOrder = 'order_QASIGN1';
    $signaturePayment = 'pay_QASIGN1';
    $paymentSignature = hash_hmac('sha256', $signatureOrder . '|' . $signaturePayment, $testKey);
    $api->utility->verifyPaymentSignature([
        'razorpay_order_id' => $signatureOrder,
        'razorpay_payment_id' => $signaturePayment,
        'razorpay_signature' => $paymentSignature,
    ]);
    qa_payment_assert(true, 'official SDK verifies a valid test Checkout signature offline');

    try {
        $api->utility->verifyPaymentSignature([
            'razorpay_order_id' => $signatureOrder,
            'razorpay_payment_id' => $signaturePayment,
            'razorpay_signature' => str_repeat('0', 64),
        ]);
        qa_payment_assert(false, 'invalid Checkout signature is rejected');
    } catch (\Razorpay\Api\Errors\SignatureVerificationError $exception) {
        qa_payment_assert(true, 'invalid Checkout signature is rejected');
    }

    $badWebhook = ce_payment_process_webhook($con, $body, 'invalid-signature', 'evt_QABADSIGNATURE');
    qa_payment_assert($badWebhook['http_status'] === 400, 'invalid webhook signature is rejected');
    $passed = true;
} finally {
    if ($qaCreated) {
        mysqli_select_db($con, 'classic_events');
        mysqli_query($con, "DROP DATABASE `$qaDatabase`");
    }
    mysqli_close($con);
}

if ($passed) {
    echo "QA database was dropped; no production booking/payment rows were changed." . PHP_EOL;
}
