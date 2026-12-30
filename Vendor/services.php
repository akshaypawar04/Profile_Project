<?php
require __DIR__.'/../app/vendor_portal.php';
$staffError = staff_post(function() use ($vendorId) {
    $action = staff_text('action',12);
    if ($action !== 'add') {
        $id = staff_int('id');
        staff_require(staff_one('SELECT id FROM ce_vendor_services WHERE id=? AND vendor_id=? FOR UPDATE',[$id,$vendorId]),'Service unavailable.');
    }
    if ($action === 'archive' || $action === 'restore') {
        staff_stmt('UPDATE ce_vendor_services SET active=? WHERE id=? AND vendor_id=?',[(int)($action==='restore'),$id,$vendorId]);
        return $action==='restore' ? 'Service restored.' : 'Service archived.';
    }
    staff_require(in_array($action,['add','edit'],true),'Choose a supported action.');
    $name = staff_text('name',100,2);
    $description = staff_text('description',500);
    $price = staff_price('price');
    if ($action==='add') {
        staff_stmt('INSERT INTO ce_vendor_services(name,description,price,vendor_id) VALUES(?,?,?,?)',[$name,$description,$price,$vendorId]);
        return 'Service added.';
    }
    staff_stmt('UPDATE ce_vendor_services SET name=?,description=?,price=? WHERE id=? AND vendor_id=?',[$name,$description,$price,$id,$vendorId]);
    return 'Service updated.';
}, 'services.php');
$services = staff_rows('SELECT * FROM ce_vendor_services WHERE vendor_id=? ORDER BY active DESC,name',[$vendorId]);
function vendor_service_fields(array $service=[]): void {
?>
    <?php staff_csrf() ?>
    <label>Service name<input name="name" minlength="2" maxlength="100" required value="<?=ce_e($service['name']??'')?>"></label>
    <label>Fee (₹)<input type="number" name="price" step="0.01" min="0.01" required value="<?=ce_e($service['price']??'')?>"></label>
    <label class="full">What’s included<textarea name="description" maxlength="500" rows="3"><?=ce_e($service['description']??'')?></textarea></label>
<?php
}
require __DIR__.'/../app/staff_header.php';
?>
<h1>Services</h1>
<p>The planning team sees your active services. Changing a fee leaves agreed assignments unchanged.</p>
<details class="ce-premium-card" <?=!$services?'open':''?>>
    <summary>Add a service</summary>
    <form method="post" class="ce-premium-form">
        <?php vendor_service_fields() ?>
        <button name="action" value="add">Add service</button>
    </form>
</details>
<?php foreach ($services as $service): ?>
<article class="ce-premium-card">
    <div class="staff-header"><h2><?=ce_e($service['name'])?> · <?=staff_money($service['price'])?></h2><?=ce_staff_status($service['active']?'Active':'Archived')?></div>
    <p><?=nl2br(ce_e($service['description']))?></p>
    <details>
        <summary>Manage service</summary>
        <form method="post" class="ce-premium-form">
            <?php vendor_service_fields($service) ?>
            <input type="hidden" name="id" value="<?=(int)$service['id']?>">
            <div class="staff-actions">
                <button name="action" value="edit">Save details</button>
                <button class="staff-secondary" formnovalidate name="action" value="<?=$service['active']?'archive':'restore'?>"><?=$service['active']?'Archive':'Restore'?></button>
            </div>
        </form>
    </details>
</article>
<?php endforeach ?>
<?php require __DIR__.'/../Admin/footer.php' ?>
