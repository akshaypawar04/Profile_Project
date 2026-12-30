<?php
require_once __DIR__ . '/app/reservation_view.php';
require __DIR__ . '/app/bootstrap.php';
ce_require_customer();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = mysqli_prepare($con, 'SELECT id,img,nm,price FROM anniversary WHERE id=? AND archived_at IS NULL');
mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt);
$package = mysqli_stmt_get_result($stmt)->fetch_assoc();
if (!$package) ce_redirect('gallery.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ce_csrf_verify()) {
    $_SESSION['legacy_booking'] = ['event_type' => 'Anniversary', 'package_id' => (int)$package['id']];
    unset($_SESSION['catalogue_booking'], $_SESSION['booking_review']);
    ce_redirect('cart.php');
}
include __DIR__ . '/header.php';
ce_reservation_package('Anniversary package', $package);
include __DIR__ . '/footer.php';
