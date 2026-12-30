<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/service_catalogue.php';
ce_require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ce_csrf_verify()) {
    $_SESSION['service_flash_error'] = 'Your session expired. Please try again.';
    ce_redirect('cart.php');
}

$action = $_POST['action'] ?? 'add';
unset($_SESSION['booking_review']);
if ($action === 'clear') {
    unset($_SESSION['service_addons']);
    $_SESSION['service_flash_success'] = 'Selected services were cleared from your booking.';
    ce_redirect('cart.php');
}

$itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($itemId === false) {
    $_SESSION['service_flash_error'] = 'Choose a valid service.';
    ce_redirect('cart.php');
}
if ($action === 'remove') {
    unset($_SESSION['service_addons'][(int)$itemId]);
    $_SESSION['service_flash_success'] = 'The service was removed from your booking.';
    ce_redirect('cart.php');
}
if ($action !== 'add') {
    $_SESSION['service_flash_error'] = 'Choose a valid service action.';
    ce_redirect('cart.php');
}
$quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($quantity === false) {
    $_SESSION['service_flash_error'] = 'Choose a valid service quantity.';
    ce_redirect('cart.php');
}

$stmt = mysqli_prepare($con, 'SELECT ci.*,cc.code AS category_code FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id WHERE ci.id=? AND ci.active=1 AND cc.active=1 AND ci.availability_status<>\'Unavailable\' AND cc.code IN (\'CATERING\',\'PHOTOGRAPHY\',\'ADDITIONAL\')');
if (!$stmt) {
    error_log('Add service prepare failed: ' . mysqli_error($con));
    $_SESSION['service_flash_error'] = 'The service could not be added. Please try again.';
    ce_redirect('cart.php');
}
mysqli_stmt_bind_param($stmt, 'i', $itemId);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Add service lookup failed: ' . mysqli_stmt_error($stmt));
    $_SESSION['service_flash_error'] = 'The service could not be added. Please try again.';
    ce_redirect('cart.php');
}
$item = mysqli_stmt_get_result($stmt)->fetch_assoc();
$info = $item ? ce_service_for_item($item) : null;
if (!$item || !$info || $info['category'] !== $item['category_code']) {
    $_SESSION['service_flash_error'] = 'That service is unavailable. Please choose another.';
    ce_redirect('cart.php');
}
if ($info['category'] === 'CATERING') {
    if ($quantity < (int)$info['minimum_guests'] || $quantity > 1000) {
        $_SESSION['service_flash_error'] = 'Enter a catering guest count from the package minimum up to 1,000 guests.';
        ce_redirect('cart.php');
    }
} elseif ($quantity !== 1) {
    $_SESSION['service_flash_error'] = 'Photography and additional services are booked one unit at a time.';
    ce_redirect('cart.php');
}

if (!isset($_SESSION['service_addons']) || !is_array($_SESSION['service_addons'])) {
    $_SESSION['service_addons'] = [];
}
$_SESSION['service_addons'][(int)$item['id']] = ['quantity' => (int)$quantity];
$_SESSION['service_flash_success'] = $info['name'] . ' was added to your booking.';
ce_redirect('cart.php');
