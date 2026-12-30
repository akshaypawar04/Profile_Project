<?php
require __DIR__ . '/../app/bootstrap.php';
ce_require_admin();
$packageKey = 'other';
$packageCategory = 'Other event';
$list = mysqli_query($con, 'SELECT id,img,nm,price,archived_at FROM otherevent');
require __DIR__ . '/package_list.php';
