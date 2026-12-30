<?php
require __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/discovery.php';

$code = is_string($_GET['code'] ?? null) ? trim($_GET['code']) : '';
$stmt = mysqli_prepare($con, 'SELECT ci.*,cc.name AS category_name,cc.code AS category_code FROM catalogue_items ci JOIN catalogue_categories cc ON cc.id=ci.category_id WHERE ci.unique_code=? AND cc.code IN (\'CATERING\',\'PHOTOGRAPHY\',\'ADDITIONAL\') AND ci.active=1 AND cc.active=1');
if (!$stmt) {
    error_log('Service details prepare failed: ' . mysqli_error($con));
    http_response_code(503);
    ce_discovery_error('Service details unavailable', 'Please try again in a few minutes.');
}
mysqli_stmt_bind_param($stmt, 's', $code);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Service details query failed: ' . mysqli_stmt_error($stmt));
    http_response_code(503);
    ce_discovery_error('Service details unavailable', 'Please try again in a few minutes.');
}
$item = mysqli_stmt_get_result($stmt)->fetch_assoc();
$info = $item ? ce_service_for_item($item) : null;
if (!$item || !$info) {
    http_response_code(404);
    ce_discovery_error('Service unavailable', 'This service could not be found.');
}
$category = ce_service_categories()[$info['category']];
$isIllustration = ce_service_is_illustration($info);
$imageAlt = ($isIllustration ? 'Illustrated preview for ' : '') . $info['name'];
$image = ce_discovery_image($item);
include __DIR__ . '/header.php';
?>
<main class="discover">
    <div class="ce-container discover-detail">
        <nav class="ce-breadcrumb" aria-label="Breadcrumb">
            <a href="index.php#services">Services</a><span aria-hidden="true">/</span>
            <a href="<?=ce_e($category['url'])?>"><?=ce_e($category['title'])?></a><span aria-hidden="true">/</span>
            <span aria-current="page"><?=ce_e($info['name'])?></span>
        </nav>
        <article class="discover-split">
            <a href="<?=ce_e($image)?>" data-preview class="discover-feature">
                <img src="<?=ce_e($image)?>" alt="<?=ce_e($imageAlt)?>" fetchpriority="high">
                <?php if ($isIllustration): ?><span class="ce-service-image-label">Illustration</span><?php endif ?>
                <span class="fa fa-expand" aria-hidden="true"></span>
            </a>
            <div class="discover-info">
                <p class="discover-label"><?=ce_e($category['title'])?></p>
                <h1><?=ce_e($info['name'])?></h1>
                <p class="discover-price"><strong>₹<?=ce_service_rupees((float)$item['starting_price'])?></strong> <?=ce_e($info['unit'])?></p>
                <p><?=ce_e($info['description'])?></p>
                <div class="discover-includes">
                    <?php if (isset($info['menu'])): ?>
                        <h2>Sample menu</h2>
                        <p><?=ce_e($info['menu'])?></p>
                        <dl class="discover-facts">
                            <dt>Diet</dt><dd><?=ce_e($info['diet'])?></dd>
                            <dt>Minimum</dt><dd><?=(int)$info['minimum_guests']?> guests</dd>
                        </dl>
                    <?php elseif (isset($info['duration'])): ?>
                        <dl class="discover-facts">
                            <dt>Coverage</dt><dd><?=ce_e($info['duration'])?></dd>
                            <dt>Team</dt><dd><?=ce_e($info['crew'])?></dd>
                        </dl>
                    <?php endif ?>
                    <h2>Included services</h2>
                    <ul>
                        <?php foreach ($info['included'] as $included): ?>
                            <li><span class="fa fa-check" aria-hidden="true"></span> <?=ce_e($included)?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
                <p class="discover-note">The final date check includes every service in your booking.</p>
                <?php if (!empty($item['excluded_services']) && !str_contains($item['excluded_services'], 'unless separately confirmed')): ?>
                    <p class="discover-note">Quoted separately · <?=ce_e($item['excluded_services'])?></p>
                <?php endif ?>
                <div class="discover-actions">
                    <?php ce_discovery_add_service($item, $info) ?>
                    <?php ce_discovery_heart($con, $item) ?>
                </div>
            </div>
        </article>
    </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>
