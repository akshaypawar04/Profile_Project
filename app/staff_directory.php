<?php
const STAFF_CATEGORIES = ['Catering','Photography','Decoration','DJ and Music','Venue Management','Lighting','Other'];

function staff_vendor_values(): array
{
    $name = staff_text('name',100,2);
    $category = staff_text('category',30);
    $phone = staff_text('phone',10,10);
    staff_require(preg_match('/^[6-9]\d{9}$/D',$phone),'Enter a 10-digit mobile number starting with 6, 7, 8 or 9.');
    staff_require(in_array($category,STAFF_CATEGORIES,true),'Choose a supported category.');
    return [$name,$category,$phone,staff_text('address'),staff_text('pricing_notes',1500)];
}

function staff_vendor_fields(array $v=[]): void
{
?>
<label>Business name<input name="name" value="<?=ce_e($v['name']??'')?>" minlength="2" maxlength="100" required></label>
<label>Category<select name="category"><?php foreach (STAFF_CATEGORIES as $category): ?><option <?=($v['category']??'')===$category?'selected':''?>><?=$category?></option><?php endforeach ?></select></label>
<label>Phone<input type="tel" name="phone" value="<?=ce_e($v['phone']??'')?>" pattern="[6-9][0-9]{9}" title="Ten digits beginning with 6, 7, 8 or 9" required></label>
<label>Address<input name="address" value="<?=ce_e($v['address']??'')?>" maxlength="255"></label>
<label class="full">Pricing notes<textarea name="pricing_notes" maxlength="1500"><?=ce_e($v['pricing_notes']??'')?></textarea></label>
<?php
}

function staff_new_vendor_user(string $name, string $email): int
{
    $password = $_POST['password'] ?? null;
    staff_require(is_string($password) && ce_password_valid($password), 'Use a password of 10–72 bytes with upper and lowercase letters and a number.');
    return (int)staff_stmt("INSERT INTO users(name,email,password_hash,role) VALUES (?,?,?,'vendor')",[$name,$email,password_hash($password,PASSWORD_DEFAULT)])->insert_id;
}

function staff_vendor_password(): void
{
?>
<label>Initial password<input type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required><small>Use 10–72 bytes, uppercase, lowercase and a number. Share privately and ask the vendor to change it after sign-in.</small></label>
<?php
}
