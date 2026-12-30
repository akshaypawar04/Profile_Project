<?php
require __DIR__.'/../app/staff.php';
require __DIR__.'/../app/staff_directory.php';
ce_require_admin();
$staffError = staff_post(function() {
    $action = staff_text('action',20);
    if ($action==='add') {
        [$name,$category,$phone,$address,$pricing] = staff_vendor_values();
        $email = strtolower(staff_text('email',190));
        staff_require(filter_var($email,FILTER_VALIDATE_EMAIL),'Enter a valid email address.');
        $user = staff_new_vendor_user($name,$email);
        staff_stmt('INSERT INTO vendors (user_id,name,category,email,phone,address,pricing_notes) VALUES (?,?,?,?,?,?,?)',[$user,$name,$category,$email,$phone,$address,$pricing]);
        return 'Vendor and portal access created.';
    }
    $id = staff_int('id');
    $v = staff_one('SELECT * FROM vendors WHERE id=? FOR UPDATE',[$id]);
    staff_require($v,'Vendor not found.');
    if ($action==='enable' && !$v['user_id']) {
        $user = staff_new_vendor_user($v['name'],$v['email']);
        staff_stmt('UPDATE vendors SET user_id=?,active=1 WHERE id=?',[$user,$id]);
        return 'Portal account created.';
    }
    if ($action==='feature') {
        staff_require($v['listed'] || $v['featured'],'Wait for the vendor to grant listing permission.');
        staff_stmt('UPDATE vendors SET featured=1-featured WHERE id=?',[$id]);
        return 'Homepage listing updated.';
    }
    staff_require($action==='access','Choose a supported action.');
    $active = 1-(int)$v['active'];
    if (!$active) {
        staff_require(!staff_one("SELECT id FROM ce_vendor_jobs WHERE vendor_id=? AND status IN ('Pending','Accepted','In Progress') LIMIT 1",[$id]),'Resolve open assignments before suspending the vendor.');
        staff_require(!staff_one("SELECT a.id FROM vendor_assignments a JOIN bookings b ON b.id=a.booking_id WHERE a.vendor_id=? AND a.status IN ('Pending','Accepted','In Progress') AND b.status NOT IN ('Rejected','Cancelled') LIMIT 1",[$id]),'Resolve previous assignments before suspending the vendor.');
    }
    staff_stmt('UPDATE vendors SET active=? WHERE id=?',[$active,$id]);
    if ($v['user_id']) staff_stmt("UPDATE users SET active=?,session_version=session_version+1 WHERE id=? AND role='vendor'",[$active,$v['user_id']]);
    return 'Vendor access updated.';
}, 'vendors.php');
$vendors = staff_rows('SELECT * FROM vendors ORDER BY active DESC,name');
$services = [];
foreach (staff_rows('SELECT * FROM ce_vendor_services WHERE active=1 ORDER BY name') as $service) $services[$service['vendor_id']][] = $service;
require __DIR__.'/header.php';
?>
<h1>Vendors</h1>
<details class="ce-premium-card" <?=!$vendors || $staffError?'open':''?>>
    <summary><i class="fa fa-plus" aria-hidden="true"></i> Add vendor</summary>
    <form class="ce-premium-form" method="post">
        <?php staff_csrf();staff_vendor_fields() ?>
        <input type="hidden" name="action" value="add">
        <label>Sign-in email<input type="email" name="email" maxlength="190" required></label>
        <?php staff_vendor_password() ?>
        <div class="staff-actions"><button>Add vendor</button></div>
    </form>
</details>
<h2>Vendor directory</h2>
<p>Assign a vendor from a confirmed booking. Public listings require vendor consent and your approval.</p>
<div class="ce-admin-table-wrap" data-search="Search vendors" data-filter="Category"><table class="table">
<thead><tr><th>Business</th><th>Contact</th><th>Services</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if (!$vendors): ?><tr><td colspan="5">No vendors yet. Create an account to start assigning events.</td></tr><?php endif ?>
<?php foreach ($vendors as $v): $id = (int)$v['id']; ?>
<tr data-value="<?=ce_e($v['category'])?>">
    <td><strong><?=ce_e($v['name'])?></strong><small><?=ce_e($v['category'])?></small></td>
    <td><?=ce_e($v['phone'])?><small><?=ce_e($v['email'])?></small><small><?=ce_e($v['address'])?></small></td>
    <td><?=ce_e($v['pricing_notes'])?><?php foreach ($services[$id]??[] as $s): ?><strong><?=ce_e($s['name'])?> · <?=staff_money($s['price'])?></strong><small><?=ce_e($s['description'])?></small><?php endforeach ?></td>
    <td><?=ce_staff_status($v['active']?'Active':'Inactive')?><small><?=$v['listed']?($v['featured']?'Featured':'Listing allowed'):'Private'?></small></td>
    <td><details><summary>Manage</summary>
        <form method="post" data-confirm="Change this vendor’s portal access?">
            <?php staff_csrf() ?><input type="hidden" name="id" value="<?=$id?>">
            <button name="action" value="access" class="staff-secondary"><?=$v['active']?'Suspend':'Activate'?></button>
        </form>
        <?php if (!$v['user_id']): ?><form method="post"><?php staff_csrf(); staff_vendor_password() ?><input type="hidden" name="id" value="<?=$id?>"><button name="action" value="enable">Create access</button></form><?php endif ?>
        <?php if ($v['listed'] || $v['featured']): ?><form method="post"><?php staff_csrf() ?><input type="hidden" name="id" value="<?=$id?>"><button name="action" value="feature"><?=$v['featured']?'Remove from homepage':'Feature on homepage'?></button></form><?php endif ?>
    </details></td>
</tr>
<?php endforeach ?>
</tbody></table></div>
<?php require __DIR__.'/footer.php' ?>
