<?php
require '../app/catalog_security.php';
require_once __DIR__ . '/layout.php';

ce_require_admin();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ce_csrf_verify()) {
        $message = 'Your session expired. Please try again.';
    } else {
        [$name, $price, $error] = ce_catalog_post_values();
        if ($error) {
            $message = $error;
        } else {
            [$filename, $uploadError] = ce_catalog_upload($_FILES['image'] ?? []);
            if ($uploadError) {
                $message = $uploadError;
            } else {
                $stmt = mysqli_prepare($con, 'INSERT INTO wedding (img,nm,price) VALUES (?,?,?)');
                mysqli_stmt_bind_param($stmt, 'ssi', $filename, $name, $price);
                $message = mysqli_stmt_execute($stmt) ? 'Wedding package added.' : 'Package could not be added.';
            }
        }
    }
}
$packageKey = 'wed';
$packageCategory = 'Wedding';
require __DIR__ . '/package_form.php';
