<?php
require __DIR__.'/../app/vendor_portal.php';
require __DIR__.'/../app/staff_directory.php';
$staffError = staff_post(function() use ($vendorId,$ceVendor) {
    if (($_POST['action']??'')==='password') return staff_password_change(true);
    [$name,$category,$phone,$address,$notes] = staff_vendor_values();
    $listed = ($_POST['listed']??'')==='1' ? 1 : 0;
    staff_stmt('UPDATE vendors SET name=?,category=?,phone=?,address=?,pricing_notes=?,listed=?,featured=IF(?=0 OR ?=1,0,featured) WHERE id=? AND user_id=?',
        [$name,$category,$phone,$address,$notes,$listed,$listed,(int)($name!==$ceVendor['name'] || $category!==$ceVendor['category']),$vendorId,$ceVendor['user_id']]);
    staff_stmt("UPDATE users SET name=?,phone=?,address=? WHERE id=? AND role='vendor'",[$name,$phone,$address,$ceVendor['user_id']]);
    return 'Profile updated.';
}, 'profile.php');
require __DIR__.'/../app/staff_header.php';
?>
<h1>Business profile</h1>
<p>Sign-in email · <?=ce_e($ceVendor['email'])?></p>
<form class="ce-premium-form" method="post">
    <?php staff_csrf(); staff_vendor_fields($ceVendor) ?>
    <label class="staff-check full"><input type="checkbox" name="listed" value="1" <?=$ceVendor['listed']?'checked':''?>> Allow Classic Events to feature my business name and category on the homepage after approval.</label>
    <button>Save profile</button>
</form>
<?php staff_password_form(); require __DIR__.'/../Admin/footer.php' ?>
