<?php
require __DIR__.'/app/bootstrap.php';
$slug=is_string($_GET['slug']??null) ? trim($_GET['slug']) : '';
$stmt=mysqli_prepare($con,'SELECT ci.*,cc.name category_name,cc.code category_code FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id WHERE ci.slug=? AND ci.active=1 AND cc.active=1');
mysqli_stmt_bind_param($stmt,'s',$slug);mysqli_stmt_execute($stmt);$item=mysqli_stmt_get_result($stmt)->fetch_assoc();
require_once __DIR__ . '/app/discovery.php';
if (!$item) {
    http_response_code(404);
    ce_discovery_error('Theme unavailable', 'This theme is no longer in the catalogue.');
}
$_SESSION['recent_themes']=array_values(array_unique(array_merge([(int)$item['id']],$_SESSION['recent_themes']??[])));$_SESSION['recent_themes']=array_slice($_SESSION['recent_themes'],0,6);
$ps=mysqli_prepare($con,'SELECT * FROM catalogue_packages WHERE item_id=? AND active=1 ORDER BY FIELD(tier,"BASIC","STANDARD","PREMIUM","LUXURY")');
mysqli_stmt_bind_param($ps,'i',$item['id']);mysqli_stmt_execute($ps);$packages=mysqli_stmt_get_result($ps);
$related=mysqli_prepare($con,'SELECT ci.*,cc.code category_code FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id WHERE ci.category_id=? AND ci.id<>? AND ci.active=1 AND cc.active=1 ORDER BY ci.featured DESC,ci.id LIMIT 4');
mysqli_stmt_bind_param($related,'ii',$item['category_id'],$item['id']);mysqli_stmt_execute($related);$relatedItems=mysqli_stmt_get_result($related);
$service = ce_service_for_item($item);
$image = ce_discovery_image($item);
$hasPackages = mysqli_num_rows($packages) > 0 && $item['availability_status'] !== 'Unavailable';
include __DIR__ . '/header.php';
?>
<main class="discover">
    <div class="ce-container discover-detail">
        <nav class="ce-breadcrumb" aria-label="Breadcrumb">
            <a href="index.php">Home</a><span aria-hidden="true">/</span>
            <a href="catalogue.php">Catalogue</a><span aria-hidden="true">/</span>
            <a href="catalogue.php?category=<?=(int)$item['category_id']?>"><?=ce_e($item['category_name'])?></a><span aria-hidden="true">/</span>
            <span aria-current="page"><?=ce_e($item['name'])?></span>
        </nav>
        <div class="discover-split">
            <a href="<?=ce_e($image)?>" data-preview class="discover-feature">
                <img src="<?=ce_e($image)?>" alt="<?=ce_e($item['image_alt'])?>" fetchpriority="high">
                <span class="fa fa-expand" aria-hidden="true"></span>
            </a>
            <section class="discover-info">
                <p class="discover-label"><?=ce_e($item['category_name'])?> · <?=ce_e($item['availability_status'])?></p>
                <h1><?=ce_e($item['name'])?></h1>
                <p class="discover-price">From <strong>₹<?=ce_service_rupees((float)$item['starting_price'])?></strong> · <?=ce_e($item['pricing_unit'])?></p>
                <p><?=ce_e($service['description'] ?? $item['detailed_description'])?></p>
                <?php if (!$service): ?>
                    <div class="discover-includes">
                        <?php if ((int)$item['guest_capacity'] > 0): ?>
                            <p><span class="fa fa-users" aria-hidden="true"></span> Up to <?=number_format((int)$item['guest_capacity'])?> guests</p>
                        <?php endif ?>
                        <h2>Included services</h2>
                        <p><?=nl2br(ce_e($item['included_services']))?></p>
                        <?php if ($item['excluded_services']): ?>
                            <h2>Not included</h2>
                            <p><?=nl2br(ce_e($item['excluded_services']))?></p>
                        <?php endif ?>
                    </div>
                <?php endif ?>
                <div class="discover-actions">
                    <?php if ($hasPackages): ?>
                        <a class="ce-button ce-button-gold" href="#packages">Compare packages <span aria-hidden="true">↓</span></a>
                    <?php elseif ($service): ?>
                        <a class="ce-button ce-button-gold" href="service_details.php?code=<?=rawurlencode($item['unique_code'])?>">View service details</a>
                    <?php else: ?>
                        <p>This theme is currently unavailable.</p>
                        <a class="ce-button ce-button-gold" href="contact.php">Ask about this theme</a>
                    <?php endif ?>
                    <?php ce_discovery_heart($con, $item) ?>
                </div>
            </section>
        </div>
    </div>
    <?php if ($hasPackages): ?>
        <section id="packages" class="discover-packages">
            <div class="ce-container">
                <h2>Compare packages</h2>
                <div class="discover-grid discover-wide">
                    <?php while ($p = mysqli_fetch_assoc($packages)): ?>
                        <article class="discover-tier">
                            <p class="discover-label"><?=ce_e($p['tier'])?></p>
                            <h3><?=ce_e($p['name'])?></h3>
                            <strong>₹<?=ce_service_rupees((float)$p['price'])?></strong>
                            <p><?=ce_e($p['description'])?></p>
                            <h4>Included</h4>
                            <p><?=nl2br(ce_e($p['inclusions']))?></p>
                            <h4>Decoration</h4>
                            <p><?=nl2br(ce_e($p['decoration_options']))?></p>
                            <?php if (!empty($_SESSION['customer_id'])): ?>
                                <form method="post" action="catalogue_booking.php">
                                    <input type="hidden" name="csrf_token" value="<?=ce_e(ce_csrf_token())?>">
                                    <input type="hidden" name="item_id" value="<?=(int)$item['id']?>">
                                    <input type="hidden" name="package_id" value="<?=(int)$p['id']?>">
                                    <button type="submit" class="ce-button ce-button-gold">Select <?=ce_e(ucfirst(strtolower($p['tier'])))?></button>
                                </form>
                            <?php else: ?>
                                <a class="ce-button ce-button-gold" href="login.php?next=<?=rawurlencode('theme.php?slug='.rawurlencode($item['slug']))?>">Sign in to book</a>
                            <?php endif ?>
                        </article>
                    <?php endwhile ?>
                </div>
            </div>
        </section>
    <?php endif ?>
    <?php if (mysqli_num_rows($relatedItems)): ?>
        <section class="ce-container discover-related">
            <h2><?=$service ? 'Related services' : 'Related themes'?></h2>
            <div class="discover-grid discover-wide">
                <?php while ($rel = mysqli_fetch_assoc($relatedItems)) ce_discovery_card($con, $rel + ['category_name' => $item['category_name']]); ?>
            </div>
        </section>
    <?php endif ?>
</main>
<?php include __DIR__ . '/footer.php'; ?>
