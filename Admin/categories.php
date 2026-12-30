<?php
require __DIR__.'/../app/staff.php';
ce_require_admin();
$staffError = staff_post(function() {
    $id = staff_int('id');
    $name = staff_text('name',80,2);
    staff_require(staff_one('SELECT id FROM catalogue_categories WHERE id=? FOR UPDATE',[$id]),'Unknown category.');
    staff_stmt('UPDATE catalogue_categories SET name=?,active=? WHERE id=?',[$name,(int)(($_POST['active']??'')==='1'),$id]);
    return 'Category updated.';
}, 'categories.php');
$categories = staff_rows('SELECT c.*, (SELECT COUNT(*) FROM catalogue_items i WHERE i.category_id=c.id) items
    FROM catalogue_categories c ORDER BY c.id');
require __DIR__.'/header.php';
?>
<h1>Categories</h1>
<p>Change a category’s display name or hide it from the catalogue. Existing bookings keep their original details.</p>
<div class="ce-admin-table-wrap"><table class="table">
    <thead><tr><th>Category</th><th>Items</th><th>Status</th><th>Edit category</th></tr></thead>
    <tbody>
    <?php foreach ($categories as $category): ?>
    <tr>
        <td><strong><?=ce_e($category['name'])?></strong><small><?=ce_e($category['code'])?></small></td>
        <td><a href="catalogue.php?category=<?=(int)$category['id']?>"><?=(int)$category['items']?> items</a></td>
        <td><?=ce_staff_status($category['active']?'Active':'Inactive')?></td>
        <td><form class="ce-inline-form" method="post">
            <?php staff_csrf() ?>
            <input type="hidden" name="id" value="<?=(int)$category['id']?>">
            <label>Display name<input required minlength="2" maxlength="80" name="name" value="<?=ce_e($category['name'])?>"></label>
            <label class="staff-check"><input type="checkbox" name="active" value="1" <?=$category['active']?'checked':''?>> Visible</label>
            <button>Save</button>
        </form></td>
    </tr>
    <?php endforeach ?>
    </tbody>
</table></div>
<?php require __DIR__.'/footer.php' ?>
