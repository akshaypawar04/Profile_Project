<?php
require_once __DIR__.'/staff.php';
ce_require_admin();
if ($_SERVER['REQUEST_METHOD']!=='POST') ce_staff_failure(405,'Use the package list to change availability.');
$key = basename($_SERVER['SCRIPT_NAME'],'_delete.php');
$table = ['wed'=>'wedding','anni'=>'anniversary','birthd'=>'birthday','other'=>'otherevent'][$key]??null;
if (!$table) ce_staff_failure(404,'Package category unavailable.');
$staffError = staff_post(function() use ($table) {
    $restore = ($_POST['action']??'')==='restore';
    $update = staff_stmt("UPDATE $table SET archived_at=IF(?=1,NULL,NOW()) WHERE id=?",[(int)$restore,staff_int('id')]);
    staff_require($update->affected_rows===1,'Package unavailable or already updated.');
    return $restore ? 'Package restored.' : 'Package archived.';
}, $key.'_disp.php');
ce_staff_failure(http_response_code()===403?403:422,$staffError);
