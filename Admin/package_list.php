<?php
if (!isset($packageKey, $packageCategory, $list)) { http_response_code(404); exit; }
require_once __DIR__ . '/layout.php';
if (!$list) ce_staff_failure(503, 'Packages are temporarily unavailable.');
require __DIR__ . '/header.php';
?>
<section>
    <div class="staff-header">
        <h1><?=ce_e($packageCategory)?> packages</h1>
        <a class="ce-button" href="add_<?=$packageKey?>.php"><i class="fa fa-plus" aria-hidden="true"></i>Add package</a>
    </div>
    <div class="ce-admin-table-wrap" data-search="Search packages" data-filter="Status" data-selected="Active">
        <table class="table">
            <thead><tr><th>ID</th><th>Image</th><th>Name</th><th>Price</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$list->num_rows): ?><tr><td colspan="5">No packages in this category yet.</td></tr><?php endif ?>
            <?php while ($package = $list->fetch_assoc()): ?>
                <tr data-value="<?=$package['archived_at']?'Archived':'Active'?>">
                    <td>#<?=(int)$package['id']?></td>
                    <td><img alt="" loading="lazy" src="../images/<?=ce_e($package['img'])?>"></td>
                    <td><?=ce_e($package['nm'])?><?php if ($package['archived_at']): ?><small>Archived</small><?php endif ?></td>
                    <td>₹<?=number_format((float)$package['price'])?></td>
                    <td>
                        <form class="staff-actions" method="post" action="<?=$packageKey?>_delete.php" data-confirm="<?=$package['archived_at']?'Restore this package to the collection?':'Archive this package? Existing bookings will keep their original details.'?>">
                            <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
                            <input type="hidden" name="id" value="<?=(int)$package['id']?>">
                            <a href="<?=$packageKey?>_edit.php?id=<?=(int)$package['id']?>">Edit</a>
                            <button type="submit" class="staff-secondary" name="action" value="<?=$package['archived_at']?'restore':'archive'?>"><?=$package['archived_at']?'Restore':'Archive'?></button>
                        </form>
                    </td>
                </tr>
            <?php endwhile ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
