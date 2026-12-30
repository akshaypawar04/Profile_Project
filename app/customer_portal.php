<?php
declare(strict_types=1);

require_once __DIR__ . '/payment_gateway.php';

function ce_account_query(mysqli $con, string $sql, string $types, ...$args): mysqli_stmt
{
    $statement = ce_payment_db_prepare($con, $sql);
    $statement->bind_param($types, ...$args);
    ce_payment_db_execute($statement);
    return $statement;
}

function ce_account_input(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function ce_account_action(mysqli $con, array $customer): string
{
    $customerId = (int)$customer['id'];
    if (!ce_csrf_verify()) {
        throw new DomainException('Your session expired. Refresh the page and try again.');
    }
    $action = ce_account_input('action');
    if ($action === 'read') {
        ce_account_query($con, 'UPDATE registration SET notifications_read_at=NOW() WHERE id=?', 'i', $customerId);
        return 'All notifications marked as read.';
    }
    if ($action === 'profile') {
        $first = ce_account_input('nm');
        $last = ce_account_input('surnm');
        $email = strtolower(ce_account_input('email'));
        $phone = ce_account_input('mo');
        $address = ce_account_input('adrs');
        foreach ([$first, $last] as $name) {
            if (!preg_match("/^[\p{L}][\p{L}\p{M} .’'-]{0,59}$/uD", $name)) {
                throw new DomainException('Enter a first name and surname of up to 60 characters each.');
            }
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190
            || !preg_match('/^[6-9][0-9]{9}$/D', $phone)) {
            throw new DomainException('Enter a valid email and 10-digit Indian mobile number.');
        }
        if ($address === '' || mb_strlen($address) > 255) {
            throw new DomainException('Enter a postal address of up to 255 characters.');
        }
        $conflict = ce_account_query($con, 'SELECT id FROM registration WHERE unm=? AND id<>?',
            'si', $email, $customerId)->get_result()->fetch_row();
        if ($conflict) throw new DomainException('That email is already registered.');
        ce_account_query($con, 'UPDATE registration SET nm=?,surnm=?,email=?,mo=?,adrs=? WHERE id=? AND active=1',
            'sssssi', $first, $last, $email, $phone, $address, $customerId);
        return 'Your profile was updated. Existing booking details stay as submitted.';
    }
    if ($action === 'password') {
        if (!ce_rate_allowed('change-' . $customerId, 6)) {
            throw new DomainException('Too many password changes attempted. Try again in 15 minutes.');
        }
        $current = $_POST['current_password'] ?? null;
        $password = $_POST['new_password'] ?? null;
        if (!is_string($current) || !ce_verify_password($current, $customer['pswd'])) {
            throw new DomainException('Current password is incorrect.');
        }
        if (!is_string($password) || !ce_password_valid($password) || str_contains($password, "\0")
            || $current === $password || $password !== ($_POST['repeat_password'] ?? null)) {
            throw new DomainException('Enter a different password that meets the requirements and confirm it exactly.');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $update = ce_account_query($con, 'UPDATE registration SET pswd=? WHERE id=? AND BINARY pswd=?',
            'sis', $hash, $customerId, $customer['pswd']);
        if ($update->affected_rows !== 1) {
            throw new DomainException('Your account has changed. Sign in again to update your password.');
        }
        ce_refresh_auth($hash);
        return 'Your password was changed.';
    }

    $id = filter_var($_POST['booking_id'] ?? $_POST['cancel_booking'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) throw new DomainException('Select a valid booking.');
    if (!$con->begin_transaction()) throw new RuntimeException('Account transaction unavailable.');
    try {
        $booking = ce_account_query($con, 'SELECT status,payment_status,payment_method,cancel_requested_at
            FROM booking WHERE id=? AND customer_id=? FOR UPDATE', 'ii', $id, $customerId)->get_result()->fetch_assoc();
        if (!$booking) throw new DomainException('Booking unavailable.');
        if ($action === 'review') {
            $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
            $message = ce_account_input('comment');
            if ($booking['status'] !== 'Completed' || !$rating || $rating < 1 || $rating > 5
                || $message === '' || mb_strlen($message) > 1500) {
                throw new DomainException('Review a completed event with a rating from 1 to 5 and a short comment.');
            }
            $name = trim($customer['nm'] . ' ' . $customer['surnm']);
            ce_account_query($con, 'INSERT INTO feedback (booking_id,rating,unm,email,comment) VALUES (?,?,?,?,?)',
                'iisss', $id, $rating, $name, $customer['email'], $message);
            $message = 'Thank you for reviewing your event.';
        } elseif ($action === 'cancel' || isset($_POST['cancel_booking'])) {
            if (!in_array($booking['status'], ['Pending','Confirmed'], true) || $booking['cancel_requested_at']) {
                throw new DomainException('This booking cannot be cancelled again.');
            }
            $direct = $booking['status'] === 'Pending' && $booking['payment_method'] === 'Pay Later'
                && $booking['payment_status'] === 'Pay Later';
            if ($direct) {
                ce_account_query($con, "UPDATE booking SET status='Cancelled' WHERE id=? AND customer_id=?", 'ii', $id, $customerId);
                $message = 'You cancelled this booking. No payment is due.';
                $booking['status'] = 'Cancelled';
            } else {
                ce_account_query($con, 'UPDATE booking SET cancel_requested_at=NOW() WHERE id=? AND customer_id=?',
                    'ii', $id, $customerId);
                $message = 'Cancellation requested. Your planner will review it before closing the booking.';
            }
            ce_account_query($con, 'INSERT INTO ce_booking_log (booking_id,status,payment_status,notes) VALUES (?,?,?,?)',
                'isss', $id, $booking['status'], $booking['payment_status'], $message);
        } else {
            throw new DomainException('Select an account action.');
        }
        if (!$con->commit()) throw new RuntimeException('Account update failed.');
        return $message;
    } catch (Throwable $error) {
        $con->rollback();
        throw $error;
    }
}

function ce_account_notifications(mysqli $con, int $customerId, int $limit, int $offset): array
{
    // Read events through their owned booking. Customers never read an email-based shared inbox.
    $sql = "SELECT n.*, b.thm_nm, (r.notifications_read_at IS NULL OR n.event_at>r.notifications_read_at) AS unread
        FROM (
            SELECT id AS booking_id,created_at AS event_at,
                _utf8mb4'Booking request received' COLLATE utf8mb4_unicode_ci AS title,
                _utf8mb4'Open the booking to see your event details.' COLLATE utf8mb4_unicode_ci AS note
                FROM booking WHERE customer_id=?
            UNION ALL
            SELECT l.booking_id,l.created_at,CONCAT('Booking · ',l.status,' / ',l.payment_status) COLLATE utf8mb4_unicode_ci,
                l.notes COLLATE utf8mb4_unicode_ci
                FROM ce_booking_log l JOIN booking b ON b.id=l.booking_id WHERE b.customer_id=?
            UNION ALL
            SELECT o.booking_id,e.created_at,
                CONCAT(IF(e.event_type LIKE 'refund.%','Refund','Payment'),' · ',e.status) COLLATE utf8mb4_unicode_ci,
                IF(e.amount_paise IS NULL,'',CONCAT('₹',FORMAT(e.amount_paise/100,2),' · Razorpay TEST')) COLLATE utf8mb4_unicode_ci
                FROM ce_payment_events e JOIN ce_payment_orders o ON o.id=e.payment_order_id
                JOIN booking b ON b.id=o.booking_id WHERE b.customer_id=?
        ) n JOIN booking b ON b.id=n.booking_id JOIN registration r ON r.id=b.customer_id
        WHERE b.customer_id=? ORDER BY event_at DESC,booking_id DESC,title LIMIT ? OFFSET ?";
    return ce_account_query($con, $sql, 'iiiiii', $customerId, $customerId, $customerId, $customerId, $limit, $offset)
        ->get_result()->fetch_all(MYSQLI_ASSOC);
}

function ce_account_csrf(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . ce_e(ce_csrf_token()) . '">';
}

function ce_account_pager(string $tab, int $page, bool $more): void
{
    if ($page < 2 && !$more) return;
    ?>
    <nav class="rs-actions" aria-label="Results">
        <?php if ($page > 1): ?><a class="rs-link" href="?tab=<?=ce_e($tab)?>&amp;page=<?=$page-1?>">← Previous</a><?php endif ?>
        <span>Page <?=$page?></span>
        <?php if ($more): ?><a class="rs-link" href="?tab=<?=ce_e($tab)?>&amp;page=<?=$page+1?>">Next →</a><?php endif ?>
    </nav>
    <?php
}

function ce_account_money(int $amountPaise): string
{
    return '₹' . number_format($amountPaise / 100, $amountPaise % 100 === 0 ? 0 : 2);
}
