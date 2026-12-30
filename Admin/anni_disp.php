<?php
require __DIR__ . '/../app/bootstrap.php';
ce_require_admin();
$packageKey = 'anni';
$packageCategory = 'Anniversary';
$list = mysqli_query($con, 'SELECT id,img,nm,price,archived_at FROM anniversary');
require __DIR__ . '/package_list.php';
