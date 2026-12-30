<?php
require __DIR__ . '/../app/bootstrap.php';
ce_require_admin();
$packageKey = 'wed';
$packageCategory = 'Wedding';
$list = mysqli_query($con, 'SELECT id,img,nm,price,archived_at FROM wedding');
require __DIR__ . '/package_list.php';
