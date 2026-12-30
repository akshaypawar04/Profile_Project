<?php
declare(strict_types=1);

require_once __DIR__.'/booking_selection.php';
require_once __DIR__.'/service_booking.php';
require_once __DIR__.'/payment_gateway.php';

/** The client receives only a change detector. The package and services are always
 *  reloaded from the session and database, including at transaction commit. */
function ce_booking_fingerprint(array $package, array $summary): string
{
    $lines = [];
    foreach ($summary['items'] as $line) {
        $lines[] = [$line['id'], $line['display_name'], $line['unit_price'], $line['quantity']];
    }
    return hash('sha256', serialize([$package, $lines]));
}

function ce_booking_draft(array $post): array
{
    $draft = [];
    foreach (['date'=>10, 'guest_count'=>10, 'venue'=>180, 'location'=>240, 'requirements'=>2000] as $key=>$limit) {
        $value = $post[$key] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) || mb_strlen($value) > $limit) {
            throw new DomainException('Check the length and format of your '.str_replace('_',' ',$key).'.');
        }
        $draft[$key] = trim($value);
    }
    return $draft;
}

function ce_booking_validate_details(array $details, array $package): void
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $details['date']);
    if (!$date || $date->format('Y-m-d') !== $details['date'] || $date < new DateTimeImmutable('tomorrow')) {
        throw new DomainException('Choose a valid future event date.');
    }
    $capacity = (int)($package['guest_capacity'] ?? 0) ?: 100000;
    if (!filter_var($details['guest_count'], FILTER_VALIDATE_INT, ['options' => ['min_range'=>1, 'max_range'=>$capacity]])) {
        throw new DomainException('Enter a guest count from 1 to '.number_format($capacity).' for this package.');
    }
    foreach (['venue','location'] as $field) {
        if (mb_strlen($details[$field]) < 2 || preg_match('/[\r\n\t]/', $details[$field]) || !preg_match('/[\p{L}\p{N}]/u', $details[$field])) {
            throw new DomainException('Enter a valid '.$field.' on a single line.');
        }
    }
}

function ce_booking_paise(array $package, array $summary): int
{
    $total = ce_payment_amount_to_paise(number_format((float)$package['price'], 2, '.', ''), true);
    foreach ($summary['items'] as $item) {
        $total += ce_payment_amount_to_paise((string)$item['starting_price'], true) * (int)$item['quantity'];
    }
    if ($total < 1 || $total > 999999999999) {
        throw new DomainException('This total is outside the supported range. Please contact our team for a quote.');
    }
    return $total;
}

function ce_booking_check(mysqli $con, ?array $package, array $summary, array $details, string $selection, bool $lock = false): int
{
    if (!$package || $summary['error'] !== '' || !hash_equals(ce_booking_fingerprint($package, $summary), $selection)) {
        throw new DomainException('Your selection or pricing has changed. Check the updated summary before continuing.');
    }
    ce_booking_validate_details($details, $package);
    if (!ce_booking_package_available($con, $package['event_type'], (int)$package['id'], $details['date'], $lock, $package['source'])) {
        throw new DomainException('This package is already booked for that date. Choose another date or package.');
    }
    if (!ce_booking_services_available($con, $summary['items'], $details['date'], $lock)) {
        throw new DomainException('A selected service is already booked for that date. Choose another date or remove the service.');
    }
    return ce_booking_paise($package, $summary);
}

function ce_booking_previous(mysqli $con, string $token, int $customerId): ?array
{
    if (!preg_match('/^[0-9a-f]{64}$/D', $token)) return null;
    return ce_booking_query($con, 'SELECT id,payment_method,payment_status FROM booking WHERE source_token=? AND customer_id=?',
        'si', [$token, $customerId])->get_result()->fetch_assoc();
}

function ce_booking_commit(mysqli $con, int $customerId, array $review, string $payment): int
{
    if (!in_array($payment, ['pay_later','razorpay'], true)) {
        throw new DomainException('Choose a supported payment option.');
    }
    $online = $payment === 'razorpay';
    if ($online && !ce_payment_razorpay_configured()) {
        throw new DomainException('Online checkout is unavailable. Choose Pay Later to continue.');
    }
    if (!$con->begin_transaction()) throw new RuntimeException('Booking transaction unavailable.');
    try {
        $package = ce_booking_selected_package($con, true);
        $summary = ce_service_load_session_addons($con, true);
        $details = $review['details'];
        $total = ce_booking_check($con, $package, $summary, $details, $review['selection'], true);
        $customer = ce_booking_query($con, 'SELECT nm,surnm,email,mo FROM registration WHERE id=? AND active=1 FOR UPDATE',
            'i', [$customerId])->get_result()->fetch_assoc();
        if (!$customer) throw new DomainException('Sign in again to verify your account.');

        ce_booking_query($con, "INSERT INTO booking (
            customer_id,nm,email,mo,theme,thm_nm,event_type,package_id,price,date,
            status,payment_status,payment_method,reservation_expires_at,source_token,
            venue,location,guest_count,requirements,package_source
        ) VALUES (?,?,?,?,?,?,?,?,?,?,'Pending',?,?,?,?,?,?,?,?,?)",
        'issssssidsssssssiss', [
            $customerId, trim($customer['nm'].' '.$customer['surnm']), $customer['email'], $customer['mo'],
            $package['img'], $package['nm'], $package['event_type'], $package['id'], $total / 100, $details['date'],
            $online ? 'Payment Pending' : 'Pay Later', $online ? 'Razorpay' : 'Pay Later',
            $online ? date('Y-m-d H:i:s', time()+1800) : null, $review['token'],
            $details['venue'], $details['location'], (int)$details['guest_count'], $details['requirements'], $package['source']
        ]);
        $bookingId = (int)$con->insert_id;
        foreach ($summary['items'] as $line) {
            ce_booking_query($con, 'INSERT INTO booking_catalogue_addons
                (booking_id,item_id,item_code,item_name,quantity,unit_price_snapshot,line_total)
                VALUES (?,?,?,?,?,?,?)', 'iissidd',
                [$bookingId, $line['id'], $line['unique_code'], $line['display_name'], $line['quantity'],
                 $line['unit_price'], $line['line_total']]);
        }
        if (!$con->commit()) throw new RuntimeException('Booking commit failed.');
        return $bookingId;
    } catch (Throwable $error) {
        $con->rollback();
        if ($error->getCode() === 1062) {
            throw new DomainException('This reservation has already been made. Check your bookings or choose another date.');
        }
        throw $error;
    }
}
