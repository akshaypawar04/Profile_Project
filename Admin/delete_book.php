<?php
require __DIR__.'/../app/staff.php';
ce_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    ce_staff_failure(405, 'Delete bookings using the form on the bookings page.');
}
if (!ce_csrf_verify()) {
    ce_staff_failure(403, 'This delete request has expired. Reload the bookings page and try again.');
}

$rawId = $_POST['id'] ?? null;
$id = is_string($rawId)
    ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
if ($id === false) {
    $_SESSION['booking_delete_error'] = 'Enter a valid booking number. No booking was deleted.';
    ce_redirect('view_order.php');
}

$transactionActive = false;
try {
    if (!$con->begin_transaction()) {
        throw new RuntimeException('Could not start the booking delete transaction.');
    }
    $transactionActive = true;

    // Lock the parent row before checking references so a related row cannot be
    // added between the safety check and the delete.
    $booking = $con->prepare('SELECT id FROM booking WHERE id=? FOR UPDATE');
    $booking->bind_param('i', $id);
    $booking->execute();
    if (!$booking->get_result()->fetch_assoc()) {
        $con->rollback();
        $transactionActive = false;
        $_SESSION['booking_delete_error'] = 'Booking not found. No booking was deleted.';
        ce_redirect('view_order.php');
    }

    // Refuse to delete the parent when any table has a foreign-key reference.
    // This also protects rows whose constraint would otherwise cascade-delete.
    $references = $con->prepare("SELECT TABLE_NAME, COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA=DATABASE()
          AND REFERENCED_TABLE_NAME='booking'
          AND REFERENCED_COLUMN_NAME='id'");
    $references->execute();
    $referenceRows = $references->get_result();
    $hasRelatedRecords = false;
    while ($reference = $referenceRows->fetch_assoc()) {
        $table = str_replace('`', '``', (string)$reference['TABLE_NAME']);
        $column = str_replace('`', '``', (string)$reference['COLUMN_NAME']);
        $related = $con->prepare("SELECT 1 FROM `{$table}` WHERE `{$column}`=? LIMIT 1");
        $related->bind_param('i', $id);
        $related->execute();
        if ($related->get_result()->fetch_row()) {
            $hasRelatedRecords = true;
            break;
        }
    }

    if ($hasRelatedRecords) {
        $con->rollback();
        $transactionActive = false;
        $_SESSION['booking_delete_error'] = 'This booking has related payment, service, feedback, or audit records and cannot be deleted.';
        ce_redirect('view_order.php');
    }

    $delete = $con->prepare('DELETE FROM booking WHERE id=?');
    $delete->bind_param('i', $id);
    $delete->execute();
    if ($delete->affected_rows !== 1) {
        $con->rollback();
        $transactionActive = false;
        $_SESSION['booking_delete_error'] = 'Booking not found. No booking was deleted.';
        ce_redirect('view_order.php');
    }
    if (!$con->commit()) {
        throw new RuntimeException('Could not commit the booking delete.');
    }
    $transactionActive = false;
    $_SESSION['staff_notice'] = 'Booking #'.$id.' was deleted.';
} catch (Throwable $error) {
    if ($transactionActive) {
        try {
            $con->rollback();
        } catch (Throwable $rollbackError) {
            error_log('Admin booking delete rollback failed.');
        }
    }
    if ((int)$error->getCode() === 1451) {
        $_SESSION['booking_delete_error'] = 'This booking has related records and cannot be deleted.';
    } else {
        $_SESSION['booking_delete_error'] = 'The booking could not be deleted. Please reload and try again.';
        error_log('Admin booking delete failed ('.(int)$error->getCode().').');
    }
}

ce_redirect('view_order.php');
