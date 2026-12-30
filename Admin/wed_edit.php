<?php
require '../app/catalog_security.php';
require_once __DIR__ . '/layout.php';

ce_require_admin();
$id = filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$message = '';
$stmt = mysqli_prepare($con,'SELECT id,img,nm,price FROM wedding WHERE id=?');
mysqli_stmt_bind_param($stmt,'i',$id); mysqli_stmt_execute($stmt);
$row=mysqli_stmt_get_result($stmt)->fetch_assoc();
if (!$row) { ce_staff_failure(404, 'Package not found.'); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!ce_csrf_verify()) $message='Your session expired. Please try again.';
 else {
  [$name,$price,$error]=ce_catalog_post_values();
  [$filename,$uploadError]=ce_catalog_optional_upload($_FILES['image']??[],$row['img']);
  if ($error) $message=$error;
  elseif ($uploadError) $message=$uploadError;
  else {
   $update=mysqli_prepare($con,'UPDATE wedding SET img=?,nm=?,price=? WHERE id=?');
   mysqli_stmt_bind_param($update,'ssii',$filename,$name,$price,$id);
   $message=mysqli_stmt_execute($update)?'Wedding package updated.':'Package could not be updated.';
   if ($message==='Wedding package updated.') { $row['img']=$filename;$row['nm']=$name;$row['price']=$price; }
  }
 }
}
$packageKey = 'wed';
$packageCategory = 'Wedding';
require __DIR__ . '/package_form.php';
