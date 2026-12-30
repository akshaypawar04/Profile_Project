<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/reservation_view.php';
ce_require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ce_csrf_verify()) {
    ce_redirect('catalogue.php');
}

$itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$packageId = filter_var($_POST['package_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($itemId === false || $packageId === false) {
    ce_redirect('catalogue.php');
}

$stmt = mysqli_prepare($con, 'SELECT cp.id
    FROM catalogue_items ci
    JOIN catalogue_categories cc ON cc.id=ci.category_id
    JOIN catalogue_packages cp ON cp.item_id=ci.id
    WHERE ci.id=? AND cp.id=? AND ci.active=1 AND cc.active=1 AND cp.active=1 AND ci.availability_status<>\'Unavailable\'');
if (!$stmt) {
    error_log('Catalogue booking package could not be prepared: ' . mysqli_error($con));
    http_response_code(503);
    ce_reservation_unavailable('The selected package could not be checked. Please try again.');
}
mysqli_stmt_bind_param($stmt, 'ii', $itemId, $packageId);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Catalogue booking package lookup failed: ' . mysqli_stmt_error($stmt));
    http_response_code(503);
    ce_reservation_unavailable('The selected package could not be checked. Please try again.');
}
if (!mysqli_stmt_get_result($stmt)->fetch_assoc()) {
    ce_redirect('catalogue.php');
}

$_SESSION['catalogue_booking'] = [
    'item_id' => $itemId,
    'package_id' => $packageId,
];
unset($_SESSION['legacy_booking'], $_SESSION['booking_review']);
ce_redirect('cart.php');
