<?php
require __DIR__.'/../app/staff.php';
require_once __DIR__.'/../app/service_catalogue.php';
ce_require_admin();
$id = (int)filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$states = ['Available','Limited','Unavailable'];
$loadItem = function(bool $lock=false) use ($id) {
    $suffix = $lock ? ' FOR UPDATE' : '';
    $item = staff_one('SELECT i.*,c.code category_code,c.active category_active FROM catalogue_items i JOIN catalogue_categories c ON c.id=i.category_id WHERE i.id=?'.$suffix,[$id]);
    $packages = staff_rows('SELECT id,name,tier,price,active FROM catalogue_packages WHERE item_id=? ORDER BY tier'.$suffix,[$id]);
    return [$item,$packages,hash('sha256',serialize([$item,$packages]))];
};
$staffError = staff_post(function() use ($loadItem,$states,$id) {
    [$item,$packages,$revision] = $loadItem(true);
    staff_require($item && hash_equals($revision,staff_text('revision',64)), 'The listing changed. Review the current details before saving again.');
    $status = staff_text('availability',20);
    staff_require(in_array($status,$states,true),'Select a valid availability.');
    $name = staff_text('name',160,2);
    $description = staff_text('description',5000,1);
    $included = staff_text('included',5000,1);
    $unit = staff_text('unit',40,1);
    if ($packages) {
        foreach ($packages as $package) {
            $key = (int)$package['id'];
            $price = staff_price('price_'.$key);
            $active = (int)(($_POST['active_'.$key]??'')==='1');
            staff_stmt('UPDATE catalogue_packages SET active=?,price=? WHERE id=? AND item_id=?',[$active,$price,$key,$id]);
        }
        $price = staff_one('SELECT MIN(price) price FROM catalogue_packages WHERE item_id=? AND active=1',[$id])['price'];
        staff_require($price!==null,'Keep at least one tier active. Set availability to Unavailable to pause all bookings.');
    } else {
        $price = staff_price('price');
    }
    staff_stmt('UPDATE catalogue_items SET name=?,starting_price=?,availability_status=?,detailed_description=?,included_services=?,pricing_unit=? WHERE id=?',
        [$name,$price,$status,$description,$included,$unit,$id]);
    return 'Listing saved. Existing bookings retain their original prices.';
},'item.php?id='.$id);
[$item,$packages,$revision] = $loadItem();
if (!$item) ce_staff_failure(404,'Listing unavailable.');
$info = ce_service_for_item($item);
require __DIR__.'/header.php';
?>
<div class="staff-header"><a href="catalogue.php?category=<?=(int)$item['category_id']?>">← Back to collection</a>
    <?php if ($item['active'] && $item['category_active']): ?><a href="../theme.php?slug=<?=rawurlencode($item['slug'])?>">View listing ↗</a><?php endif ?>
</div>
<h1><?=ce_e($item['name'])?></h1>
<p><?=ce_e($item['unique_code'])?> · <?=ce_staff_status($item['active'] && $item['category_active']?'Active':'Inactive')?></p>
<form class="ce-premium-form" method="post">
    <?php staff_csrf() ?>
    <input type="hidden" name="revision" value="<?=ce_e($revision)?>">
    <label>Name<input name="name" minlength="2" maxlength="160" value="<?=ce_e($item['name'])?>" required></label>
    <label>Availability<select name="availability"><?php foreach ($states as $state): ?><option <?=$state===$item['availability_status']?'selected':''?>><?=$state?></option><?php endforeach ?></select></label>
    <label>Details<textarea name="description" rows="5" maxlength="5000" required><?=ce_e($info['description']??$item['detailed_description'])?></textarea></label>
    <label>Included services<textarea name="included" rows="5" maxlength="5000" required><?=ce_e($info?implode("\n",$info['included']):$item['included_services'])?></textarea></label>
    <label>Pricing unit<input name="unit" maxlength="40" value="<?=ce_e($info['unit']??$item['pricing_unit'])?>" required></label>
    <?php if ($packages): ?>
        <div class="full"><h2>Package prices</h2><p>The catalogue shows the lowest active price. Uncheck a tier to pause new bookings for it.</p></div>
        <?php foreach ($packages as $package): $key=(int)$package['id']; ?>
            <label><?=ce_e($package['name'])?> (₹)<input name="price_<?=$key?>" type="number" min="0.01" step="0.01" value="<?=ce_e($package['price'])?>" required></label>
            <label class="staff-check"><input type="checkbox" name="active_<?=$key?>" value="1" <?=$package['active']?'checked':''?>> <?=ce_e(ucfirst(strtolower($package['tier'])))?> active</label>
        <?php endforeach ?>
    <?php else: ?>
        <label>Price (₹)<input name="price" type="number" min="0.01" step="0.01" value="<?=ce_e($item['starting_price'])?>" required></label>
    <?php endif ?>
    <div class="staff-actions"><button>Save listing</button></div>
</form>
<?php require __DIR__.'/footer.php' ?>
