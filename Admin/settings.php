<?php
require __DIR__.'/../app/staff.php';
ce_require_admin();
$staffError = staff_post(function() {
    if (($_POST['action']??'')==='password') return staff_password_change(false);
    staff_require(($_POST['action']??'')==='contact','Choose a settings action.');
    $email = staff_text('contact_email',190);
    $phone = staff_text('contact_phone',30);
    staff_require($email==='' || filter_var($email,FILTER_VALIDATE_EMAIL),'Enter a valid contact email address.');
    staff_require($phone==='' || (preg_match('/^\+?[0-9() -]+$/D',$phone) && strlen(preg_replace('/\D/','',$phone))>=7),'Enter a valid contact phone number.');
    staff_stmt('UPDATE ce_settings SET contact_email=?,contact_phone=?,office_hours=?,office_address=? WHERE id=1',
        [$email,$phone,staff_text('office_hours',100),staff_text('office_address',255)]);
    return 'Contact information updated.';
}, 'settings.php');
$settings = staff_one('SELECT * FROM ce_settings WHERE id=1');
if (!$settings) ce_staff_failure(503,'Settings are unavailable.');
require __DIR__.'/header.php';
?>
<h1>Settings</h1>
<h2>Planning team contact details</h2>
<form method="post" class="ce-premium-form">
    <?php staff_csrf() ?>
    <input type="hidden" name="action" value="contact">
    <label>Contact email<input type="email" name="contact_email" maxlength="190" value="<?=ce_e($settings['contact_email'])?>"></label>
    <label>Contact phone<input type="tel" name="contact_phone" maxlength="30" value="<?=ce_e($settings['contact_phone'])?>"></label>
    <label>Office hours<input name="office_hours" maxlength="100" value="<?=ce_e($settings['office_hours'])?>"></label>
    <label>Office address<textarea name="office_address" maxlength="255"><?=ce_e($settings['office_address'])?></textarea></label>
    <div class="staff-actions"><button>Save contact details</button></div>
</form>
<?php staff_password_form(); require __DIR__.'/footer.php' ?>
