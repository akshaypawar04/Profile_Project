<?php
require __DIR__ . '/../app/bootstrap.php';
ce_require_admin();
$packageKey = 'birthd';
$packageCategory = 'Birthday';
$list = mysqli_query($con, 'SELECT id,img,nm,price,archived_at FROM birthday');
require __DIR__ . '/package_list.php';
