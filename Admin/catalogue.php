<?php
require __DIR__.'/../app/staff.php';
ce_require_admin();
$q = trim($_GET['q']??'');
$category = (int) filter_input(INPUT_GET,'category',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$redirect = 'catalogue.php?'.http_build_query(array_filter(['q'=>$q,'category'=>$category]));
$staffError = staff_post(function() {
    $id = staff_int('id');
    $action = staff_text('action',15);
    staff_require(staff_one('SELECT id FROM catalogue_items WHERE id=? FOR UPDATE',[$id]),'Item unavailable.');
    if ($action==='price') {
        staff_require(!staff_one('SELECT id FROM catalogue_packages WHERE item_id=? LIMIT 1 FOR UPDATE',[$id]),'Edit individual package prices for this theme.');
        staff_stmt('UPDATE catalogue_items SET starting_price=? WHERE id=?',[staff_price('price'),$id]);
        return 'Service price updated.';
    }
    staff_require(in_array($action,['toggle','featured'],true),'Select a catalogue action.');
    $column = $action==='featured' ? 'featured' : 'active';
    staff_stmt("UPDATE catalogue_items SET $column=1-$column WHERE id=?",[$id]);
    return 'Catalogue updated.';
}, $redirect);
$where = [];
$params = [];
if ($q!=='') { $where[] = 'ci.name LIKE ?'; $params[] = '%'.$q.'%'; }
if ($category) { $where[] = 'ci.category_id=?'; $params[] = $category; }
$sql = 'SELECT ci.*,cc.name category_name,EXISTS(SELECT 1 FROM catalogue_packages cp WHERE cp.item_id=ci.id) has_tiers
    FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id';
if ($where) $sql .= ' WHERE '.implode(' AND ',$where);
$items = staff_stmt($sql.' ORDER BY cc.id,ci.name',$params)->get_result();
require __DIR__.'/header.php';
?>
<section class="ce-admin-dashboard">
    <h1>Event and service catalogue</h1>
    <form method="get" class="ce-inline-form">
        <?php if ($category): ?><input type="hidden" name="category" value="<?=$category?>"><?php endif ?>
        <label>Search by name<input type="search" name="q" value="<?=ce_e($q)?>" placeholder="Theme or service"></label>
        <button type="submit">Search</button>
        <?php if ($q !== '' || $category): ?><a class="ce-button ce-button-outline" href="catalogue.php">Clear</a><?php endif ?>
    </form>
    <div class="ce-admin-table-wrap" data-filter="Category">
        <table class="table">
            <thead><tr><th>Theme or service</th><th>Category</th><th>Starting price (₹)</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$items->num_rows): ?><tr><td colspan="5">No matching themes or services.</td></tr><?php endif ?>
            <?php while ($item = mysqli_fetch_assoc($items)): ?>
                <tr data-value="<?=ce_e($item['category_name'])?>">
                    <td><a href="item.php?id=<?=(int)$item['id']?>"><?=ce_e($item['name'])?></a><small><?=ce_e($item['unique_code'])?></small></td>
                    <td><?=ce_e($item['category_name'])?></td>
                    <td>
                        <?php if ($item['has_tiers']): ?>
                            <?=staff_money($item['starting_price'])?><small><a href="item.php?id=<?=(int)$item['id']?>">Edit package prices</a></small>
                        <?php else: ?>
                        <form method="post" class="ce-inline-form">
                            <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
                            <input type="hidden" name="action" value="price">
                            <input type="hidden" name="id" value="<?=(int)$item['id']?>">
                            <input type="number" required name="price" min="0.01" step="0.01" aria-label="Starting price of <?=ce_e($item['name'])?>" value="<?=number_format((float)$item['starting_price'],2,'.','')?>">
                            <button type="submit">Save</button>
                        </form>
                        <?php endif ?>
                    </td>
                    <td>
                        <?=ce_staff_status($item['active'] ? 'Active' : 'Inactive')?>
                        <?php if ($item['featured']): ?><small><i class="fa fa-star" aria-hidden="true"></i> Featured</small><?php endif ?>
                    </td>
                    <td>
                        <form method="post" class="ce-inline-form">
                            <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
                            <input type="hidden" name="id" value="<?=(int)$item['id']?>">
                            <button class="staff-secondary" name="action" value="toggle"><?=$item['active']?'Deactivate':'Activate'?></button>
                            <button class="staff-secondary" name="action" value="featured"><?=$item['featured']?'Unfeature':'Feature'?></button>
                        </form>
                    </td>
                </tr>
            <?php endwhile ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
