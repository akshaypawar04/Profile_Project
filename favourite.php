<?php
require __DIR__.'/app/bootstrap.php'; ce_require_customer();
if($_SERVER['REQUEST_METHOD']==='POST'&&ce_csrf_verify()){
 $itemId=(int)($_POST['item_id']??0);
 $exists=mysqli_prepare($con,'SELECT id FROM catalogue_favourites WHERE customer_id=? AND item_id=?');
 $customer=(int)$_SESSION['customer_id']; mysqli_stmt_bind_param($exists,'ii',$customer,$itemId); mysqli_stmt_execute($exists); $row=mysqli_stmt_get_result($exists)->fetch_assoc();
 if($row){$delete=mysqli_prepare($con,'DELETE FROM catalogue_favourites WHERE customer_id=? AND item_id=?');mysqli_stmt_bind_param($delete,'ii',$customer,$itemId);mysqli_stmt_execute($delete);}
 else{$insert=mysqli_prepare($con,'INSERT IGNORE INTO catalogue_favourites(customer_id,item_id) VALUES (?,?)');mysqli_stmt_bind_param($insert,'ii',$customer,$itemId);mysqli_stmt_execute($insert);}
}
ce_redirect('catalogue.php');
