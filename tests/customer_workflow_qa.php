<?php
declare(strict_types=1);

// CLI only. Logical isolation from all installed databases and all external payment services.
if (PHP_SAPI !== 'cli') exit;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
$name = 'ce_customer_qa_' . bin2hex(random_bytes(8));
$db = new mysqli('127.0.0.1', getenv('CE_QA_USER') ?: 'root', getenv('CE_QA_PASSWORD') ?: '',
    null, (int)(getenv('CE_QA_PORT') ?: 3307));
$db->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
register_shutdown_function(static function () use ($db, $name): void {
    $db->query("DROP DATABASE `$name`");
    echo "QA schema removed.\n";
});
$db->select_db($name);
$db->set_charset('utf8mb4');

function customer_qa_check(bool $ok, string $description): void
{
    if (!$ok) throw new RuntimeException($description);
    echo "PASS $description\n";
}

function customer_qa_reject(callable $operation, string $reason, string $description): void
{
    try {
        $operation();
    } catch (DomainException $exception) {
        customer_qa_check(str_contains($exception->getMessage(), $reason), $description);
        return;
    }
    throw new RuntimeException($description);
}

function customer_qa_block(mysqli $db, string $sql, string $description): void
{
    try {
        $db->query($sql);
    } catch (mysqli_sql_exception $error) {
        customer_qa_check($error->getCode() === 1644, $description);
        return;
    }
    throw new RuntimeException($description);
}

foreach (['Database/install.sql', 'migrations/20261228_access.sql', 'migrations/20261228_booking.sql',
    'migrations/20261228_customer.sql', 'migrations/20261228_operations.sql', 'migrations/20261229_ownership.sql'] as $path) {
    $sql = file_get_contents($root . '/' . $path);
    if (!$sql || preg_match('/(?:^|;)\s*(?:USE\s|(?:DROP|CREATE)\s+DATABASE\s)/im', $sql)) {
        throw new RuntimeException('Expected an in-schema migration.');
    }
    if ($path === 'migrations/20261229_ownership.sql') {
        // Exercise a pre-migration orphan on synthetic records only.
        $db->query("INSERT INTO booking(customer_id,nm,email,mo,theme,thm_nm,price,date,status)
            VALUES(88,'Test','a@example.test','9000000001','test.jpg','Past',100,CURDATE(),'Completed')");
        // DELIMITER is a mysql CLI instruction. multi_query accepts trigger bodies directly.
        $sql = preg_replace('/^DELIMITER .*$/m', '', str_replace('END//', 'END;', $sql));
    }
    $db->multi_query($sql);
    do {
        if ($result = $db->store_result()) $result->free();
    } while ($db->more_results() && $db->next_result());
}

putenv('CE_DB_CONFIG_FILE=' . __DIR__ . '/no-local-configuration.ini');
putenv('CE_HOST=127.0.0.1');
putenv('CE_PORT=' . (getenv('CE_QA_PORT') ?: '3307'));
putenv('CE_USER=' . (getenv('CE_QA_USER') ?: 'root'));
putenv('CE_PASSWORD=' . (getenv('CE_QA_PASSWORD') ?: ''));
putenv('CE_DB_NAME=' . $name);
putenv('RAZORPAY_MODE=test');
session_save_path(sys_get_temp_dir());
require $root . '/app/bootstrap.php';
session_destroy();
require $root . '/app/booking_workflow.php';
require $root . '/app/customer_portal.php';
customer_qa_check($con->query('SELECT DATABASE()')->fetch_row()[0] === $name, 'Only the temporary schema is selected');

$con->query("INSERT INTO registration (nm,surnm,unm,email,pswd,mo,gen,adrs) VALUES
    ('Test','Alpha','qa_a','a@example.test','','9000000001',1,'QA Road'),
    ('Test','Beta','qa_b','b@example.test','','9000000002',0,'QA Road')");
[$a, $b] = $con->query('SELECT id,nm,surnm,email FROM registration ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$owner = (int)$a['id'];
$other = (int)$b['id'];
customer_qa_block($con, "INSERT INTO registration(id,nm,surnm,unm,email,pswd,mo,gen,adrs)
    VALUES(88,'Test','History','qa_old','old@example.test','','9000000003',1,'QA Road')",
    'Historical customer IDs cannot be reclaimed');
customer_qa_block($con, "UPDATE booking SET customer_id=$owner WHERE customer_id=88",
    'Historical bookings cannot be reassigned');
customer_qa_check(!ce_account_notifications($con, $owner, 10, 0),
    'Matching contact details do not grant historical booking access');
$con->query("UPDATE registration SET active=0 WHERE id=$other");
customer_qa_block($con, "INSERT INTO booking(customer_id,nm,email,mo,theme,thm_nm,price,date)
    VALUES($other,'Test','b@example.test','9000000002','test.jpg','Event',100,CURDATE()+INTERVAL 1 MONTH)",
    'Disabled accounts cannot create bookings');
$con->query("UPDATE registration SET active=1 WHERE id=$other");
$con->query("UPDATE catalogue_items SET starting_price=175.25 WHERE unique_code='CE-CATERING-01'");
$serviceId = (int)$con->query("SELECT id FROM catalogue_items WHERE unique_code='CE-CATERING-01'")->fetch_row()[0];
$con->query('UPDATE catalogue_packages SET price=12000.75 WHERE id=1');
$_SESSION['customer_id'] = $owner;
$_SESSION['catalogue_booking'] = ['item_id' => 1, 'package_id' => 1];
$_SESSION['service_addons'] = [$serviceId => ['quantity' => 30]];
$package = ce_booking_selected_package($con);
$summary = ce_service_load_session_addons($con);
$date = date('Y-m-d', strtotime('+40 days'));
$details = ce_booking_draft(['date' => $date, 'guest_count' => '30', 'venue' => 'QA Hall',
    'location' => 'पुणे', 'requirements' => 'Step-free entry']);
$selection = ce_booking_fingerprint($package, $summary);
$review = ['details' => $details, 'selection' => $selection, 'token' => bin2hex(random_bytes(32))];
customer_qa_check(ce_booking_check($con, $package, $summary, $details, $selection) === 1725825,
    'Package and catering use exact paise');
customer_qa_reject(fn() => ce_booking_validate_details(['date' => date('Y-m-d')] + $details, $package),
    'future event date', 'Same-day requests rejected');
customer_qa_reject(fn() => ce_booking_validate_details(['guest_count' => '1000001'] + $details, $package),
    'guest count', 'Package capacity enforced');
$con->query('UPDATE catalogue_packages SET price=13500.50 WHERE id=1');
customer_qa_reject(fn() => ce_booking_commit($con, $owner, $review, 'pay_later'), 'pricing has changed',
    'A changed price invalidates the pending review');
$con->query('UPDATE catalogue_packages SET price=12000.75 WHERE id=1');
$id = ce_booking_commit($con, $owner, $review, 'pay_later');
$snapshot = $con->query("SELECT b.*, a.line_total FROM booking b JOIN booking_catalogue_addons a ON a.booking_id=b.id
    WHERE b.id=$id")->fetch_assoc();
customer_qa_check($snapshot['price'] === '17258.25' && $snapshot['line_total'] === '5257.50'
    && $snapshot['location'] === $details['location'] && (int)$snapshot['customer_id'] === $owner
    && $snapshot['package_source'] === 'catalogue', 'Owner, UTF-8 details and service snapshots persisted together');
customer_qa_block($con, "DELETE FROM registration WHERE id=$owner", 'Customer booking history survives account removal attempts');
customer_qa_block($con, "UPDATE registration SET id=101 WHERE id=$owner", 'Customer identifiers are immutable');
customer_qa_check(ce_booking_previous($con, $review['token'], $other) === null
    && (int)ce_booking_previous($con, $review['token'], $owner)['id'] === $id,
    'Only the owner can recover a previous submission');
customer_qa_check(ce_payment_booking_for_customer($con, $id, $other) === null
    && !ce_account_notifications($con, $other, 10, 0), 'No cross-account checkout or notification data');
customer_qa_check(!ce_booking_services_available($con, $summary['items'], $date)
    && !ce_booking_package_available($con, $package['event_type'], 1, $date, false, 'catalogue')
    && ce_booking_package_available($con, $package['event_type'], 1, $date, false, 'legacy'),
    'Date conflicts block the same service or package without colliding across sources');
$_POST = ['action' => 'cancel', 'booking_id' => $id];
customer_qa_reject(fn() => ce_account_action($con, $a), 'session expired', 'Missing CSRF token rejected');
$_POST['csrf_token'] = ce_csrf_token();
customer_qa_reject(fn() => ce_account_action($con, $b), 'Booking unavailable', 'Non-owner cannot cancel');
ce_account_action($con, $a);
customer_qa_check(ce_booking_services_available($con, $summary['items'], $date)
    && ce_booking_package_available($con, $package['event_type'], 1, $date, false, 'catalogue'),
    'Cancelling an unpaid pending request releases the package and service');
$review['token'] = bin2hex(random_bytes(32));
$id = ce_booking_commit($con, $owner, $review, 'pay_later');
$con->query("UPDATE booking SET status='Confirmed' WHERE id=$id");
$_POST['booking_id'] = $id;
ce_account_action($con, $a);
customer_qa_check((bool)$con->query("SELECT id FROM booking WHERE id=$id AND status='Confirmed'
    AND cancel_requested_at IS NOT NULL")->fetch_row(), 'Confirmed cancellations await planner review');
$_POST = ['action' => 'review', 'csrf_token' => ce_csrf_token(), 'booking_id' => $id, 'rating' => 5, 'comment' => 'QA review'];
customer_qa_reject(fn() => ce_account_action($con, $a), 'completed event', 'Future events cannot be reviewed');
$con->query("UPDATE booking SET status='Completed',cancel_requested_at=NULL,date=CURDATE() WHERE id=$id");
customer_qa_reject(fn() => ce_account_action($con, $b), 'Booking unavailable', 'Non-owner cannot review');
ce_account_action($con, $a);
customer_qa_check((int)$con->query("SELECT rating FROM feedback WHERE booking_id=$id")->fetch_row()[0] === 5,
    'Owner review saved for completed event');
$_POST = ['action' => 'read', 'csrf_token' => ce_csrf_token()];
ce_account_action($con, $a);
$notes = ce_account_notifications($con, $owner, 10, 0);
customer_qa_check(count($notes) === 4 && !array_filter(array_column($notes, 'unread')),
    'Customer can mark the booking timeline as read');
