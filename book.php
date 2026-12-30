<?php
require __DIR__ . '/app/bootstrap.php';
ce_require_customer();

if (isset($_SESSION['catalogue_booking']) || isset($_SESSION['legacy_booking'])) {
    ce_redirect('cart.php');
}

ce_redirect('catalogue.php');