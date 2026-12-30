<?php
if (!isset($packageKey, $packageCategory, $message)) { http_response_code(404); exit; }
require __DIR__ . '/header.php';
$editing = isset($row);
$success = $message !== '' && (str_ends_with($message, ' package updated.') || str_ends_with($message, ' package added.'));
$values = $message && !$success ? $_POST : ($row ?? []);
?>
<section>
    <p><a href="<?=$packageKey?>_disp.php">← <?=ce_e($packageCategory)?> packages</a></p>
    <h1><?=$editing ? 'Edit' : 'Add'?> <?=ce_e(strtolower($packageCategory))?> package</h1>
    <?php if ($message): ?><p class="alert <?=$success ? 'alert-success' : 'alert-danger'?>" role="status"><?=ce_e($message)?></p><?php endif ?>
    <form class="ce-premium-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
        <label>Package name<input name="nm" value="<?=ce_e($values['nm'] ?? '')?>" minlength="2" maxlength="200" required></label>
        <label>Price in rupees<input type="number" inputmode="numeric" name="price" min="1" step="1" value="<?=ce_e($values['price'] ?? '')?>" required></label>
        <label><?=$editing ? 'Replacement image (optional)' : 'Package image'?>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?=$editing ? '' : 'required'?>>
            <small>Choose a JPG, PNG or WebP file up to 3 MB.</small>
        </label>
        <?php if ($editing): ?><img class="staff-preview" alt="Current package image" src="../images/<?=ce_e($row['img'])?>"><?php endif ?>
        <div class="staff-actions">
            <button type="submit" name="submit"><?=$editing ? 'Save changes' : 'Add package'?></button>
            <a href="<?=$packageKey?>_disp.php">View packages</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/footer.php'; ?>
